<?php
/**
 * Admin management page for EU Withdrawal requests, live refund countdowns, deadline alerts, HPOS order list column, and order metabox.
 *
 * @package ASAI\WithdrawEU\Admin
 */

namespace ASAI\WithdrawEU\Admin;

use ASAI\WithdrawEU\Emails\Customer_Receipt;
use ASAI\WithdrawEU\Frontend;
use ASAI\WithdrawEU\Request_Repository;
use ASAI\WithdrawEU\Withdrawal_Service;
use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Requests_Page {

	private static string $hook_suffix = '';

	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'add_admin_menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( __CLASS__, 'render_deadline_admin_notice' ) );

		// HPOS & Classic Order List Table Columns.
		add_filter( 'manage_woocommerce_page_wc-orders_columns', array( __CLASS__, 'add_order_column' ) );
		add_action( 'manage_woocommerce_page_wc-orders_custom_column', array( __CLASS__, 'render_order_column' ), 10, 2 );
		add_filter( 'manage_edit-shop_order_columns', array( __CLASS__, 'add_order_column' ) );
		add_action( 'manage_shop_order_posts_custom_column', array( __CLASS__, 'render_classic_order_column' ), 10, 2 );

		// Single Order screen metabox.
		add_action( 'add_meta_boxes', array( __CLASS__, 'add_order_metabox' ) );
	}

	public static function add_admin_menu(): void {
		$hook = add_submenu_page(
			'woocommerce',
			__( 'Withdrawals (EU)', 'asai-withdraw-eu' ),
			__( 'Withdrawals (EU)', 'asai-withdraw-eu' ),
			'manage_woocommerce',
			'asai-withdraw-eu',
			array( __CLASS__, 'render_page' )
		);
		if ( is_string( $hook ) ) {
			self::$hook_suffix = $hook;
		}
	}

	public static function enqueue_assets( string $hook_suffix ): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		if ( $hook_suffix !== self::$hook_suffix && 'asai-withdraw-eu' !== $page ) {
			return;
		}

		$css_file = ASAI_WD_DIR . 'assets/css/admin-requests.css';
		$js_file  = ASAI_WD_DIR . 'assets/js/admin-requests.js';
		$css_ver  = file_exists( $css_file ) ? (string) filemtime( $css_file ) : ASAI_WD_VERSION;
		$js_ver   = file_exists( $js_file ) ? (string) filemtime( $js_file ) : ASAI_WD_VERSION;

		wp_enqueue_style(
			'asai-wd-admin-requests',
			ASAI_WD_URL . 'assets/css/admin-requests.css',
			array(),
			$css_ver
		);

		wp_enqueue_script(
			'asai-wd-admin-requests',
			ASAI_WD_URL . 'assets/js/admin-requests.js',
			array(),
			$js_ver,
			true
		);

		wp_localize_script(
			'asai-wd-admin-requests',
			'asaiWdAdmin',
			array(
				'serverNow'        => time(),
				'impendingWindow'  => Request_Repository::IMPENDING_WINDOW_SECONDS,
				'tplActive'        => __( '{d}d {h}h {m}m {s}s left', 'asai-withdraw-eu' ),
				'tplImpendingDays' => __( 'Impending: {d}d {h}h {m}m {s}s left', 'asai-withdraw-eu' ),
				'tplDueToday'      => __( 'Due today: {h}h {m}m {s}s left', 'asai-withdraw-eu' ),
				'tplOverdueDays'   => __( 'Overdue by {d}d {h}h {m}m {s}s', 'asai-withdraw-eu' ),
				'tplOverdueHours'  => __( 'Overdue by {h}h {m}m {s}s', 'asai-withdraw-eu' ),
			)
		);
	}

	/**
	 * Alert store staff across WordPress/WooCommerce admin screens when unresolved
	 * withdrawal declarations have overdue or impending statutory refund deadlines.
	 */
	public static function render_deadline_admin_notice(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		/**
		 * Allows companion extensions to process authenticated admin actions on the Withdrawals (EU) screen.
		 */
		do_action( 'asai_wd_admin_handle_action' );

		// The Withdrawals (EU) page renders its own rich interactive deadline panel.
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen check.
		if ( 'asai-withdraw-eu' === $page ) {
			return;
		}

		if ( function_exists( 'get_current_screen' ) ) {
			$screen    = get_current_screen();
			$screen_id = $screen ? (string) $screen->id : '';
			if ( '' !== $screen_id && 'dashboard' !== $screen_id && false === strpos( $screen_id, 'woocommerce' ) && false === strpos( $screen_id, 'shop_order' ) ) {
				return;
			}
		}

		$summary = Request_Repository::deadline_summary();

		if ( $summary['overdue'] > 0 ) {
			$overdue_url = admin_url( 'admin.php?page=asai-withdraw-eu&deadline=overdue' );
			$msg         = sprintf(
				/* translators: %d: number of overdue statutory withdrawal refunds */
				_n(
					'ASAI WithdrawEU — Overdue Refund Alert: %d statutory withdrawal declaration has passed the 14-day reimbursement deadline under Article 13(1) CRD.',
					'ASAI WithdrawEU — Overdue Refund Alert: %d statutory withdrawal declarations have passed the 14-day reimbursement deadline under Article 13(1) CRD.',
					$summary['overdue'],
					'asai-withdraw-eu'
				),
				(int) $summary['overdue']
			);
			printf(
				'<div class="notice notice-error"><p><strong>%s</strong> <a href="%s" class="button button-small" style="margin-left:8px;">%s</a></p></div>',
				esc_html( $msg ),
				esc_url( $overdue_url ),
				esc_html__( 'Review Overdue Refunds', 'asai-withdraw-eu' )
			);
		} elseif ( $summary['impending'] > 0 ) {
			$impending_url = admin_url( 'admin.php?page=asai-withdraw-eu&deadline=impending' );
			$msg           = sprintf(
				/* translators: %d: number of impending statutory withdrawal refunds due within 72 hours */
				_n(
					'ASAI WithdrawEU — Impending Refund Deadline: %d statutory withdrawal declaration is due for reimbursement within 72 hours.',
					'ASAI WithdrawEU — Impending Refund Deadline: %d statutory withdrawal declarations are due for reimbursement within 72 hours.',
					$summary['impending'],
					'asai-withdraw-eu'
				),
				(int) $summary['impending']
			);
			printf(
				'<div class="notice notice-warning"><p><strong>%s</strong> <a href="%s" class="button button-small" style="margin-left:8px;">%s</a></p></div>',
				esc_html( $msg ),
				esc_url( $impending_url ),
				esc_html__( 'View Impending Deadlines', 'asai-withdraw-eu' )
			);
		}
	}

	/* ---------------------------------------------------------------------
	 * HPOS & Classic Order List Column.
	 * ------------------------------------------------------------------- */

	public static function add_order_column( array $columns ): array {
		$new_columns = array();
		foreach ( $columns as $key => $title ) {
			$new_columns[ $key ] = $title;
			if ( 'order_status' === $key ) {
				$new_columns['asai_wd_status'] = __( 'EU Withdrawal', 'asai-withdraw-eu' );
			}
		}
		if ( ! isset( $new_columns['asai_wd_status'] ) ) {
			$new_columns['asai_wd_status'] = __( 'EU Withdrawal', 'asai-withdraw-eu' );
		}
		return $new_columns;
	}

	public static function render_order_column( string $column, $order ): void {
		if ( 'asai_wd_status' !== $column ) {
			return;
		}
		if ( is_numeric( $order ) ) {
			$order = wc_get_order( (int) $order );
		}
		if ( ! $order instanceof WC_Order ) {
			return;
		}
		self::display_column_badge( $order );
	}

	public static function render_classic_order_column( string $column, int $post_id ): void {
		if ( 'asai_wd_status' !== $column ) {
			return;
		}
		$order = wc_get_order( $post_id );
		if ( $order instanceof WC_Order ) {
			self::display_column_badge( $order );
		}
	}

	private static function display_column_badge( WC_Order $order ): void {
		$status = $order->get_meta( Withdrawal_Service::ORDER_META_STATUS );
		if ( ! $status ) {
			echo '<span class="na">&ndash;</span>';
			return;
		}
		$url = admin_url( 'admin.php?page=asai-withdraw-eu&order_id=' . $order->get_id() );
		if ( 'resolved' === $status ) {
			printf( '<a href="%s" class="button button-small" style="color:#64748b;border-color:#cbd5e1;background:#f8fafc;" title="%s">%s</a>', esc_url( $url ), esc_attr__( 'Statutory withdrawal resolved for this order', 'asai-withdraw-eu' ), esc_html__( 'Resolved', 'asai-withdraw-eu' ) );
		} elseif ( 'possibly_late' === $status ) {
			printf( '<a href="%s" class="button button-small" style="color:#b45309;border-color:#b45309;" title="%s">%s</a>', esc_url( $url ), esc_attr__( 'Withdrawal requested (outside estimated window — review manually)', 'asai-withdraw-eu' ), esc_html__( 'Requested (Review)', 'asai-withdraw-eu' ) );
		} elseif ( 'partial_withdrawal' === $status ) {
			printf( '<a href="%s" class="button button-small" style="color:#0369a1;border-color:#0284c7;background:#f0f9ff;" title="%s">%s</a>', esc_url( $url ), esc_attr__( 'Partial statutory withdrawal requested for this order', 'asai-withdraw-eu' ), esc_html__( 'Partial Withdrawal', 'asai-withdraw-eu' ) );
		} else {
			printf( '<a href="%s" class="button button-small" style="color:#15803d;border-color:#16a34a;background:#f0fdf4;" title="%s">%s</a>', esc_url( $url ), esc_attr__( 'Full statutory withdrawal requested for this order', 'asai-withdraw-eu' ), esc_html__( 'Full Withdrawal', 'asai-withdraw-eu' ) );
		}
	}

	/* ---------------------------------------------------------------------
	 * Single Order Metabox.
	 * ------------------------------------------------------------------- */

	public static function add_order_metabox(): void {
		$screen = class_exists( '\Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController' )
			&& function_exists( 'wc_get_container' )
			&& wc_get_container()->get( \Automattic\WooCommerce\Internal\DataStores\Orders\CustomOrdersTableController::class )->custom_orders_table_usage_is_enabled()
			? wc_get_page_screen_id( 'shop_order' )
			: 'shop_order';

		add_meta_box(
			'asai_wd_order_metabox',
			__( 'EU Statutory Withdrawals', 'asai-withdraw-eu' ),
			array( __CLASS__, 'render_order_metabox' ),
			$screen,
			'side',
			'default'
		);
	}

	public static function render_order_metabox( $post_or_order_object ): void {
		$order = $post_or_order_object instanceof WC_Order ? $post_or_order_object : wc_get_order( $post_or_order_object->ID ?? 0 );
		if ( ! $order instanceof WC_Order ) {
			echo '<p>' . esc_html__( 'Order not found.', 'asai-withdraw-eu' ) . '</p>';
			return;
		}
		$requests = Request_Repository::for_order( $order->get_id() );
		if ( empty( $requests ) ) {
			echo '<p class="description">' . esc_html__( 'No statutory withdrawal declarations submitted for this order.', 'asai-withdraw-eu' ) . '</p>';
			return;
		}

		echo '<ul style="margin:0;padding-left:15px;">';
		foreach ( $requests as $req ) {
			$items       = json_decode( (string) $req->items_json, true ) ?: array();
			$is_partial  = ! empty( $req->is_partial );
			$scope_label = $is_partial ? __( 'Partial', 'asai-withdraw-eu' ) : __( 'Full', 'asai-withdraw-eu' );
			$scope_bg    = $is_partial ? '#e0f2fe' : '#dcfce7';
			$scope_color = $is_partial ? '#0369a1' : '#15803d';
			$scope_bdr   = $is_partial ? '#bae6fd' : '#bbf7d0';
			$dl_eval     = Request_Repository::evaluate_deadline( (string) ( $req->refund_due_gmt ?? '' ), (string) ( $req->status ?? '' ) );

			printf(
				'<li style="margin-bottom:10px;"><strong>%s</strong> <span style="display:inline-block;padding:1px 6px;font-size:10px;font-weight:600;border-radius:8px;background:%s;color:%s;border:1px solid %s;">%s</span><br /><small>%s &bull; <code>%s</code></small>',
				esc_html( ucfirst( str_replace( '_', ' ', (string) $req->status ) ) ),
				esc_attr( $scope_bg ),
				esc_attr( $scope_color ),
				esc_attr( $scope_bdr ),
				esc_html( $scope_label ),
				esc_html( $req->declared_at_gmt . ' UTC' ),
				esc_html( substr( (string) $req->uuid, 0, 13 ) . '...' )
			);
			if ( '' !== $dl_eval['label'] && 'resolved' !== $dl_eval['state'] && 'none' !== $dl_eval['state'] ) {
				$dl_color = Request_Repository::DEADLINE_OVERDUE === $dl_eval['state'] ? '#b91c1c' : ( Request_Repository::DEADLINE_IMPENDING === $dl_eval['state'] ? '#b45309' : '#15803d' );
				printf(
					'<br /><small style="color:%s;font-weight:600;">%s</small>',
					esc_attr( $dl_color ),
					esc_html( $dl_eval['label'] )
				);
			}
			if ( $items ) {
				echo '<ul style="margin:4px 0 0 10px;">';
				foreach ( $items as $it ) {
					$qty_str = (int) ( $it['qty'] ?? 0 );
					$of_str  = (int) ( $it['of'] ?? 0 );
					$display = ( $of_str > 0 && $of_str !== $qty_str )
						? sprintf( '%d of %d × %s', $qty_str, $of_str, (string) ( $it['name'] ?? '' ) )
						: sprintf( '%d × %s', $qty_str, (string) ( $it['name'] ?? '' ) );
					printf( '<li>%s</li>', esc_html( $display ) );
				}
				echo '</ul>';
			}
			echo '</li>';
		}
		echo '</ul>';
		printf( '<p><a href="%s" class="button button-secondary button-small">%s</a></p>', esc_url( admin_url( 'admin.php?page=asai-withdraw-eu&order_id=' . $order->get_id() ) ), esc_html__( 'View Full Details', 'asai-withdraw-eu' ) );
		do_action( 'asai_wd_order_metabox_after', $order, $requests );
	}

	/* ---------------------------------------------------------------------
	 * Action handlers.
	 * ------------------------------------------------------------------- */

	public static function handle_actions(): void {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing check only.
		if ( 'asai-withdraw-eu' !== $page ) {
			return;
		}
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		/**
		 * Allows companion extensions to process authenticated admin actions on the Withdrawals (EU) screen.
		 */
		do_action( 'asai_wd_admin_handle_action' );

		// Action: Resend Receipt.
		$get_action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing check; nonce verified immediately below.
		if ( 'resend_receipt' === $get_action && isset( $_GET['request_id'] ) ) {
			$req_id = absint( $_GET['request_id'] );
			if ( $req_id > 0 ) {
				check_admin_referer( 'asai_wd_resend_' . $req_id );
				$email = new Customer_Receipt();
				$sent  = $email->trigger( $req_id, true );
				$msg   = $sent ? 'receipt_sent' : 'receipt_failed';
				wp_safe_redirect( add_query_arg( array( 'page' => 'asai-withdraw-eu', 'msg' => $msg ), admin_url( 'admin.php' ) ) );
				exit;
			}
		}

		// Action: Mark Resolved.
		$post_action = isset( $_POST['asai_wd_admin_action'] ) ? sanitize_key( wp_unslash( $_POST['asai_wd_admin_action'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing -- nonce verified below.
		if ( 'resolve' === $post_action ) {
			check_admin_referer( 'asai_wd_resolve_request' );
			$req_id = isset( $_POST['request_id'] ) ? absint( $_POST['request_id'] ) : 0;
			$note   = isset( $_POST['resolve_note'] ) ? sanitize_textarea_field( wp_unslash( $_POST['resolve_note'] ) ) : '';
			if ( $req_id ) {
				Withdrawal_Service::resolve( $req_id, $note );
				wp_safe_redirect( add_query_arg( array( 'page' => 'asai-withdraw-eu', 'msg' => 'resolved' ), admin_url( 'admin.php' ) ) );
				exit;
			}
		}
	}

	/* ---------------------------------------------------------------------
	 * Page Render.
	 * ------------------------------------------------------------------- */

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( esc_html__( 'Unauthorized.', 'asai-withdraw-eu' ) );
		}

		// Read-only admin view filter parameters.
		$current_tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'requests'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$status       = isset( $_GET['status'] ) ? sanitize_key( wp_unslash( $_GET['status'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_deadline = isset( $_GET['deadline'] ) ? sanitize_key( wp_unslash( $_GET['deadline'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$deadline     = in_array( $raw_deadline, array( Request_Repository::DEADLINE_OVERDUE, Request_Repository::DEADLINE_IMPENDING, Request_Repository::DEADLINE_ACTIVE ), true ) ? $raw_deadline : '';
		$paged        = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$per_page     = 20;
		$filter_order = isset( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search       = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_from     = isset( $_GET['date_from'] ) ? sanitize_text_field( wp_unslash( $_GET['date_from'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$raw_to       = isset( $_GET['date_to'] ) ? sanitize_text_field( wp_unslash( $_GET['date_to'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$date_from    = 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_from ) ? $raw_from : '';
		$date_to      = 1 === preg_match( '/^\d{4}-\d{2}-\d{2}$/', $raw_to ) ? $raw_to : '';

		$now_ts           = time();
		$deadline_summary = Request_Repository::deadline_summary( $now_ts );
		$paginated        = Request_Repository::paginate( $paged, $per_page, $status, $filter_order, $search, $date_from, $date_to, $deadline, $now_ts );
		$requests         = $paginated['rows'];
		$total            = $paginated['total'];

		$total_pages = (int) ceil( $total / $per_page );
		$icon_file   = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
		$ver         = file_exists( $icon_file ) ? (string) filemtime( $icon_file ) : ASAI_WD_VERSION;
		$logo_url    = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $ver;

		$export_args = array( 'action' => 'asai_wd_export_csv' );
		if ( '' !== $status ) {
			$export_args['status'] = $status;
		}
		if ( '' !== $deadline ) {
			$export_args['deadline'] = $deadline;
		}
		if ( '' !== $search ) {
			$export_args['s'] = $search;
		}
		if ( '' !== $date_from ) {
			$export_args['date_from'] = $date_from;
		}
		if ( '' !== $date_to ) {
			$export_args['date_to'] = $date_to;
		}
		if ( $filter_order > 0 ) {
			$export_args['order_id'] = $filter_order;
		}
		$export_url = wp_nonce_url( add_query_arg( $export_args, admin_url( 'admin-post.php' ) ), 'asai_wd_export_csv' );
		$base_url   = admin_url( 'admin.php?page=asai-withdraw-eu' );
		?>
		<div class="wrap asai-wd-admin">
			<div class="asai-wd-admin-hero" style="background:#090d16;background:linear-gradient(135deg, #090d16 0%, #0f1e36 100%);padding:20px 24px;border-radius:12px;margin:15px 0 20px 0;display:flex;align-items:center;justify-content:space-between;border:1px solid rgba(56,189,248,0.25);box-shadow:0 10px 20px -5px rgba(15,23,42,0.18);">
				<div style="display:flex;align-items:center;gap:18px;">
					<img src="<?php echo esc_url( $logo_url ); ?>" alt="ASAI WithdrawEU Logo" style="width:58px;height:58px;border-radius:12px;box-shadow:0 6px 14px rgba(0,0,0,0.45);border:1px solid rgba(255,255,255,0.16);object-fit:cover;flex-shrink:0;" />
					<div>
						<h1 style="color:#ffffff;margin:0 0 4px 0;font-size:1.35rem;font-weight:700;letter-spacing:-0.02em;line-height:1.2;">
							ASAI WithdrawEU
							<span style="background:rgba(56,189,248,0.18);color:#38bdf8;font-size:0.75rem;padding:2px 8px;border-radius:9999px;font-weight:600;border:1px solid rgba(56,189,248,0.35);vertical-align:middle;margin-left:6px;">v<?php echo esc_html( ASAI_WD_VERSION ); ?></span>
						</h1>
						<p style="color:#94a3b8;margin:0;font-size:0.85rem;">
							<?php esc_html_e( 'EU Directive 2023/2673 Statutory Declarations & Cryptographic Audit Vault', 'asai-withdraw-eu' ); ?>
						</p>
						<span style="color:#64748b;font-size:0.75rem;display:block;margin-top:2px;">
							<?php esc_html_e( 'Designed under and by ASAI - Affinity Smart Ai | Patrick Matthews', 'asai-withdraw-eu' ); ?>
							&mdash;
							<a href="<?php echo esc_url( 'https://affinitysmartai.co.uk/' ); ?>" target="_blank" rel="noopener noreferrer" style="color:#38bdf8;text-decoration:none;font-weight:500;">affinitysmartai.co.uk</a>
						</span>
					</div>
				</div>
				<div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
					<?php if ( ! defined( 'ASAI_WD_PRO_VERSION' ) ) : ?>
						<a href="<?php echo esc_url( add_query_arg( 'tab', 'pro', $base_url ) ); ?>" class="button" style="background:rgba(56,189,248,0.14);color:#38bdf8;border-color:rgba(56,189,248,0.4);padding:4px 14px;height:auto;font-weight:600;">
							<?php esc_html_e( 'Pro Automation', 'asai-withdraw-eu' ); ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $export_url ); ?>" class="button button-primary" style="background:#2563eb;border-color:#1d4ed8;padding:4px 16px;height:auto;font-weight:600;">
						<?php esc_html_e( 'Export Immutable CSV', 'asai-withdraw-eu' ); ?>
					</a>
				</div>
			</div>

			<?php
			if ( isset( $_GET['msg'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display notice slug only.
				$msg = sanitize_key( wp_unslash( $_GET['msg'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( 'receipt_sent' === $msg ) {
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Customer receipt re-sent successfully.', 'asai-withdraw-eu' ) . '</p></div>';
				} elseif ( 'receipt_failed' === $msg ) {
					echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__( 'Failed to send customer receipt. Check mail server settings.', 'asai-withdraw-eu' ) . '</p></div>';
				} elseif ( 'resolved' === $msg ) {
					echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Withdrawal marked as resolved.', 'asai-withdraw-eu' ) . '</p></div>';
				} else {
					$ext_notice = (array) apply_filters( 'asai_wd_admin_notice', array(), $msg );
					if ( ! empty( $ext_notice['message'] ) ) {
						$ext_type = ( isset( $ext_notice['type'] ) && 'error' === $ext_notice['type'] ) ? 'notice-error' : 'notice-success';
						echo '<div class="notice ' . esc_attr( $ext_type ) . ' is-dismissible"><p>' . esc_html( (string) $ext_notice['message'] ) . '</p></div>';
					}
				}
			}

			$default_tabs = array(
				'requests' => __( 'Requests Log', 'asai-withdraw-eu' ),
				'audit'    => __( 'Audit Chain Integrity', 'asai-withdraw-eu' ),
			);
			if ( ! defined( 'ASAI_WD_PRO_VERSION' ) ) {
				$default_tabs['pro'] = __( 'Pro Automation', 'asai-withdraw-eu' );
			}
			$admin_tabs = (array) apply_filters( 'asai_wd_admin_tabs', $default_tabs );
			?>

			<nav class="nav-tab-wrapper woo-nav-tab-wrapper">
				<?php foreach ( $admin_tabs as $tab_slug => $tab_label ) : ?>
					<?php
					$clean_slug = sanitize_key( (string) $tab_slug );
					$tab_href   = 'requests' === $clean_slug ? $base_url : add_query_arg( 'tab', $clean_slug, $base_url );
					?>
					<a href="<?php echo esc_url( $tab_href ); ?>" class="nav-tab <?php echo $clean_slug === $current_tab ? 'nav-tab-active' : ''; ?>"><?php echo esc_html( (string) $tab_label ); ?></a>
				<?php endforeach; ?>
			</nav>

			<?php if ( 'audit' === $current_tab ) : ?>
				<?php Audit_Verify::render(); ?>
			<?php elseif ( 'pro' === $current_tab && ! defined( 'ASAI_WD_PRO_VERSION' ) ) : ?>
				<?php self::render_pro_overview(); ?>
			<?php elseif ( 'requests' !== $current_tab && isset( $admin_tabs[ $current_tab ] ) ) : ?>
				<?php do_action( 'asai_wd_render_admin_tab', $current_tab ); ?>
			<?php else : ?>
				<?php
				$overdue_link   = Request_Repository::DEADLINE_OVERDUE === $deadline ? $base_url : add_query_arg( 'deadline', Request_Repository::DEADLINE_OVERDUE, $base_url );
				$impending_link = Request_Repository::DEADLINE_IMPENDING === $deadline ? $base_url : add_query_arg( 'deadline', Request_Repository::DEADLINE_IMPENDING, $base_url );
				$active_link    = Request_Repository::DEADLINE_ACTIVE === $deadline ? $base_url : add_query_arg( 'deadline', Request_Repository::DEADLINE_ACTIVE, $base_url );
				?>
				<div class="asai-wd-deadline-panel" role="region" aria-label="<?php esc_attr_e( '14-Day Statutory Refund Countdown & Deadline Alerts', 'asai-withdraw-eu' ); ?>">
					<div class="asai-wd-deadline-header">
						<h2 class="asai-wd-deadline-title">
							<svg aria-hidden="true" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#0284c7" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
							<?php esc_html_e( '14-Day Statutory Refund Countdown & Deadline Monitor (Article 13(1) CRD)', 'asai-withdraw-eu' ); ?>
						</h2>
						<span class="asai-wd-live-clock" title="<?php esc_attr_e( 'Live synchronized UTC compliance clock', 'asai-withdraw-eu' ); ?>">
							<span class="asai-wd-live-dot" aria-hidden="true"></span>
							<span data-asai-live-utc><?php echo esc_html( gmdate( 'Y-m-d H:i:s', $now_ts ) . ' UTC' ); ?></span>
						</span>
					</div>

					<div class="asai-wd-deadline-grid">
						<a href="<?php echo esc_url( $overdue_link ); ?>" class="asai-wd-deadline-card asai-wd-deadline-card--overdue <?php echo $deadline_summary['overdue'] > 0 ? 'has-items' : ''; ?> <?php echo Request_Repository::DEADLINE_OVERDUE === $deadline ? 'is-selected' : ''; ?>">
							<span class="asai-wd-deadline-card-meta">
								<span class="asai-wd-deadline-card-label">
									<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
									<?php esc_html_e( 'Overdue Deadlines', 'asai-withdraw-eu' ); ?>
								</span>
								<span class="asai-wd-deadline-card-sub"><?php esc_html_e( 'Past 14-day statutory refund limit', 'asai-withdraw-eu' ); ?></span>
							</span>
							<span class="asai-wd-deadline-count"><?php echo esc_html( (string) $deadline_summary['overdue'] ); ?></span>
						</a>

						<a href="<?php echo esc_url( $impending_link ); ?>" class="asai-wd-deadline-card asai-wd-deadline-card--impending <?php echo $deadline_summary['impending'] > 0 ? 'has-items' : ''; ?> <?php echo Request_Repository::DEADLINE_IMPENDING === $deadline ? 'is-selected' : ''; ?>">
							<span class="asai-wd-deadline-card-meta">
								<span class="asai-wd-deadline-card-label">
									<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
									<?php esc_html_e( 'Impending (72h or less)', 'asai-withdraw-eu' ); ?>
								</span>
								<span class="asai-wd-deadline-card-sub"><?php esc_html_e( 'Reimbursement due within 3 days', 'asai-withdraw-eu' ); ?></span>
							</span>
							<span class="asai-wd-deadline-count"><?php echo esc_html( (string) $deadline_summary['impending'] ); ?></span>
						</a>

						<a href="<?php echo esc_url( $active_link ); ?>" class="asai-wd-deadline-card asai-wd-deadline-card--active <?php echo $deadline_summary['active'] > 0 ? 'has-items' : ''; ?> <?php echo Request_Repository::DEADLINE_ACTIVE === $deadline ? 'is-selected' : ''; ?>">
							<span class="asai-wd-deadline-card-meta">
								<span class="asai-wd-deadline-card-label">
									<svg aria-hidden="true" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
									<?php esc_html_e( 'Active Countdown Window', 'asai-withdraw-eu' ); ?>
								</span>
								<span class="asai-wd-deadline-card-sub"><?php esc_html_e( 'More than 72 hours remaining', 'asai-withdraw-eu' ); ?></span>
							</span>
							<span class="asai-wd-deadline-count"><?php echo esc_html( (string) $deadline_summary['active'] ); ?></span>
						</a>
					</div>

					<?php if ( $deadline_summary['overdue'] > 0 ) : ?>
						<div class="asai-wd-alert-banner asai-wd-alert-banner--overdue" role="alert">
							<div class="asai-wd-alert-banner-body">
								<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
								<span>
									<strong><?php esc_html_e( 'Overdue Statutory Refund Alert:', 'asai-withdraw-eu' ); ?></strong>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: count of overdue declarations */
											_n(
												'%d unresolved declaration has exceeded the 14-day reimbursement deadline under Article 13(1) CRD. Verify return shipment status and process reimbursement promptly.',
												'%d unresolved declarations have exceeded the 14-day reimbursement deadline under Article 13(1) CRD. Verify return shipment status and process reimbursements promptly.',
												$deadline_summary['overdue'],
												'asai-withdraw-eu'
											),
											(int) $deadline_summary['overdue']
										)
									);
									?>
								</span>
							</div>
							<?php if ( Request_Repository::DEADLINE_OVERDUE !== $deadline ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'deadline', Request_Repository::DEADLINE_OVERDUE, $base_url ) ); ?>" class="button button-small"><?php esc_html_e( 'Filter Overdue', 'asai-withdraw-eu' ); ?></a>
							<?php endif; ?>
						</div>
					<?php elseif ( $deadline_summary['impending'] > 0 ) : ?>
						<div class="asai-wd-alert-banner asai-wd-alert-banner--impending" role="status">
							<div class="asai-wd-alert-banner-body">
								<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
								<span>
									<strong><?php esc_html_e( 'Impending Refund Deadline Alert:', 'asai-withdraw-eu' ); ?></strong>
									<?php
									echo esc_html(
										sprintf(
											/* translators: %d: count of impending declarations */
											_n(
												'%d unresolved declaration reaches its statutory refund deadline within 72 hours.',
												'%d unresolved declarations reach their statutory refund deadline within 72 hours.',
												$deadline_summary['impending'],
												'asai-withdraw-eu'
											),
											(int) $deadline_summary['impending']
										)
									);
									?>
								</span>
							</div>
							<?php if ( Request_Repository::DEADLINE_IMPENDING !== $deadline ) : ?>
								<a href="<?php echo esc_url( add_query_arg( 'deadline', Request_Repository::DEADLINE_IMPENDING, $base_url ) ); ?>" class="button button-small"><?php esc_html_e( 'Filter Impending', 'asai-withdraw-eu' ); ?></a>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</div>

				<div class="asai-wd-filter-toolbar">
					<ul class="subsubsub" style="margin:0;">
						<li><a href="<?php echo esc_url( $base_url ); ?>" class="<?php echo ( '' === $status && '' === $deadline ) ? 'current' : ''; ?>"><?php esc_html_e( 'All', 'asai-withdraw-eu' ); ?></a> |</li>
						<li><a href="<?php echo esc_url( add_query_arg( 'status', 'received', $base_url ) ); ?>" class="<?php echo 'received' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'Received', 'asai-withdraw-eu' ); ?></a> |</li>
						<li><a href="<?php echo esc_url( add_query_arg( 'status', 'possibly_late', $base_url ) ); ?>" class="<?php echo 'possibly_late' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'Possibly Late', 'asai-withdraw-eu' ); ?></a> |</li>
						<li><a href="<?php echo esc_url( add_query_arg( 'status', 'manual_review', $base_url ) ); ?>" class="<?php echo 'manual_review' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'Manual Review', 'asai-withdraw-eu' ); ?></a> |</li>
						<li><a href="<?php echo esc_url( add_query_arg( 'status', 'resolved', $base_url ) ); ?>" class="<?php echo 'resolved' === $status ? 'current' : ''; ?>"><?php esc_html_e( 'Resolved', 'asai-withdraw-eu' ); ?></a></li>
					</ul>

					<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" class="asai-wd-filter-form">
						<input type="hidden" name="page" value="asai-withdraw-eu" />
						<?php if ( '' !== $status ) : ?>
							<input type="hidden" name="status" value="<?php echo esc_attr( $status ); ?>" />
						<?php endif; ?>
						<?php if ( '' !== $deadline ) : ?>
							<input type="hidden" name="deadline" value="<?php echo esc_attr( $deadline ); ?>" />
						<?php endif; ?>
						<?php if ( $filter_order > 0 ) : ?>
							<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $filter_order ); ?>" />
						<?php endif; ?>
						<label class="screen-reader-text" for="asai-wd-date-from"><?php esc_html_e( 'From date', 'asai-withdraw-eu' ); ?></label>
						<input type="date" id="asai-wd-date-from" name="date_from" value="<?php echo esc_attr( $date_from ); ?>" title="<?php esc_attr_e( 'Declared from date (UTC)', 'asai-withdraw-eu' ); ?>" />
						<label class="screen-reader-text" for="asai-wd-date-to"><?php esc_html_e( 'To date', 'asai-withdraw-eu' ); ?></label>
						<input type="date" id="asai-wd-date-to" name="date_to" value="<?php echo esc_attr( $date_to ); ?>" title="<?php esc_attr_e( 'Declared to date (UTC)', 'asai-withdraw-eu' ); ?>" />
						<label class="screen-reader-text" for="asai-wd-search-input"><?php esc_html_e( 'Search declarations', 'asai-withdraw-eu' ); ?></label>
						<input type="search" id="asai-wd-search-input" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search UUID, Order #, Name, Email...', 'asai-withdraw-eu' ); ?>" style="min-width:220px;" />
						<button type="submit" class="button"><?php esc_html_e( 'Filter', 'asai-withdraw-eu' ); ?></button>
						<?php if ( '' !== $search || '' !== $date_from || '' !== $date_to || '' !== $deadline || $filter_order > 0 ) : ?>
							<a href="<?php echo esc_url( $base_url ); ?>" class="button button-link"><?php esc_html_e( 'Reset', 'asai-withdraw-eu' ); ?></a>
						<?php endif; ?>
					</form>
				</div>

				<table class="wp-list-table widefat striped asai-wd-requests-table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Reference', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Order', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Customer', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Declared (UTC)', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Refund Due & Countdown', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Scope', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Status', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Withdrawn Items', 'asai-withdraw-eu' ); ?></th>
							<th><?php esc_html_e( 'Actions', 'asai-withdraw-eu' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php if ( empty( $requests ) ) : ?>
							<tr><td colspan="9"><?php esc_html_e( 'No withdrawal declarations found.', 'asai-withdraw-eu' ); ?></td></tr>
						<?php else : ?>
							<?php foreach ( $requests as $req ) : ?>
								<?php
								$items      = json_decode( (string) $req->items_json, true ) ?: array();
								$order      = $req->order_id ? wc_get_order( (int) $req->order_id ) : null;
								$is_partial = ! empty( $req->is_partial );
								$parts      = array();
								foreach ( $items as $it ) {
									$qty_str = (int) ( $it['qty'] ?? 0 );
									$of_str  = (int) ( $it['of'] ?? 0 );
									$desc    = ( $of_str > 0 && $of_str !== $qty_str ) ? sprintf( '%d of %d', $qty_str, $of_str ) : (string) $qty_str;
									$desc   .= ' × ' . ( $it['name'] ?? '' );
									if ( ! empty( $it['sku'] ) ) {
										$desc .= ' [SKU: ' . $it['sku'] . ']';
									}
									if ( ! empty( $it['line_total'] ) ) {
										$desc .= ' (' . wp_strip_all_tags( $it['line_total'] ) . ')';
									}
									$parts[] = $desc;
								}
								$item_summary = implode( "\n", $parts );
								$dl_eval      = Request_Repository::evaluate_deadline( (string) ( $req->refund_due_gmt ?? '' ), (string) ( $req->status ?? '' ), $now_ts );
								?>
								<tr>
									<td><code title="<?php echo esc_attr( (string) $req->uuid ); ?>"><?php echo esc_html( substr( (string) $req->uuid, 0, 8 ) . '...' ); ?></code></td>
									<td>
										<?php if ( $order ) : ?>
											<a href="<?php echo esc_url( $order->get_edit_order_url() ); ?>">#<?php echo esc_html( $order->get_order_number() ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $req->order_reference ?: '—' ); ?> <span class="badge"><?php esc_html_e( 'Manual', 'asai-withdraw-eu' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<strong><?php echo esc_html( (string) $req->customer_name ); ?></strong><br />
										<small><?php echo esc_html( Frontend::mask_email( (string) $req->customer_email ) ); ?></small>
									</td>
									<td>
										<?php echo esc_html( (string) $req->declared_at_gmt ); ?>
										<?php if ( null !== $req->timely ) : ?>
											<br />
											<?php if ( 1 === (int) $req->timely ) : ?>
												<span class="asai-wd-timely-pill asai-wd-timely-pill--yes"><?php esc_html_e( 'Timely Declaration', 'asai-withdraw-eu' ); ?></span>
											<?php else : ?>
												<span class="asai-wd-timely-pill asai-wd-timely-pill--no"><?php esc_html_e( 'Late Submission', 'asai-withdraw-eu' ); ?></span>
											<?php endif; ?>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( ! empty( $req->refund_due_gmt ) ) : ?>
											<strong><?php echo esc_html( substr( (string) $req->refund_due_gmt, 0, 16 ) . ' UTC' ); ?></strong>
											<?php if ( 'resolved' === $dl_eval['state'] ) : ?>
												<br />
												<span class="asai-wd-cd-pill asai-wd-cd--resolved">
													<svg aria-hidden="true" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
													<span><?php esc_html_e( 'Resolved', 'asai-withdraw-eu' ); ?></span>
												</span>
											<?php elseif ( 'none' !== $dl_eval['state'] ) : ?>
												<br />
												<span class="asai-wd-cd-pill asai-wd-cd--<?php echo esc_attr( $dl_eval['state'] ); ?>" data-asai-due-ts="<?php echo esc_attr( (string) $dl_eval['due_ts'] ); ?>" data-deadline-state="<?php echo esc_attr( $dl_eval['state'] ); ?>">
													<svg aria-hidden="true" width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
													<span class="asai-wd-cd-text"><?php echo esc_html( $dl_eval['label'] ); ?></span>
												</span>
											<?php endif; ?>
										<?php else : ?>
											—
										<?php endif; ?>
									</td>
									<td>
										<?php if ( 'manual' === ( $req->channel ?? '' ) ) : ?>
											<span class="asai-scope-badge" style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;border-radius:12px;background:#f1f5f9;color:#475569;border:1px solid #cbd5e1;">
												<?php esc_html_e( 'Manual', 'asai-withdraw-eu' ); ?>
											</span>
										<?php elseif ( $is_partial ) : ?>
											<span class="asai-scope-badge" style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;border-radius:12px;background:#eff6ff;color:#1d4ed8;border:1px solid #bfdbfe;cursor:help;" title="<?php echo esc_attr( $item_summary ); ?>">
												<?php esc_html_e( 'Partial', 'asai-withdraw-eu' ); ?>
											</span>
										<?php else : ?>
											<span class="asai-scope-badge" style="display:inline-block;padding:2px 8px;font-size:11px;font-weight:600;border-radius:12px;background:#f0fdf4;color:#15803d;border:1px solid #bbf7d0;cursor:help;" title="<?php echo esc_attr( $item_summary ); ?>">
												<?php esc_html_e( 'Full Order', 'asai-withdraw-eu' ); ?>
											</span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( 'possibly_late' === $req->status ) : ?>
											<span style="color:#b45309;font-weight:600;"><?php esc_html_e( 'Possibly Late', 'asai-withdraw-eu' ); ?></span>
										<?php elseif ( 'manual_review' === $req->status ) : ?>
											<span style="color:#d97706;font-weight:600;"><?php esc_html_e( 'Manual Review', 'asai-withdraw-eu' ); ?></span>
										<?php elseif ( 'resolved' === $req->status ) : ?>
											<span style="color:#6b7280;"><?php esc_html_e( 'Resolved', 'asai-withdraw-eu' ); ?></span>
										<?php else : ?>
											<span style="color:#15803d;font-weight:600;"><?php esc_html_e( 'Received', 'asai-withdraw-eu' ); ?></span>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( ! empty( $items ) ) : ?>
											<ul style="margin:0;padding-left:15px;" title="<?php echo esc_attr( $item_summary ); ?>">
												<?php foreach ( $items as $it ) : ?>
													<?php
													$qty_str = (int) ( $it['qty'] ?? 0 );
													$of_str  = (int) ( $it['of'] ?? 0 );
													$display = ( $of_str > 0 && $of_str !== $qty_str )
														? sprintf( '%d of %d × %s', $qty_str, $of_str, (string) ( $it['name'] ?? '' ) )
														: sprintf( '%d × %s', $qty_str, (string) ( $it['name'] ?? '' ) );
													?>
													<li>
														<strong><?php echo esc_html( $display ); ?></strong>
														<?php if ( ! empty( $it['sku'] ) ) : ?>
															<small style="color:#6b7280;">(SKU: <?php echo esc_html( (string) $it['sku'] ); ?>)</small>
														<?php endif; ?>
													</li>
												<?php endforeach; ?>
											</ul>
										<?php elseif ( $req->message ) : ?>
											<em><?php echo esc_html( mb_substr( (string) $req->message, 0, 60 ) . '...' ); ?></em>
										<?php else : ?>
											—
										<?php endif; ?>
									</td>
									<td>
										<?php if ( $req->order_id ) : ?>
											<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=asai-withdraw-eu&action=resend_receipt&request_id=' . (int) $req->id ), 'asai_wd_resend_' . (int) $req->id ) ); ?>" class="button button-small" title="<?php esc_attr_e( 'Resend durable-medium receipt to customer billing email', 'asai-withdraw-eu' ); ?>"><?php esc_html_e( 'Resend Receipt', 'asai-withdraw-eu' ); ?></a>
										<?php endif; ?>
										<?php if ( 'resolved' !== $req->status ) : ?>
											<?php $resolve_box_id = 'asai-resolve-box-' . (int) $req->id; ?>
											<button type="button" class="button button-small" data-asai-resolve-open="<?php echo esc_attr( $resolve_box_id ); ?>"><?php esc_html_e( 'Resolve', 'asai-withdraw-eu' ); ?></button>
											<div id="<?php echo esc_attr( $resolve_box_id ); ?>" hidden style="margin-top:8px;padding:8px;background:#f3f4f6;border-radius:4px;">
												<form method="post">
													<?php wp_nonce_field( 'asai_wd_resolve_request' ); ?>
													<input type="hidden" name="asai_wd_admin_action" value="resolve" />
													<input type="hidden" name="request_id" value="<?php echo esc_attr( (string) (int) $req->id ); ?>" />
													<input type="text" name="resolve_note" placeholder="<?php esc_attr_e( 'Resolution note...', 'asai-withdraw-eu' ); ?>" aria-label="<?php esc_attr_e( 'Resolution note', 'asai-withdraw-eu' ); ?>" style="width:100%;margin-bottom:4px;" required />
													<button type="submit" class="button button-primary button-small"><?php esc_html_e( 'Confirm', 'asai-withdraw-eu' ); ?></button>
													<button type="button" class="button button-small" data-asai-resolve-close="<?php echo esc_attr( $resolve_box_id ); ?>"><?php esc_html_e( 'Cancel', 'asai-withdraw-eu' ); ?></button>
												</form>
											</div>
										<?php endif; ?>
										<?php do_action( 'asai_wd_request_row_actions', $req, $order ); ?>
									</td>
								</tr>
							<?php endforeach; ?>
						<?php endif; ?>
					</tbody>
				</table>
				<?php do_action( 'asai_wd_requests_after_table', $requests ); ?>

				<?php if ( $total_pages > 1 ) : ?>
					<div class="tablenav"><div class="tablenav-pages">
						<?php
						echo wp_kses_post(
							(string) paginate_links(
								array(
									'base'    => add_query_arg( 'paged', '%#%' ),
									'format'  => '',
									'current' => $paged,
									'total'   => $total_pages,
								)
							)
						);
						?>
					</div></div>
				<?php endif; ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Render non-intrusive Pro Automation overview inside the plugin's own Withdrawals (EU) tab when Pro is not active.
	 */
	private static function render_pro_overview(): void {
		$pro_url = (string) apply_filters( 'asai_wd_pro_upgrade_url', 'https://affinitysmartai.co.uk/' );
		?>
		<div style="background:#ffffff;border:1px solid #dcdcde;border-radius:10px;padding:26px 30px;margin-top:18px;max-width:980px;">
			<div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:16px;border-bottom:1px solid #e2e8f0;padding-bottom:18px;margin-bottom:20px;">
				<div>
					<span style="display:inline-block;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.06em;color:#1d4ed8;background:#eff6ff;border:1px solid #bfdbfe;padding:3px 10px;border-radius:999px;margin-bottom:8px;">
						<?php esc_html_e( 'Optional Commercial Add-On', 'asai-withdraw-eu' ); ?>
					</span>
					<h2 style="margin:0 0 6px;font-size:1.3rem;color:#0f172a;"><?php esc_html_e( 'ASAI WithdrawEU Pro — Refund, RMA & 24-Language Automation', 'asai-withdraw-eu' ); ?></h2>
					<p style="margin:0;color:#475569;font-size:0.92rem;max-width:680px;">
						<?php esc_html_e( 'Eliminate manual refund calculations, email tracking threads, and legal translation work while preserving 100% of your existing withdrawal declarations and HMAC-SHA256 audit history.', 'asai-withdraw-eu' ); ?>
					</p>
				</div>
				<a href="<?php echo esc_url( $pro_url ); ?>" target="_blank" rel="noopener noreferrer" class="button button-primary button-large" style="background:#0f172a;border-color:#0f172a;font-weight:600;">
					<?php esc_html_e( 'Explore ASAI WithdrawEU Pro', 'asai-withdraw-eu' ); ?>
				</a>
			</div>

			<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px;">
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
					<strong style="display:block;color:#0f172a;margin-bottom:6px;"><?php esc_html_e( '1. One-Click Gateway Refunds & Deductions (Art. 13 & 14 CRD)', 'asai-withdraw-eu' ); ?></strong>
					<p style="margin:0;font-size:13px;color:#475569;line-height:1.55;"><?php esc_html_e( 'Execute partial or full reimbursements via Stripe, WooPayments, PayPal, Mollie, or Klarna with automatic Art. 13(2) standard shipping caps and Art. 14(2) diminished-value deductions.', 'asai-withdraw-eu' ); ?></p>
				</div>
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
					<strong style="display:block;color:#0f172a;margin-bottom:6px;"><?php esc_html_e( '2. Self-Service Customer RMA Portal (Art. 13(3) CRD)', 'asai-withdraw-eu' ); ?></strong>
					<p style="margin:0;font-size:13px;color:#475569;line-height:1.55;"><?php esc_html_e( 'Customers print RMA return slips and upload return carrier tracking numbers or proof-of-postage files into a non-public, SHA-256 verified evidence vault.', 'asai-withdraw-eu' ); ?></p>
				</div>
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
					<strong style="display:block;color:#0f172a;margin-bottom:6px;"><?php esc_html_e( '3. Official EUR-Lex 24-Language EU Statutory Pack', 'asai-withdraw-eu' ); ?></strong>
					<p style="margin:0;font-size:13px;color:#475569;line-height:1.55;"><?php esc_html_e( 'Verified Directive (EU) 2023/2673 Article 11a phrasing across all 24 official EU languages with WPML, Polylang, TranslatePress, and order billing-country auto-matching.', 'asai-withdraw-eu' ); ?></p>
				</div>
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
					<strong style="display:block;color:#0f172a;margin-bottom:6px;"><?php esc_html_e( '4. Slack, Teams & Signed Webhook Escalations', 'asai-withdraw-eu' ); ?></strong>
					<p style="margin:0;font-size:13px;color:#475569;line-height:1.55;"><?php esc_html_e( 'Automated 72h, 24h, and Overdue statutory refund alerts pushed directly to Slack, Microsoft Teams, Zapier, Make, or your ERP.', 'asai-withdraw-eu' ); ?></p>
				</div>
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
					<strong style="display:block;color:#0f172a;margin-bottom:6px;"><?php esc_html_e( '5. Printable Legal Evidentiary Dossiers & SLA Analytics', 'asai-withdraw-eu' ); ?></strong>
					<p style="margin:0;font-size:13px;color:#475569;line-height:1.55;"><?php esc_html_e( 'One-click audit-verified PDF/print compliance dossiers for chargeback and dispute defense, plus SKU withdrawal rate and 14-day SLA reporting.', 'asai-withdraw-eu' ); ?></p>
				</div>
				<div style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:16px;">
					<strong style="display:block;color:#0f172a;margin-bottom:6px;"><?php esc_html_e( '6. Priority Commercial SLA Support', 'asai-withdraw-eu' ); ?></strong>
					<p style="margin:0;font-size:13px;color:#475569;line-height:1.55;"><?php esc_html_e( 'Direct commercial technical support and automatic one-click WordPress updates for single stores, multi-brand operators, and agencies.', 'asai-withdraw-eu' ); ?></p>
				</div>
			</div>
		</div>
		<?php
	}
}

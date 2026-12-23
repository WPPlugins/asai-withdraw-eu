<?php
/**
 * Front-end: footer button, shortcodes, multi-step form controller.
 *
 * Works without JavaScript (server-rendered POST steps). All state that matters
 * lives server-side; the browser only holds a nonce and an opaque step token.
 *
 * @package ASAI\WithdrawEU
 */

namespace ASAI\WithdrawEU;

use DateTimeImmutable;
use DateTimeZone;
use WC_Order;

defined( 'ABSPATH' ) || exit;

final class Frontend {

	/** Minimum wall time for a verification response, to blunt timing oracles. */
	private const VERIFY_FLOOR_MS = 600;

	/** @var array{name:string, data:array, error:string} */
	private static array $view = array(
		'name'  => '',
		'data'  => array(),
		'error' => '',
	);

	public static function register(): void {
		add_shortcode( 'asai_withdrawal_form', array( __CLASS__, 'shortcode_form' ) );
		add_shortcode( 'asai_withdrawal_button', array( __CLASS__, 'shortcode_button' ) );
		add_action( 'template_redirect', array( __CLASS__, 'controller' ), 5 );
		add_action( 'wp_footer', array( __CLASS__, 'footer_button' ), 20 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'assets' ) );

		// Deep linking & My Account integration
		add_filter( 'woocommerce_my_account_my_orders_actions', array( __CLASS__, 'add_my_account_order_action' ), 10, 2 );
		add_action( 'woocommerce_order_details_after_order_table', array( __CLASS__, 'render_order_details_withdrawal_box' ) );

		// Never allow the withdrawal page to automatically appear as a navigation menu item
		add_filter( 'wp_page_menu_args', array( __CLASS__, 'exclude_page_from_fallback_menu' ) );
		add_filter( 'wp_list_pages_excludes', array( __CLASS__, 'exclude_page_from_list_pages' ) );
	}

	/**
	 * Add "Withdraw" action button directly in My Account > Orders table.
	 *
	 * @param array<string, array> $actions
	 * @param WC_Order             $order
	 * @return array<string, array>
	 */
	public static function add_my_account_order_action( array $actions, WC_Order $order ): array {
		if ( ! Geo::is_visitor_eligible() || ! Order_Verifier::is_eligible( $order ) ) {
			return $actions;
		}
		$page_url = Settings::page_url();
		if ( '' !== $page_url ) {
			$actions['asai_wd_withdraw'] = array(
				'url'  => add_query_arg( 'order_id', $order->get_id(), $page_url ),
				'name' => __( 'Withdraw from Contract', 'asai-withdraw-eu' ),
			);
		}
		return $actions;
	}

	/**
	 * Render statutory withdrawal notice with 1-click link on Order Received / View Order page.
	 *
	 * @param WC_Order $order
	 */
	public static function render_order_details_withdrawal_box( WC_Order $order ): void {
		if ( ! Geo::is_visitor_eligible() || ! Order_Verifier::is_eligible( $order ) ) {
			return;
		}
		$page_url = Settings::page_url();
		if ( '' === $page_url ) {
			return;
		}
		$withdraw_url = add_query_arg(
			array(
				'order_id' => $order->get_id(),
				'order_number' => $order->get_order_number(),
			),
			$page_url
		);
		?>
		<div class="asai-wd-order-notice" style="margin:24px 0;padding:16px 20px;background:#f8fafc;border:1px solid #e2e8f0;border-left:4px solid #3b82f6;border-radius:8px;">
			<h4 style="margin:0 0 6px 0;color:#0f172a;font-size:1rem;display:flex;align-items:center;gap:8px;">
				<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1d4ed8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
				<?php esc_html_e( 'EU Statutory Right of Withdrawal', 'asai-withdraw-eu' ); ?>
			</h4>
			<p style="margin:0 0 10px 0;font-size:0.875rem;color:#475569;line-height:1.5;">
				<?php esc_html_e( 'Under Directive (EU) 2023/2673, you have the right to withdraw from this contract within 14 days without giving any reason. You can declare your withdrawal online in a few clicks.', 'asai-withdraw-eu' ); ?>
			</p>
			<a href="<?php echo esc_url( $withdraw_url ); ?>" class="button button-small" style="background:#0f172a;color:#ffffff;border-radius:6px;text-decoration:none;font-size:0.8125rem;padding:6px 14px;display:inline-block;">
				<?php esc_html_e( 'Withdraw from this order', 'asai-withdraw-eu' ); ?> &rarr;
			</a>
		</div>
		<?php
	}

	/* ---------------------------------------------------------------------
	 * Button.
	 * ------------------------------------------------------------------- */

	public static function button_html( string $label = '', string $class = '' ): string {
		if ( ! Geo::is_visitor_eligible() ) {
			return '';
		}
		$url = Settings::page_url();
		if ( '' === $url ) {
			return '';
		}
		$label     = '' !== $label ? $label : (string) Settings::get( 'button_label' );
		$icon_file = ASAI_WD_DIR . 'assets/images/asai-logo-shield.png';
		$ver       = file_exists( $icon_file ) ? (string) filemtime( $icon_file ) : ASAI_WD_VERSION;
		$icon_url  = ASAI_WD_URL . 'assets/images/asai-logo-shield.png?v=' . $ver;

		return sprintf(
			'<a class="asai-wd-button %s" href="%s"><img src="%s" alt="" class="asai-wd-button-logo" width="26" height="26" /><span class="asai-wd-button-text">%s</span></a>',
			esc_attr( trim( $class ) ),
			esc_url( $url ),
			esc_url( $icon_url ),
			esc_html( $label )
		);
	}

	public static function footer_button(): void {
		if ( ! Settings::bool( 'footer_button' ) || ! Geo::is_visitor_eligible() || self::is_form_page() ) {
			return;
		}
		$html = self::button_html();
		if ( '' !== $html ) {
			$pos = sanitize_html_class( (string) Settings::get( 'button_position' ) );
			echo '<div class="asai-wd-footer asai-wd-footer--' . esc_attr( $pos ) . '" role="region" aria-label="' . esc_attr__( 'Contract withdrawal', 'asai-withdraw-eu' ) . '">' . $html . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in button_html().
		}
	}

	/**
	 * Prevent the withdrawal page from automatically appearing in fallback navigation menus.
	 *
	 * @param array $args Arguments for wp_page_menu.
	 * @return array
	 */
	public static function exclude_page_from_fallback_menu( array $args ): array {
		$page_id = Settings::page_id();
		if ( $page_id ) {
			$exclude   = isset( $args['exclude'] ) && '' !== $args['exclude'] ? explode( ',', (string) $args['exclude'] ) : array();
			$exclude[] = $page_id;
			$args['exclude'] = implode( ',', array_unique( array_filter( array_map( 'intval', $exclude ) ) ) ); // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- wp_page_menu_args filter key, not WP_Query.
		}
		return $args;
	}

	/**
	 * Prevent the withdrawal page from appearing in wp_list_pages() calls.
	 *
	 * @param array $exclude_array Array of excluded IDs.
	 * @return array
	 */
	public static function exclude_page_from_list_pages( array $exclude_array ): array {
		$page_id = Settings::page_id();
		if ( $page_id && ! in_array( $page_id, $exclude_array, true ) ) {
			$exclude_array[] = $page_id;
		}
		return $exclude_array;
	}

	/**
	 * @param array|string $atts Shortcode attributes.
	 */
	public static function shortcode_button( $atts ): string {
		$atts  = shortcode_atts(
			array(
				'label' => '',
				'class' => '',
			),
			(array) $atts,
			'asai_withdrawal_button'
		);
		$classes = array_filter( array_map( 'sanitize_html_class', preg_split( '/\s+/', (string) $atts['class'] ) ?: array() ) );
		return self::button_html( sanitize_text_field( (string) $atts['label'] ), implode( ' ', $classes ) );
	}

	public static function assets(): void {
		wp_register_style( 'asai-wd', ASAI_WD_URL . 'assets/css/withdrawal.css', array(), ASAI_WD_VERSION );
		if ( Settings::bool( 'footer_button' ) || self::is_form_page() ) {
			wp_enqueue_style( 'asai-wd' );
		}
		if ( self::is_form_page() ) {
			wp_enqueue_script( 'asai-wd', ASAI_WD_URL . 'assets/js/withdrawal.js', array(), ASAI_WD_VERSION, array( 'in_footer' => true, 'strategy' => 'defer' ) );
			wp_localize_script(
				'asai-wd',
				'asaiWd',
				array(
					'summaryEmpty' => __( 'No items selected yet.', 'asai-withdraw-eu' ),
					'summaryLabel' => __( 'You are withdrawing:', 'asai-withdraw-eu' ),
				)
			);
		}
	}

	public static function is_form_page(): bool {
		if ( ! is_singular() ) {
			return false;
		}
		$post = get_post();
		if ( ! $post ) {
			return false;
		}
		return (int) $post->ID === Settings::page_id() || has_shortcode( (string) $post->post_content, 'asai_withdrawal_form' );
	}

	/* ---------------------------------------------------------------------
	 * Controller.
	 * ------------------------------------------------------------------- */

	public static function controller(): void {
		if ( ! self::is_form_page() ) {
			return;
		}

		// Never cache this page: it contains nonces and per-customer order data.
		if ( ! defined( 'DONOTCACHEPAGE' ) ) {
			define( 'DONOTCACHEPAGE', true ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- standard WP page-cache bypass constant.
		}
		nocache_headers();
		if ( ! headers_sent() ) {
			header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0, private' );
			header( 'X-Content-Type-Options: nosniff' );
			header( 'X-Frame-Options: SAMEORIGIN' );
			header( "Content-Security-Policy: frame-ancestors 'self'" );
			header( 'Referrer-Policy: same-origin' );
			// TODO(security): A full script-src CSP is left to the site owner; a plugin
			// cannot set one on a themed page without breaking theme/other plugin scripts.
		}

		// Capture the declaration moment as early as possible in the request.
		$now = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );

		// Article 11a(1) CRD safeguard: Never block direct access to /withdrawal/, magic links, POST submissions,
		// or traveling EU/EEA residents browsing via non-EU IPs or VPNs. Geo-targeting only filters the passive
		// floating storefront button when explicitly enabled.

		$route_method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		/**
		 * Allows companion extensions to handle custom self-service views on the withdrawal endpoint (e.g. RMA portals).
		 *
		 * @param array{name:string, error?:string, data?:array}|null $custom_view Custom view payload or null.
		 * @param string                                              $method      HTTP request method.
		 * @param DateTimeImmutable                                   $now         Request UTC timestamp.
		 */
		$custom_view = apply_filters( 'asai_wd_frontend_route', null, $route_method, $now );
		if ( is_array( $custom_view ) && ! empty( $custom_view['name'] ) ) {
			self::$view = array(
				'name'  => sanitize_key( (string) $custom_view['name'] ),
				'error' => isset( $custom_view['error'] ) ? sanitize_key( (string) $custom_view['error'] ) : '',
				'data'  => isset( $custom_view['data'] ) && is_array( $custom_view['data'] ) ? $custom_view['data'] : array(),
			);
			return;
		}

		// Handle inbound magic link access token.
		if ( isset( $_GET['asai_wd_access'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- single-use cryptographic magic link token.
			$access_token = sanitize_key( wp_unslash( $_GET['asai_wd_access'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$consumed     = Magic_Link::consume( $access_token );
			if ( $consumed ) {
				$order = wc_get_order( (int) $consumed['order_id'] );
				if ( $order instanceof WC_Order && Order_Verifier::is_eligible( $order ) ) {
					Audit_Log::append(
						0,
						'magic_link_verified',
						array(
							'order_id'   => $order->get_id(),
							'ip'         => Request_Context::ip_for_storage(),
							'user_agent' => Request_Context::user_agent(),
						)
					);
					self::show_step_two( $order, Step_Token::issue( $order->get_id(), (array) $consumed['context'] ) );
					return;
				}
			}
			self::$view['name']  = 'step-1';
			self::$view['error'] = 'expired';
			return;
		}

		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_key( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
		if ( 'POST' !== $method || empty( $_POST['asai_wd_action'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Missing -- routing check only; POST handlers verify per-action nonces below.
			// Auto-jump to Step 2 if logged-in customer clicks a link for their own order (1-click from My Account / Order view)
			if ( is_user_logged_in() && ! empty( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only deep link verified against current user ownership.
				$param_order_id = absint( $_GET['order_id'] ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$owned_order    = Order_Verifier::verify_owned( $param_order_id, get_current_user_id() );
				if ( $owned_order instanceof WC_Order ) {
					$context = array(
						'name'    => trim( $owned_order->get_billing_first_name() . ' ' . $owned_order->get_billing_last_name() ),
						'email'   => $owned_order->get_billing_email(),
						'channel' => 'account_direct',
					);
					self::show_step_two( $owned_order, Step_Token::issue( $owned_order->get_id(), $context ) );
					return;
				}
			}

			// Pre-populate sticky data from user account & query params
			$sticky = array( 'name' => '', 'email' => '', 'order' => '' );
			if ( is_user_logged_in() ) {
				$user = wp_get_current_user();
				$name = trim( $user->first_name . ' ' . $user->last_name );
				if ( '' === $name ) {
					$name = $user->display_name;
				}
				$sticky['name']  = $name;
				$sticky['email'] = $user->user_email;
			}
			if ( ! empty( $_GET['order_number'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only form prefill.
				$sticky['order'] = sanitize_text_field( wp_unslash( $_GET['order_number'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			} elseif ( ! empty( $_GET['order_id'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only form prefill.
				$sticky['order'] = sanitize_text_field( wp_unslash( $_GET['order_id'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
			self::$view['data']['sticky'] = $sticky;

			$view_param = isset( $_GET['asai_wd'] ) ? sanitize_key( wp_unslash( $_GET['asai_wd'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( 'manual' === $view_param && Settings::bool( 'manual_fallback' ) ) {
				self::$view['name'] = 'manual';
			} elseif ( 'human' === $view_param && Settings::bool( 'human_support' ) ) {
				self::$view['name'] = 'human';
			} else {
				self::$view['name'] = 'step-1';
			}
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['asai_wd_action'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Missing -- verified per action below.
		switch ( $action ) {
			case 'verify':
				self::handle_verify( $now );
				break;
			case 'confirm':
				self::handle_confirm( $now );
				break;
			case 'manual':
				self::handle_manual( $now );
				break;
			case 'human_request':
				self::handle_human_request( $now );
				break;
			default:
				self::$view['name'] = 'step-1';
		}
	}

	private static function handle_verify( DateTimeImmutable $now ): void {
		$start = microtime( true );
		self::$view['name'] = 'step-1';

		if (
			! isset( $_POST['_asai_wd_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_asai_wd_nonce'] ) ), 'asai_wd_verify' )
		) {
			self::$view['error'] = 'session';
			return;
		}

		$honeypot = isset( $_POST['asai_wd_website'] ) ? (string) wp_unslash( $_POST['asai_wd_website'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- honeypot checked only for emptiness.
		$human_ts = isset( $_POST['asai_wd_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['asai_wd_ts'] ) ) : '';

		$ip = Request_Context::ip();
		if ( ! self::human_ok( $honeypot, $human_ts ) ) {
			self::pad( $start );
			self::$view['error'] = 'no_match';
			return;
		}
		if ( ! Rate_Limiter::hit( 'verify_ip|' . $ip, Settings::int( 'rate_ip_attempts' ), Settings::int( 'rate_ip_window', 1, 1440 ) * MINUTE_IN_SECONDS ) ) {
			self::pad( $start );
			self::$view['error'] = 'rate';
			return;
		}

		$order   = null;
		$context = array();
		$user_id = get_current_user_id();
		$own     = isset( $_POST['asai_wd_own_order'] ) ? absint( $_POST['asai_wd_own_order'] ) : 0;

		if ( $user_id && $own ) {
			$order = Order_Verifier::verify_owned( $own, $user_id );
			if ( $order ) {
				$context = array(
					'name'    => trim( $order->get_billing_first_name() . ' ' . $order->get_billing_last_name() ),
					'email'   => $order->get_billing_email(),
					'channel' => 'account',
				);
			}
		} else {
			$number = isset( $_POST['asai_wd_order'] ) ? sanitize_text_field( wp_unslash( $_POST['asai_wd_order'] ) ) : '';
			$email  = isset( $_POST['asai_wd_email'] ) ? sanitize_text_field( wp_unslash( $_POST['asai_wd_email'] ) ) : '';
			$name   = isset( $_POST['asai_wd_name'] ) ? sanitize_text_field( wp_unslash( $_POST['asai_wd_name'] ) ) : '';

			self::$view['data']['sticky'] = array(
				'order' => mb_substr( $number, 0, 40 ),
				'email' => mb_substr( $email, 0, 254 ),
				'name'  => mb_substr( $name, 0, 200 ),
			);

			$norm_number = strtolower( Order_Verifier::normalize_order_number( $number ) );
			// Per-order-number limit across all IPs defeats distributed guessing of email/name.
			if ( '' !== $norm_number && ! Rate_Limiter::hit( 'verify_order|' . $norm_number, Settings::int( 'rate_order_attempts' ), HOUR_IN_SECONDS ) ) {
				self::pad( $start );
				self::$view['error'] = 'rate';
				return;
			}

			$order = Order_Verifier::verify( $number, $email, $name );
			if ( $order ) {
				$context = array(
					'name'             => mb_substr( $name, 0, 200 ),
					'email'            => mb_substr( $email, 0, 254 ),
					'channel'          => 'verified',
					'initiated_at_utc' => $now->format( 'Y-m-d H:i:s' ),
				);
			}
		}

		self::pad( $start );

		// Guest flow with Magic Link enabled.
		if ( ! $own && Settings::bool( 'magic_link' ) ) {
			if ( $order instanceof WC_Order ) {
				$raw_token = Magic_Link::issue( $order->get_id(), $context );
				$email_obj = new Emails\Magic_Link_Email();
				$email_obj->trigger( $order, $raw_token );

				Audit_Log::append(
					0,
					'magic_link_dispatched',
					array(
						'order_id'   => $order->get_id(),
						'ip'         => Request_Context::ip_for_storage(),
						'user_agent' => Request_Context::user_agent(),
					)
				);
			}
			// Both match and non-match display the same screen to prevent order enumeration
			self::$view['name'] = 'magic-sent';
			return;
		}

		if ( ! $order instanceof WC_Order ) {
			// Identical message regardless of which field was wrong or whether the order exists.
			self::$view['error'] = 'no_match';
			return;
		}

		self::show_step_two( $order, Step_Token::issue( $order->get_id(), $context ) );
	}

	private static function handle_human_request( DateTimeImmutable $now ): void {
		self::$view['name'] = 'human';
		if ( ! Settings::bool( 'human_support' ) ) {
			self::$view['name'] = 'step-1';
			return;
		}
		if (
			! isset( $_POST['_asai_wd_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_asai_wd_nonce'] ) ), 'asai_wd_human' )
		) {
			self::$view['error'] = 'session';
			return;
		}

		$honeypot = isset( $_POST['asai_wd_website'] ) ? (string) wp_unslash( $_POST['asai_wd_website'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- honeypot checked only for emptiness.
		$human_ts = isset( $_POST['asai_wd_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['asai_wd_ts'] ) ) : '';

		$data = array(
			'name'            => isset( $_POST['asai_wd_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['asai_wd_name'] ) ), 0, 200 ) : '',
			'email'           => isset( $_POST['asai_wd_email'] ) ? mb_substr( sanitize_email( wp_unslash( $_POST['asai_wd_email'] ) ), 0, 200 ) : '',
			'order_reference' => isset( $_POST['asai_wd_order'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['asai_wd_order'] ) ), 0, 60 ) : '',
			'message'         => isset( $_POST['asai_wd_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['asai_wd_message'] ) ), 0, 2000 ) : '',
		);
		self::$view['data']['sticky'] = $data;

		if ( ! self::human_ok( $honeypot, $human_ts ) ) {
			self::$view['error'] = 'generic';
			return;
		}
		if ( '' === $data['name'] || ! is_email( $data['email'] ) || '' === $data['message'] ) {
			self::$view['error'] = 'manual_fields';
			return;
		}
		if ( ! Rate_Limiter::hit( 'human_ip|' . Request_Context::ip(), 5, HOUR_IN_SECONDS ) ) {
			self::$view['error'] = 'rate';
			return;
		}

		// Record in audit chain
		Audit_Log::append(
			0,
			'human_assistance_requested',
			array(
				'timestamp'       => $now->format( DATE_ATOM ),
				'name'            => $data['name'],
				'email'           => $data['email'],
				'order_reference' => $data['order_reference'],
				'message'         => $data['message'],
				'ip'              => Request_Context::ip_for_storage(),
				'user_agent'      => Request_Context::user_agent(),
			)
		);

		// Send email notice to support
		$subject = sprintf( '[%s] Human Assistance Requested regarding Withdrawal (Ref: %s)', get_bloginfo( 'name' ), $data['order_reference'] ?: 'General' );
		$body    = sprintf(
			"A customer has requested human assistance regarding an order withdrawal:\n\nName: %s\nEmail: %s\nOrder: %s\n\nMessage:\n%s\n\nReceived at: %s UTC",
			$data['name'],
			$data['email'],
			$data['order_reference'] ?: 'Not specified',
			$data['message'],
			$now->format( 'Y-m-d H:i:s' )
		);
		wp_mail( Settings::support_email(), $subject, $body );

		self::$view = array(
			'name'  => 'human-done',
			'error' => '',
			'data'  => array(),
		);
	}

	private static function handle_confirm( DateTimeImmutable $now ): void {
		self::$view['name'] = 'step-1';

		if (
			! isset( $_POST['_asai_wd_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_asai_wd_nonce'] ) ), 'asai_wd_confirm' )
		) {
			self::$view['error'] = 'session';
			return;
		}

		$token = isset( $_POST['asai_wd_token'] ) ? sanitize_key( wp_unslash( $_POST['asai_wd_token'] ) ) : '';
		$data  = Step_Token::peek( $token );
		$order = $data ? wc_get_order( (int) $data['order_id'] ) : null;

		if ( ! $data || ! $order instanceof WC_Order || ! Order_Verifier::is_eligible( $order ) ) {
			self::$view['error'] = 'expired';
			return;
		}

		$requested = array();
		$raw_qty   = isset( $_POST['asai_wd_qty'] ) && is_array( $_POST['asai_wd_qty'] ) ? array_map( 'absint', wp_unslash( $_POST['asai_wd_qty'] ) ) : array();
		$raw_items = isset( $_POST['asai_wd_items'] ) && is_array( $_POST['asai_wd_items'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['asai_wd_items'] ) ) : array();

		foreach ( array_slice( $raw_qty, 0, 200, true ) as $item_id => $qty ) {
			$iid = absint( $item_id );
			$q   = absint( $qty );
			// If checkboxes are present, only include items that were explicitly checked.
			if ( ! empty( $raw_items ) && empty( $raw_items[ $iid ] ) ) {
				continue;
			}
			if ( $q > 0 ) {
				$requested[ $iid ] = $q;
			}
		}
		$explicit = isset( $_POST['asai_wd_confirm'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['asai_wd_confirm'] ) );

		if ( ! $explicit || empty( $requested ) ) {
			self::show_step_two( $order, $token, 'nothing_selected', $requested );
			return;
		}

		$bucket = 'confirm_order|' . $order->get_id();
		$limit  = Settings::int( 'rate_order_confirms' );
		if ( ! Rate_Limiter::would_allow( $bucket, $limit, DAY_IN_SECONDS ) ) {
			self::show_step_two( $order, $token, 'rate', $requested );
			return;
		}

		// Consume first so a double-click/replay cannot create two requests.
		if ( ! Step_Token::consume( $token ) ) {
			self::$view['error'] = 'expired';
			return;
		}

		$result = Withdrawal_Service::submit_verified( $order, $requested, $now, (array) $data['context'] );

		if ( empty( $result['ok'] ) ) {
			$error = (string) ( $result['error'] ?? 'generic' );
			if ( 'storage_failed' === $error ) {
				self::$view['error'] = 'generic';
				return;
			}
			// Validation problem: re-issue a fresh token and let the customer fix the selection.
			self::show_step_two( $order, Step_Token::issue( $order->get_id(), (array) $data['context'] ), $error, $requested );
			return;
		}

		Rate_Limiter::hit( $bucket, $limit, DAY_IN_SECONDS );

		self::$view = array(
			'name'  => 'done',
			'error' => '',
			'data'  => array(
				'request_id'   => (int) ( $result['request_id'] ?? 0 ),
				'uuid'         => $result['uuid'],
				'declared'     => $result['declared'],
				'items'        => $result['items'],
				'is_partial'   => ! empty( $result['is_partial'] ),
				'order_number' => $order->get_order_number(),
				'masked_email' => self::mask_email( $order->get_billing_email() ),
			),
		);
	}

	private static function handle_manual( DateTimeImmutable $now ): void {
		self::$view['name'] = 'manual';
		if ( ! Settings::bool( 'manual_fallback' ) ) {
			self::$view['name'] = 'step-1';
			return;
		}
		if (
			! isset( $_POST['_asai_wd_nonce'] )
			|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_asai_wd_nonce'] ) ), 'asai_wd_manual' )
		) {
			self::$view['error'] = 'session';
			return;
		}

		$honeypot = isset( $_POST['asai_wd_website'] ) ? (string) wp_unslash( $_POST['asai_wd_website'] ) : ''; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- honeypot checked only for emptiness.
		$human_ts = isset( $_POST['asai_wd_ts'] ) ? sanitize_text_field( wp_unslash( $_POST['asai_wd_ts'] ) ) : '';

		$data = array(
			'name'            => isset( $_POST['asai_wd_name'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['asai_wd_name'] ) ), 0, 200 ) : '',
			'email'           => isset( $_POST['asai_wd_email'] ) ? mb_substr( sanitize_email( wp_unslash( $_POST['asai_wd_email'] ) ), 0, 200 ) : '',
			'order_reference' => isset( $_POST['asai_wd_order'] ) ? mb_substr( sanitize_text_field( wp_unslash( $_POST['asai_wd_order'] ) ), 0, 60 ) : '',
			'message'         => isset( $_POST['asai_wd_message'] ) ? mb_substr( sanitize_textarea_field( wp_unslash( $_POST['asai_wd_message'] ) ), 0, 2000 ) : '',
		);
		$explicit = isset( $_POST['asai_wd_confirm'] ) && '1' === sanitize_text_field( wp_unslash( $_POST['asai_wd_confirm'] ) );
		self::$view['data']['sticky'] = $data;

		if ( ! self::human_ok( $honeypot, $human_ts ) ) {
			self::$view['error'] = 'generic';
			return;
		}
		if ( '' === $data['name'] || ! is_email( $data['email'] ) || ! $explicit ) {
			self::$view['error'] = 'manual_fields';
			return;
		}
		if ( ! Rate_Limiter::hit( 'manual_ip|' . Request_Context::ip(), Settings::int( 'rate_manual_ip' ), HOUR_IN_SECONDS ) ) {
			self::$view['error'] = 'rate';
			return;
		}

		$result = Withdrawal_Service::submit_manual( $data, $now );
		if ( empty( $result['ok'] ) ) {
			self::$view['error'] = 'generic';
			return;
		}
		self::$view = array(
			'name'  => 'manual-done',
			'error' => '',
			'data'  => array(
				'uuid'     => $result['uuid'],
				'declared' => $result['declared'],
			),
		);
	}

	/**
	 * @param array<int, int> $requested Previously submitted quantities (sticky).
	 */
	private static function show_step_two( WC_Order $order, string $token, string $error = '', array $requested = array() ): void {
		self::$view = array(
			'name'  => 'step-2',
			'error' => $error,
			'data'  => array(
				'token'        => $token,
				'order_number' => $order->get_order_number(),
				'order_date'   => $order->get_date_created(),
				'lines'        => Withdrawal_Service::lines( $order ),
				'requested'    => $requested,
				'reasons'      => Exclusions::reasons(),
			),
		);
	}

	/* ---------------------------------------------------------------------
	 * Rendering.
	 * ------------------------------------------------------------------- */

	public static function shortcode_form(): string {
		if ( '' === self::$view['name'] ) {
			self::$view['name'] = 'step-1';
		}

		/**
		 * Filters rendered HTML for custom companion views registered via asai_wd_frontend_route.
		 *
		 * @param string               $custom_html Rendered HTML (empty string for core views).
		 * @param string               $view_name   Active view key.
		 * @param array<string, mixed> $view_data   View data payload.
		 * @param string               $error_code  Active error code.
		 */
		$custom_html = (string) apply_filters( 'asai_wd_frontend_render_view', '', self::$view['name'], self::$view['data'], self::$view['error'] );
		if ( '' !== $custom_html ) {
			return '<div class="asai-wd">' . $custom_html . '</div>';
		}

		$allowed = array( 'step-1', 'step-2', 'done', 'manual', 'manual-done', 'magic-sent', 'human', 'human-done', 'non-eu' );
		$name    = in_array( self::$view['name'], $allowed, true ) ? self::$view['name'] : 'step-1';

		$page_url   = Settings::page_url() ?: (string) get_permalink();
		$action_url = $page_url;

		$manual_args = array( 'asai_wd' => 'manual' );
		if ( ! empty( self::$view['data']['sticky']['order'] ) ) {
			$manual_args['order_number'] = (string) self::$view['data']['sticky']['order'];
		}

		$args = array_merge(
			self::$view['data'],
			array(
				'error_message'   => self::error_message( self::$view['error'] ),
				'error_code'      => self::$view['error'],
				'action_url'      => $action_url,
				'manual_url'      => Settings::bool( 'manual_fallback' ) ? add_query_arg( $manual_args, $page_url ) : '',
				'human_url'       => Settings::bool( 'human_support' ) ? add_query_arg( 'asai_wd', 'human', $page_url ) : '',
				'support_email'   => Settings::support_email(),
				'human_ts'        => self::human_token(),
				'own_orders'      => is_user_logged_in() ? Order_Verifier::orders_for_user( get_current_user_id() ) : array(),
			)
		);

		return '<div class="asai-wd">' . wc_get_template_html( 'form/' . $name . '.php', $args, 'asai-withdraw-eu/', ASAI_WD_DIR . 'templates/' ) . '</div>';
	}

	private static function error_message( string $code ): string {
		switch ( $code ) {
			case '':
				return '';
			case 'no_match':
				return __( 'We could not verify these details. Please check your order number, email address and name exactly as they appear on your order confirmation.', 'asai-withdraw-eu' );
			case 'rate':
				return __( 'Too many attempts. Please wait a few minutes and try again, or use the manual withdrawal form.', 'asai-withdraw-eu' );
			case 'session':
				return __( 'Your session has expired. Please try again.', 'asai-withdraw-eu' );
			case 'expired':
				return __( 'This withdrawal session has expired or was already used. Please start again.', 'asai-withdraw-eu' );
			case 'nothing_selected':
				return __( 'Please select at least one item (quantity above zero) and press "Confirm withdrawal".', 'asai-withdraw-eu' );
			case 'invalid_qty':
			case 'invalid_item':
				return __( 'One of the selected quantities is not available for withdrawal. Please review your selection.', 'asai-withdraw-eu' );
			case 'excluded_item':
				return __( 'One of the selected items cannot be withdrawn. Please review your selection.', 'asai-withdraw-eu' );
			case 'manual_fields':
				return __( 'Please enter your name and a valid email address, and confirm the declaration.', 'asai-withdraw-eu' );
			default:
				return __( 'Something went wrong and your withdrawal was not recorded. Please try again or contact us directly.', 'asai-withdraw-eu' );
		}
	}

	/* ---------------------------------------------------------------------
	 * Helpers.
	 * ------------------------------------------------------------------- */

	/**
	 * Signed render timestamp: "ts.hmac". Used for a minimum fill time.
	 */
	private static function human_token(): string {
		$ts = (string) time();
		return $ts . '.' . substr( hash_hmac( 'sha256', 'human|' . $ts, Settings::audit_key() ), 0, 32 );
	}

	/**
	 * Honeypot empty + form rendered between 2 s and 2 h ago with an untampered timestamp.
	 */
	private static function human_ok( string $honeypot, string $token ): bool {
		if ( '' !== $honeypot ) {
			return false;
		}
		$parts = explode( '.', $token, 2 );
		if ( 2 !== count( $parts ) || ! ctype_digit( $parts[0] ) ) {
			return false;
		}
		$expected = substr( hash_hmac( 'sha256', 'human|' . $parts[0], Settings::audit_key() ), 0, 32 );
		if ( ! hash_equals( $expected, $parts[1] ) ) {
			return false;
		}
		$age = time() - (int) $parts[0];
		return $age >= 2 && $age <= 2 * HOUR_IN_SECONDS;
	}

	/**
	 * Sleep until a fixed floor (+ jitter) has elapsed since $start.
	 */
	private static function pad( float $start ): void {
		$target  = ( self::VERIFY_FLOOR_MS + random_int( 0, 150 ) ) / 1000;
		$elapsed = microtime( true ) - $start;
		if ( $elapsed < $target ) {
			usleep( (int) ( ( $target - $elapsed ) * 1000000 ) );
		}
	}

	/**
	 * j***@e***.com — avoid echoing a full address on screen.
	 */
	public static function mask_email( string $email ): string {
		$at = strrpos( $email, '@' );
		if ( false === $at ) {
			return '***';
		}
		$local  = substr( $email, 0, $at );
		$domain = substr( $email, $at + 1 );
		$dot    = strrpos( $domain, '.' );
		$host   = false === $dot ? $domain : substr( $domain, 0, $dot );
		$tld    = false === $dot ? '' : substr( $domain, $dot );
		return mb_substr( $local, 0, 1 ) . '***@' . mb_substr( $host, 0, 1 ) . '***' . $tld;
	}
}

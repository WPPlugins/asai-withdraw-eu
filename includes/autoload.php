<?php
/**
 * PSR-4-style autoloader for the ASAI\WithdrawEU namespace.
 *
 * ASAI\WithdrawEU\Admin\Requests_Page => includes/Admin/class-requests-page.php
 *
 * @package ASAI\WithdrawEU
 */

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class ): void {
		$prefix = 'ASAI\\WithdrawEU\\';
		if ( 0 !== strpos( $class, $prefix ) ) {
			return;
		}
		$relative = substr( $class, strlen( $prefix ) );
		$parts    = explode( '\\', $relative );
		$name     = array_pop( $parts );
		$file     = 'class-' . strtolower( str_replace( '_', '-', $name ) ) . '.php';
		$dir      = $parts ? implode( '/', $parts ) . '/' : '';
		$path     = __DIR__ . '/' . $dir . $file;
		if ( is_readable( $path ) ) {
			require_once $path;
		}
	}
);

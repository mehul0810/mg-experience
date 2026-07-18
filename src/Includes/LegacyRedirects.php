<?php
/**
 * Exact redirects for retired public URLs.
 *
 * @package MG_Experience
 * @since   0.2.0
 */

namespace MG\Experience\Includes;

// Bail out if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Redirects only legacy paths with a verified one-to-one replacement.
 */
class LegacyRedirects {

	/**
	 * Connect redirects to the public request lifecycle.
	 */
	public function __construct() {
		add_action( 'template_redirect', array( $this, 'maybe_redirect' ), 0 );
	}

	/**
	 * Redirect an eligible request to its canonical replacement.
	 *
	 * @return void
	 */
	public function maybe_redirect() {
		$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';

		if ( is_admin() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
			return;
		}

		$request_uri = isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '';
		$target      = $this->get_target_path( $request_uri );

		if ( '' === $target ) {
			return;
		}

		wp_safe_redirect( home_url( $target ), 301, 'MG Experience' );
		exit;
	}

	/**
	 * Resolve a request URI to an exact replacement path.
	 *
	 * @param string $request_uri Request URI, including an optional query string.
	 * @return string
	 */
	public function get_target_path( $request_uri ) {
		$path = wp_parse_url( (string) $request_uri, PHP_URL_PATH );

		if ( ! is_string( $path ) || '' === $path ) {
			return '';
		}

		$path = trailingslashit( '/' . ltrim( $path, '/' ) );
		$redirects = apply_filters(
			'mg_experience_legacy_redirects',
			array(
				'/services/enterprise-wordpress-development/' => '/services/enterprise-wordpress/',
				'/blog/export-data-to-csv-using-php/'         => '/blog/wordpress-php-csv-guide/',
				'/blog/enforce-wpcs-in-team-projects/'        => '/blog/enforce-wpcs-team-projects/',
			)
		);

		if ( ! is_array( $redirects ) || empty( $redirects[ $path ] ) || ! is_string( $redirects[ $path ] ) ) {
			return '';
		}

		$target = '/' . ltrim( $redirects[ $path ], '/' );

		return trailingslashit( $target );
	}
}

<?php
/**
 * Legacy redirect mapping tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\LegacyRedirects;
use PHPUnit\Framework\TestCase;

class LegacyRedirectsTest extends TestCase {

	/**
	 * Exact retired paths resolve to their verified replacements.
	 *
	 * @dataProvider redirect_provider
	 * @param string $request Request URI.
	 * @param string $target  Expected replacement path.
	 * @return void
	 */
	public function test_resolves_exact_legacy_paths( $request, $target ) {
		$redirects = new LegacyRedirects();

		$this->assertSame( $target, $redirects->get_target_path( $request ) );
	}

	/**
	 * Verified redirect cases.
	 *
	 * @return array
	 */
	public function redirect_provider() {
		return array(
			'enterprise service' => array( '/services/enterprise-wordpress-development/', '/services/enterprise-wordpress/' ),
			'csv guide'          => array( '/blog/export-data-to-csv-using-php/?utm_source=old', '/blog/wordpress-php-csv-guide/' ),
			'wpcs guide'         => array( '/blog/enforce-wpcs-in-team-projects', '/blog/enforce-wpcs-team-projects/' ),
		);
	}

	/**
	 * Unknown and similar paths are deliberately left alone.
	 *
	 * @return void
	 */
	public function test_does_not_guess_redirects_for_unknown_paths() {
		$redirects = new LegacyRedirects();

		$this->assertSame( '', $redirects->get_target_path( '/blog/wordpress-security-hardening-enterprise/' ) );
		$this->assertSame( '', $redirects->get_target_path( '/blog/enforce-wpcs-in-team-projects/extra/' ) );
	}
}

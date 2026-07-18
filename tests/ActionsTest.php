<?php
/**
 * Content-type lifecycle tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\Actions;
use PHPUnit\Framework\TestCase;

class ActionsTest extends TestCase {

	/**
	 * Reset option and rewrite fixtures.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['mg_test_options']         = array();
		$GLOBALS['mg_test_option_updates']  = array();
		$GLOBALS['mg_test_rewrite_flushes'] = array();
		$GLOBALS['mg_test_post_types']      = array();
		$GLOBALS['mg_test_taxonomies']      = array();
	}

	/**
	 * Public archive links used throughout the site must resolve to real archives.
	 *
	 * @return void
	 */
	public function test_case_study_and_product_archives_are_registered() {
		$actions = new Actions();

		$actions->register_content_types();

		$this->assertSame( 'case-studies', $GLOBALS['mg_test_post_types']['case-studies']['has_archive'] );
		$this->assertSame( 'products', $GLOBALS['mg_test_post_types']['mg-product']['has_archive'] );
		$this->assertSame( 'services', $GLOBALS['mg_test_post_types']['service']['has_archive'] );
	}

	/**
	 * A new rewrite version flushes once and records an autoloaded sentinel.
	 *
	 * @return void
	 */
	public function test_new_rewrite_version_flushes_once_and_marks_current() {
		$actions = new Actions();

		$actions->maybe_flush_rewrite_rules();

		$this->assertSame( array( false ), $GLOBALS['mg_test_rewrite_flushes'] );
		$this->assertSame( Actions::REWRITE_RULES_VERSION, $GLOBALS['mg_test_options']['mg_experience_rewrite_rules_version'] );
		$this->assertSame( true, $GLOBALS['mg_test_option_updates'][0]['autoload'] );
	}

	/**
	 * A current rewrite version does no steady-state write or flush work.
	 *
	 * @return void
	 */
	public function test_current_rewrite_version_does_not_flush_again() {
		$GLOBALS['mg_test_options']['mg_experience_rewrite_rules_version'] = Actions::REWRITE_RULES_VERSION;
		$actions = new Actions();

		$actions->maybe_flush_rewrite_rules();

		$this->assertSame( array(), $GLOBALS['mg_test_rewrite_flushes'] );
		$this->assertSame( array(), $GLOBALS['mg_test_option_updates'] );
	}
}

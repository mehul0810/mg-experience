<?php
/**
 * Breadcrumb behavior tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\Breadcrumbs;
use PHPUnit\Framework\TestCase;

class BreadcrumbsTest extends TestCase {

	/**
	 * The schema provider must not inject visible breadcrumbs into theme hooks.
	 *
	 * @return void
	 */
	public function test_does_not_register_visible_breadcrumb_output() {
		$GLOBALS['mg_test_actions'] = array();

		new Breadcrumbs();

		$this->assertSame( array(), $GLOBALS['mg_test_actions'] );
	}
}

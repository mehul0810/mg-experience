<?php
/**
 * Rank Math editor-block restriction tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\RankMathBlocks;
use PHPUnit\Framework\TestCase;

class RankMathBlocksTest extends TestCase {

	/**
	 * The Rank Math FAQ block remains registered but cannot be inserted.
	 *
	 * @return void
	 */
	public function test_disables_inserter_for_rank_math_faq_block() {
		$service  = new RankMathBlocks();
		$settings = array(
			'supports' => array(
				'align' => true,
			),
		);
		$metadata = array(
			'name' => 'rank-math/faq-block',
		);

		$filtered = $service->disable_inserter( $settings, $metadata );

		$this->assertFalse( $filtered['supports']['inserter'] );
		$this->assertTrue( $filtered['supports']['align'] );
	}

	/**
	 * A target without existing support settings still becomes non-insertable.
	 *
	 * @return void
	 */
	public function test_adds_inserter_support_when_block_has_no_supports() {
		$service = new RankMathBlocks();

		$filtered = $service->disable_inserter(
			array(),
			array( 'name' => 'rank-math/faq-block' )
		);

		$this->assertFalse( $filtered['supports']['inserter'] );
	}

	/**
	 * The Rank Math Table of Contents block remains unchanged.
	 *
	 * @return void
	 */
	public function test_leaves_rank_math_table_of_contents_block_unchanged() {
		$service  = new RankMathBlocks();
		$settings = array( 'supports' => array( 'inserter' => true ) );
		$metadata = array( 'name' => 'rank-math/toc-block' );

		$this->assertSame( $settings, $service->disable_inserter( $settings, $metadata ) );
	}
}

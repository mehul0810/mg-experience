<?php
/**
 * Schema graph boundary tests.
 *
 * @package MG_Experience
 */

require_once __DIR__ . '/fixtures/RankMathPaper.php';

use MG\Experience\Includes\SchemaGraph;
use PHPUnit\Framework\TestCase;
use RankMath\Paper\Paper;

class SchemaGraphTest extends TestCase {

	/**
	 * Reset the canonical fixture.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		Paper::$canonical = '';
	}

	/**
	 * The graph follows Rank Math's final filtered/manual canonical.
	 *
	 * @return void
	 */
	public function test_uses_rank_math_final_canonical_when_available() {
		Paper::$canonical = 'https://canonical.example/selected/';
		$graph            = ( new ReflectionClass( SchemaGraph::class ) )->newInstanceWithoutConstructor();

		$this->assertSame(
			'https://canonical.example/selected/',
			$graph->resolve_canonical_url( 'https://example.com/fallback/' )
		);
	}

	/**
	 * Removing the HTML canonical also prevents a contradictory graph.
	 *
	 * @return void
	 */
	public function test_returns_empty_when_rank_math_removes_the_canonical() {
		Paper::$canonical = false;
		$graph            = ( new ReflectionClass( SchemaGraph::class ) )->newInstanceWithoutConstructor();

		$this->assertSame( '', $graph->resolve_canonical_url( 'https://example.com/fallback/' ) );
		$this->assertTrue( $graph->is_schema_suppressed() );
	}
}

<?php
/**
 * Consolidated schema ownership tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\SchemaGraph;
use MG\Experience\Includes\SchemaManager;
use PHPUnit\Framework\TestCase;

class SchemaManagerTest extends TestCase {

	/**
	 * Reset request context and filters.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['mg_test_context'] = array( 'is_front_page' => true );
		$GLOBALS['mg_test_filters'] = array();
	}

	/**
	 * MG Experience owns JSON-LD when its replacement graph is ready.
	 *
	 * @return void
	 */
	public function test_suppresses_rank_math_when_replacement_graph_exists() {
		$manager        = $this->create_manager_with_nodes( array( array( '@type' => 'WebPage', '@id' => 'https://example.com/#webpage' ) ) );
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		$this->assertSame( array(), $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * Disabling the MG graph is the atomic Rank Math rollback path.
	 *
	 * @return void
	 */
	public function test_preserves_rank_math_when_mg_schema_is_disabled() {
		$GLOBALS['mg_test_filters']['mg_experience/schema/enabled'] = static function () {
			return false;
		};

		$manager        = $this->create_manager_with_nodes( array( array( '@type' => 'WebPage', '@id' => 'https://example.com/#webpage' ) ) );
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		$this->assertSame( $rank_math_data, $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * The rollback switch also removes the MG-owned document.
	 *
	 * @return void
	 */
	public function test_does_not_render_when_mg_schema_is_disabled() {
		$GLOBALS['mg_test_filters']['mg_experience/schema/enabled'] = static function () {
			return false;
		};
		$manager = $this->create_manager_with_nodes( array( array( '@type' => 'WebPage', '@id' => 'https://example.com/#webpage' ) ) );

		ob_start();
		$manager->render();
		$output = ob_get_clean();

		$this->assertSame( '', $output );
	}

	/**
	 * A graph failure never removes Rank Math's working fallback.
	 *
	 * @return void
	 */
	public function test_preserves_rank_math_when_replacement_graph_is_empty() {
		$manager        = $this->create_manager_with_nodes( array() );
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		$this->assertSame( $rank_math_data, $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * A graph exception also leaves Rank Math available and does not escape.
	 *
	 * @return void
	 */
	public function test_preserves_rank_math_when_graph_construction_throws() {
		$graph = $this->getMockBuilder( SchemaGraph::class )
			->disableOriginalConstructor()
			->onlyMethods( array( 'build' ) )
			->getMock();
		$graph->method( 'build' )->willThrowException( new RuntimeException( 'Fixture graph failure.' ) );

		$manager        = new SchemaManager( $graph );
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		$this->assertSame( $rank_math_data, $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * Encoding failure must never suppress Rank Math or print an MG document.
	 *
	 * @return void
	 */
	public function test_preserves_rank_math_when_graph_cannot_be_encoded() {
		$manager = $this->create_manager_with_nodes(
			array(
				array(
					'@type' => 'WebPage',
					'@id'   => 'https://example.com/#webpage',
					'value' => NAN,
				),
			)
		);
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		ob_start();
		$manager->render();
		$output = ob_get_clean();

		$this->assertSame( '', $output );
		$this->assertSame( $rank_math_data, $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * Protected posts must not expose either schema provider's public document.
	 *
	 * @return void
	 */
	public function test_skips_password_protected_singular_content() {
		$GLOBALS['mg_test_context'] = array(
			'is_front_page'          => false,
			'is_singular'            => true,
			'post_password_required' => true,
		);
		$manager        = $this->create_manager_with_nodes( array( array( '@type' => 'WebPage', '@id' => 'https://example.com/#webpage' ) ) );
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		ob_start();
		$manager->render();
		$output = ob_get_clean();

		$this->assertSame( '', $output );
		$this->assertSame( array(), $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * Search and 404 routes intentionally emit no schema from either owner.
	 *
	 * @dataProvider intentionalNoSchemaContextProvider
	 *
	 * @param array $context Simulated request context.
	 * @return void
	 */
	public function test_suppresses_rank_math_on_intentional_public_exclusions( array $context ) {
		$GLOBALS['mg_test_context'] = $context;
		$manager                    = $this->create_manager_with_nodes( array( array( '@type' => 'WebPage' ) ) );
		$rank_math_data             = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		$this->assertSame( array(), $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * Public no-schema request fixtures.
	 *
	 * @return array
	 */
	public function intentionalNoSchemaContextProvider() {
		return array(
			'search' => array( array( 'is_front_page' => false, 'is_search' => true ) ),
			'404'    => array( array( 'is_front_page' => false, 'is_404' => true ) ),
		);
	}

	/**
	 * An explicitly removed canonical suppresses Rank Math instead of allowing
	 * it to recreate a conflicting global/page graph.
	 *
	 * @return void
	 */
	public function test_suppresses_rank_math_when_canonical_owner_removes_output() {
		$graph = $this->getMockBuilder( SchemaGraph::class )
			->disableOriginalConstructor()
			->onlyMethods( array( 'build', 'is_schema_suppressed' ) )
			->getMock();
		$graph->method( 'build' )->willReturn( array() );
		$graph->method( 'is_schema_suppressed' )->willReturn( true );

		$manager        = new SchemaManager( $graph );
		$rank_math_data = array( 'rank-math' => array( '@type' => 'WebPage' ) );

		$this->assertSame( array(), $manager->suppress_rank_math_schema( $rank_math_data ) );
	}

	/**
	 * Rendering produces one document and deduplicates canonical node IDs.
	 *
	 * @return void
	 */
	public function test_renders_one_deduplicated_graph_document() {
		$node    = array( '@type' => 'WebPage', '@id' => 'https://example.com/#webpage' );
		$manager = $this->create_manager_with_nodes( array( $node, $node ) );

		ob_start();
		$manager->render();
		$manager->render();
		$output = ob_get_clean();

		$this->assertSame( 1, substr_count( $output, 'id="mg-experience-schema"' ) );
		$this->assertMatchesRegularExpression( '/<script[^>]*>(.+)<\/script>/', $output );
		preg_match( '/<script[^>]*>(.+)<\/script>/', $output, $matches );
		$document = json_decode( $matches[1], true );

		$this->assertSame( 'https://schema.org', $document['@context'] );
		$this->assertCount( 1, $document['@graph'] );
	}

	/**
	 * Create a manager around a mocked graph builder.
	 *
	 * @param array $nodes Graph nodes returned by the builder.
	 * @return SchemaManager
	 */
	private function create_manager_with_nodes( array $nodes ) {
		$graph = $this->getMockBuilder( SchemaGraph::class )
			->disableOriginalConstructor()
			->onlyMethods( array( 'build' ) )
			->getMock();
		$graph->method( 'build' )->willReturn( $nodes );

		return new SchemaManager( $graph );
	}
}

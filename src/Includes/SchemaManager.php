<?php
/**
 * Consolidated JSON-LD output manager.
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
 * Renders one site-owned schema graph and suppresses Rank Math JSON-LD safely.
 */
class SchemaManager {

	/**
	 * Graph builder.
	 *
	 * @var SchemaGraph
	 */
	private $graph;

	/**
	 * Cached nodes for the current request.
	 *
	 * @var array|null
	 */
	private $nodes = null;

	/**
	 * Cached encoded schema document, or an empty string after encoding failure.
	 *
	 * @var string|null
	 */
	private $document_json = null;

	/**
	 * Whether the consolidated document has already been printed.
	 *
	 * @var bool
	 */
	private $rendered = false;

	/**
	 * Create the schema manager and register its hooks.
	 *
	 * @param SchemaGraph $graph Graph builder.
	 */
	public function __construct( SchemaGraph $graph ) {
		$this->graph = $graph;

		add_action( 'wp_head', array( $this, 'render' ), 30 );
		add_filter( 'rank_math/json_ld', array( $this, 'suppress_rank_math_schema' ), PHP_INT_MAX, 2 );
	}

	/**
	 * Render the consolidated JSON-LD graph.
	 *
	 * @return void
	 */
	public function render() {
		if ( $this->rendered || ! $this->is_enabled() || ! $this->should_render() ) {
			return;
		}

		$json = $this->get_document_json();

		if ( '' === $json ) {
			return;
		}

		$this->rendered = true;

		echo "\n" . '<script type="application/ld+json" id="mg-experience-schema">' . $json . '</script>' . "\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- wp_json_encode with JSON_HEX_* flags produces script-safe JSON.
	}

	/**
	 * Suppress Rank Math whenever MG owns the public request.
	 *
	 * Returning the original data when disabled, or after a graph/encoding
	 * failure, is the atomic rollback path. Intentional no-schema contexts remain
	 * free of Rank Math output while MG ownership is enabled.
	 *
	 * @param array $data   Rank Math graph data.
	 * @param mixed $jsonld Rank Math JSON-LD instance. Unused.
	 * @return array
	 */
	public function suppress_rank_math_schema( $data, $jsonld = null ) {
		if ( ! $this->is_enabled() ) {
			return $data;
		}

		if ( ! $this->should_render() ) {
			return $this->is_intentional_no_schema_context() ? array() : $data;
		}

		if ( '' !== $this->get_document_json() || $this->graph->is_schema_suppressed() ) {
			return array();
		}

		return $data;
	}

	/**
	 * Check the constant and filter used for an immediate schema rollback.
	 *
	 * Define MG_EXPERIENCE_SCHEMA_ENABLED as false, or return false from
	 * mg_experience/schema/enabled, to resume Rank Math JSON-LD.
	 *
	 * @return bool
	 */
	public function is_enabled() {
		$enabled = defined( 'MG_EXPERIENCE_SCHEMA_ENABLED' ) ? (bool) MG_EXPERIENCE_SCHEMA_ENABLED : true;

		return (bool) apply_filters( 'mg_experience/schema/enabled', $enabled );
	}

	/**
	 * Build, filter, and cache the graph nodes for this request.
	 *
	 * @return array
	 */
	private function get_nodes() {
		if ( null !== $this->nodes ) {
			return $this->nodes;
		}

		try {
			$nodes = $this->graph->build();
			$nodes = apply_filters( 'mg_experience/schema/graph', $nodes );
		} catch ( \Throwable ) {
			$this->nodes = array();

			return $this->nodes;
		}

		$this->nodes = is_array( $nodes ) ? $this->deduplicate_nodes( $nodes ) : array();

		return $this->nodes;
	}

	/**
	 * Encode and cache the exact document that will be rendered.
	 *
	 * Rank Math is suppressed only when this method returns a non-empty string.
	 *
	 * @return string
	 */
	private function get_document_json() {
		if ( null !== $this->document_json ) {
			return $this->document_json;
		}

		$nodes = $this->get_nodes();

		if ( empty( $nodes ) ) {
			$this->document_json = '';

			return $this->document_json;
		}

		$json = wp_json_encode(
			array(
				'@context' => 'https://schema.org',
				'@graph'   => $nodes,
			),
			JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
		);

		$this->document_json = is_string( $json ) && '' !== $json ? $json : '';

		return $this->document_json;
	}

	/**
	 * Keep one graph node per canonical @id.
	 *
	 * @param array $nodes Graph nodes.
	 * @return array
	 */
	private function deduplicate_nodes( array $nodes ) {
		$unique = array();
		$seen   = array();

		foreach ( $nodes as $node ) {
			if ( ! is_array( $node ) || empty( $node['@type'] ) ) {
				continue;
			}

			$id = isset( $node['@id'] ) ? (string) $node['@id'] : '';

			if ( '' !== $id && isset( $seen[ $id ] ) ) {
				continue;
			}

			if ( '' !== $id ) {
				$seen[ $id ] = true;
			}

			$unique[] = $node;
		}

		return $unique;
	}

	/**
	 * Restrict schema to indexable public page contexts.
	 *
	 * @return bool
	 */
	private function should_render() {
		if (
			is_admin()
			|| wp_doing_ajax()
			|| is_feed()
			|| is_404()
			|| is_search()
			|| is_preview()
			|| ( is_singular() && post_password_required() )
			|| ( defined( 'REST_REQUEST' ) && REST_REQUEST )
			|| ( defined( 'XMLRPC_REQUEST' ) && XMLRPC_REQUEST )
		) {
			return false;
		}

		return is_front_page() || is_home() || is_singular() || is_archive();
	}

	/**
	 * Identify public contexts where no JSON-LD is the intended result.
	 *
	 * Internal/admin transports are left untouched because they do not render
	 * the public schema document and may use Rank Math data for their own UI.
	 *
	 * @return bool
	 */
	private function is_intentional_no_schema_context() {
		return is_feed()
			|| is_404()
			|| is_search()
			|| is_preview()
			|| ( is_singular() && post_password_required() );
	}
}

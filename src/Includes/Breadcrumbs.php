<?php
/**
 * Breadcrumb placement and structured data.
 *
 * @package MG_Experience
 * @since   0.1.0
 */

namespace MG\Experience\Includes;

// Bail out if accessed directly.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Adds breadcrumbs to supported singular content and supplies JSON-LD when the
 * rendered breadcrumb block does not already contain BreadcrumbList markup.
 */
class Breadcrumbs {

	/**
	 * Prevent duplicate BreadcrumbList graphs when more than one block renders.
	 *
	 * @var bool
	 */
	private $schema_rendered = false;

	/**
	 * Connect breadcrumb functionality to WordPress.
	 */
	public function __construct() {
		add_filter( 'the_content', array( $this, 'add_breadcrumb_block' ), 8 );
		add_action( 'blocksy:hero:title:after', array( $this, 'render_archive_breadcrumbs' ) );
		add_filter( 'render_block_blocksy/breadcrumbs', array( $this, 'add_breadcrumb_schema' ), 10, 2 );
		add_filter( 'render_block_core/breadcrumb', array( $this, 'add_breadcrumb_schema' ), 10, 2 );
		add_filter( 'render_block_core/breadcrumbs', array( $this, 'add_breadcrumb_schema' ), 10, 2 );
	}

	/**
	 * Render breadcrumbs with the archive title on indexable archive templates.
	 *
	 * @return void
	 */
	public function render_archive_breadcrumbs() {
		if (
			! is_home()
			&& ! is_category()
			&& ! is_post_type_archive( 'service' )
			&& ! is_tax( 'product-category' )
		) {
			return;
		}

		if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( 'blocksy/breadcrumbs' ) ) {
			return;
		}

		echo do_blocks( '<!-- wp:blocksy/breadcrumbs {"style":{"spacing":{"margin":{"top":"var:preset|spacing|20"}}}} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by a registered dynamic block.
	}

	/**
	 * Prepend the site's registered breadcrumb block to supported singular pages.
	 * Existing breadcrumb blocks remain in their editorially chosen position.
	 *
	 * @param string $content Post content.
	 * @return string
	 */
	public function add_breadcrumb_block( $content ) {
		if (
			is_admin()
			|| is_feed()
			|| ! is_singular( array( 'post', 'page', 'case-studies', 'mg-product', 'service' ) )
			|| is_front_page()
			|| ! in_the_loop()
			|| ! is_main_query()
		) {
			return $content;
		}

		if (
			has_block( 'blocksy/breadcrumbs', $content )
			|| has_block( 'core/breadcrumb', $content )
			|| has_block( 'core/breadcrumbs', $content )
		) {
			return $content;
		}

		if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( 'blocksy/breadcrumbs' ) ) {
			return $content;
		}

		return do_blocks( '<!-- wp:blocksy/breadcrumbs {"style":{"spacing":{"margin":{"bottom":"var:preset|spacing|30"}}}} /-->' ) . $content;
	}

	/**
	 * Append BreadcrumbList JSON-LD only when the block has no native schema.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Parsed block data.
	 * @return string
	 */
	public function add_breadcrumb_schema( $block_content, $block ) {
		if ( $this->schema_rendered || '' === trim( $block_content ) || $this->contains_breadcrumb_schema( $block_content ) ) {
			return $block_content;
		}

		$items = $this->get_breadcrumb_items();

		if ( count( $items ) < 2 ) {
			return $block_content;
		}

		$item_list = array();

		foreach ( $items as $item ) {
			$name = isset( $item['name'] ) ? html_entity_decode( wp_strip_all_tags( $item['name'] ), ENT_QUOTES, get_bloginfo( 'charset' ) ) : '';
			$url  = isset( $item['url'] ) ? esc_url_raw( $item['url'] ) : '';

			if ( '' === $name ) {
				continue;
			}

			$list_item = array(
				'@type'    => 'ListItem',
				'position' => count( $item_list ) + 1,
				'name'     => $name,
			);

			if ( '' !== $url ) {
				$list_item['item'] = $url;
			}

			$item_list[] = $list_item;
		}

		if ( count( $item_list ) < 2 ) {
			return $block_content;
		}

		$schema = array(
			'@context'        => 'https://schema.org',
			'@type'           => 'BreadcrumbList',
			'itemListElement' => $item_list,
		);

		$this->schema_rendered = true;

		return $block_content . '<script type="application/ld+json" class="mg-experience-breadcrumb-schema">' . wp_json_encode( $schema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>';
	}

	/**
	 * Determine whether the rendered block already supplies BreadcrumbList data.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @return bool
	 */
	private function contains_breadcrumb_schema( $block_content ) {
		return false !== stripos( $block_content, 'schema.org/BreadcrumbList' )
			|| false !== stripos( $block_content, '"@type":"BreadcrumbList"' )
			|| false !== stripos( $block_content, '"@type": "BreadcrumbList"' );
	}

	/**
	 * Build the same trail used by Blocksy's visible breadcrumb block.
	 *
	 * @return array
	 */
	private function get_breadcrumb_items() {
		if ( class_exists( '\\Blocksy\\BreadcrumbsBuilder' ) ) {
			$builder = new \Blocksy\BreadcrumbsBuilder();
			$items   = $builder->get_breadcrumbs();

			if ( is_array( $items ) ) {
				return $items;
			}
		}

		return array();
	}
}

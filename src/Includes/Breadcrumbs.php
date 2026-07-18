<?php
/**
 * Breadcrumb placement and structured data provider.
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
 * Supplies one BreadcrumbList node to the consolidated JSON-LD graph and adds
 * a visible trail only for the case-study archive, where the theme omits it.
 */
class Breadcrumbs {

	/**
	 * Connect breadcrumb functionality to WordPress.
	 */
	public function __construct() {
		add_action( 'blocksy:hero:title:after', array( $this, 'render_archive_breadcrumbs' ) );
	}

	/**
	 * Render the trail missing from the case-study archive title.
	 *
	 * @return void
	 */
	public function render_archive_breadcrumbs() {
		if ( ! is_post_type_archive( 'case-studies' ) ) {
			return;
		}

		if ( ! \WP_Block_Type_Registry::get_instance()->is_registered( 'blocksy/breadcrumbs' ) ) {
			return;
		}

		echo do_blocks( '<!-- wp:blocksy/breadcrumbs {"style":{"spacing":{"margin":{"top":"var:preset|spacing|20"}}}} /-->' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered by a registered dynamic block.
	}

	/**
	 * Build a BreadcrumbList node from the same trail used by the visible block.
	 *
	 * @param string $page_url Canonical URL for the current page.
	 * @return array
	 */
	public function get_schema_node( $page_url ) {
		$items = $this->get_breadcrumb_items();

		if ( count( $items ) < 2 || '' === $page_url ) {
			return array();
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
			return array();
		}

		return array(
			'@type'           => 'BreadcrumbList',
			'@id'             => $page_url . '#breadcrumb',
			'itemListElement' => $item_list,
		);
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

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
 * Supplies one BreadcrumbList node to the consolidated JSON-LD graph.
 */
class Breadcrumbs {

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

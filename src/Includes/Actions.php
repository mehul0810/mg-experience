<?php
/**
 * MG Experience content type registrations.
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
 * Registers the post types and taxonomies owned by the plugin.
 */
class Actions {

	/**
	 * Increment when content type rewrite rules change.
	 *
	 * @var string
	 */
	const REWRITE_RULES_VERSION = '3';

	/**
	 * Connect registrations to WordPress.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_content_types' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ), 99 );
	}

	/**
	 * Register all plugin-owned content types.
	 *
	 * @return void
	 */
	public function register_content_types() {
		$this->register_product_category_taxonomy();
		$this->register_case_studies_post_type();
		$this->register_products_post_type();
		$this->register_services_post_type();
	}

	/**
	 * Refresh rewrite rules once after a registered route changes.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules() {
		if ( self::REWRITE_RULES_VERSION === get_option( 'mg_experience_rewrite_rules_version' ) ) {
			return;
		}

		flush_rewrite_rules( false );
		$this->mark_rewrite_rules_current();
	}

	/**
	 * Record that the current rewrite rules have been generated.
	 *
	 * @return void
	 */
	public function mark_rewrite_rules_current() {
		// This one-byte sentinel is read on every request, so keep it in alloptions.
		update_option( 'mg_experience_rewrite_rules_version', self::REWRITE_RULES_VERSION, true );
	}

	/**
	 * Register product categories.
	 *
	 * @return void
	 */
	private function register_product_category_taxonomy() {
		register_taxonomy(
			'product-category',
			array( 'mg-product' ),
			array(
				'labels'       => array(
					'name'                       => __( 'Product Categories', 'mg-experience' ),
					'singular_name'              => __( 'Product Category', 'mg-experience' ),
					'menu_name'                  => __( 'Product Categories', 'mg-experience' ),
					'all_items'                  => __( 'All Product Categories', 'mg-experience' ),
					'edit_item'                  => __( 'Edit Product Category', 'mg-experience' ),
					'view_item'                  => __( 'View Product Category', 'mg-experience' ),
					'update_item'                => __( 'Update Product Category', 'mg-experience' ),
					'add_new_item'               => __( 'Add New Product Category', 'mg-experience' ),
					'new_item_name'              => __( 'New Product Category Name', 'mg-experience' ),
					'search_items'               => __( 'Search Product Categories', 'mg-experience' ),
					'popular_items'              => __( 'Popular Product Categories', 'mg-experience' ),
					'separate_items_with_commas' => __( 'Separate product categories with commas', 'mg-experience' ),
					'add_or_remove_items'        => __( 'Add or remove product categories', 'mg-experience' ),
					'choose_from_most_used'      => __( 'Choose from the most used product categories', 'mg-experience' ),
					'not_found'                  => __( 'No product categories found', 'mg-experience' ),
					'no_terms'                   => __( 'No product categories', 'mg-experience' ),
					'items_list_navigation'      => __( 'Product Categories list navigation', 'mg-experience' ),
					'items_list'                 => __( 'Product Categories list', 'mg-experience' ),
					'back_to_items'              => __( '← Go to product categories', 'mg-experience' ),
					'item_link'                  => __( 'Product Category Link', 'mg-experience' ),
					'item_link_description'      => __( 'A link to a product category', 'mg-experience' ),
				),
				'public'       => true,
				'show_in_menu' => true,
				'show_in_rest' => true,
			)
		);
	}

	/**
	 * Register case studies.
	 *
	 * @return void
	 */
	private function register_case_studies_post_type() {
		register_post_type(
			'case-studies',
			array(
				'labels'           => $this->get_post_type_labels( 'Case Study', 'Case Studies' ),
				'public'           => true,
				'has_archive'      => 'case-studies',
				'show_in_rest'     => true,
				'menu_icon'        => 'dashicons-admin-post',
				'supports'         => array( 'title', 'editor', 'thumbnail', 'custom-fields' ),
				'rewrite'          => array(
					'slug'       => 'case-studies',
					'with_front' => false,
					'feeds'      => false,
				),
				'delete_with_user' => false,
			)
		);
	}

	/**
	 * Register products.
	 *
	 * @return void
	 */
	private function register_products_post_type() {
		register_post_type(
			'mg-product',
			array(
				'labels'           => $this->get_post_type_labels( 'Product', 'Products' ),
				'public'           => true,
				'has_archive'      => 'products',
				'show_in_rest'     => true,
				'menu_icon'        => 'dashicons-admin-post',
				'supports'         => array( 'title', 'editor', 'excerpt', 'thumbnail', 'custom-fields' ),
				'taxonomies'       => array( 'product-category' ),
				'rewrite'          => array(
					'slug'       => 'products',
					'with_front' => false,
				),
				'delete_with_user' => false,
			)
		);
	}

	/**
	 * Register services.
	 *
	 * @return void
	 */
	private function register_services_post_type() {
		register_post_type(
			'service',
			array(
				'labels'           => $this->get_post_type_labels( 'Service', 'Services' ),
				'public'           => true,
				'hierarchical'     => true,
				'show_in_rest'     => true,
				'menu_icon'        => 'dashicons-admin-post',
				'supports'         => array( 'title', 'editor', 'excerpt', 'page-attributes', 'thumbnail', 'custom-fields' ),
				'has_archive'      => 'services',
				'rewrite'          => array(
					'slug'       => 'services',
					'with_front' => false,
					'feeds'      => false,
				),
				'delete_with_user' => false,
			)
		);
	}

	/**
	 * Build the standard labels used by the migrated post types.
	 *
	 * @param string $singular Singular post type label.
	 * @param string $plural   Plural post type label.
	 * @return array
	 */
	private function get_post_type_labels( $singular, $plural ) {
		$singular_lower = strtolower( $singular );
		$plural_lower   = strtolower( $plural );

		return array(
			'name'                     => $plural,
			'singular_name'            => $singular,
			'menu_name'                => $plural,
			'all_items'                => sprintf( __( 'All %s', 'mg-experience' ), $plural ),
			'edit_item'                => sprintf( __( 'Edit %s', 'mg-experience' ), $singular ),
			'view_item'                => sprintf( __( 'View %s', 'mg-experience' ), $singular ),
			'view_items'               => sprintf( __( 'View %s', 'mg-experience' ), $plural ),
			'add_new_item'             => sprintf( __( 'Add New %s', 'mg-experience' ), $singular ),
			'add_new'                  => sprintf( __( 'Add New %s', 'mg-experience' ), $singular ),
			'new_item'                 => sprintf( __( 'New %s', 'mg-experience' ), $singular ),
			'parent_item_colon'        => sprintf( __( 'Parent %s:', 'mg-experience' ), $singular ),
			'search_items'             => sprintf( __( 'Search %s', 'mg-experience' ), $plural ),
			'not_found'                => sprintf( __( 'No %s found', 'mg-experience' ), $plural_lower ),
			'not_found_in_trash'       => sprintf( __( 'No %s found in Trash', 'mg-experience' ), $plural_lower ),
			'archives'                 => sprintf( __( '%s Archives', 'mg-experience' ), $singular ),
			'attributes'               => sprintf( __( '%s Attributes', 'mg-experience' ), $singular ),
			'insert_into_item'         => sprintf( __( 'Insert into %s', 'mg-experience' ), $singular_lower ),
			'uploaded_to_this_item'    => sprintf( __( 'Uploaded to this %s', 'mg-experience' ), $singular_lower ),
			'filter_items_list'        => sprintf( __( 'Filter %s list', 'mg-experience' ), $plural_lower ),
			'filter_by_date'           => sprintf( __( 'Filter %s by date', 'mg-experience' ), $plural_lower ),
			'items_list_navigation'    => sprintf( __( '%s list navigation', 'mg-experience' ), $plural ),
			'items_list'               => sprintf( __( '%s list', 'mg-experience' ), $plural ),
			'item_published'           => sprintf( __( '%s published.', 'mg-experience' ), $singular ),
			'item_published_privately' => sprintf( __( '%s published privately.', 'mg-experience' ), $singular ),
			'item_reverted_to_draft'   => sprintf( __( '%s reverted to draft.', 'mg-experience' ), $singular ),
			'item_scheduled'           => sprintf( __( '%s scheduled.', 'mg-experience' ), $singular ),
			'item_updated'             => sprintf( __( '%s updated.', 'mg-experience' ), $singular ),
			'item_link'                => sprintf( __( '%s Link', 'mg-experience' ), $singular ),
			'item_link_description'    => sprintf( __( 'A link to a %s.', 'mg-experience' ), $singular_lower ),
		);
	}
}

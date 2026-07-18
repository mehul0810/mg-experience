<?php
/**
 * Site JSON-LD graph builder.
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
 * Builds the canonical identity, page, content, breadcrumb, and FAQ nodes.
 */
class SchemaGraph {

	/**
	 * Whether the active canonical owner intentionally removed schema output.
	 *
	 * @var bool
	 */
	private $schema_suppressed = false;

	/**
	 * Breadcrumb schema provider.
	 *
	 * @var Breadcrumbs
	 */
	private $breadcrumbs;

	/**
	 * FAQ schema provider.
	 *
	 * @var CoreAccordionFaqSchema
	 */
	private $faq_schema;

	/**
	 * Product schema provider.
	 *
	 * @var ProductSchema
	 */
	private $product_schema;

	/**
	 * Create the graph builder.
	 *
	 * @param Breadcrumbs            $breadcrumbs    Breadcrumb schema provider.
	 * @param CoreAccordionFaqSchema $faq_schema     FAQ schema provider.
	 * @param ProductSchema          $product_schema Product schema provider.
	 */
	public function __construct( Breadcrumbs $breadcrumbs, CoreAccordionFaqSchema $faq_schema, ProductSchema $product_schema ) {
		$this->breadcrumbs    = $breadcrumbs;
		$this->faq_schema     = $faq_schema;
		$this->product_schema = $product_schema;
	}

	/**
	 * Build all schema nodes for the current public request.
	 *
	 * @return array
	 */
	public function build() {
		$this->schema_suppressed = false;
		$page_url = $this->get_canonical_url();

		if ( '' === $page_url ) {
			return array();
		}

		$person_id  = home_url( '/#person' );
		$website_id = home_url( '/#website' );
		$webpage_id = $page_url . '#webpage';
		$post_id    = is_singular() ? get_queried_object_id() : 0;
		$nodes      = array(
			$this->build_person_image_node(),
			$this->build_person_node( $person_id ),
			$this->build_website_node( $website_id, $person_id ),
		);

		$primary_image = $post_id && ! is_page( 'about' ) ? $this->build_primary_image_node( $post_id, $page_url ) : array();
		$entity        = $post_id ? $this->build_content_entity( $post_id, $page_url, $webpage_id, $person_id, $primary_image ) : array();
		$breadcrumb    = is_front_page() ? array() : $this->breadcrumbs->get_schema_node( $page_url );
		$faq           = $post_id ? $this->faq_schema->get_schema_node( $post_id, $page_url ) : array();
		$page          = $this->build_page_node( $post_id, $page_url, $website_id );

		if ( ! empty( $primary_image ) ) {
			$page['primaryImageOfPage'] = array( '@id' => $primary_image['@id'] );
			$nodes[]                    = $primary_image;
		} elseif ( is_page( 'about' ) ) {
			$page['primaryImageOfPage'] = array( '@id' => home_url( '/#person-image' ) );
		}

		if ( ! empty( $entity ) ) {
			$page['mainEntity'] = array( '@id' => $entity['@id'] );
		} elseif ( is_page( 'about' ) ) {
			$page['mainEntity'] = array( '@id' => $person_id );
		}

		if ( is_front_page() ) {
			$page['about'] = array( '@id' => $person_id );
		}

		if ( ! empty( $breadcrumb ) ) {
			$page['breadcrumb'] = array( '@id' => $breadcrumb['@id'] );
		}

		if ( ! empty( $faq ) ) {
			$page['subjectOf'] = array( '@id' => $faq['@id'] );
		}

		$nodes[] = $page;

		if ( ! empty( $entity ) ) {
			$nodes[] = $entity;
		}

		if ( ! empty( $breadcrumb ) ) {
			$nodes[] = $breadcrumb;
		}

		if ( ! empty( $faq ) ) {
			$nodes[] = $faq;
		}

		return $nodes;
	}

	/**
	 * Build the canonical profile image node.
	 *
	 * @return array
	 */
	private function build_person_image_node() {
		$image_url = home_url( '/wp-content/uploads/2026/06/about-mehul-gohil-headshot-1024x1024.avif' );

		return array(
			'@type'      => 'ImageObject',
			'@id'        => home_url( '/#person-image' ),
			'url'        => $image_url,
			'contentUrl' => $image_url,
			'width'      => 1024,
			'height'     => 1024,
			'caption'    => 'Mehul Gohil',
		);
	}

	/**
	 * Build one privacy-conscious Person identity.
	 *
	 * @param string $person_id Canonical Person node ID.
	 * @return array
	 */
	private function build_person_node( $person_id ) {
		return array(
			'@type'        => 'Person',
			'@id'          => $person_id,
			'name'         => 'Mehul Gohil',
			'url'          => home_url( '/about/' ),
			'image'        => array( '@id' => home_url( '/#person-image' ) ),
			'jobTitle'     => 'Enterprise WordPress Developer and Consultant',
			'description'  => 'Enterprise WordPress developer and consultant specializing in custom development, performance, migrations, and complex integrations.',
			'homeLocation' => array(
				'@type'   => 'Place',
				'name'    => 'Ahmedabad, India',
				'address' => array(
					'@type'           => 'PostalAddress',
					'addressLocality' => 'Ahmedabad',
					'addressCountry'  => 'IN',
				),
			),
			'sameAs'       => array(
				'https://profiles.wordpress.org/mehul0810/',
				'https://github.com/mehul0810',
				'https://www.linkedin.com/in/mehulgohilindia/',
				'https://www.codeable.io/developers/mehul-gohil',
				'https://www.toptal.com/developers/resume/mehul-gohil',
				'https://wpfolks.org/folk/mehulgohil/',
				'https://stackoverflow.com/users/1771803/mehul-gohil',
			),
		);
	}

	/**
	 * Build the canonical WebSite node.
	 *
	 * @param string $website_id Canonical WebSite node ID.
	 * @param string $person_id  Canonical Person node ID.
	 * @return array
	 */
	private function build_website_node( $website_id, $person_id ) {
		return array(
			'@type'         => 'WebSite',
			'@id'           => $website_id,
			'url'           => home_url( '/' ),
			'name'          => get_bloginfo( 'name' ),
			'alternateName' => 'mehulgohil.com',
			'publisher'     => array( '@id' => $person_id ),
			'inLanguage'    => $this->get_language(),
		);
	}

	/**
	 * Build the current page node.
	 *
	 * @param int    $post_id    Current post ID, if singular.
	 * @param string $page_url   Canonical page URL.
	 * @param string $website_id Canonical WebSite node ID.
	 * @return array
	 */
	private function build_page_node( $post_id, $page_url, $website_id ) {
		$page = array(
			'@type'      => $this->get_page_type(),
			'@id'        => $page_url . '#webpage',
			'url'        => $page_url,
			'name'       => $this->get_page_name( $post_id ),
			'isPartOf'   => array( '@id' => $website_id ),
			'inLanguage' => $this->get_language(),
		);
		$description = $this->get_page_description( $post_id );

		if ( '' !== $description ) {
			$page['description'] = $description;
		}

		if ( $post_id ) {
			$page['datePublished'] = get_post_time( 'c', true, $post_id );
			$page['dateModified']  = get_post_modified_time( 'c', true, $post_id );
		}

		return $page;
	}

	/**
	 * Build a content-specific entity for supported singular post types.
	 *
	 * @param int    $post_id       Post ID.
	 * @param string $page_url      Canonical page URL.
	 * @param string $webpage_id    Current WebPage node ID.
	 * @param string $person_id     Canonical Person node ID.
	 * @param array  $primary_image Optional featured image node.
	 * @return array
	 */
	private function build_content_entity( $post_id, $page_url, $webpage_id, $person_id, array $primary_image ) {
		$post_type = get_post_type( $post_id );

		if ( ! in_array( $post_type, array( 'post', 'case-studies', 'service', 'mg-product' ), true ) ) {
			return array();
		}

		$name        = $this->normalize_text( get_the_title( $post_id ) );
		$description = $this->get_page_description( $post_id );
		$image       = ! empty( $primary_image['@id'] ) ? array( '@id' => $primary_image['@id'] ) : null;

		if ( 'post' === $post_type || 'case-studies' === $post_type ) {
			$article = array(
				'@type'           => 'post' === $post_type ? 'BlogPosting' : 'Article',
				'@id'             => $page_url . '#article',
				'url'             => $page_url,
				'headline'        => $name,
				'mainEntityOfPage' => array( '@id' => $webpage_id ),
				'isPartOf'        => array( '@id' => $webpage_id ),
				'author'          => array( '@id' => $person_id ),
				'publisher'       => array( '@id' => $person_id ),
				'datePublished'   => get_post_time( 'c', true, $post_id ),
				'dateModified'    => get_post_modified_time( 'c', true, $post_id ),
				'inLanguage'      => $this->get_language(),
			);

			if ( '' !== $description ) {
				$article['description'] = $description;
			}

			if ( $image ) {
				$article['image'] = $image;
			}

			if ( 'post' === $post_type ) {
				$sections = wp_get_post_terms( $post_id, 'category', array( 'fields' => 'names' ) );

				if ( ! is_wp_error( $sections ) && ! empty( $sections ) ) {
					$article['articleSection'] = array_values( $sections );
				}
			}

			return $article;
		}

		if ( 'service' === $post_type ) {
			$service = array(
				'@type'           => 'Service',
				'@id'             => $page_url . '#service',
				'url'             => $page_url,
				'name'            => $name,
				'mainEntityOfPage' => array( '@id' => $webpage_id ),
				'provider'        => array( '@id' => $person_id ),
			);

			if ( '' !== $description ) {
				$service['description'] = $description;
			}

			if ( $image ) {
				$service['image'] = $image;
			}

			return $service;
		}

		if ( 'mg-product' === $post_type ) {
			return $this->product_schema->build_node( $post_id, $page_url, $webpage_id, $name, $description, $image ? $image : array() );
		}

		return array();
	}

	/**
	 * Build a featured image node for the current singular page.
	 *
	 * @param int    $post_id  Post ID.
	 * @param string $page_url Canonical page URL.
	 * @return array
	 */
	private function build_primary_image_node( $post_id, $page_url ) {
		$thumbnail_id = get_post_thumbnail_id( $post_id );

		if ( ! $thumbnail_id ) {
			return array();
		}

		$image = wp_get_attachment_image_src( $thumbnail_id, 'full' );

		if ( ! is_array( $image ) || empty( $image[0] ) ) {
			return array();
		}

		$node = array(
			'@type'      => 'ImageObject',
			'@id'        => $page_url . '#primaryimage',
			'url'        => $image[0],
			'contentUrl' => $image[0],
		);

		if ( ! empty( $image[1] ) ) {
			$node['width'] = (int) $image[1];
		}

		if ( ! empty( $image[2] ) ) {
			$node['height'] = (int) $image[2];
		}

		$caption = $this->normalize_text( wp_get_attachment_caption( $thumbnail_id ) );

		if ( '' === $caption ) {
			$caption = $this->normalize_text( get_post_meta( $thumbnail_id, '_wp_attachment_image_alt', true ) );
		}

		if ( '' !== $caption ) {
			$node['caption'] = $caption;
		}

		return $node;
	}

	/**
	 * Resolve the canonical URL for supported requests.
	 *
	 * @return string
	 */
	private function get_canonical_url() {
		if ( is_front_page() ) {
			return $this->resolve_canonical_url( home_url( '/' ) );
		}

		if ( is_singular() ) {
			$post_id = get_queried_object_id();
			$url     = wp_get_canonical_url( $post_id );

			return $url ? $this->resolve_canonical_url( $url ) : '';
		}

		if ( is_home() ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );
			$url            = $page_for_posts ? get_permalink( $page_for_posts ) : home_url( '/blog/' );

			return $this->resolve_canonical_url( $this->maybe_get_paged_url( $url ) );
		}

		if ( is_post_type_archive() ) {
			$post_type = get_query_var( 'post_type' );
			$post_type = is_array( $post_type ) ? reset( $post_type ) : $post_type;
			$url       = $post_type ? get_post_type_archive_link( $post_type ) : '';

			return $url ? $this->resolve_canonical_url( $this->maybe_get_paged_url( $url ) ) : '';
		}

		if ( is_category() || is_tag() || is_tax() ) {
			$url = get_term_link( get_queried_object() );

			return ! is_wp_error( $url ) ? $this->resolve_canonical_url( $this->maybe_get_paged_url( $url ) ) : '';
		}

		if ( is_archive() ) {
			return $this->resolve_canonical_url( get_pagenum_link( max( 1, (int) get_query_var( 'paged' ) ) ) );
		}

		return '';
	}

	/**
	 * Use the same final canonical URL as Rank Math when it owns the HTML tag.
	 *
	 * @param string $fallback_url Core-derived canonical URL.
	 * @return string
	 */
	public function resolve_canonical_url( $fallback_url ) {
		$canonical = $fallback_url;
		$rank_math_owns_canonical = false;

		if ( class_exists( '\\RankMath\\Paper\\Paper' ) && method_exists( '\\RankMath\\Paper\\Paper', 'get' ) ) {
			try {
				$paper = \RankMath\Paper\Paper::get();

				if ( is_object( $paper ) && method_exists( $paper, 'get_canonical' ) ) {
					$rank_math_owns_canonical = true;
					$canonical                = $paper->get_canonical();
				}
			} catch ( \Throwable ) {
				$canonical = $fallback_url;
			}
		}

		if ( ! is_string( $canonical ) || '' === trim( $canonical ) ) {
			$this->schema_suppressed = $rank_math_owns_canonical;

			return '';
		}

		return esc_url_raw( $canonical );
	}

	/**
	 * Report an intentional no-output decision made by the canonical owner.
	 *
	 * This lets the output manager distinguish a removed canonical from a graph
	 * construction or encoding failure, where Rank Math remains the fallback.
	 *
	 * @return bool
	 */
	public function is_schema_suppressed() {
		return $this->schema_suppressed;
	}

	/**
	 * Use the current paginated archive URL when applicable.
	 *
	 * @param string $base_url Unpaginated archive URL.
	 * @return string
	 */
	private function maybe_get_paged_url( $base_url ) {
		$paged = (int) get_query_var( 'paged' );

		return $paged > 1 ? get_pagenum_link( $paged ) : $base_url;
	}

	/**
	 * Select a page type that reflects the visible route.
	 *
	 * @return string
	 */
	private function get_page_type() {
		if ( is_page( 'about' ) ) {
			return 'ProfilePage';
		}

		if ( is_page( 'contact' ) ) {
			return 'ContactPage';
		}

		if ( is_home() || is_archive() ) {
			return 'CollectionPage';
		}

		return 'WebPage';
	}

	/**
	 * Get the visible name of the current page or archive.
	 *
	 * @param int $post_id Current post ID, if singular.
	 * @return string
	 */
	private function get_page_name( $post_id ) {
		if ( is_front_page() ) {
			return $this->normalize_text( get_bloginfo( 'name' ) );
		}

		if ( $post_id ) {
			return $this->normalize_text( get_the_title( $post_id ) );
		}

		if ( is_home() ) {
			$page_for_posts = (int) get_option( 'page_for_posts' );

			return $page_for_posts ? $this->normalize_text( get_the_title( $page_for_posts ) ) : 'Blog';
		}

		if ( is_post_type_archive() ) {
			return $this->normalize_text( post_type_archive_title( '', false ) );
		}

		if ( is_category() || is_tag() || is_tax() ) {
			return $this->normalize_text( single_term_title( '', false ) );
		}

		return $this->normalize_text( get_the_archive_title() );
	}

	/**
	 * Get a concise public description from the current visible content.
	 *
	 * @param int $post_id Current post ID, if singular.
	 * @return string
	 */
	private function get_page_description( $post_id ) {
		if ( $post_id ) {
			$post = get_post( $post_id );

			if ( ! $post ) {
				return '';
			}

			$description = '' !== trim( (string) $post->post_excerpt ) ? $post->post_excerpt : $post->post_content;
		} elseif ( is_archive() ) {
			$description = get_the_archive_description();
		} else {
			$description = get_bloginfo( 'description' );
		}

		$description = $this->normalize_text( strip_shortcodes( $description ) );

		return '' !== $description ? wp_trim_words( $description, 45, '' ) : '';
	}

	/**
	 * Get the site's language in a schema-friendly form.
	 *
	 * @return string
	 */
	private function get_language() {
		$language = get_bloginfo( 'language' );

		return $language ? $language : str_replace( '_', '-', get_locale() );
	}

	/**
	 * Normalize markup for schema text values.
	 *
	 * @param string $value HTML or plain text.
	 * @return string
	 */
	private function normalize_text( $value ) {
		$value = html_entity_decode( wp_strip_all_tags( (string) $value ), ENT_QUOTES, get_bloginfo( 'charset' ) );
		$value = preg_replace( '/\s+/', ' ', $value );

		return trim( (string) $value );
	}
}

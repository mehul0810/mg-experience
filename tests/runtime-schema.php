<?php
/**
 * Local end-to-end schema contract check.
 *
 * Usage: php tests/runtime-schema.php https://mg.wp.local
 *
 * @package MG_Experience
 */

if ( 'cli' !== PHP_SAPI ) {
	exit( 1 );
}

$base_url = rtrim( $argv[1] ?? 'https://mg.wp.local', '/' );
$host     = (string) parse_url( $base_url, PHP_URL_HOST );
$is_local = 'localhost' === $host || str_ends_with( $host, '.local' );
$context  = stream_context_create(
	array(
		'http' => array(
			'ignore_errors' => true,
			'timeout'       => 20,
		),
		'ssl'  => array(
			'verify_peer'      => ! $is_local,
			'verify_peer_name' => ! $is_local,
		),
	)
);
$fixtures = array(
	'/' => array(
		'types'       => array( 'WebPage' ),
		'absent'      => array( 'Article', 'BlogPosting', 'Service' ),
		'faq_count'   => 8,
		'breadcrumbs' => 0,
	),
	'/about/' => array(
		'types'       => array( 'ProfilePage' ),
		'absent'      => array( 'Article', 'BlogPosting' ),
		'faq_count'   => 0,
		'breadcrumbs' => 1,
	),
	'/privacy-policy/' => array(
		'types'       => array( 'WebPage' ),
		'absent'      => array( 'Article', 'BlogPosting' ),
		'faq_count'   => 0,
		'breadcrumbs' => 1,
	),
	'/contact/' => array(
		'types'       => array( 'ContactPage', 'FAQPage' ),
		'absent'      => array( 'Article', 'BlogPosting' ),
		'faq_count'   => 5,
		'breadcrumbs' => 1,
	),
	'/blog/wordpress-hooks/' => array(
		'types'       => array( 'WebPage', 'BlogPosting', 'FAQPage' ),
		'faq_count'   => 5,
		'breadcrumbs' => 1,
	),
	'/blog/redis-object-cache-wordpress/' => array(
		'types'       => array( 'WebPage', 'BlogPosting', 'FAQPage' ),
		'faq_count'   => 6,
		'breadcrumbs' => 1,
	),
	'/services/' => array(
		'types'       => array( 'CollectionPage' ),
		'absent'      => array( 'Article', 'BlogPosting', 'Service' ),
		'faq_count'   => 0,
		'breadcrumbs' => 1,
	),
	'/services/wordpress-website-development/' => array(
		'types'       => array( 'WebPage', 'Service', 'FAQPage' ),
		'faq_count'   => 6,
		'breadcrumbs' => 1,
	),
	'/case-studies/' => array(
		'types'       => array( 'CollectionPage' ),
		'absent'      => array( 'Article', 'BlogPosting' ),
		'faq_count'   => 0,
		'breadcrumbs' => 1,
	),
	'/case-studies/photoeventdd-wix-to-wordpress/' => array(
		'types'       => array( 'WebPage', 'Article' ),
		'faq_count'   => 0,
		'breadcrumbs' => 1,
	),
	'/products/mastercard-for-givewp/' => array(
		'types'       => array( 'WebPage', 'FAQPage' ),
		'absent'      => array( 'Product', 'SoftwareApplication' ),
		'faq_count'   => 5,
		'breadcrumbs' => 1,
	),
);
$excluded_fixtures = array(
	'/schema-contract-missing-page/' => 404,
	'/?s=schema-contract-probe'      => 200,
);
$failures = array();

foreach ( $fixtures as $path => $expectation ) {
	$url                 = $base_url . $path;
	$http_response_header = array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	$html                = file_get_contents( $url, false, $context ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$status_line         = $http_response_header[0] ?? '';

	if ( false === $html || ! preg_match( '/\s200\s/', $status_line ) ) {
		$failures[] = $path . ': expected HTTP 200, received ' . ( $status_line ?: 'no response' );
		continue;
	}

	preg_match_all( '~<script\b[^>]*type=["\']application/ld\+json["\'][^>]*>.*?</script>~is', $html, $all_scripts );
	preg_match_all( '~<script\b[^>]*id=["\']mg-experience-schema["\'][^>]*>(.*?)</script>~is', $html, $mg_scripts );

	if ( 1 !== count( $all_scripts[0] ) || 1 !== count( $mg_scripts[1] ) ) {
		$failures[] = sprintf( '%s: expected one MG JSON-LD script, found %d JSON-LD and %d MG scripts', $path, count( $all_scripts[0] ), count( $mg_scripts[1] ) );
		continue;
	}

	$document = json_decode( $mg_scripts[1][0], true );
	$graph    = is_array( $document['@graph'] ?? null ) ? $document['@graph'] : array();

	if ( JSON_ERROR_NONE !== json_last_error() || 'https://schema.org' !== ( $document['@context'] ?? '' ) ) {
		$failures[] = $path . ': invalid schema graph document';
		continue;
	}

	$types = array_column( $graph, '@type' );
	$page_nodes = array_values(
		array_filter(
			$graph,
			static function ( $node ) {
				return str_ends_with( $node['@id'] ?? '', '#webpage' );
			}
		)
	);

	foreach ( array_merge( array( 'Person', 'WebSite' ), $expectation['types'] ) as $type ) {
		if ( ! in_array( $type, $types, true ) ) {
			$failures[] = $path . ': missing top-level ' . $type;
		}
	}

	foreach ( $expectation['absent'] ?? array() as $absent_type ) {
		if ( in_array( $absent_type, $types, true ) ) {
			$failures[] = $path . ': contains unexpected ' . $absent_type;
		}
	}

	foreach ( array( 'NewsArticle', 'SearchAction' ) as $forbidden_type ) {
		if ( in_array( $forbidden_type, $types, true ) ) {
			$failures[] = $path . ': contains forbidden ' . $forbidden_type;
		}
	}

	if ( 1 !== count( $page_nodes ) ) {
		$failures[] = $path . ': expected exactly one page node';
	} elseif ( '/' === $path ) {
		if ( $base_url . '/#person' !== ( $page_nodes[0]['about']['@id'] ?? '' ) ) {
			$failures[] = $path . ': homepage must reference the canonical Person as about';
		}
	} elseif ( isset( $page_nodes[0]['about'] ) ) {
		$failures[] = $path . ': non-home page incorrectly claims the canonical Person as its subject';
	}

	$person_nodes = array_values(
		array_filter(
			$graph,
			static function ( $node ) {
				return 'Person' === ( $node['@type'] ?? '' );
			}
		)
	);

	if ( 1 !== count( $person_nodes ) || $base_url . '/#person' !== ( $person_nodes[0]['@id'] ?? '' ) ) {
		$failures[] = $path . ': canonical Person identity is not unique';
	}

	$person_image_id = $person_nodes[0]['image']['@id'] ?? '';
	$person_images   = array_values(
		array_filter(
			$graph,
			static function ( $node ) use ( $person_image_id ) {
				return $person_image_id === ( $node['@id'] ?? '' );
			}
		)
	);

	if ( 1 !== count( $person_images ) || ! str_ends_with( $person_images[0]['contentUrl'] ?? '', '/about-mehul-gohil-headshot-1024x1024.avif' ) ) {
		$failures[] = $path . ': canonical Person does not reference the approved headshot';
	}

	if ( '/about/' === $path ) {
		$profile_pages = array_values(
			array_filter(
				$graph,
				static function ( $node ) {
					return 'ProfilePage' === ( $node['@type'] ?? '' );
				}
			)
		);

		if (
			1 !== count( $profile_pages )
			|| $base_url . '/#person' !== ( $profile_pages[0]['mainEntity']['@id'] ?? '' )
			|| $person_image_id !== ( $profile_pages[0]['primaryImageOfPage']['@id'] ?? '' )
		) {
			$failures[] = $path . ': ProfilePage does not use the canonical Person and headshot';
		}
	}

	$entity_references = array(
		'BlogPosting'         => 'author',
		'Article'             => 'author',
		'Service'             => 'provider',
	);

	foreach ( $entity_references as $entity_type => $reference_key ) {
		$entity_nodes = array_values(
			array_filter(
				$graph,
				static function ( $node ) use ( $entity_type ) {
					return $entity_type === ( $node['@type'] ?? '' );
				}
			)
		);

		if ( ! empty( $entity_nodes ) && $base_url . '/#person' !== ( $entity_nodes[0][ $reference_key ]['@id'] ?? '' ) ) {
			$failures[] = sprintf( '%s: %s does not reference the canonical Person as %s', $path, $entity_type, $reference_key );
		}
	}

	$ids = array_values( array_filter( array_column( $graph, '@id' ) ) );

	if ( count( $ids ) !== count( array_unique( $ids ) ) ) {
		$failures[] = $path . ': duplicate top-level @id values';
	}

	$encoded_graph = json_encode( $graph );

	foreach ( array( 'streetAddress', 'email', 'gender' ) as $private_key ) {
		if ( false !== strpos( $encoded_graph, '"' . $private_key . '"' ) ) {
			$failures[] = $path . ': exposes ' . $private_key;
		}
	}

	if ( false !== strpos( $encoded_graph, 'mehulgohil.in' ) ) {
		$failures[] = $path . ': includes the intentionally excluded alternate-domain identity';
	}

	$faq_nodes = array_values(
		array_filter(
			$graph,
			static function ( $node ) {
				return 'FAQPage' === ( $node['@type'] ?? '' );
			}
		)
	);
	$faq_count = ! empty( $faq_nodes ) && is_array( $faq_nodes[0]['mainEntity'] ?? null ) ? count( $faq_nodes[0]['mainEntity'] ) : 0;

	if ( $expectation['faq_count'] !== $faq_count ) {
		$failures[] = sprintf( '%s: expected %d FAQ entries, found %d', $path, $expectation['faq_count'], $faq_count );
	}

	$breadcrumb_count = count(
		array_filter(
			$graph,
			static function ( $node ) {
				return 'BreadcrumbList' === ( $node['@type'] ?? '' );
			}
		)
	);

	if ( $expectation['breadcrumbs'] !== $breadcrumb_count ) {
		$failures[] = sprintf( '%s: expected %d BreadcrumbList nodes, found %d', $path, $expectation['breadcrumbs'], $breadcrumb_count );
	}
}

foreach ( $excluded_fixtures as $path => $expected_status ) {
	$url                  = $base_url . $path;
	$http_response_header = array(); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
	$html                 = file_get_contents( $url, false, $context ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	$status_line          = $http_response_header[0] ?? '';

	if ( false === $html || ! preg_match( '/\s' . $expected_status . '\s/', $status_line ) ) {
		$failures[] = sprintf( '%s: expected HTTP %d, received %s', $path, $expected_status, $status_line ?: 'no response' );
		continue;
	}

	if ( preg_match( '~<script\b[^>]*type=["\']application/ld\+json["\']~i', $html ) ) {
		$failures[] = $path . ': no JSON-LD may render on intentionally excluded requests';
	}
}

if ( ! empty( $failures ) ) {
	fwrite( STDERR, "Schema runtime validation failed:\n- " . implode( "\n- ", $failures ) . "\n" );
	exit( 1 );
}

echo sprintf( "Schema runtime validation passed for %d routes and %d exclusions.\n", count( $fixtures ), count( $excluded_fixtures ) );

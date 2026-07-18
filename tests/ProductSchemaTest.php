<?php
/**
 * Product schema settings and graph tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\ProductSchema;
use PHPUnit\Framework\TestCase;

class ProductSchemaTest extends TestCase {

	/**
	 * Reset product field fixtures.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['mg_test_post_meta']    = array();
		$GLOBALS['mg_test_meta_updates'] = array();
		$GLOBALS['mg_test_meta_deletes'] = array();
		$GLOBALS['mg_test_nonce_valid']  = true;
		$GLOBALS['mg_test_can_edit']     = true;
		$_POST                          = array();
	}

	/**
	 * Products without an explicit complete offer never claim Product schema.
	 *
	 * @return void
	 */
	public function test_product_schema_requires_enablement_price_and_currency() {
		$schema = new ProductSchema();

		$this->assertSame( array(), $schema->build_node( 7, 'https://example.com/product/', 'https://example.com/product/#webpage', 'Product', '', array() ) );

		$GLOBALS['mg_test_post_meta'][7][ ProductSchema::META_ENABLED ] = '1';
		$this->assertSame( array(), $schema->build_node( 7, 'https://example.com/product/', 'https://example.com/product/#webpage', 'Product', '', array() ) );

		$GLOBALS['mg_test_post_meta'][7][ ProductSchema::META_LOW_PRICE ] = '99.99';
		$this->assertSame( array(), $schema->build_node( 7, 'https://example.com/product/', 'https://example.com/product/#webpage', 'Product', '', array() ) );
	}

	/**
	 * One configured price produces an Offer linked to the canonical page.
	 *
	 * @return void
	 */
	public function test_builds_single_offer_product_node() {
		$GLOBALS['mg_test_post_meta'][11] = array(
			ProductSchema::META_ENABLED      => '1',
			ProductSchema::META_BRAND        => 'MG Plugins',
			ProductSchema::META_CURRENCY     => 'usd',
			ProductSchema::META_LOW_PRICE    => '99.99',
			ProductSchema::META_AVAILABILITY => 'InStock',
		);
		$schema = new ProductSchema();
		$node   = $schema->build_node(
			11,
			'https://example.com/products/gateway/',
			'https://example.com/products/gateway/#webpage',
			'Gateway',
			'A payment gateway.',
			array( '@id' => 'https://example.com/products/gateway/#primaryimage' )
		);

		$this->assertSame( 'Product', $node['@type'] );
		$this->assertSame( 'Offer', $node['offers']['@type'] );
		$this->assertSame( '99.99', $node['offers']['price'] );
		$this->assertSame( 'USD', $node['offers']['priceCurrency'] );
		$this->assertSame( 'https://schema.org/InStock', $node['offers']['availability'] );
		$this->assertSame( 'MG Plugins', $node['brand']['name'] );
		$this->assertSame( array( '@id' => 'https://example.com/products/gateway/#primaryimage' ), $node['image'] );
	}

	/**
	 * A price range produces AggregateOffer instead of inventing tier details.
	 *
	 * @return void
	 */
	public function test_builds_aggregate_offer_for_multiple_prices() {
		$GLOBALS['mg_test_post_meta'][12] = array(
			ProductSchema::META_ENABLED     => '1',
			ProductSchema::META_CURRENCY    => 'USD',
			ProductSchema::META_LOW_PRICE   => '99.99',
			ProductSchema::META_HIGH_PRICE  => '199.99',
			ProductSchema::META_OFFER_COUNT => '2',
			ProductSchema::META_OFFER_URL   => 'https://checkout.example.com/gateway/',
		);
		$schema = new ProductSchema();
		$node   = $schema->build_node( 12, 'https://example.com/product/', 'https://example.com/product/#webpage', 'Gateway', '', array() );

		$this->assertSame( 'AggregateOffer', $node['offers']['@type'] );
		$this->assertSame( '99.99', $node['offers']['lowPrice'] );
		$this->assertSame( '199.99', $node['offers']['highPrice'] );
		$this->assertSame( 2, $node['offers']['offerCount'] );
		$this->assertSame( 'https://checkout.example.com/gateway/', $node['offers']['url'] );
	}

	/**
	 * Invalid ranges and non-absolute checkout URLs cannot produce bad schema.
	 *
	 * @return void
	 */
	public function test_rejects_inverted_range_and_relative_checkout_url() {
		$GLOBALS['mg_test_post_meta'][13] = array(
			ProductSchema::META_ENABLED     => '1',
			ProductSchema::META_CURRENCY    => 'USD',
			ProductSchema::META_LOW_PRICE   => '99.99',
			ProductSchema::META_HIGH_PRICE  => '49.99',
			ProductSchema::META_OFFER_URL   => '/relative-checkout/',
		);
		$schema = new ProductSchema();
		$node   = $schema->build_node( 13, 'https://example.com/product/', 'https://example.com/product/#webpage', 'Gateway', '', array() );

		$this->assertSame( 'Offer', $node['offers']['@type'] );
		$this->assertSame( 'https://example.com/product/', $node['offers']['url'] );
	}

	/**
	 * A real range implies at least two offers when count was left blank.
	 *
	 * @return void
	 */
	public function test_price_range_implies_at_least_two_offers() {
		$GLOBALS['mg_test_post_meta'][14] = array(
			ProductSchema::META_ENABLED    => '1',
			ProductSchema::META_CURRENCY   => 'USD',
			ProductSchema::META_LOW_PRICE  => '99.99',
			ProductSchema::META_HIGH_PRICE => '199.99',
		);
		$schema = new ProductSchema();
		$node   = $schema->build_node( 14, 'https://example.com/product/', 'https://example.com/product/#webpage', 'Gateway', '', array() );

		$this->assertSame( 2, $node['offers']['offerCount'] );
	}

	/**
	 * Saved values are sanitized and invalid optional values are removed.
	 *
	 * @return void
	 */
	public function test_save_sanitizes_product_offer_fields() {
		$_POST = array(
			ProductSchema::NONCE_NAME => 'valid',
			'mg_product_schema'       => array(
				'enabled'      => '1',
				'brand'        => '<b>MG Plugins</b>',
				'currency'     => 'usd',
				'low_price'    => '99.99',
				'high_price'   => 'not-a-price',
				'offer_count'  => '2',
				'availability' => 'NotARealValue',
				'offer_url'    => 'https://example.com/buy/',
			),
		);
		$schema = new ProductSchema();
		$schema->save( 15 );

		$this->assertSame( '1', $GLOBALS['mg_test_post_meta'][15][ ProductSchema::META_ENABLED ] );
		$this->assertSame( 'MG Plugins', $GLOBALS['mg_test_post_meta'][15][ ProductSchema::META_BRAND ] );
		$this->assertSame( 'USD', $GLOBALS['mg_test_post_meta'][15][ ProductSchema::META_CURRENCY ] );
		$this->assertSame( '99.99', $GLOBALS['mg_test_post_meta'][15][ ProductSchema::META_LOW_PRICE ] );
		$this->assertSame( '2', $GLOBALS['mg_test_post_meta'][15][ ProductSchema::META_OFFER_COUNT ] );
		$this->assertArrayNotHasKey( ProductSchema::META_HIGH_PRICE, $GLOBALS['mg_test_post_meta'][15] );
		$this->assertArrayNotHasKey( ProductSchema::META_AVAILABILITY, $GLOBALS['mg_test_post_meta'][15] );
	}

	/**
	 * Invalid nonces prevent all product metadata writes.
	 *
	 * @return void
	 */
	public function test_save_rejects_invalid_nonce() {
		$GLOBALS['mg_test_nonce_valid'] = false;
		$_POST = array(
			ProductSchema::NONCE_NAME => 'invalid',
			'mg_product_schema'       => array( 'enabled' => '1' ),
		);
		$schema = new ProductSchema();
		$schema->save( 16 );

		$this->assertSame( array(), $GLOBALS['mg_test_meta_updates'] );
		$this->assertSame( array(), $GLOBALS['mg_test_meta_deletes'] );
	}
}

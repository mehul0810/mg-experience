<?php
/**
 * Product schema settings and graph node builder.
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
 * Stores explicit product offer facts and builds Product JSON-LD when complete.
 */
class ProductSchema {

	const META_ENABLED      = '_mg_product_schema_enabled';
	const META_BRAND        = '_mg_product_schema_brand';
	const META_CURRENCY     = '_mg_product_schema_currency';
	const META_LOW_PRICE    = '_mg_product_schema_low_price';
	const META_HIGH_PRICE   = '_mg_product_schema_high_price';
	const META_OFFER_COUNT  = '_mg_product_schema_offer_count';
	const META_AVAILABILITY = '_mg_product_schema_availability';
	const META_OFFER_URL    = '_mg_product_schema_offer_url';
	const NONCE_ACTION      = 'mg_experience_save_product_schema';
	const NONCE_NAME        = 'mg_experience_product_schema_nonce';

	/**
	 * Allowed Schema.org availability values.
	 *
	 * @var string[]
	 */
	private $availability_values = array(
		'BackOrder',
		'Discontinued',
		'InStock',
		'LimitedAvailability',
		'OnlineOnly',
		'OutOfStock',
		'PreOrder',
		'PreSale',
		'SoldOut',
	);

	/**
	 * Connect product schema controls to WordPress.
	 */
	public function __construct() {
		add_action( 'add_meta_boxes_mg-product', array( $this, 'add_meta_box' ) );
		add_action( 'save_post_mg-product', array( $this, 'save' ) );
	}

	/**
	 * Register the product schema editor.
	 *
	 * @return void
	 */
	public function add_meta_box() {
		add_meta_box(
			'mg-experience-product-schema',
			__( 'Product schema', 'mg-experience' ),
			array( $this, 'render_meta_box' ),
			'mg-product',
			'normal',
			'default'
		);
	}

	/**
	 * Render product offer fields.
	 *
	 * @param \WP_Post $post Current product.
	 * @return void
	 */
	public function render_meta_box( $post ) {
		wp_nonce_field( self::NONCE_ACTION, self::NONCE_NAME );

		$enabled      = '1' === get_post_meta( $post->ID, self::META_ENABLED, true );
		$brand        = get_post_meta( $post->ID, self::META_BRAND, true );
		$currency     = get_post_meta( $post->ID, self::META_CURRENCY, true );
		$low_price    = get_post_meta( $post->ID, self::META_LOW_PRICE, true );
		$high_price   = get_post_meta( $post->ID, self::META_HIGH_PRICE, true );
		$offer_count  = get_post_meta( $post->ID, self::META_OFFER_COUNT, true );
		$availability = get_post_meta( $post->ID, self::META_AVAILABILITY, true );
		$offer_url    = get_post_meta( $post->ID, self::META_OFFER_URL, true );
		?>
		<p>
			<label>
				<input type="checkbox" name="mg_product_schema[enabled]" value="1" <?php checked( $enabled ); ?>>
				<?php esc_html_e( 'Publish Product schema for this product', 'mg-experience' ); ?>
			</label>
		</p>
		<p class="description">
			<?php esc_html_e( 'Enable only when this page offers a real purchasable product. A valid low price and three-letter currency are required before schema is output.', 'mg-experience' ); ?>
		</p>
		<table class="form-table" role="presentation">
			<tr>
				<th scope="row"><label for="mg-product-schema-brand"><?php esc_html_e( 'Brand', 'mg-experience' ); ?></label></th>
				<td><input class="regular-text" id="mg-product-schema-brand" name="mg_product_schema[brand]" type="text" value="<?php echo esc_attr( $brand ); ?>" placeholder="Mehul Gohil"></td>
			</tr>
			<tr>
				<th scope="row"><label for="mg-product-schema-currency"><?php esc_html_e( 'Currency', 'mg-experience' ); ?></label></th>
				<td><input id="mg-product-schema-currency" maxlength="3" name="mg_product_schema[currency]" pattern="[A-Za-z]{3}" size="6" type="text" value="<?php echo esc_attr( $currency ); ?>" placeholder="USD"></td>
			</tr>
			<tr>
				<th scope="row"><label for="mg-product-schema-low-price"><?php esc_html_e( 'Price / low price', 'mg-experience' ); ?></label></th>
				<td><input id="mg-product-schema-low-price" min="0" name="mg_product_schema[low_price]" step="0.01" type="number" value="<?php echo esc_attr( $low_price ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="mg-product-schema-high-price"><?php esc_html_e( 'High price', 'mg-experience' ); ?></label></th>
				<td>
					<input id="mg-product-schema-high-price" min="0" name="mg_product_schema[high_price]" step="0.01" type="number" value="<?php echo esc_attr( $high_price ); ?>">
					<p class="description"><?php esc_html_e( 'Leave blank for a single offer.', 'mg-experience' ); ?></p>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mg-product-schema-offer-count"><?php esc_html_e( 'Offer count', 'mg-experience' ); ?></label></th>
				<td><input id="mg-product-schema-offer-count" min="1" name="mg_product_schema[offer_count]" step="1" type="number" value="<?php echo esc_attr( $offer_count ); ?>"></td>
			</tr>
			<tr>
				<th scope="row"><label for="mg-product-schema-availability"><?php esc_html_e( 'Availability', 'mg-experience' ); ?></label></th>
				<td>
					<select id="mg-product-schema-availability" name="mg_product_schema[availability]">
						<option value=""><?php esc_html_e( 'Not specified', 'mg-experience' ); ?></option>
						<?php foreach ( $this->availability_values as $value ) : ?>
							<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $availability, $value ); ?>><?php echo esc_html( $value ); ?></option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th scope="row"><label for="mg-product-schema-offer-url"><?php esc_html_e( 'Purchase URL', 'mg-experience' ); ?></label></th>
				<td>
					<input class="large-text" id="mg-product-schema-offer-url" name="mg_product_schema[offer_url]" type="url" value="<?php echo esc_attr( $offer_url ); ?>">
					<p class="description"><?php esc_html_e( 'Leave blank to use this product page URL.', 'mg-experience' ); ?></p>
				</td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Persist product schema fields after capability, nonce, and autosave checks.
	 *
	 * @param int $post_id Product post ID.
	 * @return void
	 */
	public function save( $post_id ) {
		if ( ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) || wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id ) ) {
			return;
		}

		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$nonce = isset( $_POST[ self::NONCE_NAME ] ) ? sanitize_text_field( wp_unslash( $_POST[ self::NONCE_NAME ] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Missing

		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return;
		}

		$raw = isset( $_POST['mg_product_schema'] ) && is_array( $_POST['mg_product_schema'] ) ? wp_unslash( $_POST['mg_product_schema'] ) : array(); // phpcs:ignore WordPress.Security.NonceVerification.Missing
		$this->store( $post_id, self::META_ENABLED, ! empty( $raw['enabled'] ) ? '1' : '' );
		$this->store( $post_id, self::META_BRAND, isset( $raw['brand'] ) ? sanitize_text_field( $raw['brand'] ) : '' );
		$this->store( $post_id, self::META_CURRENCY, $this->sanitize_currency( $raw['currency'] ?? '' ) );
		$this->store( $post_id, self::META_LOW_PRICE, $this->sanitize_price( $raw['low_price'] ?? '' ) );
		$this->store( $post_id, self::META_HIGH_PRICE, $this->sanitize_price( $raw['high_price'] ?? '' ) );
		$this->store( $post_id, self::META_OFFER_COUNT, $this->sanitize_offer_count( $raw['offer_count'] ?? '' ) );
		$this->store( $post_id, self::META_AVAILABILITY, $this->sanitize_availability( $raw['availability'] ?? '' ) );
		$this->store( $post_id, self::META_OFFER_URL, $this->sanitize_offer_url( $raw['offer_url'] ?? '' ) );
	}

	/**
	 * Build a Product graph node from explicitly configured offer facts.
	 *
	 * @param int    $post_id     Product post ID.
	 * @param string $page_url    Canonical product page URL.
	 * @param string $webpage_id  WebPage graph ID.
	 * @param string $name        Product name.
	 * @param string $description Product description.
	 * @param array  $image       Optional ImageObject reference.
	 * @return array
	 */
	public function build_node( $post_id, $page_url, $webpage_id, $name, $description, array $image = array() ) {
		if ( '1' !== get_post_meta( $post_id, self::META_ENABLED, true ) ) {
			return array();
		}

		$currency  = $this->sanitize_currency( get_post_meta( $post_id, self::META_CURRENCY, true ) );
		$low_price = $this->sanitize_price( get_post_meta( $post_id, self::META_LOW_PRICE, true ) );

		if ( '' === $currency || '' === $low_price ) {
			return array();
		}

		$high_price   = $this->sanitize_price( get_post_meta( $post_id, self::META_HIGH_PRICE, true ) );
		$offer_count  = $this->sanitize_offer_count( get_post_meta( $post_id, self::META_OFFER_COUNT, true ) );
		$availability = $this->sanitize_availability( get_post_meta( $post_id, self::META_AVAILABILITY, true ) );
		$offer_url    = $this->sanitize_offer_url( get_post_meta( $post_id, self::META_OFFER_URL, true ) );
		$offer_url    = $offer_url ? $offer_url : $page_url;

		if ( '' !== $high_price && (float) $high_price < (float) $low_price ) {
			$high_price = '';
		}

		$has_range    = '' !== $high_price && (float) $high_price !== (float) $low_price;
		$is_aggregate = $has_range || (int) $offer_count > 1;

		if ( $is_aggregate ) {
			$offer = array(
				'@type'         => 'AggregateOffer',
				'url'           => $offer_url,
				'priceCurrency' => $currency,
				'lowPrice'      => $low_price,
				'highPrice'     => '' !== $high_price ? $high_price : $low_price,
				'offerCount'    => $has_range ? max( 2, (int) $offer_count ) : max( 1, (int) $offer_count ),
			);
		} else {
			$offer = array(
				'@type'         => 'Offer',
				'url'           => $offer_url,
				'priceCurrency' => $currency,
				'price'         => $low_price,
			);
		}

		if ( '' !== $availability ) {
			$offer['availability'] = 'https://schema.org/' . $availability;
		}

		$product = array(
			'@type'            => 'Product',
			'@id'              => $page_url . '#product',
			'url'              => $page_url,
			'name'             => $name,
			'mainEntityOfPage' => array( '@id' => $webpage_id ),
			'offers'           => $offer,
		);

		$brand = sanitize_text_field( get_post_meta( $post_id, self::META_BRAND, true ) );

		if ( '' !== $brand ) {
			$product['brand'] = array(
				'@type' => 'Brand',
				'name'  => $brand,
			);
		}

		if ( '' !== $description ) {
			$product['description'] = $description;
		}

		if ( ! empty( $image ) ) {
			$product['image'] = $image;
		}

		return $product;
	}

	/**
	 * Sanitize an ISO 4217-style currency code.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_currency( $value ) {
		$value = strtoupper( trim( sanitize_text_field( (string) $value ) ) );

		return preg_match( '/^[A-Z]{3}$/', $value ) ? $value : '';
	}

	/**
	 * Sanitize a non-negative decimal without adding presentation formatting.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_price( $value ) {
		$value = trim( sanitize_text_field( (string) $value ) );

		return preg_match( '/^(?:0|[1-9]\d*)(?:\.\d+)?$/', $value ) ? $value : '';
	}

	/**
	 * Sanitize an optional positive offer count.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_offer_count( $value ) {
		$value = absint( $value );

		return $value > 0 ? (string) $value : '';
	}

	/**
	 * Sanitize a Schema.org availability token.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_availability( $value ) {
		$value = sanitize_text_field( (string) $value );

		return in_array( $value, $this->availability_values, true ) ? $value : '';
	}

	/**
	 * Sanitize an optional absolute HTTP(S) purchase URL.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public function sanitize_offer_url( $value ) {
		$url    = esc_url_raw( (string) $value, array( 'http', 'https' ) );
		$scheme = wp_parse_url( $url, PHP_URL_SCHEME );
		$host   = wp_parse_url( $url, PHP_URL_HOST );

		return in_array( $scheme, array( 'http', 'https' ), true ) && is_string( $host ) && '' !== $host ? $url : '';
	}

	/**
	 * Store or remove one product field so empty values do not create dead meta.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $key     Meta key.
	 * @param string $value   Sanitized value.
	 * @return void
	 */
	private function store( $post_id, $key, $value ) {
		if ( '' === $value ) {
			delete_post_meta( $post_id, $key );

			return;
		}

		update_post_meta( $post_id, $key, $value );
	}
}

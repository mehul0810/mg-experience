<?php
/**
 * Rank Math block-editor restrictions.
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
 * Prevents new Rank Math FAQ block insertion.
 *
 * The block remains registered so existing saved content does not become an
 * unsupported block in the editor. Other Rank Math blocks remain unchanged.
 */
class RankMathBlocks {
	/**
	 * Rank Math FAQ block name.
	 *
	 * @var string
	 */
	const FAQ_BLOCK = 'rank-math/faq-block';

	/**
	 * Connect the block metadata restriction before blocks register on init.
	 */
	public function __construct() {
		add_filter( 'block_type_metadata_settings', array( $this, 'disable_inserter' ), 10, 2 );
	}

	/**
	 * Hide the Rank Math FAQ block from insertion while preserving registration.
	 *
	 * @param array $settings Final block type registration settings.
	 * @param array $metadata Block metadata loaded from block.json.
	 * @return array
	 */
	public function disable_inserter( $settings, $metadata ) {
		if (
			! is_array( $settings )
			|| ! is_array( $metadata )
			|| self::FAQ_BLOCK !== ( $metadata['name'] ?? '' )
		) {
			return $settings;
		}

		if ( ! isset( $settings['supports'] ) || ! is_array( $settings['supports'] ) ) {
			$settings['supports'] = array();
		}

		$settings['supports']['inserter'] = false;

		return $settings;
	}
}

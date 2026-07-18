<?php
/**
 * FAQ schema provider for accordion content.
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
 * Builds FAQPage data from Core Accordion and legacy Rank Math FAQ blocks.
 */
class CoreAccordionFaqSchema {

	/**
	 * Build an FAQPage node for a post containing supported FAQ blocks.
	 *
	 * @param int    $post_id  Post ID whose content should be inspected.
	 * @param string $page_url Canonical URL for the post.
	 * @return array
	 */
	public function get_schema_node( $post_id, $page_url ) {
		$content = get_post_field( 'post_content', $post_id );

		if ( ! is_string( $content ) || '' === trim( $content ) || '' === $page_url ) {
			return array();
		}

		$faq_items = $this->extract_faq_items( parse_blocks( $content ) );

		if ( empty( $faq_items ) ) {
			return array();
		}

		$main_entity = array();

		foreach ( $faq_items as $item ) {
			$main_entity[] = array(
				'@type'          => 'Question',
				'name'           => $item['question'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => $item['answer'],
				),
			);
		}

		return array(
			'@type'      => 'FAQPage',
			'@id'        => $page_url . '#faq',
			'isPartOf'   => array( '@id' => $page_url . '#webpage' ),
			'mainEntity' => $main_entity,
		);
	}

	/**
	 * Recursively extract FAQ items from parsed blocks.
	 *
	 * @param array $blocks Parsed WordPress blocks.
	 * @return array
	 */
	public function extract_faq_items( array $blocks ) {
		$items = array();

		foreach ( $blocks as $block ) {
			if ( ! is_array( $block ) ) {
				continue;
			}

			$block_name = $block['blockName'] ?? '';

			if ( 'core/accordion-item' === $block_name ) {
				$item = $this->extract_accordion_item( $block );

				if ( ! empty( $item ) ) {
					$items[] = $item;
				}
			}

			if ( 'rank-math/faq-block' === $block_name ) {
				$items = array_merge( $items, $this->extract_rank_math_items( $block ) );
			}

			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				$items = array_merge( $items, $this->extract_faq_items( $block['innerBlocks'] ) );
			}
		}

		return $this->deduplicate_items( $items );
	}

	/**
	 * Extract a question and answer from one Core Accordion item.
	 *
	 * @param array $item_block Parsed core/accordion-item block.
	 * @return array
	 */
	private function extract_accordion_item( array $item_block ) {
		if ( empty( $item_block['innerBlocks'] ) || ! is_array( $item_block['innerBlocks'] ) ) {
			return array();
		}

		$question = '';
		$answer   = '';

		foreach ( $item_block['innerBlocks'] as $inner_block ) {
			$block_name = $inner_block['blockName'] ?? '';

			if ( 'core/accordion-heading' === $block_name ) {
				$question = $this->extract_heading_text( $inner_block['innerHTML'] ?? '' );
			}

			if ( 'core/accordion-panel' === $block_name ) {
				$answer = $this->extract_block_text( $inner_block );
			}
		}

		if ( '' === $question || '' === $answer ) {
			return array();
		}

		return array(
			'question' => $question,
			'answer'   => $answer,
		);
	}

	/**
	 * Extract visible questions from one legacy Rank Math FAQ block.
	 *
	 * @param array $block Parsed rank-math/faq-block data.
	 * @return array
	 */
	private function extract_rank_math_items( array $block ) {
		$questions = $block['attrs']['questions'] ?? array();
		$items     = array();

		if ( ! is_array( $questions ) ) {
			return $items;
		}

		foreach ( $questions as $question ) {
			if ( ! is_array( $question ) || ! $this->is_rank_math_question_visible( $question ) ) {
				continue;
			}

			$title  = $this->normalize_text( $question['title'] ?? '' );
			$answer = $this->normalize_text( $question['content'] ?? '' );

			if ( '' === $title || '' === $answer ) {
				continue;
			}

			$items[] = array(
				'question' => $title,
				'answer'   => $answer,
			);
		}

		return $items;
	}

	/**
	 * Determine whether a Rank Math question is meant to be visible.
	 *
	 * Older block data may omit the flag, which means visible.
	 *
	 * @param array $question Rank Math question attributes.
	 * @return bool
	 */
	private function is_rank_math_question_visible( array $question ) {
		if ( ! array_key_exists( 'visible', $question ) ) {
			return true;
		}

		return ! in_array( $question['visible'], array( false, 0, '0', 'false', 'no', 'off' ), true );
	}

	/**
	 * Extract text recursively without rendering blocks during wp_head.
	 *
	 * @param array $block Parsed block data.
	 * @return string
	 */
	private function extract_block_text( array $block ) {
		$html = '';

		if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
			foreach ( $block['innerBlocks'] as $inner_block ) {
				if ( is_array( $inner_block ) ) {
					$html .= ' ' . $this->extract_block_text( $inner_block );
				}
			}
		}

		if ( '' === trim( $html ) ) {
			$html = $block['innerHTML'] ?? '';
		}

		return $this->normalize_text( $html );
	}

	/**
	 * Extract only the visible heading title, excluding the toggle icon.
	 *
	 * @param string $html Accordion heading HTML.
	 * @return string
	 */
	private function extract_heading_text( $html ) {
		if (
			preg_match(
				'/<span[^>]*class=["\'][^"\']*wp-block-accordion-heading__toggle-title[^"\']*["\'][^>]*>(.*?)<\/span>/is',
				(string) $html,
				$matches
			)
		) {
			return $this->normalize_text( $matches[1] );
		}

		return $this->normalize_text( $html );
	}

	/**
	 * Remove duplicate normalized question and answer pairs.
	 *
	 * @param array $items Extracted FAQ items.
	 * @return array
	 */
	private function deduplicate_items( array $items ) {
		$unique = array();
		$seen   = array();

		foreach ( $items as $item ) {
			if ( empty( $item['question'] ) || empty( $item['answer'] ) ) {
				continue;
			}

			$key = strtolower( $item['question'] . "\0" . $item['answer'] );

			if ( isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$unique[]     = $item;
		}

		return $unique;
	}

	/**
	 * Normalize block markup for schema text values.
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

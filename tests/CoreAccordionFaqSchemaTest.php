<?php
/**
 * FAQ schema provider tests.
 *
 * @package MG_Experience
 */

use MG\Experience\Includes\CoreAccordionFaqSchema;
use PHPUnit\Framework\TestCase;

class CoreAccordionFaqSchemaTest extends TestCase {

	/**
	 * Reset isolated WordPress fixtures.
	 *
	 * @return void
	 */
	protected function setUp(): void {
		$GLOBALS['mg_test_blocks']  = array();
		$GLOBALS['mg_test_content'] = '';
	}

	/**
	 * Core Accordion headings and panels become visible FAQ pairs.
	 *
	 * @return void
	 */
	public function test_extracts_nested_core_accordion_items() {
		$provider = new CoreAccordionFaqSchema();
		$blocks   = array(
			array(
				'blockName'   => 'core/group',
				'innerBlocks' => array(
					array(
						'blockName'   => 'core/accordion-item',
						'innerBlocks' => array(
							array(
								'blockName' => 'core/accordion-heading',
								'innerHTML' => '<h3><span class="wp-block-accordion-heading__toggle-title">What is included?</span><span aria-hidden="true">+</span></h3>',
							),
							array(
								'blockName'   => 'core/accordion-panel',
								'innerBlocks' => array(
									array(
										'blockName' => 'core/paragraph',
										'innerHTML' => '<p>Planning, development, and <strong>testing</strong>.</p>',
									),
								),
							),
						),
					),
				),
			),
		);

		$this->assertSame(
			array(
				array(
					'question' => 'What is included?',
					'answer'   => 'Planning, development, and testing.',
				),
			),
			$provider->extract_faq_items( $blocks )
		);
	}

	/**
	 * Legacy Rank Math data remains supported without exposing hidden entries.
	 *
	 * @return void
	 */
	public function test_extracts_visible_rank_math_questions_and_deduplicates_them() {
		$provider = new CoreAccordionFaqSchema();
		$question = array(
			'title'   => '<strong>Can I migrate later?</strong>',
			'content' => 'Yes, the saved content remains intact.',
			'visible' => true,
		);
		$blocks   = array(
			array(
				'blockName' => 'rank-math/faq-block',
				'attrs'     => array(
					'questions' => array(
						$question,
						$question,
						array(
							'title'   => 'Hidden question',
							'content' => 'Hidden answer',
							'visible' => false,
						),
						array(
							'title'   => 'Empty answer',
							'content' => '',
							'visible' => true,
						),
					),
				),
			),
		);

		$this->assertSame(
			array(
				array(
					'question' => 'Can I migrate later?',
					'answer'   => 'Yes, the saved content remains intact.',
				),
			),
			$provider->extract_faq_items( $blocks )
		);
	}

	/**
	 * The public provider returns a graph-ready FAQPage node.
	 *
	 * @return void
	 */
	public function test_builds_graph_ready_faq_page_node() {
		$GLOBALS['mg_test_content'] = '<!-- supported FAQ content -->';
		$GLOBALS['mg_test_blocks']  = array(
			array(
				'blockName' => 'rank-math/faq-block',
				'attrs'     => array(
					'questions' => array(
						array(
							'title'   => 'Question',
							'content' => 'Answer',
						),
					),
				),
			),
		);

		$node = ( new CoreAccordionFaqSchema() )->get_schema_node( 42, 'https://example.com/post/' );

		$this->assertSame( 'FAQPage', $node['@type'] );
		$this->assertSame( 'https://example.com/post/#faq', $node['@id'] );
		$this->assertSame( 'Question', $node['mainEntity'][0]['name'] );
		$this->assertSame( 'Answer', $node['mainEntity'][0]['acceptedAnswer']['text'] );
	}
}

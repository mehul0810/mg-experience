<?php
/**
 * Rank Math canonical provider fixture.
 *
 * @package MG_Experience
 */

namespace RankMath\Paper;

class Paper {

	/**
	 * Canonical value returned by the fixture.
	 *
	 * @var string|false
	 */
	public static $canonical = '';

	/**
	 * Match Rank Math's singleton accessor.
	 *
	 * @return self
	 */
	public static function get() {
		return new self();
	}

	/**
	 * Return the configured final canonical.
	 *
	 * @return string|false
	 */
	public function get_canonical() {
		return self::$canonical;
	}
}

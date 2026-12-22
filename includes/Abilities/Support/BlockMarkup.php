<?php
/**
 * Checks on block markup.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Abilities\Support;

defined( 'ABSPATH' ) || exit;

/**
 * Block-markup checks for the abilities that change stored content.
 *
 * WordPress's parse_blocks() accepts anything, so a change that cuts into a
 * block comment would be saved and break the page. is_balanced() refuses that
 * before it is saved. The same check as AI Agent OS PRO's BlockMarkup.
 */
final class BlockMarkup {

	/** A block comment: closer, name, attributes, self-closing. */
	private const COMMENT = '#<!--\s+(/)?wp:([a-z][a-z0-9_-]*(?:/[a-z][a-z0-9_-]*)?)(\s+\{.*?\})?\s*(/)?-->#s';

	/**
	 * Whether every opened block comment is closed, in order.
	 *
	 * @param string $markup Block markup.
	 */
	public static function is_balanced( string $markup ): bool {
		if ( false === preg_match_all( self::COMMENT, $markup, $matches, PREG_SET_ORDER ) ) {
			return false;
		}

		$open = array();

		foreach ( $matches as $match ) {
			$closer = '' !== $match[1];
			$name   = $match[2];
			$void   = isset( $match[4] ) && '' !== $match[4];

			if ( $void ) {
				continue;
			}

			if ( ! $closer ) {
				$open[] = $name;
				continue;
			}

			if ( array_pop( $open ) !== $name ) {
				return false;
			}
		}

		return array() === $open;
	}
}

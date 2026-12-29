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

	/**
	 * Whether every block comment, and the settings (JSON) in it, can be read.
	 *
	 * WordPress drops settings it cannot read, so a quote put into one of them
	 * would wipe the block's settings on save.
	 *
	 * @param string $markup Block markup.
	 */
	public static function has_readable_settings( string $markup ): bool {
		$openers = preg_match_all( '#<!--\s+/?wp:#', $markup );
		$blocks  = preg_match_all( self::COMMENT, $markup, $matches, PREG_SET_ORDER );

		if ( false === $openers || false === $blocks || $openers !== $blocks ) {
			return false;
		}

		foreach ( $matches as $match ) {
			$settings = trim( $match[3] ?? '' );

			if ( '' !== $settings && ! is_array( json_decode( $settings, true ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * The elements and attribute names in some HTML, in order: what the markup filter can remove.
	 *
	 * Quoting, spacing and entities are left out, because the filter only
	 * normalises those.
	 *
	 * @param string $html HTML.
	 * @return array<int, string>
	 */
	public static function elements( string $html ): array {
		$tags = array();

		preg_match_all( '#<(/?)([a-zA-Z][a-zA-Z0-9:-]*)([^>]*)>#', $html, $matches, PREG_SET_ORDER );

		foreach ( $matches as $match ) {
			preg_match_all( '#([a-zA-Z_:][a-zA-Z0-9_:.-]*)\s*=#', $match[3], $attributes );

			$names = array_map( 'strtolower', $attributes[1] );
			sort( $names );

			$tags[] = $match[1] . strtolower( $match[2] ) . ( array() !== $names ? ' ' . implode( ' ', $names ) : '' );
		}

		return $tags;
	}
}

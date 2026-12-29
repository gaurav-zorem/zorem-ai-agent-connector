<?php
/**
 * The app behind the current request.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Audit;

defined( 'ABSPATH' ) || exit;

/**
 * Names the AI app making this request (Claude, ChatGPT, Grok), for the Activity Log.
 *
 * Known from the sign-in the token belongs to, or, for an app using the
 * agent's token, from how it introduced itself when it connected. Holds one
 * name for one request; forgotten with the request's identity.
 */
final class CallingApp {

	/**
	 * Longest name kept, in characters.
	 */
	private const LIMIT = 40;

	/**
	 * Part of a client's name or address => the name people know it by.
	 */
	private const KNOWN = array(
		'claude'             => 'Claude',
		'chatgpt'            => 'ChatGPT',
		'openai'             => 'ChatGPT',
		'cursor'             => 'Cursor',
		'grok'               => 'Grok',
		// Grok's connector backend introduces itself by this name.
		'connectors manager' => 'Grok',
		'gemini'             => 'Gemini',
		'copilot'            => 'Copilot',
		'vscode'             => 'VS Code',
	);

	/**
	 * The app's name, or ''.
	 *
	 * @var string
	 */
	private static string $name = '';

	/**
	 * Note the app making this request.
	 *
	 * @param string $name Its name, or its client address.
	 */
	public static function set( string $name ): void {
		self::$name = self::label( $name );
	}

	/**
	 * The app making this request, or '' when unknown.
	 */
	public static function name(): string {
		return self::$name;
	}

	/**
	 * Forget the app.
	 */
	public static function reset(): void {
		self::$name = '';
	}

	/**
	 * The name people know an app by.
	 *
	 * An unknown app is shown as it named itself, cut short and without
	 * anything but letters, digits, spaces and dots: the app chooses that
	 * text, so it cannot be used to put an address or a link in the log.
	 *
	 * @param string $client Client name, or its https address.
	 */
	public static function label( string $client ): string {
		$client = trim( str_replace( array( '-', '_' ), ' ', $client ) );
		$lower  = strtolower( $client );

		foreach ( self::KNOWN as $needle => $label ) {
			if ( false !== strpos( $lower, $needle ) ) {
				return $label;
			}
		}

		if ( 0 === strpos( $lower, 'https://' ) ) {
			$client = (string) wp_parse_url( $client, PHP_URL_HOST );
		}

		// An email address or a long number is not an app's name.
		if ( false !== strpos( $client, '@' ) || preg_match( '/\d{6,}/', $client ) ) {
			return '';
		}

		$client = (string) preg_replace( '/[^\p{L}\p{N} .]+/u', '', $client );

		return trim( mb_substr( $client, 0, self::LIMIT ) );
	}
}

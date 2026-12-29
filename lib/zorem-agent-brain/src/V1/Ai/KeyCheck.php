<?php
/**
 * Whether each AI accepted its key.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * The last answer each provider gave about the key the site uses for it.
 *
 * A key being present says nothing about whether it works, so a screen that
 * says "Connected" reads this. The answer belongs to one key: it is kept with
 * a hash of that key and counts for nothing once another key is used, wherever
 * the key comes from. "Rejected" is only ever the provider's own refusal; a
 * provider that is down, slow or blocked leaves the key "unknown".
 */
final class KeyCheck {

	/** Option: provider id => state, time and key hash. */
	public const OPTION = 'zorem_agent_brain_ai_key_checks';

	/** The provider answered with this key. */
	public const ACCEPTED = 'accepted';

	/** The provider refused this key. */
	public const REJECTED = 'rejected';

	/** The provider could not be asked, or answered something else. */
	public const UNKNOWN = 'unknown';

	/** How long to wait before a key that did not work is asked about again. */
	private const RETRY = 5 * MINUTE_IN_SECONDS;

	/**
	 * The last answer about the key in use, '' when it was never asked about.
	 *
	 * @param string $provider Provider id.
	 * @param string $key_id   ProviderResolver::key_id() of the key in use.
	 */
	public static function state( string $provider, string $key_id ): string {
		$check = self::all()[ $provider ] ?? array();

		return '' !== $key_id && ( $check['key'] ?? '' ) === $key_id ? (string) ( $check['state'] ?? '' ) : '';
	}

	/**
	 * Whether a screen should ask the provider now: never asked, or it did not work a while ago.
	 *
	 * @param string $provider Provider id.
	 * @param string $key_id   ProviderResolver::key_id() of the key in use.
	 */
	public static function due( string $provider, string $key_id ): bool {
		$state = self::state( $provider, $key_id );

		if ( self::ACCEPTED === $state ) {
			return false;
		}

		return '' === $state || (int) ( self::all()[ $provider ]['at'] ?? 0 ) < time() - self::RETRY;
	}

	/**
	 * Remember an answer.
	 *
	 * @param string $provider Provider id.
	 * @param string $key_id   ProviderResolver::key_id() of the key that was tried.
	 * @param string $state    One of the constants.
	 */
	public static function record( string $provider, string $key_id, string $state ): void {
		if ( '' === $key_id ) {
			return;
		}

		// A provider that cannot be reached now does not undo what it said about this key before.
		if ( self::UNKNOWN === $state && self::ACCEPTED === self::state( $provider, $key_id ) ) {
			return;
		}

		$all              = self::all();
		$all[ $provider ] = array(
			'state' => $state,
			'at'    => time(),
			'key'   => $key_id,
		);

		update_option( self::OPTION, $all, false );
	}

	/**
	 * What a failed request says about the key.
	 *
	 * 401 is a refused key. Google and xAI answer 400 and name the key. A 403,
	 * or a 401 about missing scopes, is a working key that may not list models,
	 * so it is not called wrong.
	 *
	 * @param \Throwable $error What the AI client threw.
	 */
	public static function classify( \Throwable $error ): string {
		$code    = (int) $error->getCode();
		$message = $error->getMessage();

		if ( 1 === preg_match( '/scope|permission/i', $message ) ) {
			return self::UNKNOWN;
		}

		if ( 401 === $code ) {
			return self::REJECTED;
		}

		$names_key = 1 === preg_match( '/api[ _-]?key/i', $message ) && 1 === preg_match( '/invalid|incorrect|not valid/i', $message );

		return in_array( $code, array( 400, 403 ), true ) && $names_key ? self::REJECTED : self::UNKNOWN;
	}

	/**
	 * Every remembered answer.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function all(): array {
		$all = get_option( self::OPTION, array() );

		return is_array( $all ) ? $all : array();
	}
}

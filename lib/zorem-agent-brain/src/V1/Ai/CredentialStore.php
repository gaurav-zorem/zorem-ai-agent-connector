<?php
/**
 * The site's AI provider keys, when they are stored in the database.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai;

use ZoremAgentBrain\V1\Security\SecretBox;

defined( 'ABSPATH' ) || exit;

/**
 * One stored AI key per provider, sealed with SecretBox.
 *
 * Ported from the legacy CredentialStore with authenticated encryption in
 * place of AES-CBC without a MAC. Until kit 1.4.0 the site held one key
 * (decision D-4); now each provider (Anthropic, OpenAI, Google, DeepSeek,
 * xAI) can hold its own, so different agents can use different AIs. A key
 * stored before is moved to its provider the first time it is read. No site
 * default is chosen for it: until the administrator picks one, the provider
 * is found in the same order as before, so nothing changes on update. The old
 * option is left in place, so an older copy of the kit still finds it.
 *
 * A key is stored only after the administrator has acknowledged what storing
 * it here does and does not protect against (ConsentLedger). Once stored it is
 * never shown again: `describe()` gives the provider, the last four characters
 * and whether it can still be decrypted.
 */
final class CredentialStore {

	/** Option: the single key of kit 1.3 and earlier. */
	public const OPTION = 'zorem_agent_brain_ai_credential';

	/** Option: provider id => stored key record. */
	public const KEYS_OPTION = 'zorem_agent_brain_ai_credentials';

	public const CONTEXT = 'ai-key';

	/**
	 * The acknowledgement ledger.
	 *
	 * @var ConsentLedger
	 */
	private ConsentLedger $consent;

	/**
	 * Constructor.
	 *
	 * @param ConsentLedger $consent The acknowledgement ledger.
	 */
	public function __construct( ConsentLedger $consent ) {
		$this->consent = $consent;
	}

	/**
	 * Store a provider's key, replacing the one it had.
	 *
	 * @param string $provider One of ProviderResolver::known_providers().
	 * @param string $key      The key.
	 * @param int    $user_id  Who stored it.
	 * @return true|\WP_Error
	 */
	public function store( string $provider, string $key, int $user_id ) {
		$provider = sanitize_key( $provider );
		$key      = trim( $key );
		$refused  = $this->refuses( $provider, $key );

		if ( null !== $refused ) {
			return $refused;
		}

		$sealed = SecretBox::seal( $key, self::CONTEXT );

		if ( null === $sealed ) {
			return new \WP_Error( 'zorem_agent_brain_ai_store_failed', __( 'The key could not be stored securely on this server.', 'zorem-ai-agent-connector' ) );
		}

		$all              = $this->all();
		$all[ $provider ] = array(
			'sealed' => $sealed,
			'last4'  => substr( $key, -4 ),
			'fp'     => SecretBox::fingerprint( self::CONTEXT ),
			'by'     => $user_id,
			'at'     => current_time( 'mysql', true ),
		);

		update_option( self::KEYS_OPTION, $all, false );

		return true;
	}

	/**
	 * Why a key may not be stored, before any provider is asked about it; null when it may.
	 *
	 * @param string $provider Provider id.
	 * @param string $key      The key, trimmed.
	 */
	public function refuses( string $provider, string $key ): ?\WP_Error {
		if ( ! in_array( $provider, ProviderResolver::known_providers(), true ) ) {
			return new \WP_Error( 'zorem_agent_brain_ai_unknown_provider', __( 'Unknown AI provider.', 'zorem-ai-agent-connector' ) );
		}

		if ( '' === $key || strlen( $key ) > 512 || 1 !== preg_match( '/^[\x21-\x7E]+$/', $key ) ) {
			return new \WP_Error( 'zorem_agent_brain_ai_invalid_key', __( 'That does not look like an API key.', 'zorem-ai-agent-connector' ) );
		}

		if ( ! $this->consent->recorded() ) {
			return new \WP_Error( 'zorem_agent_brain_ai_consent_required', __( 'Storing a key in the database needs your acknowledgement of what that protection does and does not cover.', 'zorem-ai-agent-connector' ) );
		}

		return null;
	}

	/**
	 * A provider's stored key, or null when none is stored or it cannot be decrypted.
	 *
	 * @param string $provider Provider id; '' for the provider of the first key stored.
	 */
	public function get( string $provider = '' ): ?string {
		$provider = '' === $provider ? $this->provider() : $provider;
		$sealed   = (string) ( $this->all()[ $provider ]['sealed'] ?? '' );

		return '' === $sealed ? null : SecretBox::open( $sealed, self::CONTEXT );
	}

	/**
	 * Every stored key that can be decrypted, so text can be checked for any of them.
	 *
	 * @return array<string, string> Provider id => key.
	 */
	public function keys(): array {
		$keys = array();

		foreach ( array_keys( $this->all() ) as $provider ) {
			$key = $this->get( (string) $provider );

			if ( null !== $key ) {
				$keys[ (string) $provider ] = $key;
			}
		}

		return $keys;
	}

	/**
	 * The provider of the site default's stored key when it has one, else of the first key stored; '' for none.
	 */
	public function provider(): string {
		$all     = $this->all();
		$default = ProviderResolver::default_provider();

		if ( '' !== $default && isset( $all[ $default ] ) ) {
			return $default;
		}

		return (string) ( array_key_first( $all ) ?? '' );
	}

	/**
	 * What a screen may show about a provider's key. Never the key.
	 *
	 * @param string $provider Provider id; '' for the one provider() names.
	 * @return array{stored: bool, provider: string, last4: string, unreadable: bool, at: string}
	 */
	public function describe( string $provider = '' ): array {
		$provider = '' === $provider ? $this->provider() : $provider;
		$stored   = $this->all()[ $provider ] ?? array();
		$has      = '' !== (string) ( $stored['sealed'] ?? '' );

		return array(
			'stored'     => $has,
			'provider'   => $has ? $provider : '',
			'last4'      => $has ? (string) ( $stored['last4'] ?? '' ) : '',
			'unreadable' => $has && null === $this->get( $provider ),
			'at'         => $has ? (string) ( $stored['at'] ?? '' ) : '',
		);
	}

	/**
	 * Delete a provider's stored key; '' deletes every stored key.
	 *
	 * @param string $provider Provider id, or ''.
	 */
	public function forget( string $provider = '' ): bool {
		$all = $this->all();

		if ( '' === $provider ) {
			$all = array();
		} else {
			unset( $all[ $provider ] );
		}

		update_option( self::KEYS_OPTION, $all, false );

		// The single key of an older kit goes too, so a copy of that age cannot bring it back.
		$legacy = get_option( self::OPTION, array() );

		if ( '' === $provider || ( is_array( $legacy ) && ( $legacy['provider'] ?? '' ) === $provider ) ) {
			delete_option( self::OPTION );
		}

		return true;
	}

	/**
	 * Every stored record, provider id => record, after moving a key stored by kit 1.3 or earlier.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function all(): array {
		$all = get_option( self::KEYS_OPTION, null );

		if ( is_array( $all ) ) {
			return $all;
		}

		$all    = array();
		$legacy = get_option( self::OPTION, array() );

		if ( is_array( $legacy ) && '' !== (string) ( $legacy['sealed'] ?? '' ) && in_array( (string) ( $legacy['provider'] ?? '' ), ProviderResolver::known_providers(), true ) ) {
			$provider = (string) $legacy['provider'];
			unset( $legacy['provider'] );
			$all[ $provider ] = $legacy;
		}

		update_option( self::KEYS_OPTION, $all, false );

		return $all;
	}
}

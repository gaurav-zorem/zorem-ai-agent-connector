<?php
/**
 * May this request use the site's AI provider, and if so, ready it.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai;

use ZoremAgentBridge\V1\Contracts\ModelAccessInterface;
use ZoremAgentBridge\V1\Dto\ModelLease;

defined( 'ABSPATH' ) || exit;

/**
 * The bridge's model-access provider: one place that decides "may we" and
 * installs the key, for every AI use on the site.
 *
 * Ported from the legacy ProviderGateway. Both plugins ask through the bridge
 * (`Bridge::model()->lease()`): Experiences' assistants with purpose
 * "storefront", "admin-chat" or "support", the Brain's enrichment with
 * "enrichment". A lease is granted only when, in order:
 *
 * 1. WordPress's AI client exists and AI is not switched off for the site.
 * 2. A key is configured (ProviderResolver), and a stored one can still be
 *    decrypted.
 * 3. The provider's implementation is installed in the AI client.
 * 4. A key stored in the Brain is covered, for this purpose, by the
 *    administrator's acknowledgement (ConsentLedger).
 *
 * A granted lease for a stored key installs it into the AI client for this
 * request. **The legacy plugin announced the key through an action nothing
 * listened to**, so a key saved in its settings was never used; here the key
 * is handed to the client directly, and a test asserts it arrives.
 *
 * Messages come in two voices. An administrator is told the actual cause and
 * what to do; a shopper is told only that the shop has not finished setting up
 * its assistant — never which provider, never that a key is missing.
 */
final class ModelGateway implements ModelAccessInterface {

	/**
	 * Provider resolution.
	 *
	 * @var ProviderResolver
	 */
	private ProviderResolver $resolver;

	/**
	 * The stored key.
	 *
	 * @var CredentialStore
	 */
	private CredentialStore $credentials;

	/**
	 * The acknowledgement ledger.
	 *
	 * @var ConsentLedger
	 */
	private ConsentLedger $consent;

	/**
	 * Constructor.
	 *
	 * @param ProviderResolver $resolver    Provider resolution.
	 * @param CredentialStore  $credentials The stored key.
	 * @param ConsentLedger    $consent     The acknowledgement ledger.
	 */
	public function __construct( ProviderResolver $resolver, CredentialStore $credentials, ConsentLedger $consent ) {
		$this->resolver    = $resolver;
		$this->credentials = $credentials;
		$this->consent     = $consent;
	}

	/**
	 * Ask to use the site's AI provider.
	 *
	 * @param string $purpose  e.g. "enrichment", "storefront", "admin-chat", "support".
	 * @param string $audience ModelAccessInterface::AUDIENCE_ADMIN or AUDIENCE_SHOPPER.
	 */
	public function lease( string $purpose, string $audience ): ModelLease {
		return $this->lease_resolved( $this->resolver->resolve(), $purpose, $audience );
	}

	/**
	 * Ask to use one provider, the one an agent chose: never another in its place.
	 *
	 * The same checks as lease(). When the provider cannot be used the lease is
	 * refused with the reason; the caller stops rather than switching AI.
	 *
	 * @param string $provider Provider id; '' for the site's provider, as lease().
	 * @param string $purpose  e.g. "admin-chat".
	 * @param string $audience ModelAccessInterface::AUDIENCE_ADMIN or AUDIENCE_SHOPPER.
	 */
	public function lease_for( string $provider, string $purpose, string $audience ): ModelLease {
		return '' === $provider ? $this->lease( $purpose, $audience ) : $this->lease_resolved( $this->resolver->resolve_for( $provider ), $purpose, $audience );
	}

	/**
	 * Ask a provider for its model list, to see whether it accepts a key. Costs nothing.
	 *
	 * With `$key` the key being entered is tried, for this request only and
	 * without storing it; without, the configured key is tried and the answer
	 * is remembered (KeyCheck).
	 *
	 * @param string $provider Provider id.
	 * @param string $key      A key to try, or '' for the configured one.
	 * @return string One of the KeyCheck states.
	 */
	public function check_key( string $provider, string $key = '' ): string {
		if ( ! ProviderResolver::client_ready( $provider ) ) {
			return KeyCheck::UNKNOWN;
		}

		if ( '' !== $key ? ! $this->install_key( $provider, $key ) : ! $this->lease_for( $provider, 'enrichment', self::AUDIENCE_ADMIN )->is_ok() ) {
			return KeyCheck::UNKNOWN;
		}

		// A screen or a Save click waits for this, so not for as long as a chat would.
		$hurry = static function ( $args ) {
			$args['timeout'] = min( 8, (float) ( $args['timeout'] ?? 8 ) );

			return $args;
		};

		add_filter( 'http_request_args', $hurry, 99 );

		try {
			$class     = \WordPress\AiClient\AiClient::defaultRegistry()->getProviderClassName( $provider );
			$directory = $class::modelMetadataDirectory();

			// The client keeps the list per provider, not per key: another key's list would pass for this one's.
			if ( method_exists( $directory, 'invalidateCaches' ) ) {
				$directory->invalidateCaches();
			}

			$directory->listModelMetadata();

			$state = KeyCheck::ACCEPTED;
		} catch ( \Throwable $e ) {
			$state = KeyCheck::classify( $e );
		} finally {
			remove_filter( 'http_request_args', $hurry, 99 );
		}

		if ( '' === $key ) {
			KeyCheck::record( $provider, $this->resolver->key_id( $provider ), $state );
		} else {
			$this->restore_key( $provider );
		}

		return $state;
	}

	/**
	 * Send one tiny prompt to a provider to see whether its key and model work.
	 *
	 * With `$key` the key being entered is tried, for this request only and
	 * without storing it; without, the provider's configured key is used.
	 *
	 * @param string $provider Provider id.
	 * @param string $key      A key to try, or '' for the configured one.
	 * @param string $model    A model to try, or '' for the provider's choice.
	 * @return array{ok: bool, message: string, ms: int}
	 */
	public function test( string $provider, string $key = '', string $model = '' ): array {
		if ( ! in_array( $provider, ProviderResolver::known_providers(), true ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Unknown AI provider.', 'zorem-ai-agent-connector' ),
				'ms'      => 0,
			);
		}

		$state = $this->check_key( $provider, $key );

		if ( KeyCheck::REJECTED === $state ) {
			return array(
				'ok'      => false,
				'message' => self::rejected_message( $provider ),
				'ms'      => 0,
			);
		}

		if ( '' !== $key ) {
			if ( ! function_exists( 'wp_ai_client_prompt' ) || ! ProviderResolver::client_ready( $provider ) || ! $this->install_key( $provider, $key ) ) {
				return array(
					'ok'      => false,
					'message' => __( 'WordPress cannot reach this AI provider on this site.', 'zorem-ai-agent-connector' ),
					'ms'      => 0,
				);
			}
		} else {
			$lease = $this->lease_for( $provider, 'enrichment', self::AUDIENCE_ADMIN );

			if ( ! $lease->is_ok() ) {
				return array(
					'ok'      => false,
					'message' => $lease->admin_message(),
					'ms'      => 0,
				);
			}
		}

		$model   = '' !== $model ? $model : ModelChoice::for_provider( $provider );
		$started = microtime( true );

		try {
			$builder = wp_ai_client_prompt( 'Reply with the single word OK.' )->using_provider( $provider );

			if ( '' !== $model ) {
				$builder = $builder->using_model_preference( $model );
			}

			$text = $builder->generate_text();
		} catch ( \Throwable $e ) {
			$text = new \WP_Error( 'zorem_agent_brain_ai_test', $e->getMessage() );
		}

		$ms = (int) round( ( microtime( true ) - $started ) * 1000 );

		// A key tried and not stored must not stay with the AI client for the rest of the request.
		if ( '' !== $key ) {
			$this->restore_key( $provider );
		}

		if ( is_wp_error( $text ) ) {
			$message = $text->get_error_message();

			// The AI client says "no models found" when the model list could not be read or lacks the model.
			if ( false !== stripos( $message, 'no models found' ) && KeyCheck::UNKNOWN === $state ) {
				/* translators: %s: AI name, such as "DeepSeek". */
				$message = sprintf( __( '%s could not be reached to check the key. Try again in a few minutes.', 'zorem-ai-agent-connector' ), ProviderResolver::label( $provider ) );
			} elseif ( false !== stripos( $message, 'no models found' ) ) {
				$message = '' !== $model
					/* translators: %s: model id. */
					? sprintf( __( 'The key was not accepted, or this AI has no model called %s. Check both and try again.', 'zorem-ai-agent-connector' ), $model )
					: __( 'The key was not accepted. Check it and try again.', 'zorem-ai-agent-connector' );
			}

			return array(
				'ok'      => false,
				'message' => $message,
				'ms'      => $ms,
			);
		}

		return array(
			'ok'      => true,
			/* translators: %s: seconds, e.g. 0.8. */
			'message' => sprintf( __( 'Works: answered in %s s.', 'zorem-ai-agent-connector' ), number_format_i18n( $ms / 1000, 1 ) ),
			'ms'      => $ms,
		);
	}

	/**
	 * Decide on a resolved provider.
	 *
	 * @param array<string, mixed> $resolved From ProviderResolver.
	 * @param string               $purpose  The use.
	 * @param string               $audience Who is served.
	 */
	private function lease_resolved( array $resolved, string $purpose, string $audience ): ModelLease {
		if ( ! function_exists( 'wp_ai_client_prompt' ) || ! function_exists( 'wp_supports_ai' ) || ! wp_supports_ai() ) {
			return $this->refuse( ModelLease::UNAVAILABLE, '', __( 'AI is switched off on this site, or this WordPress version has no AI client.', 'zorem-ai-agent-connector' ) );
		}

		$provider = (string) $resolved['provider'];
		$label    = ProviderResolver::label( $provider );

		if ( $resolved['salt_rotated'] ) {
			return $this->refuse( ModelLease::SALT_ROTATED, $provider, __( 'This site\'s security keys changed, so the stored AI key can no longer be decrypted. Enter it again.', 'zorem-ai-agent-connector' ) );
		}

		if ( ! $resolved['configured'] ) {
			if ( '' !== $provider ) {
				/* translators: %s: AI name, such as "DeepSeek". */
				return $this->refuse( ModelLease::NOT_CONFIGURED, $provider, sprintf( __( '%s is not connected. Add its key in AI connections.', 'zorem-ai-agent-connector' ), ProviderResolver::label( $provider ) ) );
			}

			return $this->refuse( ModelLease::NOT_CONFIGURED, $provider, __( 'No AI provider is configured. Add a key in WordPress\'s Connectors screen or wp-config.php, or store one in the AI provider settings.', 'zorem-ai-agent-connector' ) );
		}

		if ( ! $resolved['client_ready'] ) {
			return $this->refuse(
				ModelLease::UNAVAILABLE,
				$provider,
				/* translators: %s: provider name, e.g. Anthropic. */
				sprintf( __( 'A key for %1$s is set, but its provider plugin is not installed, so WordPress cannot reach it. Install the AI provider plugin for %2$s.', 'zorem-ai-agent-connector' ), $label, $label )
			);
		}

		if ( ProviderResolver::SOURCE_BRAIN === $resolved['source'] ) {
			/*
			 * A shopper-facing call needs the assistants' acknowledgement whatever
			 * purpose the caller names. The audience used to be ignored, so
			 * `lease( 'enrichment', AUDIENCE_SHOPPER )` passed on an
			 * enrichment-only acknowledgement and sent shoppers' questions out
			 * under consent that never covered them.
			 */
			if ( ! $this->consent->covers( self::AUDIENCE_SHOPPER === $audience ? 'shopper' : $purpose ) ) {
				return $this->refuse( ModelLease::CONSENT_STALE, $provider, __( 'The stored AI key has not been acknowledged for this use. Open the AI provider settings and confirm the acknowledgement.', 'zorem-ai-agent-connector' ) );
			}

			if ( ! $this->install_stored_key( $provider ) ) {
				return $this->refuse( ModelLease::UNAVAILABLE, $provider, __( 'The stored AI key could not be handed to WordPress\'s AI client.', 'zorem-ai-agent-connector' ) );
			}
		}

		return new ModelLease( ModelLease::OK, $provider );
	}

	/**
	 * Generate text on behalf of the Brain (enrichment). Admin audience.
	 *
	 * @param string               $system  System instruction.
	 * @param string               $message User message.
	 * @param string               $purpose Lease purpose.
	 * @param array<string, mixed> $context Passed to the short-circuit filter; `provider` and `model` pick an AI other than the site's (an agent's choice).
	 * @return string|\WP_Error
	 */
	public function generate_text( string $system, string $message, string $purpose, array $context = array() ) {
		$lease = $this->lease_for( (string) ( $context['provider'] ?? '' ), $purpose, self::AUDIENCE_ADMIN );

		if ( ! $lease->is_ok() ) {
			return new \WP_Error( 'zorem_agent_brain_ai_' . $lease->state(), $lease->admin_message(), array( 'state' => $lease->state() ) );
		}

		/**
		 * Short-circuits a model call — for tests and for sites routing calls elsewhere.
		 *
		 * Runs only after a lease was granted, so it cannot bypass "may we".
		 *
		 * @param string|\WP_Error|null $result  Null to call the provider.
		 * @param string                $system  System instruction.
		 * @param string                $message User message.
		 * @param array<string, mixed>  $context Purpose, provider and caller context.
		 */
		$short = apply_filters(
			'zorem_agent_brain_ai_call',
			null,
			$system,
			$message,
			array_merge(
				$context,
				array(
					'purpose'  => $purpose,
					'provider' => $lease->provider(),
				)
			)
		);

		if ( is_string( $short ) || is_wp_error( $short ) ) {
			return $short;
		}

		$builder = wp_ai_client_prompt( $message )->using_system_instruction( $system )->using_provider( $lease->provider() );
		$model   = '' !== (string) ( $context['model'] ?? '' ) ? (string) $context['model'] : ModelChoice::for_provider( $lease->provider() );

		// The builder forwards using_* through __call, so method_exists() cannot see it.
		if ( '' !== $model ) {
			$builder = $builder->using_model_preference( $model );
		}

		$text = $builder->generate_text();

		if ( is_wp_error( $text ) ) {
			return $text;
		}

		$text = trim( (string) $text );

		return '' === $text ? new \WP_Error( 'zorem_agent_brain_ai_empty', __( 'The AI provider returned nothing.', 'zorem-ai-agent-connector' ) ) : $text;
	}

	/**
	 * The availability summary for a settings screen.
	 *
	 * @param string $purpose Purpose to check.
	 * @return array<string, mixed>
	 */
	public function availability( string $purpose = 'enrichment' ): array {
		$lease = $this->lease( $purpose, self::AUDIENCE_ADMIN );

		return array_merge(
			$this->resolver->resolve(),
			array(
				'state'         => $lease->state(),
				'available'     => $lease->is_ok(),
				'admin_message' => $lease->admin_message(),
				'consent'       => $this->consent->describe(),
				'stored_key'    => $this->credentials->describe(),
			)
		);
	}

	/**
	 * What to tell an administrator whose key was refused.
	 *
	 * @param string $provider Provider id.
	 */
	public static function rejected_message( string $provider ): string {
		/* translators: %s: AI name, such as "DeepSeek". */
		return sprintf( __( '%s did not accept this key. Copy the whole key, as it is shown once when you create it, not its ID or its shortened form.', 'zorem-ai-agent-connector' ), ProviderResolver::label( $provider ) );
	}

	/**
	 * Put the stored key back with the AI client after another one was tried.
	 *
	 * @param string $provider Provider id.
	 */
	private function restore_key( string $provider ): void {
		$stored = $this->credentials->get( $provider );

		if ( null !== $stored ) {
			$this->install_key( $provider, $stored );
		}
	}

	/**
	 * Hand the stored key to WordPress's AI client for this request.
	 *
	 * @param string $provider Provider id.
	 */
	private function install_stored_key( string $provider ): bool {
		$key = $this->credentials->get( $provider );

		return null !== $key && $this->install_key( $provider, $key );
	}

	/**
	 * Hand a key to the AI client for a provider, for this request.
	 *
	 * @param string $provider Provider id.
	 * @param string $key      The key.
	 */
	private function install_key( string $provider, string $key ): bool {
		if ( ! class_exists( '\WordPress\AiClient\AiClient' ) || ! class_exists( '\WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication' ) ) {
			return false;
		}

		try {
			\WordPress\AiClient\AiClient::defaultRegistry()->setProviderRequestAuthentication(
				$provider,
				new \WordPress\AiClient\Providers\Http\DTO\ApiKeyRequestAuthentication( $key )
			);
		} catch ( \Throwable $e ) {
			return false;
		}

		return true;
	}

	/**
	 * A refusal, in both voices.
	 *
	 * @param string $state    ModelLease state.
	 * @param string $provider Provider id.
	 * @param string $admin    What to tell an administrator.
	 */
	private function refuse( string $state, string $provider, string $admin ): ModelLease {
		/**
		 * Filters what a shopper is told when the assistant cannot run.
		 *
		 * @param string $message The sentence.
		 * @param string $state   Why, for the site's own logic; never shown as is.
		 */
		$shopper = (string) apply_filters( 'zorem_agent_brain_shopper_unconfigured_message', __( 'The shop has not finished setting up its assistant.', 'zorem-ai-agent-connector' ), $state );

		return new ModelLease( $state, $provider, $admin, $shopper );
	}
}

<?php
/**
 * Which AI model the site uses, chosen on the AI provider tab.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * The administrator's model, for the provider it was chosen for.
 *
 * Empty means "the provider's default", which is what WordPress's AI client
 * picks on its own. A choice matters when that default is not available to the
 * key: a free-tier Google key, for example, has no quota for some models and
 * every request to them fails with "quota exceeded".
 *
 * Each provider keeps its own choice (since kit 1.4.0; before, one choice for
 * the provider in use), so switching provider never sends, say, a Gemini model
 * name to Anthropic, and switching back finds the old choice again. An agent
 * may pick a model of its own; this is the provider's model for everything
 * that has not.
 *
 * `zorem_agent_brain_ai_model` still has the last word, so a site can pin a
 * model in code.
 */
final class ModelChoice {

	/** Option: `models`, provider id => model; or, from kit 1.3, one provider and model. */
	public const OPTION = 'zorem_agent_brain_ai_model';

	/** Transient prefix for a provider's model list. */
	private const CACHE = 'zorem_agent_brain_ai_models_';

	/** How long a model list counts as fresh; after that it is refreshed in the background. */
	private const CACHE_TTL = 12 * HOUR_IN_SECONDS;

	/** Transient prefix marking a kept list as fresh. */
	private const FRESH = 'zorem_agent_brain_ai_models_fresh_';

	/** How long a list is kept at all, so a screen can show it while a newer one is fetched. */
	private const KEEP_TTL = 30 * DAY_IN_SECONDS;

	/** The background event that refreshes the kept lists. */
	public const REFRESH_EVENT = 'zorem_agent_brain_refresh_models';

	/** What a model id may contain (provider ids such as "gemini-2.5-flash" or "models/x"). */
	private const ID_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._:\/-]{0,119}$/';

	/**
	 * The model for a provider, '' for its default. Filtered.
	 *
	 * @param string $provider Provider id.
	 */
	public static function for_provider( string $provider ): string {
		$model = (string) ( self::all()[ $provider ] ?? '' );

		/**
		 * Filters the AI model the Website Brain asks for; '' lets the provider choose.
		 *
		 * @param string $model    The administrator's choice, or ''.
		 * @param string $provider Provider id.
		 */
		return (string) apply_filters( 'zorem_agent_brain_ai_model', $model, $provider );
	}

	/**
	 * Remember a model for a provider; '' goes back to the provider's default.
	 *
	 * @param string $provider Provider id.
	 * @param string $model    Model id, or ''.
	 * @return true|\WP_Error
	 */
	public static function save( string $provider, string $model ) {
		$model = trim( $model );

		if ( ! in_array( $provider, ProviderResolver::known_providers(), true ) ) {
			return new \WP_Error( 'zorem_agent_brain_model_provider', __( 'Unknown AI provider.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		if ( '' !== $model && 1 !== preg_match( self::ID_PATTERN, $model ) ) {
			return new \WP_Error( 'zorem_agent_brain_model_invalid', __( 'That is not a model name.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		$all              = self::all();
		$all[ $provider ] = $model;

		update_option( self::OPTION, array( 'models' => array_filter( $all, 'strlen' ) ), false );

		return true;
	}

	/**
	 * Whether a model id is well formed (not whether the provider has it).
	 *
	 * @param string $model Model id.
	 */
	public static function is_model_id( string $model ): bool {
		return 1 === preg_match( self::ID_PATTERN, $model );
	}

	/**
	 * Every provider's chosen model, reading the single choice of kit 1.3 too.
	 *
	 * @return array<string, string>
	 */
	private static function all(): array {
		$stored = (array) get_option( self::OPTION, array() );

		if ( isset( $stored['models'] ) && is_array( $stored['models'] ) ) {
			return array_map( 'strval', $stored['models'] );
		}

		return '' !== (string) ( $stored['provider'] ?? '' ) ? array( (string) $stored['provider'] => (string) ( $stored['model'] ?? '' ) ) : array();
	}

	/**
	 * The provider's models that can write text and call tools, as id => name.
	 *
	 * Asked from the provider with the site's key (so the list is what that key
	 * can see) and kept. Without `$fresh` only the kept list is returned, and a
	 * missing or old one is fetched in the background, so rendering a screen
	 * never waits on a provider. Empty when there is none yet or the provider
	 * cannot be reached; the screen then offers only the default.
	 *
	 * @param string $provider Provider id.
	 * @param bool   $fresh    Ask again instead of using the kept list.
	 * @return array<string, string>
	 */
	public static function models( string $provider, bool $fresh = false ): array {
		if ( '' === $provider ) {
			return array();
		}

		$kept = get_transient( self::CACHE . $provider );

		if ( ! $fresh ) {
			if ( false === get_transient( self::FRESH . $provider ) ) {
				self::refresh_soon();
			}

			return is_array( $kept ) ? $kept : array();
		}

		$models = array();

		if ( class_exists( '\WordPress\AiClient\AiClient' ) && class_exists( '\WordPress\AiClient\Providers\Models\DTO\ModelRequirements' ) ) {
			try {
				$requirements = new \WordPress\AiClient\Providers\Models\DTO\ModelRequirements(
					array( \WordPress\AiClient\Providers\Models\Enums\CapabilityEnum::textGeneration() ),
					array( new \WordPress\AiClient\Providers\Models\DTO\RequiredOption( \WordPress\AiClient\Providers\Models\Enums\OptionEnum::functionDeclarations(), true ) )
				);

				foreach ( \WordPress\AiClient\AiClient::defaultRegistry()->findProviderModelsMetadataForSupport( $provider, $requirements ) as $metadata ) {
					$models[ (string) $metadata->getId() ] = (string) $metadata->getName();
				}
			} catch ( \Throwable $e ) {
				$models = array();
			}
		}

		// An empty answer never replaces a list that worked; a provider that is down is asked again soon.
		if ( array() === $models && is_array( $kept ) && array() !== $kept ) {
			set_transient( self::FRESH . $provider, 1, 5 * MINUTE_IN_SECONDS );

			return $kept;
		}

		set_transient( self::CACHE . $provider, $models, self::KEEP_TTL );
		set_transient( self::FRESH . $provider, 1, array() === $models ? 5 * MINUTE_IN_SECONDS : self::CACHE_TTL );

		return $models;
	}

	/**
	 * What "the default model" stands for, such as "Gemini 4 Argon (Default)"; '' when it is not known.
	 *
	 * With nothing chosen, WordPress's AI client takes the first model in the
	 * provider's list, so that one is named.
	 *
	 * @param array<string, string> $models The provider's models(), in their order.
	 * @param string                $chosen The administrator's own default for this provider, or ''.
	 */
	public static function default_label( array $models, string $chosen = '' ): string {
		$model = '' !== $chosen ? $chosen : (string) array_key_first( $models );

		if ( '' === $model ) {
			return '';
		}

		/* translators: %s: AI model name, such as "Gemini 4 Argon". */
		return sprintf( __( '%s (Default)', 'zorem-ai-agent-connector' ), $models[ $model ] ?? $model );
	}

	/**
	 * Whether a provider should be asked for its first list now: there is none, and it was not just asked.
	 *
	 * @param string $provider Provider id.
	 */
	public static function due( string $provider ): bool {
		return ! get_transient( self::CACHE . $provider ) && false === get_transient( self::FRESH . $provider );
	}

	/**
	 * Ask a provider whether it accepts the site's key, and for its models.
	 *
	 * Waits on the provider, so never while a screen renders.
	 *
	 * @param string $provider Provider id.
	 */
	public static function ask( string $provider ): void {
		// Hands a stored key to the AI client too, and notices a key that stopped working.
		if ( KeyCheck::ACCEPTED === \ZoremAgentBrain\V1\Brain::get( ModelGateway::class )->check_key( $provider ) ) {
			self::models( $provider, true );

			return;
		}

		// One that did not answer, or refused the key, has no list to give: not asked again for a few minutes.
		set_transient( self::FRESH . $provider, 1, 5 * MINUTE_IN_SECONDS );
	}

	/**
	 * Refresh the model list of every AI that has a key, in the background.
	 */
	public static function refresh_soon(): void {
		if ( ! wp_next_scheduled( self::REFRESH_EVENT ) ) {
			wp_schedule_single_event( time(), self::REFRESH_EVENT );
		}
	}

	/**
	 * Refresh the model list of every AI that has a key. Runs in the background.
	 */
	public static function refresh_kept(): void {
		foreach ( \ZoremAgentBrain\V1\Brain::get( ProviderResolver::class )->connections() as $provider => $resolved ) {
			if ( ! empty( $resolved['configured'] ) && ! empty( $resolved['client_ready'] ) ) {
				self::ask( (string) $provider );
			}
		}
	}

	/**
	 * Forget the kept model lists, or one provider's: another key may see other models.
	 *
	 * @param string $only Provider id, '' for all.
	 */
	public static function flush( string $only = '' ): void {
		foreach ( '' !== $only ? array( $only ) : ProviderResolver::known_providers() as $provider ) {
			delete_transient( self::CACHE . $provider );
			delete_transient( self::FRESH . $provider );
		}
	}
}

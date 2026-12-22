<?php
/**
 * The AI providers the kit carries, so a key works without a provider plugin.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai;

defined( 'ABSPATH' ) || exit;

/**
 * Registers the bundled Anthropic, OpenAI and Google providers with WordPress's AI client.
 *
 * WordPress's AI client reaches a provider only through that provider's own
 * implementation, normally installed as a plugin ("AI Provider for Google",
 * …). With a key set and no such plugin, every assistant fell back to quoting
 * pages, and an assigned agent never ran. The kit therefore carries those
 * implementations itself, in `src/V1/Ai/Providers/`:
 *
 * - Anthropic: AI Provider for Anthropic 1.0.6
 * - OpenAI:    AI Provider for OpenAI 1.3.0
 * - Google:    AI Provider for Google 1.3.1
 * - DeepSeek and xAI (Grok): the kit's own, on the AI client's OpenAI-compatible classes
 *
 * The first three by the WordPress AI Team (https://make.wordpress.org/ai/),
 * GPL-2.0-or-later. The code is theirs; only the namespace
 * (`WordPress\…AiProvider` → `ZoremAgentBrain\V1\Ai\Providers\…`), the text
 * domain and the icon paths were changed, so they never collide with the
 * official plugins.
 *
 * The official plugin always wins: it registers at `init` priority 5, and a
 * bundled provider is registered at 6 only when nothing holds that provider id
 * yet. Registering before 15 matters: WordPress builds its connectors at 15
 * and hands saved Connectors keys to registered providers at 20, so a key
 * saved in Settings → Connectors reaches the bundled provider the normal way.
 */
final class BundledProviders {

	/**
	 * Provider id => the bundled provider class.
	 */
	private const PROVIDERS = array(
		'anthropic' => Providers\Anthropic\Provider\AnthropicProvider::class,
		'openai'    => Providers\OpenAi\Provider\OpenAiProvider::class,
		'google'    => Providers\Google\Provider\GoogleProvider::class,
		'deepseek'  => Providers\Compatible\DeepSeekProvider::class,
		'xai'       => Providers\Compatible\XaiProvider::class,
	);

	/**
	 * Hook the registration.
	 */
	public static function boot(): void {
		add_action( 'init', array( self::class, 'register' ), 6 );
	}

	/**
	 * Register each bundled provider that no plugin has registered.
	 *
	 * @return array<int, string> The provider ids registered here.
	 */
	public static function register(): array {
		if ( ! class_exists( '\WordPress\AiClient\AiClient' ) ) {
			return array();
		}

		/**
		 * Filters the bundled providers the kit may register, by id.
		 *
		 * Return an empty array to rely on provider plugins only.
		 *
		 * @param array<int, string> $ids e.g. array( 'anthropic', 'openai', 'google', 'deepseek', 'xai' ).
		 */
		$wanted = (array) apply_filters( 'zorem_agent_brain_bundled_providers', array_keys( self::PROVIDERS ) );
		$done   = array();

		try {
			$registry = \WordPress\AiClient\AiClient::defaultRegistry();
		} catch ( \Throwable $e ) {
			return array();
		}

		foreach ( self::PROVIDERS as $id => $class ) {
			if ( ! in_array( $id, $wanted, true ) ) {
				continue;
			}

			try {
				if ( $registry->hasProvider( $id ) ) {
					continue;
				}

				$registry->registerProvider( $class );
				$done[] = $id;
			} catch ( \Throwable $e ) {
				// A provider the installed AI client cannot take (too old, too new) is left out; the others still register.
				continue;
			}
		}

		return $done;
	}
}

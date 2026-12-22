<?php
/**
 * Where the providers that work like OpenAI's API answer.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai\Providers\Compatible;

defined( 'ABSPATH' ) || exit;

/**
 * Base URLs and names of DeepSeek and xAI (Grok).
 *
 * Their chat API is OpenAI's Chat Completions, so WordPress's AI client's own
 * OpenAI-compatible classes do the work; only the address differs.
 */
final class Endpoints {

	/**
	 * Provider id => base URL, name.
	 */
	private const PROVIDERS = array(
		'deepseek' => array( 'https://api.deepseek.com/v1', 'DeepSeek' ),
		'xai'      => array( 'https://api.x.ai/v1', 'xAI' ),
	);

	/**
	 * A full URL for a path at a provider.
	 *
	 * @param string $provider Provider id.
	 * @param string $path     API path, e.g. "chat/completions".
	 */
	public static function url( string $provider, string $path = '' ): string {
		$base = self::PROVIDERS[ $provider ][0] ?? '';

		return '' === $path ? $base : $base . '/' . ltrim( $path, '/' );
	}

	/**
	 * The provider's name.
	 *
	 * @param string $provider Provider id.
	 */
	public static function label( string $provider ): string {
		return self::PROVIDERS[ $provider ][1] ?? $provider;
	}
}

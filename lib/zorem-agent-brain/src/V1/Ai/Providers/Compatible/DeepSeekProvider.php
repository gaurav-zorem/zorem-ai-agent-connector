<?php
/**
 * DeepSeek for WordPress's AI client.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai\Providers\Compatible;

defined( 'ABSPATH' ) || exit;

use WordPress\AiClient\AiClient;
use WordPress\AiClient\Common\Exception\RuntimeException;
use WordPress\AiClient\Providers\ApiBasedImplementation\AbstractApiProvider;
use WordPress\AiClient\Providers\ApiBasedImplementation\ListModelsApiBasedProviderAvailability;
use WordPress\AiClient\Providers\Contracts\ModelMetadataDirectoryInterface;
use WordPress\AiClient\Providers\Contracts\ProviderAvailabilityInterface;
use WordPress\AiClient\Providers\DTO\ProviderMetadata;
use WordPress\AiClient\Providers\Enums\ProviderTypeEnum;
use WordPress\AiClient\Providers\Http\Enums\RequestAuthenticationMethod;
use WordPress\AiClient\Providers\Models\Contracts\ModelInterface;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;

/**
 * DeepSeek: its chat models through the OpenAI-compatible API, with the site's key as a Bearer token.
 */
final class DeepSeekProvider extends AbstractApiProvider {

	/**
	 * The API's base URL.
	 */
	protected static function baseUrl(): string {
		return Endpoints::url( 'deepseek' );
	}

	/**
	 * A model object for a listed model.
	 *
	 * @param ModelMetadata    $model_metadata    The model.
	 * @param ProviderMetadata $provider_metadata This provider.
	 */
	protected static function createModel( ModelMetadata $model_metadata, ProviderMetadata $provider_metadata ): ModelInterface {
		foreach ( $model_metadata->getSupportedCapabilities() as $capability ) {
			if ( $capability->isTextGeneration() ) {
				return new CompatibleTextGenerationModel( $model_metadata, $provider_metadata );
			}
		}

		throw new RuntimeException( 'Unsupported model capabilities.' );
	}

	/**
	 * Who this provider is.
	 */
	protected static function createProviderMetadata(): ProviderMetadata {
		$args = array( 'deepseek', 'DeepSeek', ProviderTypeEnum::cloud(), 'https://platform.deepseek.com/api_keys', RequestAuthenticationMethod::apiKey() );

		// Provider descriptions arrived in AI client 1.2.0.
		if ( version_compare( AiClient::VERSION, '1.2.0', '>=' ) ) {
			$args[] = __( 'Text generation with DeepSeek.', 'zorem-ai-agent-connector' );
		}

		return new ProviderMetadata( ...$args );
	}

	/**
	 * A key works when the model list can be read with it.
	 */
	protected static function createProviderAvailability(): ProviderAvailabilityInterface {
		return new ListModelsApiBasedProviderAvailability( static::modelMetadataDirectory() );
	}

	/**
	 * The model list.
	 */
	protected static function createModelMetadataDirectory(): ModelMetadataDirectoryInterface {
		return new DeepSeekModelMetadataDirectory();
	}
}

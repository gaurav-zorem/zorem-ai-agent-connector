<?php
/**
 * The model list of a provider whose API works like OpenAI's.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai\Providers\Compatible;

defined( 'ABSPATH' ) || exit;

use WordPress\AiClient\Messages\Enums\ModalityEnum;
use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\DTO\Response;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\Http\Exception\ResponseException;
use WordPress\AiClient\Providers\Models\DTO\ModelMetadata;
use WordPress\AiClient\Providers\Models\DTO\SupportedOption;
use WordPress\AiClient\Providers\Models\Enums\CapabilityEnum;
use WordPress\AiClient\Providers\Models\Enums\OptionEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleModelMetadataDirectory;

/**
 * Lists a provider's chat models from its `GET /models`, for DeepSeek and xAI (Grok).
 *
 * Both answer OpenAI's `{ "data": [ { "id": … } ] }`. Every listed model that
 * is not for images, speech or embeddings is offered as a chat model that can
 * call tools: both providers support function calling on their chat models.
 */
abstract class CompatibleModelMetadataDirectory extends AbstractOpenAiCompatibleModelMetadataDirectory {

	/**
	 * The provider id, as in Endpoints.
	 */
	abstract protected function provider(): string;

	/**
	 * Build a request to the provider's API.
	 *
	 * @param HttpMethodEnum                     $method  HTTP method.
	 * @param string                             $path    API path.
	 * @param array<string, string|list<string>> $headers Headers.
	 * @param mixed                              $data    Body or query data.
	 */
	protected function createRequest( HttpMethodEnum $method, string $path, array $headers = array(), $data = null ): Request {
		return new Request( $method, Endpoints::url( $this->provider(), $path ), $headers, $data );
	}

	/**
	 * Read the model list.
	 *
	 * @param Response $response The response to `GET /models`.
	 * @return list<ModelMetadata>
	 */
	protected function parseResponseToModelMetadataList( Response $response ): array {
		$data = $response->getData();

		if ( ! is_array( $data ) || ! isset( $data['data'] ) || ! is_array( $data['data'] ) ) {
			throw ResponseException::fromMissingData( Endpoints::label( $this->provider() ), 'data' ); // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped, WordPress.XSS.EscapeOutput -- Not output; the AI client reports it.
		}

		$capabilities = array(
			CapabilityEnum::textGeneration(),
			CapabilityEnum::chatHistory(),
		);
		$options      = array(
			new SupportedOption( OptionEnum::systemInstruction() ),
			new SupportedOption( OptionEnum::maxTokens() ),
			new SupportedOption( OptionEnum::temperature() ),
			new SupportedOption( OptionEnum::topP() ),
			new SupportedOption( OptionEnum::stopSequences() ),
			new SupportedOption( OptionEnum::presencePenalty() ),
			new SupportedOption( OptionEnum::frequencyPenalty() ),
			new SupportedOption( OptionEnum::outputMimeType(), array( 'text/plain', 'application/json' ) ),
			new SupportedOption( OptionEnum::outputSchema() ),
			new SupportedOption( OptionEnum::functionDeclarations() ),
			new SupportedOption( OptionEnum::customOptions() ),
			new SupportedOption( OptionEnum::inputModalities(), array( array( ModalityEnum::text() ) ) ),
			new SupportedOption( OptionEnum::outputModalities(), array( array( ModalityEnum::text() ) ) ),
		);

		$models = array();

		foreach ( $data['data'] as $row ) {
			$id = is_array( $row ) ? (string) ( $row['id'] ?? '' ) : '';

			// Models that do not chat: images, video, speech, embeddings.
			if ( '' === $id || 1 === preg_match( '/image|imagine|video|vision-only|tts|speech|audio|embed/i', $id ) ) {
				continue;
			}

			$models[] = new ModelMetadata( $id, $id, $capabilities, $options );
		}

		return $models;
	}
}

<?php
/**
 * A chat model of a provider whose API works like OpenAI's.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai\Providers\Compatible;

defined( 'ABSPATH' ) || exit;

use WordPress\AiClient\Providers\Http\DTO\Request;
use WordPress\AiClient\Providers\Http\Enums\HttpMethodEnum;
use WordPress\AiClient\Providers\OpenAiCompatibleImplementation\AbstractOpenAiCompatibleTextGenerationModel;

/**
 * Sends Chat Completions to DeepSeek or xAI, whichever provider the model belongs to.
 */
final class CompatibleTextGenerationModel extends AbstractOpenAiCompatibleTextGenerationModel {

	/**
	 * Build a request to the model's provider.
	 *
	 * @param HttpMethodEnum                     $method  HTTP method.
	 * @param string                             $path    API path.
	 * @param array<string, string|list<string>> $headers Headers.
	 * @param mixed                              $data    Body data.
	 */
	protected function createRequest( HttpMethodEnum $method, string $path, array $headers = array(), $data = null ): Request {
		return new Request(
			$method,
			Endpoints::url( $this->providerMetadata()->getId(), $path ),
			$headers,
			$data,
			$this->getRequestOptions()
		);
	}
}

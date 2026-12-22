<?php
/**
 * DeepSeek's model list.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai\Providers\Compatible;

defined( 'ABSPATH' ) || exit;

/**
 * Lists DeepSeek's chat models.
 */
final class DeepSeekModelMetadataDirectory extends CompatibleModelMetadataDirectory {

	/**
	 * The provider id.
	 */
	protected function provider(): string {
		return 'deepseek';
	}
}

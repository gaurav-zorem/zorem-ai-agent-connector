<?php
/**
 * xAI's model list.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Ai\Providers\Compatible;

defined( 'ABSPATH' ) || exit;

/**
 * Lists xAI's chat models.
 */
final class XaiModelMetadataDirectory extends CompatibleModelMetadataDirectory {

	/**
	 * The provider id.
	 */
	protected function provider(): string {
		return 'xai';
	}
}

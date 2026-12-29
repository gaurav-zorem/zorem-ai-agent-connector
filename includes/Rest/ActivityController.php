<?php
/**
 * Activity Log endpoints.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Rest;

use AiAgentOs\Audit\ActivityRecorder;
use AiAgentOs\Audit\ActivityRepository;
use AiAgentOs\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Reads and clears the Activity Log, for administrators only.
 *
 * No tool reads, changes or clears it: these two routes are the only way in,
 * and the agent's own account is confined to its MCP address.
 */
final class ActivityController extends AbstractAdminController {

	/**
	 * Register routes.
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/activity',
			array(
				array(
					'methods'             => \WP_REST_Server::READABLE,
					'callback'            => array( $this, 'list_entries' ),
					'permission_callback' => array( $this, 'check_site_permission' ),
					'args'                => array(
						'result' => array(
							'type'    => 'string',
							'enum'    => array_keys( ActivityRepository::FILTERS ),
							'default' => 'all',
						),
						'page'   => array(
							'type'    => 'integer',
							'minimum' => 1,
							'maximum' => 100000,
							'default' => 1,
						),
					),
				),
				array(
					'methods'             => \WP_REST_Server::DELETABLE,
					'callback'            => array( $this, 'clear' ),
					'permission_callback' => array( $this, 'check_site_permission' ),
				),
			)
		);
	}

	/**
	 * One page of entries, as the screen prints them.
	 *
	 * @param \WP_REST_Request $request The request.
	 */
	public function list_entries( \WP_REST_Request $request ): \WP_REST_Response {
		return rest_ensure_response( $this->answer( (string) $request['result'], (int) $request['page'] ) );
	}

	/**
	 * Delete every entry this plugin saved.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function clear() {
		if ( ! $this->service( ActivityRepository::class )->clear() ) {
			return $this->error( 'ai_agent_os_clear_failed', __( 'The log could not be cleared. Please try again.', 'zorem-ai-agent-connector' ), 500 );
		}

		return rest_ensure_response( $this->answer( 'all', 1 ) );
	}

	/**
	 * What the screen needs to repaint itself.
	 *
	 * @param string $filter Result filter.
	 * @param int    $page   Page number.
	 * @return array{html: string, page: int, more: bool, any: bool, on: bool}
	 */
	private function answer( string $filter, int $page ): array {
		require_once AI_AGENT_OS_PATH . 'includes/Admin/Screen/partials/activity-feed.php';

		$repository = $this->service( ActivityRepository::class );
		$found      = $repository->page( $filter, $page );

		// The page has emptied since: entries expired, or the log was cleared elsewhere.
		if ( $page > 1 && array() === $found['rows'] ) {
			$page  = 1;
			$found = $repository->page( $filter, $page );
		}

		return array(
			'html' => ai_agent_os_activity_feed( $found['rows'], $filter ),
			'page' => $page,
			'more' => $found['more'],
			'any'  => $repository->has_entries(),
			'on'   => $this->service( Settings::class )->bool( ActivityRecorder::SETTING ),
		);
	}
}

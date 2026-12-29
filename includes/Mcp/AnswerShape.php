<?php
/**
 * One shape for the adapter's answers, whichever version built them.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Mcp;

defined( 'ABSPATH' ) || exit;

/**
 * Gives an MCP answer back the array form this plugin's own filters read.
 *
 * Since 0.7 the MCP Adapter answers with an object holding records, where
 * older copies gave arrays. The filters that complete an answer (the site's
 * name and logo, listChanged, the reason a tool is missing, schemas ChatGPT
 * accepts) look for an array, and skipped every answer without a word. This
 * runs before all of them.
 *
 * Only what those filters read is changed: the outer message, the answers to
 * `initialize` and `tools/list`, and an error. A tool's own result is left as it
 * is. The JSON sent is the same either way: an empty object stays an object.
 */
final class AnswerShape {

	/**
	 * Hook in ahead of every other filter on an MCP answer (they start at 10).
	 */
	public function register(): void {
		add_filter( 'rest_post_dispatch', array( $this, 'filter' ), 5, 3 );
	}

	/**
	 * Turn the answer into arrays.
	 *
	 * @param mixed            $response The response.
	 * @param \WP_REST_Server  $server   Server.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function filter( $response, $server, $request ) {
		unset( $server );

		if ( ! $response instanceof \WP_REST_Response || ! $request instanceof \WP_REST_Request || ! Routes::is_mcp_route( $request->get_route() ) ) {
			return $response;
		}

		$data = $response->get_data();

		if ( ! is_object( $data ) ) {
			return $response;
		}

		$data = (array) self::open( $data );

		if ( isset( $data['error'] ) ) {
			$data['error'] = self::plain( $data['error'] );
		}

		if ( isset( $data['result'] ) ) {
			$result = (array) self::open( $data['result'] );

			if ( isset( $result['tools'] ) || isset( $result['serverInfo'] ) ) {
				$data['result'] = self::plain( $result );
			}
		}

		$response->set_data( $data );

		return $response;
	}

	/**
	 * A value with every object that has fields turned into an array, at any depth.
	 *
	 * An object stays one where an array would be sent as a JSON list: when it
	 * is empty, or its names are 0, 1, 2, …
	 *
	 * @param mixed $value The value.
	 * @return mixed
	 */
	private static function plain( $value ) {
		$value  = self::open( $value );
		$object = $value instanceof \stdClass;

		if ( ! $object && ! is_array( $value ) ) {
			return $value;
		}

		$fields = array_map( array( self::class, 'plain' ), (array) $value );

		return $object && array_keys( $fields ) === array_keys( array_values( $fields ) ) ? (object) $fields : $fields;
	}

	/**
	 * What one of the adapter's records sends as JSON; anything else as it is.
	 *
	 * @param mixed $value The value.
	 * @return mixed
	 */
	private static function open( $value ) {
		return $value instanceof \JsonSerializable ? $value->jsonSerialize() : $value;
	}
}

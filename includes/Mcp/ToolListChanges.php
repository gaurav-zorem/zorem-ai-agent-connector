<?php
/**
 * Telling a connected app that its tool list changed.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Mcp;

defined( 'ABSPATH' ) || exit;

/**
 * Sends `notifications/tools/list_changed` to a session whose tools changed.
 *
 * Every request builds the agent's server from its live grants, so a revoked
 * tool is refused on the very next call. But an app lists tools once per
 * session and keeps that list: a tool granted since stayed invisible, and a
 * revoked one stayed on offer, until a new session.
 *
 * MCP's answer is the `listChanged` capability and the notification. This
 * server is plain PHP with no stream held open, so the notification travels
 * with the next reply instead: Streamable HTTP lets the answer to a POST be an
 * event stream, and the notification goes first, then the reply. Only for an
 * app that said it accepts an event stream; others keep the plain JSON reply.
 *
 * What each session was last shown is kept as a fingerprint of the tool
 * names, per MCP session id, for a day.
 */
final class ToolListChanges {

	/** Transient prefix: session id hash => fingerprint of the tools it was last shown. */
	public const PREFIX = 'ai_agent_os_tl_';

	/** The notification. */
	public const NOTIFICATION = 'notifications/tools/list_changed';

	/**
	 * Whether this request's reply should carry the notification.
	 *
	 * @var bool
	 */
	private bool $notify = false;

	/**
	 * Hook in.
	 */
	public function register(): void {
		add_filter( 'rest_post_dispatch', array( $this, 'after' ), 30, 3 );
		add_filter( 'rest_pre_serve_request', array( $this, 'serve' ), 10, 4 );
	}

	/**
	 * Fingerprint a tool list.
	 *
	 * @param array<int, string> $tools Tool (ability) names.
	 */
	public static function fingerprint( array $tools ): string {
		$tools = array_values( array_unique( array_map( 'strval', $tools ) ) );
		sort( $tools );

		return md5( implode( "\n", $tools ) );
	}

	/**
	 * After dispatch: advertise listChanged, remember what was listed, notice a change.
	 *
	 * @param mixed            $response The response.
	 * @param \WP_REST_Server  $server   Server.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed
	 */
	public function after( $response, $server, $request ) {
		unset( $server );

		$this->notify = false;

		if ( ! $response instanceof \WP_REST_Response || ! $request instanceof \WP_REST_Request || 'POST' !== $request->get_method() || ! Routes::is_mcp_route( $request->get_route() ) ) {
			return $response;
		}

		$body   = $request->get_json_params();
		$method = is_array( $body ) ? (string) ( $body['method'] ?? '' ) : '';

		if ( 'initialize' === $method ) {
			return $this->advertise( $response );
		}

		$tools   = ServerBuilder::built_tools();
		$session = (string) $request->get_header( 'mcp_session_id' );

		if ( null === $tools || '' === $session || $response->get_status() >= 400 ) {
			return $response;
		}

		$key     = self::PREFIX . md5( $session );
		$current = self::fingerprint( $tools );

		if ( 'tools/list' === $method ) {
			set_transient( $key, $current, DAY_IN_SECONDS );

			return $response;
		}

		$shown = get_transient( $key );

		// Nothing known for this session (it listed before this was installed): start from now.
		if ( ! is_string( $shown ) ) {
			set_transient( $key, $current, DAY_IN_SECONDS );

			return $response;
		}

		if ( $shown !== $current && $this->accepts_stream( $request ) && null !== $response->get_data() ) {
			$this->notify = true;

			// Told once; the app lists again and that list is recorded above.
			set_transient( $key, $current, DAY_IN_SECONDS );
		}

		return $response;
	}

	/**
	 * Serve a reply that carries the notification as an event stream.
	 *
	 * @param bool              $served  Whether the request was already served.
	 * @param \WP_HTTP_Response $result  The response.
	 * @param \WP_REST_Request  $request The request.
	 * @param \WP_REST_Server   $server  Server.
	 */
	public function serve( $served, $result, $request, $server ): bool {
		unset( $request );

		if ( $served || ! $this->notify || ! $result instanceof \WP_REST_Response || headers_sent() ) {
			return (bool) $served;
		}

		$this->notify = false;

		$notification = wp_json_encode(
			array(
				'jsonrpc' => '2.0',
				'method'  => self::NOTIFICATION,
			)
		);
		$reply        = wp_json_encode( $server->response_to_data( $result, false ) );

		if ( false === $notification || false === $reply ) {
			return false;
		}

		header( 'Content-Type: text/event-stream; charset=' . get_option( 'blog_charset' ) );
		header( 'Cache-Control: no-cache' );

		// phpcs:disable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.XSS.EscapeOutput.OutputNotEscaped -- JSON-encoded protocol messages in an event stream, not HTML.
		echo 'event: message' . "\n" . 'data: ' . $notification . "\n\n";
		echo 'event: message' . "\n" . 'data: ' . $reply . "\n\n";
		// phpcs:enable WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.XSS.EscapeOutput.OutputNotEscaped

		return true;
	}

	/**
	 * Add `listChanged: true` to the tools capability in the initialize reply.
	 *
	 * @param \WP_REST_Response $response The response.
	 */
	private function advertise( \WP_REST_Response $response ): \WP_REST_Response {
		$data = $response->get_data();

		if ( ! is_array( $data ) || ! isset( $data['result'] ) ) {
			return $response;
		}

		// The adapter may answer with an object or an array; work on an array, give back the same kind.
		$is_object = is_object( $data['result'] );
		$result    = (array) $data['result'];

		if ( ! isset( $result['capabilities'] ) ) {
			return $response;
		}

		$capabilities = (array) $result['capabilities'];

		$capabilities['tools'] = (object) array_merge( (array) ( $capabilities['tools'] ?? array() ), array( 'listChanged' => true ) );

		$result['capabilities'] = (object) $capabilities;
		$data['result']         = $is_object ? (object) $result : $result;
		$response->set_data( $data );

		return $response;
	}

	/**
	 * Whether the app said it accepts an event stream in reply.
	 *
	 * @param \WP_REST_Request $request The request.
	 */
	private function accepts_stream( \WP_REST_Request $request ): bool {
		return false !== stripos( (string) $request->get_header( 'accept' ), 'text/event-stream' );
	}
}

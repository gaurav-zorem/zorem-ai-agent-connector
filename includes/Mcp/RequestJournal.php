<?php
/**
 * Reports the calls that never reach a tool.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Mcp;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Audit\ActivityRecorder;
use AiAgentOs\Audit\CallingApp;
use AiAgentOs\Auth\AgentContext;
use AiAgentOs\Governance\AbilityInventory;
use AiAgentOs\Governance\Decision;
use AiAgentOs\Governance\PermissionResolver;
use AiAgentOs\Governance\RiskClassifier;

defined( 'ABSPATH' ) || exit;

/**
 * Reports the calls that never reach a tool, and learns the calling app's name.
 *
 * AbilityGate sees every call that reaches a tool. A tool that is switched off
 * is not on the agent's server at all, so the adapter answers "not found" and
 * the gate is never asked; a call whose input has a mistake in it is turned
 * away before the tool runs. Both belong in the Activity Log: the first is
 * exactly what the site's owner wants to see.
 *
 * It only watches. What is allowed is PermissionResolver's decision.
 */
final class RequestJournal {

	/** Transient prefix: the app behind an MCP session, for apps that use the agent's token. */
	private const SESSION_PREFIX = 'ai_agent_os_app_';

	/**
	 * The Activity Log.
	 *
	 * @var ActivityRecorder
	 */
	private ActivityRecorder $activity;

	/**
	 * The permission authority.
	 *
	 * @var PermissionResolver
	 */
	private PermissionResolver $resolver;

	/**
	 * Every ability on the site.
	 *
	 * @var AbilityInventory
	 */
	private AbilityInventory $inventory;

	/**
	 * How much damage each tool can do.
	 *
	 * @var RiskClassifier
	 */
	private RiskClassifier $risk;

	/**
	 * The tool call being answered, until something reports it. `reason` is set when the agent may not use the tool.
	 *
	 * @var array{agent: Agent, name: string, input: mixed, risk: string, reason: string, reports: int}|null
	 */
	private ?array $pending = null;

	/**
	 * Constructor.
	 *
	 * @param ActivityRecorder   $activity  The Activity Log.
	 * @param PermissionResolver $resolver  The permission authority.
	 * @param AbilityInventory   $inventory Every ability on the site.
	 * @param RiskClassifier     $risk      How much damage each tool can do.
	 */
	public function __construct( ActivityRecorder $activity, PermissionResolver $resolver, AbilityInventory $inventory, RiskClassifier $risk ) {
		$this->activity  = $activity;
		$this->resolver  = $resolver;
		$this->inventory = $inventory;
		$this->risk      = $risk;
	}

	/**
	 * Hook the journal: after the checks that answer a request themselves (0 and 1), and after the answer is final.
	 */
	public function register(): void {
		add_filter( 'rest_pre_dispatch', array( $this, 'before' ), 10, 3 );
		add_filter( 'rest_post_dispatch', array( $this, 'after' ), 30, 3 );
	}

	/**
	 * Before dispatch: name the app, and note the tool call.
	 *
	 * @param mixed            $result  Response so far.
	 * @param \WP_REST_Server  $server  Server.
	 * @param \WP_REST_Request $request Request.
	 * @return mixed The response, untouched.
	 */
	public function before( $result, $server, $request ) {
		unset( $server );

		$this->pending = null;

		if ( null !== $result || ! $request instanceof \WP_REST_Request || ! self::is_mcp_post( $request ) ) {
			return $result;
		}

		$body = $request->get_json_params();

		if ( ! is_array( $body ) ) {
			return $result;
		}

		$method = $body['method'] ?? '';
		$params = is_array( $body['params'] ?? null ) ? $body['params'] : array();

		$this->name_app( 'initialize' === $method ? $params : null, (string) $request->get_header( 'mcp_session_id' ) );

		$agent = AgentContext::get();
		$tool  = $params['name'] ?? '';

		if ( ! $agent instanceof Agent || 'tools/call' !== $method || ! is_string( $tool ) || '' === $tool ) {
			return $result;
		}

		$name     = $this->ability_name( $tool );
		$ability  = $this->inventory->get( $name );
		$decision = $ability instanceof \WP_Ability ? $this->resolver->resolve( $agent, $ability ) : Decision::deny( Decision::INVISIBLE_TOOL );

		$this->pending = array(
			'agent'   => $agent,
			// Any text can be asked for as a tool; only a name this site has is kept.
			'name'    => $ability instanceof \WP_Ability ? $name : 'unknown-tool',
			'input'   => $params['arguments'] ?? null,
			'risk'    => $ability instanceof \WP_Ability ? $this->risk->classify( $ability ) : '',
			'reason'  => $decision->is_allowed() ? '' : (string) $decision->get_reason(),
			'reports' => $this->activity->reports(),
		);

		return $result;
	}

	/**
	 * After dispatch: remember the session's app, and report a call that ended before its tool ran.
	 *
	 * Only when nothing else reported it: the transport check (an expired
	 * agent, too many requests, the wrong address) and the gate say so themselves.
	 *
	 * @param mixed            $response Response.
	 * @param \WP_REST_Server  $server   Server.
	 * @param \WP_REST_Request $request  Request.
	 * @return mixed The response, untouched.
	 */
	public function after( $response, $server, $request ) {
		unset( $server );

		if ( ! $response instanceof \WP_HTTP_Response || ! $request instanceof \WP_REST_Request || ! self::is_mcp_post( $request ) ) {
			return $response;
		}

		$body    = $request->get_json_params();
		$headers = array_change_key_case( $response->get_headers() );
		$session = (string) ( $headers['mcp-session-id'] ?? '' );

		if ( is_array( $body ) && 'initialize' === ( $body['method'] ?? '' ) && '' !== $session && '' !== CallingApp::name() ) {
			set_transient( self::SESSION_PREFIX . md5( $session ), CallingApp::name(), DAY_IN_SECONDS );
		}

		$call          = $this->pending;
		$this->pending = null;

		if ( null === $call || $this->activity->reports() !== $call['reports'] || ! self::is_error( $response->get_data() ) ) {
			return $response;
		}

		if ( '' !== $call['reason'] ) {
			$this->activity->blocked( $call['agent'], $call['name'], $call['reason'], $call['input'], array( 'risk' => $call['risk'] ) );

			return $response;
		}

		$this->activity->executed(
			$call['agent'],
			$call['name'],
			ActivityRecorder::STATUS_ERROR,
			$call['input'],
			0,
			array(
				'error_code' => self::is_bad_input( $response->get_data() ) ? 'invalid_input' : 'request_failed',
				'risk'       => $call['risk'],
			)
		);

		return $response;
	}

	/**
	 * Name the app from its introduction or its session, unless its sign-in already did.
	 *
	 * @param array<string, mixed>|null $hello   The `initialize` parameters, or null for any other call.
	 * @param string                    $session The MCP session id sent, if any.
	 */
	private function name_app( ?array $hello, string $session ): void {
		if ( '' !== CallingApp::name() ) {
			return;
		}

		if ( null !== $hello ) {
			$name = is_array( $hello['clientInfo'] ?? null ) ? ( $hello['clientInfo']['name'] ?? '' ) : '';

			CallingApp::set( is_string( $name ) ? $name : '' );

			return;
		}

		if ( '' !== $session ) {
			$known = get_transient( self::SESSION_PREFIX . md5( $session ) );

			CallingApp::set( is_string( $known ) ? $known : '' );
		}
	}

	/**
	 * The ability behind a tool name as sent: the adapter turns "/" into "-".
	 *
	 * Where two abilities would give the same tool name, the name is kept as sent rather than guessed.
	 *
	 * @param string $tool Tool name.
	 */
	private function ability_name( string $tool ): string {
		if ( $this->inventory->has( $tool ) ) {
			return $tool;
		}

		$found = array();

		foreach ( array_keys( $this->inventory->all() ) as $name ) {
			if ( str_replace( '/', '-', (string) $name ) === $tool ) {
				$found[] = (string) $name;
			}
		}

		return 1 === count( $found ) ? $found[0] : $tool;
	}

	/**
	 * Whether an MCP answer says the call failed.
	 *
	 * @param mixed $data The response body.
	 */
	private static function is_error( $data ): bool {
		// As the app receives it: the adapter's own records keep their fields private.
		$data = json_decode( (string) wp_json_encode( $data ), true );

		return is_array( $data ) && ( isset( $data['error'] ) || ! empty( $data['result']['isError'] ) );
	}

	/**
	 * Whether a failed answer is about what the app sent for the tool, not about the connection.
	 *
	 * The adapter answers a mistake in the input as the tool's own error, or with JSON-RPC's "invalid params".
	 *
	 * @param mixed $data The response body.
	 */
	private static function is_bad_input( $data ): bool {
		$data = json_decode( (string) wp_json_encode( $data ), true );

		return is_array( $data ) && ( ! empty( $data['result']['isError'] ) || -32602 === (int) ( $data['error']['code'] ?? 0 ) );
	}

	/**
	 * Whether this is a call to the MCP address.
	 *
	 * @param \WP_REST_Request $request Request.
	 */
	private static function is_mcp_post( \WP_REST_Request $request ): bool {
		return 'POST' === $request->get_method() && Routes::is_mcp_route( $request->get_route() );
	}
}

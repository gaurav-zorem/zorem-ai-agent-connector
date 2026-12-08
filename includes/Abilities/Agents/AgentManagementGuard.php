<?php
/**
 * The rules every agent tool shares.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Abilities\Agents;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Agents\AgentRepository;
use AiAgentOs\Auth\AgentContext;
use AiAgentOs\Core\Capabilities;

/**
 * Who may use the agent tools.
 *
 * This plugin has one agent, so it ships only the two read tools: see the
 * agent and see its permissions. Changing permissions and issuing or revoking
 * tokens are in AI Agent OS PRO, where an admin agent may change only normal
 * agents, never itself; with one agent there is nothing such a tool could act
 * on (approved 2026-12-01).
 *
 * Only an agent that acts for the store administrator may use them. A person
 * (no agent on the request) needs this plugin's own capability.
 */
final class AgentManagementGuard {

	/**
	 * Every agent tool in this plugin. They stay off until a person turns them on.
	 *
	 * @var array<int, string>
	 */
	public const ABILITIES = array(
		ListAgents::NAME,
		GetAgentPermissions::NAME,
		RequestPermissionChanges::NAME,
	);

	/**
	 * Whether the caller may use the agent tools.
	 */
	public static function caller_allowed(): bool {
		if ( ! AgentContext::has() ) {
			return current_user_can( Capabilities::MANAGE );
		}

		$agent = AgentContext::get();

		return $agent instanceof Agent && Agent::ACTS_FOR_ADMIN === $agent->get_acts_for();
	}

	/**
	 * The refusal for a caller that may not use them, or null.
	 */
	public static function refuse_caller(): ?\WP_Error {
		return self::caller_allowed()
			? null
			: new \WP_Error(
				'ai_agent_os_agents_admin_only',
				__( 'Only an agent that acts for the store administrator may see the agents.', 'zorem-ai-agent-connector' ),
				array( 'status' => 403 )
			);
	}

	/**
	 * Whether an ability is one of the agent tools.
	 *
	 * @param string $ability_name Ability name.
	 */
	public static function is_management_ability( string $ability_name ): bool {
		return in_array( $ability_name, self::ABILITIES, true );
	}

	/**
	 * The site's agent, if it has the given ID; otherwise an error.
	 *
	 * @param array<string, mixed> $input Ability input.
	 * @return Agent|\WP_Error
	 */
	public static function find_target( array $input ) {
		$id    = (int) ( $input['agent_id'] ?? 0 );
		$agent = self::agents()->get();

		if ( ! $agent instanceof Agent || $agent->get_id() !== $id ) {
			return new \WP_Error(
				'ai_agent_os_agent_not_found',
				__( 'No agent has that ID. Use See all agents to see the agent and its ID.', 'zorem-ai-agent-connector' ),
				array( 'status' => 404 )
			);
		}

		return $agent;
	}

	/**
	 * The agent as these tools show it. No tokens, hashes or internal users.
	 *
	 * @param Agent $agent The agent.
	 * @return array<string, mixed>
	 */
	public static function describe( Agent $agent ): array {
		return array(
			'id'              => $agent->get_id(),
			'name'            => $agent->get_name(),
			'status'          => $agent->get_status(),
			'is_active'       => $agent->is_active(),
			'admin_agent'     => Agent::ACTS_FOR_ADMIN === $agent->get_acts_for(),
			'acts_for'        => $agent->get_acts_for(),
			'has_token'       => null !== $agent->get_token_prefix() && '' !== $agent->get_token_prefix(),
			'token_last_used' => (string) $agent->get_token_last_used_at(),
			'expires_at'      => (string) $agent->get_expires_at(),
			'is_you'          => AgentContext::has() && AgentContext::agent_id() === $agent->get_id(),
		);
	}

	/**
	 * The schema of describe().
	 *
	 * @return array<string, mixed>
	 */
	public static function agent_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'id'              => array( 'type' => 'integer' ),
				'name'            => array( 'type' => 'string' ),
				'status'          => array( 'type' => 'string' ),
				'is_active'       => array( 'type' => 'boolean' ),
				'admin_agent'     => array( 'type' => 'boolean' ),
				'acts_for'        => array( 'type' => 'string' ),
				'has_token'       => array( 'type' => 'boolean' ),
				'token_last_used' => array( 'type' => 'string' ),
				'expires_at'      => array( 'type' => 'string' ),
				'is_you'          => array( 'type' => 'boolean' ),
			),
		);
	}

	/**
	 * The `agent_id` input.
	 *
	 * @return array<string, mixed>
	 */
	public static function agent_input(): array {
		return array(
			'type'        => 'integer',
			'minimum'     => 1,
			'description' => __( 'The agent’s ID, from See all agents.', 'zorem-ai-agent-connector' ),
		);
	}

	/**
	 * Agent repository.
	 */
	public static function agents(): AgentRepository {
		/**
		 * Agent repository.
		 *
		 * @var AgentRepository $agents
		 */
		$agents = self::service( AgentRepository::class );

		return $agents;
	}

	/**
	 * A service from the plugin container.
	 *
	 * The admin screens' `ai_agent_os_service()` helper is not loaded on an MCP
	 * request, so the tools ask the container directly.
	 *
	 * @param string $id Fully-qualified class name.
	 * @return mixed
	 */
	public static function service( string $id ) {
		return \AiAgentOs\Plugin::instance()->container()->get( $id );
	}
}

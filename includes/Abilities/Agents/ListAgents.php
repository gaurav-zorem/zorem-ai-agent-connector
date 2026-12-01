<?php
/**
 * The `ai-agent-os/list-agents` ability.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Abilities\Agents;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Abilities\Support\Schema;
use AiAgentOs\Governance\RiskClassifier;

/**
 * The site's agent, with its status and how many permissions it has.
 *
 * Same name and result shape as in AI Agent OS PRO, where a site may have
 * several agents. Never returns a token, a token hash or the internal user.
 */
final class ListAgents {

	/** Ability name. */
	public const NAME = 'ai-agent-os/list-agents';

	/** Capabilities lent for the call: none, the code reads this plugin's own tables. */
	public const CAPS = array();

	/**
	 * The registration arguments.
	 *
	 * @return array<string, mixed>
	 */
	public static function definition(): array {
		return array(
			'label'               => __( 'See all agents', 'zorem-ai-agent-connector' ),
			'description'         => __( 'Lists the AI agents on this site with their ID, status, whether each acts for the store administrator, and how many permissions it has. This plugin runs one agent. Only for agents that act for the store administrator.', 'zorem-ai-agent-connector' ),
			'category'            => 'ai-agent-os-agents',
			'input_schema'        => Schema::input( array() ),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'agents' => array(
						'type'  => 'array',
						'items' => array_merge_recursive(
							AgentManagementGuard::agent_schema(),
							array(
								'properties' => array(
									'permissions' => array(
										'type'       => 'object',
										'properties' => array(
											'view_only' => array( 'type' => 'integer' ),
											'full'      => array( 'type' => 'integer' ),
										),
									),
								),
							)
						),
					),
					'total'  => array( 'type' => 'integer' ),
				),
			),
			'permission_callback' => array( AgentManagementGuard::class, 'caller_allowed' ),
			'execute_callback'    => array( self::class, 'execute' ),
			'meta'                => Schema::meta( RiskClassifier::RISK_READ, self::CAPS ),
		);
	}

	/**
	 * Run the ability.
	 *
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function execute() {
		$refused = AgentManagementGuard::refuse_caller();

		if ( null !== $refused ) {
			return $refused;
		}

		$agent  = AgentManagementGuard::agents()->get();
		$agents = array();

		if ( null !== $agent ) {
			$counts = GetAgentPermissions::counts( $agent->get_id() );

			$agents[] = array_merge(
				AgentManagementGuard::describe( $agent ),
				array(
					'permissions' => array(
						'view_only' => $counts['view_only'],
						'full'      => $counts['full'],
					),
				)
			);
		}

		return array(
			'agents' => $agents,
			'total'  => count( $agents ),
		);
	}
}

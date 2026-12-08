<?php
/**
 * The `ai-agent-os/get-agent-permissions` ability.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Abilities\Agents;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Abilities\Support\Schema;
use AiAgentOs\Governance\AbilityInventory;
use AiAgentOs\Governance\PermissionRepository;
use AiAgentOs\Governance\RiskClassifier;

/**
 * What one agent may do: each ability with its level (off, view only, full).
 */
final class GetAgentPermissions {

	/** Ability name. */
	public const NAME = 'ai-agent-os/get-agent-permissions';

	/** Capabilities lent for the call: none, the code reads this plugin's own tables. */
	public const CAPS = array();

	/** Level names as these abilities show them, PermissionRepository level => name. */
	public const LEVEL_NAMES = array(
		PermissionRepository::LEVEL_NONE  => 'off',
		PermissionRepository::LEVEL_READ  => 'view_only',
		PermissionRepository::LEVEL_WRITE => 'full',
	);

	/**
	 * The registration arguments.
	 *
	 * @return array<string, mixed>
	 */
	public static function definition(): array {
		return array(
			'label'               => __( 'See an agent’s permissions', 'zorem-ai-agent-connector' ),
			'description'         => __( 'Shows what one agent may do: each tool with its level, "view_only" (it may read) or "full" (it may also change things). Tools that are off are left out unless include_off is true. Only for agents that act for the store administrator.', 'zorem-ai-agent-connector' ),
			'category'            => 'ai-agent-os-agents',
			'input_schema'        => Schema::input(
				array(
					'agent_id'    => AgentManagementGuard::agent_input(),
					'include_off' => array(
						'type'        => 'boolean',
						'default'     => false,
						'description' => __( 'Also list the tools this agent may not use.', 'zorem-ai-agent-connector' ),
					),
				),
				array( 'agent_id' )
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'agent'       => AgentManagementGuard::agent_schema(),
					'permissions' => array(
						'type'  => 'array',
						'items' => self::permission_schema(),
					),
					'waiting'     => array(
						'type'        => 'array',
						'description' => 'Changes the agent asked for that wait for a person to review them. Not in effect.',
						'items'       => self::waiting_schema(),
					),
				),
			),
			'permission_callback' => array( AgentManagementGuard::class, 'caller_allowed' ),
			'execute_callback'    => array( self::class, 'execute' ),
			'meta'                => Schema::meta( RiskClassifier::RISK_READ, self::CAPS ),
		);
	}

	/**
	 * One waiting change, as the agent abilities return it.
	 *
	 * @return array<string, mixed>
	 */
	public static function waiting_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'ability'      => array( 'type' => 'string' ),
				'label'        => array( 'type' => 'string' ),
				'section'      => array( 'type' => 'string' ),
				'from'         => array(
					'type' => 'string',
					'enum' => array_values( self::LEVEL_NAMES ),
				),
				'to'           => array(
					'type' => 'string',
					'enum' => array_values( self::LEVEL_NAMES ),
				),
				'requested_by' => array( 'type' => 'string' ),
			),
		);
	}

	/**
	 * A PermissionDrafts row in the agent tools' words.
	 *
	 * @param array<string, mixed> $row PermissionDrafts::describe() row.
	 * @return array<string, mixed>
	 */
	public static function waiting_row( array $row ): array {
		return array(
			'ability'      => (string) $row['ability'],
			'label'        => (string) $row['label'],
			'section'      => (string) $row['section'],
			'from'         => self::LEVEL_NAMES[ (string) $row['from'] ] ?? 'off',
			'to'           => self::LEVEL_NAMES[ (string) $row['to'] ] ?? 'off',
			'requested_by' => (string) $row['requested_by'],
		);
	}

	/**
	 * One tool and its level, as the agent abilities return it.
	 *
	 * @return array<string, mixed>
	 */
	public static function permission_schema(): array {
		return array(
			'type'       => 'object',
			'properties' => array(
				'ability' => array( 'type' => 'string' ),
				'label'   => array( 'type' => 'string' ),
				'section' => array( 'type' => 'string' ),
				'risk'    => array( 'type' => 'string' ),
				'level'   => array(
					'type' => 'string',
					'enum' => array_values( self::LEVEL_NAMES ),
				),
			),
		);
	}

	/**
	 * Run the ability.
	 *
	 * @param array<string, mixed>|null $input Ability input.
	 * @return array<string, mixed>|\WP_Error
	 */
	public static function execute( $input = null ) {
		$refused = AgentManagementGuard::refuse_caller();

		if ( null !== $refused ) {
			return $refused;
		}

		$input = is_array( $input ) ? $input : array();
		$agent = AgentManagementGuard::find_target( $input );

		if ( is_wp_error( $agent ) ) {
			return $agent;
		}

		/**
		 * Permission drafts.
		 *
		 * @var \AiAgentOs\Governance\PermissionDrafts $drafts
		 */
		$drafts = AgentManagementGuard::service( \AiAgentOs\Governance\PermissionDrafts::class );

		return array(
			'agent'       => AgentManagementGuard::describe( $agent ),
			'permissions' => self::permissions_of( $agent->get_id(), ! empty( $input['include_off'] ) ),
			'waiting'     => array_map( array( self::class, 'waiting_row' ), $drafts->describe() ),
		);
	}

	/**
	 * An agent's tools and levels, in the order of the Permissions screen.
	 *
	 * @param int  $agent_id    Agent id.
	 * @param bool $include_off Whether to list tools that are off.
	 * @return array<int, array<string, string>>
	 */
	public static function permissions_of( int $agent_id, bool $include_off ): array {
		/**
		 * Permission repository.
		 *
		 * @var PermissionRepository $permissions
		 */
		$permissions = AgentManagementGuard::service( PermissionRepository::class );
		/**
		 * Ability inventory.
		 *
		 * @var AbilityInventory $inventory
		 */
		$inventory = AgentManagementGuard::service( AbilityInventory::class );

		$grants = $permissions->get_grants( $agent_id );
		$rows   = array();

		foreach ( $inventory->grouped_descriptors() as $group ) {
			foreach ( $group['abilities'] as $descriptor ) {
				$name  = (string) $descriptor['name'];
				$level = (string) ( $grants[ $name ] ?? PermissionRepository::LEVEL_NONE );

				if ( ! $include_off && PermissionRepository::LEVEL_NONE === $level ) {
					continue;
				}

				$rows[] = array(
					'ability' => $name,
					'label'   => (string) $descriptor['label'],
					'section' => (string) $group['label'],
					'risk'    => (string) $descriptor['risk'],
					'level'   => self::LEVEL_NAMES[ $level ] ?? 'off',
				);
			}
		}

		return $rows;
	}

	/**
	 * How many tools an agent may use, by level, counted the way permissions_of() lists them.
	 *
	 * PermissionRepository::count_grants() also counts grants for tools that are
	 * not available now (a plugin switched off), so See all agents could report
	 * more than See an agent's permissions shows.
	 *
	 * @param int $agent_id Agent id.
	 * @return array{view_only: int, full: int}
	 */
	public static function counts( int $agent_id ): array {
		$counts = array(
			'view_only' => 0,
			'full'      => 0,
		);

		foreach ( self::permissions_of( $agent_id, false ) as $row ) {
			if ( isset( $counts[ $row['level'] ] ) ) {
				++$counts[ $row['level'] ];
			}
		}

		return $counts;
	}
}

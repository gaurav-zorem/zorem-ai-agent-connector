<?php
/**
 * The `ai-agent-os/request-permission-changes` ability.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Abilities\Agents;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Abilities\Support\Schema;
use AiAgentOs\Agents\Agent;
use AiAgentOs\Auth\AgentContext;
use AiAgentOs\Governance\AbilityInventory;
use AiAgentOs\Governance\PermissionDrafts;
use AiAgentOs\Governance\RiskClassifier;

/**
 * The agent asks for its own tools to change; a person decides.
 *
 * Nothing is applied. The request is saved as a draft (PermissionDrafts) and
 * a person reviews it on the agent's Permissions section in WP Admin, saving
 * the changes they tick or discarding them. The agent tools themselves can
 * never be requested. Like the other agent tools it is off until a person
 * turns it on.
 */
final class RequestPermissionChanges {

	/** Ability name. */
	public const NAME = 'ai-agent-os/request-permission-changes';

	/** Capabilities lent for the call: none, the code writes this plugin's own data. */
	public const CAPS = array();

	/** Most changes in one request. */
	private const MAX_CHANGES = 50;

	/**
	 * The registration arguments.
	 *
	 * @return array<string, mixed>
	 */
	public static function definition(): array {
		return array(
			'label'               => __( 'Request permission changes', 'zorem-ai-agent-connector' ),
			'description'         => __( 'Asks for your own tools to be turned off, "view_only" (you may read) or "full" (you may also change things). NOTHING changes now: the request is saved as a draft and a person reviews and saves it in WP Admin (review_url). Use the tool names from See an agent’s permissions (include_off: true). The agent tools themselves cannot be requested. Returns what is waiting for review and what was refused, with the reason.', 'zorem-ai-agent-connector' ),
			'category'            => 'ai-agent-os-agents',
			'input_schema'        => Schema::input(
				array(
					'changes' => array(
						'type'        => 'array',
						'minItems'    => 1,
						'maxItems'    => self::MAX_CHANGES,
						'description' => __( 'The changes to ask for, one per tool.', 'zorem-ai-agent-connector' ),
						'items'       => array(
							'type'                 => 'object',
							'additionalProperties' => false,
							'required'             => array( 'ability', 'level' ),
							'properties'           => array(
								'ability' => array(
									'type'        => 'string',
									'maxLength'   => 200,
									'description' => __( 'The tool’s name, for example "ai-agent-os/get-posts".', 'zorem-ai-agent-connector' ),
								),
								'level'   => array(
									'type' => 'string',
									'enum' => array_values( GetAgentPermissions::LEVEL_NAMES ),
								),
							),
						),
					),
				),
				array( 'changes' )
			),
			'output_schema'       => array(
				'type'       => 'object',
				'properties' => array(
					'saved'      => array(
						'type'        => 'boolean',
						'description' => 'Always false: a person must review the changes.',
					),
					'waiting'    => array(
						'type'  => 'array',
						'items' => GetAgentPermissions::waiting_schema(),
					),
					'refused'    => array(
						'type'  => 'array',
						'items' => array(
							'type'       => 'object',
							'properties' => array(
								'ability' => array( 'type' => 'string' ),
								'reason'  => array( 'type' => 'string' ),
							),
						),
					),
					'review_url' => array( 'type' => 'string' ),
					'next'       => array( 'type' => 'string' ),
				),
			),
			'permission_callback' => array( AgentManagementGuard::class, 'caller_allowed' ),
			'execute_callback'    => array( self::class, 'execute' ),
			'meta'                => Schema::meta( RiskClassifier::RISK_WRITE, self::CAPS ),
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

		$caller = AgentContext::get();

		// A person changes permissions on the Permissions section; this is for the agent to ask.
		if ( ! $caller instanceof Agent ) {
			return new \WP_Error(
				'ai_agent_os_agents_request_needs_agent',
				__( 'Only the agent asks for changes. Change its permissions on the Permissions section in WP Admin.', 'zorem-ai-agent-connector' ),
				array( 'status' => 400 )
			);
		}

		$input   = is_array( $input ) ? $input : array();
		$changes = is_array( $input['changes'] ?? null ) ? array_slice( $input['changes'], 0, self::MAX_CHANGES ) : array();

		if ( array() === $changes ) {
			return new \WP_Error(
				'ai_agent_os_agents_no_changes',
				__( 'Say which tools to change, each with a level: off, view_only or full.', 'zorem-ai-agent-connector' ),
				array( 'status' => 400 )
			);
		}

		/**
		 * Ability inventory.
		 *
		 * @var AbilityInventory $inventory
		 */
		$inventory = AgentManagementGuard::service( AbilityInventory::class );
		/**
		 * Permission drafts.
		 *
		 * @var PermissionDrafts $drafts
		 */
		$drafts = AgentManagementGuard::service( PermissionDrafts::class );

		$levels  = array_flip( GetAgentPermissions::LEVEL_NAMES );
		$clean   = array();
		$refusal = array();

		foreach ( $changes as $change ) {
			$name   = sanitize_text_field( (string) ( is_array( $change ) ? ( $change['ability'] ?? '' ) : '' ) );
			$level  = $levels[ (string) ( is_array( $change ) ? ( $change['level'] ?? '' ) : '' ) ] ?? null;
			$reason = self::refusal_for( $name, $level, $inventory );

			if ( null !== $reason ) {
				$refusal[] = array(
					'ability' => $name,
					'reason'  => $reason,
				);
				continue;
			}

			$clean[ $name ] = (string) $level;
		}

		$drafts->add( $clean, $refusal, $caller );

		$waiting = array_map( array( GetAgentPermissions::class, 'waiting_row' ), $drafts->describe() );

		return array(
			'saved'      => false,
			'waiting'    => $waiting,
			'refused'    => $refusal,
			'review_url' => admin_url( 'admin.php?page=ai-agent-os&tab=agent' ),
			'next'       => array() === $waiting
				? __( 'Nothing is waiting for review: every request was refused or asked for what you already have.', 'zorem-ai-agent-connector' )
				: __( 'Saved as a draft. Nothing has changed yet. A person must review and save these changes in WP Admin.', 'zorem-ai-agent-connector' ),
		);
	}

	/**
	 * Why one requested change is refused, or null when it may be asked for.
	 *
	 * @param string           $name      Ability name.
	 * @param string|null      $level     PermissionRepository level, or null when unknown.
	 * @param AbilityInventory $inventory Ability inventory.
	 */
	private static function refusal_for( string $name, ?string $level, AbilityInventory $inventory ): ?string {
		if ( null === $level ) {
			return __( 'The level must be off, view_only or full.', 'zorem-ai-agent-connector' );
		}

		// Only a person may give the agent tools; the agent may still ask for them to be turned off.
		if ( AgentManagementGuard::is_management_ability( $name ) && 'none' !== $level ) {
			return __( 'The agent tools can only be given by a person in WP Admin.', 'zorem-ai-agent-connector' );
		}

		if ( '' === $name || ! $inventory->has( $name ) || $inventory->is_hidden( $name ) ) {
			return __( 'There is no tool with that name. Use See an agent’s permissions with include_off: true for the names.', 'zorem-ai-agent-connector' );
		}

		return null;
	}
}

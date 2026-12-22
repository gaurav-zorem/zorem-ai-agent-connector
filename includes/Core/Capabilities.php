<?php
/**
 * The capability that manages this plugin.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Core;

defined( 'ABSPATH' ) || exit;

/**
 * `manage_agent_os`: who may configure the agent and knowledge.
 *
 * A custom capability rather than `manage_options`, so a store can hand agent
 * administration to a Shop Manager without handing over the whole site
 * (decision D-7). Granted to administrators on activation.
 *
 * The name is not private to this plugin: anything else that administers
 * the agent on the same site may use it too. Uninstalling therefore asks, through
 * `ai_agent_os_keep_manage_capability`, before taking it away, so removing one
 * plugin never locks administrators out of a screen that is still there.
 */
final class Capabilities {

	/**
	 * The capability name, which other plugins may share.
	 */
	public const MANAGE = 'manage_agent_os';

	/**
	 * Roles that receive the capability on activation.
	 *
	 * @var array<int, string>
	 */
	private const DEFAULT_ROLES = array( 'administrator' );

	/**
	 * Grant the capability to the default roles.
	 */
	public static function grant(): void {
		foreach ( self::DEFAULT_ROLES as $role_name ) {
			$role = get_role( $role_name );

			if ( $role instanceof \WP_Role && ! $role->has_cap( self::MANAGE ) ) {
				$role->add_cap( self::MANAGE );
			}
		}
	}

	/**
	 * Whether the current user sees agents that act for the administrator.
	 *
	 * Such an agent carries the administrator's authority. Only a site
	 * administrator may hand out access to one; staff given manage_agent_os
	 * do not, so delegating agent management never hands out the
	 * administrator's reach.
	 */
	public static function sees_admin_agents(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * Whether the current user may manage this agent as an administrator would.
	 *
	 * @param \AiAgentOs\Agents\Agent $agent The agent.
	 */
	public static function may_manage_agent( \AiAgentOs\Agents\Agent $agent ): bool {
		return \AiAgentOs\Agents\Agent::ACTS_FOR_ADMIN !== $agent->get_acts_for() || self::sees_admin_agents();
	}

	/**
	 * Whether the current user may take a credential for this agent.
	 *
	 * A token, a fresh MCP address, an approved sign-in or a reactivation all
	 * put a working key to the agent in someone's hands. An agent that acts
	 * for the administrator, sees customer details unmasked or may delete is
	 * only for an administrator: the three settings an administrator alone
	 * may change (AgentsController::SITE_FIELDS).
	 *
	 * @param \AiAgentOs\Agents\Agent $agent The agent.
	 */
	public static function may_take_credentials( \AiAgentOs\Agents\Agent $agent ): bool {
		if ( self::sees_admin_agents() ) {
			return true;
		}

		return self::may_manage_agent( $agent ) && $agent->masks_pii() && ! $agent->allows_destructive();
	}

	/**
	 * Remove the capability from every role.
	 */
	public static function revoke(): void {
		foreach ( wp_roles()->role_objects as $role ) {
			if ( $role->has_cap( self::MANAGE ) ) {
				$role->remove_cap( self::MANAGE );
			}
		}
	}
}

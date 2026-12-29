<?php
/**
 * Posts and pages reached through the tools for other content types.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Abilities\Support;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Abilities\Agents\AgentManagementGuard;
use AiAgentOs\Agents\Agent;
use AiAgentOs\Auth\AgentContext;
use AiAgentOs\Governance\PermissionResolver;

/**
 * Holds the "other content" tools to the permissions of Posts and Pages.
 *
 * The tools for other content types take any supported type, so without this
 * an agent whose Posts tools are Off could still read and edit posts through
 * them. Where a type has a tool of its own for the same thing, that tool must
 * be allowed too. Pages have no edit or delete tool of their own: those stay
 * with the tools for other content.
 */
final class OwnTools {

	/** List items. */
	public const LIST = 'list';

	/** Open one item. */
	public const READ = 'read';

	/** Create an item. */
	public const CREATE = 'create';

	/** Change an item. */
	public const UPDATE = 'update';

	/** Move an item to the trash. */
	public const DELETE = 'delete';

	/** Set an item's terms. */
	public const TERMS = 'terms';

	/**
	 * Post type => operation => the tool made for it.
	 *
	 * @var array<string, array<string, string>>
	 */
	private const TOOLS = array(
		'post' => array(
			self::LIST   => 'ai-agent-os/get-posts',
			self::READ   => 'ai-agent-os/get-post',
			self::CREATE => 'ai-agent-os/create-post',
			self::UPDATE => 'ai-agent-os/update-post',
			self::DELETE => 'ai-agent-os/delete-post',
			self::TERMS  => 'ai-agent-os/assign-post-terms',
		),
		'page' => array(
			self::LIST   => 'ai-agent-os/get-pages',
			self::READ   => 'ai-agent-os/get-page',
			self::CREATE => 'ai-agent-os/create-page',
		),
	);

	/**
	 * Why the agent may not do this to an item of this type, or null when it may.
	 *
	 * Without an agent (a person's own call) nothing is refused here.
	 *
	 * @param string $post_type Post type name.
	 * @param string $operation One of this class's constants.
	 */
	public static function refusal( string $post_type, string $operation ): ?\WP_Error {
		$tool  = self::TOOLS[ $post_type ][ $operation ] ?? null;
		$agent = AgentContext::get();

		if ( null === $tool || ! $agent instanceof Agent ) {
			return null;
		}

		/**
		 * Permission resolver.
		 *
		 * @var PermissionResolver $resolver
		 */
		$resolver = AgentManagementGuard::service( PermissionResolver::class );

		if ( $resolver->resolve_by_name( $agent, $tool )->is_allowed() ) {
			return null;
		}

		return new \WP_Error(
			'ai_agent_os_own_tool_off',
			sprintf(
				/* translators: 1: post type name ("post" or "page"), 2: tool name. */
				__( 'For the type "%1$s" the agent also needs the permission for %2$s, which is off. An administrator can allow it on the agent’s Permissions page.', 'zorem-ai-agent-connector' ),
				$post_type,
				$tool
			),
			array( 'status' => 403 )
		);
	}

	/**
	 * The same for an item given by its ID; null for an item that does not exist, which the tool answers itself.
	 *
	 * @param int    $id        Item ID.
	 * @param string $operation One of this class's constants.
	 */
	public static function refusal_for( int $id, string $operation ): ?\WP_Error {
		$type = $id > 0 ? get_post_type( $id ) : false;

		return is_string( $type ) ? self::refusal( $type, $operation ) : null;
	}
}

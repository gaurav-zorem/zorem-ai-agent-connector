<?php
/**
 * Who may read the Knowledgebase.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Knowledgebase;

use ZoremAgentBrain\V1\Scope\Reader;

defined( 'ABSPATH' ) || exit;

/**
 * The one rule that opens the Knowledgebase to a reader.
 *
 * Every Agents OS agent (`agent:…`) reads every published entry; what keeps an
 * agent out is its own permission for the knowledge tools. An assistant of the
 * shop (`exp:…`) and a WordPress user on somebody else's connection never read
 * it, and neither does an agent answering a visitor in the shop's own chat. It
 * is asked before any other knowledge rule, and no section or entry rule can
 * open it. Drafts never reach an agent (see Entries).
 */
final class ReaderAccess {

	/** The reader namespace that reads the Knowledgebase. */
	private const SPACE = 'agent:';

	/** The host's channel for an app connected to an agent. */
	private const CHANNEL_APP = 'mcp';

	/**
	 * Whether a reader may read the Knowledgebase in this request.
	 *
	 * @param Reader $reader The reader.
	 */
	public static function allows( Reader $reader ): bool {
		return 0 === strpos( $reader->ref(), self::SPACE ) && ! self::answers_a_visitor();
	}

	/**
	 * Whether the acting agent works for a person chatting on the site.
	 *
	 * AI Agent OS PRO can lend an agent to the shop's chat. The reader is then
	 * the same `agent:…`, but whoever types in the chat reads the answer, so
	 * the Knowledgebase stays closed. An app a person connected to the agent
	 * works as that person too, and is not a visitor: an administrator let
	 * that person in.
	 */
	private static function answers_a_visitor(): bool {
		$context = '\AiAgentOs\Auth\AgentContext';

		return is_callable( array( $context, 'as_person' ) )
			&& true === call_user_func( array( $context, 'as_person' ) )
			&& ! ( is_callable( array( $context, 'channel' ) ) && self::CHANNEL_APP === call_user_func( array( $context, 'channel' ) ) );
	}
}

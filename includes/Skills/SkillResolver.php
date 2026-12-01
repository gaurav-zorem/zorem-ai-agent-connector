<?php
/**
 * Which skills reach an agent, and how they are told to it.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Skills;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Agents\Agent;

/**
 * Decides which of an agent's skills are sent to its AI app, and writes them
 * into the MCP server's instructions.
 *
 * A skill reaches an agent when it is assigned to the agent and, if it names
 * tools, the agent can use at least one of them. A skill about refunds is
 * noise to an agent that cannot touch an order, so it is held back rather
 * than sent. That is the only use the tools list has: a skill never grants
 * or removes a tool.
 *
 * Whether the agent can use a tool is asked of the permission authority
 * through a callable, because the authority in turn asks this class whether
 * a skill may be read as a resource; a callable lets each be built without
 * the other.
 *
 * ## Why the instructions, and not only resources
 *
 * MCP clients differ in what they do with resources: some read them on their
 * own, Claude puts them in an attach menu, and ChatGPT ignores them. Every
 * client reads the server's instructions when it connects, so the skills go
 * there, each cut to `Skill::EXCERPT_LENGTH` characters. The full text of each
 * stays readable as a resource for the clients that use them.
 */
final class SkillResolver {

	/**
	 * Most characters all skills together may add to the instructions.
	 *
	 * Past this, the remaining skills are named with where to read them,
	 * rather than quoted, so a site with many skills does not flood the
	 * model's context on every connection.
	 */
	public const MAX_INSTRUCTIONS = 8000;

	/**
	 * Skill storage.
	 *
	 * @var SkillRepository
	 */
	private SkillRepository $skills;

	/**
	 * Whether an agent may use an ability: `function ( Agent $agent, string $ability ): bool`.
	 *
	 * @var callable
	 */
	private $can_use;

	/**
	 * Constructor.
	 *
	 * @param SkillRepository $skills  Skill storage.
	 * @param callable        $can_use Whether an agent may use an ability.
	 */
	public function __construct( SkillRepository $skills, callable $can_use ) {
		$this->skills  = $skills;
		$this->can_use = $can_use;
	}

	/**
	 * The skills sent to an agent, in the order they were assigned.
	 *
	 * Where this plugin keeps a limited number of skills, only that many of
	 * the agent's skills count, the oldest assigned first. The rest stay on
	 * the agent (another plugin sharing this data may serve them) but are not
	 * sent from here.
	 *
	 * @param Agent $agent The agent.
	 * @return array<int, Skill>
	 */
	public function served( Agent $agent ): array {
		if ( ! $agent->is_active() ) {
			return array();
		}

		$assigned = $this->skills->assigned( $agent );

		if ( 0 !== SkillRepository::LIMIT ) {
			$assigned = array_slice( $assigned, 0, SkillRepository::LIMIT );
		}

		return array_values(
			array_filter(
				$assigned,
				fn ( Skill $skill ): bool => null === $this->held_back( $agent, $skill )
			)
		);
	}

	/**
	 * Whether one skill is sent to an agent.
	 *
	 * @param Agent $agent    The agent.
	 * @param int   $skill_id Skill id.
	 */
	public function is_served( Agent $agent, int $skill_id ): bool {
		foreach ( $this->served( $agent ) as $skill ) {
			if ( $skill->get_id() === $skill_id ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * Why an assigned skill is not sent to an agent, or null when it is.
	 *
	 * `tools`: it names tools and the agent can use none of them.
	 * `limit`: this plugin keeps fewer skills than the agent has.
	 *
	 * @param Agent $agent The agent.
	 * @param Skill $skill The skill.
	 */
	public function held_back( Agent $agent, Skill $skill ): ?string {
		if ( 0 !== SkillRepository::LIMIT ) {
			$counted = array_slice( $this->skills->assigned_ids( $agent ), 0, SkillRepository::LIMIT );

			if ( in_array( $skill->get_id(), $this->skills->assigned_ids( $agent ), true ) && ! in_array( $skill->get_id(), $counted, true ) ) {
				return 'limit';
			}
		}

		$abilities = $skill->get_abilities();

		if ( array() === $abilities ) {
			return null;
		}

		foreach ( $abilities as $ability ) {
			if ( (bool) call_user_func( $this->can_use, $agent, $ability ) ) {
				return null;
			}
		}

		return 'tools';
	}

	/**
	 * The skills, written for the MCP server's instructions. Empty when the agent has none.
	 *
	 * @param Agent $agent The agent.
	 */
	public function instructions( Agent $agent ): string {
		$skills = $this->served( $agent );

		if ( array() === $skills ) {
			return '';
		}

		$parts  = array( __( 'Skills: instructions from the site owner. Follow them whenever they apply.', 'zorem-ai-agent-connector' ) );
		$used   = 0;
		$listed = array();

		foreach ( $skills as $skill ) {
			$excerpt = $skill->excerpt();

			if ( $used + mb_strlen( $excerpt ) > self::MAX_INSTRUCTIONS ) {
				$listed[] = $skill;
				continue;
			}

			$used += mb_strlen( $excerpt );
			$part  = '## ' . $skill->get_title() . "\n\n" . $excerpt;

			if ( $skill->is_truncated() ) {
				$part .= "\n\n" . sprintf(
					/* translators: %s: resource address. */
					__( '(Shortened. The full skill is the resource %s.)', 'zorem-ai-agent-connector' ),
					self::resource_uri( $skill->get_id() )
				);
			}

			$parts[] = $part;
		}

		if ( array() !== $listed ) {
			$lines = array( __( 'More skills, to read as resources when they apply:', 'zorem-ai-agent-connector' ) );

			foreach ( $listed as $skill ) {
				$about   = '' !== $skill->get_description() ? ' — ' . $skill->get_description() : '';
				$lines[] = '- ' . $skill->get_title() . $about . ' (' . self::resource_uri( $skill->get_id() ) . ')';
			}

			$parts[] = implode( "\n", $lines );
		}

		return implode( "\n\n", $parts );
	}

	/**
	 * A skill's resource address.
	 *
	 * @param int $skill_id Skill id.
	 */
	public static function resource_uri( int $skill_id ): string {
		// phpcs:ignore WordPress.WP.CapitalPDangit.MisspelledInText -- URI scheme, lowercase by convention.
		return 'wordpress://ai-agent-os/skills/' . $skill_id;
	}
}

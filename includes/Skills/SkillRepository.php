<?php
/**
 * Where skills are kept, and which agents have them.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Skills;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Agents\AgentRepository;

/**
 * Stores skills in one option and each agent's skills in its meta.
 *
 * An option rather than a table: AI Agent OS PRO and Zorem Agents OS
 * share their data and one recorded schema version, and a table added by one
 * plugin is at the mercy of the other's upgrade routine when a site switches
 * between them (the Activity Log lost its history that way). An option is
 * shared by both with no schema at all. Skills are few and written by hand,
 * so one option holds them comfortably.
 *
 * The meta key is new (`skill_ids`). Agents made from a profile carry an
 * older `skill_slugs` list that pointed at the retired Skills feature; it is
 * left alone, so creating a skill never assigns itself to agents by name.
 */
final class SkillRepository {

	/** Option holding every skill, by id. */
	public const OPTION = 'ai_agent_os_skills';

	/** Option held while a new skill is saved, so two saves at once cannot pass the limit together. */
	public const LOCK_OPTION = 'ai_agent_os_skills_lock';

	/** Seconds after which a lock left by a failed request is ignored. */
	private const LOCK_TTL = 30;

	/** Agent meta key: the ids of the skills the agent has, in the order they were assigned. */
	public const META = 'skill_ids';

	/**
	 * Most skills this plugin keeps. 0: no limit.
	 *
	 * Zorem Agents OS keeps one; AI Agent OS PRO has no limit. A site
	 * that comes here from PRO keeps every skill it wrote: they can be edited
	 * and deleted, no new one can be written while there are this many, and
	 * the agent is sent only its first (see `SkillResolver::served()`).
	 */
	public const LIMIT = 1;

	/**
	 * Agent storage.
	 *
	 * @var AgentRepository
	 */
	private AgentRepository $agents;

	/**
	 * Constructor.
	 *
	 * @param AgentRepository $agents Agent storage.
	 */
	public function __construct( AgentRepository $agents ) {
		$this->agents = $agents;
	}

	/**
	 * Every skill this plugin shows, oldest first.
	 *
	 * Where this plugin keeps a limited number of skills, only the oldest that
	 * many are shown. A site that ran AI Agent OS PRO may hold more: those
	 * stay saved, untouched, so PRO shows them all again (and the one written
	 * here with them) when it is reactivated.
	 *
	 * @return array<int, Skill> By id.
	 */
	public function all(): array {
		$skills = array();
		$stored = $this->stored();

		foreach ( $this->shown_ids( $stored ) as $id ) {
			$skills[ $id ] = new Skill( $stored[ $id ] );
		}

		return $skills;
	}

	/**
	 * How many saved skills this plugin does not show (written in AI Agent OS PRO).
	 */
	public function kept(): int {
		$stored = $this->stored();

		return count( $stored ) - count( $this->shown_ids( $stored ) );
	}

	/**
	 * One skill, if this plugin shows it.
	 *
	 * @param int $id Skill id.
	 */
	public function find( int $id ): ?Skill {
		$stored = $this->stored();

		return $this->is_shown( $id, $stored ) ? new Skill( $stored[ $id ] ) : null;
	}

	/**
	 * How many skills there are.
	 */
	public function count(): int {
		return count( $this->stored() );
	}

	/**
	 * Most skills this plugin keeps; 0 for no limit.
	 */
	public function limit(): int {
		return self::LIMIT;
	}

	/**
	 * Whether another skill may be written.
	 */
	public function can_add(): bool {
		return 0 === self::LIMIT || $this->count() < self::LIMIT;
	}

	/**
	 * Write a new skill.
	 *
	 * @param array<string, mixed> $data Title, description, content, abilities.
	 * @return Skill|\WP_Error
	 */
	public function create( array $data ) {
		if ( ! $this->can_add() ) {
			return $this->limit_error();
		}

		$clean = $this->clean( $data );

		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		// Two saves at once must not both pass the limit check.
		if ( ! $this->lock() ) {
			return new \WP_Error( 'ai_agent_os_skill_busy', __( 'Another skill is being saved. Try again in a moment.', 'zorem-ai-agent-connector' ), array( 'status' => 409 ) );
		}

		try {
			wp_cache_delete( self::OPTION, 'options' );

			if ( ! $this->can_add() ) {
				return $this->limit_error();
			}

			return $this->insert( $clean );
		} finally {
			delete_option( self::LOCK_OPTION );
		}
	}

	/**
	 * Store a new, already cleaned skill.
	 *
	 * @param array<string, mixed> $clean Cleaned title, description, content, abilities.
	 */
	private function insert( array $clean ): Skill {
		$stored = $this->stored();
		$id     = array() === $stored ? 1 : max( array_map( 'intval', array_keys( $stored ) ) ) + 1;
		$now    = current_time( 'mysql', true );

		$stored[ $id ] = array_merge(
			$clean,
			array(
				'id'         => $id,
				'created_at' => $now,
				'updated_at' => $now,
			)
		);

		$this->save( $stored );

		return new Skill( $stored[ $id ] );
	}

	/**
	 * Change a skill.
	 *
	 * @param int                  $id   Skill id.
	 * @param array<string, mixed> $data Title, description, content, abilities.
	 * @return Skill|\WP_Error
	 */
	public function update( int $id, array $data ) {
		$stored = $this->stored();

		if ( ! $this->is_shown( $id, $stored ) ) {
			return $this->not_found();
		}

		$clean = $this->clean( array_merge( $stored[ $id ], $data ) );

		if ( is_wp_error( $clean ) ) {
			return $clean;
		}

		$stored[ $id ] = array_merge(
			$stored[ $id ],
			$clean,
			array(
				'id'         => $id,
				'updated_at' => current_time( 'mysql', true ),
			)
		);

		$this->save( $stored );

		return new Skill( $stored[ $id ] );
	}

	/**
	 * Delete a skill, and take it off every agent that had it.
	 *
	 * @param int $id Skill id.
	 * @return true|\WP_Error
	 */
	public function delete( int $id ) {
		$stored = $this->stored();

		if ( ! $this->is_shown( $id, $stored ) ) {
			return $this->not_found();
		}

		unset( $stored[ $id ] );
		$this->save( $stored );

		foreach ( $this->agents_with( $id ) as $agent ) {
			$this->assign(
				$agent,
				array_values( array_diff( $this->assigned_ids( $agent ), array( $id ) ) )
			);
		}

		return true;
	}

	/**
	 * The ids of the skills an agent has, in the order they were assigned.
	 *
	 * Ids of skills since deleted, and of skills this plugin does not show,
	 * are left out.
	 *
	 * @param Agent $agent The agent.
	 * @return array<int, int>
	 */
	public function assigned_ids( Agent $agent ): array {
		$stored = $this->stored();

		return array_values(
			array_filter(
				$this->saved_assigned_ids( $agent, $stored ),
				fn ( int $id ): bool => $this->is_shown( $id, $stored )
			)
		);
	}

	/**
	 * Every saved skill id on an agent, shown here or not, in order.
	 *
	 * @param Agent                            $agent  The agent.
	 * @param array<int, array<string, mixed>> $stored Skills by id.
	 * @return array<int, int>
	 */
	private function saved_assigned_ids( Agent $agent, array $stored ): array {
		$ids = array();

		foreach ( (array) $agent->meta( self::META, array() ) as $id ) {
			$id = (int) $id;

			if ( isset( $stored[ $id ] ) && ! in_array( $id, $ids, true ) ) {
				$ids[] = $id;
			}
		}

		return $ids;
	}

	/**
	 * The skills an agent has, in the order they were assigned.
	 *
	 * @param Agent $agent The agent.
	 * @return array<int, Skill>
	 */
	public function assigned( Agent $agent ): array {
		$skills = array();

		foreach ( $this->assigned_ids( $agent ) as $id ) {
			$skill = $this->find( $id );

			if ( $skill instanceof Skill ) {
				$skills[] = $skill;
			}
		}

		return $skills;
	}

	/**
	 * Set which skills an agent has.
	 *
	 * Skills already assigned keep their place; new ones are added after them,
	 * so "the oldest assigned" stays stable for a plugin with a limit.
	 *
	 * @param Agent           $agent The agent.
	 * @param array<int, int> $ids   Skill ids.
	 * @return true|\WP_Error
	 */
	public function assign( Agent $agent, array $ids ) {
		$stored = $this->stored();
		$wanted = array();

		foreach ( $ids as $id ) {
			$id = (int) $id;

			if ( ! $this->is_shown( $id, $stored ) ) {
				return $this->not_found();
			}

			if ( ! in_array( $id, $wanted, true ) ) {
				$wanted[] = $id;
			}
		}

		$current = $this->assigned_ids( $agent );
		$ordered = array_values( array_merge( array_intersect( $current, $wanted ), array_diff( $wanted, $current ) ) );

		if ( 0 !== self::LIMIT && count( $ordered ) > self::LIMIT ) {
			return $this->limit_error();
		}

		/*
		 * Skills this plugin does not show stay on the agent where they were,
		 * so AI Agent OS PRO finds its assignments as it left them.
		 */
		$kept = array();

		foreach ( $this->saved_assigned_ids( $agent, $stored ) as $id ) {
			if ( ! $this->is_shown( $id, $stored ) ) {
				$kept[] = $id;
			}
		}

		$ordered = array_values( array_merge( $kept, $ordered ) );

		$this->agents->update_meta( array( self::META => $ordered ) );
		$this->agents->flush_cache();

		return true;
	}

	/**
	 * Every agent that has a skill: the site's agent, or none.
	 *
	 * @param int $id Skill id.
	 * @return array<int, Agent>
	 */
	public function agents_with( int $id ): array {
		$agent = $this->agents->get();

		if ( ! $agent instanceof Agent || ! in_array( $id, array_map( 'intval', (array) $agent->meta( self::META, array() ) ), true ) ) {
			return array();
		}

		return array( $agent );
	}

	/**
	 * Check and tidy a skill's fields.
	 *
	 * @param array<string, mixed> $data Raw fields.
	 * @return array<string, mixed>|\WP_Error
	 */
	private function clean( array $data ) {
		$title       = trim( sanitize_text_field( (string) ( $data['title'] ?? '' ) ) );
		$description = trim( sanitize_text_field( (string) ( $data['description'] ?? '' ) ) );
		$content     = trim( str_replace( "\r\n", "\n", wp_check_invalid_utf8( (string) ( $data['content'] ?? '' ) ) ) );
		$abilities   = array();

		foreach ( (array) ( $data['abilities'] ?? array() ) as $name ) {
			$name = trim( (string) $name );

			// Ability names are "namespace/name": lowercase letters, digits, dashes and one slash.
			if ( 1 === preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $name ) && ! in_array( $name, $abilities, true ) ) {
				$abilities[] = $name;
			}
		}

		if ( '' === $title ) {
			return new \WP_Error( 'ai_agent_os_skill_title', __( 'Give the skill a title.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		if ( '' === $content ) {
			return new \WP_Error( 'ai_agent_os_skill_content', __( 'Write the instructions for the skill.', 'zorem-ai-agent-connector' ), array( 'status' => 400 ) );
		}

		if ( mb_strlen( $content ) > Skill::MAX_CONTENT ) {
			return new \WP_Error(
				'ai_agent_os_skill_too_long',
				sprintf(
					/* translators: %s: most characters allowed. */
					__( 'The instructions are too long. Keep them under %s characters.', 'zorem-ai-agent-connector' ),
					number_format_i18n( Skill::MAX_CONTENT )
				),
				array( 'status' => 400 )
			);
		}

		return array(
			'title'       => mb_substr( $title, 0, Skill::MAX_TITLE ),
			'description' => mb_substr( $description, 0, Skill::MAX_DESCRIPTION ),
			'content'     => $content,
			'abilities'   => $abilities,
		);
	}

	/**
	 * The stored skills, by id.
	 *
	 * Read fresh each time: the option is small, and a cached copy is how a
	 * write ends up built on a stale list.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	private function stored(): array {
		$stored = get_option( self::OPTION, array() );
		$clean  = array();

		foreach ( is_array( $stored ) ? $stored : array() as $id => $data ) {
			if ( (int) $id > 0 && is_array( $data ) ) {
				$clean[ (int) $id ] = $data;
			}
		}

		return $clean;
	}

	/**
	 * The ids this plugin shows: every skill, or the oldest LIMIT of them.
	 *
	 * @param array<int, array<string, mixed>> $stored Skills by id.
	 * @return array<int, int>
	 */
	private function shown_ids( array $stored ): array {
		$ids = array_map( 'intval', array_keys( $stored ) );
		sort( $ids );

		return 0 === self::LIMIT ? $ids : array_slice( $ids, 0, self::LIMIT );
	}

	/**
	 * Whether this plugin shows a skill.
	 *
	 * @param int                              $id     Skill id.
	 * @param array<int, array<string, mixed>> $stored Skills by id.
	 */
	private function is_shown( int $id, array $stored ): bool {
		return isset( $stored[ $id ] ) && in_array( $id, $this->shown_ids( $stored ), true );
	}

	/**
	 * Take the save lock, or false while another save holds it.
	 *
	 * One add_option() is one INSERT on a unique key, so only one request gets it.
	 * A lock older than LOCK_TTL was left by a request that died, and is taken over.
	 */
	private function lock(): bool {
		if ( add_option( self::LOCK_OPTION, time(), '', false ) ) {
			return true;
		}

		wp_cache_delete( self::LOCK_OPTION, 'options' );

		if ( (int) get_option( self::LOCK_OPTION, 0 ) >= time() - self::LOCK_TTL ) {
			return false;
		}

		delete_option( self::LOCK_OPTION );

		return add_option( self::LOCK_OPTION, time(), '', false );
	}

	/**
	 * Write the skills.
	 *
	 * @param array<int, array<string, mixed>> $stored Skills by id.
	 */
	private function save( array $stored ): void {
		update_option( self::OPTION, $stored, false );
	}

	/**
	 * The error for a skill that does not exist.
	 */
	private function not_found(): \WP_Error {
		return new \WP_Error( 'ai_agent_os_skill_not_found', __( 'That skill no longer exists. Reload the page.', 'zorem-ai-agent-connector' ), array( 'status' => 404 ) );
	}

	/**
	 * The error for going over the limit.
	 */
	private function limit_error(): \WP_Error {
		return new \WP_Error(
			'ai_agent_os_skill_limit',
			sprintf(
				/* translators: %d: most skills allowed. */
				_n( 'Zorem Agents OS keeps %d skill. Edit or delete it, or upgrade to Zorem Agents OS Pro for unlimited skills.', 'Zorem Agents OS keeps %d skills. Edit or delete one, or upgrade to Zorem Agents OS Pro for unlimited skills.', self::LIMIT, 'zorem-ai-agent-connector' ),
				self::LIMIT
			),
			array( 'status' => 400 )
		);
	}
}

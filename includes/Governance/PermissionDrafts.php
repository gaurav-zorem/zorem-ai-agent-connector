<?php
/**
 * Permission changes the agent asked for, waiting for a person.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Governance;

defined( 'ABSPATH' ) || exit;

use AiAgentOs\Agents\Agent;
use AiAgentOs\Agents\AgentRepository;

/**
 * Holds the permission changes the agent requested over MCP until a person saves them.
 *
 * The agent's "Request permission changes" tool never writes grants. It
 * records the request here, on the agent, and nothing about what the agent
 * may do changes: every check reads PermissionRepository, which a draft never
 * touches. A person then reviews the request on the agent's Permissions
 * section and saves the changes they tick, or discards it.
 *
 * A newer request for the same tool replaces the older one, other tools are
 * added. Each change remembers the level it was asked to change from, so a
 * change made meanwhile shows as a conflict instead of being silently undone.
 * Requests older than MAX_AGE are dropped. Same rules as AI Agent OS PRO,
 * which manages many agents; this plugin has one.
 */
final class PermissionDrafts {

	/** Agent meta key holding the draft. */
	public const META = 'permission_draft';

	/** How long a request waits before it is dropped, in seconds. */
	public const MAX_AGE = 30 * DAY_IN_SECONDS;

	/**
	 * Agent storage.
	 *
	 * @var AgentRepository
	 */
	private AgentRepository $agents;

	/**
	 * Grants.
	 *
	 * @var PermissionRepository
	 */
	private PermissionRepository $permissions;

	/**
	 * Ability registry access.
	 *
	 * @var AbilityInventory
	 */
	private AbilityInventory $inventory;

	/**
	 * Who may grant what.
	 *
	 * @var GrantAuthority
	 */
	private GrantAuthority $authority;

	/**
	 * Constructor.
	 *
	 * @param AgentRepository      $agents      Agent storage.
	 * @param PermissionRepository $permissions Grants.
	 * @param AbilityInventory     $inventory   Ability registry access.
	 * @param GrantAuthority       $authority   Who may grant what.
	 */
	public function __construct( AgentRepository $agents, PermissionRepository $permissions, AbilityInventory $inventory, GrantAuthority $authority ) {
		$this->agents      = $agents;
		$this->permissions = $permissions;
		$this->inventory   = $inventory;
		$this->authority   = $authority;
	}

	/**
	 * The agent's draft: changes that may be saved, and requests that were refused.
	 *
	 * Expired requests are left out. Read through the agent repository's
	 * per-request cache, which every write clears; save() reads fresh from
	 * storage before it decides anything.
	 *
	 * @return array{changes: array<string, array<string, mixed>>, refused: array<string, array<string, mixed>>}
	 */
	public function get(): array {
		$agent  = $this->agents->get();
		$stored = $agent instanceof Agent ? (array) $agent->meta( self::META, array() ) : array();
		$cutoff = time() - self::MAX_AGE;
		$draft  = array(
			'changes' => array(),
			'refused' => array(),
		);

		foreach ( array( 'changes', 'refused' ) as $part ) {
			foreach ( (array) ( $stored[ $part ] ?? array() ) as $name => $entry ) {
				if ( is_array( $entry ) && (int) ( $entry['at'] ?? 0 ) >= $cutoff ) {
					$draft[ $part ][ (string) $name ] = $entry;
				}
			}
		}

		return $draft;
	}

	/**
	 * Whether changes are waiting.
	 */
	public function has(): bool {
		return array() !== $this->get()['changes'];
	}

	/**
	 * Record what the agent asked to change.
	 *
	 * @param array<string, string>             $levels    Ability => requested level, already checked.
	 * @param array<int, array<string, string>> $refusals  Requests refused, each ability and reason.
	 * @param Agent                             $requester The agent that asked.
	 * @return array{changes: array<string, array<string, mixed>>, refused: array<string, array<string, mixed>>}
	 */
	public function add( array $levels, array $refusals, Agent $requester ): array {
		$this->agents->flush_cache();

		$draft   = $this->get();
		$current = $this->permissions->get_grants( $requester->get_id() );
		$by      = array(
			'by_name' => $requester->get_name(),
			'at'      => time(),
		);

		foreach ( $levels as $name => $level ) {
			$name = (string) $name;
			$from = (string) ( $current[ $name ] ?? PermissionRepository::LEVEL_NONE );

			unset( $draft['refused'][ $name ] );

			// Asking for what it already has: nothing to review.
			if ( $from === $level ) {
				unset( $draft['changes'][ $name ] );
				continue;
			}

			$draft['changes'][ $name ] = array(
				'to'   => (string) $level,
				'from' => $from,
			) + $by;
		}

		foreach ( $refusals as $refusal ) {
			$name = (string) ( $refusal['ability'] ?? '' );

			if ( '' === $name ) {
				continue;
			}

			unset( $draft['changes'][ $name ] );

			$draft['refused'][ $name ] = array(
				'reason' => (string) ( $refusal['reason'] ?? '' ),
			) + $by;
		}

		$this->store( $draft );

		return $draft;
	}

	/**
	 * Save the chosen changes, checked again against the person saving.
	 *
	 * Unchosen changes stay in the draft for later. A change is saved only if
	 * the tool still exists and the person may grant it themselves; a skipped
	 * one stays, so an administrator can still save it.
	 *
	 * Each choice carries the level the person was shown, as
	 * `<ability>:<level>` (an ability name never holds a colon). The agent can
	 * replace its request at any moment, so a change is saved only while the
	 * stored request still asks for that level; otherwise it is skipped and
	 * stays for a fresh review. A choice without a level is skipped the same way.
	 *
	 * @param array<int, string> $abilities Changes to save, each `<ability>:<level shown>`.
	 * @param int                $user_id   The person saving.
	 * @return array{applied: array<string, string>, skipped: array<string, string>}
	 */
	public function save( array $abilities, int $user_id ): array {
		// Decide on the request as stored now, not as cached earlier in this request.
		$this->agents->flush_cache();

		$agent = $this->agents->get();

		if ( ! $agent instanceof Agent ) {
			return array(
				'applied' => array(),
				'skipped' => array(),
			);
		}

		$draft   = $this->get();
		$clean   = array();
		$skipped = array();

		foreach ( array_unique( array_map( 'strval', $abilities ) ) as $choice ) {
			$parts  = explode( ':', $choice, 2 );
			$name   = $parts[0];
			$shown  = $parts[1] ?? '';
			$change = $draft['changes'][ $name ] ?? null;

			if ( ! is_array( $change ) ) {
				continue;
			}

			$level = (string) $change['to'];

			if ( $shown !== $level ) {
				$skipped[ $name ] = __( 'The agent changed this request after the page was opened. Review it again before saving.', 'zorem-ai-agent-connector' );
			} elseif ( ! in_array( $level, PermissionRepository::levels(), true ) || ! $this->inventory->has( $name ) || $this->inventory->is_hidden( $name ) ) {
				$skipped[ $name ] = __( 'That tool no longer exists on this site.', 'zorem-ai-agent-connector' );
			} elseif ( ! $this->authority->may_grant( $name, $level, $user_id ) ) {
				$skipped[ $name ] = __( 'It needs WordPress capabilities you do not have. An administrator can save it.', 'zorem-ai-agent-connector' );
			} else {
				$clean[ $name ] = $level;
				unset( $draft['changes'][ $name ] );
			}
		}

		if ( array() !== $clean ) {
			$this->permissions->set_grants( $agent->get_id(), $clean, $user_id );
		}

		if ( array() === $draft['changes'] ) {
			$draft['refused'] = array();
		}

		$this->store( $draft );

		return array(
			'applied' => $clean,
			'skipped' => $skipped,
		);
	}

	/**
	 * Throw away the draft.
	 *
	 * @return int How many changes were dropped.
	 */
	public function discard(): int {
		$dropped = count( $this->get()['changes'] );

		$this->store(
			array(
				'changes' => array(),
				'refused' => array(),
			)
		);

		return $dropped;
	}

	/**
	 * Each waiting change described for screens and the agent tools.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function describe(): array {
		$agent = $this->agents->get();

		if ( ! $agent instanceof Agent ) {
			return array();
		}

		$draft       = $this->get();
		$current     = $this->permissions->get_grants( $agent->get_id() );
		$descriptors = $this->inventory->descriptors();
		$sections    = array();
		$rows        = array();

		foreach ( $this->inventory->grouped_descriptors() as $group ) {
			foreach ( $group['abilities'] as $descriptor ) {
				$sections[ (string) $descriptor['name'] ] = (string) $group['label'];
			}
		}

		foreach ( $draft['changes'] as $name => $change ) {
			$now    = (string) ( $current[ $name ] ?? PermissionRepository::LEVEL_NONE );
			$rows[] = array(
				'ability'      => (string) $name,
				'label'        => (string) ( $descriptors[ $name ]['label'] ?? $name ),
				'section'      => $sections[ $name ] ?? '',
				'risk'         => (string) ( $descriptors[ $name ]['risk'] ?? '' ),
				'from'         => (string) $change['from'],
				'to'           => (string) $change['to'],
				'now'          => $now,
				'conflict'     => $now !== (string) $change['from'],
				'requested_by' => (string) ( $change['by_name'] ?? '' ),
				'requested_at' => (int) ( $change['at'] ?? 0 ),
			);
		}

		return $rows;
	}

	/**
	 * Write the draft back to the agent.
	 *
	 * @param array<string, mixed> $draft The draft.
	 */
	private function store( array $draft ): void {
		$this->agents->update_meta( array( self::META => $draft ) );
	}
}

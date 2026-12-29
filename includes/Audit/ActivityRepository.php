<?php
/**
 * Reads, clears and expires the Activity Log.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Audit;

use AiAgentOs\Core\Cron;
use AiAgentOs\Core\Installer;

defined( 'ABSPATH' ) || exit;

/**
 * Reads, clears and expires the rows this plugin wrote.
 *
 * Every query names ActivityRecorder::SOURCE. The table is shared with Agents
 * OS PRO, which keeps up to a year: while PRO is switched off its history is
 * neither shown nor deleted here, and is there again when PRO comes back.
 */
final class ActivityRepository {

	/** How long an entry is kept, in days. */
	public const DAYS = 7;

	/** Entries on one page. */
	public const PER_PAGE = 25;

	/** The filter's choices => the outcome each shows. */
	public const FILTERS = array(
		'all'     => '',
		'done'    => ActivityRecorder::OUTCOME_DONE,
		'refused' => ActivityRecorder::OUTCOME_REFUSED,
		'failed'  => ActivityRecorder::OUTCOME_FAILED,
	);

	/** Rows deleted per statement, so a busy table is not held for long. */
	private const BATCH_SIZE = 1000;

	/** Most statements in one clean-up run. */
	private const MAX_BATCHES = 50;

	/**
	 * Hook the daily clean-up.
	 */
	public function register(): void {
		add_action( Cron::PRUNE_EVENT, array( $this, 'prune' ) );
	}

	/**
	 * One page of entries from the last seven days, newest first.
	 *
	 * @param string $filter One of the FILTERS keys; anything else shows all.
	 * @param int    $page   Page number, from 1.
	 * @return array{rows: array<int, array<string, mixed>>, more: bool}
	 */
	public function page( string $filter, int $page ): array {
		global $wpdb;

		$outcome = self::FILTERS[ $filter ] ?? '';
		$since   = self::cutoff();
		$offset  = ( max( 1, $page ) - 1 ) * self::PER_PAGE;
		$table   = Installer::table( Installer::TABLE_AUDIT );

		// One more than a page, to know whether there is another.
		$limit = self::PER_PAGE + 1;

		$suppressed = $wpdb->suppress_errors( true );

		// phpcs:disable WordPress.DB.DirectDatabaseQuery -- This plugin's own table; a log is never cached.
		if ( '' === $outcome ) {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE source_plugin = %s AND created_at >= %s ORDER BY id DESC LIMIT %d OFFSET %d', $table, ActivityRecorder::SOURCE, $since, $limit, $offset ), ARRAY_A );
		} else {
			$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM %i WHERE source_plugin = %s AND outcome = %s AND created_at >= %s ORDER BY id DESC LIMIT %d OFFSET %d', $table, ActivityRecorder::SOURCE, $outcome, $since, $limit, $offset ), ARRAY_A );
		}
		// phpcs:enable

		$wpdb->suppress_errors( $suppressed );

		$rows = is_array( $rows ) ? $rows : array();

		return array(
			'rows' => array_slice( $rows, 0, self::PER_PAGE ),
			'more' => count( $rows ) > self::PER_PAGE,
		);
	}

	/**
	 * Whether there is anything to show or clear.
	 */
	public function has_entries(): bool {
		return array() !== $this->page( 'all', 1 )['rows'];
	}

	/**
	 * Delete every entry this plugin wrote.
	 *
	 * @return bool False when the database refused.
	 */
	public function clear(): bool {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- This plugin's own table.
		return false !== $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE source_plugin = %s', Installer::table( Installer::TABLE_AUDIT ), ActivityRecorder::SOURCE ) );
	}

	/**
	 * Delete the entries older than seven days. Runs daily, also while the log is off.
	 *
	 * @return int Rows deleted.
	 */
	public function prune(): int {
		global $wpdb;

		$table      = Installer::table( Installer::TABLE_AUDIT );
		$since      = self::cutoff();
		$total      = 0;
		$suppressed = $wpdb->suppress_errors( true );

		for ( $batch = 0; $batch < self::MAX_BATCHES; $batch++ ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- Batched delete on this plugin's own table.
			$deleted = (int) $wpdb->query( $wpdb->prepare( 'DELETE FROM %i WHERE source_plugin = %s AND created_at < %s LIMIT %d', $table, ActivityRecorder::SOURCE, $since, self::BATCH_SIZE ) );
			$total  += $deleted;

			if ( $deleted < self::BATCH_SIZE ) {
				break;
			}
		}

		$wpdb->suppress_errors( $suppressed );

		// More left than one run may delete: go on in a few minutes, not tomorrow.
		if ( self::BATCH_SIZE * self::MAX_BATCHES === $total ) {
			wp_schedule_single_event( time() + 5 * MINUTE_IN_SECONDS, Cron::PRUNE_EVENT );
		}

		return $total;
	}

	/**
	 * The oldest moment still shown and kept, UTC.
	 */
	private static function cutoff(): string {
		return gmdate( 'Y-m-d H:i:s', time() - self::DAYS * DAY_IN_SECONDS );
	}
}

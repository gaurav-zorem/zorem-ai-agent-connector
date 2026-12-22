<?php
/**
 * Permission changes an agent requested, waiting for review.
 *
 * Shown above the permission matrix on the agent's Permissions section when
 * the agent asked, over MCP, for its own tools to change.
 * Nothing in it is in effect. Each change has a checkbox; a change whose
 * permission was changed by someone since the request is unticked and marked,
 * so an old request does not quietly undo a newer edit. "Save selected
 * changes" saves the ticked ones (checked again against the person saving);
 * "Discard all" drops the request.
 *
 * @package AiAgentOs
 *
 * @var \AiAgentOs\Agents\Agent           $ai_agent_os_agent       The agent.
 * @var array<int, array<string, mixed>> $ai_agent_os_draft_rows  PermissionDrafts::describe() rows.
 * @var array<string, array<string, mixed>> $ai_agent_os_draft_refused Refused requests, ability => entry.
 */

defined( 'ABSPATH' ) || exit;

if ( empty( $ai_agent_os_draft_rows ) ) {
	return;
}

$ai_agent_os_level_words = array(
	'none'  => __( 'Off', 'zorem-ai-agent-connector' ),
	'read'  => __( 'View', 'zorem-ai-agent-connector' ),
	'write' => __( 'Full', 'zorem-ai-agent-connector' ),
);

$ai_agent_os_requesters = array_values( array_unique( array_filter( array_map( static fn ( array $r ): string => (string) $r['requested_by'], $ai_agent_os_draft_rows ) ) ) );
$ai_agent_os_latest     = max( array_map( static fn ( array $r ): int => (int) $r['requested_at'], $ai_agent_os_draft_rows ) );
$ai_agent_os_count      = count( $ai_agent_os_draft_rows );

// One title per number of changes left, so the script can update it as they are saved.
$ai_agent_os_titles = array_map(
	static fn ( int $n ): string => sprintf(
		/* translators: %d: number of permission changes. */
		_n( '%d permission change is waiting for your review', '%d permission changes are waiting for your review', $n, 'zorem-ai-agent-connector' ),
		$n
	),
	range( 1, $ai_agent_os_count )
);
?>
<div class="zui-card aaos-pdraft" data-aaos-pdraft data-aaos-pdraft-titles="<?php echo esc_attr( (string) wp_json_encode( $ai_agent_os_titles ) ); ?>" data-aaos-agent-id="<?php echo esc_attr( (string) $ai_agent_os_agent->get_id() ); ?>">
	<div class="aaos-pdraft__head">
		<p class="aaos-pdraft__title"><?php echo esc_html( end( $ai_agent_os_titles ) ); ?></p>
		<p class="aaos-pdraft__sub">
			<?php
			echo esc_html(
				sprintf(
					/* translators: 1: agent name(s), 2: date and time. */
					__( 'Requested by %1$s on %2$s, through an AI app. Nothing has changed yet: tick the changes to make, then save.', 'zorem-ai-agent-connector' ),
					'' !== implode( ', ', $ai_agent_os_requesters ) ? implode( ', ', $ai_agent_os_requesters ) : __( 'an AI agent', 'zorem-ai-agent-connector' ),
					wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ai_agent_os_latest )
				)
			);
			?>
		</p>
	</div>

	<ul class="aaos-pdraft__list">
		<?php foreach ( $ai_agent_os_draft_rows as $ai_agent_os_row ) : ?>
			<?php $ai_agent_os_conflict = ! empty( $ai_agent_os_row['conflict'] ); ?>
			<li class="aaos-pdraft__item<?php echo esc_attr( $ai_agent_os_conflict ? ' is-conflict' : '' ); ?>">
				<label class="aaos-pdraft__label">
					<input type="checkbox" class="aaos-pdraft__check" value="<?php echo esc_attr( (string) $ai_agent_os_row['ability'] ); ?>" data-aaos-pdraft-change data-aaos-pdraft-to="<?php echo esc_attr( (string) $ai_agent_os_row['to'] ); ?>" <?php checked( ! $ai_agent_os_conflict ); ?>>
					<span class="aaos-pdraft__text">
						<span class="aaos-pdraft__name"><?php echo esc_html( (string) $ai_agent_os_row['label'] ); ?></span>
						<?php if ( '' !== (string) $ai_agent_os_row['section'] ) : ?>
							<span class="aaos-pdraft__section"><?php echo esc_html( (string) $ai_agent_os_row['section'] ); ?></span>
						<?php endif; ?>
					</span>
					<span class="aaos-pdraft__change">
						<span class="aaos-pdraft__level"><?php echo esc_html( $ai_agent_os_level_words[ (string) $ai_agent_os_row['from'] ] ?? (string) $ai_agent_os_row['from'] ); ?></span>
						<span aria-hidden="true">→</span>
						<span class="screen-reader-text"><?php esc_html_e( 'to', 'zorem-ai-agent-connector' ); ?></span>
						<span class="aaos-pdraft__level aaos-pdraft__level--to aaos-pdraft__level--<?php echo esc_attr( (string) $ai_agent_os_row['to'] ); ?>"><?php echo esc_html( $ai_agent_os_level_words[ (string) $ai_agent_os_row['to'] ] ?? (string) $ai_agent_os_row['to'] ); ?></span>
					</span>
				</label>
				<?php if ( $ai_agent_os_conflict ) : ?>
					<p class="aaos-pdraft__note">
						<?php
						echo esc_html(
							sprintf(
								/* translators: %s: the level the permission has now. */
								__( 'Changed since the request: it is now %s. Tick it only if you still want this change.', 'zorem-ai-agent-connector' ),
								$ai_agent_os_level_words[ (string) $ai_agent_os_row['now'] ] ?? (string) $ai_agent_os_row['now']
							)
						);
						?>
					</p>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>

	<?php if ( ! empty( $ai_agent_os_draft_refused ) ) : ?>
		<div class="aaos-pdraft__refused">
			<p class="aaos-pdraft__refused-title"><?php esc_html_e( 'Also requested, but not allowed (cannot be saved):', 'zorem-ai-agent-connector' ); ?></p>
			<ul>
				<?php foreach ( $ai_agent_os_draft_refused as $ai_agent_os_ref_name => $ai_agent_os_ref ) : ?>
					<li><code><?php echo esc_html( (string) $ai_agent_os_ref_name ); ?></code> — <?php echo esc_html( (string) ( $ai_agent_os_ref['reason'] ?? '' ) ); ?></li>
				<?php endforeach; ?>
			</ul>
		</div>
	<?php endif; ?>

	<div class="aaos-pdraft__actions">
		<button type="button" class="zui-btn zui-btn-primary" data-aaos-pdraft-save><?php esc_html_e( 'Save selected changes', 'zorem-ai-agent-connector' ); ?></button>
		<button type="button" class="zui-btn zui-btn-secondary" data-aaos-pdraft-discard><?php esc_html_e( 'Discard all', 'zorem-ai-agent-connector' ); ?></button>
	</div>
</div>

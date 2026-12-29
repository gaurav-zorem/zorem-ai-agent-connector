<?php
/**
 * The Activity Log tab: what the agent did in the last seven days.
 *
 * Shown to administrators only (layout-app.php leaves the tab out for anyone
 * else). The filter, the pages and "Clear log" repaint the list through the
 * /activity route; the first page is printed here by the same partial.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/../partials/services.php';
require_once __DIR__ . '/../partials/locked.php';
require_once __DIR__ . '/../partials/modal.php';
require_once __DIR__ . '/../partials/activity-feed.php';

$ai_agent_os_log     = ai_agent_os_service( \AiAgentOs\Audit\ActivityRepository::class )->page( 'all', 1 );
$ai_agent_os_log_on  = ai_agent_os_service( \AiAgentOs\Core\Settings::class )->bool( \AiAgentOs\Audit\ActivityRecorder::SETTING );
$ai_agent_os_log_any = array() !== $ai_agent_os_log['rows'];

$ai_agent_os_results = array(
	'all'     => __( 'All', 'zorem-ai-agent-connector' ),
	'done'    => __( 'Done', 'zorem-ai-agent-connector' ),
	'refused' => __( 'Refused', 'zorem-ai-agent-connector' ),
	'failed'  => __( 'Failed', 'zorem-ai-agent-connector' ),
);

$ai_agent_os_log_pro = array(
	__( 'Keep history for up to a year', 'zorem-ai-agent-connector' ),
	__( 'See the full request and reply', 'zorem-ai-agent-connector' ),
	__( 'Download the log as CSV', 'zorem-ai-agent-connector' ),
	__( 'Email and Slack alerts', 'zorem-ai-agent-connector' ),
	__( 'Approve changes before they happen', 'zorem-ai-agent-connector' ),
	__( 'Undo what the AI changed', 'zorem-ai-agent-connector' ),
);
?>
<div class="zui-layout zui-layout--full">
	<div class="zui-content zui-content--full">
		<div class="aaos-activity aaos-alog" data-aaos-activity>

			<div class="zui-card aaos-pagehead">
				<div class="aaos-pagehead__text">
					<h2 class="aaos-pagehead__title"><?php esc_html_e( 'Activity Log', 'zorem-ai-agent-connector' ); ?></h2>
					<p class="aaos-pagehead__sub"><?php esc_html_e( 'What your agent did in the last 7 days, newest first. Customer details are never saved here.', 'zorem-ai-agent-connector' ); ?></p>
				</div>
				<button type="button" class="aaos-btn aaos-btn--ghost" data-zui-modal-toggle="aaos-clear-activity" data-aaos-activity-clear<?php echo esc_attr( $ai_agent_os_log_any ? '' : ' hidden' ); ?>>
					<?php \Zorem\UI\icon( 'trash-2' ); ?>
					<span><?php esc_html_e( 'Clear log', 'zorem-ai-agent-connector' ); ?></span>
				</button>
			</div>

			<div class="zui-notice zui-notice--warning" data-aaos-activity-off<?php echo esc_attr( $ai_agent_os_log_on ? ' hidden' : '' ); ?>>
				<div class="zui-notice__body">
					<p class="zui-notice__text">
						<?php esc_html_e( 'The Activity Log is off, so nothing new is saved.', 'zorem-ai-agent-connector' ); ?>
						<a href="<?php echo esc_url( admin_url( 'admin.php?page=ai-agent-os&tab=settings' ) ); ?>" data-aaos-activity-settings><?php esc_html_e( 'Turn it on in Settings', 'zorem-ai-agent-connector' ); ?></a>
					</p>
				</div>
			</div>

			<div class="aaos-alog__card">
				<div class="aaos-alog__bar">
					<div class="zui-segmented" role="group" aria-label="<?php esc_attr_e( 'Result', 'zorem-ai-agent-connector' ); ?>">
						<?php foreach ( $ai_agent_os_results as $ai_agent_os_key => $ai_agent_os_label ) : ?>
							<button type="button" class="zui-segmented__item<?php echo esc_attr( 'all' === $ai_agent_os_key ? ' is-active' : '' ); ?>"
								data-aaos-activity-result="<?php echo esc_attr( $ai_agent_os_key ); ?>"
								aria-pressed="<?php echo esc_attr( 'all' === $ai_agent_os_key ? 'true' : 'false' ); ?>"><?php echo esc_html( $ai_agent_os_label ); ?></button>
						<?php endforeach; ?>
					</div>
				</div>

				<div data-aaos-activity-feed aria-live="polite">
					<?php echo ai_agent_os_activity_feed( $ai_agent_os_log['rows'], 'all' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped, WordPress.XSS.EscapeOutput -- Escaped where it is built. ?>
				</div>

				<div class="aaos-alog__foot" data-aaos-activity-pages<?php echo esc_attr( $ai_agent_os_log['more'] ? '' : ' hidden' ); ?>>
					<button type="button" class="aaos-btn aaos-btn--ghost aaos-btn--sm" data-aaos-activity-page="-1" disabled><?php esc_html_e( 'Newer', 'zorem-ai-agent-connector' ); ?></button>
					<button type="button" class="aaos-btn aaos-btn--ghost aaos-btn--sm" data-aaos-activity-page="1"><?php esc_html_e( 'Older', 'zorem-ai-agent-connector' ); ?></button>
				</div>
			</div>

			<section class="zui-upsell aaos-alogpro" aria-labelledby="aaos-alogpro-title">
				<header class="zui-upsell__head">
					<span class="zui-upsell__emblem" aria-hidden="true"><?php \Zorem\UI\icon( 'clipboard-list' ); ?></span>
					<div class="zui-upsell__head-text">
						<h3 class="zui-upsell__title" id="aaos-alogpro-title"><?php esc_html_e( 'Need more than 7 days?', 'zorem-ai-agent-connector' ); ?></h3>
						<p class="zui-upsell__sub"><?php esc_html_e( 'Agents OS PRO keeps the whole story and lets you step in.', 'zorem-ai-agent-connector' ); ?></p>
					</div>
					<a class="zui-upsell__cta" href="<?php echo esc_url( ai_agent_os_upgrade_url( 'activity-log' ) ); ?>" target="_blank" rel="noopener noreferrer">
						<?php esc_html_e( 'Upgrade to PRO', 'zorem-ai-agent-connector' ); ?> <span aria-hidden="true">&rarr;</span>
					</a>
				</header>
				<ul class="zui-upsell__features">
					<?php foreach ( $ai_agent_os_log_pro as $ai_agent_os_feature ) : ?>
						<li class="zui-upsell__feature">
							<span class="zui-upsell__check" aria-hidden="true"><?php \Zorem\UI\icon( 'check' ); ?></span>
							<span class="zui-upsell__label"><?php echo esc_html( $ai_agent_os_feature ); ?></span>
						</li>
					<?php endforeach; ?>
				</ul>
			</section>

		</div>
	</div>
</div>
<?php
ai_agent_os_confirm_modal(
	array(
		'id'      => 'aaos-clear-activity',
		'title'   => __( 'Clear the Activity Log?', 'zorem-ai-agent-connector' ),
		'body'    => __( 'All entries are deleted for good. Your agent, its permissions and its connections stay as they are, and new activity is saved as before.', 'zorem-ai-agent-connector' ),
		'confirm' => __( 'Clear log', 'zorem-ai-agent-connector' ),
		'action'  => 'clear-activity',
	)
);

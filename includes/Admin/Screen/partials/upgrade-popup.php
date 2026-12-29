<?php
/**
 * The "Upgrade to PRO" popup: Free vs PRO and the AOS20 code. On every tab.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/locked.php';

// --------------------------------------------------------- Add agent (PRO).

/*
 * "Add agent", "Export all agents" and "Write a skill" (once the free skill
 * is written) open this: what PRO adds over the free plugin, and the discount
 * code first, which copies itself when clicked. A button may carry
 * data-aaos-upgrade-title / data-aaos-upgrade-sub for its own heading.
 */
$ai_agent_os_upgrade_rows = array(
	array( __( 'Agents', 'zorem-ai-agent-connector' ), __( '1', 'zorem-ai-agent-connector' ), __( 'Unlimited', 'zorem-ai-agent-connector' ) ),
	array( __( 'Skills', 'zorem-ai-agent-connector' ), __( '1', 'zorem-ai-agent-connector' ), __( 'Unlimited', 'zorem-ai-agent-connector' ) ),
	array( __( 'Connect Claude, ChatGPT, Grok and Codex', 'zorem-ai-agent-connector' ), true, true ),
	array( __( 'WooCommerce and WordPress tools', 'zorem-ai-agent-connector' ), true, true ),
	array( __( 'Open an agent to your team', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Jobs on a timetable, with ready-made recipes', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Choose the AI for each agent', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Emails and Brevo campaigns', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Ready-made agent profiles', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Activity Log', 'zorem-ai-agent-connector' ), __( '7 days', 'zorem-ai-agent-connector' ), __( 'Up to 1 year', 'zorem-ai-agent-connector' ) ),
	array( __( 'Full request and reply, and CSV export', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Email and Slack alerts, and activity reports', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Approvals for big changes, with Undo', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Plugin, publishing, SEO and site-building tools', 'zorem-ai-agent-connector' ), false, true ),
	array( __( 'Priority email support', 'zorem-ai-agent-connector' ), false, true ),
);
$ai_agent_os_upgrade_code = 'AOS20';
?>
<div class="zui-modal aaos-upgrade" id="aaos-add-agent-pro" data-aaos-coupon-box hidden>
	<div class="zui-modal__backdrop" data-zui-modal-close></div>
	<div class="zui-modal__dialog zui-modal__dialog--wide" role="dialog" aria-modal="true" aria-labelledby="aaos-add-agent-pro-title">
		<div class="zui-modal__head">
			<div>
				<h3 class="zui-modal__title" id="aaos-add-agent-pro-title"><?php esc_html_e( 'Add more agents with PRO', 'zorem-ai-agent-connector' ); ?></h3>
				<p class="zui-modal__sub"><?php esc_html_e( 'The free plugin includes one agent. With PRO, each app or team gets its own agent, with only the access it needs.', 'zorem-ai-agent-connector' ); ?></p>
			</div>
			<button type="button" class="zui-modal__close" data-zui-modal-close aria-label="<?php esc_attr_e( 'Close', 'zorem-ai-agent-connector' ); ?>">
				<?php \Zorem\UI\icon( 'x' ); ?>
			</button>
		</div>
		<div class="zui-modal__body">
			<?php // The offer comes first, so the code is seen without scrolling. ?>
			<div class="aaos-upgrade__offer">
				<span class="aaos-upgrade__offer-icon" aria-hidden="true">
					<svg class="zui-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41 13.42 20.58a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"/><circle cx="7" cy="7" r="1.5"/></svg>
				</span>
				<span class="aaos-upgrade__offer-text">
					<span class="zui-upsell__offer-label aaos-upgrade__offer-label"><?php esc_html_e( 'Limited offer', 'zorem-ai-agent-connector' ); ?></span>
					<span class="aaos-upgrade__offer-title"><?php esc_html_e( 'Save 20% on Zorem Agents OS Pro', 'zorem-ai-agent-connector' ); ?></span>
					<span class="aaos-upgrade__offer-note">
						<span data-aaos-coupon-hint><?php esc_html_e( 'Click the code to copy it, then enter it at checkout.', 'zorem-ai-agent-connector' ); ?></span>
						<span class="aaos-upgrade__copied" data-aaos-coupon-copied role="status" hidden><?php \Zorem\UI\icon( 'check' ); ?><?php esc_html_e( 'Copied. Enter it at checkout.', 'zorem-ai-agent-connector' ); ?></span>
					</span>
				</span>
				<button type="button" class="zui-upsell__code aaos-upgrade__code" data-aaos-coupon="<?php echo esc_attr( $ai_agent_os_upgrade_code ); ?>"
					title="<?php esc_attr_e( 'Click to copy', 'zorem-ai-agent-connector' ); ?>">
					<?php echo esc_html( $ai_agent_os_upgrade_code ); ?>
					<svg class="zui-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
				</button>
			</div>
			<div class="zui-table-scroll">
				<table class="zui-table aaos-upgrade__table">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Feature', 'zorem-ai-agent-connector' ); ?></th>
							<th><?php esc_html_e( 'Free', 'zorem-ai-agent-connector' ); ?></th>
							<th class="is-pro"><?php esc_html_e( 'PRO', 'zorem-ai-agent-connector' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $ai_agent_os_upgrade_rows as $ai_agent_os_upgrade_row ) : ?>
							<tr>
								<td><?php echo esc_html( $ai_agent_os_upgrade_row[0] ); ?></td>
								<?php foreach ( array( 1, 2 ) as $ai_agent_os_upgrade_col ) : ?>
									<?php $ai_agent_os_upgrade_cell = $ai_agent_os_upgrade_row[ $ai_agent_os_upgrade_col ]; ?>
									<td<?php echo 2 === $ai_agent_os_upgrade_col ? ' class="is-pro"' : ''; ?>>
										<?php if ( true === $ai_agent_os_upgrade_cell ) : ?>
											<span class="aaos-upgrade__yes"><?php \Zorem\UI\icon( 'check' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Included', 'zorem-ai-agent-connector' ); ?></span></span>
										<?php elseif ( false === $ai_agent_os_upgrade_cell ) : ?>
											<span class="aaos-upgrade__no"><?php \Zorem\UI\icon( 'x' ); ?><span class="screen-reader-text"><?php esc_html_e( 'Not included', 'zorem-ai-agent-connector' ); ?></span></span>
										<?php else : ?>
											<?php echo esc_html( $ai_agent_os_upgrade_cell ); ?>
										<?php endif; ?>
									</td>
								<?php endforeach; ?>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>
		<div class="zui-modal__foot">
			<div class="zui-modal__actions aaos-upgrade__actions">
				<button type="button" class="zui-btn zui-btn-ghost" data-zui-modal-close><?php esc_html_e( 'Maybe later', 'zorem-ai-agent-connector' ); ?></button>
				<a class="zui-btn zui-btn-primary" href="<?php echo esc_url( ai_agent_os_upgrade_url( 'add-agent' ) ); ?>" target="_blank" rel="noopener noreferrer" data-aaos-coupon-cta><?php esc_html_e( 'Get PRO with 20% off', 'zorem-ai-agent-connector' ); ?></a>
			</div>
		</div>
	</div>
</div>

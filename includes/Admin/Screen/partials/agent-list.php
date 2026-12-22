<?php
/**
 * The agents list, as in AI Agent OS PRO.
 *
 * This plugin has one agent, the Admin Assistant, but the tab opens on the
 * same list PRO shows: a header card, then a table with the agent's status,
 * connected apps, tools and customer data. Clicking its name opens the agent.
 * "Add agent" and "Export all agents" are PRO and say so.
 *
 * @package AiAgentOs
 *
 * @var \AiAgentOs\Agents\Agent $ai_agent_os_agent The site's agent.
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/locked.php';
require_once __DIR__ . '/app-label.php';

/**
 * Permission repository.
 *
 * @var \AiAgentOs\Governance\PermissionRepository $ai_agent_os_perms
 */
$ai_agent_os_perms = ai_agent_os_service( \AiAgentOs\Governance\PermissionRepository::class );

/**
 * Customer data exposure.
 *
 * @var \AiAgentOs\Privacy\CustomerDataExposure $ai_agent_os_exposure
 */
$ai_agent_os_exposure = ai_agent_os_service( \AiAgentOs\Privacy\CustomerDataExposure::class );

$ai_agent_os_id    = $ai_agent_os_agent->get_id();
$ai_agent_os_name  = $ai_agent_os_agent->get_name();
$ai_agent_os_tools = (int) ( $ai_agent_os_perms->count_grants( $ai_agent_os_id )['total'] ?? 0 );
$ai_agent_os_data  = $ai_agent_os_exposure->describe( $ai_agent_os_id, $ai_agent_os_agent->masks_pii() );

// Every app signed in as the agent now, newest first, without repeats.
$ai_agent_os_apps = array();

foreach ( (array) ( ai_agent_os_service( \AiAgentOs\OAuth\OAuthStore::class )->signed_in_apps()[ $ai_agent_os_id ] ?? array() ) as $ai_agent_os_grant ) {
	$ai_agent_os_apps[] = ai_agent_os_app_label( (string) $ai_agent_os_grant['client_id'] );
}

$ai_agent_os_apps = array_values( array_unique( $ai_agent_os_apps ) );

// Connected, not connected, or why it cannot connect: the one thing this column needs to say.
if ( ! $ai_agent_os_agent->is_active() ) {
	$ai_agent_os_status = array(
		'key'   => 'revoked' === $ai_agent_os_agent->get_status() ? 'revoked' : 'expired',
		'label' => 'revoked' === $ai_agent_os_agent->get_status() ? __( 'Revoked', 'zorem-ai-agent-connector' ) : __( 'Not active', 'zorem-ai-agent-connector' ),
	);
} elseif ( array() !== $ai_agent_os_apps || null !== $ai_agent_os_agent->get_token_last_used_at() ) {
	$ai_agent_os_status = array(
		'key'   => 'connected',
		'label' => __( 'Connected', 'zorem-ai-agent-connector' ),
	);
} else {
	$ai_agent_os_status = array(
		'key'   => 'idle',
		'label' => __( 'Not connected', 'zorem-ai-agent-connector' ),
	);
}

$ai_agent_os_detail_url = add_query_arg(
	array(
		'page' => 'ai-agent-os',
		'tab'  => 'agent',
		'view' => 'agent',
	),
	admin_url( 'admin.php' )
);
?>
<div class="zui-layout zui-layout--full">
	<div class="zui-content zui-content--full">

		<div class="zui-section is-active">

			<div class="zui-card aaos-pagehead">
				<div class="aaos-pagehead__text">
					<h2 class="aaos-pagehead__title"><?php esc_html_e( 'Agents', 'zorem-ai-agent-connector' ); ?></h2>
					<p class="aaos-pagehead__sub">
						<?php esc_html_e( 'The AI agent that can connect to this store — its permissions, connected apps and access.', 'zorem-ai-agent-connector' ); ?>
					</p>
				</div>
				<div class="aaos-pagehead__pro">
					<?php ai_agent_os_pro_note( __( 'Unlimited agents, skills and any AI', 'zorem-ai-agent-connector' ), 'add-agent-note' ); ?>
					<?php // More agents are Agents OS PRO: the button opens the Free vs PRO popup. ?>
					<button type="button" class="aaos-btn aaos-btn--primary aaos-pro-action" data-zui-modal-toggle="aaos-add-agent-pro"
						title="<?php esc_attr_e( 'More agents are in Zorem Agents OS Pro.', 'zorem-ai-agent-connector' ); ?>">
						<span><?php esc_html_e( 'Add agent', 'zorem-ai-agent-connector' ); ?></span>
					</button>
				</div>
			</div>

			<div class="aaos-tablecard" data-aaos-agent-list>

				<div class="aaos-tablecard__toolbar">
					<p class="aaos-muted" style="margin:0">
						<?php esc_html_e( 'Click the agent’s name to set its permissions and connect an app.', 'zorem-ai-agent-connector' ); ?>
					</p>
					<button type="button" class="aaos-btn aaos-btn--ghost aaos-pro-action" data-zui-modal-toggle="aaos-add-agent-pro"
						title="<?php esc_attr_e( 'Exporting agents is in Zorem Agents OS Pro.', 'zorem-ai-agent-connector' ); ?>">
						<?php \Zorem\UI\icon( 'download' ); ?>
						<span><?php esc_html_e( 'Export all agents', 'zorem-ai-agent-connector' ); ?></span>
						<span class="zui-pro-feature__badge aaos-pro-action__badge"><?php esc_html_e( 'PRO', 'zorem-ai-agent-connector' ); ?></span>
					</button>
				</div>

				<div class="aaos-tablecard__scroll">
					<table class="aaos-atable">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Name', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Type', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Status', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Connected apps', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Tools granted', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Customer data', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Expires', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Last used', 'zorem-ai-agent-connector' ); ?></th>
								<th class="aaos-atable__actions"><?php esc_html_e( 'Actions', 'zorem-ai-agent-connector' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<tr>
								<td class="aaos-atable__name">
									<a href="<?php echo esc_url( $ai_agent_os_detail_url ); ?>"><?php echo esc_html( $ai_agent_os_name ); ?></a>
								</td>
								<td class="aaos-atable__muted"><?php echo esc_html( \AiAgentOs\Agents\Agent::acts_for_label( $ai_agent_os_agent->get_acts_for() ) ); ?></td>
								<td>
									<span class="aaos-pill aaos-pill--<?php echo esc_attr( $ai_agent_os_status['key'] ); ?>">
										<span class="aaos-pill__dot" aria-hidden="true"></span>
										<?php echo esc_html( $ai_agent_os_status['label'] ); ?>
									</span>
									<?php if ( ai_agent_os_service( \AiAgentOs\Governance\PermissionDrafts::class )->has() ) : ?>
										<span class="zui-badge zui-badge--warning aaos-pdraft-badge"><?php esc_html_e( 'Changes waiting', 'zorem-ai-agent-connector' ); ?></span>
									<?php endif; ?>
								</td>
								<td>
									<?php if ( array() === $ai_agent_os_apps ) : ?>
										<span class="aaos-appchips__none">—</span>
									<?php else : ?>
										<span class="aaos-appchips">
											<?php foreach ( $ai_agent_os_apps as $ai_agent_os_app ) : ?>
												<span class="aaos-appchip aaos-appchip--<?php echo esc_attr( sanitize_html_class( strtolower( $ai_agent_os_app ) ) ); ?>">
													<span class="aaos-appchip__dot" aria-hidden="true"></span>
													<?php echo esc_html( $ai_agent_os_app ); ?>
												</span>
											<?php endforeach; ?>
										</span>
									<?php endif; ?>
								</td>
								<td class="aaos-atable__mono">
									<?php
									/* translators: %s: number of granted abilities. */
									echo esc_html( sprintf( _n( '%s tool', '%s tools', $ai_agent_os_tools, 'zorem-ai-agent-connector' ), number_format_i18n( $ai_agent_os_tools ) ) );
									?>
								</td>
								<td>
									<span class="aaos-tag aaos-tag--<?php echo esc_attr( $ai_agent_os_data['status'] ); ?>" title="<?php echo esc_attr( $ai_agent_os_data['detail'] ); ?>">
										<?php echo esc_html( $ai_agent_os_data['label'] ); ?>
									</span>
								</td>
								<td class="aaos-atable__muted"><?php echo esc_html( ai_agent_os_local_datetime( $ai_agent_os_agent->get_expires_at(), true ) ); ?></td>
								<td class="aaos-atable__mono aaos-atable__muted"><?php echo esc_html( ai_agent_os_local_datetime( $ai_agent_os_agent->get_token_last_used_at() ) ); ?></td>
								<td class="aaos-atable__actions">
									<?php // The same menu as in AI Agent OS PRO; Delete is left out, as the free plugin keeps its one agent. ?>
									<div class="zui-actions">
										<button type="button" class="zui-actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="<?php esc_attr_e( 'Actions', 'zorem-ai-agent-connector' ); ?>"><?php \Zorem\UI\icon( 'more-vertical' ); ?></button>
										<div class="zui-actions-menu" hidden role="menu">
											<?php if ( $ai_agent_os_agent->is_active() ) : ?>
												<button type="button" class="zui-actions-item" role="menuitem" data-zui-slideout-toggle="aaos-list-connect"><?php \Zorem\UI\icon( 'globe' ); ?><span><?php esc_html_e( 'Connect', 'zorem-ai-agent-connector' ); ?></span></button>
											<?php endif; ?>
											<a class="zui-actions-item" role="menuitem" href="<?php echo esc_url( add_query_arg( 'section', 'permissions', $ai_agent_os_detail_url ) ); ?>"><?php \Zorem\UI\icon( 'settings' ); ?><span><?php esc_html_e( 'Permissions', 'zorem-ai-agent-connector' ); ?></span></a>
											<?php if ( 'revoked' !== $ai_agent_os_agent->get_status() ) : ?>
												<?php if ( $ai_agent_os_agent->is_active() ) : ?>
													<?php // The Connect drawer on Other, whose token block issues it and shows it once, ready to copy. ?>
													<button type="button" class="zui-actions-item" role="menuitem" data-zui-slideout-toggle="aaos-list-connect" data-aaos-list-connect-app="other"><?php \Zorem\UI\icon( 'shield-check' ); ?><span><?php esc_html_e( 'Issue token', 'zorem-ai-agent-connector' ); ?></span></button>
												<?php endif; ?>
												<button type="button" class="zui-actions-item" role="menuitem"
													data-zui-modal-toggle="aaos-agent-revoke"
													data-aaos-agent-name="<?php echo esc_attr( $ai_agent_os_name ); ?>">
													<?php \Zorem\UI\icon( 'lock' ); ?><span><?php esc_html_e( 'Revoke', 'zorem-ai-agent-connector' ); ?></span>
												</button>
											<?php else : ?>
												<button type="button" class="zui-actions-item" role="menuitem" data-aaos-reactivate>
													<?php \Zorem\UI\icon( 'refresh-cw' ); ?><span><?php esc_html_e( 'Reactivate', 'zorem-ai-agent-connector' ); ?></span>
												</button>
											<?php endif; ?>
										</div>
									</div>
								</td>
							</tr>
						</tbody>
					</table>
				</div>

				<div class="aaos-tablecard__foot">
					<div>
						<?php
						printf(
							/* translators: 1: number shown, 2: number in total. */
							esc_html__( 'Showing %1$s of %2$s agent', 'zorem-ai-agent-connector' ),
							'<strong>1</strong>',
							'<strong>1</strong>'
						);
						?>
					</div>
				</div>
			</div>

		</div>
	</div>
</div>

<?php
// --------------------------------------------------------------- Connect.

/*
 * The Connect drawer, from the row's menu, as in AI Agent OS PRO: the Connect
 * section of the agent's own page (agent-connect.php) without its cards,
 * rendered in a function to keep its variables apart. `data-aaos-agent` lets
 * its token buttons work as they do there.
 */
if ( $ai_agent_os_agent->is_active() ) :
	$ai_agent_os_connect = static function ( \AiAgentOs\Agents\Agent $ai_agent_os_agent ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found -- Used by agent-connect.php.
		$ai_agent_os_in_drawer = true;

		require __DIR__ . '/agent-connect.php';
	};

	$ai_agent_os_drawer_used = $ai_agent_os_agent->get_token_last_used_at()
		/* translators: %s: date and time. */
		? sprintf( __( 'Last used %s', 'zorem-ai-agent-connector' ), ai_agent_os_local_datetime( $ai_agent_os_agent->get_token_last_used_at() ) )
		: __( 'Not used yet', 'zorem-ai-agent-connector' );
	?>
	<div class="zui-slideout aaos-slideout" id="aaos-list-connect" hidden>
		<div class="zui-slideout__backdrop zui-modal__backdrop" data-zui-slideout-close></div>
		<div class="zui-slideout__panel aaos-slideout__panel" role="dialog" aria-modal="true" aria-labelledby="aaos-list-connect-title">
			<header class="zui-slideout__header zui-modal__head">
				<div>
					<h3 class="zui-slideout__title zui-modal__title aaos-slideout__title" id="aaos-list-connect-title"><?php esc_html_e( 'Connect', 'zorem-ai-agent-connector' ); ?> <?php echo esc_html( $ai_agent_os_name ); ?></h3>
					<p class="zui-modal__sub"><?php echo esc_html( $ai_agent_os_drawer_used ); ?></p>
				</div>
				<button type="button" class="zui-slideout__close zui-modal__close" data-zui-slideout-close aria-label="<?php esc_attr_e( 'Close', 'zorem-ai-agent-connector' ); ?>">
					<?php \Zorem\UI\icon( 'x' ); ?>
				</button>
			</header>
			<div class="zui-slideout__body zui-modal__body aaos-slideout__body" data-aaos-agent>
				<?php $ai_agent_os_connect( $ai_agent_os_agent ); ?>
			</div>
		</div>
	</div>
	<?php
endif;

// Revoke asks first, in the same dialog as on the agent's own page.
ai_agent_os_confirm_modal(
	array(
		'id'      => 'aaos-agent-revoke',
		'title'   => __( 'Revoke this agent?', 'zorem-ai-agent-connector' ),
		'body'    => __( 'Its token stops working immediately and any client connected as this agent will start failing. Its permissions are kept, so you can reactivate it later.', 'zorem-ai-agent-connector' ),
		'confirm' => __( 'Revoke agent', 'zorem-ai-agent-connector' ),
		'action'  => 'revoke-agent',
	)
);
?>

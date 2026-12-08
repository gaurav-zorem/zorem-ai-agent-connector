<?php
/**
 * The Settings tab: connections, the Activity Log (PRO, locked), and what
 * uninstalling removes. Laid out exactly as AI Agent OS PRO's Settings tab.
 *
 * The AI provider is not here: which model a site may call is decided through
 * the bridge's model access, by the plugins that call one.
 *
 * ## Where the data comes from
 *
 * Through `rest_do_request()` against the plugin's own routes, not by calling
 * the services directly. The route is the contract the React screen used and
 * the one the save round-trip still uses, so reading it here means the
 * server-rendered first paint cannot drift from what a refresh would fetch.
 * It costs an internal dispatch and buys the guarantee that there is exactly
 * one shape of this data.
 *
 * The permission callback runs on that internal request too, so this is not a
 * way around the capability check.
 *
 * ## Layout
 *
 * One form, one Save button, three ZUI cards: Connections (the endpoint switch
 * in the card head, the apps it goes into),
 * Activity Log, and a danger card for deleting data on uninstall. Every input
 * keeps its setting key as its name, so the save round-trip is unchanged.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/../partials/locked.php';

require_once __DIR__ . '/../partials/services.php';
require_once __DIR__ . '/../renderer.php';
require_once __DIR__ . '/../section-map.php';

/**
 * Dispatch one of our own admin routes internally.
 *
 * @param string $route Route path after the namespace.
 * @return array<string, mixed>
 */
$ai_agent_os_fetch = static function ( string $route ): array {
	$request = new WP_REST_Request( 'GET', '/' . \AiAgentOs\Mcp\Routes::ADMIN_NAMESPACE . $route );

	/*
	 * The admin routes require `X-WP-Nonce` as well as the capability — that
	 * seam is the whole point of `check_permission()`, and an internal dispatch
	 * is not exempt from it. Without this header these reads return 403 and the
	 * screen paints defaults with no error anywhere, which is exactly the kind
	 * of silent-wrong this project keeps refusing to ship.
	 *
	 * The value is the same nonce the page hands the browser, minted for the
	 * same already-capability-checked user in the same request. It is not a way
	 * around the check; the capability half still runs.
	 */
	$request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );

	$response = rest_do_request( $request );

	if ( $response->is_error() ) {
		return array();
	}

	return (array) $response->get_data();
};

$ai_agent_os_settings = (array) ( $ai_agent_os_fetch( '/settings' )['settings'] ?? array() );

/**
 * A bare ZUI toggle named after its setting, labelled by the element with `$label_id`.
 *
 * @param string $id       Setting key; becomes the input name.
 * @param string $label_id Id of the visible label.
 */
$ai_agent_os_toggle = static function ( string $id, string $label_id ) use ( $ai_agent_os_settings ): void {
	ai_agent_os_render_control(
		$id,
		'toggle',
		array(
			'value'       => ! empty( $ai_agent_os_settings[ $id ] ),
			'aria_labels' => $label_id,
		)
	);
};

$ai_agent_os_mcp_on = ! empty( $ai_agent_os_settings['mcp_enabled'] );


// One section, so no sidebar. Diagnostics moved to the Status tab, beside the versions it explains.
?>
<div class="zui-layout zui-layout--full">

	<div class="zui-content zui-content--full">

		<?php ai_agent_os_section_open( 'general', true ); ?>
		<form class="aaos-settings-form aaos-settings" data-aaos-settings-form>
			<?php
			ai_agent_os_section_header(
				__( 'Settings', 'zorem-ai-agent-connector' ),
				__( 'How AI apps reach this site, and what is kept.', 'zorem-ai-agent-connector' ),
				true
			);
			?>

			<?php // Connections. ?>
			<div class="zui-card aaos-settings__card">
				<div class="aaos-settings__head">
					<div class="aaos-settings__titles">
						<h3 class="zui-card__title">
							<span id="mcp_enabled-label"><?php esc_html_e( 'Connections', 'zorem-ai-agent-connector' ); ?></span>
							<?php ai_agent_os_render_tooltip( array( 'tooltip' => __( 'This is the MCP endpoint every agent address uses. Turn it off to stop all AI apps at once.', 'zorem-ai-agent-connector' ) ) ); ?>
						</h3>
						<p class="zui-card__sub"><?php esc_html_e( 'Off blocks the agent’s addresses. The agent and its permissions are kept.', 'zorem-ai-agent-connector' ); ?></p>
					</div>
					<span class="zui-badge <?php echo esc_attr( $ai_agent_os_mcp_on ? 'zui-badge--success' : 'zui-badge--neutral' ); ?>"
						data-aaos-mcp-badge
						data-on="<?php esc_attr_e( 'AI apps can connect', 'zorem-ai-agent-connector' ); ?>"
						data-off="<?php esc_attr_e( 'AI apps blocked', 'zorem-ai-agent-connector' ); ?>">
						<span class="zui-badge__dot"></span>
						<span data-aaos-mcp-badge-text><?php echo esc_html( $ai_agent_os_mcp_on ? __( 'AI apps can connect', 'zorem-ai-agent-connector' ) : __( 'AI apps blocked', 'zorem-ai-agent-connector' ) ); ?></span>
					</span>
					<?php $ai_agent_os_toggle( 'mcp_enabled', 'mcp_enabled-label' ); ?>
				</div>


				<p class="aaos-settings__label"><?php esc_html_e( 'Where to add it', 'zorem-ai-agent-connector' ); ?></p>
				<div class="aaos-settings__apps">
					<div class="zui-list-row">
						<div class="aaos-settings__app">
							<strong>Claude</strong>
							<span><?php esc_html_e( 'Settings → Connectors', 'zorem-ai-agent-connector' ); ?></span>
						</div>
					</div>
					<div class="zui-list-row">
						<div class="aaos-settings__app">
							<strong>ChatGPT</strong>
							<span><?php esc_html_e( 'Settings → Plugins (Developer mode)', 'zorem-ai-agent-connector' ); ?></span>
						</div>
					</div>
					<div class="zui-list-row">
						<div class="aaos-settings__app">
							<strong>Grok</strong>
							<span>
								<span id="oauth_grok_registration-label"><?php esc_html_e( 'Let Grok sign in', 'zorem-ai-agent-connector' ); ?></span>
								<?php ai_agent_os_render_tooltip( array( 'tooltip' => __( 'Grok has to register with this site first. Only Grok’s own addresses (grok.com, x.ai) may register, and you still approve every connection. Turning it off disconnects Grok.', 'zorem-ai-agent-connector' ) ) ); ?>
							</span>
						</div>
						<?php $ai_agent_os_toggle( 'oauth_grok_registration', 'oauth_grok_registration-label' ); ?>
					</div>
				</div>
			</div>

			<?php // Activity Log: PRO. Shown as in PRO, switched off; its controls have no name, so Save ignores them. ?>
			<div class="zui-card aaos-settings__card aaos-locked-settings">
				<div class="aaos-settings__head">
					<div class="aaos-settings__titles">
						<h3 class="zui-card__title"><?php esc_html_e( 'Activity Log', 'zorem-ai-agent-connector' ); ?></h3>
						<p class="zui-card__sub"><?php esc_html_e( 'What your agent did on this site.', 'zorem-ai-agent-connector' ); ?></p>
					</div>
					<?php ai_agent_os_pro_badge(); ?>
				</div>
				<div class="aaos-locked-settings__rows">
					<div class="zui-row zui-row--inline aaos-locked-row">
						<div class="zui-row__head">
							<span class="zui-row__label"><?php esc_html_e( 'Keep activity for', 'zorem-ai-agent-connector' ); ?></span>
							<p class="zui-row__desc"><?php esc_html_e( 'How long each call your agent makes is kept.', 'zorem-ai-agent-connector' ); ?></p>
						</div>
						<div class="zui-row__control">
							<div class="zui-segmented" aria-disabled="true">
								<span class="zui-segmented__item"><?php esc_html_e( '7 days', 'zorem-ai-agent-connector' ); ?></span>
								<span class="zui-segmented__item is-active"><?php esc_html_e( '30 days', 'zorem-ai-agent-connector' ); ?></span>
								<span class="zui-segmented__item"><?php esc_html_e( '90 days', 'zorem-ai-agent-connector' ); ?></span>
								<span class="zui-segmented__item"><?php esc_html_e( '1 year', 'zorem-ai-agent-connector' ); ?></span>
							</div>
						</div>
					</div>
					<div class="zui-row zui-row--inline aaos-locked-row">
						<div class="zui-row__head">
							<span class="zui-row__label"><?php esc_html_e( 'Keep the full request and reply', 'zorem-ai-agent-connector' ); ?></span>
							<p class="zui-row__desc"><?php esc_html_e( 'Open any entry later to see what the AI asked for and what was sent back.', 'zorem-ai-agent-connector' ); ?></p>
						</div>
						<div class="zui-row__control">
							<label class="zui-toggle" aria-disabled="true">
								<input type="checkbox" class="zui-toggle__input" disabled>
								<span class="zui-toggle__track"><span class="zui-toggle__thumb"></span></span>
							</label>
						</div>
					</div>
				</div>
				<p class="aaos-locked-settings__cta">
					<button type="button" class="zui-btn zui-btn-primary" data-zui-modal-toggle="aaos-add-agent-pro"
						data-aaos-upgrade-title="<?php esc_attr_e( 'Keep a full Activity Log with PRO', 'zorem-ai-agent-connector' ); ?>"
						data-aaos-upgrade-sub="<?php esc_attr_e( 'Choose how long activity is kept, and open any entry to see what the AI asked for and what was sent back.', 'zorem-ai-agent-connector' ); ?>">
						<?php esc_html_e( 'Upgrade to PRO', 'zorem-ai-agent-connector' ); ?>
					</button>
				</p>
			</div>

			<?php // Danger: what uninstalling removes. ?>
			<div class="zui-card aaos-settings__card aaos-settings__danger">
				<div class="zui-row zui-row--inline">
					<div class="zui-row__head">
						<span class="zui-row__label" id="delete_data_on_uninstall-label"><?php esc_html_e( 'Delete all data when uninstalling', 'zorem-ai-agent-connector' ); ?></span>
						<p class="zui-row__desc"><?php esc_html_e( 'Off keeps your agent and its permissions if the plugin is removed.', 'zorem-ai-agent-connector' ); ?></p>
					</div>
					<div class="zui-row__control">
						<?php $ai_agent_os_toggle( 'delete_data_on_uninstall', 'delete_data_on_uninstall-label' ); ?>
					</div>
				</div>
			</div>
		</form>

		<?php ai_agent_os_section_close(); ?>

	</div>
</div>

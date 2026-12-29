<?php
/**
 * The agent: permissions and connection.
 *
 * The React version used a `TabPanel` inside a tab. Here they are `.zui-section`
 * panels behind a sidebar, which is the library's own idiom for "sections within
 * a screen" and avoids a second row of tabs under the first.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/locked.php';

/**
 * Agent repository.
 *
 * @var \AiAgentOs\Agents\AgentRepository $ai_agent_os_agents
 */
$ai_agent_os_agents = ai_agent_os_service( \AiAgentOs\Agents\AgentRepository::class );

$ai_agent_os_agent = $ai_agent_os_agents->get();

if ( null === $ai_agent_os_agent ) {
	return;
}

/**
 * Customer data exposure.
 *
 * @var \AiAgentOs\Privacy\CustomerDataExposure $ai_agent_os_exposure
 */
$ai_agent_os_exposure = ai_agent_os_service( \AiAgentOs\Privacy\CustomerDataExposure::class );
/**
 * Permission repository.
 *
 * @var \AiAgentOs\Governance\PermissionRepository $ai_agent_os_perms
 */
$ai_agent_os_perms = ai_agent_os_service( \AiAgentOs\Governance\PermissionRepository::class );
/**
 * Ability inventory.
 *
 * @var \AiAgentOs\Governance\AbilityInventory $ai_agent_os_inventory
 */
$ai_agent_os_inventory = ai_agent_os_service( \AiAgentOs\Governance\AbilityInventory::class );

$ai_agent_os_exposure_data = $ai_agent_os_exposure->describe(
	$ai_agent_os_agent->get_id(),
	$ai_agent_os_agent->masks_pii()
);

$ai_agent_os_sections = array(
	'connect'     => array(
		'label' => __( 'Connect', 'zorem-ai-agent-connector' ),
		'icon'  => 'globe',
	),
	'permissions' => array(
		'label' => __( 'Permissions', 'zorem-ai-agent-connector' ),
		'icon'  => 'shield-check',
	),
	'skills'      => array(
		'label' => __( 'Skills', 'zorem-ai-agent-connector' ),
		'icon'  => 'book-open',
	),
	'access'      => array(
		'label' => __( 'Access & safety', 'zorem-ai-agent-connector' ),
		'icon'  => 'sliders',
	),
	'manage'      => array(
		'label' => __( 'Manage agent', 'zorem-ai-agent-connector' ),
		'icon'  => 'alert-circle',
	),
);

// Opens on Connect, or on Permissions while changes an agent asked for wait there.
$ai_agent_os_drafts       = ai_agent_os_service( \AiAgentOs\Governance\PermissionDrafts::class );
$ai_agent_os_open_section = $ai_agent_os_drafts->has() ? 'permissions' : 'connect';

$ai_agent_os_sections[ $ai_agent_os_open_section ]['active'] = true;
?>
<?php
/*
 * The header card, rebuilt to the design bundle at Z8.
 *
 * It was a thin crumb line: a back link, the name, and one badge. The design
 * gives the screen a proper head — the name at page-title weight with its
 * status beside it, and a meta line naming the three things somebody arriving
 * here wants confirmed before they touch anything: what kind of agent it is,
 * how much it is holding, and which token is live.
 *
 * The token prefix earns its place. It is the only way to tell, from the admin
 * side, whether the credential a client is using is the current one — and it is
 * safe to show because only the first characters are stored in readable form.
 */
require_once __DIR__ . '/agent-status.php';

// Connected or not, as on the agents list; the same helpers, so the two never disagree.
$ai_agent_os_token_apps  = ai_agent_os_recent_token_apps( $ai_agent_os_agent );
$ai_agent_os_head_signed = (array) ( ai_agent_os_service( \AiAgentOs\OAuth\OAuthStore::class )->signed_in_apps()[ $ai_agent_os_agent->get_id() ] ?? array() );
$ai_agent_os_status      = ai_agent_os_agent_status(
	$ai_agent_os_agent,
	array() !== $ai_agent_os_head_signed ? array( $ai_agent_os_agent->get_id() => true ) : array(),
	$ai_agent_os_token_apps
);

// Counted as the Permissions screen lists them: a grant for a tool whose plugin is off is not one the agent holds now.
$ai_agent_os_grant_count = array_sum( \AiAgentOs\Abilities\Agents\GetAgentPermissions::counts( $ai_agent_os_agent->get_id() ) );
?>
<div class="zui-card aaos-agenthead">

	<?php
	$ai_agent_os_back_url = add_query_arg(
		array(
			'page' => 'ai-agent-os',
			'tab'  => 'agent',
		),
		admin_url( 'admin.php' )
	);
	?>
	<a class="aaos-agenthead__back" href="<?php echo esc_url( $ai_agent_os_back_url ); ?>">
		<?php \Zorem\UI\icon( 'arrow-left' ); ?>
		<span><?php esc_html_e( 'All agents', 'zorem-ai-agent-connector' ); ?></span>
	</a>

	<div class="aaos-agenthead__title">
		<h2 class="aaos-agenthead__name"><?php echo esc_html( $ai_agent_os_agent->get_name() ); ?></h2>

		<?php ai_agent_os_render_status( $ai_agent_os_status ); ?>

		<?php // No customer-data tag here, as in PRO: what the agent may see of customers is shown where it is set, under Access & safety. ?>
	</div>

	<p class="aaos-agenthead__meta">
		<?php
		printf(
			/* translators: %s: the agent's type, e.g. "Admin agent". */
			esc_html__( 'Type: %s', 'zorem-ai-agent-connector' ),
			esc_html( \AiAgentOs\Agents\Agent::acts_for_label( $ai_agent_os_agent->get_acts_for() ) )
		);
		?>
		<span class="aaos-agenthead__sep">·</span>
		<span data-aaos-grant-count>
			<?php
			printf(
				esc_html(
					/* translators: %s: number of granted abilities. */
					_n( '%s tool granted', '%s tools granted', $ai_agent_os_grant_count, 'zorem-ai-agent-connector' )
				),
				esc_html( number_format_i18n( $ai_agent_os_grant_count ) )
			);
			?>
		</span>

		<?php if ( 'connected' === $ai_agent_os_status['key'] ) : ?>
			<span class="aaos-agenthead__sep">·</span>
			<span class="aaos-agenthead__apps"><?php esc_html_e( 'Connected apps:', 'zorem-ai-agent-connector' ); ?> <?php ai_agent_os_render_app_chips( $ai_agent_os_head_signed, $ai_agent_os_token_apps ); ?></span>
		<?php endif; ?>

		<?php // The token only when there is one: most agents connect by signing in and never need it. ?>
		<?php if ( $ai_agent_os_agent->get_token_prefix() ) : ?>
			<span class="aaos-agenthead__sep">·</span>
			<?php esc_html_e( 'token', 'zorem-ai-agent-connector' ); ?>
			<code data-aaos-token-prefix><?php echo esc_html( $ai_agent_os_agent->get_token_prefix() . '…' ); ?></code>
		<?php endif; ?>
	</p>

	<?php // "Add agent" and "Export all agents" (Agents OS PRO) are on the agents list, as in PRO. ?>
</div>

<div class="zui-layout" data-aaos-agent>

	<?php ai_agent_os_render_sidebar( $ai_agent_os_sections, $ai_agent_os_agent->get_name() ); ?>

	<div class="zui-content">

		<?php
		// -------------------------------------------------------- Permissions.
		ai_agent_os_section_open( 'permissions', 'permissions' === $ai_agent_os_open_section );

		// Changes the agent asked for over MCP, waiting for a person (PermissionDrafts).
		$ai_agent_os_draft_rows    = $ai_agent_os_drafts->describe();
		$ai_agent_os_draft_refused = $ai_agent_os_drafts->get()['refused'];
		$ai_agent_os_draft_map     = array_column( $ai_agent_os_draft_rows, 'to', 'ability' );
		require __DIR__ . '/permission-draft.php';

		require __DIR__ . '/permission-matrix.php';
		ai_agent_os_section_close();

		// ------------------------------------------------------------- Skills.
		ai_agent_os_section_open( 'skills' );
		require __DIR__ . '/agent-skills.php';
		ai_agent_os_section_close();

		// ------------------------------------------------------------ Connect.
		ai_agent_os_section_open( 'connect', 'connect' === $ai_agent_os_open_section );
		require __DIR__ . '/agent-connect.php';
		ai_agent_os_section_close();

		// ---------------------------------------------------- Access & safety.
		ai_agent_os_section_open( 'access' );
		require __DIR__ . '/agent-access.php';
		ai_agent_os_section_close();

		// ------------------------------------------------------- Manage agent.
		ai_agent_os_section_open( 'manage' );
		require __DIR__ . '/agent-manage.php';
		ai_agent_os_section_close();

		?>

	</div>
</div>

<?php
// --------------------------------------------------------------- Modals.
ai_agent_os_confirm_modal(
	array(
		'id'      => 'aaos-agent-revoke',
		'title'   => __( 'Revoke this agent?', 'zorem-ai-agent-connector' ),
		'body'    => __( 'Its token stops working immediately and any client connected as this agent will start failing. Its permissions are kept, so you can reactivate it later.', 'zorem-ai-agent-connector' ),
		'confirm' => __( 'Revoke agent', 'zorem-ai-agent-connector' ),
		'action'  => 'revoke-agent',
	)
);

ai_agent_os_confirm_modal(
	array(
		'id'      => 'aaos-agent-revoke-all',
		'title'   => __( 'Revoke every permission?', 'zorem-ai-agent-connector' ),
		'body'    => __( 'This agent will be left holding nothing. Every tool disappears from its client at the next connection, and you would have to grant them back yourself.', 'zorem-ai-agent-connector' ),
		'confirm' => __( 'Revoke all permissions', 'zorem-ai-agent-connector' ),
		'action'  => 'revoke-all-permissions',
	)
);

ai_agent_os_confirm_modal(
	array(
		'id'      => 'aaos-agent-rotate',
		'title'   => __( 'Issue a new token?', 'zorem-ai-agent-connector' ),
		'body'    => __( 'The current token stops working the moment the new one is issued. Any client still using it will start failing, and nothing on this screen will explain why — so have the client’s configuration open before you continue.', 'zorem-ai-agent-connector' ),
		'note'    => __( 'The new token is shown in the Token section, once. It cannot be recovered afterwards.', 'zorem-ai-agent-connector' ),
		'confirm' => __( 'Issue new token', 'zorem-ai-agent-connector' ),
		'tone'    => 'primary',
		'action'  => 'rotate-token',
	)
);


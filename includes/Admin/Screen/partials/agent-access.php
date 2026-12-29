<?php
/**
 * Access & safety: expiry, who the agent acts for, customer-data masking and
 * destructive abilities. One form, one Save.
 *
 * @package AiAgentOs
 *
 * @var \AiAgentOs\Agents\Agent $ai_agent_os_agent         The agent.
 * @var array<string, mixed>   $ai_agent_os_exposure_data Effective customer-data exposure.
 */

defined( 'ABSPATH' ) || exit;

$ai_agent_os_expires = (string) ( $ai_agent_os_agent->get_expires_at() ?? '' );

if ( '' !== $ai_agent_os_expires ) {
	// Stored in UTC; the field shows the store's own date.
	$ai_agent_os_expires = (string) wp_date( 'Y-m-d', (int) strtotime( $ai_agent_os_expires . ' UTC' ) );
}

// A regular agent is stored as public or partner, which work the same: it keeps the one it has.
$ai_agent_os_regular = \AiAgentOs\Agents\Agent::ACTS_FOR_ADMIN === $ai_agent_os_agent->get_acts_for() ? \AiAgentOs\Agents\Agent::ACTS_FOR_PUBLIC : $ai_agent_os_agent->get_acts_for();

/*
 * The type, masking and destructive switches need a site administrator
 * (AgentsController refuses a save that carries them otherwise). For anyone
 * else they show as disabled, and admin.js sends no disabled field, so a
 * manager who changes only Expires can still save.
 */
$ai_agent_os_site_admin = current_user_can( 'manage_options' );
$ai_agent_os_admin_only = $ai_agent_os_site_admin ? '' : __( 'Only a site administrator can change this.', 'zorem-ai-agent-connector' );
$ai_agent_os_pii_help   = trim( (string) $ai_agent_os_exposure_data['detail'] . ' ' . $ai_agent_os_admin_only );
?>

<?php // The form starts above the header, so the header's Save button is inside it. ?>
<form class="aaos-settings-form" data-aaos-agent-form
	data-aaos-endpoint="/agent"
	data-aaos-method="put">


<?php
ai_agent_os_section_header(
	__( 'Access & safety', 'zorem-ai-agent-connector' ),
	__( 'When it stops, who uses it, and what it may never do.', 'zorem-ai-agent-connector' ),
	true
);
?>

	<div class="zui-card aaos-access">
		<?php
		ai_agent_os_render_fields(
			array(
				'expires_at'          => array(
					'type'    => 'date',
					'title'   => __( 'Expires', 'zorem-ai-agent-connector' ),
					'desc'    => __( 'Optional. The agent stops working after this date.', 'zorem-ai-agent-connector' ),
					'tooltip' => __( 'An expired agent keeps its permissions and history. Clear the date to switch it back on.', 'zorem-ai-agent-connector' ),
					'value'   => $ai_agent_os_expires,
				),
				'acts_for'            => array(
					'type'     => 'segmented',
					'title'    => __( 'Type', 'zorem-ai-agent-connector' ),
					'desc'     => __( 'Regular suits most agents. Choose Admin only for you and your team.', 'zorem-ai-agent-connector' ),
					'tooltip'  => __( 'Regular agents get masked customer data by default, cannot read internal Website Brain knowledge, and cannot be given full administrator access. Choose Admin agent only for you and your team.', 'zorem-ai-agent-connector' ),
					'options'  => array(
						\AiAgentOs\Agents\Agent::ACTS_FOR_ADMIN => __( 'Admin agent', 'zorem-ai-agent-connector' ),
						$ai_agent_os_regular => __( 'Regular agent', 'zorem-ai-agent-connector' ),
					),
					'value'    => $ai_agent_os_agent->get_acts_for(),
					'disabled' => ! $ai_agent_os_site_admin,
					'help'     => $ai_agent_os_admin_only,
				),
				'pii_masked'          => array(
					'type'     => 'toggle',
					'title'    => __( 'Mask customer personal data', 'zorem-ai-agent-connector' ),
					'desc'     => __( 'Hide customers’ names, emails, phone numbers and addresses.', 'zorem-ai-agent-connector' ),
					'tooltip'  => __( 'Customer names, emails, phone numbers and addresses come back as [masked] in order and customer answers. On by default for regular agents.', 'zorem-ai-agent-connector' ),
					'help'     => $ai_agent_os_pii_help,
					'value'    => $ai_agent_os_agent->masks_pii(),
					'disabled' => ! $ai_agent_os_site_admin,
				),
				'destructive_enabled' => array(
					'type'     => 'toggle',
					'title'    => __( 'Allow destructive abilities', 'zorem-ai-agent-connector' ),
					'desc'     => __( 'Let it delete, cancel or refund things.', 'zorem-ai-agent-connector' ),
					'tooltip'  => __( 'These actions cannot easily be undone. With this off, the agent cannot run them even if they are granted on Permissions.', 'zorem-ai-agent-connector' ),
					'value'    => $ai_agent_os_agent->allows_destructive(),
					'disabled' => ! $ai_agent_os_site_admin,
					'help'     => $ai_agent_os_admin_only,
				),
			)
		);
		?>
	</div>
</form>

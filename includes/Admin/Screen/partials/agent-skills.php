<?php
/**
 * An agent's Skills: which of the site's skills it has.
 *
 * One checkbox per skill and one Save. Each assigned skill says whether it is
 * actually sent, because a skill that names tools reaches only an agent that
 * can use one of them, and a skill held back with no word about it reads as a
 * skill the AI is ignoring.
 *
 * @package AiAgentOs
 *
 * @var \AiAgentOs\Agents\Agent $ai_agent_os_agent The agent.
 */

defined( 'ABSPATH' ) || exit;

/**
 * Skill storage.
 *
 * @var \AiAgentOs\Skills\SkillRepository $ai_agent_os_skill_repo
 */
$ai_agent_os_skill_repo = ai_agent_os_service( \AiAgentOs\Skills\SkillRepository::class );

/**
 * Which skills reach an agent.
 *
 * @var \AiAgentOs\Skills\SkillResolver $ai_agent_os_skill_resolver
 */
$ai_agent_os_skill_resolver = ai_agent_os_service( \AiAgentOs\Skills\SkillResolver::class );

$ai_agent_os_skill_all      = $ai_agent_os_skill_repo->all();
$ai_agent_os_skill_assigned = $ai_agent_os_skill_repo->assigned_ids( $ai_agent_os_agent );
$ai_agent_os_skill_limit    = $ai_agent_os_skill_repo->limit();

$ai_agent_os_skill_tab_url = add_query_arg(
	array(
		'page' => 'ai-agent-os',
		'tab'  => 'skills',
	),
	admin_url( 'admin.php' )
);

$ai_agent_os_skill_why = array(
	'tools' => __( 'Not sent: this agent cannot use any of the tools the skill is for.', 'zorem-ai-agent-connector' ),
	'limit' => __( 'Not sent: Zorem AI Agent Connector sends one skill. AI Agent OS PRO sends them all.', 'zorem-ai-agent-connector' ),
);
?>
<form class="aaos-skills-form" data-aaos-skill-assign
	data-aaos-endpoint="/agent/skills"
	data-aaos-limit="<?php echo esc_attr( (string) $ai_agent_os_skill_limit ); ?>">

<?php
ai_agent_os_section_header(
	__( 'Skills', 'zorem-ai-agent-connector' ),
	__( 'Instructions your AI app receives when it connects as this agent. They guide how it works and never change its permissions.', 'zorem-ai-agent-connector' ),
	array() !== $ai_agent_os_skill_all
);
?>

	<?php if ( array() === $ai_agent_os_skill_all ) : ?>
		<div class="zui-card">
			<div class="aaos-empty">
				<p class="aaos-empty__text"><?php esc_html_e( 'No skills written yet.', 'zorem-ai-agent-connector' ); ?></p>
				<p class="aaos-empty__hint">
					<a href="<?php echo esc_url( $ai_agent_os_skill_tab_url ); ?>"><?php esc_html_e( 'Write a skill on the Skills tab', 'zorem-ai-agent-connector' ); ?></a>
				</p>
			</div>
		</div>
	<?php else : ?>
		<div class="zui-card aaos-aligned aaos-skillpick">
			<?php
			$ai_agent_os_skill_fields = array();

			foreach ( $ai_agent_os_skill_all as $ai_agent_os_skill ) {
				$ai_agent_os_skill_on   = in_array( $ai_agent_os_skill->get_id(), $ai_agent_os_skill_assigned, true );
				$ai_agent_os_skill_held = $ai_agent_os_skill_on ? $ai_agent_os_skill_resolver->held_back( $ai_agent_os_agent, $ai_agent_os_skill ) : null;
				$ai_agent_os_skill_desc = $ai_agent_os_skill->get_description();

				// A ticked skill that is not sent says so, after its description, so it never looks ignored.
				if ( null !== $ai_agent_os_skill_held ) {
					$ai_agent_os_skill_desc = trim( $ai_agent_os_skill_desc . ' ' . ( $ai_agent_os_skill_why[ $ai_agent_os_skill_held ] ?? '' ) );
				}

				$ai_agent_os_skill_fields[ 'skill_' . $ai_agent_os_skill->get_id() ] = array(
					'type'  => 'toggle',
					'title' => $ai_agent_os_skill->get_title(),
					'desc'  => $ai_agent_os_skill_desc,
					'class' => null !== $ai_agent_os_skill_held ? 'aaos-skillpick__row is-held' : 'aaos-skillpick__row',
					'value' => $ai_agent_os_skill_on,
				);
			}

			ai_agent_os_render_fields( $ai_agent_os_skill_fields );
			?>
		</div>

		<p class="aaos-muted aaos-skillpick__foot">
			<?php if ( $ai_agent_os_skill_limit > 0 ) : ?>
				<?php
				printf(
					esc_html(
						/* translators: %d: most skills an agent may have. */
						_n( 'Zorem AI Agent Connector sends %d skill to the agent. AI Agent OS PRO sends as many as you assign.', 'Zorem AI Agent Connector sends %d skills to the agent. AI Agent OS PRO sends as many as you assign.', $ai_agent_os_skill_limit, 'zorem-ai-agent-connector' )
					),
					(int) $ai_agent_os_skill_limit
				);
				?>
			<?php endif; ?>
			<a href="<?php echo esc_url( $ai_agent_os_skill_tab_url ); ?>"><?php esc_html_e( 'Write or edit skills', 'zorem-ai-agent-connector' ); ?></a>
		</p>
	<?php endif; ?>
</form>

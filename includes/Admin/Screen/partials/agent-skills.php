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
	'limit' => __( 'Not sent: Zorem Agents OS sends one skill. Zorem Agents OS Pro sends them all.', 'zorem-ai-agent-connector' ),
);
?>
<form class="aaos-skills-form" data-aaos-skill-assign
data-aaos-endpoint="/agent/skills"
data-aaos-limit="<?php echo esc_attr( (string) $ai_agent_os_skill_limit ); ?>">

<?php
ai_agent_os_section_header(
	__( 'Skills', 'zorem-ai-agent-connector' ),
	__( 'Instructions this agent’s AI app receives when it connects. They guide how it works and never change its permissions.', 'zorem-ai-agent-connector' ),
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
		<?php
		/*
		 * As in AI Agent OS PRO: skills the agent can use are tick cards; skills
		 * for tools it cannot use sit under "Needs permission", locked.
		 */
		$ai_agent_os_skill_lists = array(
			'ready'  => array(),
			'locked' => array(),
		);

		foreach ( $ai_agent_os_skill_all as $ai_agent_os_skill ) {
			$ai_agent_os_skill_id     = $ai_agent_os_skill->get_id();
			$ai_agent_os_skill_on     = in_array( $ai_agent_os_skill_id, $ai_agent_os_skill_assigned, true );
			$ai_agent_os_skill_held   = $ai_agent_os_skill_resolver->held_back( $ai_agent_os_agent, $ai_agent_os_skill );
			$ai_agent_os_skill_locked = 'tools' === $ai_agent_os_skill_held && ! $ai_agent_os_skill_on;
			$ai_agent_os_skill_input  = array( 'name' => 'skill_' . $ai_agent_os_skill_id );

			if ( $ai_agent_os_skill_on ) {
				$ai_agent_os_skill_input['checked'] = 'checked';
			}

			$ai_agent_os_skill_lists[ $ai_agent_os_skill_locked ? 'locked' : 'ready' ][] = array(
				'id'          => $ai_agent_os_skill_id,
				'title'       => $ai_agent_os_skill->get_title(),
				'description' => $ai_agent_os_skill_locked ? trim( $ai_agent_os_skill_why['tools'] . ' ' . $ai_agent_os_skill->get_description() ) : $ai_agent_os_skill->get_description(),
				'from'        => '',
				'needs'       => array(),
				'turn_on'     => '',
				'can_turn_on' => false,
				'locked'      => $ai_agent_os_skill_locked,
				'not_sent'    => $ai_agent_os_skill_on && null !== $ai_agent_os_skill_held ? (string) ( $ai_agent_os_skill_why[ $ai_agent_os_skill_held ] ?? '' ) : '',
				'row_attrs'   => array( 'data-aaos-skill-id' => (string) $ai_agent_os_skill_id ),
				'input_attrs' => $ai_agent_os_skill_input,
			);
		}
		?>
		<div class="zui-card aaos-skillpick">
			<div class="aaos-skillpick__body">
			<?php foreach ( array_filter( $ai_agent_os_skill_lists ) as $ai_agent_os_skill_list => $ai_agent_os_skill_rows ) : ?>
				<?php if ( 'locked' === $ai_agent_os_skill_list ) : ?>
					<p class="aaos-nskills__title"><?php esc_html_e( 'Needs permission', 'zorem-ai-agent-connector' ); ?></p>
				<?php endif; ?>
				<div class="aaos-nskills__list">
					<?php
					foreach ( $ai_agent_os_skill_rows as $ai_agent_os_row ) {
						require __DIR__ . '/skill-row.php';
					}
					?>
				</div>
			<?php endforeach; ?>
			</div>
			<div class="zui-card__foot aaos-skillpick__foot">
				<span class="zui-card__foot-note">
					<?php
					if ( $ai_agent_os_skill_limit > 0 ) {
						printf(
							esc_html(
								/* translators: %d: most skills an agent may have. */
								_n( 'Zorem Agents OS sends %d skill to the agent. Zorem Agents OS Pro sends as many as you assign.', 'Zorem Agents OS sends %d skills to the agent. Zorem Agents OS Pro sends as many as you assign.', $ai_agent_os_skill_limit, 'zorem-ai-agent-connector' )
							),
							(int) $ai_agent_os_skill_limit
						);
					} else {
						esc_html_e( 'Skills are written and edited on the Skills tab.', 'zorem-ai-agent-connector' );
					}
					?>
				</span>
				<a class="zui-btn zui-btn-secondary" href="<?php echo esc_url( $ai_agent_os_skill_tab_url ); ?>">
					<?php \Zorem\UI\icon( 'edit' ); ?>
					<span><?php esc_html_e( 'Write or edit skills', 'zorem-ai-agent-connector' ); ?></span>
				</a>
			</div>
		</div>
<?php endif; ?>
</form>

<?php
/**
 * The Skills tab: the skills you have written, and the editor.
 *
 * Built from what the retired Skills feature taught (SKILLS-FEATURE-REMOVED.md):
 * lead with writing a skill, make every row open its text, say plainly that
 * skills are optional and never change permissions, and keep internal codes
 * off the screen. There are no generated drafts and nothing to review — a
 * skill is what an administrator wrote, and it is live once saved.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/../partials/services.php';
require_once __DIR__ . '/../partials/modal.php';
require_once __DIR__ . '/../renderer.php';
require_once __DIR__ . '/../section-map.php';
require_once __DIR__ . '/../partials/locked.php';

$ai_agent_os_sk_request = new WP_REST_Request( 'GET', '/' . \AiAgentOs\Mcp\Routes::ADMIN_NAMESPACE . '/skills' );
$ai_agent_os_sk_request->set_header( 'X-WP-Nonce', wp_create_nonce( 'wp_rest' ) );
$ai_agent_os_sk_response = rest_do_request( $ai_agent_os_sk_request );
$ai_agent_os_sk_data     = $ai_agent_os_sk_response->is_error() ? array() : (array) $ai_agent_os_sk_response->get_data();
$ai_agent_os_sk_items    = (array) ( $ai_agent_os_sk_data['items'] ?? array() );
$ai_agent_os_sk_limit    = (int) ( $ai_agent_os_sk_data['limit'] ?? 0 );
$ai_agent_os_sk_can_add  = ! empty( $ai_agent_os_sk_data['can_add'] );

// Only an administrator writes skills (SkillsController); others may read them here.
$ai_agent_os_sk_can_edit = current_user_can( 'manage_options' );

/**
 * Ability inventory.
 *
 * @var \AiAgentOs\Governance\AbilityInventory $ai_agent_os_sk_inventory
 */
$ai_agent_os_sk_inventory = ai_agent_os_service( \AiAgentOs\Governance\AbilityInventory::class );
$ai_agent_os_sk_tools     = array();

foreach ( $ai_agent_os_sk_inventory->grantable() as $ai_agent_os_sk_name => $ai_agent_os_sk_ability ) {
	$ai_agent_os_sk_tools[ (string) $ai_agent_os_sk_name ] = \AiAgentOs\Governance\AbilityLabels::ability( (string) $ai_agent_os_sk_name, (string) $ai_agent_os_sk_ability->get_label() );
}

asort( $ai_agent_os_sk_tools, SORT_NATURAL | SORT_FLAG_CASE );

$ai_agent_os_sk_agents_url = add_query_arg(
	array(
		'page' => 'ai-agent-os',
		'tab'  => 'agent',
		'view' => 'agent',
	),
	admin_url( 'admin.php' )
);
?>
<div class="zui-layout zui-layout--full">
	<div class="zui-content zui-content--full aaos-skills">

		<div class="zui-section-header">
			<div class="zui-section-header__main">
				<div class="zui-section-header__text">
					<h2 class="zui-section-header__title"><?php esc_html_e( 'Skills', 'zorem-ai-agent-connector' ); ?></h2>
					<p class="zui-section-header__sub"><?php esc_html_e( 'Rules and steps your agent should follow. They never change permissions.', 'zorem-ai-agent-connector' ); ?></p>
				</div>
			</div>
			<?php if ( $ai_agent_os_sk_can_edit ) : ?>
				<div class="zui-section-header__actions">
					<button type="button" class="zui-btn zui-btn-primary" data-aaos-skill-new <?php disabled( ! $ai_agent_os_sk_can_add ); ?>>
						<?php \Zorem\UI\icon( 'plus' ); ?>
						<span><?php esc_html_e( 'Write a skill', 'zorem-ai-agent-connector' ); ?></span>
					</button>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( ! $ai_agent_os_sk_can_add && $ai_agent_os_sk_limit > 0 ) : ?>
			<div class="zui-note zui-note--info aaos-skills__limit">
				<?php
				printf(
					esc_html(
						/* translators: %d: most skills allowed. */
						_n( 'Zorem AI Agent Connector includes %d skill, and you have written it. Edit it to change what your agent is told, or get unlimited skills with AI Agent OS PRO.', 'Zorem AI Agent Connector includes %d skills, and you have written them. Edit one to change what your agent is told, or get unlimited skills with AI Agent OS PRO.', $ai_agent_os_sk_limit, 'zorem-ai-agent-connector' )
					),
					(int) $ai_agent_os_sk_limit
				);
				?>
				<a href="<?php echo esc_url( ai_agent_os_upgrade_url( 'skills-limit' ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Upgrade to PRO', 'zorem-ai-agent-connector' ); ?></a>
			</div>
		<?php endif; ?>

		<div class="aaos-tablecard">
			<?php if ( array() === $ai_agent_os_sk_items ) : ?>
				<div class="aaos-empty">
					<p class="aaos-empty__text"><?php esc_html_e( 'No skills yet.', 'zorem-ai-agent-connector' ); ?></p>
					<p class="aaos-empty__hint"><?php esc_html_e( 'Write down a rule your agents should follow, for example: “Before creating a return, ask the customer for the reason and the order number.”', 'zorem-ai-agent-connector' ); ?></p>
				</div>
			<?php else : ?>
				<div class="aaos-tablecard__scroll">
					<table class="aaos-atable aaos-skilltable">
						<thead>
							<tr>
								<th><?php esc_html_e( 'Skill', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Agents', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Sent to', 'zorem-ai-agent-connector' ); ?></th>
								<th><?php esc_html_e( 'Last changed', 'zorem-ai-agent-connector' ); ?></th>
								<th class="aaos-atable__actions"><?php esc_html_e( 'Actions', 'zorem-ai-agent-connector' ); ?></th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( $ai_agent_os_sk_items as $ai_agent_os_sk ) : ?>
								<?php
								$ai_agent_os_sk_id     = (int) $ai_agent_os_sk['id'];
								$ai_agent_os_sk_on     = (array) ( $ai_agent_os_sk['agents'] ?? array() );
								$ai_agent_os_sk_wanted = count( (array) ( $ai_agent_os_sk['abilities'] ?? array() ) );
								?>
								<tr>
									<td class="aaos-atable__name">
										<button type="button" class="aaos-linkbtn" data-aaos-skill-open="<?php echo esc_attr( (string) $ai_agent_os_sk_id ); ?>">
											<?php echo esc_html( (string) $ai_agent_os_sk['title'] ); ?>
										</button>
										<?php if ( '' !== (string) $ai_agent_os_sk['description'] ) : ?>
											<div class="aaos-atable__muted"><?php echo esc_html( (string) $ai_agent_os_sk['description'] ); ?></div>
										<?php endif; ?>
									</td>
									<td>
										<?php if ( array() === $ai_agent_os_sk_on ) : ?>
											<span class="aaos-atable__muted"><?php esc_html_e( 'Not assigned yet', 'zorem-ai-agent-connector' ); ?></span>
										<?php else : ?>
											<?php foreach ( $ai_agent_os_sk_on as $ai_agent_os_sk_i => $ai_agent_os_sk_agent ) : ?>
												<?php echo $ai_agent_os_sk_i > 0 ? esc_html( ', ' ) : ''; ?>
												<a href="
												<?php
												echo esc_url(
													add_query_arg(
														array(
															'agent'   => (int) $ai_agent_os_sk_agent['id'],
															'section' => 'skills',
														),
														$ai_agent_os_sk_agents_url
													)
												);
												?>
															"><?php echo esc_html( (string) $ai_agent_os_sk_agent['name'] ); ?></a>
											<?php endforeach; ?>
										<?php endif; ?>
									</td>
									<td class="aaos-atable__muted">
										<?php
										if ( 0 === $ai_agent_os_sk_wanted ) {
											esc_html_e( 'Every agent it is assigned to', 'zorem-ai-agent-connector' );
										} else {
											printf(
												esc_html(
													/* translators: %s: number of tools. */
													_n( 'Agents that can use its %s tool', 'Agents that can use one of its %s tools', $ai_agent_os_sk_wanted, 'zorem-ai-agent-connector' )
												),
												esc_html( number_format_i18n( $ai_agent_os_sk_wanted ) )
											);
										}
										?>
									</td>
									<td class="aaos-atable__muted"><?php echo esc_html( ai_agent_os_local_datetime( (string) $ai_agent_os_sk['updated_at'] ) ); ?></td>
									<td class="aaos-atable__actions">
										<?php if ( $ai_agent_os_sk_can_edit ) : ?>
											<div class="zui-actions">
												<button type="button" class="zui-actions-toggle" aria-haspopup="true" aria-expanded="false" aria-label="<?php esc_attr_e( 'Actions', 'zorem-ai-agent-connector' ); ?>"><?php \Zorem\UI\icon( 'more-vertical' ); ?></button>
												<div class="zui-actions-menu" hidden role="menu">
													<button type="button" class="zui-actions-item" role="menuitem" data-aaos-skill-open="<?php echo esc_attr( (string) $ai_agent_os_sk_id ); ?>"><?php \Zorem\UI\icon( 'edit' ); ?><span><?php esc_html_e( 'Edit', 'zorem-ai-agent-connector' ); ?></span></button>
													<button type="button" class="zui-actions-item zui-actions-item--danger" role="menuitem" data-zui-modal-toggle="aaos-skill-delete" data-aaos-skill-id="<?php echo esc_attr( (string) $ai_agent_os_sk_id ); ?>" data-aaos-agent-name="<?php echo esc_attr( (string) $ai_agent_os_sk['title'] ); ?>"><?php \Zorem\UI\icon( 'trash-2' ); ?><span><?php esc_html_e( 'Delete', 'zorem-ai-agent-connector' ); ?></span></button>
												</div>
											</div>
										<?php endif; ?>
									</td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php endif; ?>
		</div>

	</div>
</div>

<?php
/*
 * The skills as data for the editor, so opening one fills the form without a
 * request. In an attribute rather than a script tag: the screen prints no
 * script tags, everything else goes through the enqueue API.
 */
?>
<div hidden data-aaos-skills-data="<?php echo esc_attr( (string) wp_json_encode( array_values( $ai_agent_os_sk_items ) ) ); ?>"></div>

<div class="zui-modal aaos-skill-editor" id="aaos-skill-editor" hidden>
	<div class="zui-modal__backdrop" data-zui-modal-close></div>
	<div class="zui-modal__dialog" role="dialog" aria-modal="true" aria-labelledby="aaos-skill-editor-title">
		<form data-aaos-skill-form>
			<input type="hidden" name="id" value="">
			<div class="zui-modal__head">
				<div>
					<h3 class="zui-modal__title" id="aaos-skill-editor-title"
						data-aaos-title-new="<?php esc_attr_e( 'Write a skill', 'zorem-ai-agent-connector' ); ?>"
						data-aaos-title-edit="<?php esc_attr_e( 'Edit skill', 'zorem-ai-agent-connector' ); ?>"><?php esc_html_e( 'Write a skill', 'zorem-ai-agent-connector' ); ?></h3>
				</div>
				<button type="button" class="zui-modal__close" data-zui-modal-close aria-label="<?php esc_attr_e( 'Close', 'zorem-ai-agent-connector' ); ?>"><?php \Zorem\UI\icon( 'x' ); ?></button>
			</div>

			<div class="zui-modal__body aaos-skill-editor__body">
				<p class="aaos-field">
					<label class="aaos-field__label" for="aaos-skill-title"><?php esc_html_e( 'Title', 'zorem-ai-agent-connector' ); ?></label>
					<input type="text" class="zui-input" id="aaos-skill-title" name="title" maxlength="<?php echo esc_attr( (string) \AiAgentOs\Skills\Skill::MAX_TITLE ); ?>" required <?php disabled( ! $ai_agent_os_sk_can_edit ); ?>>
				</p>
				<p class="aaos-field">
					<label class="aaos-field__label" for="aaos-skill-description"><?php esc_html_e( 'Short description (optional)', 'zorem-ai-agent-connector' ); ?></label>
					<input type="text" class="zui-input" id="aaos-skill-description" name="description" maxlength="<?php echo esc_attr( (string) \AiAgentOs\Skills\Skill::MAX_DESCRIPTION ); ?>" <?php disabled( ! $ai_agent_os_sk_can_edit ); ?>>
				</p>
				<p class="aaos-field">
					<label class="aaos-field__label" for="aaos-skill-content"><?php esc_html_e( 'Instructions', 'zorem-ai-agent-connector' ); ?></label>
					<textarea class="zui-textarea aaos-skill-editor__content" id="aaos-skill-content" name="content" rows="12" maxlength="<?php echo esc_attr( (string) \AiAgentOs\Skills\Skill::MAX_CONTENT ); ?>" required <?php disabled( ! $ai_agent_os_sk_can_edit ); ?>></textarea>
					<span class="aaos-field__hint">
						<?php
						printf(
							/* translators: 1: characters sent when an app connects, 2: most characters allowed. */
							esc_html__( 'Plain text or Markdown. The first %1$s characters are sent to the AI app when it connects; the full text, up to %2$s characters, stays readable.', 'zorem-ai-agent-connector' ),
							esc_html( number_format_i18n( \AiAgentOs\Skills\Skill::EXCERPT_LENGTH ) ),
							esc_html( number_format_i18n( \AiAgentOs\Skills\Skill::MAX_CONTENT ) )
						);
						?>
					</span>
				</p>

				<details class="aaos-skill-editor__tools">
					<summary><?php esc_html_e( 'Only for agents that can use certain tools (optional)', 'zorem-ai-agent-connector' ); ?></summary>
					<p class="aaos-muted"><?php esc_html_e( 'Leave all unticked to send the skill to every agent it is assigned to. Tick tools to send it only to agents allowed to use at least one of them. This never gives an agent a tool.', 'zorem-ai-agent-connector' ); ?></p>
					<div class="aaos-skill-editor__toollist">
						<?php foreach ( $ai_agent_os_sk_tools as $ai_agent_os_sk_name => $ai_agent_os_sk_label ) : ?>
							<label class="aaos-skill-editor__tool">
								<input type="checkbox" name="abilities[]" value="<?php echo esc_attr( (string) $ai_agent_os_sk_name ); ?>" <?php disabled( ! $ai_agent_os_sk_can_edit ); ?>>
								<span><?php echo esc_html( (string) $ai_agent_os_sk_label ); ?></span>
								<code><?php echo esc_html( (string) $ai_agent_os_sk_name ); ?></code>
							</label>
						<?php endforeach; ?>
					</div>
				</details>
			</div>

			<div class="zui-modal__foot">
				<div class="zui-modal__actions">
					<button type="button" class="zui-btn zui-btn-ghost" data-zui-modal-close><?php esc_html_e( 'Cancel', 'zorem-ai-agent-connector' ); ?></button>
					<?php if ( $ai_agent_os_sk_can_edit ) : ?>
						<button type="submit" class="zui-btn zui-btn-primary"><?php esc_html_e( 'Save skill', 'zorem-ai-agent-connector' ); ?></button>
					<?php endif; ?>
				</div>
			</div>
		</form>
	</div>
</div>

<?php
ai_agent_os_confirm_modal(
	array(
		'id'      => 'aaos-skill-delete',
		'title'   => __( 'Delete this skill?', 'zorem-ai-agent-connector' ),
		'body'    => __( 'It is taken off every agent that has it, and AI apps stop receiving it at their next connection. This cannot be undone.', 'zorem-ai-agent-connector' ),
		'confirm' => __( 'Delete skill', 'zorem-ai-agent-connector' ),
		'action'  => 'delete-skill',
	)
);

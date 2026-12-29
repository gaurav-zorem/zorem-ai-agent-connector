<?php
/**
 * One skill to tick, as a short row: its name, the plugin it comes from, "Turn
 * on" while its permissions are off, and its description behind an "i".
 *
 * Shared by Add Agent (step 4) and an agent's Skills page.
 *
 * @package AiAgentOs
 *
 * @var array<string, mixed> $ai_agent_os_row {
 *     The skill.
 *
 *     @type int                   $id          Skill id.
 *     @type string                $title       Name.
 *     @type string                $description Description.
 *     @type string                $from        Plugin it comes from, short; '' for none.
 *     @type array                 $needs       Permissions "Turn on" switches on, from SkillNeeds.
 *     @type string                $turn_on     The "Turn on" button's data attribute.
 *     @type bool                  $can_turn_on Whether that button shows now.
 *     @type bool                  $locked      Whether it cannot be ticked yet.
 *     @type string                $not_sent    Why a ticked skill is not sent; '' when it is.
 *     @type array<string, string> $row_attrs   More attributes for the row.
 *     @type array<string, string> $input_attrs More attributes for the checkbox.
 * }
 */

defined( 'ABSPATH' ) || exit;

$ai_agent_os_row_about = 'aaos-nskill-about-' . (int) $ai_agent_os_row['id'];
$ai_agent_os_row_text  = trim( $ai_agent_os_row['not_sent'] . ' ' . $ai_agent_os_row['description'] );
?>
<div class="zui-list-row aaos-nskill<?php echo $ai_agent_os_row['locked'] ? ' is-disabled' : ''; ?>"
	data-aaos-skill-needs="<?php echo esc_attr( (string) wp_json_encode( array_values( $ai_agent_os_row['needs'] ) ) ); ?>"
	<?php foreach ( $ai_agent_os_row['row_attrs'] as $ai_agent_os_attr => $ai_agent_os_attr_value ) : ?>
		<?php echo esc_attr( $ai_agent_os_attr ); ?>="<?php echo esc_attr( $ai_agent_os_attr_value ); ?>"
	<?php endforeach; ?>>
	<label class="zui-checkbox aaos-nskill__pick">
		<input type="checkbox" class="zui-checkbox__input"
			<?php foreach ( $ai_agent_os_row['input_attrs'] as $ai_agent_os_attr => $ai_agent_os_attr_value ) : ?>
				<?php echo esc_attr( $ai_agent_os_attr ); ?>="<?php echo esc_attr( $ai_agent_os_attr_value ); ?>"
			<?php endforeach; ?>
			<?php disabled( $ai_agent_os_row['locked'] ); ?>>
		<span class="zui-checkbox__box"></span>
		<span class="aaos-nskill__lock"><?php \Zorem\UI\icon( 'lock' ); ?></span>
		<span class="aaos-nskill__text">
			<span class="aaos-nskill__name" title="<?php echo esc_attr( $ai_agent_os_row['title'] ); ?>"><?php echo esc_html( $ai_agent_os_row['title'] ); ?></span>
			<?php if ( '' !== $ai_agent_os_row['not_sent'] ) : ?>
				<span class="zui-badge zui-badge--warning aaos-nskill__from"><?php esc_html_e( 'Not sent', 'zorem-ai-agent-connector' ); ?></span>
			<?php elseif ( '' !== $ai_agent_os_row['from'] ) : ?>
				<span class="zui-badge zui-badge--info aaos-nskill__from" title="<?php echo esc_attr( $ai_agent_os_row['from'] ); ?>"><?php echo esc_html( $ai_agent_os_row['from'] ); ?></span>
			<?php endif; ?>
		</span>
	</label>
	<button type="button" class="zui-btn zui-btn-secondary aaos-btn--sm" <?php echo esc_attr( $ai_agent_os_row['turn_on'] ); ?>
		<?php /* translators: %s: skill name. */ ?>
		aria-label="<?php echo esc_attr( sprintf( __( 'Turn on %s', 'zorem-ai-agent-connector' ), $ai_agent_os_row['title'] ) ); ?>"
		<?php echo $ai_agent_os_row['can_turn_on'] ? '' : 'hidden'; ?>>
		<?php esc_html_e( 'Turn on', 'zorem-ai-agent-connector' ); ?>
	</button>
	<?php if ( '' !== $ai_agent_os_row_text || array() !== $ai_agent_os_row['needs'] ) : ?>
		<button type="button" class="aaos-nskill__info" data-aaos-skill-info aria-expanded="false" aria-controls="<?php echo esc_attr( $ai_agent_os_row_about ); ?>"
			<?php /* translators: %s: skill name. */ ?>
			aria-label="<?php echo esc_attr( sprintf( __( 'About %s', 'zorem-ai-agent-connector' ), $ai_agent_os_row['title'] ) ); ?>">
			<?php \Zorem\UI\icon( 'info' ); ?>
		</button>
		<div class="aaos-nskill__about" id="<?php echo esc_attr( $ai_agent_os_row_about ); ?>" hidden>
			<?php echo esc_html( $ai_agent_os_row_text ); ?>
			<?php if ( array() !== $ai_agent_os_row['needs'] ) : ?>
				<span class="aaos-nskill__turns-on">
					<?php
					/* translators: %s: list of permissions. */
					echo esc_html( sprintf( __( 'Turns on: %s', 'zorem-ai-agent-connector' ), implode( ', ', array_column( $ai_agent_os_row['needs'], 'label' ) ) ) );
					?>
				</span>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</div>

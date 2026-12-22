<?php
/**
 * The quick start page.
 *
 * Variables from QuickStart::render(): $ai_agent_os_qs_steps (the guide's
 * steps), $ai_agent_os_qs_links (each step's button and the Admin
 * Assistant's address), $ai_agent_os_qs_replaced (false, or when Pro took the
 * free plugin's place) and $ai_agent_os_qs_home (the Dashboard).
 *
 * Every step is printed; the script shows one at a time.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

$ai_agent_os_qs_count = count( $ai_agent_os_qs_steps );
?>
<div class="wrap aaos-qs-wrap">
<div class="zui-scope aaos-qs" id="aaos-qs">

	<div class="zui-card aaos-qs__card">

		<div class="aaos-qs__head">
			<span class="aaos-qs__logo" aria-hidden="true">AI</span>
			<div class="aaos-qs__intro">
				<h1 class="aaos-qs__title">
					<?php
					/* translators: %s: plugin name. */
					echo esc_html( sprintf( __( 'Welcome to %s', 'zorem-ai-agent-connector' ), AI_AGENT_OS_NAME ) );
					?>
				</h1>
				<p class="aaos-qs__lead"><?php esc_html_e( 'Five short steps to let Claude or ChatGPT work on your site safely. About 3 minutes.', 'zorem-ai-agent-connector' ); ?></p>
			</div>
			<a class="aaos-qs__skip" href="<?php echo esc_url( $ai_agent_os_qs_home ); ?>"><?php esc_html_e( 'Skip for now', 'zorem-ai-agent-connector' ); ?></a>
		</div>

		<?php if ( is_array( $ai_agent_os_qs_replaced ) ) : ?>
			<div class="zui-note zui-note--success aaos-qs__note">
				<?php if ( ! empty( $ai_agent_os_qs_replaced['removed'] ) ) : ?>
					<p><strong><?php esc_html_e( 'The free Zorem Agents OS was replaced.', 'zorem-ai-agent-connector' ); ?></strong> <?php esc_html_e( 'Pro switched it off and removed it. Your agents, permissions, connections and settings are all here.', 'zorem-ai-agent-connector' ); ?></p>
				<?php else : ?>
					<p><strong><?php esc_html_e( 'The free Zorem Agents OS was switched off.', 'zorem-ai-agent-connector' ); ?></strong> <?php esc_html_e( 'Your agents, permissions, connections and settings are all here. You can delete the free plugin under Plugins.', 'zorem-ai-agent-connector' ); ?></p>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<div class="aaos-qs__body">
			<ol class="aaos-qs__steps">
				<?php foreach ( $ai_agent_os_qs_steps as $ai_agent_os_qs_i => $ai_agent_os_qs_step ) : ?>
					<li>
						<button type="button" class="aaos-qs__step" data-aaos-qs-go="<?php echo esc_attr( (string) $ai_agent_os_qs_i ); ?>">
							<span class="aaos-qs__num"><?php echo esc_html( (string) ( $ai_agent_os_qs_i + 1 ) ); ?></span>
							<span><?php echo esc_html( $ai_agent_os_qs_step['title'] ); ?></span>
						</button>
					</li>
				<?php endforeach; ?>
			</ol>

			<div class="aaos-qs__panels">
				<?php foreach ( $ai_agent_os_qs_steps as $ai_agent_os_qs_i => $ai_agent_os_qs_step ) : ?>
					<?php $ai_agent_os_qs_action = $ai_agent_os_qs_links['actions'][ $ai_agent_os_qs_step['key'] ] ?? null; ?>
					<section class="aaos-qs__panel" data-aaos-qs-panel="<?php echo esc_attr( (string) $ai_agent_os_qs_i ); ?>"<?php echo 0 === $ai_agent_os_qs_i ? '' : ' hidden'; ?>>
						<h2><?php echo esc_html( $ai_agent_os_qs_step['title'] ); ?></h2>
						<p><?php echo esc_html( $ai_agent_os_qs_step['text'] ); ?></p>
						<div class="aaos-qs__example"><strong><?php esc_html_e( 'Example:', 'zorem-ai-agent-connector' ); ?></strong> <?php echo esc_html( $ai_agent_os_qs_step['example'] ); ?></div>

						<?php if ( 'connect' === $ai_agent_os_qs_step['key'] && '' !== $ai_agent_os_qs_links['address'] ) : ?>
							<div class="aaos-qs__example aaos-qs__address">
								<code><?php echo esc_html( $ai_agent_os_qs_links['address'] ); ?></code>
								<button type="button" class="zui-btn-secondary aaos-qs__btn" data-aaos-qs-copy="<?php echo esc_attr( $ai_agent_os_qs_links['address'] ); ?>"><?php esc_html_e( 'Copy', 'zorem-ai-agent-connector' ); ?></button>
							</div>
						<?php endif; ?>

						<?php if ( array() !== $ai_agent_os_qs_step['points'] ) : ?>
							<ul>
								<?php foreach ( $ai_agent_os_qs_step['points'] as $ai_agent_os_qs_point ) : ?>
									<li><?php echo esc_html( $ai_agent_os_qs_point ); ?></li>
								<?php endforeach; ?>
							</ul>
						<?php endif; ?>

						<div class="aaos-qs__foot">
							<span class="aaos-qs__count">
								<?php
								/* translators: 1: step number, 2: number of steps. */
								echo esc_html( sprintf( __( 'Step %1$d of %2$d', 'zorem-ai-agent-connector' ), $ai_agent_os_qs_i + 1, $ai_agent_os_qs_count ) );
								?>
							</span>
							<?php if ( is_array( $ai_agent_os_qs_action ) ) : ?>
								<a class="zui-btn-ghost aaos-qs__btn" href="<?php echo esc_url( $ai_agent_os_qs_action['url'] ); ?>"><?php echo esc_html( $ai_agent_os_qs_action['label'] ); ?></a>
							<?php endif; ?>
							<?php if ( $ai_agent_os_qs_i > 0 ) : ?>
								<button type="button" class="zui-btn-secondary aaos-qs__btn" data-aaos-qs-go="<?php echo esc_attr( (string) ( $ai_agent_os_qs_i - 1 ) ); ?>"><?php esc_html_e( 'Back', 'zorem-ai-agent-connector' ); ?></button>
							<?php endif; ?>
							<?php if ( $ai_agent_os_qs_i + 1 < $ai_agent_os_qs_count ) : ?>
								<button type="button" class="zui-btn-primary aaos-qs__btn" data-aaos-qs-go="<?php echo esc_attr( (string) ( $ai_agent_os_qs_i + 1 ) ); ?>">
									<?php
									/* translators: %s: the next step's title. */
									echo esc_html( sprintf( __( 'Next: %s', 'zorem-ai-agent-connector' ), $ai_agent_os_qs_steps[ $ai_agent_os_qs_i + 1 ]['title'] ) );
									?>
								</button>
							<?php else : ?>
								<button type="button" class="zui-btn-primary aaos-qs__btn" data-aaos-qs-go="<?php echo esc_attr( (string) $ai_agent_os_qs_count ); ?>"><?php esc_html_e( 'Finish', 'zorem-ai-agent-connector' ); ?></button>
							<?php endif; ?>
						</div>
					</section>
				<?php endforeach; ?>

				<section class="aaos-qs__panel aaos-qs__done" data-aaos-qs-panel="<?php echo esc_attr( (string) $ai_agent_os_qs_count ); ?>" hidden>
					<span class="aaos-qs__tick" aria-hidden="true">✓</span>
					<h2><?php esc_html_e( 'You are ready', 'zorem-ai-agent-connector' ); ?></h2>
					<p><?php esc_html_e( 'Ask your AI app something about your store, for example “Show me today’s orders”. You can open this guide again from Quick start at the top of every Agents OS screen.', 'zorem-ai-agent-connector' ); ?></p>
					<div class="aaos-qs__foot aaos-qs__foot--center">
						<button type="button" class="zui-btn-secondary aaos-qs__btn" data-aaos-qs-go="<?php echo esc_attr( (string) ( $ai_agent_os_qs_count - 1 ) ); ?>"><?php esc_html_e( 'Back', 'zorem-ai-agent-connector' ); ?></button>
						<a class="zui-btn-primary aaos-qs__btn" href="<?php echo esc_url( $ai_agent_os_qs_home ); ?>"><?php esc_html_e( 'Go to Dashboard', 'zorem-ai-agent-connector' ); ?></a>
					</div>
				</section>
			</div>
		</div>
	</div>
</div>
</div>

<?php
/**
 * Website Brain: AI connections and acknowledgement.
 *
 * Laid out as a status, then one row per AI (Claude, ChatGPT, Gemini, DeepSeek,
 * Grok): its key, a test, the model it uses by default, and which one the site
 * uses when nothing else was chosen. Agents can pick another connection and
 * model of their own. Storing any key needs the acknowledgement first.
 *
 * @package ZoremAgentBrain
 *
 * @var array<string, mixed> $zorem_agent_brain View data: availability, assistants, consent, connections, default.
 */

defined( 'ABSPATH' ) || exit;

use ZoremAgentBrain\V1\Ai\ConsentLedger;
use ZoremAgentBrain\V1\Ai\KeyCheck;
use ZoremAgentBrain\V1\Ai\ModelChoice;
use ZoremAgentBrain\V1\Ai\ModelGateway;
use ZoremAgentBrain\V1\Ai\ProviderResolver;
use ZoremAgentBridge\V1\Dto\ModelLease;

$zorem_agent_brain_available = $zorem_agent_brain['availability'];
$zorem_agent_brain_consent   = $zorem_agent_brain['consent'];
$zorem_agent_brain_current   = $zorem_agent_brain_consent['version'] >= ConsentLedger::CURRENT_VERSION;
$zorem_agent_brain_needs_ack = ! $zorem_agent_brain_current && 0 === $zorem_agent_brain_consent['version'];
$zorem_agent_brain_ready     = ! empty( $zorem_agent_brain_available['available'] );
$zorem_agent_brain_in_use    = $zorem_agent_brain_ready ? (string) ( $zorem_agent_brain_available['provider'] ?? '' ) : '';
$zorem_agent_brain_default   = '' !== (string) $zorem_agent_brain['default'] ? (string) $zorem_agent_brain['default'] : $zorem_agent_brain_in_use;

// The key is there, but the AI refused it: nothing can be answered, so the screen must not say it is ready.
$zorem_agent_brain_refused = $zorem_agent_brain_ready && KeyCheck::REJECTED === ( $zorem_agent_brain['connections'][ $zorem_agent_brain_in_use ]['key_state'] ?? '' );
$zorem_agent_brain_ready   = $zorem_agent_brain_ready && ! $zorem_agent_brain_refused;
$zorem_agent_brain_checked = KeyCheck::ACCEPTED === ( $zorem_agent_brain['connections'][ $zorem_agent_brain_in_use ]['key_state'] ?? '' );

$zorem_agent_brain_uses = array(
	// Support chat was merged into the visitor assistant, which on a store answers order questions too.
	array( 'format-chat', __( 'Visitor assistant', 'zorem-ai-agent-connector' ), __( 'Writes answers to visitors on your site, instead of only quoting your pages. On a store it also answers about products and their own orders.', 'zorem-ai-agent-connector' ) ),
	array( 'admin-users', __( 'Admin assistant', 'zorem-ai-agent-connector' ), __( 'Answers your staff in wp-admin, from what the Brain knows.', 'zorem-ai-agent-connector' ) ),
	array( 'groups', __( 'Agents', 'zorem-ai-agent-connector' ), __( 'Each agent uses the site default, or the AI and model chosen on its own page.', 'zorem-ai-agent-connector' ) ),
);
?>
<section class="zui-section zorem-brain__ai">

	<?php /* ---- Status. ---- */ ?>
	<div class="zui-card zorem-brain__status <?php echo $zorem_agent_brain_ready ? 'is-ready' : 'is-missing'; ?>" data-zorem-brain-live="ai-status">
		<span class="zorem-brain__statusicon dashicons dashicons-<?php echo esc_attr( $zorem_agent_brain_ready ? 'yes-alt' : 'warning' ); ?>" aria-hidden="true"></span>
		<div class="zorem-brain__statustext">
			<h2 class="zorem-brain__statustitle">
				<?php
				if ( $zorem_agent_brain_refused ) {
					esc_html_e( 'The AI key was not accepted', 'zorem-ai-agent-connector' );
				} elseif ( $zorem_agent_brain_ready && ! $zorem_agent_brain_checked ) {
					esc_html_e( 'AI key saved, not checked yet', 'zorem-ai-agent-connector' );
				} else {
					echo $zorem_agent_brain_ready ? esc_html__( 'AI is ready', 'zorem-ai-agent-connector' ) : esc_html__( 'No AI connected yet', 'zorem-ai-agent-connector' );
				}
				?>
			</h2>
			<p class="zorem-brain__meta">
				<?php
				if ( $zorem_agent_brain_ready ) {
					/* translators: %s: provider name. */
					echo esc_html( sprintf( __( 'The site default is %s. Agents use it unless they have their own choice.', 'zorem-ai-agent-connector' ), ProviderResolver::label( $zorem_agent_brain_in_use ) ) );
				} elseif ( $zorem_agent_brain_refused ) {
					echo esc_html( ModelGateway::rejected_message( $zorem_agent_brain_in_use ) );
				} else {
					// The diagnosis, not a generic line: "your security keys changed" needs saying (Rule 8).
					echo esc_html( (string) $zorem_agent_brain_available['admin_message'] );
				}
				?>
			</p>
			<?php if ( ! $zorem_agent_brain_ready ) : ?>
				<p class="zorem-brain__meta"><?php esc_html_e( 'The assistants still work without one — they answer by quoting your own pages. Connect an AI below to let them write their replies.', 'zorem-ai-agent-connector' ); ?></p>
			<?php endif; ?>
		</div>
		<?php if ( $zorem_agent_brain_ready && ! $zorem_agent_brain_checked ) : ?>
			<span class="zui-badge zui-badge--warning"><?php esc_html_e( 'Not checked', 'zorem-ai-agent-connector' ); ?></span>
		<?php elseif ( $zorem_agent_brain_ready ) : ?>
			<span class="zui-badge zui-badge--success"><?php esc_html_e( 'Connected', 'zorem-ai-agent-connector' ); ?></span>
		<?php elseif ( $zorem_agent_brain_refused ) : ?>
			<span class="zui-badge zui-badge--danger"><?php esc_html_e( 'Not working', 'zorem-ai-agent-connector' ); ?></span>
		<?php else : ?>
			<span class="zui-badge zui-badge--warning"><?php esc_html_e( 'Optional', 'zorem-ai-agent-connector' ); ?></span>
		<?php endif; ?>
	</div>

	<?php if ( $zorem_agent_brain_ready && ModelLease::CONSENT_STALE === $zorem_agent_brain['assistants']->state() ) : ?>
		<div class="zui-note zui-note--warning">
			<span class="dashicons dashicons-warning"></span>
			<p><?php esc_html_e( 'You agreed to this key being used for AI drafts. It would now also answer questions from visitors and staff, which is a different thing to agree to — so the assistants stay off until you confirm the acknowledgement below.', 'zorem-ai-agent-connector' ); ?></p>
		</div>
	<?php endif; ?>

	<?php
	/**
	 * Fires on the AI panel, between the status and the list of AIs.
	 *
	 * The hosting plugin prints a card of its own there, such as which AI each
	 * of its agents uses. (since kit 1.5.3)
	 */
	do_action( 'zorem_agent_brain_ai_panel' );
	?>

	<div class="zorem-brain__aicols">

		<?php /* ---- AI connections: one row per AI. ---- */ ?>
		<div class="zui-card zorem-brain__card">
			<div class="zui-card__head zorem-brain__cardhead">
				<div>
					<h2 class="zui-card__title"><?php esc_html_e( 'Your AIs', 'zorem-ai-agent-connector' ); ?></h2>
					<p class="zorem-brain__cardsub"><?php esc_html_e( 'Add a key for each AI you want to use, once. Then choose the AI and model on each agent.', 'zorem-ai-agent-connector' ); ?></p>
				</div>
			</div>
			<div class="zui-card__body zorem-brain__conns">

				<details class="zorem-brain__fineprint">
					<summary><?php esc_html_e( 'Read this first: how a stored key is protected', 'zorem-ai-agent-connector' ); ?></summary>
					<p><?php esc_html_e( "A key stored here is encrypted with a key derived from this site's security keys. That protects it in a stray backup or a database copy. It is not a vault: anything running as WordPress on this site can decrypt it, and so can anyone who has both the database and wp-config.php. If your security keys are changed, the stored key stops working and you will need to enter it again.", 'zorem-ai-agent-connector' ); ?></p>
					<p><?php esc_html_e( 'Keys are never sent to Zorem and never shown again after saving. Messages sent to an AI go to that provider, and you pay it for that usage.', 'zorem-ai-agent-connector' ); ?></p>
				</details>

				<?php if ( ! \ZoremAgentBrain\V1\Security\SecretBox::salts_in_config() ) : ?>
					<div class="zui-note zui-note--warning">
						<span class="dashicons dashicons-warning"></span>
						<p><?php esc_html_e( 'This site’s security keys are not in wp-config.php, so WordPress keeps them in the database. Anyone with a copy of the database can then read a key saved here. Add the security keys to wp-config.php, or put the AI key in wp-config.php instead (see “Other ways to add a key”).', 'zorem-ai-agent-connector' ); ?></p>
					</div>
				<?php endif; ?>

				<?php if ( $zorem_agent_brain_current ) : ?>
					<p class="zorem-brain__meta zorem-brain__ackdone">
						<?php
						/* translators: %s: date. */
						echo esc_html( sprintf( __( 'Acknowledged %s.', 'zorem-ai-agent-connector' ), \ZoremAgentBrain\V1\Admin\Screen::local_time( $zorem_agent_brain_consent['at'] ) ) );
						?>
						<button type="button" class="zui-btn-ghost zorem-brain__inline" data-zorem-brain-action data-method="DELETE" data-route="provider/consent" data-confirm="<?php esc_attr_e( 'Withdraw the acknowledgement? Stored keys then stop being used.', 'zorem-ai-agent-connector' ); ?>" data-reload="1"><?php esc_html_e( 'Withdraw', 'zorem-ai-agent-connector' ); ?></button>
					</p>
				<?php else : ?>
					<form data-zorem-brain-form data-route="provider/consent" data-reload="1" class="zorem-brain__ackform">
						<label class="zorem-brain__check">
							<input type="checkbox" name="acknowledge" value="1" required>
							<span><?php esc_html_e( 'I understand that a key stored in the database is encrypted but not a vault, and that it pays for questions from visitors, staff and agents.', 'zorem-ai-agent-connector' ); ?></span>
						</label>
						<?php if ( ! $zorem_agent_brain_needs_ack ) : ?>
							<button type="submit" class="zui-btn-secondary"><?php esc_html_e( 'Record acknowledgement', 'zorem-ai-agent-connector' ); ?></button>
						<?php endif; ?>
					</form>
				<?php endif; ?>

				<ul class="zorem-brain__connlist">
					<?php foreach ( $zorem_agent_brain['connections'] as $zorem_agent_brain_pid => $zorem_agent_brain_conn ) : ?>
						<?php
						$zorem_agent_brain_pid      = (string) $zorem_agent_brain_pid;
						$zorem_agent_brain_resolved = $zorem_agent_brain_conn['resolved'];
						$zorem_agent_brain_stored   = $zorem_agent_brain_conn['stored_key'];
						$zorem_agent_brain_source   = (string) $zorem_agent_brain_resolved['source'];
						$zorem_agent_brain_elsewh   = in_array( $zorem_agent_brain_source, array( ProviderResolver::SOURCE_CONSTANT, ProviderResolver::SOURCE_ENVIRONMENT, ProviderResolver::SOURCE_CONNECTORS ), true );
						$zorem_agent_brain_on       = ! empty( $zorem_agent_brain_resolved['configured'] );
						$zorem_agent_brain_state    = $zorem_agent_brain_on && ! empty( $zorem_agent_brain_resolved['client_ready'] ) ? (string) $zorem_agent_brain_conn['key_state'] : '';
						$zorem_agent_brain_bad      = KeyCheck::REJECTED === $zorem_agent_brain_state;
						$zorem_agent_brain_is_def   = $zorem_agent_brain_on && $zorem_agent_brain_default === $zorem_agent_brain_pid;
						?>
						<li class="zorem-brain__conn <?php echo esc_attr( $zorem_agent_brain_bad ? 'is-bad' : ( KeyCheck::ACCEPTED === $zorem_agent_brain_state ? 'is-on' : 'is-off' ) ); ?>" data-provider="<?php echo esc_attr( $zorem_agent_brain_pid ); ?>" data-zorem-brain-live="ai-<?php echo esc_attr( $zorem_agent_brain_pid ); ?>"<?php echo ! empty( $zorem_agent_brain_conn['due'] ) ? ' data-zorem-brain-due' : ''; ?>>
							<div class="zorem-brain__connhead">
								<span class="zorem-brain__connmark" aria-hidden="true"><?php echo esc_html( strtoupper( substr( $zorem_agent_brain_conn['label'], 0, 1 ) ) ); ?></span>
								<div class="zorem-brain__conntitle">
									<strong><?php echo esc_html( $zorem_agent_brain_conn['label'] ); ?></strong>
									<span class="zorem-brain__meta">
										<?php
										if ( ! empty( $zorem_agent_brain_resolved['salt_rotated'] ) ) {
											esc_html_e( 'The stored key can no longer be read: this site’s security keys changed. Enter it again.', 'zorem-ai-agent-connector' );
										} elseif ( $zorem_agent_brain_elsewh ) {
											/* translators: %s: where the key comes from, such as "WordPress Connectors" or "constant OPENAI_API_KEY". */
											echo esc_html( sprintf( __( 'Key from %s.', 'zorem-ai-agent-connector' ), (string) $zorem_agent_brain_resolved['credential'] ) );
										} elseif ( $zorem_agent_brain_stored['stored'] ) {
											/* translators: %s: last four characters of the key. */
											echo esc_html( sprintf( __( 'Key saved here, ends in %s.', 'zorem-ai-agent-connector' ), $zorem_agent_brain_stored['last4'] ) );
										} else {
											esc_html_e( 'Not connected.', 'zorem-ai-agent-connector' );
										}
										?>
									</span>
								</div>
								<div class="zorem-brain__connbadges">
									<?php if ( $zorem_agent_brain_is_def ) : ?>
										<span class="zui-badge zui-badge--info"><?php esc_html_e( 'Site default', 'zorem-ai-agent-connector' ); ?></span>
									<?php endif; ?>
									<?php if ( ! empty( $zorem_agent_brain_resolved['salt_rotated'] ) ) : ?>
										<span class="zui-badge zui-badge--danger"><?php esc_html_e( 'Key unreadable', 'zorem-ai-agent-connector' ); ?></span>
									<?php elseif ( $zorem_agent_brain_on && empty( $zorem_agent_brain_resolved['client_ready'] ) ) : ?>
										<span class="zui-badge zui-badge--warning"><?php esc_html_e( 'Not available', 'zorem-ai-agent-connector' ); ?></span>
									<?php elseif ( $zorem_agent_brain_bad ) : ?>
										<span class="zui-badge zui-badge--danger"><?php esc_html_e( 'Key not accepted', 'zorem-ai-agent-connector' ); ?></span>
									<?php elseif ( $zorem_agent_brain_on && KeyCheck::ACCEPTED !== $zorem_agent_brain_state ) : ?>
										<span class="zui-badge zui-badge--warning"><?php echo ! empty( $zorem_agent_brain_conn['due'] ) ? esc_html__( 'Checking…', 'zorem-ai-agent-connector' ) : esc_html__( 'Not checked', 'zorem-ai-agent-connector' ); ?></span>
									<?php elseif ( $zorem_agent_brain_on ) : ?>
										<span class="zui-badge zui-badge--success"><?php esc_html_e( 'Connected', 'zorem-ai-agent-connector' ); ?></span>
									<?php endif; ?>
								</div>
							</div>

							<?php if ( $zorem_agent_brain_bad ) : ?>
								<p class="zorem-brain__connwhy is-bad"><?php echo esc_html( ModelGateway::rejected_message( $zorem_agent_brain_pid ) ); ?></p>
							<?php elseif ( KeyCheck::UNKNOWN === $zorem_agent_brain_state ) : ?>
								<p class="zorem-brain__connwhy">
									<?php
									/* translators: %s: provider name. */
									echo esc_html( sprintf( __( '%s could not be reached to check this key. Click Test to try again.', 'zorem-ai-agent-connector' ), $zorem_agent_brain_conn['label'] ) );
									?>
								</p>
							<?php endif; ?>

							<?php if ( ! $zorem_agent_brain_elsewh ) : ?>
								<form data-zorem-brain-form data-route="provider/key" data-reload="1" class="zorem-brain__connform" <?php echo $zorem_agent_brain_needs_ack ? 'data-needs-ack="1"' : ''; ?>>
									<input type="hidden" name="provider" value="<?php echo esc_attr( $zorem_agent_brain_pid ); ?>">
									<input type="password" class="zui-input" name="key" autocomplete="new-password" data-1p-ignore data-lpignore="true" data-bwignore="true" required aria-label="<?php /* translators: %s: provider name. */ echo esc_attr( sprintf( __( '%s API key', 'zorem-ai-agent-connector' ), $zorem_agent_brain_conn['label'] ) ); ?>" placeholder="<?php echo esc_attr( $zorem_agent_brain_stored['stored'] ? __( 'Paste a new key to replace it', 'zorem-ai-agent-connector' ) : __( 'Paste your API key', 'zorem-ai-agent-connector' ) ); ?>">
									<button type="submit" class="zui-btn-primary"><span><?php esc_html_e( 'Save key', 'zorem-ai-agent-connector' ); ?></span></button>
									<button type="button" class="zui-btn-secondary" data-zorem-brain-test><?php esc_html_e( 'Test', 'zorem-ai-agent-connector' ); ?></button>
								</form>
							<?php endif; ?>

							<?php if ( $zorem_agent_brain_on && $zorem_agent_brain_conn['reachable'] && ( ! $zorem_agent_brain_bad || $zorem_agent_brain_elsewh ) ) : ?>
								<form data-zorem-brain-form data-route="provider/model" data-reload="1" class="zorem-brain__connform zorem-brain__connform--model">
									<input type="hidden" name="provider" value="<?php echo esc_attr( $zorem_agent_brain_pid ); ?>">
									<label class="zorem-brain__connlabel" for="zorem-brain-model-<?php echo esc_attr( $zorem_agent_brain_pid ); ?>"><?php esc_html_e( 'Default model', 'zorem-ai-agent-connector' ); ?></label>
									<div class="zui-select-wrap">
										<select class="zui-select" id="zorem-brain-model-<?php echo esc_attr( $zorem_agent_brain_pid ); ?>" name="model">
											<option value=""><?php echo esc_html( '' !== ModelChoice::default_label( $zorem_agent_brain_conn['models'] ) ? ModelChoice::default_label( $zorem_agent_brain_conn['models'] ) : __( 'Provider default', 'zorem-ai-agent-connector' ) ); ?></option>
											<?php if ( '' !== $zorem_agent_brain_conn['chosen'] && ! isset( $zorem_agent_brain_conn['models'][ $zorem_agent_brain_conn['chosen'] ] ) ) : ?>
												<option value="<?php echo esc_attr( $zorem_agent_brain_conn['chosen'] ); ?>" selected><?php echo esc_html( $zorem_agent_brain_conn['chosen'] ); ?></option>
											<?php endif; ?>
											<?php foreach ( $zorem_agent_brain_conn['models'] as $zorem_agent_brain_mid => $zorem_agent_brain_mname ) : ?>
												<option value="<?php echo esc_attr( $zorem_agent_brain_mid ); ?>" <?php selected( $zorem_agent_brain_conn['chosen'], $zorem_agent_brain_mid ); ?>><?php echo esc_html( $zorem_agent_brain_mname === $zorem_agent_brain_mid ? $zorem_agent_brain_mid : $zorem_agent_brain_mname . ' (' . $zorem_agent_brain_mid . ')' ); ?></option>
											<?php endforeach; ?>
										</select>
										<span class="zui-select-chevron"><?php function_exists( 'Zorem\UI\icon' ) && \Zorem\UI\icon( 'chevron-down' ); ?></span>
									</div>
									<button type="submit" class="zui-btn-secondary"><span><?php esc_html_e( 'Save model', 'zorem-ai-agent-connector' ); ?></span></button>
									<?php if ( $zorem_agent_brain_elsewh ) : ?>
										<button type="button" class="zui-btn-secondary" data-zorem-brain-test><?php esc_html_e( 'Test', 'zorem-ai-agent-connector' ); ?></button>
									<?php endif; ?>
								</form>
							<?php endif; ?>

							<?php if ( ( $zorem_agent_brain_on && ! $zorem_agent_brain_bad && ! $zorem_agent_brain_is_def ) || $zorem_agent_brain_stored['stored'] ) : ?>
								<div class="zorem-brain__connactions">
									<?php if ( $zorem_agent_brain_on && ! $zorem_agent_brain_bad && ! $zorem_agent_brain_is_def ) : ?>
										<button type="button" class="zui-btn-ghost" data-zorem-brain-action data-method="POST" data-route="provider/default" data-payload="<?php echo esc_attr( (string) wp_json_encode( array( 'provider' => $zorem_agent_brain_pid ) ) ); ?>" data-reload="1"><?php esc_html_e( 'Use as site default', 'zorem-ai-agent-connector' ); ?></button>
									<?php endif; ?>
									<?php if ( $zorem_agent_brain_stored['stored'] ) : ?>
										<button type="button" class="zui-btn-ghost zorem-brain__danger" data-zorem-brain-action data-method="DELETE" data-route="provider/key" data-payload="<?php echo esc_attr( (string) wp_json_encode( array( 'provider' => $zorem_agent_brain_pid ) ) ); ?>" data-confirm="<?php /* translators: %s: provider name. */ echo esc_attr( sprintf( __( 'Remove the %s key? Agents set to use it stop until another key is added.', 'zorem-ai-agent-connector' ), $zorem_agent_brain_conn['label'] ) ); ?>" data-reload="1"><?php esc_html_e( 'Remove key', 'zorem-ai-agent-connector' ); ?></button>
									<?php endif; ?>
								</div>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>

				<?php if ( $zorem_agent_brain_needs_ack ) : ?>
					<p class="zorem-brain__meta"><?php esc_html_e( 'Tick the acknowledgement above; Save key records it and then saves the key.', 'zorem-ai-agent-connector' ); ?></p>
				<?php endif; ?>
			</div>
		</div>

		<div class="zorem-brain__aiside">

			<?php /* ---- Other places a key can come from. ---- */ ?>
			<details class="zui-card zorem-brain__card zorem-brain__connect">
				<summary class="zui-card__head zorem-brain__cardhead">
					<div>
						<h2 class="zui-card__title"><?php esc_html_e( 'Other ways to add a key', 'zorem-ai-agent-connector' ); ?></h2>
						<p class="zorem-brain__cardsub"><?php esc_html_e( 'A key in wp-config.php or in WordPress’s Connectors is used before one saved here.', 'zorem-ai-agent-connector' ); ?></p>
					</div>
					<?php function_exists( 'Zorem\UI\icon' ) && \Zorem\UI\icon( 'chevron-down' ); ?>
				</summary>
				<div class="zui-card__body">
					<ol class="zorem-brain__ways">
						<li class="zorem-brain__way">
							<div class="zorem-brain__wayhead">
								<strong><?php esc_html_e( 'Add it to wp-config.php', 'zorem-ai-agent-connector' ); ?></strong>
								<span class="zui-badge zui-badge--success"><?php esc_html_e( 'Safest', 'zorem-ai-agent-connector' ); ?></span>
							</div>
							<p class="zorem-brain__meta"><?php esc_html_e( 'The key never touches the database. Add one line above “That’s all, stop editing!”.', 'zorem-ai-agent-connector' ); ?></p>
							<pre class="zorem-brain__snippet">define( 'ANTHROPIC_API_KEY', 'your-key-here' );</pre>
							<p class="zorem-brain__meta zorem-brain__consts">
								<?php esc_html_e( 'Names read:', 'zorem-ai-agent-connector' ); ?>
								<?php foreach ( $zorem_agent_brain['connections'] as $zorem_agent_brain_conn ) : ?>
									<?php foreach ( $zorem_agent_brain_conn['constants'] as $zorem_agent_brain_const ) : ?>
										<code title="<?php echo esc_attr( $zorem_agent_brain_conn['label'] ); ?>"><?php echo esc_html( $zorem_agent_brain_const ); ?></code>
									<?php endforeach; ?>
								<?php endforeach; ?>
							</p>
						</li>
						<li class="zorem-brain__way">
							<div class="zorem-brain__wayhead">
								<strong><?php esc_html_e( 'Use WordPress’s Connectors screen', 'zorem-ai-agent-connector' ); ?></strong>
							</div>
							<p class="zorem-brain__meta"><?php esc_html_e( 'Settings → Connectors, where WordPress keeps AI keys for every plugin on the site.', 'zorem-ai-agent-connector' ); ?></p>
						</li>
					</ol>
				</div>
			</details>

			<?php /* ---- What the keys pay for. ---- */ ?>
			<div class="zui-card zorem-brain__card">
				<div class="zui-card__head zorem-brain__cardhead">
					<div>
						<h2 class="zui-card__title"><?php esc_html_e( 'What the keys are used for', 'zorem-ai-agent-connector' ); ?></h2>
						<p class="zorem-brain__cardsub"><?php esc_html_e( 'You pay your provider for these. Agents connecting from outside over MCP use their own AI, not these keys.', 'zorem-ai-agent-connector' ); ?></p>
					</div>
				</div>
				<div class="zui-card__body">
					<ul class="zorem-brain__uses">
						<?php foreach ( $zorem_agent_brain_uses as $zorem_agent_brain_use ) : ?>
							<li class="zorem-brain__use">
								<span class="zorem-brain__useicon dashicons dashicons-<?php echo esc_attr( $zorem_agent_brain_use[0] ); ?>" aria-hidden="true"></span>
								<span>
									<strong><?php echo esc_html( $zorem_agent_brain_use[1] ); ?></strong>
									<span class="zorem-brain__meta"><?php echo esc_html( $zorem_agent_brain_use[2] ); ?></span>
								</span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
</section>

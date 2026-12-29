<?php
/**
 * Usage-data opt-in box.
 *
 * The wording is approved and must match https://www.zorem.com/plugins-usage-tracking/.
 * Both boxes start unticked: nothing is sent without a tick.
 *
 * @package Zorem_Tracking
 *
 * Expected variables, supplied by the including scope:
 *
 * @var WC_Trackers $this The tracking object that included this template.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="zorem-layout popupwrapper" style="text-align: left !important;">
	<div id="ast_usagedata_connect" class="ud-box-container" style="max-width: 100%;">
		<div class="ud-content" style="padding-bottom: 0;">
			<h2>Help us improve Zorem plugins</h2>
		</div>
		<form id="usage_data_form" action="" method="POST">
			<ul class="ud-checkbox">
				<li class="" style="margin-bottom: 14px;">
					<label class="" for="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_enable_usage_data">
						<input type="hidden" name="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_enable_usage_data" value="0">
						<input type="checkbox" id="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_enable_usage_data" name="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_enable_usage_data" value="1">
						<span class="label"><strong>Share usage data.</strong> Once a week, the plugin sends Zorem your site address, admin email, technical details, plugin settings and store totals (orders, revenue and shipping methods). We never collect your customers' details or individual orders. We use this data to improve our plugins and to choose which upgrade offers and plugin suggestions to send you, if you also opt in to emails.</span>
					</label>
				</li>
				<li class="" style="margin-bottom: 14px;">
					<label class="" for="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_optin_email_notification">
						<input type="hidden" name="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_optin_email_notification" value="0">
						<input type="checkbox" id="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_optin_email_notification" name="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_optin_email_notification" value="1">
						<span class="label"><strong>Send me emails.</strong> Get security news, new features, tips and offers at your admin email address. For this, the plugin sends us your admin email, site address and basic plugin details.</span>
					</label>
				</li>
			</ul>
			<div class="ud-content">
				<p style="margin: 0;">Both are optional, and you can change them at any time. <a href="https://www.zorem.com/plugins-usage-tracking/" target="_blank" rel="noopener noreferrer">See exactly what we collect</a></p>
			</div>
			<div class="ud-actions">
				<input type="hidden" name="action" value="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_activate_usage_data">
				<?php wp_nonce_field( esc_attr( $this->plugin_slug_with_hyphens ) . '_usage_data_form', esc_attr( $this->plugin_slug_with_hyphens ) . '_usage_data_form_nonce' ); ?>
				<button class="button button-primary submit_usage_data" tabindex="1" type="submit" disabled>Allow &amp; Continue</button>
				<button id="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_ud_skip_activation" class="button button-secondary skip_usage_data" tabindex="2" type="button">Skip</button>
			</div>
		</form>
		<form id="skip_usage_data_form" action="" method="POST">
			<input type="hidden" name="action" value="<?php echo esc_attr( $this->plugin_slug_with_hyphens ); ?>_skip_usage_data">
			<?php wp_nonce_field( esc_attr( $this->plugin_slug_with_hyphens ) . '_usage_skip_form', esc_attr( $this->plugin_slug_with_hyphens ) . '_usage_skip_form_nonce' ); ?>
		</form>
	</div>
</div>

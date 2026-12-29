<?php
/**
 * One screen to change the usage-data and email choices of every Zorem plugin:
 * Settings > Zorem Data Sharing.
 *
 * Works with whichever copy of WC_Trackers loaded first, older ones included,
 * so it only uses what every copy has.
 *
 * @package Zorem_Tracking
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Zorem_Tracking_Preferences' ) ) {

	/**
	 * The Zorem Data Sharing screen.
	 */
	class Zorem_Tracking_Preferences {

		const PAGE = 'zorem-data-sharing';

		/**
		 * Register hooks.
		 */
		public static function init() {
			add_action( 'admin_menu', array( __CLASS__, 'add_page' ), 99 );
			add_action( 'admin_post_zorem_data_sharing', array( __CLASS__, 'save' ) );
		}

		/**
		 * The tracking object of each active Zorem plugin, by option prefix.
		 *
		 * Found through the weekly report each one hooks, so nothing has to register here.
		 *
		 * @return WC_Trackers[]
		 */
		public static function trackers() {
			global $wp_filter;

			$trackers = array();
			foreach ( (array) $wp_filter as $name => $hook ) {
				if ( 0 !== strpos( (string) $name, 'zorem_usage_data_' ) || empty( $hook->callbacks ) ) {
					continue;
				}
				foreach ( $hook->callbacks as $callbacks ) {
					foreach ( $callbacks as $callback ) {
						$function = $callback['function'];
						if ( is_array( $function ) && $function[0] instanceof WC_Trackers ) {
							$trackers[ $function[0]->plugin_slug_with_hyphens ] = $function[0];
						}
					}
				}
			}
			return $trackers;
		}

		/**
		 * Add the screen under Settings.
		 */
		public static function add_page() {
			if ( self::trackers() ) {
				add_options_page( 'Zorem Data Sharing', 'Zorem Data Sharing', 'manage_options', self::PAGE, array( __CLASS__, 'render' ) );
			}
		}

		/**
		 * Print the screen.
		 */
		public static function render() {
			?>
			<div class="wrap">
				<h1>Zorem Data Sharing</h1>
				<?php // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Only shows a message. ?>
				<?php if ( isset( $_GET['saved'] ) ) : ?>
					<div class="notice notice-success is-dismissible"><p>Your choices are saved.</p></div>
				<?php endif; ?>
				<p>Choose what each Zorem plugin shares. Both are optional. <a href="https://www.zorem.com/plugins-usage-tracking/" target="_blank" rel="noopener noreferrer">See exactly what we collect</a></p>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="POST">
					<input type="hidden" name="action" value="zorem_data_sharing">
					<?php wp_nonce_field( 'zorem_data_sharing' ); ?>
					<table class="widefat striped" style="max-width: 800px;">
						<thead>
							<tr>
								<th scope="col">Plugin</th>
								<th scope="col">Share usage data</th>
								<th scope="col">Send me emails</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ( self::trackers() as $prefix => $tracker ) : ?>
								<tr>
									<th scope="row"><?php echo esc_html( $tracker->plugin_name ); ?></th>
									<td><input type="checkbox" name="usage[<?php echo esc_attr( $prefix ); ?>]" value="1" aria-label="<?php echo esc_attr( 'Share usage data: ' . $tracker->plugin_name ); ?>" <?php checked( 1, (int) get_option( $prefix . '_enable_usage_data', 0 ) ); ?>></td>
									<td><input type="checkbox" name="email[<?php echo esc_attr( $prefix ); ?>]" value="1" aria-label="<?php echo esc_attr( 'Send me emails: ' . $tracker->plugin_name ); ?>" <?php checked( 1, (int) get_option( $prefix . '_optin_email_notification', 0 ) ); ?>></td>
								</tr>
							<?php endforeach; ?>
						</tbody>
					</table>
					<?php submit_button( 'Save choices' ); ?>
				</form>
			</div>
			<?php
		}

		/**
		 * Save the screen. A plugin whose choices did not change is left alone, so
		 * one that never asked still shows its own box.
		 */
		public static function save() {
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'You are not allowed to change these choices.', '', array( 'response' => 403 ) );
			}
			check_admin_referer( 'zorem_data_sharing' );

			foreach ( self::trackers() as $prefix => $tracker ) {
				$usage = isset( $_POST['usage'][ $prefix ] ) ? 1 : 0;
				$email = isset( $_POST['email'][ $prefix ] ) ? 1 : 0;

				if ( (int) get_option( $prefix . '_enable_usage_data', 0 ) === $usage && (int) get_option( $prefix . '_optin_email_notification', 0 ) === $email ) {
					continue;
				}

				if ( method_exists( $tracker, 'save_choices' ) ) {
					$tracker->save_choices( $usage, $email );
				} else {
					// An older copy of the library.
					update_option( $prefix . '_enable_usage_data', $usage );
					update_option( $prefix . '_optin_email_notification', $email );
					update_option( $prefix . '_usage_data_selector', true );
					$tracker->set_unset_usage_data_cron();
				}
			}

			wp_safe_redirect( admin_url( 'options-general.php?page=' . self::PAGE . '&saved=1' ) );
			exit;
		}
	}

	Zorem_Tracking_Preferences::init();
}

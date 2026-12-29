<?php
/**
 * The Activity Log's list of entries, for the screen and for the REST route that repaints it.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once AI_AGENT_OS_PATH . 'assets/zui/icons.php';
require_once __DIR__ . '/services.php';

if ( ! function_exists( 'ai_agent_os_activity_feed' ) ) {
	/**
	 * The entries grouped by day, or the sentence shown when there are none. Escaped HTML.
	 *
	 * @param array<int, array<string, mixed>> $rows   Database rows, newest first.
	 * @param string                           $filter The filter they were read with.
	 */
	function ai_agent_os_activity_feed( array $rows, string $filter ): string {
		ob_start();

		if ( array() === $rows ) {
			?>
			<div class="aaos-alog__empty">
				<?php if ( 'all' === $filter ) : ?>
					<p><strong><?php esc_html_e( 'Nothing here yet.', 'zorem-ai-agent-connector' ); ?></strong></p>
					<p><?php esc_html_e( 'When a connected AI app uses this site, everything it does or is refused appears here.', 'zorem-ai-agent-connector' ); ?></p>
				<?php else : ?>
					<p><strong><?php esc_html_e( 'No entries with this result.', 'zorem-ai-agent-connector' ); ?></strong></p>
				<?php endif; ?>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		$presenter = ai_agent_os_service( \AiAgentOs\Audit\ActivityPresenter::class );
		$day       = '';

		foreach ( $rows as $row ) {
			$entry = $presenter->present( $row );

			if ( $entry['day'] !== $day ) {
				$day = $entry['day'];
				?>
				<h3 class="aaos-alog__day"><?php echo esc_html( $day ); ?></h3>
				<?php
			}
			?>
			<div class="aaos-alog__item">
				<div class="aaos-alog__row aaos-alog__row--static">
					<span class="aaos-alog__dot aaos-alog__dot--<?php echo esc_attr( $entry['tone'] ); ?>" aria-hidden="true"><?php \Zorem\UI\icon( $entry['icon'] ); ?></span>
					<span class="aaos-alog__main">
						<span class="aaos-alog__rtitle"><?php echo esc_html( $entry['title'] ); ?></span>
						<?php if ( '' !== $entry['why'] ) : ?>
							<span class="aaos-alog__why"><?php echo esc_html( $entry['why'] ); ?></span>
						<?php endif; ?>
						<span class="aaos-alog__meta">
							<?php if ( '' !== $entry['level'] ) : ?>
								<span class="aaos-alog__level aaos-alog__level--<?php echo esc_attr( $entry['level'] ); ?>"><?php echo esc_html( $entry['level_label'] ); ?></span>
							<?php endif; ?>
							<?php if ( '' !== $entry['agent'] ) : ?>
								<strong><?php echo esc_html( $entry['agent'] ); ?></strong>
							<?php endif; ?>
							<?php if ( '' !== $entry['app'] ) : ?>
								<span class="aaos-alog__app"><?php echo esc_html( $entry['app'] ); ?></span>
							<?php endif; ?>
							<span><?php echo esc_html( $entry['time'] ); ?></span>
							<?php if ( '' !== $entry['link'] ) : ?>
								<a href="<?php echo esc_url( $entry['link'] ); ?>"><?php echo esc_html( $entry['item'] ); ?></a>
							<?php elseif ( '' !== $entry['item'] ) : ?>
								<span><?php echo esc_html( $entry['item'] ); ?></span>
							<?php endif; ?>
						</span>
					</span>
					<span class="aaos-alog__pill aaos-alog__pill--<?php echo esc_attr( $entry['tone'] ); ?>"><?php echo esc_html( $entry['result'] ); ?></span>
				</div>
			</div>
			<?php
		}

		return (string) ob_get_clean();
	}
}

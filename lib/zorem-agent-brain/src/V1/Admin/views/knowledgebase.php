<?php
/**
 * Knowledgebase screen: the header, and the place assets/knowledgebase.js draws in.
 *
 * @package ZoremAgentBrain
 */

defined( 'ABSPATH' ) || exit;

use ZoremAgentBrain\V1\Admin\Screen;

?>
<div class="zui-scope zorem-brain zorem-kb">
	<header class="zui-header">
		<div class="zui-header__bar">
			<div class="zui-header__lead">
				<div class="zui-brand zorem-brain__brand">
					<span class="zui-brand__emblem" aria-hidden="true"><?php Screen::icon( 'book-open' ); ?></span>
					<span class="zui-brand__name"><?php esc_html_e( 'Knowledgebase', 'zorem-ai-agent-connector' ); ?></span>
					<span class="zui-brand__tagline"><?php esc_html_e( 'Facts your agent looks up before it answers', 'zorem-ai-agent-connector' ); ?></span>
				</div>
			</div>
		</div>
	</header>

	<main class="zorem-kb__body" id="zorem-kb">
		<noscript><p><?php esc_html_e( 'The Knowledgebase needs JavaScript. Turn it on in your browser and reload the page.', 'zorem-ai-agent-connector' ); ?></p></noscript>
	</main>
</div>

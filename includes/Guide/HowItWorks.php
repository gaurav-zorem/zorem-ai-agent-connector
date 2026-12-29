<?php
/**
 * "How Agents OS works": one guide for people and agents.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Guide;

defined( 'ABSPATH' ) || exit;

/**
 * The five steps of the quick start, written once.
 *
 * The quick start screen shows them to the person who installed the plugin.
 * Zorem Agents OS Pro keeps the same guide and gives it to its agents as the
 * "How Agents OS works" skill. A feature only Pro has says so here.
 * Keep the two copies in step.
 */
final class HowItWorks {

	/**
	 * The steps, in order.
	 *
	 * Each: key, title, text, example, points (list of strings).
	 *
	 * @return array<int, array{key: string, title: string, text: string, example: string, points: array<int, string>}>
	 */
	public static function steps(): array {
		return array(
			array(
				'key'     => 'how',
				'title'   => __( 'How it works', 'zorem-ai-agent-connector' ),
				'text'    => __( 'Agents OS sits between your AI app and your site. The AI app never gets your password. It works through an agent, and the agent can only use the tools you allowed.', 'zorem-ai-agent-connector' ),
				'example' => __( 'You ask Claude “Which orders are unpaid?”. Claude asks your site through the Admin Assistant; the site checks it may read orders, then answers.', 'zorem-ai-agent-connector' ),
				'points'  => array(
					__( 'The Activity Log shows what the agent did in the last 7 days, without customer details. In Pro: up to a year, with the full request and reply.', 'zorem-ai-agent-connector' ),
				),
			),
			array(
				'key'     => 'agents',
				'title'   => __( 'Your agents', 'zorem-ai-agent-connector' ),
				'text'    => __( 'An agent is an AI helper with its own name and its own login on your site.', 'zorem-ai-agent-connector' ),
				'example' => __( 'The Admin Assistant is ready for you. It helps you with orders, products and pages.', 'zorem-ai-agent-connector' ),
				'points'  => array(
					__( 'It gets only the tools you allow.', 'zorem-ai-agent-connector' ),
					__( 'You can pause it at any time.', 'zorem-ai-agent-connector' ),
					__( 'In Pro: more agents, such as a Support agent that only reads orders to answer customers.', 'zorem-ai-agent-connector' ),
				),
			),
			array(
				'key'     => 'permissions',
				'title'   => __( 'Permissions', 'zorem-ai-agent-connector' ),
				'text'    => __( 'For every tool you choose Off, View (it can look) or Full (it can also change things).', 'zorem-ai-agent-connector' ),
				'example' => __( 'Give the Admin Assistant View on orders, and it can tell you where a parcel is, but it cannot change or refund the order.', 'zorem-ai-agent-connector' ),
				'points'  => array(
					__( 'You can change a permission at any time; it applies at once.', 'zorem-ai-agent-connector' ),
					__( 'In Pro: changes that can’t be undone wait for your approval, and new tools from plugins are turned on for the Admin Assistant by themselves.', 'zorem-ai-agent-connector' ),
				),
			),
			array(
				'key'     => 'skills',
				'title'   => __( 'Skills & Website Brain', 'zorem-ai-agent-connector' ),
				'text'    => __( 'Skills are short instructions that tell an agent how you like things done. The Website Brain is what agents know about your site: the pages you choose, your store’s policies and settings, and your plugins. Products and orders are looked up live with the agent’s tools.', 'zorem-ai-agent-connector' ),
				'example' => __( 'A skill says “Reply in a friendly tone and sign as the Support team”. The Website Brain answers “Do you ship to Canada?” from your shipping page.', 'zorem-ai-agent-connector' ),
				'points'  => array(
					__( 'You can write one skill; edit it any time.', 'zorem-ai-agent-connector' ),
					__( 'The Website Brain fills itself from your site.', 'zorem-ai-agent-connector' ),
					__( 'In Pro: unlimited skills, and ready-made ones added for you.', 'zorem-ai-agent-connector' ),
				),
			),
			array(
				'key'     => 'connect',
				'title'   => __( 'Connect Claude or ChatGPT', 'zorem-ai-agent-connector' ),
				'text'    => __( 'Copy one address and add it in your AI app. You sign in once and approve which agent the app works as.', 'zorem-ai-agent-connector' ),
				'example' => __( 'In Claude: Settings → Connectors → Add custom connector. Paste the address, sign in to your site and choose the Admin Assistant.', 'zorem-ai-agent-connector' ),
				'points'  => array(),
			),
		);
	}

	/**
	 * The guide as plain text.
	 */
	public static function as_text(): string {
		$out = array();

		foreach ( self::steps() as $i => $step ) {
			$lines = array(
				'## ' . ( $i + 1 ) . '. ' . $step['title'],
				'',
				$step['text'],
				'',
				/* translators: %s: an example. */
				sprintf( __( 'Example: %s', 'zorem-ai-agent-connector' ), $step['example'] ),
			);

			foreach ( $step['points'] as $point ) {
				$lines[] = '- ' . $point;
			}

			$out[] = implode( "\n", $lines );
		}

		return implode( "\n\n", $out );
	}
}

<?php
/**
 * The Go PRO tab: what AI Agent OS PRO adds.
 *
 * Laid out like Advanced Shipment Tracking's Go Pro tab: a gradient hero with
 * the plan status, a strip of four facts, the PRO features (the new ones
 * first), a free-vs-PRO comparison in groups, a before/after pair
 * and a closing call to action.
 *
 * Only features in a released PRO version are listed here. The ones marked `new`
 * came with Pro 2.1, so Pro 2.1 has to be out before or with this version.
 *
 * @package AiAgentOs
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/../partials/locked.php';

$ai_agent_os_upgrade = ai_agent_os_upgrade_url( 'go-pro' );

$ai_agent_os_stats = array(
	array(
		'value'  => __( 'Unlimited', 'zorem-ai-agent-connector' ),
		'label'  => __( 'Agents', 'zorem-ai-agent-connector' ),
		'sub'    => __( 'One per AI app, team or task', 'zorem-ai-agent-connector' ),
		'icon'   => 'layers',
		'tint'   => '#eff6ff',
		'accent' => '#2563eb',
	),
	array(
		'value'  => __( 'You decide', 'zorem-ai-agent-connector' ),
		'label'  => __( 'Approvals', 'zorem-ai-agent-connector' ),
		'sub'    => __( 'Say yes to risky actions first', 'zorem-ai-agent-connector' ),
		'icon'   => 'check-circle',
		'tint'   => '#f5f3ff',
		'accent' => '#7c3aed',
	),
	array(
		'value'  => __( '365 days', 'zorem-ai-agent-connector' ),
		'label'  => __( 'Activity history', 'zorem-ai-agent-connector' ),
		'sub'    => __( 'Every call and every refusal', 'zorem-ai-agent-connector' ),
		'icon'   => 'clipboard-list',
		'tint'   => '#ecfdf5',
		'accent' => '#059669',
	),
	array(
		'value'  => __( 'No setup', 'zorem-ai-agent-connector' ),
		'label'  => __( 'When you upgrade', 'zorem-ai-agent-connector' ),
		'sub'    => __( 'Your agent, token and permissions carry over', 'zorem-ai-agent-connector' ),
		'icon'   => 'star',
		'tint'   => '#fef3c7',
		'accent' => '#d97706',
	),
);

// The PRO features, in two sections: new in Pro 2.1, then the rest. `new` adds the "New" label.
$ai_agent_os_powers = array(
	array(
		'eyebrow' => __( 'New in Pro 2.1', 'zorem-ai-agent-connector' ),
		'title'   => __( 'Bring your team, and set up by asking', 'zorem-ai-agent-connector' ),
		'sub'     => __( 'Your staff can use an agent with their own login, and your AI app can do more of the setup for you.', 'zorem-ai-agent-connector' ),
		'cards'   => array(
			array(
				'icon'   => 'users',
				'tint'   => '#eff6ff',
				'accent' => '#2563eb',
				'title'  => __( 'Open an agent to your team', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Choose which WordPress roles may use an agent. Each person connects their own AI app from a page on your site, and can do only what their account allows.', 'zorem-ai-agent-connector' ),
				'new'    => true,
			),
			array(
				'icon'   => 'eye',
				'tint'   => '#ecfdf5',
				'accent' => '#059669',
				'title'  => __( 'See who is behind each connection', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Every connected app shows the person who uses it. Disconnect one person without affecting the others.', 'zorem-ai-agent-connector' ),
				'new'    => true,
			),
			array(
				'icon'   => 'refresh-cw',
				'tint'   => '#f5f3ff',
				'accent' => '#7c3aed',
				'title'  => __( 'Knowledgebase with GitHub', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Keep the facts your agents use in a GitHub repository, and sync them with your site.', 'zorem-ai-agent-connector' ),
				'new'    => true,
			),
			array(
				'icon'   => 'image',
				'tint'   => '#fce7f3',
				'accent' => '#db2777',
				'title'  => __( 'Images made by your AI app', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Ask for a picture for a post. The AI app makes it, uploads it and sets it as the featured image.', 'zorem-ai-agent-connector' ),
				'new'    => true,
			),
			array(
				'icon'   => 'trash',
				'tint'   => '#fee2e2',
				'accent' => '#dc2626',
				'title'  => __( 'Clean up your images', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Delete up to 50 images in one request. It always waits for your approval, and images found in use are skipped.', 'zorem-ai-agent-connector' ),
				'new'    => true,
			),
			array(
				'icon'   => 'settings',
				'tint'   => '#fef3c7',
				'accent' => '#d97706',
				'title'  => __( 'Set up by asking', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Ask your AI app to set up skills, jobs, knowledge and settings. Important changes wait for your approval.', 'zorem-ai-agent-connector' ),
				'new'    => true,
			),
		),
	),
	array(
		'eyebrow' => __( 'Why Zorem Agents OS Pro', 'zorem-ai-agent-connector' ),
		'title'   => __( 'Everything else in PRO', 'zorem-ai-agent-connector' ),
		'sub'     => __( 'Built for sites where AI does real work every day: more agents, more tools, and a record of everything they did.', 'zorem-ai-agent-connector' ),
		'cards'   => array(
			array(
				'icon'   => 'calendar',
				'tint'   => '#eff6ff',
				'accent' => '#2563eb',
				'title'  => __( 'Jobs on a timetable', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'An agent can work by itself, for example check for late orders every morning. Every change a job wants waits for your yes.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'book-open',
				'tint'   => '#f5f3ff',
				'accent' => '#7c3aed',
				'title'  => __( 'Library of ready-made jobs', 'zorem-ai-agent-connector' ),
				'desc'   => __( '13 recipes for Zorem plugins, such as pickup reminders, late deliveries and weekly sales by country. Set one up in a few clicks.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'plug',
				'tint'   => '#e0f2fe',
				'accent' => '#0284c7',
				'title'  => __( 'Connection Center', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Connect your AI providers, email and Brevo in one place. Your keys are stored encrypted on your site.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'sparkles',
				'tint'   => '#fce7f3',
				'accent' => '#db2777',
				'title'  => __( 'An AI for each agent', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Choose Claude, ChatGPT, Gemini, DeepSeek or Grok for each agent, with your own key and a daily spending limit for its jobs.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'mail',
				'tint'   => '#fef3c7',
				'accent' => '#d97706',
				'title'  => __( 'Email and Brevo campaigns', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Agents write and send emails from your site email or Gmail, and draft Brevo campaigns. A campaign is sent only after you approve it.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'check-circle',
				'tint'   => '#ecfdf5',
				'accent' => '#059669',
				'title'  => __( 'Approvals with Undo', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Risky actions wait for your yes. Correct the details before you approve, and undo many changes for 7 days.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'shield-check',
				'tint'   => '#f5f3ff',
				'accent' => '#7c3aed',
				'title'  => __( 'Protection from hidden instructions', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'A review or order note can hide a message meant for your AI. PRO looks for these and marks the text as untrusted.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'sliders-horizontal',
				'tint'   => '#fef3c7',
				'accent' => '#d97706',
				'title'  => __( 'Change limits', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Hold any price change over 30%, or more than 20 products changed at once. You choose the limits for each agent.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'bell',
				'tint'   => '#fee2e2',
				'accent' => '#dc2626',
				'title'  => __( 'Email and Slack alerts', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Know quickly when an agent is blocked, loses its connection or nears its limit. Suspend it from the alert.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'mail',
				'tint'   => '#e0f2fe',
				'accent' => '#0284c7',
				'title'  => __( 'Activity report by email', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'A weekly or monthly summary of what every agent did, with a PDF. Agencies can put their own name on it.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'dashboard',
				'tint'   => '#eff6ff',
				'accent' => '#2563eb',
				'title'  => __( 'Dashboard', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Every agent’s health score, work and blocked attempts on one screen. Suspend one agent, or all of them.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'chart',
				'tint'   => '#ecfdf5',
				'accent' => '#059669',
				'title'  => __( 'Store sales reports', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Ask “What sold best this month?” and get sales, top products, coupons, taxes and stock levels. Needs WooCommerce.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'book-open',
				'tint'   => '#f5f3ff',
				'accent' => '#7c3aed',
				'title'  => __( 'Instructions and ready-made skills', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Tell each agent its role, tone and rules, or start from a ready-made skill. Go back to any of the last 10 versions.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'link',
				'tint'   => '#e0f2fe',
				'accent' => '#0284c7',
				'title'  => __( 'One link for all your apps', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Add one link to Claude, ChatGPT or Grok, then choose which agent the app works as.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'store',
				'tint'   => '#fef3c7',
				'accent' => '#d97706',
				'title'  => __( 'Create orders by asking', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Make a phone order, a replacement or a free order, with your own prices and subscription products.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'layers',
				'tint'   => '#eff6ff',
				'accent' => '#2563eb',
				'title'  => __( 'More agents', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Give Claude, ChatGPT, Codex or each team its own agent, with its own permissions, token and MCP address. Revoke one without touching the others.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'sparkles',
				'tint'   => '#f5f3ff',
				'accent' => '#7c3aed',
				'title'  => __( 'Ready-made profiles', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Start an agent as Store Admin, Support, Fulfillment, Supplier or Shopping Agent, or use a permission template such as Content writer or Read-only analyst.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'clipboard-list',
				'tint'   => '#ecfdf5',
				'accent' => '#059669',
				'title'  => __( 'Activity Log', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Up to a year of history instead of 7 days, with what was asked and what came back for every call, and CSV export.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'package',
				'tint'   => '#fce7f3',
				'accent' => '#db2777',
				'title'  => __( 'Plugins, publishing and SEO', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Install, update and switch plugins, publish and schedule posts, and set SEO titles, descriptions and focus keyphrases — by asking.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'app-window',
				'tint'   => '#e0f2fe',
				'accent' => '#0284c7',
				'title'  => __( 'Site building', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Site title and tagline, homepage, logo, site icon, header menus, templates, colours and fonts — changed by asking.', 'zorem-ai-agent-connector' ),
			),
			array(
				'icon'   => 'message-square',
				'tint'   => '#fee2e2',
				'accent' => '#dc2626',
				'title'  => __( 'Shopping agents', 'zorem-ai-agent-connector' ),
				'desc'   => __( 'Approve the agents AI Assistant proposes for your customers, each with its own permissions and customer data masked.', 'zorem-ai-agent-connector' ),
			),
		),
	),
);

// Icons ZUI's set does not have, drawn the same way.
$ai_agent_os_gp_paths = array(
	'users'     => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
	'image'     => '<rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
	'trash'     => '<path d="M3 6h18"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>',
	'calendar'  => '<rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
	'plug'      => '<path d="M12 22v-5M9 8V2M15 8V2M18 8v5a4 4 0 0 1-4 4h-4a4 4 0 0 1-4-4V8Z"/>',
	'chart'     => '<path d="M3 3v18h18"/><path d="M8 17v-4M13 17V8M18 17V5"/>',
	'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>',
	'link'      => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
);

// Free vs PRO, in groups. True: included; a string: the limit in that edition; a fourth value of true adds the "New" label.
$ai_agent_os_compare = array(
	array(
		'title' => __( 'Connect', 'zorem-ai-agent-connector' ),
		'rows'  => array(
			array( __( 'Connect Claude, ChatGPT, Grok and Codex', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Website Brain', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Knowledgebase: facts your agent uses in its answers', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Sync the Knowledgebase with GitHub', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Automatic updates', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'One shared link for all your apps', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Connection Center for AI providers, email and Brevo', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Choose the AI for each agent', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'A fallback AI when the main one does not answer', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Priority email support', 'zorem-ai-agent-connector' ), false, true ),
		),
	),
	array(
		'title' => __( 'Agents and skills', 'zorem-ai-agent-connector' ),
		'rows'  => array(
			array( __( 'Agents', 'zorem-ai-agent-connector' ), __( '1', 'zorem-ai-agent-connector' ), __( 'Unlimited', 'zorem-ai-agent-connector' ) ),
			array( __( 'Skills', 'zorem-ai-agent-connector' ), __( '1', 'zorem-ai-agent-connector' ), __( 'Unlimited', 'zorem-ai-agent-connector' ) ),
			array( __( 'Ready-made agent profiles', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Permission templates', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Instructions for each agent', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Ready-made skills', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Version history for instructions and skills, with restore', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Agents proposed by AI Assistant', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Open an agent to WordPress roles, each person with their own login', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'A page where people connect and disconnect their AI apps', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Restore an agent you deleted', 'zorem-ai-agent-connector' ), false, true, true ),
		),
	),
	array(
		'title' => __( 'Jobs', 'zorem-ai-agent-connector' ),
		'rows'  => array(
			array( __( 'Jobs on a timetable, with a calendar', 'zorem-ai-agent-connector' ), false, true ),
			array( __( '13 ready-made recipes for Zorem plugins', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Limits for steps and AI spending', 'zorem-ai-agent-connector' ), false, true ),
		),
	),
	array(
		'title' => __( 'Tools', 'zorem-ai-agent-connector' ),
		'rows'  => array(
			array( __( 'WordPress tools (posts, pages, comments, media, menus, custom post types)', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'WooCommerce tools (orders, products and order notes)', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Tools from your other plugins', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Plugin, publishing and SEO tools', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Site-building tools', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Upload images your AI app makes', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Delete up to 50 images in one request', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Store sales reports', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Create orders with your own prices and subscriptions', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Write and send emails from your site email or Gmail', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Brevo contacts and campaigns', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Manage your agents by asking', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Set up skills, jobs, knowledge and settings by asking', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Auto-grant new tools when a plugin adds them', 'zorem-ai-agent-connector' ), false, true ),
		),
	),
	array(
		'title' => __( 'Safety and control', 'zorem-ai-agent-connector' ),
		'rows'  => array(
			array( __( 'Exact None / Read / Write permissions per tool', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Risk ratings, destructive switch and personal-data masking', 'zorem-ai-agent-connector' ), true, true ),
			array( __( 'Approvals for big changes and destructive actions', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Correct a request before you approve it', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Undo many approved changes for 7 days', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Cancel a planned change after you approved it', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'See who is behind each connection, and disconnect one person', 'zorem-ai-agent-connector' ), false, true, true ),
			array( __( 'Change limits for each agent', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Protection from hidden instructions', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Dashboard with health scores', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Activity Log', 'zorem-ai-agent-connector' ), __( '7 days', 'zorem-ai-agent-connector' ), __( 'Up to 1 year', 'zorem-ai-agent-connector' ) ),
			array( __( 'Full request and reply, and CSV export', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Email and Slack alerts', 'zorem-ai-agent-connector' ), false, true ),
			array( __( 'Weekly or monthly activity report by email', 'zorem-ai-agent-connector' ), false, true ),
		),
	),
);

$ai_agent_os_outcomes = array(
	array(
		'side'    => 'before',
		'eyebrow' => __( 'Zorem Agents OS', 'zorem-ai-agent-connector' ),
		'title'   => __( 'One agent for every app', 'zorem-ai-agent-connector' ),
		'icon'    => 'info',
		'items'   => array(
			__( 'Every AI app shares the same agent and the same permissions', 'zorem-ai-agent-connector' ),
			__( 'The agent works only while you ask it', 'zorem-ai-agent-connector' ),
			__( 'A 7-day log of what the agent did, without the request and reply', 'zorem-ai-agent-connector' ),
			__( 'Every agent starts from scratch, with no ready-made profiles', 'zorem-ai-agent-connector' ),
			__( 'No plugin, publishing or SEO tools', 'zorem-ai-agent-connector' ),
			__( 'Delete tools are either on or off', 'zorem-ai-agent-connector' ),
			__( 'You find out about a problem later', 'zorem-ai-agent-connector' ),
			__( 'No limit on how much an agent changes at once', 'zorem-ai-agent-connector' ),
		),
	),
	array(
		'side'    => 'after',
		'eyebrow' => __( 'Zorem Agents OS Pro', 'zorem-ai-agent-connector' ),
		'title'   => __( 'Every agent, every tool, on record', 'zorem-ai-agent-connector' ),
		'icon'    => 'check-circle',
		'items'   => array(
			__( 'Each app or team gets its own agent and only the access it needs', 'zorem-ai-agent-connector' ),
			__( 'Jobs run on a timetable, and ask before each change', 'zorem-ai-agent-connector' ),
			__( 'Up to a year of history with every request and reply, ready to export', 'zorem-ai-agent-connector' ),
			__( 'Start agents as Store Admin, Support or Fulfillment in one click', 'zorem-ai-agent-connector' ),
			__( 'Manage plugins, publish, schedule and set SEO by asking', 'zorem-ai-agent-connector' ),
			__( 'The agent can ask you first, each time', 'zorem-ai-agent-connector' ),
			__( 'You get an email or Slack message', 'zorem-ai-agent-connector' ),
			__( 'Large changes stop and wait for you', 'zorem-ai-agent-connector' ),
		),
	),
);
?>
<div class="aaos-gp">

	<?php // 1) Hero: eyebrow, headline, call to action, plan status. ?>
	<div class="aaos-gp-hero">
		<div class="aaos-gp-hero__orb aaos-gp-hero__orb--a"></div>
		<div class="aaos-gp-hero__orb aaos-gp-hero__orb--b"></div>
		<div class="aaos-gp-hero__orb aaos-gp-hero__orb--c"></div>

		<div class="aaos-gp-hero__inner">
			<span class="aaos-gp-hero__eyebrow">
				<?php \Zorem\UI\icon( 'sparkles' ); ?>
				<span><?php esc_html_e( 'Upgrade to Zorem Agents OS Pro', 'zorem-ai-agent-connector' ); ?></span>
			</span>
			<h1 class="aaos-gp-hero__title"><?php esc_html_e( 'Run AI agents across your whole site.', 'zorem-ai-agent-connector' ); ?></h1>
			<p class="aaos-gp-hero__lead">
				<?php esc_html_e( 'More agents, jobs that run on a timetable, your approval on risky actions, and a full record of everything your agents do.', 'zorem-ai-agent-connector' ); ?>
			</p>

			<div class="aaos-gp-hero__actions">
				<a class="aaos-gp-btn aaos-gp-btn--primary" href="<?php echo esc_url( $ai_agent_os_upgrade ); ?>" target="_blank" rel="noopener noreferrer">
					<?php \Zorem\UI\icon( 'zap' ); ?>
					<span><?php esc_html_e( 'Get Zorem Agents OS Pro', 'zorem-ai-agent-connector' ); ?></span>
				</a>
			</div>

			<div class="aaos-gp-hero__trust">
				<span class="aaos-gp-hero__trust-item"><?php \Zorem\UI\icon( 'shield-check' ); ?><?php esc_html_e( 'Your agent and permissions carry over', 'zorem-ai-agent-connector' ); ?></span>
				<span class="aaos-gp-hero__trust-item"><?php \Zorem\UI\icon( 'message-square' ); ?><?php esc_html_e( 'Priority email support', 'zorem-ai-agent-connector' ); ?></span>			</div>
		</div>

		<div class="aaos-gp-hero__badge">
			<span class="aaos-gp-hero__badge-dot"></span>
			<div>
				<div class="aaos-gp-hero__badge-eyebrow"><?php esc_html_e( 'Plan status', 'zorem-ai-agent-connector' ); ?></div>
				<div class="aaos-gp-hero__badge-val"><?php esc_html_e( 'Free edition', 'zorem-ai-agent-connector' ); ?></div>
			</div>
		</div>
	</div>

	<?php // 2) Four facts. ?>
	<div class="aaos-gp-stats">
		<?php foreach ( $ai_agent_os_stats as $ai_agent_os_stat ) : ?>
			<div class="aaos-gp-stat">
				<span class="aaos-gp-stat__icon" style="background: <?php echo esc_attr( $ai_agent_os_stat['tint'] ); ?>; color: <?php echo esc_attr( $ai_agent_os_stat['accent'] ); ?>;">
					<?php \Zorem\UI\icon( $ai_agent_os_stat['icon'] ); ?>
				</span>
				<div class="aaos-gp-stat__num"><?php echo esc_html( $ai_agent_os_stat['value'] ); ?></div>
				<div class="aaos-gp-stat__label"><?php echo esc_html( $ai_agent_os_stat['label'] ); ?></div>
				<div class="aaos-gp-stat__sub"><?php echo esc_html( $ai_agent_os_stat['sub'] ); ?></div>
			</div>
		<?php endforeach; ?>
	</div>

	<?php // 3) PRO features: the new ones first, then everything else. ?>
	<?php foreach ( $ai_agent_os_powers as $ai_agent_os_section ) : ?>
		<div class="aaos-gp-section">
			<div class="aaos-gp-section__head">
				<span class="aaos-gp-section__eyebrow"><?php echo esc_html( $ai_agent_os_section['eyebrow'] ); ?></span>
				<h2 class="aaos-gp-section__title"><?php echo esc_html( $ai_agent_os_section['title'] ); ?></h2>
				<p class="aaos-gp-section__sub"><?php echo esc_html( $ai_agent_os_section['sub'] ); ?></p>
			</div>

			<div class="aaos-gp-powers">
				<?php foreach ( $ai_agent_os_section['cards'] as $ai_agent_os_power ) : ?>
					<div class="aaos-gp-power">
						<div class="aaos-gp-power__top">
							<span class="aaos-gp-power__icon" style="background: <?php echo esc_attr( $ai_agent_os_power['tint'] ); ?>; color: <?php echo esc_attr( $ai_agent_os_power['accent'] ); ?>;">
								<?php
								if ( isset( $ai_agent_os_gp_paths[ $ai_agent_os_power['icon'] ] ) ) {
									echo '<svg class="zui-icon" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' . $ai_agent_os_gp_paths[ $ai_agent_os_power['icon'] ] . '</svg>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Fixed SVG paths written above.
								} else {
									\Zorem\UI\icon( $ai_agent_os_power['icon'] );
								}
								?>
							</span>
							<?php if ( ! empty( $ai_agent_os_power['new'] ) ) : ?>
								<span class="zui-badge zui-badge--accent"><?php esc_html_e( 'New', 'zorem-ai-agent-connector' ); ?></span>
							<?php endif; ?>
						</div>
						<h3 class="aaos-gp-power__title"><?php echo esc_html( $ai_agent_os_power['title'] ); ?></h3>
						<p class="aaos-gp-power__desc"><?php echo esc_html( $ai_agent_os_power['desc'] ); ?></p>
						<span class="aaos-gp-power__chip"><?php \Zorem\UI\icon( 'check' ); ?><?php esc_html_e( 'Included in PRO', 'zorem-ai-agent-connector' ); ?></span>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
	<?php endforeach; ?>

	<?php // 4) Free vs PRO. ?>
	<div class="aaos-gp-section">
		<div class="aaos-gp-section__head">
			<span class="aaos-gp-section__eyebrow"><?php esc_html_e( 'Compare', 'zorem-ai-agent-connector' ); ?></span>
			<h2 class="aaos-gp-section__title"><?php esc_html_e( 'Zorem Agents OS and Zorem Agents OS Pro', 'zorem-ai-agent-connector' ); ?></h2>
		</div>

		<div class="aaos-gp-compare">
			<div class="aaos-gp-compare__row aaos-gp-compare__row--head">
				<span><?php esc_html_e( 'Feature', 'zorem-ai-agent-connector' ); ?></span>
				<span><?php esc_html_e( 'Free', 'zorem-ai-agent-connector' ); ?><small><?php esc_html_e( 'Your plan', 'zorem-ai-agent-connector' ); ?></small></span>
				<span class="is-pro"><?php esc_html_e( 'PRO', 'zorem-ai-agent-connector' ); ?><small><?php esc_html_e( 'Recommended', 'zorem-ai-agent-connector' ); ?></small></span>
			</div>
			<?php foreach ( $ai_agent_os_compare as $ai_agent_os_group ) : ?>
				<h3 class="aaos-gp-compare__group"><?php echo esc_html( $ai_agent_os_group['title'] ); ?></h3>
				<?php foreach ( $ai_agent_os_group['rows'] as $ai_agent_os_row ) : ?>
					<div class="aaos-gp-compare__row">
						<span class="aaos-gp-compare__feature">
							<?php echo esc_html( $ai_agent_os_row[0] ); ?>
							<?php if ( ! empty( $ai_agent_os_row[3] ) ) : ?>
								<span class="zui-badge zui-badge--accent"><?php esc_html_e( 'New', 'zorem-ai-agent-connector' ); ?></span>
							<?php endif; ?>
						</span>
						<?php foreach ( array( 1, 2 ) as $ai_agent_os_col ) : ?>
							<span class="aaos-gp-compare__cell<?php echo 2 === $ai_agent_os_col ? ' is-pro' : ''; ?>">
								<?php if ( true === $ai_agent_os_row[ $ai_agent_os_col ] ) : ?>
									<span class="aaos-gp-compare__yes" aria-label="<?php esc_attr_e( 'Included', 'zorem-ai-agent-connector' ); ?>"><?php \Zorem\UI\icon( 'check' ); ?></span>
								<?php elseif ( false === $ai_agent_os_row[ $ai_agent_os_col ] ) : ?>
									<span class="aaos-gp-compare__no" aria-label="<?php esc_attr_e( 'Not included', 'zorem-ai-agent-connector' ); ?>"><?php \Zorem\UI\icon( 'x' ); ?></span>
								<?php else : ?>
									<strong><?php echo esc_html( (string) $ai_agent_os_row[ $ai_agent_os_col ] ); ?></strong>
								<?php endif; ?>
							</span>
						<?php endforeach; ?>
					</div>
				<?php endforeach; ?>
			<?php endforeach; ?>
		</div>
	</div>

	<?php // 5) Before and after. ?>
	<div class="aaos-gp-section">
		<div class="aaos-gp-section__head">
			<span class="aaos-gp-section__eyebrow"><?php esc_html_e( 'Before / After', 'zorem-ai-agent-connector' ); ?></span>
			<h2 class="aaos-gp-section__title"><?php esc_html_e( 'What changes the day you upgrade', 'zorem-ai-agent-connector' ); ?></h2>
		</div>

		<div class="aaos-gp-outcomes">
			<?php foreach ( $ai_agent_os_outcomes as $ai_agent_os_outcome ) : ?>
				<div class="aaos-gp-outcome aaos-gp-outcome--<?php echo esc_attr( $ai_agent_os_outcome['side'] ); ?>">
					<div class="aaos-gp-outcome__head">
						<span class="aaos-gp-outcome__icon"><?php \Zorem\UI\icon( $ai_agent_os_outcome['icon'] ); ?></span>
						<div>
							<span class="aaos-gp-outcome__eyebrow"><?php echo esc_html( $ai_agent_os_outcome['eyebrow'] ); ?></span>
							<h3 class="aaos-gp-outcome__title"><?php echo esc_html( $ai_agent_os_outcome['title'] ); ?></h3>
						</div>
					</div>
					<ul class="aaos-gp-outcome__list">
						<?php foreach ( $ai_agent_os_outcome['items'] as $ai_agent_os_item ) : ?>
							<li>
								<span class="aaos-gp-outcome__bullet"><?php \Zorem\UI\icon( 'before' === $ai_agent_os_outcome['side'] ? 'x' : 'check' ); ?></span>
								<span><?php echo esc_html( $ai_agent_os_item ); ?></span>
							</li>
						<?php endforeach; ?>
					</ul>
				</div>
			<?php endforeach; ?>
		</div>
	</div>

	<?php // 6) Closing call to action. ?>
	<div class="aaos-gp-cta">
		<div class="aaos-gp-cta__orb"></div>
		<div class="aaos-gp-cta__content">
			<span class="aaos-gp-cta__eyebrow"><?php \Zorem\UI\icon( 'zap' ); ?><?php esc_html_e( 'Ready when you are', 'zorem-ai-agent-connector' ); ?></span>
			<h2 class="aaos-gp-cta__title"><?php esc_html_e( 'Unlock every agent feature for your site today', 'zorem-ai-agent-connector' ); ?></h2>
			<p class="aaos-gp-cta__sub"><?php esc_html_e( 'Install Zorem Agents OS Pro. Your Admin Assistant, its token, MCP address and permissions are already there.', 'zorem-ai-agent-connector' ); ?></p>
		</div>
		<div class="aaos-gp-cta__action">
			<a class="aaos-gp-btn aaos-gp-btn--primary aaos-gp-btn--xl" href="<?php echo esc_url( $ai_agent_os_upgrade ); ?>" target="_blank" rel="noopener noreferrer">
				<?php \Zorem\UI\icon( 'arrow-right' ); ?>
				<span><?php esc_html_e( 'Get started with PRO', 'zorem-ai-agent-connector' ); ?></span>
			</a>
		</div>
	</div>

</div>

=== Zorem Agents OS – Connect Claude & ChatGPT via MCP ===
Contributors: zorem,gaurav1092,eranzorem,yashpatel1007
Tags: mcp, claude, chatgpt, ai agent, mcp server
Requires at least: 6.9
Tested up to: 7.1
Requires PHP: 8.0
WC requires at least: 5.0
WC tested up to: 11.3.1
Stable tag: 1.6
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Connect Claude, ChatGPT and any AI to your WordPress site over MCP — safely, through an agent with its own identity, not your admin login.

== Description ==

**Your WordPress site just became AI-ready — safely.**

Most AI tools want your admin password. Agents OS gives AI its own secure identity instead. Connect Claude or ChatGPT in 2 minutes, control exactly what it can touch, and revoke access in one click.

**Trusted by WooCommerce store owners worldwide. Built by Zorem — Official WooCommerce Partner, 70,000+ active installs across our plugin catalog.**

**See it in action — connect Claude to your WordPress site in 2 minutes:**

https://www.youtube.com/watch?v=IDAZMM6Oefg

*The video shows Agents OS PRO. This free plugin gives you one fully featured agent; PRO features are listed below.*

= How It Works =

1. Activate the plugin. Your Admin Assistant agent is ready, holding the WordPress tools this plugin adds, with delete tools switched off.
2. Copy the agent's MCP address from its Connection tab and add it to your AI app as a custom connector.
3. Approve the sign-in. Ask in plain words: "Draft a post about our summer sale", "Reply to the newest comment", "What orders came in today?", "Mark order #1234 as shipped."

Every request goes through the agent — it runs as its own hidden WordPress account, is lent only the capabilities a tool needs for that one call, and never the ones that change users, plugins or site code.

= Go Further with Agents OS PRO =

👉 [Get Agents OS PRO](https://www.zorem.com/product/agents-os/?utm_source=zorem-agents-os&utm_medium=wp-org-readme&utm_campaign=go-pro) — unlimited agents, activity logs, ready-made profiles and more.

* **Unlimited agents** — give Claude, ChatGPT, Codex or each team member their own agent, with its own permissions, token and MCP address. Revoke one without touching the others.
* **Ready-made profiles** — start an agent as Store Admin, Support, Fulfillment, Supplier or Shopping Agent, with the right permissions already set.
* **Activity Log** — every call your agents make and every one that was refused, kept for up to 365 days, with a 30-day summary and CSV export.
* **More tools** — install and update plugins, publish and schedule posts, set SEO titles and descriptions, and change the site title, homepage, logo, menus, templates, colours and fonts by asking.
* **Priority email support.**

Upgrading needs no setup: your Admin Assistant, its token, MCP address and permissions carry over.

📖 [Agents OS PRO documentation](https://docs.zorem.com/docs/ai-agent-os/)

= Built for WooCommerce Stores =

Agents OS was built by the team behind **Advanced Shipment Tracking**, used by 70,000+ WooCommerce stores. We understand what store owners need from AI — and what they need to keep safe.

Ask Claude: *"What orders came in today?"* — it queries WooCommerce and tells you. *"Mark order #1234 as shipped"* — done. *"Create a draft product for the new hoodie"* — drafted and waiting for your review.

**When you install Agents OS alongside your other Zorem plugins, each one automatically creates its own agent with predefined abilities:**

* AST active → Shipping Agent with fulfillment abilities
* Advanced Local Pickup active → Pickup Agent
* Customer Email Verification active → Email Verification Agent
* Country Based Restrictions active → Restrictions Agent

No setup. The right permissions are already set.

= What's Included =

* **Ready on activation** — your Admin Assistant is set up for you. Nothing to configure before you connect.
* **Connect by signing in** — add the agent's address to claude.ai, Claude Desktop, ChatGPT or any client with an "add custom connector" box, then approve one screen. For apps that cannot sign in, such as Codex, issue a token instead; it is shown once and stored only as a hash.
* **43 WordPress tools** — posts, pages, categories and tags; comments; the media library; the user list (read only); navigation menus; custom post types and their terms; and site tools such as statistics, post meta, active plugins, search and replace, and clearing the cache.
* **WooCommerce tools** — with WooCommerce active, the agent can look up orders and products, read and add order notes, change an order's status, and create, update or delete products, using WooCommerce's own tools. Each is granted to nothing until you grant it.
* **Website Brain** — your store policies, chosen pages, WooCommerce settings and installed plugins, ready for the agent to answer from.
* **Exact permissions per tool** — set each section to Off, View only or Full, or grant permissions one at a time, each marked View, Change or Delete. Every tool is rated Read, Write or Destructive so you can see what it can do.
* **Safe defaults** — destructive tools stay off until you switch them on, deleting only moves to the trash, and new content is saved as a draft unless the agent asks to publish.
* **Private by default** — no tracking, no telemetry and no call to a Zorem server.

= Works With =

* **Claude** — claude.ai and Claude Desktop, by signing in
* **ChatGPT** — with developer mode turned on, by signing in
* **Grok** — grok.com, by signing in (Settings → Connect Apps)
* **Codex** — with the agent's token
* **Cursor, VS Code, Claude Code** and other MCP clients — by signing in, or with the agent's token

Signing in needs your site to be served over HTTPS. Without it, connect with the agent's token.

= What It Keeps Safe =

Connecting an AI app with an administrator's password gives it everything. Agents OS gives it only what it needs:

* **No shared passwords** — the AI app connects as the agent, through its own address, never as you.
* **No access to users, plugins or site code** — those capabilities are never lent to the agent, and there is no tool that changes the agent's own permissions.
* **No surprise deletions** — destructive tools stay off until you switch them on, and deleting only moves to the trash.
* **No customer data where it does not belong** — names, emails, phone numbers and addresses are masked when the agent does not act for the administrator.
* **One click to stop it** — revoke the agent and its token and sign-ins stop working at once; its permissions are kept so you can reactivate it.

= Website Brain: What Your Agent Knows =

Without your own content, an AI app guesses. The **Website Brain** gives your agent what your site knows, so it answers from what you wrote:

* **Your pages and posts** — only the ones you tick, never drafts or password-protected pages.
* **Store policies and settings** — with WooCommerce, the policy pages you chose and your store settings. Never prices, stock, orders or customers.
* **Your installed plugins** — what each one does, read from its files without running its code.

The agent reads a plugin's knowledge only while it holds one of that plugin's tools, reads nothing while revoked, and never sees keys or passwords.

= Who Uses Zorem Agents OS =

* **WooCommerce store owners** — manage orders, products and customer queries by chat. No admin login shared.
* **Bloggers and publishers** — draft a post, fix a category or tidy tags from the chat.
* **Editorial sites** — triage comments and move drafts forward from one place.
* **Agencies** — one agent per client site, each with its own tools, revoked in a click.
* **Developers** — connect Cursor, VS Code or Claude Code with the agent's token.

= Documentation & Support =

* 📖 [Full documentation and setup guides](https://docs.zorem.com/docs/zorem-ai-agent-connector/)
* 📖 [Agents OS PRO documentation](https://docs.zorem.com/docs/ai-agent-os/)
* 💬 [WordPress.org support forum](https://wordpress.org/support/plugin/zorem-ai-agent-connector/)

= More Plugins by Zorem =

* [Advanced Shipment Tracking for WooCommerce](https://www.zorem.com/product/woocommerce-advanced-shipment-tracking/?utm_source=zorem-agents-os&utm_medium=wp-org-readme&utm_campaign=add-ons) — Shipment tracking for WooCommerce orders, trusted by 70,000+ stores.
* [SMS for WooCommerce](https://www.zorem.com/product/sms-for-woocommerce/?utm_source=zorem-agents-os&utm_medium=wp-org-readme&utm_campaign=add-ons) — Automated SMS order and shipping notifications.
* [Zorem Returns](https://www.zorem.com/product/zorem-returns/?utm_source=zorem-agents-os&utm_medium=wp-org-readme&utm_campaign=add-ons) — Self-service returns, exchanges and store credit for WooCommerce.

Explore the full catalog at [zorem.com →](https://www.zorem.com/)

== Privacy ==

This plugin sends no data anywhere by default.

**The agent you connect.** The agent reaches your site only through its MCP address, after you approve its sign-in or with the token you issued. What it receives is exactly what its permissions allow, and it goes to the app the agent runs in, such as Claude Desktop, and to that app's AI provider. Names, emails, phone numbers and addresses are masked when the agent does not act for the administrator, unless you turn masking off. Revoke the agent and nothing more is sent. The plugin keeps no log of the agent's calls.

**The Website Brain.** What the Website Brain knows is stored in its own tables in your database: copies of the pages and posts you choose, your WooCommerce settings (never prices, stock or orders), and facts read from your installed plugins' files. Secrets such as keys and passwords are redacted before an agent sees an entry. It is read only by the agent, within its permissions, and leaves your site only in the answers the agent receives. It is deleted on uninstall when "Delete all data when uninstalling" is on in Settings, unless Agents OS PRO or AI Shopping Assistant is still installed and using it.

== External services ==

**An MCP client's own address (only while a client is signing in).** When a client starts connecting by sign-in and identifies itself by a web address (a "client ID metadata document", as claude.ai does), the site fetches that one document, over https only, to learn the client's name and where to send the person back; nothing about your site or its users is sent, and private, local and non-standard addresses are refused. The sign-in itself only works on an https site.

That document belongs to the AI app's own publisher, not to Zorem, so the terms that apply to it are theirs.

**An AI provider you set up yourself (Website Brain AI drafts, off by default).** Only if you configure an AI provider in WordPress (for example an Anthropic or OpenAI key) and turn on AI drafts, offered alongside AI Shopping Assistant, does the Website Brain send a chosen plugin's documentation to that provider to draft a summary, which waits for your approval. That provider's terms apply, for example [Anthropic](https://www.anthropic.com/legal) or [OpenAI](https://openai.com/policies/).

No other external service is contacted. There is no tracking and no telemetry, and no call to a Zorem server.

== Bundled third-party code ==

This plugin bundles the [WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter), which serves the agent's MCP address on top of the WordPress Abilities API. It is copyright the WordPress contributors and licensed GPL-2.0-or-later, the same licence as this plugin; the full text ships with it in `vendor-bundled/mcp-adapter/LICENSE.md`. It is bundled rather than required as a separate plugin so this one works on activation.

The admin screens use Zorem's own ZUI component library (`assets/zui/`), also GPL-2.0-or-later.

== Installation ==

1. Go to **Plugins > Add New** in your WordPress admin and search for "Zorem Agents OS".
2. Click **Install Now**, then **Activate**.
3. Go to **Zorem Agents OS > Agent**. Your Admin Assistant is there, holding the WordPress tools this plugin adds.
4. On its **Connection** tab, copy the MCP address into your AI app (for example claude.ai > Settings > Connectors > Add custom connector) and approve the sign-in.
5. Under **Access** on the same tab, turn destructive tools or data masking on or off at any time; the change applies on the agent's next request.

Alternatively, upload the `zorem-ai-agent-connector` folder to `/wp-content/plugins/` and activate it through the Plugins menu.

== Screenshots ==

1. The Admin Assistant agent, set up the moment you activate the plugin — the WordPress tools it holds, with delete tools switched off by default.
2. The Connection tab: copy the agent's MCP address straight into your AI app, or issue a token for apps that cannot sign in.
3. The Permissions tab — set a whole section to Off, View only or Full, or grant permissions one at a time, each marked View, Change or Delete so you can see at a glance what it can do.
4. The Status screen: versions, database tables, the MCP Adapter and anything that needs a look, with diagnostics you can copy into a support ticket.

== Frequently Asked Questions ==

= What is MCP? =

MCP (Model Context Protocol) is the open standard AI apps use to call tools on other systems. Zorem Agents OS gives the agent its own MCP address on your site, served by the official WordPress MCP Adapter.

= Which AI apps can I connect? =

Claude (claude.ai and Claude Desktop), ChatGPT and Grok connect by signing in. Codex connects with a token. Cursor, VS Code, Claude Code and other MCP clients connect by signing in or with a token.

= Do I need to copy a token or edit a config file? =

No, for apps that sign in: you paste the agent's address and approve one screen. A token is only needed for apps that cannot sign in, such as Codex. Sign-in needs your site to be served over HTTPS; without it, use a token.

= Can the agent delete my content, or publish without asking? =

Deleting works only if you turn on the agent's destructive switch, and even then it only moves posts and pages to the trash. New posts and pages are saved as drafts unless the agent asks to publish them.

= Can the agent change users, plugins, site code or its own permissions? =

No. Those capabilities are never lent to the agent, the user list is read only, and there is no tool that changes the agent's permissions.

= Can I limit which tools the agent uses? =

Yes. Open the agent's Permissions tab and set a whole section to Off, View only or Full, or grant permissions one at a time — each is marked View, Change or Delete, and "Show only what's on" hides the rest.

= Can I see what the agent did? =

This plugin keeps no log of the agent's calls. What the agent changed shows up where you would normally look: a post's revisions, the comment it replied to, the menu it edited. [Agents OS PRO](https://www.zorem.com/product/agents-os/?utm_source=zorem-agents-os&utm_medium=wp-org-readme&utm_campaign=go-pro) adds a full Activity Log of every call and every refusal.

= What is the Website Brain, and does it read my whole site? =

It is the knowledge your agent answers from: store policies, the pages you tick, WooCommerce settings and what your installed plugins do. It reads nothing until you tick it, never reads orders, customers, prices or stock, never runs plugin code, and needs no AI key — nothing is sent anywhere. Open **Zorem Agents OS > Website Brain** to choose what it reads.

= Does it work without WooCommerce? =

Yes. Zorem Agents OS works on any WordPress site and needs no other plugin. With WooCommerce active, its own AI tools appear on the agent's Permissions tab, granted to nothing until you grant them.

= Can tools from my other plugins be used too? =

Yes. Any plugin that registers abilities with the WordPress Abilities API appears on the Permissions tab as soon as it is active, rated like the rest and granted to nothing until you grant it.

= Why does this need WordPress 6.9 or newer? =

The plugin is built on the WordPress Abilities API, which is what lets tools be registered and permissioned in a standard way. It is available from WordPress 6.9, so earlier versions cannot run the plugin.

= Is there a PRO version? =

Yes. [Agents OS PRO](https://www.zorem.com/product/agents-os/?utm_source=zorem-agents-os&utm_medium=wp-org-readme&utm_campaign=go-pro) adds unlimited agents, ready-made agent profiles, the Activity Log, plugin, publishing, SEO and site-building tools, and priority email support. Your agent, token and permissions carry over when you upgrade.

== Upgrade Notice ==

= 1.6 =
The plugin is now called Zorem Agents OS, matching Agents OS PRO; your agent, token, MCP address and permissions are unchanged. Also fixes a fatal error on servers without mbstring and stops regularly used AI apps from asking for approval again after 90 days.

= 1.5 =
Adds Skills, two read-only agent tools and a redesigned Settings page. Your agent, token, MCP address and permissions are unchanged.

= 1.4 =
Adds the Website Brain: your agent can now answer from your store policies, the pages you choose, your WooCommerce settings and what your installed plugins do. Your agent, token, MCP address and permissions are unchanged.

== Changelog ==

= 1.6 =
* Renamed: the plugin is now **Zorem Agents OS**, matching Agents OS PRO. The admin menu is renamed to match; your agent, its token, MCP address and permissions are unchanged.
* Improvement: the Skills and Settings screens now look like Agents OS PRO.
* Fix: on a site that used Agents OS PRO before, the free plugin showed all of PRO's skills. It now shows one and keeps the others saved for when you upgrade.
* Fix: a fatal error on servers without the mbstring PHP extension.
* Fix: AI apps you use regularly no longer ask you to approve them again after 90 days.

= 1.5 =
* New: Skills. Write one skill for your agent (store rules, tone, steps); your AI app receives it every time it connects. A skill never changes what the agent may do.
* New: two read-only agent tools, "See all agents" and "See an agent's permissions", so your AI app can tell you what your agent may do. Off until you turn them on.
* Improvement: a redesigned Settings page: Connections, the Activity Log (PRO) and a separate card for deleting data on uninstall.
* Tested with WordPress 7.1.5 and WooCommerce 11.3.1.

= 1.4 =
* New: Website Brain, now included free. Give your agent your store policies, the pages you choose, WooCommerce settings and what your installed plugins do.
* New: your agent gets three read-only knowledge tools (search, topics and one article) and can read Website Brain articles as MCP resources. Existing agents get the knowledge tools once, at View; turn them off any time on the Permissions tab.
* Improvement: posts and pages the agent creates or duplicates are credited to the administrator who connected the app, not to the agent's hidden account.
* Improvement: the Status screen shows the Website Brain's state and version.
* Fix: the approval popup no longer raises a PHP warning when headers were already sent.

= 1.3 =
* Fix: after signing in, some AI apps could not load the tool list, because the connection refused the way they number their requests.
* Fix: deleting this plugin after upgrading to PRO no longer removes the agents, permissions, app connections or settings that PRO now uses.

= 1.2 =
* New: Grok can connect, a small approval popup replaces the full admin screen, an agents list on the Agent tab, and a redesigned Connect page.
* New: simpler permissions — each section is Off, View only or Full, and every permission shows View, Change or Delete.
* Improvement: friendly names for every permission, and shorter Access & safety and Settings pages.
* Fix: ChatGPT showed "No tools available" for some sites; some view-only permissions showed as Off even though they were on.

= 1.1 =
* New: WooCommerce tools — look up orders and products, read and add order notes, change an order's status, and create, update or delete products, each lent only the access its own check needs.
* New: tools from other plugins that need store or settings access now work for an agent acting for the administrator, for the call only.
* Fix: WooCommerce 11.3's "Create product" and "Update product" tools were refused; the agent's hidden account now uses an address that can never receive mail.
* Improvement: security hardening of sign-in, the approval screen and MCP request handling.

= 1.0 =
* Initial release

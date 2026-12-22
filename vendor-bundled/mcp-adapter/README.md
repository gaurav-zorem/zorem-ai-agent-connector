# Bundled copy — do not edit

[WordPress MCP Adapter](https://github.com/WordPress/mcp-adapter) **0.7.4**, bundled here so this
plugin works without asking anyone to install a second plugin. It bridges the WordPress Abilities
API to the Model Context Protocol and serves each agent's MCP address.

Only `includes/` is bundled, without `Plugin.php` and `Autoloader.php`: they start the standalone
plugin, and a copy of them here would be picked up when the MCP Adapter plugin is activated
("Constant WP_MCP_VERSION already defined"). Its one dependency, `wordpress/php-mcp-schema` 0.2.0, is bundled
beside it in `vendor-bundled/php-mcp-schema/`. Both are loaded by
`includes/Core/BundledAdapterLoader.php`, and only when no other copy of the adapter is loaded
(for example the MCP Adapter plugin, which then runs instead).

Copyright the WordPress contributors. Licensed **GPL-2.0-or-later**, the same licence as this
plugin; the full text is in `LICENSE.md`.

Changed from upstream: the text domain of its translatable strings is rewritten to this plugin's
(`bin/sync-libs.mjs`). Edit the library upstream and bundle it again; changes made here are
overwritten.

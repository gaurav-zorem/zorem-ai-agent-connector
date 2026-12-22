<?php
/**
 * Loader for the bundled MCP Adapter fallback copy.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Registers a PSR-4 autoloader for WP\MCP\ and WP\McpSchema\ pointing at our bundled copies.
 *
 * The adapter ships its own Autoloader class, but that one expects the
 * standalone plugin layout (a Composer vendor/autoload_packages.php and a
 * WP_MCP_DIR constant). Our bundled copy is just the includes/ tree, so we map
 * the namespaces ourselves, as the adapter's own composer.json and its
 * dependency's declare them:
 *
 *   WP\MCP\       => vendor-bundled/mcp-adapter/includes/
 *   WP\McpSchema\ => vendor-bundled/php-mcp-schema/src/ (needed since adapter 0.7)
 *
 * This only ever runs when no other copy has already been loaded, such as the
 * MCP Adapter plugin, which then wins by virtue of loading first.
 */
final class BundledAdapterLoader {

	/**
	 * Namespace prefixes and the bundled folder each one maps to, relative to the plugin.
	 */
	private const MAP = array(
		'WP\\MCP\\'       => 'vendor-bundled/mcp-adapter/includes/',
		'WP\\McpSchema\\' => 'vendor-bundled/php-mcp-schema/src/',
	);

	/**
	 * Whether the fallback autoloader has been registered with SPL.
	 *
	 * @var bool
	 */
	private static bool $registered = false;

	/**
	 * Register the fallback autoloader if the bundled copy is present.
	 *
	 * @return bool Whether a bundled copy is available to load from.
	 */
	public static function register(): bool {
		if ( self::$registered ) {
			return true;
		}

		if ( ! is_dir( self::base_dir() ) ) {
			return false;
		}

		spl_autoload_register( array( self::class, 'load' ) );
		self::$registered = true;

		return true;
	}

	/**
	 * Absolute path to the bundled adapter's includes/ directory.
	 */
	public static function base_dir(): string {
		return AI_AGENT_OS_PATH . 'vendor-bundled/mcp-adapter/includes/';
	}

	/**
	 * Autoload a WP\MCP\ or WP\McpSchema\ class from the bundled copies.
	 *
	 * @param string $class_name Fully qualified class name.
	 */
	public static function load( string $class_name ): void {
		foreach ( self::MAP as $prefix => $dir ) {
			if ( 0 !== strpos( $class_name, $prefix ) ) {
				continue;
			}

			$relative = substr( $class_name, strlen( $prefix ) );
			$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
			$path     = AI_AGENT_OS_PATH . $dir . $relative . '.php';

			if ( is_readable( $path ) ) {
				require_once $path;
			}

			return;
		}
	}
}

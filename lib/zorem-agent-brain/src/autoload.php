<?php
/**
 * PSR-4 autoloader for the Brain Kit copy that won version selection.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = 'ZoremAgentBrain\\';

		if ( 0 !== strpos( $class_name, $prefix ) ) {
			return;
		}

		$relative = str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) );
		$path     = __DIR__ . '/' . $relative . '.php';

		if ( is_readable( $path ) ) {
			require_once $path;

			return;
		}

		/*
		 * A plugin may ship the kit without the bundled AI providers
		 * (src/V1/Ai/Providers) when it never calls a provider itself. If that
		 * copy wins version selection, another plugin's copy still supplies
		 * them, so its assistants keep working.
		 */
		if ( 0 === strpos( $relative, 'V1/Ai/Providers/' ) && function_exists( 'zorem_agent_brain_copies' ) ) {
			foreach ( array_keys( zorem_agent_brain_copies() ) as $dir ) {
				$other = rtrim( (string) $dir, '/' ) . '/src/' . $relative . '.php';

				if ( is_readable( $other ) ) {
					require_once $other;

					return;
				}
			}
		}
	}
);

// Only the winning copy reaches this line, so the kit's hooks are added exactly once.
\ZoremAgentBrain\V1\Brain::boot();

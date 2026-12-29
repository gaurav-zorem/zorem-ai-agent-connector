<?php
/**
 * Where Knowledgebase entries are stored.
 *
 * @package ZoremAgentBrain
 */

declare( strict_types=1 );

namespace ZoremAgentBrain\V1\Knowledgebase;

defined( 'ABSPATH' ) || exit;

/**
 * The private post type and category taxonomy of the Knowledgebase.
 *
 * Private in every direction: no address on the site, not in site search or
 * sitemaps, no REST routes and no editing screen of WordPress's own. The
 * capabilities are its own and nobody holds them, so no generic tool (an
 * agent's post abilities, a quick-edit plugin) can open an entry through them;
 * the Knowledgebase screen's REST routes check for an administrator instead.
 *
 * The names never change: an entry written with one Agent OS plugin is read by
 * the next one without a migration.
 */
final class PostType {

	public const POST_TYPE = 'zorem_kb_entry';
	public const TAXONOMY  = 'zorem_kb_category';

	/** The statuses an entry can have. */
	public const STATUSES = array( 'publish', 'draft' );

	/**
	 * Register the post type and the taxonomy.
	 */
	public static function register(): void {
		if ( post_type_exists( self::POST_TYPE ) ) {
			return;
		}

		register_post_type(
			self::POST_TYPE,
			array(
				'label'               => __( 'Knowledgebase', 'zorem-ai-agent-connector' ),
				'public'              => false,
				'publicly_queryable'  => false,
				'exclude_from_search' => true,
				'show_ui'             => false,
				'show_in_menu'        => false,
				'show_in_nav_menus'   => false,
				'show_in_admin_bar'   => false,
				'show_in_rest'        => false,
				'has_archive'         => false,
				'rewrite'             => false,
				'query_var'           => false,
				'hierarchical'        => false,
				'supports'            => array( 'title', 'editor', 'author' ),
				'capability_type'     => self::POST_TYPE,
				'map_meta_cap'        => true,
				// Deleting the person who wrote an entry must not delete the entry.
				'delete_with_user'    => false,
			)
		);

		register_taxonomy(
			self::TAXONOMY,
			self::POST_TYPE,
			array(
				'label'              => __( 'Knowledgebase categories', 'zorem-ai-agent-connector' ),
				'public'             => false,
				'publicly_queryable' => false,
				'show_ui'            => false,
				'show_in_nav_menus'  => false,
				'show_in_rest'       => false,
				'show_tagcloud'      => false,
				'rewrite'            => false,
				'query_var'          => false,
				'hierarchical'       => false,
			)
		);
	}
}

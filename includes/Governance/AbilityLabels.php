<?php
/**
 * Friendly names for abilities and sections this plugin does not register.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

namespace AiAgentOs\Governance;

defined( 'ABSPATH' ) || exit;

/**
 * Names a store owner understands, for abilities and sections registered by
 * WordPress core and other plugins (WooCommerce, Returns, the Website Brain).
 *
 * This plugin's own abilities carry friendly labels where they are
 * registered; these cannot, so the Permissions screen and the Activity Log
 * show the name from this list instead of the registering plugin's label
 * ("Query orders" becomes "See orders"). Only the label shown here changes:
 * the ability, its name and what it does are the other plugin's.
 */
final class AbilityLabels {

	/**
	 * Ability name => friendly label.
	 *
	 * @return array<string, string>
	 */
	public static function abilities(): array {
		return array(
			'core/get-environment-info'                  => __( 'See server and WordPress details', 'zorem-ai-agent-connector' ),
			'core/get-site-info'                         => __( 'See site name and address', 'zorem-ai-agent-connector' ),
			'core/get-user-info'                         => __( 'See who is signed in', 'zorem-ai-agent-connector' ),
			'woocommerce/orders-query'                   => __( 'See orders', 'zorem-ai-agent-connector' ),
			'woocommerce/order-notes-query'              => __( 'See order notes', 'zorem-ai-agent-connector' ),
			'woocommerce/order-add-note'                 => __( 'Add a note to an order', 'zorem-ai-agent-connector' ),
			'woocommerce/order-update-status'            => __( 'Change an order’s status', 'zorem-ai-agent-connector' ),
			'woocommerce/products-query'                 => __( 'See products', 'zorem-ai-agent-connector' ),
			'woocommerce/product-create'                 => __( 'Add a product', 'zorem-ai-agent-connector' ),
			'woocommerce/product-update'                 => __( 'Edit a product', 'zorem-ai-agent-connector' ),
			'woocommerce/product-delete'                 => __( 'Delete a product', 'zorem-ai-agent-connector' ),
			'zorem-returns/admin-list-return-requests'   => __( 'See return requests', 'zorem-ai-agent-connector' ),
			'zorem-returns/admin-get-return-request'     => __( 'Open a return request', 'zorem-ai-agent-connector' ),
			'zorem-returns/admin-update-return-status'   => __( 'Change a return’s status', 'zorem-ai-agent-connector' ),
			'zorem-returns/admin-list-exchange-requests' => __( 'See exchange requests', 'zorem-ai-agent-connector' ),
			'zorem-returns/admin-update-exchange-status' => __( 'Change an exchange’s status', 'zorem-ai-agent-connector' ),
			'zorem-returns/create-return-request'        => __( 'Start a return for a customer', 'zorem-ai-agent-connector' ),
			'zorem-returns/create-exchange-request'      => __( 'Start an exchange for a customer', 'zorem-ai-agent-connector' ),
			'zorem-returns/list-eligible-orders'         => __( 'See orders that can be returned', 'zorem-ai-agent-connector' ),
			'zorem-returns/get-order-items'              => __( 'See items in an order', 'zorem-ai-agent-connector' ),
			'zorem-returns/get-return-reasons'           => __( 'See return reasons', 'zorem-ai-agent-connector' ),
			'zorem-returns/list-my-returns'              => __( 'See a customer’s own returns', 'zorem-ai-agent-connector' ),
			'zorem-returns/search-products'              => __( 'Search products', 'zorem-ai-agent-connector' ),
			'agent-brain/knowledge-search'               => __( 'Search store knowledge', 'zorem-ai-agent-connector' ),
			'agent-brain/knowledge-list-topics'          => __( 'See knowledge topics', 'zorem-ai-agent-connector' ),
			'agent-brain/knowledge-get-entry'            => __( 'Open a knowledge article', 'zorem-ai-agent-connector' ),
		);
	}

	/**
	 * Section (ability category) slug => friendly label.
	 *
	 * @return array<string, string>
	 */
	public static function categories(): array {
		return array(
			'site'        => __( 'Site information', 'zorem-ai-agent-connector' ),
			'user'        => __( 'Your account', 'zorem-ai-agent-connector' ),
			'ai-agent-os' => __( 'About this agent', 'zorem-ai-agent-connector' ),
		);
	}

	/**
	 * The label to show for an ability.
	 *
	 * @param string $name     Ability name, e.g. "woocommerce/orders-query".
	 * @param string $fallback The registered label.
	 */
	public static function ability( string $name, string $fallback ): string {
		return self::abilities()[ $name ] ?? $fallback;
	}

	/**
	 * The label to show for a section.
	 *
	 * @param string $slug     Category slug.
	 * @param string $fallback The registered label.
	 */
	public static function category( string $slug, string $fallback ): string {
		return self::categories()[ $slug ] ?? $fallback;
	}

	/**
	 * Longest description the Permissions screen shows, in characters.
	 */
	private const DESCRIPTION_LENGTH = 100;

	/**
	 * Ability name => short description, for abilities whose own is written as
	 * instructions for the AI (Elementor's run to several pages).
	 *
	 * @return array<string, string>
	 */
	private static function descriptions(): array {
		return array(
			'elementor/agent-ready-scan'            => __( 'Checks how ready the site is for AI agents.', 'zorem-ai-agent-connector' ),
			'elementor/build-composition'           => __( 'Builds new sections and layouts on a page.', 'zorem-ai-agent-connector' ),
			'elementor/clear-cache'                 => __( 'Clears Elementor’s cached files.', 'zorem-ai-agent-connector' ),
			'elementor/create-page'                 => __( 'Creates a new draft page or post for Elementor.', 'zorem-ai-agent-connector' ),
			'elementor/create-preview-link'         => __( 'Creates a temporary link to preview a page before it is published.', 'zorem-ai-agent-connector' ),
			'elementor/enable-agent-ready'          => __( 'Turns on Elementor’s Agent Ready feature.', 'zorem-ai-agent-connector' ),
			'elementor/find-icons'                  => __( 'Finds icons to use on a page.', 'zorem-ai-agent-connector' ),
			'elementor/get-default-styles'          => __( 'Shows the site’s default styles, such as headings and links.', 'zorem-ai-agent-connector' ),
			'elementor/get-license-status'          => __( 'Shows the Elementor Pro license and plan.', 'zorem-ai-agent-connector' ),
			'elementor/get-page-structure'          => __( 'Shows the elements on a page.', 'zorem-ai-agent-connector' ),
			'elementor/get-system-info'             => __( 'Shows Elementor’s system report.', 'zorem-ai-agent-connector' ),
			'elementor/get-widget-schema'           => __( 'Shows the settings a widget has.', 'zorem-ai-agent-connector' ),
			'elementor/get-widget-schemas'          => __( 'Shows the settings widgets have.', 'zorem-ai-agent-connector' ),
			'elementor/list-assets'                 => __( 'Lists images in the media library.', 'zorem-ai-agent-connector' ),
			'elementor/list-components'             => __( 'Lists the site’s reusable components.', 'zorem-ai-agent-connector' ),
			'elementor/list-experiments'            => __( 'Lists Elementor’s experiments and features.', 'zorem-ai-agent-connector' ),
			'elementor/list-posts'                  => __( 'Lists posts, pages and products.', 'zorem-ai-agent-connector' ),
			'elementor/list-resources'              => __( 'Lists Elementor’s reference material for AI apps.', 'zorem-ai-agent-connector' ),
			'elementor/list-widget-schemas'         => __( 'Lists the widgets an AI app can use.', 'zorem-ai-agent-connector' ),
			'elementor/manage-classes'              => __( 'Adds, changes or deletes shared styles.', 'zorem-ai-agent-connector' ),
			'elementor/manage-component'            => __( 'Creates and changes reusable components.', 'zorem-ai-agent-connector' ),
			'elementor/manage-default-styles'       => __( 'Changes the site’s default styles, such as headings and links.', 'zorem-ai-agent-connector' ),
			'elementor/manage-elements'             => __( 'Edits the elements already on a page.', 'zorem-ai-agent-connector' ),
			'elementor/manage-experiments'          => __( 'Turns Elementor’s experiments and features on or off.', 'zorem-ai-agent-connector' ),
			'elementor/manage-form-submissions'     => __( 'Manages entries sent through Elementor forms.', 'zorem-ai-agent-connector' ),
			'elementor/manage-global-variable'      => __( 'Adds, changes or deletes shared colors, fonts and sizes.', 'zorem-ai-agent-connector' ),
			'elementor/manage-revisions'            => __( 'Undoes changes AI apps made to a page.', 'zorem-ai-agent-connector' ),
			'elementor/manage-site-parts'           => __( 'Manages site parts, such as the header and footer.', 'zorem-ai-agent-connector' ),
			'elementor/manage-woocommerce-settings' => __( 'Shows or sets the store’s pages, such as cart and checkout.', 'zorem-ai-agent-connector' ),
			'elementor/publish-document'            => __( 'Publishes a page so visitors can see it.', 'zorem-ai-agent-connector' ),
			'elementor/read-resource'               => __( 'Opens Elementor’s reference material for AI apps.', 'zorem-ai-agent-connector' ),
			'elementor/reorder-classes'             => __( 'Changes which shared style wins when two conflict.', 'zorem-ai-agent-connector' ),
			'elementor/request-media-upload'        => __( 'Lets an AI app upload images to the media library.', 'zorem-ai-agent-connector' ),
			'elementor/update-page-settings'        => __( 'Changes a page’s settings, such as its layout and title.', 'zorem-ai-agent-connector' ),
			'elementor/upload-media'                => __( 'Adds images to the media library from web links.', 'zorem-ai-agent-connector' ),
		);
	}

	/**
	 * The short description to show people for an ability.
	 *
	 * From this list, or the first sentence of the registered description
	 * without its headings and asides. The AI still gets the full text.
	 *
	 * @param string $name     Ability name.
	 * @param string $fallback The registered description.
	 */
	public static function description( string $name, string $fallback ): string {
		$known = self::descriptions()[ $name ] ?? null;

		if ( null !== $known ) {
			return $known;
		}

		$text = (string) preg_replace( '/^\s*#.*$/m', '', wp_strip_all_tags( $fallback ) );
		$text = (string) preg_replace( '/\s*\([^()]*\)/', '', str_replace( '`', '', $text ) );
		$text = trim( (string) preg_replace( '/\s+/', ' ', $text ) );
		$text = (string) ( preg_split( '/(?<=[.!?])\s+(?=\p{Lu})/u', $text, 2 )[0] ?? '' );

		if ( mb_strlen( $text ) <= self::DESCRIPTION_LENGTH ) {
			return $text;
		}

		// Cut between words, never inside one.
		$cut = mb_substr( $text, 0, self::DESCRIPTION_LENGTH );

		return rtrim( (string) preg_replace( '/\s+\S*$/u', '', $cut ), ' ,;:–—' ) . '…';
	}
}

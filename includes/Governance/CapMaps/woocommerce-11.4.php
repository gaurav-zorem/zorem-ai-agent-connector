<?php
/**
 * Curated ability to capability map for WooCommerce 11.4.
 *
 * Same method and same abilities as woocommerce-11.3.php. Read from
 * WooCommerce 11.4.1's src/Internal/Abilities/Domain/ with the 11.0 map's
 * verification grep. What changed from 11.3 for the abilities below:
 *
 *   ProductCreate      also makes variations; for one, the parent product is
 *                      checked in the edit context.
 *   ProductUpdate      also checks the delete context when the update would
 *                      delete variations (not lent, see its entry).
 *   ProductAbilityTrait,  an ID that is no product or order passes for a user
 *   OrderAbilityTrait     who could act on any of them (edit_others_*,
 *                         delete_others_*), so the ability answers "not found".
 *                         Those capabilities were already lent.
 *
 * WooCommerce 11.4 also adds 36 abilities: coupons, customers, refunds, order
 * create, edit, delete and email, payment gateways, attributes, terms,
 * reviews, settings, shipping zones, system status and taxes. They are left
 * out on purpose and run in CapabilityBridge's automatic mode. Most check
 * manage_woocommerce, publish_* or a user capability, which that mode decides
 * by who the agent acts for; naming them here would lend them to every agent.
 *
 * When a future WC version changes any of these callbacks, add a new map file
 * keyed to that version rather than editing this one, so sites on older
 * WooCommerce keep the map that matches their code.
 *
 * @package AiAgentOs
 */

declare( strict_types=1 );

defined( 'ABSPATH' ) || exit;

return array(
	// Checked in the read context on the shop_order post type, which resolves to read_private_posts.
	'woocommerce/orders-query'        => array(
		'read_private_shop_orders',
	),

	// Checked in the read context on the order, like orders-query with an id.
	'woocommerce/order-notes-query'   => array(
		'read_private_shop_orders',
	),

	/*
	 * Checked in the edit context on shop_order, which resolves through the
	 * edit_post meta capability. (AI Agent OS PRO also lends publish_shop_orders
	 * here, for the WooCommerce REST notes route its API door maps to this
	 * ability; this plugin has no such door, so it is not lent.)
	 */
	'woocommerce/order-add-note'      => array(
		'read_private_shop_orders',
		'edit_shop_orders',
		'edit_others_shop_orders',
		'edit_published_shop_orders',
	),

	'woocommerce/order-update-status' => array(
		'read_private_shop_orders',
		'edit_shop_orders',
		'edit_others_shop_orders',
		'edit_published_shop_orders',
	),

	// Checked in the read context on the product post type, which resolves to read_private_posts.
	'woocommerce/products-query'      => array(
		'read_private_products',
	),

	/*
	 * Checked in the create context on product, which resolves to
	 * publish_posts. New in 11.4: a variation is made with this ability too,
	 * and then its parent product is checked in the edit context, as for
	 * product-update.
	 */
	'woocommerce/product-create'      => array(
		'publish_products',
		'edit_products',
		'read_private_products',
		'edit_others_products',
		'edit_published_products',
	),

	/*
	 * ProductUpdate additionally calls current_user_can( 'publish_products' )
	 * directly when the update would publish a draft.
	 *
	 * New in 11.4: an update that deletes variations is also checked in the
	 * delete context. The delete capabilities are left out on purpose: such an
	 * update is refused, so "Edit a product" never deletes. Variations are
	 * deleted with product-delete, which has a permission of its own.
	 */
	'woocommerce/product-update'      => array(
		'read_private_products',
		'edit_products',
		'edit_others_products',
		'edit_published_products',
		'publish_products',
	),

	// Checked in the delete context on product, which resolves through the delete_post meta capability.
	'woocommerce/product-delete'      => array(
		'read_private_products',
		'delete_products',
		'delete_others_products',
		'delete_published_products',
	),
);

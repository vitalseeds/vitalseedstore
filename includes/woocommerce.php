<?php


add_filter('woocommerce_new_customer_data', function ($data) {
	$data['user_login'] = $data['user_email'];
	return $data;
});

/**
 * Change number or products per row to 3
 */
add_filter('loop_shop_columns', 'loop_columns');
if (!function_exists('loop_columns')) {
	function loop_columns()
	{
		return 4; // 4 products per row
	}
}
// List category tiles A-Z instead of in the admin drag-and-drop order.
add_filter('woocommerce_product_subcategories_args', 'vitalseedstore_sort_subcategories_by_name');
function vitalseedstore_sort_subcategories_by_name($args)
{
	$args['orderby'] = 'name';
	$args['order'] = 'ASC';
	// Older WooCommerce passes this, and it overrides orderby.
	$args['menu_order'] = false;
	return $args;
}

// Offer the tile title option under Customize > WooCommerce > Product Catalog.
add_action('customize_register', 'vitalseedstore_customize_category_titles');
function vitalseedstore_customize_category_titles($wp_customize)
{
	$wp_customize->add_setting('vitalseedstore_strip_seeds_suffix', array(
		'default'           => false,
		'sanitize_callback' => 'wp_validate_boolean',
	));
	$wp_customize->add_control('vitalseedstore_strip_seeds_suffix', array(
		'type'    => 'checkbox',
		'section' => 'woocommerce_product_catalog',
		'label'   => __('Remove "Seeds" from the end of category titles', 'vitalseeds'),
	));
}

// Drop a trailing "Seeds" word; a name that is only "Seeds" is left alone.
function vitalseedstore_strip_seeds_suffix($name)
{
	return preg_replace('/\s+seeds$/iu', '', trim($name));
}

// Print a category tile title, shortened when the theme option is on.
function vitalseedstore_category_tile_title($category)
{
	if (get_theme_mod('vitalseedstore_strip_seeds_suffix', false)) {
		// Clone so the thumbnail alt text and other hooks keep the full name.
		$category = clone $category;
		$category->name = vitalseedstore_strip_seeds_suffix($category->name);
	}
	woocommerce_template_loop_category_title($category);
}
remove_action('woocommerce_shop_loop_subcategory_title', 'woocommerce_template_loop_category_title', 10);
add_action('woocommerce_shop_loop_subcategory_title', 'vitalseedstore_category_tile_title', 10);

// Category pages list every product, so they need no per-page selector or paging.
// Priority 100 runs after Storefront's own per-page filter.
add_filter('loop_shop_per_page', 'vitalseedstore_show_all_category_products', 100);
function vitalseedstore_show_all_category_products($per_page)
{
	return is_product_category() ? -1 : $per_page;
}

add_filter('woocommerce_sale_flash', 'wc_custom_replace_sale_text');
function wc_custom_replace_sale_text($html)
{
	return str_replace(__('Sale!', 'woocommerce'), __('Discount', 'woocommerce'), $html);
}
add_action('wpo_wcpdf_custom_styles', 'wpo_wcpdf_custom_styles', 10, 2);
function wpo_wcpdf_custom_styles($document_type, $document)
{
?>
	.sku { display: none; }
	tr.multiple td { font-weight:bold; }
<?php
}

//turn off product pagination
add_filter('theme_mod_storefront_product_pagination', '__return_false');


add_filter('woocommerce_variation_is_visible', 'hide_specific_product_variation', 10, 4);
function hide_specific_product_variation($is_visible, $variation_id, $variable_product, $variation)
{
	// For unlogged user, don't hide anything
	if (!is_user_logged_in()) {
		return $is_visible;
	}

	if (current_user_can('wholesale_retail') && $variation->attributes['pa_size'] == 'large') {
		return false;
	}
	return $is_visible;
}
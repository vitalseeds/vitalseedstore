<?php

/**
 * Grid or list layout for category tiles and products on shop archive pages.
 *
 * Chosen under Customize > WooCommerce > Product Catalog; styled in style.css.
 *
 * @package vitalseedstore
 */

defined('ABSPATH') || exit;

// Layouts offered for each setting.
function vitalseedstore_layout_choices($setting)
{
	$choices = array(
		'vitalseedstore_category_layout' => array(
			'grid' => __('Grid', 'vitalseeds'),
			'list' => __('List', 'vitalseeds'),
		),
		'vitalseedstore_product_layout' => array(
			'compact'  => __('List: compact (short description)', 'vitalseeds'),
			'detailed' => __('List: detailed (full description, SKU, categories, tags)', 'vitalseeds'),
			'detailed-no-terms' => __('List: detailed, without categories and tags', 'vitalseeds'),
			'minimal'  => __('List: minimal (no description)', 'vitalseeds'),
			'grid'     => __('Grid', 'vitalseeds'),
		),
	);
	return $choices[$setting];
}

// Layout used until the setting is saved.
function vitalseedstore_layout_default($setting)
{
	return $setting === 'vitalseedstore_category_layout' ? 'grid' : 'compact';
}

// The saved layout, or the default if the saved value is not one on offer.
function vitalseedstore_layout($setting)
{
	$default = vitalseedstore_layout_default($setting);
	$value = get_theme_mod($setting, $default);
	return array_key_exists($value, vitalseedstore_layout_choices($setting)) ? $value : $default;
}

// Add the two layout dropdowns to the Customizer.
add_action('customize_register', 'vitalseedstore_customize_listing_layout');
function vitalseedstore_customize_listing_layout($wp_customize)
{
	$labels = array(
		'vitalseedstore_category_layout' => __('Category layout', 'vitalseeds'),
		'vitalseedstore_product_layout'  => __('Product layout', 'vitalseeds'),
	);

	foreach ($labels as $setting => $label) {
		$wp_customize->add_setting($setting, array(
			'default'           => vitalseedstore_layout_default($setting),
			'sanitize_callback' => 'sanitize_key',
		));
		$wp_customize->add_control($setting, array(
			'type'    => 'select',
			'section' => 'woocommerce_product_catalog',
			'label'   => $label,
			'choices' => vitalseedstore_layout_choices($setting),
		));
	}
}

// Mark shop archive pages so the list styles apply there and nowhere else.
add_filter('body_class', 'vitalseedstore_layout_body_class');
function vitalseedstore_layout_body_class($classes)
{
	if (!function_exists('is_shop') || !(is_shop() || is_product_taxonomy())) {
		return $classes;
	}

	if (vitalseedstore_layout('vitalseedstore_category_layout') === 'list') {
		$classes[] = 'vs-categories-list';
	}

	$products = vitalseedstore_layout('vitalseedstore_product_layout');
	if ($products !== 'grid') {
		$classes[] = 'vs-products-list';
		$classes[] = 'vs-products-' . $products;
	}

	return $classes;
}

// Plain text of the first sentence: it ends at . ! or ? followed by a capital letter.
function vitalseedstore_first_sentence($html)
{
	$text = trim(html_entity_decode(wp_strip_all_tags(strip_shortcodes($html)), ENT_QUOTES, 'UTF-8'));
	$ends = '/[.!?]["\'”’)]*(?=\s+["\'“‘(]?\p{Lu})/u';
	if (!preg_match($ends, $text, $match, PREG_OFFSET_CAPTURE)) {
		return $text;
	}
	// The offset is in bytes, so substr rather than mb_substr.
	return substr($text, 0, $match[0][1] + strlen($match[0][0]));
}

// Print the description (and details) for a product row.
// Priority 7 is after the product link closes, so links inside are not nested.
add_action('woocommerce_after_shop_loop_item', 'vitalseedstore_product_row_details', 7);
function vitalseedstore_product_row_details()
{
	global $product;

	if (!$product || !(is_shop() || is_product_taxonomy())) {
		return;
	}

	$layout = vitalseedstore_layout('vitalseedstore_product_layout');
	$description = $product->get_short_description();

	if ($layout === 'compact' && $description) {
		// The word limit only guards against text with no sentence break.
		$excerpt = wp_trim_words(esc_html(vitalseedstore_first_sentence($description)), 50, '&hellip;');
		echo '<div class="vs-row-description"><p>' . wp_kses_post($excerpt) . '</p></div>';
	}

	if ($layout !== 'detailed' && $layout !== 'detailed-no-terms') {
		return;
	}

	if ($description) {
		echo '<div class="vs-row-description">' . wp_kses_post(apply_filters('woocommerce_short_description', $description)) . '</div>';
	}

	$details = array();
	if ($product->get_sku()) {
		$details[] = esc_html__('SKU:', 'vitalseeds') . ' ' . esc_html($product->get_sku());
	}
	if ($layout === 'detailed') {
		$details[] = wc_get_product_category_list($product->get_id(), ', ', esc_html__('Categories:', 'vitalseeds') . ' ');
		$details[] = wc_get_product_tag_list($product->get_id(), ', ', esc_html__('Tags:', 'vitalseeds') . ' ');
	}

	$details = array_filter($details);
	if ($details) {
		echo '<div class="vs-row-details">' . wp_kses_post(implode(' &middot; ', $details)) . '</div>';
	}
}

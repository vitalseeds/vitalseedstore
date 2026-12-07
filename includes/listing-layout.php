<?php

/**
 * Grid or list layout for category tiles and products on shop archive pages,
 * and clickable product cards with a description link.
 *
 * Chosen under Customize > WooCommerce > Product Catalog; styled in style.css.
 *
 * @package vitalseedstore
 */

defined('ABSPATH') || exit;

// Options offered for each setting.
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
			'detailed-no-terms' => __('List: detailed, without SKU, categories and tags', 'vitalseeds'),
			'minimal'  => __('List: minimal (no description)', 'vitalseeds'),
			'grid'     => __('Grid', 'vitalseeds'),
		),
		'vitalseedstore_description_link' => array(
			'guide' => __('Growing guide & description', 'vitalseeds'),
			'full'  => __('Full description', 'vitalseeds'),
			'none'  => __('No link', 'vitalseeds'),
		),
	);
	return $choices[$setting];
}

// Value used until the setting is saved.
function vitalseedstore_layout_default($setting)
{
	$defaults = array(
		'vitalseedstore_category_layout'  => 'grid',
		'vitalseedstore_product_layout'   => 'compact',
		'vitalseedstore_description_link' => 'guide',
	);
	return $defaults[$setting];
}

// The saved value, or the default if the saved value is not one on offer.
function vitalseedstore_layout($setting)
{
	$default = vitalseedstore_layout_default($setting);
	$value = get_theme_mod($setting, $default);
	return array_key_exists($value, vitalseedstore_layout_choices($setting)) ? $value : $default;
}

// Add the listing dropdowns to the Customizer.
add_action('customize_register', 'vitalseedstore_customize_listing_layout');
function vitalseedstore_customize_listing_layout($wp_customize)
{
	$labels = array(
		'vitalseedstore_category_layout' => __('Category layout', 'vitalseeds'),
		'vitalseedstore_product_layout'  => __('Product layout', 'vitalseeds'),
		'vitalseedstore_description_link' => __('Product description link', 'vitalseeds'),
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

// Mark shop archive pages so the listing styles apply there and nowhere else.
add_filter('body_class', 'vitalseedstore_layout_body_class');
function vitalseedstore_layout_body_class($classes)
{
	if (!function_exists('is_shop') || !(is_shop() || is_product_taxonomy())) {
		return $classes;
	}

	$classes[] = 'vs-product-cards';
	if (vitalseedstore_layout('vitalseedstore_description_link') !== 'none') {
		$classes[] = 'vs-description-link';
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

// Description markup reduced to plain text.
function vitalseedstore_plain_text($html)
{
	return trim(html_entity_decode(wp_strip_all_tags(strip_shortcodes($html)), ENT_QUOTES, 'UTF-8'));
}

// The first sentence: it ends at . ! or ? followed by a capital letter.
function vitalseedstore_first_sentence($text)
{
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
		$text = vitalseedstore_plain_text($description);
		$sentence = vitalseedstore_first_sentence($text);
		// An ellipsis shows there is more to read on the product page.
		if ($sentence !== $text) {
			$sentence = rtrim($sentence, '.') . '…';
		}
		// The word limit only guards against text with no sentence break.
		$excerpt = wp_trim_words(esc_html($sentence), 50, '&hellip;');
		echo '<div class="vs-row-description"><p>' . wp_kses_post($excerpt) . '</p></div>';
	}

	if ($layout !== 'detailed' && $layout !== 'detailed-no-terms') {
		return;
	}

	if ($description) {
		echo '<div class="vs-row-description">' . wp_kses_post(apply_filters('woocommerce_short_description', $description)) . '</div>';
	}

	if ($layout !== 'detailed') {
		return;
	}

	$details = array_filter(array(
		$product->get_sku() ? esc_html__('SKU:', 'vitalseeds') . ' ' . esc_html($product->get_sku()) : '',
		wc_get_product_category_list($product->get_id(), ', ', esc_html__('Categories:', 'vitalseeds') . ' '),
		wc_get_product_tag_list($product->get_id(), ', ', esc_html__('Tags:', 'vitalseeds') . ' '),
	));
	echo '<div class="vs-row-details">' . wp_kses_post(implode(' &middot; ', $details)) . '</div>';
}

// Whether the product page has a growing guide to show. Guides need ACF.
function vitalseedstore_has_growing_guide($product_id)
{
	return function_exists('get_field')
		&& function_exists('resolve_product_growing_guide')
		&& resolve_product_growing_guide($product_id);
}

// Print the link to the product page. Priority 20 is after the button, matching
// its place at the foot of the card, so keyboard order follows the layout.
add_action('woocommerce_after_shop_loop_item', 'vitalseedstore_product_description_link', 20);
function vitalseedstore_product_description_link()
{
	global $product;

	if (!$product || !(is_shop() || is_product_taxonomy())) {
		return;
	}

	$wording = vitalseedstore_layout('vitalseedstore_description_link');
	if ($wording === 'none') {
		return;
	}

	// Do not promise a guide that the product page will not show.
	if ($wording === 'guide' && !vitalseedstore_has_growing_guide($product->get_id())) {
		$wording = 'full';
	}

	printf(
		'<div class="vs-row-link"><a href="%s">%s<span class="screen-reader-text">: %s</span><span class="vs-arrow" aria-hidden="true">&rsaquo;</span></a></div>',
		esc_url(apply_filters('woocommerce_loop_product_link', get_the_permalink(), $product)),
		esc_html(vitalseedstore_layout_choices('vitalseedstore_description_link')[$wording]),
		esc_html($product->get_name())
	);
}

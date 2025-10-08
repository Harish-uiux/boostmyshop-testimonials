<?php
/**
 * Uninstall script for BoostMyShop Testimonials
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Check if we should remove data
$remove_data = get_option('bms_testimonials_remove_data_on_uninstall', false);

if ($remove_data) {
    // Delete all testimonials
    $testimonials = get_posts(array(
        'post_type' => 'bms_testimonial',
        'post_status' => 'any',
        'numberposts' => -1,
        'fields' => 'ids'
    ));
    
    foreach ($testimonials as $testimonial_id) {
        wp_delete_post($testimonial_id, true);
    }
    
    // Delete taxonomy terms
    $terms = get_terms(array(
        'taxonomy' => 'bms_testimonial_category',
        'hide_empty' => false
    ));
    
    foreach ($terms as $term) {
        wp_delete_term($term->term_id, 'bms_testimonial_category');
    }
}

// Clean up transients
global $wpdb;
$wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_bms_testimonials_%' OR option_name LIKE '_transient_timeout_bms_testimonials_%'");

// Clean up options
delete_option('bms_testimonials_version');
delete_option('bms_testimonials_remove_data_on_uninstall');

// Clear any cached data
wp_cache_flush();

// Clear WP Rocket cache if available
if (function_exists('rocket_clean_domain')) {
    rocket_clean_domain();
}

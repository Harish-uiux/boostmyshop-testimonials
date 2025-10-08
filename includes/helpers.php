<?php
/**
 * Helper functions
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Clear testimonials cache with WPML support
 */
function bms_clear_testimonials_cache() {
    // Clear cache for all languages if WPML is active
    if (class_exists('BMS_WPML')) {
        BMS_WPML::clear_testimonial_cache();
    } else {
        global $wpdb;
        
        // Delete all testimonial-related transients
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_bms_testimonials_%' OR option_name LIKE '_transient_timeout_bms_testimonials_%'");
        
        // Clear object cache
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }
    }
    
    // WP Rocket cache clearing
    if (function_exists('rocket_clean_domain')) {
        rocket_clean_domain();
    }
}

/**
 * Get testimonial categories
 */
function bms_get_testimonial_categories($args = array()) {
    $defaults = array(
        'taxonomy' => 'bms_testimonial_category',
        'hide_empty' => false,
    );
    
    $args = wp_parse_args($args, $defaults);
    return get_terms($args);
}

/**
 * Get testimonial by ID with caching
 */
function bms_get_testimonial($id) {
    $cache_key = 'bms_testimonial_' . $id;
    $testimonial = wp_cache_get($cache_key);
    
    if (false === $testimonial) {
        $post = get_post($id);
        if ($post && $post->post_type === 'bms_testimonial') {
            $testimonial = array(
                'id' => $post->ID,
                'name' => $post->post_title,
                'rating' => intval(get_post_meta($post->ID, '_bms_rating', true)),
                'review' => get_post_meta($post->ID, '_bms_review_text', true),
                'company' => get_post_meta($post->ID, '_bms_company_name', true),
                'position' => get_post_meta($post->ID, '_bms_client_position', true),
                'image' => get_post_meta($post->ID, '_bms_client_image', true),
            );
            wp_cache_set($cache_key, $testimonial, '', 3600); // Cache for 1 hour
        }
    }
    
    return $testimonial;
}

/**
 * Sanitize testimonial data
 */
function bms_sanitize_testimonial_data($data) {
    return array(
        'name' => sanitize_text_field($data['name'] ?? ''),
        'rating' => min(max(intval($data['rating'] ?? 0), 0), 5),
        'review' => sanitize_textarea_field($data['review'] ?? ''),
        'company' => sanitize_text_field($data['company'] ?? ''),
        'position' => sanitize_text_field($data['position'] ?? ''),
        'image' => esc_url_raw($data['image'] ?? ''),
    );
}

/**
 * Check if WPML is active
 */
function bms_is_wpml_active() {
    return function_exists('icl_get_current_language');
}

/**
 * Check if WP Rocket is active
 */
function bms_is_wp_rocket_active() {
    return function_exists('rocket_clean_domain');
}

/**
 * Get current language testimonials count
 */
function bms_get_testimonials_count_by_language($language_code = '') {
    if (class_exists('BMS_WPML')) {
        if (empty($language_code)) {
            $language_code = BMS_WPML::get_current_language();
        }
        
        $args = array(
            'post_type' => 'bms_testimonial',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
        );
        
        $query = BMS_WPML::get_testimonials_for_language($args, $language_code);
        return $query->found_posts;
    }
    
    return wp_count_posts('bms_testimonial')->publish;
}

/**
 * Translate testimonial string
 */
function bms_translate_string($string, $name = '') {
    if (class_exists('BMS_WPML')) {
        return BMS_WPML::translate_string($string, 'boostmyshop-testimonials', $name);
    }
    
    return $string;
}

/**
 * Get testimonials for specific category and language
 */
function bms_get_testimonials_by_category($category_slug, $count = -1, $language_code = '') {
    $args = array(
        'post_type' => 'bms_testimonial',
        'post_status' => 'publish',
        'posts_per_page' => $count,
        'orderby' => 'date',
        'order' => 'DESC',
        'meta_query' => array(
            array(
                'key' => '_bms_rating',
                'value' => '',
                'compare' => '!='
            )
        ),
    );
    
    // Add category filter
    if (!empty($category_slug)) {
        if (class_exists('BMS_WPML')) {
            $category_slug = BMS_WPML::get_translated_category_slug($category_slug, $language_code);
        }
        
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'bms_testimonial_category',
                'field' => 'slug',
                'terms' => $category_slug
            )
        );
    }
    
    // Use WPML-aware query if available
    if (class_exists('BMS_WPML') && BMS_WPML::is_wpml_active()) {
        return BMS_WPML::get_testimonials_for_language($args, $language_code);
    }
    
    return new WP_Query($args);
}

/**
 * Get testimonial categories for current language
 */
function bms_get_categories_by_language($language_code = '') {
    $args = array(
        'taxonomy' => 'bms_testimonial_category',
        'hide_empty' => false,
    );
    
    $terms = get_terms($args);
    
    if (!class_exists('BMS_WPML') || !BMS_WPML::is_wpml_active()) {
        return $terms;
    }
    
    if (empty($language_code)) {
        $language_code = BMS_WPML::get_current_language();
    }
    
    // Filter terms by language
    $filtered_terms = array();
    foreach ($terms as $term) {
        if (function_exists('icl_object_id')) {
            $translated_term_id = icl_object_id($term->term_id, 'bms_testimonial_category', false, $language_code);
            if ($translated_term_id == $term->term_id) {
                $filtered_terms[] = $term;
            }
        }
    }
    
    return $filtered_terms;
}

/**
 * Generate shortcode for testimonial category
 */
function bms_get_category_shortcode($category_slug, $display = 'auto', $columns = 3, $theme = '') {
    $shortcode = '[bms_testimonials';
    
    if (!empty($category_slug)) {
        $shortcode .= ' category="' . esc_attr($category_slug) . '"';
    }
    
    if ($display !== 'auto') {
        $shortcode .= ' display="' . esc_attr($display) . '"';
    }
    
    if ($columns !== 3) {
        $shortcode .= ' columns="' . esc_attr($columns) . '"';
    }
    
    if (!empty($theme)) {
        $shortcode .= ' theme="' . esc_attr($theme) . '"';
    }
    
    $shortcode .= ']';
    
    return $shortcode;
}

/**
 * Validate shortcode attributes
 */
function bms_validate_shortcode_atts($atts) {
    $validated = array();
    
    // Display validation
    $valid_displays = array('auto', 'grid', 'carousel');
    $validated['display'] = in_array($atts['display'] ?? 'auto', $valid_displays) ? $atts['display'] : 'auto';
    
    // Columns validation
    $validated['columns'] = min(max(intval($atts['columns'] ?? 3), 1), 4);
    
    // Count validation
    $validated['count'] = intval($atts['count'] ?? -1);
    
    // Theme validation
    $valid_themes = array('', 'light', 'dark');
    $validated['theme'] = in_array($atts['theme'] ?? '', $valid_themes) ? $atts['theme'] : '';
    
    // Category validation
    $validated['category'] = sanitize_text_field($atts['category'] ?? '');
    
    // Language validation
    $validated['lang'] = sanitize_text_field($atts['lang'] ?? '');
    
    return $validated;
}

/**
 * Log debug information
 */
function bms_debug_log($message, $data = null) {
    if (defined('WP_DEBUG') && WP_DEBUG && defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
        $log_message = 'BMS Testimonials: ' . $message;
        
        if ($data !== null) {
            $log_message .= ' | Data: ' . print_r($data, true);
        }
        
        error_log($log_message);
    }
}

/**
 * Check plugin dependencies
 */
function bms_check_dependencies() {
    $dependencies = array();
    
    // Check WordPress version
    global $wp_version;
    if (version_compare($wp_version, '5.0', '<')) {
        $dependencies[] = 'WordPress 5.0 or higher is required.';
    }
    
    // Check PHP version
    if (version_compare(PHP_VERSION, '7.4', '<')) {
        $dependencies[] = 'PHP 7.4 or higher is required.';
    }
    
    // Check WPML
    if (function_exists('icl_get_current_language')) {
        $dependencies['wpml'] = 'WPML detected and active.';
    }
    
    // Check WP Rocket
    if (function_exists('rocket_clean_domain')) {
        $dependencies['wp_rocket'] = 'WP Rocket detected and active.';
    }
    
    return $dependencies;
}

/**
 * Get plugin status information
 */
function bms_get_plugin_status() {
    global $wpdb;
    
    // Count testimonials
    $testimonial_count = wp_count_posts('bms_testimonial');
    
    // Count categories
    $category_count = wp_count_terms('bms_testimonial_category');
    
    // Count cache entries
    $cache_count = $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->options} WHERE option_name LIKE '_transient_bms_testimonials_%'");
    
    // Get languages if WPML is active
    $languages = array();
    if (class_exists('BMS_WPML')) {
        $languages = BMS_WPML::get_available_languages();
    }
    
    return array(
        'testimonials' => $testimonial_count,
        'categories' => $category_count,
        'cache_entries' => intval($cache_count),
        'languages' => $languages,
        'wpml_active' => bms_is_wpml_active(),
        'wp_rocket_active' => bms_is_wp_rocket_active(),
    );
}

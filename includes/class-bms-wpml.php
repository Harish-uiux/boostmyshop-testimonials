<?php
/**
 * WPML Integration Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class BMS_WPML {
    
    /**
     * Initialize WPML integration
     */
    public static function init_wpml_integration() {
        if (!self::is_wpml_active()) {
            return;
        }
        
        add_action('init', array(__CLASS__, 'register_post_types_and_taxonomies'), 20);
        add_action('init', array(__CLASS__, 'register_strings_for_translation'), 25);
        add_filter('wpml_duplicate_generic_string', array(__CLASS__, 'duplicate_testimonial_meta'), 10, 3);
        add_action('wpml_after_duplicate_generic_string', array(__CLASS__, 'after_duplicate_testimonial'), 10, 2);
        add_filter('wpml_translatable_documents', array(__CLASS__, 'make_testimonials_translatable'));
        
        // Clear cache when language is switched
        add_action('wpml_switch_language', array(__CLASS__, 'clear_testimonial_cache'));
    }
    
    /**
     * Check if WPML is active and properly loaded
     */
    public static function is_wpml_active() {
        return function_exists('icl_get_current_language') && 
               function_exists('icl_register_string');
    }
    
    /**
     * Register post types and taxonomies with WPML
     */
    public static function register_post_types_and_taxonomies() {
        if (!self::is_wpml_active()) {
            return;
        }
        
        // Register post type for translation
        do_action('wpml_register_single_string', 'boostmyshop-testimonials', 'Post Type Name', 'Testimonials');
        do_action('wpml_register_single_string', 'boostmyshop-testimonials', 'Post Type Singular', 'Testimonial');
        
        // Make custom post type translatable - Alternative method
        if (function_exists('icl_register_string')) {
            // Register the post type with WPML
            global $sitepress;
            if (isset($sitepress)) {
                $sitepress->set_element_language_details(0, 'post_bms_testimonial', null, null, null, true);
            }
        }
    }
    
    /**
     * Register strings for translation
     */
    public static function register_strings_for_translation() {
        if (!self::is_wpml_active()) {
            return;
        }
        
        // Plugin strings
        $strings_to_register = array(
            'No testimonials found.' => __('No testimonials found.', 'boostmyshop-testimonials'),
            'Read more' => __('Read more', 'boostmyshop-testimonials'),
            'Read less' => __('Read less', 'boostmyshop-testimonials'),
            'Previous testimonial' => __('Previous testimonial', 'boostmyshop-testimonials'),
            'Next testimonial' => __('Next testimonial', 'boostmyshop-testimonials'),
            'Testimonials carousel' => __('Testimonials carousel', 'boostmyshop-testimonials'),
            'Go to testimonial group' => __('Go to testimonial group %d', 'boostmyshop-testimonials'),
            'stars rating' => __('%d out of 5 stars', 'boostmyshop-testimonials'),
        );
        
        foreach ($strings_to_register as $name => $value) {
            do_action('wpml_register_single_string', 'boostmyshop-testimonials', $name, $value);
        }
        
        // Register admin strings
        $admin_strings = array(
            'Rating' => __('Rating', 'boostmyshop-testimonials'),
            'Review Text' => __('Review Text', 'boostmyshop-testimonials'),
            'Company Name' => __('Company Name', 'boostmyshop-testimonials'),
            'Client Position' => __('Client Position', 'boostmyshop-testimonials'),
            'Client Image' => __('Client Image', 'boostmyshop-testimonials'),
            'Upload Image' => __('Upload Image', 'boostmyshop-testimonials'),
            'Remove Image' => __('Remove Image', 'boostmyshop-testimonials'),
        );
        
        foreach ($admin_strings as $name => $value) {
            do_action('wpml_register_single_string', 'boostmyshop-testimonials-admin', $name, $value);
        }
    }
    
    /**
     * Handle testimonial meta duplication when translating
     */
    public static function duplicate_testimonial_meta($meta_value, $meta_key, $original_post_id) {
        // Define which meta fields should be duplicated vs translated
        $duplicate_fields = array('_bms_rating', '_bms_client_image');
        $translate_fields = array('_bms_review_text', '_bms_company_name', '_bms_client_position');
        
        if (in_array($meta_key, $duplicate_fields)) {
            // These fields should be copied as-is
            return $meta_value;
        } elseif (in_array($meta_key, $translate_fields)) {
            // These fields should be marked for translation
            if (!empty($meta_value)) {
                $string_name = str_replace('_bms_', '', $meta_key) . '_' . $original_post_id;
                do_action('wpml_register_single_string', 'boostmyshop-testimonials-meta', $string_name, $meta_value);
            }
            return $meta_value;
        }
        
        return $meta_value;
    }
    
    /**
     * After testimonial duplication
     */
    public static function after_duplicate_testimonial($original_post_id, $translated_post_id) {
        // Clear testimonial cache after duplication
        self::clear_testimonial_cache();
        
        // Log the translation creation
        if (defined('WP_DEBUG') && WP_DEBUG) {
            error_log("BMS Testimonials: Created translation {$translated_post_id} from original {$original_post_id}");
        }
    }
    
    /**
     * Make testimonials translatable
     */
    public static function make_testimonials_translatable($documents) {
        $documents['bms_testimonial'] = array(
            'kind' => 'post',
            'translatable' => 1,
            'display_as_translated' => 1,
        );
        
        return $documents;
    }
    
    /**
     * Get current language
     */
    public static function get_current_language() {
        if (!self::is_wpml_active()) {
            return '';
        }
        
        return icl_get_current_language();
    }
    
    /**
     * Get default language
     */
    public static function get_default_language() {
        if (!self::is_wpml_active()) {
            return '';
        }
        
        if (function_exists('icl_get_default_language')) {
            return icl_get_default_language();
        }
        
        return '';
    }
    
    /**
     * Get available languages
     */
    public static function get_available_languages() {
        if (!self::is_wpml_active()) {
            return array();
        }
        
        if (function_exists('icl_get_languages')) {
            return icl_get_languages('skip_missing=0');
        }
        
        return array();
    }
    
    /**
     * Translate string
     */
    public static function translate_string($string, $context = 'boostmyshop-testimonials', $name = '') {
        if (!self::is_wpml_active()) {
            return $string;
        }
        
        if (function_exists('icl_t')) {
            return icl_t($context, $name ?: $string, $string);
        }
        
        return $string;
    }
    
    /**
     * Get testimonial in specific language
     */
    public static function get_testimonial_in_language($testimonial_id, $language_code) {
        if (!self::is_wpml_active()) {
            return $testimonial_id;
        }
        
        if (function_exists('icl_object_id')) {
            return icl_object_id($testimonial_id, 'bms_testimonial', false, $language_code);
        }
        
        return $testimonial_id;
    }
    
    /**
     * Get testimonials for current language
     */
    public static function get_testimonials_for_language($args, $language_code = '') {
        if (!self::is_wpml_active()) {
            return new WP_Query($args);
        }
        
        if (empty($language_code)) {
            $language_code = self::get_current_language();
        }
        
        // Add language filter to query args
        if (!empty($language_code)) {
            add_filter('posts_where', array(__CLASS__, 'filter_posts_by_language'));
            global $bms_wpml_current_lang;
            $bms_wpml_current_lang = $language_code;
        }
        
        $query = new WP_Query($args);
        
        // Remove the filter
        remove_filter('posts_where', array(__CLASS__, 'filter_posts_by_language'));
        unset($GLOBALS['bms_wpml_current_lang']);
        
        return $query;
    }
    
    /**
     * Filter posts by language in WP_Query
     */
    public static function filter_posts_by_language($where) {
        global $wpdb, $bms_wpml_current_lang;
        
        if (!empty($bms_wpml_current_lang) && function_exists('icl_get_current_language')) {
            $where .= $wpdb->prepare(" AND {$wpdb->posts}.ID IN (
                SELECT element_id FROM {$wpdb->prefix}icl_translations 
                WHERE language_code = %s AND element_type = 'post_bms_testimonial'
            )", $bms_wpml_current_lang);
        }
        
        return $where;
    }
    
    /**
     * Clear testimonial cache for all languages
     */
    public static function clear_testimonial_cache() {
        global $wpdb;
        
        // Clear all testimonial-related transients
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_bms_testimonials_%' OR option_name LIKE '_transient_timeout_bms_testimonials_%'");
        
        // Clear object cache
        if (function_exists('wp_cache_flush_group')) {
            wp_cache_flush_group('testimonials');
        }
    }
    
    /**
     * Get translated category slug
     */
    public static function get_translated_category_slug($category_slug, $language_code = '') {
        if (!self::is_wpml_active()) {
            return $category_slug;
        }
        
        if (empty($language_code)) {
            $language_code = self::get_current_language();
        }
        
        // Get the term
        $term = get_term_by('slug', $category_slug, 'bms_testimonial_category');
        if (!$term) {
            return $category_slug;
        }
        
        // Get translated term ID
        if (function_exists('icl_object_id')) {
            $translated_term_id = icl_object_id($term->term_id, 'bms_testimonial_category', false, $language_code);
            if ($translated_term_id && $translated_term_id != $term->term_id) {
                $translated_term = get_term($translated_term_id);
                return $translated_term ? $translated_term->slug : $category_slug;
            }
        }
        
        return $category_slug;
    }
    
    /**
     * Get translated category term ID
     */
    public static function get_translated_category_term_id($category_slug, $language_code = '') {
        if (!self::is_wpml_active()) {
            return null;
        }
        
        if (empty($language_code)) {
            $language_code = self::get_current_language();
        }
        
        // Get the term in current language
        $term = get_term_by('slug', $category_slug, 'bms_testimonial_category');
        if (!$term) {
            return null;
        }
        
        // Get translated term ID
        if (function_exists('icl_object_id')) {
            return icl_object_id($term->term_id, 'bms_testimonial_category', false, $language_code);
        }
        
        return $term->term_id;
    }
    
    /**
     * Enhanced category filtering for testimonials
     */
    public static function filter_testimonials_by_category_and_language($args, $category_slug, $language_code = '') {
        if (!self::is_wpml_active()) {
            return $args;
        }
        
        if (empty($language_code)) {
            $language_code = self::get_current_language();
        }
        
        // Get the translated category term ID
        $translated_term_id = self::get_translated_category_term_id($category_slug, $language_code);
        
        if ($translated_term_id) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'bms_testimonial_category',
                    'field' => 'term_id',
                    'terms' => $translated_term_id
                )
            );
        }
        
        return $args;
    }
    
    /**
     * Register post type with WPML configuration
     */
    public static function register_with_wpml_config() {
        if (!self::is_wpml_active()) {
            return;
        }
        
        // Add post type to WPML translation management
        if (function_exists('wpml_load_admin_texts')) {
            $wpml_settings = get_option('icl_sitepress_settings');
            if (!isset($wpml_settings['custom_posts_sync_option']['bms_testimonial'])) {
                $wpml_settings['custom_posts_sync_option']['bms_testimonial'] = 1;
                update_option('icl_sitepress_settings', $wpml_settings);
            }
            
            // Add taxonomy
            if (!isset($wpml_settings['taxonomies_sync_option']['bms_testimonial_category'])) {
                $wpml_settings['taxonomies_sync_option']['bms_testimonial_category'] = 1;
                update_option('icl_sitepress_settings', $wpml_settings);
            }
        }
    }
    
    /**
     * Get language information for post
     */
    public static function get_post_language_info($post_id) {
        if (!self::is_wpml_active() || !function_exists('wpml_get_language_information')) {
            return null;
        }
        
        $lang_info = wpml_get_language_information($post_id);
        
        if (is_wp_error($lang_info)) {
            return null;
        }
        
        return $lang_info;
    }
    
    /**
     * Get all translations of a testimonial
     */
    public static function get_testimonial_translations($testimonial_id) {
        if (!self::is_wpml_active()) {
            return array();
        }
        
        if (!function_exists('icl_get_languages')) {
            return array();
        }
        
        $translations = array();
        $languages = icl_get_languages('skip_missing=0');
        
        foreach ($languages as $lang_code => $lang_info) {
            $translated_id = self::get_testimonial_in_language($testimonial_id, $lang_code);
            if ($translated_id && get_post_status($translated_id)) {
                $translations[$lang_code] = array(
                    'id' => $translated_id,
                    'language' => $lang_info,
                    'post' => get_post($translated_id)
                );
            }
        }
        
        return $translations;
    }
    
    /**
     * Check if testimonial has translations
     */
    public static function has_testimonial_translations($testimonial_id) {
        $translations = self::get_testimonial_translations($testimonial_id);
        return count($translations) > 1;
    }
    
    /**
     * Get testimonials statistics by language
     */
    public static function get_testimonials_stats_by_language() {
        if (!self::is_wpml_active()) {
            return array();
        }
        
        $languages = self::get_available_languages();
        $stats = array();
        
        foreach ($languages as $lang_code => $lang_info) {
            $args = array(
                'post_type' => 'bms_testimonial',
                'post_status' => 'publish',
                'posts_per_page' => -1,
                'fields' => 'ids',
            );
            
            $query = self::get_testimonials_for_language($args, $lang_code);
            
            $stats[$lang_code] = array(
                'language' => $lang_info,
                'count' => count($query->posts),
                'posts' => $query->posts
            );
        }
        
        return $stats;
    }
}

<?php
/**
 * Shortcode functionality - Complete Fixed Implementation
 */

if (!defined('ABSPATH')) {
    exit;
}

class BMS_Shortcode {
    
    public function __construct() {
        add_shortcode('bms_testimonials', array($this, 'testimonials_shortcode'));
    }
    
    /**
     * Testimonials shortcode
     */
    public function testimonials_shortcode($atts) {
        $atts = shortcode_atts(array(
            'category' => '',
            'count' => -1,
            'lang' => '',
            'display' => 'auto', // auto, grid, carousel
            'columns' => 3,
            'column' => '', // Alternative to columns for compatibility
            'theme' => '', // light, dark, auto
        ), $atts, 'bms_testimonials');
        
        // Sanitize attributes
        $category = sanitize_text_field($atts['category']);
        $count = intval($atts['count']);
        $lang = sanitize_text_field($atts['lang']);
        $display = sanitize_text_field($atts['display']);
        $theme = sanitize_text_field($atts['theme']);
        
        // Handle both 'columns' and 'column' parameters
        $columns = !empty($atts['column']) ? intval($atts['column']) : intval($atts['columns']);
        $columns = min(max($columns, 1), 4); // Limit to 1-4 columns
        
        // Get current language for WPML
        $current_lang = $lang;
        if (empty($current_lang) && function_exists('icl_get_current_language')) {
            $current_lang = icl_get_current_language();
        }
        
        // Get testimonials
        $testimonials = $this->get_testimonials($category, $count, $current_lang);
        
        if (empty($testimonials)) {
            return $this->render_no_testimonials($theme);
        }
        
        // Determine display type
        $use_carousel = ($display === 'carousel') || ($display === 'auto' && count($testimonials) > 3);
        
        // Enqueue assets
        $frontend = new BMS_Frontend();
        $frontend->enqueue_assets($use_carousel);
        
        // Generate output
        if ($use_carousel) {
            return $this->render_carousel($testimonials, $theme, $columns);
        } else {
            return $this->render_grid($testimonials, $columns, $theme);
        }
    }
    
 
    /**
 * Get testimonials from database with WPML language filtering
 */
private function get_testimonials($category, $count, $lang) {
    // Get current language if not specified
    if (empty($lang) && class_exists('BMS_WPML')) {
        $lang = BMS_WPML::get_current_language();
    }
    
    // Create cache key with language
    $cache_key = 'bms_testimonials_' . md5(serialize(array(
        'category' => $category,
        'count' => $count,
        'lang' => $lang,
        'version' => BMS_TESTIMONIALS_VERSION
    )));
    
    // Try to get from cache
    $testimonials = get_transient($cache_key);
    if (false !== $testimonials && is_array($testimonials)) {
        return $testimonials;
    }
    
    // Query arguments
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
        'no_found_rows' => true,
        'update_post_meta_cache' => true,
        'update_post_term_cache' => false
    );
    
    // Add category filter with WPML translation
    if (!empty($category)) {
        if (class_exists('BMS_WPML')) {
            $category = BMS_WPML::get_translated_category_slug($category, $lang);
        }
        
        $args['tax_query'] = array(
            array(
                'taxonomy' => 'bms_testimonial_category',
                'field' => 'slug',
                'terms' => $category
            )
        );
    }
    
    // Use WPML-aware query if WPML is active
    if (class_exists('BMS_WPML') && BMS_WPML::is_wpml_active()) {
        $query = BMS_WPML::get_testimonials_for_language($args, $lang);
    } else {
        $query = new WP_Query($args);
    }
    
    $testimonials = array();
    
    if ($query->have_posts()) {
        while ($query->have_posts()) {
            $query->the_post();
            $post_id = get_the_ID();
            
            // Get all meta data in one call for performance
            $meta_data = get_post_meta($post_id);
            
            $testimonials[] = array(
                'id' => $post_id,
                'name' => get_the_title(),
                'rating' => isset($meta_data['_bms_rating'][0]) ? intval($meta_data['_bms_rating'][0]) : 0,
                'review' => isset($meta_data['_bms_review_text'][0]) ? $meta_data['_bms_review_text'][0] : '',
                'company' => isset($meta_data['_bms_company_name'][0]) ? $meta_data['_bms_company_name'][0] : '',
                'position' => isset($meta_data['_bms_client_position'][0]) ? $meta_data['_bms_client_position'][0] : '',
                'image' => isset($meta_data['_bms_client_image'][0]) ? $meta_data['_bms_client_image'][0] : '',
                'language' => $lang,
            );
        }
        wp_reset_postdata();
    }
    
    // Cache for 6 hours (shorter cache for multilingual)
    set_transient($cache_key, $testimonials, 6 * HOUR_IN_SECONDS);
    
    return $testimonials;
}

    
    /**
     * Render no testimonials message
     */
    private function render_no_testimonials($theme = '') {
        $theme_class = $this->get_theme_class($theme);
        
        $output = '<div class="bms-testimonials-container' . $theme_class . '">';
        $output .= '<p class="bms-no-testimonials">';
        $output .= esc_html__('No testimonials found.', 'boostmyshop-testimonials');
        $output .= '</p>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render grid layout
     */
    private function render_grid($testimonials, $columns, $theme = '') {
        $theme_class = $this->get_theme_class($theme);
        
        $output = '<div class="bms-testimonials-container' . $theme_class . '">';
        $output .= '<div class="bms-testimonials-grid bms-columns-' . esc_attr($columns) . '">';
        
        foreach ($testimonials as $testimonial) {
            $output .= $this->render_testimonial_card($testimonial);
        }
        
        $output .= '</div>';
        $output .= '</div>';
        
        return $output;
    }
    
    /**
     * Render carousel layout
     */
   /**
 * Render carousel layout
 */
private function render_carousel($testimonials, $theme = '', $columns = 3) {
    // Flag that carousel is needed for the footer script
    $GLOBALS['bms_carousel_needed'] = true;
    
    $carousel_id = 'bms-carousel-' . wp_rand(1000, 9999);
    $theme_class = $this->get_theme_class($theme);
    $carousel_cols_class = ' bms-carousel-' . $columns . '-cols';
    
    $output = '<div class="bms-testimonials-container' . $theme_class . '">';
    $output .= '<div class="bms-testimonials-carousel-wrapper' . $carousel_cols_class . '" data-columns="' . esc_attr($columns) . '">';
    
    // Carousel Header with Navigation in Top Right
    $output .= '<div class="bms-carousel-header">';
    
    $output .= '<button class="bms-nav-button bms-nav-prev" aria-label="' . esc_attr__('Previous testimonial', 'boostmyshop-testimonials') . '">';
    $output .= '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15.41 7.41L14 6l-6 6 6 6 1.41-1.41L10.83 12z"/></svg>';
    $output .= '</button>';
    
    $output .= '<button class="bms-nav-button bms-nav-next" aria-label="' . esc_attr__('Next testimonial', 'boostmyshop-testimonials') . '">';
    $output .= '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6z"/></svg>';
    $output .= '</button>';
    
    $output .= '</div>'; // Close header
    
    // Carousel container
    $output .= '<div class="bms-testimonials-carousel" id="' . esc_attr($carousel_id) . '" role="region" aria-label="' . esc_attr__('Testimonials carousel', 'boostmyshop-testimonials') . '">';
    $output .= '<div class="bms-carousel-track">';
    
    foreach ($testimonials as $index => $testimonial) {
        $output .= '<div class="bms-carousel-slide" data-index="' . esc_attr($index) . '">';
        $output .= $this->render_testimonial_card($testimonial);
        $output .= '</div>';
    }
    
    $output .= '</div>'; // Close track
    $output .= '</div>'; // Close carousel
    
    // Pagination - calculate based on columns and total testimonials
    $slides_to_show = $this->get_slides_to_show_for_screen($columns);
    $max_slides = max(1, count($testimonials) - $slides_to_show + 1);
    
    if ($max_slides > 1) {
        $output .= '<div class="bms-pagination" role="tablist" aria-label="' . esc_attr__('Testimonial pagination', 'boostmyshop-testimonials') . '">';
        for ($i = 0; $i < $max_slides; $i++) {
            $active_class = $i === 0 ? ' active' : '';
            $output .= '<button class="bms-pagination-bullet' . $active_class . '" ';
            $output .= 'data-slide="' . esc_attr($i) . '" ';
            $output .= 'role="tab" ';
            $output .= 'aria-label="' . esc_attr(sprintf(__('Go to testimonial group %d', 'boostmyshop-testimonials'), $i + 1)) . '" ';
            $output .= 'aria-selected="' . ($i === 0 ? 'true' : 'false') . '">';
            $output .= '</button>';
        }
        $output .= '</div>';
    }
    
    $output .= '</div>'; // Close wrapper
    $output .= '</div>'; // Close container
    
    return $output;
}

    
    /**
     * Get slides to show based on columns and screen size
     */
    private function get_slides_to_show_for_screen($columns) {
        // This is a server-side estimation, JavaScript will handle actual responsive behavior
        return min($columns, 4);
    }
    
    /**
     * Render individual testimonial card
     */
    private function render_testimonial_card($testimonial) {
        $card_id = 'bms-card-' . $testimonial['id'];
        
        $output = '<div class="bms-testimonial-card" id="' . esc_attr($card_id) . '" tabindex="0">';
        
        // Rating stars
        if ($testimonial['rating'] > 0) {
            $output .= '<div class="bms-rating" role="img" aria-label="' . esc_attr(sprintf(__('%d out of 5 stars', 'boostmyshop-testimonials'), $testimonial['rating'])) . '">';
            for ($i = 1; $i <= 5; $i++) {
                $class = $i <= $testimonial['rating'] ? 'star-filled' : 'star-empty';
                $output .= '<span class="bms-star ' . $class . '" aria-hidden="true">★</span>';
            }
            $output .= '</div>';
        }
        
        // Review text with read more functionality
        if (!empty($testimonial['review'])) {
            $review_text = wp_kses_post($testimonial['review']);
            $word_count = str_word_count(strip_tags($review_text));
            $show_read_more = $word_count > 40;
            
            $output .= '<div class="bms-review-text">';
            $output .= '<div class="bms-review-content' . ($show_read_more ? ' truncated' : '') . '" id="' . esc_attr($card_id) . '-text">';
            $output .= wpautop($review_text);
            $output .= '</div>';
            
            if ($show_read_more) {
                $output .= '<button type="button" class="bms-read-more" data-target="' . esc_attr($card_id) . '-text" aria-expanded="false">';
                $output .= esc_html__('Read more', 'boostmyshop-testimonials');
                $output .= '</button>';
            }
            $output .= '</div>';
        }
        
        // Client info section
        $output .= '<div class="bms-client-info">';
        
        // Client image (if available)
        if (!empty($testimonial['image'])) {
            $output .= '<div class="bms-client-image">';
            $output .= '<img src="' . esc_url($testimonial['image']) . '" alt="' . esc_attr($testimonial['name']) . '" loading="lazy" width="44" height="44">';
            $output .= '</div>';
        }
        
        // Client details container
        $output .= '<div class="bms-client-details">';
        
        // Client name
        $output .= '<div class="bms-client-name">' . esc_html($testimonial['name']) . '</div>';
        
        // Client position and company
        $client_position_parts = array();
        
        if (!empty($testimonial['position'])) {
            $client_position_parts[] = esc_html($testimonial['position']);
        }
        
        if (!empty($testimonial['company'])) {
            $client_position_parts[] = esc_html($testimonial['company']);
        }
        
        if (!empty($client_position_parts)) {
            $separator = (!empty($testimonial['position']) && !empty($testimonial['company'])) ? ' at ' : '';
            $output .= '<div class="bms-client-position">' . implode($separator, $client_position_parts) . '</div>';
        }
        
        $output .= '</div>'; // Close client-details
        $output .= '</div>'; // Close client-info
        $output .= '</div>'; // Close testimonial-card
        
        return $output;
    }
    
    /**
     * Get theme class based on theme parameter
     */
    private function get_theme_class($theme) {
        switch (strtolower($theme)) {
            case 'dark':
                return ' dark-theme';
            case 'light':
                return ' light-theme';
            default:
                return '';
        }
    }
    
    /**
     * Filter posts by language for WPML
     */
    public function filter_posts_by_language($where) {
        global $wpdb;
        if (function_exists('icl_get_current_language')) {
            $current_lang = icl_get_current_language();
            $where .= $wpdb->prepare(" AND {$wpdb->posts}.ID IN (
                SELECT element_id FROM {$wpdb->prefix}icl_translations 
                WHERE language_code = %s AND element_type = 'post_bms_testimonial'
            )", $current_lang);
        }
        return $where;
    }
}

<?php
/**
 * Frontend functionality
 */

if (!defined('ABSPATH')) {
    exit;
}

class BMS_Frontend {
    
    private $assets_loaded = false;
    
    public function __construct() {
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));
        add_action('wp_head', array($this, 'prevent_indexing'));
        add_filter('robots_txt', array($this, 'modify_robots_txt'), 10, 2);
    }
    
    /**
     * Register frontend assets
     */
    public function register_assets() {
        // Register but don't enqueue - only load when shortcode is used
        wp_register_style('bms-frontend', BMS_TESTIMONIALS_PLUGIN_URL . 'assets/css/frontend.css', array(), BMS_TESTIMONIALS_VERSION);
        wp_register_script('bms-frontend', BMS_TESTIMONIALS_PLUGIN_URL . 'assets/js/frontend.js', array('jquery'), BMS_TESTIMONIALS_VERSION, true);
        
        // Register Swiper for carousel
        wp_register_style('swiper-css', 'https://unpkg.com/swiper@8/swiper-bundle.min.css', array(), '8.0.0');
        wp_register_script('swiper-js', 'https://unpkg.com/swiper@8/swiper-bundle.min.js', array(), '8.0.0', true);
    }
    
    /**
     * Enqueue assets when needed
     */
    public function enqueue_assets($use_carousel = false) {
        if (!$this->assets_loaded) {
            wp_enqueue_style('bms-frontend');
            wp_enqueue_script('bms-frontend');
            
            if ($use_carousel) {
                wp_enqueue_style('swiper-css');
                wp_enqueue_script('swiper-js');
            }
            
            $this->assets_loaded = true;
        }
    }
    
    /**
     * Prevent testimonial posts from being indexed
     */
    public function prevent_indexing() {
        if (is_singular('bms_testimonial') || (is_admin() && get_current_screen()->post_type === 'bms_testimonial')) {
            echo '<meta name="robots" content="noindex, nofollow, noarchive, nosnippet">' . "\n";
        }
    }
    
    /**
     * Modify robots.txt to block testimonial indexing
     */
    public function modify_robots_txt($output, $public) {
        if ($public) {
            $output .= "\n# BoostMyShop Testimonials - Prevent indexing\n";
            $output .= "Disallow: /wp-admin/edit.php?post_type=bms_testimonial\n";
            $output .= "Disallow: */bms_testimonial/*\n";
            $output .= "Disallow: */?post_type=bms_testimonial*\n";
        }
        return $output;
    }
}

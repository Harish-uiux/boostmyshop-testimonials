<?php
/**
 * Plugin Name: BoostMyShop Testimonials
 * Plugin URI: https://www.boostmyshop.com/
 * Description: A secure and WPML-compatible testimonial management plugin with carousel display and WP Rocket compatibility.
 * Version: 1.0.0
 * Author: Hariharan Gandhimani
 * Author URI: https://www.boostmyshop.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: boostmyshop-testimonials
 * Domain Path: /languages
 * Network: false
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('BMS_TESTIMONIALS_VERSION', '1.0.0');
define('BMS_TESTIMONIALS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BMS_TESTIMONIALS_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BMS_TESTIMONIALS_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
class BoostMyShopTestimonials {
    
    /**
     * Instance of this class
     */
    private static $instance = null;
    
    /**
     * Get instance
     */
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->init_hooks();
        $this->load_dependencies();
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        add_action('init', array($this, 'init'));
        add_action('plugins_loaded', array($this, 'load_textdomain'));
        add_action('wpml_loaded', array($this, 'wpml_loaded'));
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Load plugin dependencies
     */
    private function load_dependencies() {
        require_once BMS_TESTIMONIALS_PLUGIN_DIR . 'includes/helpers.php';
        require_once BMS_TESTIMONIALS_PLUGIN_DIR . 'includes/class-bms-admin.php';
        require_once BMS_TESTIMONIALS_PLUGIN_DIR . 'includes/class-bms-frontend.php';
        require_once BMS_TESTIMONIALS_PLUGIN_DIR . 'includes/class-bms-shortcode.php';
        require_once BMS_TESTIMONIALS_PLUGIN_DIR . 'includes/class-bms-carousel.php';
        require_once BMS_TESTIMONIALS_PLUGIN_DIR . 'includes/class-bms-wpml.php';
    }
    
    /**
     * Initialize plugin
     */
    public function init() {
        $this->register_post_type();
        $this->register_taxonomy();
        
        // Initialize classes
        new BMS_Admin();
        new BMS_Frontend();
        new BMS_Shortcode();
        new BMS_Carousel();
        new BMS_WPML();
    }
    
    /**
     * Load text domain
     */
    public function load_textdomain() {
        load_plugin_textdomain('boostmyshop-testimonials', false, dirname(plugin_basename(__FILE__)) . '/languages');
    }
    
    /**
     * WPML loaded hook
     */
    public function wpml_loaded() {
        // WPML is now available, initialize WPML-specific functionality
        if (class_exists('BMS_WPML')) {
            BMS_WPML::init_wpml_integration();
        }
    }
    
    /**
     * Register testimonial post type with WPML support
     */
    public function register_post_type() {
        $labels = array(
            'name' => _x('Testimonials', 'Post type general name', 'boostmyshop-testimonials'),
            'singular_name' => _x('Testimonial', 'Post type singular name', 'boostmyshop-testimonials'),
            'menu_name' => _x('Testimonials', 'Admin Menu text', 'boostmyshop-testimonials'),
            'add_new' => __('Add New', 'boostmyshop-testimonials'),
            'add_new_item' => __('Add New Testimonial', 'boostmyshop-testimonials'),
            'new_item' => __('New Testimonial', 'boostmyshop-testimonials'),
            'edit_item' => __('Edit Testimonial', 'boostmyshop-testimonials'),
            'view_item' => __('View Testimonial', 'boostmyshop-testimonials'),
            'all_items' => __('All Testimonials', 'boostmyshop-testimonials'),
            'search_items' => __('Search Testimonials', 'boostmyshop-testimonials'),
            'not_found' => __('No testimonials found.', 'boostmyshop-testimonials'),
            'not_found_in_trash' => __('No testimonials found in Trash.', 'boostmyshop-testimonials'),
        );
        
        $args = array(
            'labels' => $labels,
            'public' => false,
            'publicly_queryable' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'query_var' => false,
            'rewrite' => false,
            'capability_type' => 'post',
            'has_archive' => false,
            'hierarchical' => false,
            'menu_position' => 25,
            'menu_icon' => 'dashicons-format-quote',
            'supports' => array('title', 'editor', 'author'),
            'show_in_rest' => false,
            'exclude_from_search' => true,
        );
        
        register_post_type('bms_testimonial', $args);
    }
    
    /**
     * Register taxonomy with WPML support
     */
    public function register_taxonomy() {
        $labels = array(
            'name' => _x('Categories', 'taxonomy general name', 'boostmyshop-testimonials'),
            'singular_name' => _x('Category', 'taxonomy singular name', 'boostmyshop-testimonials'),
            'search_items' => __('Search Categories', 'boostmyshop-testimonials'),
            'all_items' => __('All Categories', 'boostmyshop-testimonials'),
            'edit_item' => __('Edit Category', 'boostmyshop-testimonials'),
            'update_item' => __('Update Category', 'boostmyshop-testimonials'),
            'add_new_item' => __('Add New Category', 'boostmyshop-testimonials'),
            'new_item_name' => __('New Category Name', 'boostmyshop-testimonials'),
            'menu_name' => __('Categories', 'boostmyshop-testimonials'),
        );
        
        $args = array(
            'hierarchical' => true,
            'labels' => $labels,
            'show_ui' => true,
            'show_admin_column' => true,
            'query_var' => false,
            'rewrite' => false,
            'public' => false,
            'publicly_queryable' => false,
        );
        
        register_taxonomy('bms_testimonial_category', array('bms_testimonial'), $args);
    }
    
    /**
     * Activation hook
     */
    public function activate() {
        $this->register_post_type();
        $this->register_taxonomy();
        flush_rewrite_rules();
        
        // Add robots.txt rules to prevent indexing
        $this->add_robots_rules();
        
        // Register with WPML if available
        if (function_exists('wpml_loaded')) {
            $this->register_wpml_config();
        }
    }
    
    /**
     * Deactivation hook
     */
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    /**
     * Add robots.txt rules to prevent testimonials from being indexed
     */
    private function add_robots_rules() {
        add_action('do_robotstxt', function() {
            echo "Disallow: /wp-admin/edit.php?post_type=bms_testimonial\n";
            echo "Disallow: */bms_testimonial/*\n";
        });
    }
    
    /**
     * Register WPML configuration
     */
    private function register_wpml_config() {
        // This will be handled by the BMS_WPML class
        if (class_exists('BMS_WPML')) {
            BMS_WPML::register_post_types_and_taxonomies();
        }
    }
}

// Initialize plugin
BoostMyShopTestimonials::get_instance();

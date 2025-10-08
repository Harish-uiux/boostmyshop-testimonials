<?php
/**
 * Admin functionality with Shortcode Display
 */

if (!defined('ABSPATH')) {
    exit;
}

class BMS_Admin {
    
    public function __construct() {
        add_action('add_meta_boxes', array($this, 'add_meta_boxes'));
        add_action('save_post', array($this, 'save_meta_boxes'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_filter('manage_bms_testimonial_posts_columns', array($this, 'add_custom_columns'));
        add_action('manage_bms_testimonial_posts_custom_column', array($this, 'custom_columns_content'), 10, 2);
        add_filter('manage_bms_testimonial_category_custom_column', array($this, 'add_category_shortcode_column'), 10, 3);
        add_filter('manage_edit-bms_testimonial_category_columns', array($this, 'add_category_columns'));
        add_action('admin_head', array($this, 'admin_head'));
        add_action('admin_footer', array($this, 'admin_footer_scripts'));
    }
    
    /**
     * Add meta boxes
     */
    public function add_meta_boxes() {
        add_meta_box(
            'bms_testimonial_details',
            __('Testimonial Details', 'boostmyshop-testimonials'),
            array($this, 'testimonial_details_callback'),
            'bms_testimonial',
            'normal',
            'high'
        );
        
        add_meta_box(
            'bms_testimonial_shortcodes',
            __('Shortcode Usage', 'boostmyshop-testimonials'),
            array($this, 'shortcode_usage_callback'),
            'bms_testimonial',
            'side',
            'low'
        );
    }
    
    /**
     * Meta box callback for testimonial details
     */
    public function testimonial_details_callback($post) {
        wp_nonce_field('bms_testimonial_nonce_action', 'bms_testimonial_nonce');
        
        $rating = get_post_meta($post->ID, '_bms_rating', true);
        $review_text = get_post_meta($post->ID, '_bms_review_text', true);
        $company_name = get_post_meta($post->ID, '_bms_company_name', true);
        $client_position = get_post_meta($post->ID, '_bms_client_position', true);
        $client_image = get_post_meta($post->ID, '_bms_client_image', true);
        
        ?>
        <table class="form-table">
            <tr>
                <th scope="row">
                    <label for="bms_rating"><?php _e('Rating', 'boostmyshop-testimonials'); ?></label>
                </th>
                <td>
                    <select name="bms_rating" id="bms_rating">
                        <option value=""><?php _e('Select Rating', 'boostmyshop-testimonials'); ?></option>
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                            <option value="<?php echo esc_attr($i); ?>" <?php selected($rating, $i); ?>>
                                <?php echo esc_html($i . ' ' . _n('Star', 'Stars', $i, 'boostmyshop-testimonials')); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="bms_review_text"><?php _e('Review Text', 'boostmyshop-testimonials'); ?></label>
                </th>
                <td>
                    <textarea name="bms_review_text" id="bms_review_text" rows="5" cols="50" class="large-text"><?php echo esc_textarea($review_text); ?></textarea>
                    <p class="description"><?php _e('Enter the testimonial review text.', 'boostmyshop-testimonials'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="bms_company_name"><?php _e('Company Name', 'boostmyshop-testimonials'); ?></label>
                </th>
                <td>
                    <input type="text" name="bms_company_name" id="bms_company_name" value="<?php echo esc_attr($company_name); ?>" class="regular-text" />
                    <p class="description"><?php _e('Enter the company name (optional).', 'boostmyshop-testimonials'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="bms_client_position"><?php _e('Client Position', 'boostmyshop-testimonials'); ?></label>
                </th>
                <td>
                    <input type="text" name="bms_client_position" id="bms_client_position" value="<?php echo esc_attr($client_position); ?>" class="regular-text" />
                    <p class="description"><?php _e('Enter the client position/title (optional).', 'boostmyshop-testimonials'); ?></p>
                </td>
            </tr>
            <tr>
                <th scope="row">
                    <label for="bms_client_image"><?php _e('Client Image', 'boostmyshop-testimonials'); ?></label>
                </th>
                <td>
                    <input type="hidden" name="bms_client_image" id="bms_client_image" value="<?php echo esc_attr($client_image); ?>" />
                    <button type="button" class="button" id="bms_upload_image"><?php _e('Upload Image', 'boostmyshop-testimonials'); ?></button>
                    <button type="button" class="button" id="bms_remove_image"><?php _e('Remove Image', 'boostmyshop-testimonials'); ?></button>
                    <div id="bms_image_preview">
                        <?php if ($client_image): ?>
                            <img src="<?php echo esc_url($client_image); ?>" style="max-width: 100px; height: auto;" />
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
        </table>
        <?php
    }
    
    /**
     * Shortcode usage meta box
     */
    public function shortcode_usage_callback($post) {
        $categories = wp_get_post_terms($post->ID, 'bms_testimonial_category');
        $current_lang = '';
        
        // Get current language if WPML is active
        if (class_exists('BMS_WPML')) {
            $current_lang = BMS_WPML::get_current_language();
        }
        
        ?>
        <div class="bms-shortcode-usage">
            <h4><?php _e('Basic Usage', 'boostmyshop-testimonials'); ?></h4>
            
            <div class="bms-shortcode-item">
                <label><?php _e('All Testimonials:', 'boostmyshop-testimonials'); ?></label>
                <input type="text" readonly value="[bms_testimonials]" class="bms-shortcode-input" />
                <button type="button" class="button bms-copy-shortcode" data-shortcode="[bms_testimonials]">
                    <?php _e('Copy', 'boostmyshop-testimonials'); ?>
                </button>
            </div>
            
            <div class="bms-shortcode-item">
                <label><?php _e('Grid (3 columns):', 'boostmyshop-testimonials'); ?></label>
                <input type="text" readonly value="[bms_testimonials display=&quot;grid&quot; columns=&quot;3&quot;]" class="bms-shortcode-input" />
                <button type="button" class="button bms-copy-shortcode" data-shortcode="[bms_testimonials display=&quot;grid&quot; columns=&quot;3&quot;]">
                    <?php _e('Copy', 'boostmyshop-testimonials'); ?>
                </button>
            </div>
            
            <div class="bms-shortcode-item">
                <label><?php _e('Carousel:', 'boostmyshop-testimonials'); ?></label>
                <input type="text" readonly value="[bms_testimonials display=&quot;carousel&quot;]" class="bms-shortcode-input" />
                <button type="button" class="button bms-copy-shortcode" data-shortcode="[bms_testimonials display=&quot;carousel&quot;]">
                    <?php _e('Copy', 'boostmyshop-testimonials'); ?>
                </button>
            </div>
            
            <?php if (!empty($categories)): ?>
            <h4><?php _e('By Category', 'boostmyshop-testimonials'); ?></h4>
            <?php foreach ($categories as $category): ?>
                <div class="bms-shortcode-item">
                    <label><?php echo esc_html($category->name); ?>:</label>
                    <input type="text" readonly value="[bms_testimonials category=&quot;<?php echo esc_attr($category->slug); ?>&quot;]" class="bms-shortcode-input" />
                    <button type="button" class="button bms-copy-shortcode" data-shortcode="[bms_testimonials category=&quot;<?php echo esc_attr($category->slug); ?>&quot;]">
                        <?php _e('Copy', 'boostmyshop-testimonials'); ?>
                    </button>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>
            
            <?php if ($current_lang): ?>
            <h4><?php _e('Language Specific', 'boostmyshop-testimonials'); ?></h4>
            <div class="bms-shortcode-item">
                <label><?php printf(__('Current Language (%s):', 'boostmyshop-testimonials'), strtoupper($current_lang)); ?></label>
                <input type="text" readonly value="[bms_testimonials lang=&quot;<?php echo esc_attr($current_lang); ?>&quot;]" class="bms-shortcode-input" />
                <button type="button" class="button bms-copy-shortcode" data-shortcode="[bms_testimonials lang=&quot;<?php echo esc_attr($current_lang); ?>&quot;]">
                    <?php _e('Copy', 'boostmyshop-testimonials'); ?>
                </button>
            </div>
            <?php endif; ?>
            
            <div class="bms-shortcode-help">
                <h4><?php _e('Available Parameters:', 'boostmyshop-testimonials'); ?></h4>
                <ul>
                    <li><code>display</code> - grid, carousel, auto</li>
                    <li><code>columns</code> - 1, 2, 3, 4</li>
                    <li><code>category</code> - category slug</li>
                    <li><code>count</code> - number of testimonials</li>
                    <li><code>theme</code> - light, dark</li>
                    <li><code>lang</code> - language code (en, fr, es, etc.)</li>
                </ul>
            </div>
        </div>
        <?php
    }
    
    /**
     * Add custom columns to testimonials list
     */
    public function add_custom_columns($columns) {
        $new_columns = array();
        $new_columns['cb'] = $columns['cb'];
        $new_columns['title'] = $columns['title'];
        $new_columns['rating'] = __('Rating', 'boostmyshop-testimonials');
        $new_columns['company'] = __('Company', 'boostmyshop-testimonials');
        $new_columns['category'] = __('Category', 'boostmyshop-testimonials');
        $new_columns['shortcode'] = __('Shortcode', 'boostmyshop-testimonials');
        
        // Add language column if WPML is active
        if (class_exists('BMS_WPML') && BMS_WPML::is_wpml_active()) {
            $new_columns['language'] = __('Language', 'boostmyshop-testimonials');
        }
        
        $new_columns['date'] = $columns['date'];
        
        return $new_columns;
    }
    
    /**
     * Add custom columns to category list
     */
    public function add_category_columns($columns) {
        $columns['shortcode'] = __('Shortcode', 'boostmyshop-testimonials');
        $columns['count_by_lang'] = __('Count by Language', 'boostmyshop-testimonials');
        return $columns;
    }
    
    /**
     * Custom columns content for testimonials
     */
    public function custom_columns_content($column, $post_id) {
        switch ($column) {
            case 'rating':
                $rating = get_post_meta($post_id, '_bms_rating', true);
                if ($rating) {
                    echo str_repeat('★', intval($rating)) . str_repeat('☆', 5 - intval($rating));
                }
                break;
                
            case 'company':
                $company = get_post_meta($post_id, '_bms_company_name', true);
                echo esc_html($company);
                break;
                
            case 'category':
                $terms = get_the_terms($post_id, 'bms_testimonial_category');
                if ($terms && !is_wp_error($terms)) {
                    $term_names = array_map(function($term) {
                        return $term->name;
                    }, $terms);
                    echo esc_html(implode(', ', $term_names));
                }
                break;
                
            case 'shortcode':
                $terms = get_the_terms($post_id, 'bms_testimonial_category');
                $category_slug = '';
                if ($terms && !is_wp_error($terms)) {
                    $category_slug = $terms[0]->slug;
                }
                
                if ($category_slug) {
                    $shortcode = '[bms_testimonials category="' . $category_slug . '"]';
                } else {
                    $shortcode = '[bms_testimonials]';
                }
                
                echo '<input type="text" readonly value="' . esc_attr($shortcode) . '" class="bms-shortcode-small" style="width: 200px;" />';
                echo '<button type="button" class="button button-small bms-copy-shortcode" data-shortcode="' . esc_attr($shortcode) . '" style="margin-left: 5px;">Copy</button>';
                break;
                
            case 'language':
                if (class_exists('BMS_WPML') && function_exists('wpml_get_language_information')) {
                    $lang_info = wpml_get_language_information($post_id);
                    if ($lang_info && !is_wp_error($lang_info)) {
                        echo '<span class="bms-language-flag">';
                        echo strtoupper($lang_info['language_code']);
                        echo '</span>';
                    }
                }
                break;
        }
    }
    
    /**
     * Category shortcode column content
     */
    public function add_category_shortcode_column($content, $column_name, $term_id) {
        if ($column_name === 'shortcode') {
            $term = get_term($term_id);
            if ($term) {
                $shortcode = '[bms_testimonials category="' . $term->slug . '"]';
                $content = '<div class="bms-category-shortcode">';
                $content .= '<input type="text" readonly value="' . esc_attr($shortcode) . '" class="bms-shortcode-small" style="width: 250px;" />';
                $content .= '<button type="button" class="button button-small bms-copy-shortcode" data-shortcode="' . esc_attr($shortcode) . '" style="margin-left: 5px;">Copy</button>';
                $content .= '</div>';
            }
        } elseif ($column_name === 'count_by_lang') {
            if (class_exists('BMS_WPML') && BMS_WPML::is_wpml_active()) {
                $languages = BMS_WPML::get_available_languages();
                $content = '<div class="bms-lang-counts">';
                
                foreach ($languages as $lang_code => $lang_info) {
                    $count = $this->get_testimonials_count_by_category_and_language($term_id, $lang_code);
                    $content .= '<span class="bms-lang-count" title="' . esc_attr($lang_info['native_name']) . '">';
                    $content .= strtoupper($lang_code) . ': ' . $count;
                    $content .= '</span> ';
                }
                
                $content .= '</div>';
            } else {
                $content = get_term($term_id)->count;
            }
        }
        
        return $content;
    }
    
    /**
     * Get testimonials count by category and language
     */
    private function get_testimonials_count_by_category_and_language($term_id, $lang_code) {
        $args = array(
            'post_type' => 'bms_testimonial',
            'post_status' => 'publish',
            'posts_per_page' => -1,
            'fields' => 'ids',
            'tax_query' => array(
                array(
                    'taxonomy' => 'bms_testimonial_category',
                    'field' => 'term_id',
                    'terms' => $term_id
                )
            )
        );
        
        if (class_exists('BMS_WPML')) {
            $query = BMS_WPML::get_testimonials_for_language($args, $lang_code);
            return count($query->posts);
        }
        
        $query = new WP_Query($args);
        return count($query->posts);
    }
    
    /**
     * Save meta boxes
     */
    public function save_meta_boxes($post_id) {
        // Security checks
        if (!isset($_POST['bms_testimonial_nonce']) || !wp_verify_nonce($_POST['bms_testimonial_nonce'], 'bms_testimonial_nonce_action')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save fields
        $fields = array(
            '_bms_rating' => 'intval',
            '_bms_review_text' => 'sanitize_textarea_field',
            '_bms_company_name' => 'sanitize_text_field',
            '_bms_client_position' => 'sanitize_text_field',
            '_bms_client_image' => 'esc_url_raw',
        );
        
        foreach ($fields as $field => $sanitize_func) {
            $form_field = str_replace('_bms_', 'bms_', $field);
            if (isset($_POST[$form_field])) {
                $value = call_user_func($sanitize_func, $_POST[$form_field]);
                update_post_meta($post_id, $field, $value);
            }
        }
        
        // Clear cache when testimonial is updated
        bms_clear_testimonials_cache();
    }
    
    /**
     * Enqueue admin scripts
     */
    public function enqueue_admin_scripts($hook) {
        global $post_type;
        
        if ($post_type === 'bms_testimonial' || strpos($hook, 'bms_testimonial_category') !== false) {
            wp_enqueue_media();
            wp_enqueue_script('bms-admin', BMS_TESTIMONIALS_PLUGIN_URL . 'assets/js/admin.js', array('jquery'), BMS_TESTIMONIALS_VERSION, true);
            wp_enqueue_style('bms-admin', BMS_TESTIMONIALS_PLUGIN_URL . 'assets/css/admin.css', array(), BMS_TESTIMONIALS_VERSION);
            
            // Localize script for copy functionality
            wp_localize_script('bms-admin', 'bms_admin', array(
                'copy_success' => __('Shortcode copied to clipboard!', 'boostmyshop-testimonials'),
                'copy_error' => __('Failed to copy. Please select and copy manually.', 'boostmyshop-testimonials'),
            ));
        }
    }
    
    /**
     * Add admin head styles and prevent indexing
     */
    public function admin_head() {
        global $post_type;
        if ($post_type === 'bms_testimonial') {
            echo '<meta name="robots" content="noindex, nofollow">';
        }
    }
    
    /**
     * Admin footer scripts for copy functionality
     */
    public function admin_footer_scripts() {
        global $post_type;
        
        if ($post_type === 'bms_testimonial' || (isset($_GET['taxonomy']) && $_GET['taxonomy'] === 'bms_testimonial_category')) {
            ?>
            <script type="text/javascript">
            jQuery(document).ready(function($) {
                // Copy shortcode functionality
                $('.bms-copy-shortcode').on('click', function(e) {
                    e.preventDefault();
                    
                    var shortcode = $(this).data('shortcode');
                    var $input = $(this).prev('.bms-shortcode-input, .bms-shortcode-small');
                    
                    if ($input.length) {
                        $input.select();
                        $input[0].setSelectionRange(0, 99999); // For mobile devices
                        
                        try {
                            var successful = document.execCommand('copy');
                            if (successful) {
                                $(this).text('Copied!').addClass('button-primary');
                                setTimeout(function() {
                                    $('.bms-copy-shortcode').text('Copy').removeClass('button-primary');
                                }, 2000);
                            } else {
                                alert(bms_admin.copy_error);
                            }
                        } catch (err) {
                            // Fallback for modern browsers
                            if (navigator.clipboard) {
                                navigator.clipboard.writeText(shortcode).then(function() {
                                    $('.bms-copy-shortcode').text('Copied!').addClass('button-primary');
                                    setTimeout(function() {
                                        $('.bms-copy-shortcode').text('Copy').removeClass('button-primary');
                                    }, 2000);
                                });
                            } else {
                                alert(bms_admin.copy_error);
                            }
                        }
                    }
                });
            });
            </script>
            <?php
        }
    }
}

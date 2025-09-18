<?php
/**
 * Plugin Name: Tag Categories Dropdown
 * Plugin URI: https://github.com/gravitybegone/DropDown-Menu-Auto-page
 * Description: Creates a dropdown menu of categories that contain posts with specific tags
 * Version: 1.0.0
 * Author: gravitybegone
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: tag-categories-dropdown
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

// Define plugin constants
define('TCD_VERSION', '1.0.0');
define('TCD_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('TCD_PLUGIN_URL', plugin_dir_url(__FILE__));

require_once plugin_dir_path(__FILE__) . 'includes/ajax-handler.php';

/**
 * Class Tag_Categories_Dropdown
 */
class Tag_Categories_Dropdown {
    /**
     * Initialize the plugin
     */
    public function __construct() {
        add_action('init', array($this, 'init'));
        add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
    }

    /**
     * Initialize plugin features
     */
    public function init() {
        add_shortcode('tag_category_dropdown', array($this, 'render_dropdown'));
    }

    /**
     * Enqueue necessary scripts and styles
     */
    public function enqueue_scripts() {
        wp_enqueue_style(
            'tag-categories-dropdown',
            TCD_PLUGIN_URL . 'assets/dropdown.css',
            array(),
            TCD_VERSION
        );

        wp_enqueue_script(
            'tag-categories-dropdown',
            TCD_PLUGIN_URL . 'assets/dropdown.js',
            array('jquery'),
            TCD_VERSION,
            true
        );
    }

    /**
     * Get categories that contain posts with a specific tag
     *
     * @param int $tag_id The tag ID to filter by
     * @return array Array of category objects
     */
    private function get_categories_by_tag($tag_id) {
        global $wpdb;

        $query = $wpdb->prepare(
            "SELECT DISTINCT terms.term_id, terms.name
            FROM {$wpdb->terms} AS terms
            INNER JOIN {$wpdb->term_taxonomy} AS term_taxonomy ON terms.term_id = term_taxonomy.term_id
            INNER JOIN {$wpdb->term_relationships} AS term_relationships ON term_taxonomy.term_taxonomy_id = term_relationships.term_taxonomy_id
            INNER JOIN {$wpdb->posts} AS posts ON term_relationships.object_id = posts.ID
            INNER JOIN {$wpdb->term_relationships} AS tag_relationships ON posts.ID = tag_relationships.object_id
            INNER JOIN {$wpdb->term_taxonomy} AS tag_taxonomy ON tag_relationships.term_taxonomy_id = tag_taxonomy.term_taxonomy_id
            WHERE tag_taxonomy.term_id = %d
            AND term_taxonomy.taxonomy = 'category'
            AND posts.post_status = 'publish'
            ORDER BY terms.name ASC",
            $tag_id
        );

        return $wpdb->get_results($query);
    }

    /**
     * Render the dropdown shortcode
     *
     * @param array $atts Shortcode attributes
     * @return string HTML output
     */
    public function render_dropdown($atts) {
        $atts = shortcode_atts(
            array(
                'tag_id' => '77', // Default to Clay tag ID
                'placeholder' => __('Select a category', 'tag-categories-dropdown'),
            ),
            $atts,
            'tag_category_dropdown'
        );

        $categories = $this->get_categories_by_tag($atts['tag_id']);

        if (empty($categories)) {
            return '<p>' . __('No categories found.', 'tag-categories-dropdown') . '</p>';
        }

        $output = '<select class="tag-categories-dropdown" name="tag_category_dropdown">';
        $output .= '<option value="">' . esc_html($atts['placeholder']) . '</option>';

        foreach ($categories as $category) {
            $output .= sprintf(
                '<option value="%d">%s</option>',
                esc_attr($category->term_id),
                esc_html($category->name)
            );
        }

        $output .= '</select>';

        return $output;
    }
}

// Initialize the plugin
new Tag_Categories_Dropdown();

/**
 * Activation hook
 */
register_activation_hook(__FILE__, function() {
    // Add any activation tasks here
    flush_rewrite_rules();
});

/**
 * Deactivation hook
 */
register_deactivation_hook(__FILE__, function() {
    // Add any cleanup tasks here
    flush_rewrite_rules();
});
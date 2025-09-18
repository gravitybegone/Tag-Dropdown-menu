<?php
/**
 * Settings page for Tag Categories Dropdown
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

class Tag_Categories_Settings {
    /**
     * Option name in the database
     */
    const OPTION_NAME = 'tag_categories_dropdown_settings';

    /**
     * Initialize the settings page
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_settings_page'));
        add_action('admin_init', array($this, 'register_settings'));
    }

    /**
     * Add settings page to admin menu
     */
    public function add_settings_page() {
        add_options_page(
            __('Tag Categories Dropdown Settings', 'tag-categories-dropdown'),
            __('Tag Categories', 'tag-categories-dropdown'),
            'manage_options',
            'tag-categories-dropdown',
            array($this, 'render_settings_page')
        );
    }

    /**
     * Register plugin settings
     */
    public function register_settings() {
        register_setting(
            'tag_categories_dropdown_settings',
            self::OPTION_NAME,
            array($this, 'sanitize_settings')
        );

        add_settings_section(
            'general_settings',
            __('General Settings', 'tag-categories-dropdown'),
            array($this, 'render_section_description'),
            'tag-categories-dropdown'
        );

        // Default Tag Setting
        add_settings_field(
            'default_tag',
            __('Default Tag', 'tag-categories-dropdown'),
            array($this, 'render_tag_select'),
            'tag-categories-dropdown',
            'general_settings'
        );

        // AJAX Loading Setting
        add_settings_field(
            'enable_ajax',
            __('Enable AJAX Loading', 'tag-categories-dropdown'),
            array($this, 'render_ajax_checkbox'),
            'tag-categories-dropdown',
            'general_settings'
        );

        // Show Post Count Setting
        add_settings_field(
            'show_post_count',
            __('Show Post Count', 'tag-categories-dropdown'),
            array($this, 'render_post_count_checkbox'),
            'tag-categories-dropdown',
            'general_settings'
        );
    }

    /**
     * Render the settings page
     */
    public function render_settings_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        if (isset($_GET['settings-updated'])) {
            add_settings_error(
                'tag_categories_messages',
                'tag_categories_message',
                __('Settings Saved', 'tag-categories-dropdown'),
                'updated'
            );
        }

        ?>
        <div class="wrap">
            <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
            <?php settings_errors('tag_categories_messages'); ?>

            <form action="options.php" method="post">
                <?php
                settings_fields('tag_categories_dropdown_settings');
                do_settings_sections('tag-categories-dropdown');
                submit_button('Save Settings');
                ?>
            </form>

            <hr>

            <h2><?php _e('Shortcode Usage', 'tag-categories-dropdown'); ?></h2>
            <p><?php _e('Use the following shortcode to display the dropdown:', 'tag-categories-dropdown'); ?></p>
            <code>[tag_category_dropdown]</code>

            <h3><?php _e('Available Parameters', 'tag-categories-dropdown'); ?></h3>
            <ul>
                <li><code>tag_id</code> - <?php _e('Specify a tag ID or slug (default: uses the setting above)', 'tag-categories-dropdown'); ?></li>
                <li><code>placeholder</code> - <?php _e('Custom placeholder text', 'tag-categories-dropdown'); ?></li>
                <li><code>show_count</code> - <?php _e('Show post count (true/false)', 'tag-categories-dropdown'); ?></li>
                <li><code>ajax</code> - <?php _e('Enable AJAX loading (true/false)', 'tag-categories-dropdown'); ?></li>
            </ul>
        </div>
        <?php
    }

    /**
     * Render section description
     */
    public function render_section_description() {
        echo '<p>' . esc_html__('Configure the default behavior of your tag categories dropdown.', 'tag-categories-dropdown') . '</p>';
    }

    /**
     * Render tag select field
     */
    public function render_tag_select() {
        $options = get_option(self::OPTION_NAME);
        $selected = isset($options['default_tag']) ? $options['default_tag'] : '';

        $tags = get_tags(array(
            'hide_empty' => false,
            'orderby' => 'name',
            'order' => 'ASC'
        ));

        echo '<select name="' . self::OPTION_NAME . '[default_tag]">';
        echo '<option value="">' . esc_html__('Select a tag', 'tag-categories-dropdown') . '</option>';

        foreach ($tags as $tag) {
            echo sprintf(
                '<option value="%s"%s>%s</option>',
                esc_attr($tag->term_id),
                selected($selected, $tag->term_id, false),
                esc_html($tag->name)
            );
        }

        echo '</select>';
    }

    /**
     * Render AJAX checkbox
     */
    public function render_ajax_checkbox() {
        $options = get_option(self::OPTION_NAME);
        $checked = isset($options['enable_ajax']) ? $options['enable_ajax'] : false;

        echo '<input type="checkbox" name="' . self::OPTION_NAME . '[enable_ajax]" value="1"' . checked(1, $checked, false) . '>';
        echo '<p class="description">' . esc_html__('Load category content without page refresh', 'tag-categories-dropdown') . '</p>';
    }

    /**
     * Render post count checkbox
     */
    public function render_post_count_checkbox() {
        $options = get_option(self::OPTION_NAME);
        $checked = isset($options['show_post_count']) ? $options['show_post_count'] : false;

        echo '<input type="checkbox" name="' . self::OPTION_NAME . '[show_post_count]" value="1"' . checked(1, $checked, false) . '>';
        echo '<p class="description">' . esc_html__('Display the number of posts in each category', 'tag-categories-dropdown') . '</p>';
    }

    /**
     * Sanitize settings
     *
     * @param array $input
     * @return array
     */
    public function sanitize_settings($input) {
        $sanitized = array();

        if (isset($input['default_tag'])) {
            $sanitized['default_tag'] = absint($input['default_tag']);
        }

        $sanitized['enable_ajax'] = isset($input['enable_ajax']);
        $sanitized['show_post_count'] = isset($input['show_post_count']);

        return $sanitized;
    }

    /**
     * Get plugin settings
     *
     * @return array
     */
    public static function get_settings() {
        $defaults = array(
            'default_tag' => '',
            'enable_ajax' => false,
            'show_post_count' => false
        );

        $settings = get_option(self::OPTION_NAME, array());
        return wp_parse_args($settings, $defaults);
    }
}

// Initialize the settings page
new Tag_Categories_Settings();
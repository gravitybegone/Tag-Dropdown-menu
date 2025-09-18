<?php
/**
 * AJAX Handler for Tag Categories Dropdown
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

class Tag_Categories_Ajax_Handler {
    /**
     * Initialize the AJAX handler
     */
    public function __construct() {
        add_action('wp_ajax_load_category_content', array($this, 'handle_category_content_request'));
        add_action('wp_ajax_nopriv_load_category_content', array($this, 'handle_category_content_request'));
    }

    /**
     * Handle AJAX request for category content
     */
    public function handle_category_content_request() {
        // Verify nonce
        if (!check_ajax_referer('tcd_ajax_nonce', 'nonce', false)) {
            wp_send_json_error(array(
                'message' => __('Security check failed.', 'tag-categories-dropdown')
            ));
        }

        // Get and validate category ID
        $category_id = isset($_POST['category_id']) ? intval($_POST['category_id']) : 0;
        if (!$category_id) {
            wp_send_json_error(array(
                'message' => __('Invalid category ID.', 'tag-categories-dropdown')
            ));
        }

        // Get category posts
        $posts = $this->get_category_posts($category_id);
        
        // Get category URL for history update
        $category_url = get_category_link($category_id);

        // Prepare response
        $response = array(
            'content' => $this->render_posts($posts),
            'url' => $category_url,
            'title' => get_cat_name($category_id)
        );

        wp_send_json_success($response);
    }

    /**
     * Get posts for a specific category
     *
     * @param int $category_id
     * @return array
     */
    private function get_category_posts($category_id) {
        $args = array(
            'cat' => $category_id,
            'posts_per_page' => get_option('posts_per_page'),
            'post_status' => 'publish',
            'orderby' => 'date',
            'order' => 'DESC'
        );

        return get_posts($args);
    }

    /**
     * Render posts HTML
     *
     * @param array $posts
     * @return string
     */
    private function render_posts($posts) {
        ob_start();

        if (!empty($posts)) {
            echo '<div class="category-posts-wrapper">';
            foreach ($posts as $post) {
                setup_postdata($post);
                ?>
                <article id="post-<?php echo esc_attr($post->ID); ?>" <?php post_class(); ?>>
                    <header class="entry-header">
                        <h2 class="entry-title">
                            <a href="<?php echo esc_url(get_permalink($post)); ?>">
                                <?php echo esc_html(get_the_title($post)); ?>
                            </a>
                        </h2>
                        <div class="entry-meta">
                            <?php echo esc_html(get_the_date('', $post)); ?>
                        </div>
                    </header>

                    <div class="entry-summary">
                        <?php echo wp_kses_post(get_the_excerpt($post)); ?>
                    </div>
                </article>
                <?php
            }
            echo '</div>';
        } else {
            echo '<p class="no-posts">' . esc_html__('No posts found in this category.', 'tag-categories-dropdown') . '</p>';
        }

        wp_reset_postdata();
        return ob_get_clean();
    }
}

// Initialize the AJAX handler
new Tag_Categories_Ajax_Handler();
<?php
/**
 * Helper functions for Tag Categories Dropdown
 */

// If this file is called directly, abort.
if (!defined('WPINC')) {
    die;
}

class Tag_Categories_Helpers {
    /**
     * Get all categories that have posts with a specific tag
     *
     * @param int|string $tag_id Tag ID or slug
     * @return array
     */
    public static function get_categories_by_tag($tag_id) {
        if (!is_numeric($tag_id)) {
            $tag = get_term_by('slug', $tag_id, 'post_tag');
            $tag_id = $tag ? $tag->term_id : 0;
        }

        global $wpdb;

        $query = $wpdb->prepare(
            "SELECT DISTINCT terms.term_id, terms.name, terms.slug
            FROM {$wpdb->terms} AS terms
            INNER JOIN {$wpdb->term_taxonomy} AS term_taxonomy 
                ON terms.term_id = term_taxonomy.term_id
            INNER JOIN {$wpdb->term_relationships} AS term_relationships 
                ON term_taxonomy.term_taxonomy_id = term_relationships.term_taxonomy_id
            INNER JOIN {$wpdb->posts} AS posts 
                ON term_relationships.object_id = posts.ID
            INNER JOIN {$wpdb->term_relationships} AS tag_relationships 
                ON posts.ID = tag_relationships.object_id
            INNER JOIN {$wpdb->term_taxonomy} AS tag_taxonomy 
                ON tag_relationships.term_taxonomy_id = tag_taxonomy.term_taxonomy_id
            WHERE tag_taxonomy.term_id = %d
            AND term_taxonomy.taxonomy = 'category'
            AND posts.post_status = 'publish'
            GROUP BY terms.term_id
            ORDER BY terms.name ASC",
            $tag_id
        );

        return $wpdb->get_results($query);
    }

    /**
     * Get post count for a category with specific tag
     *
     * @param int $category_id
     * @param int $tag_id
     * @return int
     */
    public static function get_category_tag_post_count($category_id, $tag_id) {
        global $wpdb;

        $query = $wpdb->prepare(
            "SELECT COUNT(DISTINCT posts.ID)
            FROM {$wpdb->posts} AS posts
            INNER JOIN {$wpdb->term_relationships} AS cat_relationships 
                ON posts.ID = cat_relationships.object_id
            INNER JOIN {$wpdb->term_taxonomy} AS cat_taxonomy 
                ON cat_relationships.term_taxonomy_id = cat_taxonomy.term_taxonomy_id
            INNER JOIN {$wpdb->term_relationships} AS tag_relationships 
                ON posts.ID = tag_relationships.object_id
            INNER JOIN {$wpdb->term_taxonomy} AS tag_taxonomy 
                ON tag_relationships.term_taxonomy_id = tag_taxonomy.term_taxonomy_id
            WHERE cat_taxonomy.term_id = %d
            AND tag_taxonomy.term_id = %d
            AND posts.post_status = 'publish'",
            $category_id,
            $tag_id
        );

        return (int) $wpdb->get_var($query);
    }

    /**
     * Format category URL with optional query parameters
     *
     * @param int $category_id
     * @param array $params Additional query parameters
     * @return string
     */
    public static function format_category_url($category_id, $params = array()) {
        $url = get_category_link($category_id);
        
        if (!empty($params)) {
            $url = add_query_arg($params, $url);
        }

        return esc_url($url);
    }

    /**
     * Sanitize and validate tag ID
     *
     * @param mixed $tag_id
     * @return int|false
     */
    public static function validate_tag_id($tag_id) {
        if (is_numeric($tag_id)) {
            $tag_id = intval($tag_id);
            return term_exists($tag_id, 'post_tag') ? $tag_id : false;
        }

        $tag = get_term_by('slug', $tag_id, 'post_tag');
        return $tag ? $tag->term_id : false;
    }

    /**
     * Generate dropdown HTML
     *
     * @param array $categories
     * @param array $args
     * @return string
     */
    public static function generate_dropdown_html($categories, $args = array()) {
        $defaults = array(
            'placeholder' => __('Select a category', 'tag-categories-dropdown'),
            'class' => 'tag-categories-dropdown',
            'id' => '',
            'name' => 'tag_category_dropdown',
            'ajax' => false,
            'show_count' => false
        );

        $args = wp_parse_args($args, $defaults);
        
        $output = sprintf(
            '<select class="%s" name="%s"%s%s>',
            esc_attr($args['class']),
            esc_attr($args['name']),
            $args['id'] ? ' id="' . esc_attr($args['id']) . '"' : '',
            $args['ajax'] ? ' data-ajax="true"' : ''
        );

        $output .= sprintf(
            '<option value="">%s</option>',
            esc_html($args['placeholder'])
        );

        foreach ($categories as $category) {
            $value = $args['ajax'] ? $category->term_id : self::format_category_url($category->term_id);
            $label = esc_html($category->name);
            
            if ($args['show_count']) {
                $label .= ' (' . number_format_i18n($category->count) . ')';
            }

            $output .= sprintf(
                '<option value="%s">%s</option>',
                esc_attr($value),
                $label
            );
        }

        $output .= '</select>';

        return $output;
    }
}
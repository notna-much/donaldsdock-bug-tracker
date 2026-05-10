<?php
if (!defined('ABSPATH')) {
    exit;
}

class DD_Bugs_Admin {

    public function __construct() {
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta']);
        add_action('load-post.php', [$this, 'restrict_bug_editing']);
        add_action('load-post-new.php', [$this, 'restrict_bug_editing']);
    }

    public function add_meta_boxes() {
        add_meta_box(
            'dd_bug_status',
            'Bug Status',
            [$this, 'render_meta_box'],
            'dd_bug'
        );
    }

    public function render_meta_box($post) {

        $fixed = get_post_meta($post->ID, '_dd_bug_fixed', true);
        $admin_note = get_post_meta($post->ID, '_dd_bug_admin_note', true);

        echo '<p>';

        if (current_user_can('manage_options')) {
            echo '<label>
                    <input type="checkbox" name="dd_bug_fixed" value="1" ' . checked($fixed, 1, false) . '>
                    Mark as Fixed
                  </label>';
        } else {
            echo $fixed ? '<strong>Status:</strong> Fixed' : '<strong>Status:</strong> Open';
        }

        echo '</p>';

        if (current_user_can('manage_options')) {
            echo '<p>
                    <textarea name="dd_bug_admin_note" placeholder="Admin resolution notes..." style="width:100%;">' 
                    . esc_textarea($admin_note) . 
                    '</textarea>
                  </p>';
        }
    }

    public function save_meta($post_id) {

        if (get_post_type($post_id) !== 'dd_bug') return;

        if (current_user_can('manage_options')) {

            update_post_meta($post_id, '_dd_bug_fixed', isset($_POST['dd_bug_fixed']) ? 1 : 0);

            if (isset($_POST['dd_bug_admin_note'])) {
                update_post_meta(
                    $post_id,
                    '_dd_bug_admin_note',
                    sanitize_text_field($_POST['dd_bug_admin_note'])
                );
            }
        }
    }

    public function restrict_bug_editing() {

        if (!is_admin()) return;

        global $post;

        if (!$post || $post->post_type !== 'dd_bug') return;

        // Admins can always edit
        if (current_user_can('manage_options')) return;

        // Only author can attempt edit
        if (get_current_user_id() != $post->post_author) {
            wp_die('You are not allowed to edit this bug.');
        }

        $post_time = strtotime($post->post_date);
        $current_time = current_time('timestamp');

        // 12 hours = 43200 seconds
        if (($current_time - $post_time) > 43200) {
            wp_die('This bug can only be edited within 12 hours of submission.');
        }
    }
}
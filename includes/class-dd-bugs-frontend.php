<?php
if (!defined('ABSPATH')) {
    exit;
}

class DD_Bugs_Frontend {

    public function __construct() {
        add_shortcode('donaldsdock_bug_tracker', [$this, 'render_tracker']);
        add_action('init', [$this, 'handle_submission']);
        add_action('init', [$this, 'handle_edit_submission']);
        add_filter('template_include', [$this, 'load_single_template']);
    }

    public function load_single_template($template) {
        if (is_singular('dd_bug')) {
            $custom_template = DD_BUGS_PATH . 'templates/single-dd_bug.php';
            if (file_exists($custom_template)) {
                return $custom_template;
            }
        }
        return $template;
    }

    public function render_tracker() {

        ob_start();

        echo '<h1>DonaldsDock Bug Tracker</h1>';

        // Success / Edit success messages
        if (isset($_GET['bug_submitted']) && $_GET['bug_submitted'] == '1') {
            echo '<div id="dd-bug-success" style="background:#d4edda;color:#155724;padding:15px;margin-bottom:20px;border:1px solid #c3e6cb;">
                    ✅ Thank you for submitting a bug! Our dock crew will investigate.
                  </div>';

            echo "<script>
                if (window.history.replaceState) {
                    const url = new URL(window.location);
                    url.searchParams.delete('bug_submitted');
                    window.history.replaceState({}, document.title, url.pathname);
                }
            </script>";
        }

        if (isset($_GET['bug_edited']) && $_GET['bug_edited'] == '1') {
            echo '<div id="dd-bug-success" style="background:#d4edda;color:#155724;padding:15px;margin-bottom:20px;border:1px solid #c3e6cb;">
                    ✅ Bug report updated successfully.
                  </div>';

            echo "<script>
                if (window.history.replaceState) {
                    const url = new URL(window.location);
                    url.searchParams.delete('bug_edited');
                    window.history.replaceState({}, document.title, url.pathname);
                }
            </script>";
        }

        if (is_user_logged_in()) {
            // Handle edit mode
            if (isset($_GET['edit_bug']) && is_numeric($_GET['edit_bug'])) {
                $bug_id = intval($_GET['edit_bug']);
                $this->maybe_render_edit_form($bug_id);
            } else {
                $this->render_form();
            }
        } else {
            echo '<p>You must be logged in to report or edit a bug.</p>';
        }

        $this->render_bug_list();

        return ob_get_clean();
    }

    private function maybe_render_edit_form($bug_id) {
        $bug = get_post($bug_id);

        if (!$bug || $bug->post_type !== 'dd_bug') {
            echo '<p style="color:red; font-weight:bold;">Invalid bug report (wrong ID or type).</p>';
            return;
        }

        $current_user_id = get_current_user_id();
        $is_owner        = (int)$bug->post_author === $current_user_id;
        $is_fixed        = (bool) get_post_meta($bug_id, '_dd_bug_fixed', true);
        $can_edit        = current_user_can('edit_others_posts') || (!$is_fixed && $is_owner);

        if (!$can_edit) {
            echo '<p style="color:red; font-weight:bold;">You are not allowed to edit this bug report' 
                 . ($is_fixed ? ' — it has been marked as resolved.' : '.') . '</p>';
            return;
        }

        $title       = $bug->post_title;
        $description = $bug->post_content;
        $importance  = (int) get_post_meta($bug_id, '_dd_bug_importance', true);
        $terms       = get_the_terms($bug_id, 'dd_bug_category');
        $current_cat = $terms && !is_wp_error($terms) ? $terms[0]->term_id : '';

        $categories = get_terms([
            'taxonomy'   => 'dd_bug_category',
            'hide_empty' => false,
        ]);

        ?>
        <form method="post" enctype="multipart/form-data">
            <h3>Edit Bug Report</h3>
            <?php wp_nonce_field('dd_bug_edit', 'dd_bug_edit_nonce'); ?>
            <input type="hidden" name="dd_bug_id" value="<?php echo esc_attr($bug_id); ?>">

            <p>
                <input type="text" name="dd_bug_title" value="<?php echo esc_attr($title); ?>" placeholder="Bug Title" required style="width:100%;">
            </p>

            <p>
                <select name="dd_bug_category" required style="width:100%;">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected($current_cat, $cat->term_id); ?>>
                            <?php echo esc_html($cat->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <textarea name="dd_bug_description" placeholder="Describe the bug..." required rows="8" style="width:100%;"><?php echo esc_textarea($description); ?></textarea>
            </p>

            <p>
                Importance:
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <label>
                        <input type="radio" name="dd_bug_importance" value="<?php echo $i; ?>" <?php checked($importance, $i); ?> required>
                        <?php echo $i; ?>★
                    </label>
                <?php endfor; ?>
            </p>

            <p>
                <label>Replace attachment (optional – will replace existing file if uploaded)<br>
                    <input type="file" name="dd_bug_attachment" accept=".jpg,.jpeg,.png,.gif,.pdf,.txt,.log,.csv">
                </label>
                <br><small style="color:#000000;">Max 5 MB. Allowed: jpg, png, gif, pdf, txt, log, csv</small>
            </p>

            <!-- Honeypot -->
            <input type="text" name="website" style="display:none">

            <p>
                <button type="submit" name="dd_edit_bug">Update Bug Report</button>
                <a href="<?php echo esc_url(remove_query_arg(['edit_bug', 'bug_edited'])); ?>" style="margin-left:15px;">Cancel</a>
            </p>
        </form>

        <?php
        // Show current attachment if exists
        $attach_id = get_post_meta($bug_id, '_dd_bug_attachment_id', true);
        if ($attach_id) {
            $file_url  = wp_get_attachment_url($attach_id);
            $file_type = get_post_mime_type($attach_id);
            $is_image  = strpos($file_type, 'image/') === 0;
            ?>
            <div style="margin-top:20px; padding:15px; background:#f8f9fa; border:1px solid #dee2e6;">
                <strong>Current attachment:</strong><br>
                <?php if ($is_image): ?>
                    <?php echo wp_get_attachment_image($attach_id, 'medium'); ?><br>
                <?php endif; ?>
                <a href="<?php echo esc_url($file_url); ?>" target="_blank"><?php echo esc_html(get_the_title($attach_id)); ?></a>
            </div>
            <?php
        }
    }

    private function render_form() {
        $categories = get_terms([
            'taxonomy'   => 'dd_bug_category',
            'hide_empty' => false,
        ]);
        ?>

        <form method="post" enctype="multipart/form-data">
            <h3>Submit a Bug</h3>
            <?php wp_nonce_field('dd_bug_submit', 'dd_bug_nonce'); ?>

            <p>
                <input type="text" name="dd_bug_title" placeholder="Bug Title" required style="width:100%;">
            </p>

            <p>
                <select name="dd_bug_category" required style="width:100%;">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo esc_attr($cat->term_id); ?>">
                            <?php echo esc_html($cat->name); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <textarea name="dd_bug_description" placeholder="Describe the bug..." required rows="8" style="width:100%;"></textarea>
            </p>

            <p>
                Importance:
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <label>
                        <input type="radio" name="dd_bug_importance" value="<?php echo $i; ?>" required>
                        <?php echo $i; ?>★
                    </label>
                <?php endfor; ?>
            </p>

            <p>
                <label>Attach file (optional – screenshot, log, pdf, etc.)<br>
                    <input type="file" name="dd_bug_attachment" accept=".jpg,.jpeg,.png,.gif,.pdf,.txt,.log,.csv">
                </label>
                <br><small style="color:#000000;">Max 5 MB. Allowed: jpg, png, gif, pdf, txt, log, csv</small>
            </p>

            <!-- Honeypot -->
            <input type="text" name="website" style="display:none">

            <p>
                <button type="submit" name="dd_submit_bug">Submit Bug</button>
            </p>
        </form>

        <?php
    }

    public function handle_submission() {

        if (!isset($_POST['dd_submit_bug'])) return;
        if (!is_user_logged_in()) return;
        if (!wp_verify_nonce($_POST['dd_bug_nonce'], 'dd_bug_submit')) return;
        if (!empty($_POST['website'])) return;

        $title       = sanitize_text_field($_POST['dd_bug_title'] ?? '');
        $description = wp_kses_post($_POST['dd_bug_description'] ?? '');
        $importance  = intval($_POST['dd_bug_importance'] ?? 0);
        $category    = intval($_POST['dd_bug_category'] ?? 0);

        if (empty($title) || empty($description) || $importance < 1 || $importance > 5 || empty($category)) {
            return;
        }

        $post_id = wp_insert_post([
            'post_type'   => 'dd_bug',
            'post_title'  => $title,
            'post_content'=> $description,
            'post_status' => 'publish',
            'post_author' => get_current_user_id(),
        ]);

        if (is_wp_error($post_id) || !$post_id) return;

        wp_set_post_terms($post_id, [$category], 'dd_bug_category');
        update_post_meta($post_id, '_dd_bug_importance', $importance);

        $this->handle_attachment_upload($post_id);

        wp_redirect(add_query_arg('bug_submitted', '1', get_permalink($post_id)));
        exit;
    }

    public function handle_edit_submission() {
        if (!isset($_POST['dd_edit_bug'])) return;
        if (!is_user_logged_in()) return;
        if (!wp_verify_nonce($_POST['dd_bug_edit_nonce'], 'dd_bug_edit')) return;
        if (!empty($_POST['website'])) return;

        $bug_id      = intval($_POST['dd_bug_id'] ?? 0);
        $bug         = get_post($bug_id);

        if (!$bug || $bug->post_type !== 'dd_bug') return;

        $current_user_id = get_current_user_id();
        $is_owner        = (int)$bug->post_author === $current_user_id;
        $is_fixed        = (bool) get_post_meta($bug_id, '_dd_bug_fixed', true);
        $can_edit        = current_user_can('edit_others_posts') || (!$is_fixed && $is_owner);

        if (!$can_edit) return;

        $title       = sanitize_text_field($_POST['dd_bug_title'] ?? '');
        $description = wp_kses_post($_POST['dd_bug_description'] ?? '');
        $importance  = intval($_POST['dd_bug_importance'] ?? 0);
        $category    = intval($_POST['dd_bug_category'] ?? 0);

        if (empty($title) || empty($description) || $importance < 1 || $importance > 5 || empty($category)) {
            return;
        }

        wp_update_post([
            'ID'           => $bug_id,
            'post_title'   => $title,
            'post_content' => $description,
        ]);

        wp_set_post_terms($bug_id, [$category], 'dd_bug_category');
        update_post_meta($bug_id, '_dd_bug_importance', $importance);

        // Handle new attachment (replaces old one)
        if (!empty($_FILES['dd_bug_attachment']['name']) && $_FILES['dd_bug_attachment']['error'] === UPLOAD_ERR_OK) {
            $this->handle_attachment_upload($bug_id, true); // true = replacing
        }

        $tracker_url = $this->get_tracker_page_url();
        wp_redirect(add_query_arg('bug_edited', '1', $tracker_url));
        exit;
    }

    private function handle_attachment_upload($post_id, $is_replace = false) {
        if (empty($_FILES['dd_bug_attachment']['name']) || $_FILES['dd_bug_attachment']['error'] !== UPLOAD_ERR_OK) {
            return;
        }

        $file = $_FILES['dd_bug_attachment'];

        if ($file['size'] > 5 * 1024 * 1024) return;

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $allowed_mimes = [
            'jpg|jpeg' => 'image/jpeg',
            'png'      => 'image/png',
            'gif'      => 'image/gif',
            'pdf'      => 'application/pdf',
            'txt'      => 'text/plain',
            'log'      => 'text/plain',
            'csv'      => 'text/csv',
        ];

        $overrides = [
            'test_form' => false,
            'mimes'     => $allowed_mimes,
        ];

        $movefile = wp_handle_upload($file, $overrides);

        if ($movefile && !isset($movefile['error'])) {
            $attachment = [
                'post_mime_type' => $movefile['type'],
                'post_title'     => sanitize_file_name($file['name']),
                'post_content'   => '',
                'post_status'    => 'inherit',
                'post_author'    => get_current_user_id(),
            ];

            $attach_id = wp_insert_attachment($attachment, $movefile['file'], $post_id);

            if (!is_wp_error($attach_id)) {
                $attach_data = wp_generate_attachment_metadata($attach_id, $movefile['file']);
                wp_update_attachment_metadata($attach_id, $attach_data);

                update_post_meta($post_id, '_dd_bug_attachment_id', $attach_id);

                if (strpos($movefile['type'], 'image/') === 0) {
                    set_post_thumbnail($post_id, $attach_id);
                }
            }
        }
    }

    private function render_bug_list() {
        $categories = get_terms([
            'taxonomy'   => 'dd_bug_category',
            'hide_empty' => false,
        ]);

        $tracker_url = $this->get_tracker_page_url();

        foreach ($categories as $category) {

            echo '<h2 style="margin-top:40px;border-bottom:2px solid #ccc;padding-bottom:5px;">'
                 . esc_html($category->name) .
                 '</h2>';

            $query = new WP_Query([
                'post_type'      => 'dd_bug',
                'posts_per_page' => 10,
                'tax_query'      => [
                    [
                        'taxonomy' => 'dd_bug_category',
                        'field'    => 'term_id',
                        'terms'    => $category->term_id,
                    ]
                ],
            ]);

            if ($query->have_posts()) {

                echo '<table style="width:100%;border-collapse:collapse;margin-bottom:20px;">';
                echo '<tr style="background:#f1f1f1;">
                        <th style="padding:8px;text-align:left;">Title</th>
                        <th style="padding:8px;">Importance</th>
                        <th style="padding:8px;">Status</th>
                        <th style="padding:8px;">Date</th>
                        <th style="padding:8px;">Actions</th>
                      </tr>';

                while ($query->have_posts()) {
                    $query->the_post();

                    $bug_id     = get_the_ID();
                    $importance = (int) get_post_meta($bug_id, '_dd_bug_importance', true);
                    $fixed      = (bool) get_post_meta($bug_id, '_dd_bug_fixed', true);
                    $is_owner   = get_the_author_meta('ID') == get_current_user_id();
                    $can_edit   = current_user_can('edit_others_posts') || (!$fixed && $is_owner);

                    $actions = '';
                    if (is_user_logged_in() && $can_edit) {
                        $edit_url = add_query_arg('edit_bug', $bug_id, $tracker_url);
                        $actions  = '<a href="' . esc_url($edit_url) . '">Edit</a>';
                    }

                    echo '<tr style="border-bottom:1px solid #ddd;">';
                    echo '<td style="padding:8px;">
                            <a href="' . esc_url(get_permalink()) . '" style="font-weight:bold;">
                                ' . esc_html(get_the_title()) . '
                            </a>
                            <div style="color:#000000;font-size:13px;margin-top:5px;">
                                ' . esc_html(wp_trim_words(get_the_content(), 20)) . '
                            </div>
                          </td>';
                    echo '<td style="padding:8px;text-align:center;">' . str_repeat('★', $importance) . '</td>';
                    echo '<td style="padding:8px;text-align:center;">'
                         . ($fixed ? '<span style="color:green;">Fixed</span>' : '<span style="color:red;">Open</span>')
                         . '</td>';
                    echo '<td style="padding:8px;text-align:center;">' . get_the_date() . '</td>';
                    echo '<td style="padding:8px;text-align:center;">' . $actions . '</td>';
                    echo '</tr>';
                }

                echo '</table>';

                wp_reset_postdata();

            } else {
                echo '<p style="color:#000000;">No bugs reported in this category.</p>';
            }
        }
    }

    private function get_tracker_page_url() {
        // IMPORTANT: Change 'dock-bug' to match your actual page slug if it's different
        // You can find it in WP Admin → Pages → the page with the shortcode
        $page = get_page_by_path('dock-bug');
        if ($page) {
            return get_permalink($page->ID);
        }
        // Fallback
        return home_url();
    }
}
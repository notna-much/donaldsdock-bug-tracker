<?php
/**
 * Single Bug View – DonaldsDock Bug Tracker
 */

if (!defined('ABSPATH')) {
    exit;
}

get_header(); ?>

<div class="dd-bug-single" style="max-width:900px; margin:40px auto; padding:0 20px;">

    <?php if (have_posts()) : while (have_posts()) : the_post();

        $importance   = (int) get_post_meta(get_the_ID(), '_dd_bug_importance', true);
        $fixed        = (bool) get_post_meta(get_the_ID(), '_dd_bug_fixed', true);
        $admin_note   = get_post_meta(get_the_ID(), '_dd_bug_admin_note', true);
        $attach_id    = get_post_meta(get_the_ID(), '_dd_bug_attachment_id', true);
        $categories   = get_the_terms(get_the_ID(), 'dd_bug_category');

        $current_user_id = get_current_user_id();
        $is_owner        = (int) get_the_author_meta('ID') === $current_user_id;
        $can_edit        = current_user_can('edit_others_posts') || (!$fixed && $is_owner);

        ?>
        <article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>

            <h1 style="margin-bottom:0.4em;"><?php the_title(); ?></h1>

            <div class="bug-meta" style="margin:1.2em 0 2em; color:#555; font-size:0.95em; line-height:1.6;">
                <strong>Category:</strong> 
                <?php
                if ($categories && !is_wp_error($categories)) {
                    $cat_names = wp_list_pluck($categories, 'name');
                    echo esc_html(implode(', ', $cat_names));
                } else {
                    echo '—';
                }
                ?><br>

                <strong>Importance:</strong> <?php echo str_repeat('★', $importance); ?><br>

                <strong>Status:</strong> 
                <?php echo $fixed ? '<span style="color:#28a745;font-weight:bold;">Fixed</span>' : '<span style="color:#dc3545;font-weight:bold;">Open</span>'; ?><br>

                <strong>Reported:</strong> <?php echo get_the_date(); ?> by <?php the_author(); ?>
            </div>

            <div class="bug-description" style="margin-bottom:3em; line-height:1.7;">
                <h3 style="margin-top:0;">Description</h3>
                <?php the_content(); ?>
            </div>

            <?php if ($attach_id) :
                $file_url  = wp_get_attachment_url($attach_id);
                $file_type = get_post_mime_type($attach_id);
                $is_image  = strpos($file_type, 'image/') === 0;

                ?>
                <div class="bug-attachment" style="margin:2.5em 0; padding:1.2em; background:#f8f9fa; border:1px solid #dee2e6; border-radius:6px;">
                    <h3 style="margin:0 0 1em;">Attached File</h3>

                    <?php if ($is_image) : ?>
                        <?php echo wp_get_attachment_image($attach_id, 'large', false, [
                            'style' => 'max-width:100%; height:auto; border-radius:4px; border:1px solid #ddd;'
                        ]); ?>
                        <p style="margin-top:1em;">
                            <a href="<?php echo esc_url($file_url); ?>" target="_blank">View full size</a>
                        </p>
                    <?php else : ?>
                        <p><strong>File:</strong> <?php echo esc_html(get_the_title($attach_id)); ?></p>
                        <p>
                            <a href="<?php echo esc_url($file_url); ?>" class="button" download>Download File</a>
                        </p>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($fixed) : ?>
                <div class="bug-resolution" style="margin-top:3em; padding:1.4em; background:#e8f5e9; border-left:5px solid #28a745; border-radius:4px;">
                    <h3 style="margin:0 0 1em; color:#1b5e20;">Resolution Notes</h3>
                    <?php
                    if (!empty($admin_note)) {
                        echo wpautop(wp_kses_post($admin_note));
                    } else {
                        echo '<p style="color:#555; font-style:italic;">Marked as fixed — no detailed notes provided yet.</p>';
                    }
                    ?>
                </div>
            <?php endif; ?>

            <?php if ($can_edit) : ?>
                <p style="margin-top:2em; font-weight:bold;">
                    <?php
                    $tracker_url = home_url('/dock-bug/');  // ← change if your slug is different
                    $edit_link   = add_query_arg('edit_bug', get_the_ID(), $tracker_url);
                    ?>
                    <a href="<?php echo esc_url($edit_link); ?>" class="button">Edit this bug report</a>
                </p>
            <?php elseif ($fixed) : ?>
                <p style="margin-top:2em; color:#555; font-style:italic;">
                    This bug is resolved — only admins can edit it now.
                </p>
            <?php endif; ?>

        </article>
        <?php

    endwhile; else : ?>
        <p><?php esc_html_e('Bug not found.', 'donaldsdock-bug-tracker'); ?></p>
    <?php endif; ?>

</div>

<?php get_footer(); ?>
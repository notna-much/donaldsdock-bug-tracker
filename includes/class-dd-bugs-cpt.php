<?php
if (!defined('ABSPATH')) {
    exit;
}

class DD_Bugs_CPT {

    public function __construct() {
        add_action('init', [$this, 'register_cpt']);
        add_action('init', [$this, 'register_taxonomy']);
    }

    public function register_cpt() {

    register_post_type('dd_bug', [
        'labels' => [
            'name' => 'Dock Bugs',
            'singular_name' => 'Bug',
        ],
        'public' => true, 
        'has_archive' => false,
        'rewrite' => ['slug' => 'dock-bug'],
        'menu_position' => 25,
        'menu_icon' => 'dashicons-warning',
        'supports' => ['title', 'editor', 'author'],
    ]);
}

    public function register_taxonomy() {

        register_taxonomy('dd_bug_category', 'dd_bug', [
            'label' => 'Bug Categories',
            'hierarchical' => true,
            'show_ui' => true,
        ]);
    }
}
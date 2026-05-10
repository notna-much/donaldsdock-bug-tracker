<?php
if (!defined('ABSPATH')) {
    exit;
}

class DD_Bugs_Security {

    public function __construct() {
        add_filter('pre_insert_post_data', [$this, 'block_external_links'], 10, 2);
    }

    public function block_external_links($data, $postarr) {

        if ($data['post_type'] !== 'dd_bug') return $data;

        if (preg_match_all('/https?:\/\/[^\s"]+/', $data['post_content'], $matches)) {

            foreach ($matches[0] as $url) {
                if (strpos($url, 'donaldsdock.com') === false) {
                    $data['post_content'] = str_replace($url, '', $data['post_content']);
                }
            }
        }

        return $data;
    }
}
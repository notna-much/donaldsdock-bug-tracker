<?php
/**
 * Plugin Name: DonaldsDock Bug Tracker
 * Description: Lightweight frontend bug tracker for DonaldsDock.
 * Version: 1.0
 * Author: Site Council
 */

if (!defined('ABSPATH')) {
    exit;
}

define('DD_BUGS_PATH', plugin_dir_path(__FILE__));
define('DD_BUGS_URL', plugin_dir_url(__FILE__));

require_once DD_BUGS_PATH . 'includes/class-dd-bugs-cpt.php';
require_once DD_BUGS_PATH . 'includes/class-dd-bugs-frontend.php';
require_once DD_BUGS_PATH . 'includes/class-dd-bugs-admin.php';
require_once DD_BUGS_PATH . 'includes/class-dd-bugs-security.php';

class DD_Bug_Tracker {

    public function __construct() {
        new DD_Bugs_CPT();
        new DD_Bugs_Frontend();
        new DD_Bugs_Admin();
        new DD_Bugs_Security();
    }
}

new DD_Bug_Tracker();
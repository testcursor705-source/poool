<?php
/**
 * Uninstall script for Pool Sessions (Jalali)
 * 
 * This file is executed when the plugin is deleted from WordPress admin
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Delete all pool session posts
$sessions = get_posts([
    'post_type' => 'pool_session',
    'numberposts' => -1,
    'post_status' => 'any'
]);

foreach ($sessions as $session) {
    wp_delete_post($session->ID, true);
}

// Delete all transients
global $wpdb;
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_psj_%'"
);
$wpdb->query(
    "DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_timeout_psj_%'"
);

// Delete plugin options
delete_option('psj_version');

// Remove uploads directory
$upload_dir = wp_upload_dir();
$psj_dir = $upload_dir['basedir'] . '/pool-sessions-jalali/';

if (is_dir($psj_dir)) {
    require_once(ABSPATH . 'wp-admin/includes/class-wp-filesystem-base.php');
    require_once(ABSPATH . 'wp-admin/includes/class-wp-filesystem-direct.php');
    
    $filesystem = new WP_Filesystem_Direct(null);
    $filesystem->rmdir($psj_dir, true);
}

// Flush rewrite rules
flush_rewrite_rules();

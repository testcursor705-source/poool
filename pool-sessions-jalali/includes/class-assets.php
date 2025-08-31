<?php
namespace PoolSessionsJalali;

class Assets {
    public function __construct() {
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }
    
    public function enqueue_frontend_assets() {
        wp_enqueue_script('psj-frontend', PSJ_PLUGIN_URL . 'assets/js/frontend.js', ['jquery'], PSJ_VERSION, true);
        wp_enqueue_style('psj-frontend', PSJ_PLUGIN_URL . 'assets/css/frontend.css', [], PSJ_VERSION);
        
        wp_localize_script('psj-frontend', 'psjFrontend', [
            'restUrl' => rest_url('pool/v1/'),
            'nonce' => wp_create_nonce('wp_rest')
        ]);
    }
    
    public function enqueue_admin_assets($hook) {
        if ($hook !== 'toplevel_page_pool-sessions') {
            return;
        }
        
        wp_enqueue_script('psj-admin', PSJ_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], PSJ_VERSION, true);
        wp_enqueue_style('psj-admin', PSJ_PLUGIN_URL . 'assets/css/admin.css', [], PSJ_VERSION);
    }
}

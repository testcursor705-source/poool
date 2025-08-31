<?php
/**
 * Plugin Name: Pool Sessions (Jalali)
 * Plugin URI: https://github.com/hoseinmos/pool-sessions-jalali
 * Description: مدیریت سانس‌های استخر با تقویم شمسی - پنل ادمین ساده و فرانت‌اند مینیمال
 * Version: 1.0.0
 * Author: hoseinmos
 * Author URI: https://github.com/hoseinmos
 * Text Domain: pool-sessions-jalali
 * Domain Path: /languages
 * Requires at least: 6.0
 * Tested up to: 6.4
 * Requires PHP: 8.0
 * License: MIT
 * License URI: https://opensource.org/licenses/MIT
 * Network: false
 *
 * @package PoolSessionsJalali
 * @author hoseinmos
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Plugin constants
define('PSJ_VERSION', '1.0.0');
define('PSJ_PLUGIN_FILE', __FILE__);
define('PSJ_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('PSJ_PLUGIN_URL', plugin_dir_url(__FILE__));
define('PSJ_PLUGIN_BASENAME', plugin_basename(__FILE__));

// Autoloader
spl_autoload_register(function ($class) {
    $prefix = 'PoolSessionsJalali\\';
    $base_dir = PSJ_PLUGIN_DIR . 'includes/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relative_class = substr($class, $len);
    $file = $base_dir . 'class-' . str_replace('\\', '/', strtolower(str_replace('_', '-', $relative_class))) . '.php';

    if (file_exists($file)) {
        require $file;
    }
});

// Main plugin class
class PoolSessionsJalali {
    
    private static $instance = null;
    
    public static function get_instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    private function __construct() {
        $this->init_hooks();
    }
    
    private function init_hooks() {
        add_action('plugins_loaded', [$this, 'load_textdomain']);
        add_action('init', [$this, 'init_plugin']);
        register_activation_hook(PSJ_PLUGIN_FILE, [$this, 'activate']);
        register_deactivation_hook(PSJ_PLUGIN_FILE, [$this, 'deactivate']);
    }
    
    public function load_textdomain() {
        load_plugin_textdomain(
            'pool-sessions-jalali',
            false,
            dirname(PSJ_PLUGIN_BASENAME) . '/languages'
        );
    }
    
    public function init_plugin() {
        // Initialize components
        new \PoolSessionsJalali\PostType();
        new \PoolSessionsJalali\RestAPI();
        new \PoolSessionsJalali\AdminPage();
        new \PoolSessionsJalali\Assets();
        
        // Add shortcode
        add_shortcode('pool_calendar', [$this, 'calendar_shortcode']);
    }
    
    public function activate() {
        // Flush rewrite rules
        flush_rewrite_rules();
        
        // Create uploads directory and copy sample files
        $this->setup_sample_files();
        
        // Set default options
        add_option('psj_version', PSJ_VERSION);
    }
    
    public function deactivate() {
        flush_rewrite_rules();
    }
    
    private function setup_sample_files() {
        $upload_dir = wp_upload_dir();
        $psj_dir = $upload_dir['basedir'] . '/pool-sessions-jalali/';
        
        // Create directory if it doesn't exist
        if (!file_exists($psj_dir)) {
            wp_mkdir_p($psj_dir);
        }
        
        // Copy sample files
        $sample_files = [
            'pool-sessions-sample.csv',
            'pool-sessions-sample.xlsx',
            'pool-sessions-sample.ics'
        ];
        
        foreach ($sample_files as $file) {
            $source = PSJ_PLUGIN_DIR . 'assets/samples/' . $file;
            $destination = $psj_dir . $file;
            
            if (file_exists($source) && !file_exists($destination)) {
                copy($source, $destination);
            }
        }
    }
    
    public function calendar_shortcode($atts) {
        $atts = shortcode_atts([
            'gender' => 'all',
            'service' => '*',
            'initial_year' => '',
            'initial_month' => ''
        ], $atts, 'pool_calendar');
        
        // Enqueue frontend assets
        wp_enqueue_script('psj-frontend');
        wp_enqueue_style('psj-frontend');
        
        ob_start();
        ?>
        <div id="psj-calendar" class="psj-calendar" 
             data-gender="<?php echo esc_attr($atts['gender']); ?>"
             data-service="<?php echo esc_attr($atts['service']); ?>"
             data-year="<?php echo esc_attr($atts['initial_year']); ?>"
             data-month="<?php echo esc_attr($atts['initial_month']); ?>">
            <div class="psj-controls">
                <div class="psj-gender-toggle">
                    <button class="psj-toggle-btn" data-gender="all">همه</button>
                    <button class="psj-toggle-btn" data-gender="male">آقایان</button>
                    <button class="psj-toggle-btn" data-gender="female">بانوان</button>
                </div>
                <select class="psj-service-select">
                    <option value="*">همه سرویس‌ها</option>
                </select>
                <div class="psj-date-picker">
                    <select class="psj-year-select"></select>
                    <select class="psj-month-select"></select>
                </div>
            </div>
            <div class="psj-calendar-container"></div>
        </div>
        <?php
        return ob_get_clean();
    }
}

// Initialize plugin
PoolSessionsJalali::get_instance();

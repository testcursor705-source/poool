<?php
namespace PoolSessionsJalali;

class RestAPI {
    public function __construct() {
        add_action('rest_api_init', [$this, 'register_routes']);
    }
    
    public function register_routes() {
        register_rest_route('pool/v1', '/sessions', [
            'methods' => 'GET',
            'callback' => [$this, 'get_sessions'],
            'permission_callback' => '__return_true'
        ]);
        
        register_rest_route('pool/v1', '/services', [
            'methods' => 'GET',
            'callback' => [$this, 'get_services'],
            'permission_callback' => '__return_true'
        ]);
        
        register_rest_route('pool/v1', '/day/(?P<date>[0-9-]+)', [
            'methods' => 'POST',
            'callback' => [$this, 'save_day_sessions'],
            'permission_callback' => [$this, 'check_admin_permission']
        ]);
    }
    
    public function get_sessions($request) {
        $year = $request->get_param('year');
        $month = $request->get_param('month');
        $gender = $request->get_param('gender');
        $service = $request->get_param('service');
        
        // Check cache first
        $cache_key = "psj_{$year}_{$month}_{$gender}_{$service}";
        $cached = get_transient($cache_key);
        if ($cached !== false) {
            return $cached;
        }
        
        // Convert Jalali to Gregorian for date range
        $jalali = new \PoolSessionsJalali\Jalali();
        $start_date = $jalali->jalali_to_gregorian($year, $month, 1);
        $end_date = $jalali->jalali_to_gregorian($year, $month, $jalali->jalali_month_length($year, $month));
        
        $start_iso = sprintf('%04d-%02d-%02d', $start_date[0], $start_date[1], $start_date[2]);
        $end_iso = sprintf('%04d-%02d-%02d', $end_date[0], $end_date[1], $end_date[2]);
        
        $args = [
            'post_type' => 'pool_session',
            'post_status' => 'publish',
            'meta_query' => [
                [
                    'key' => 'start_datetime',
                    'value' => [$start_iso . ' 00:00:00', $end_iso . ' 23:59:59'],
                    'compare' => 'BETWEEN',
                    'type' => 'DATETIME'
                ]
            ],
            'posts_per_page' => -1
        ];
        
        if ($gender !== 'all') {
            $args['meta_query'][] = [
                'key' => 'gender',
                'value' => $gender,
                'compare' => '='
            ];
        }
        
        if ($service !== '*') {
            $args['meta_query'][] = [
                'key' => 'service',
                'value' => $service,
                'compare' => '='
            ];
        }
        
        $query = new \WP_Query($args);
        $sessions = [];
        
        if ($query->have_posts()) {
            while ($query->have_posts()) {
                $query->the_post();
                $sessions[] = [
                    'id' => get_the_ID(),
                    'service' => get_post_meta(get_the_ID(), 'service', true),
                    'gender' => get_post_meta(get_the_ID(), 'gender', true),
                    'start' => get_post_meta(get_the_ID(), 'start_datetime', true),
                    'end' => get_post_meta(get_the_ID(), 'end_datetime', true),
                    'note' => get_post_meta(get_the_ID(), 'note', true),
                    'capacity' => get_post_meta(get_the_ID(), 'capacity', true)
                ];
            }
        }
        
        wp_reset_postdata();
        
        // Cache for 1 hour
        set_transient($cache_key, $sessions, HOUR_IN_SECONDS);
        
        return $sessions;
    }
    
    public function get_services($request) {
        global $wpdb;
        
        $services = $wpdb->get_col(
            "SELECT DISTINCT meta_value FROM {$wpdb->postmeta} 
             WHERE meta_key = 'service' AND meta_value != ''"
        );
        
        $result = [];
        foreach ($services as $service) {
            $result[] = [
                'slug' => sanitize_title($service),
                'name' => $service,
                'color' => $this->get_service_color($service)
            ];
        }
        
        return $result;
    }
    
    public function save_day_sessions($request) {
        $date = $request->get_param('date');
        $sessions = $request->get_param('sessions');
        
        if (!is_array($sessions)) {
            return new \WP_Error('invalid_sessions', 'Invalid sessions data', ['status' => 400]);
        }
        
        // Clear cache for this month
        $date_parts = explode('-', $date);
        $this->clear_month_cache($date_parts[0], $date_parts[1]);
        
        $saved_sessions = [];
        
        foreach ($sessions as $session) {
            $post_data = [
                'post_title' => $session['service'] . ' - ' . $session['gender'],
                'post_type' => 'pool_session',
                'post_status' => 'publish'
            ];
            
            $post_id = wp_insert_post($post_data);
            
            if (!is_wp_error($post_id)) {
                update_post_meta($post_id, 'gender', sanitize_text_field($session['gender']));
                update_post_meta($post_id, 'service', sanitize_text_field($session['service']));
                update_post_meta($post_id, 'start_datetime', sanitize_text_field($session['start']));
                update_post_meta($post_id, 'end_datetime', sanitize_text_field($session['end']));
                update_post_meta($post_id, 'note', sanitize_textarea_field($session['note']));
                update_post_meta($post_id, 'capacity', intval($session['capacity']));
                
                $saved_sessions[] = $post_id;
            }
        }
        
        return [
            'success' => true,
            'saved_count' => count($saved_sessions),
            'session_ids' => $saved_sessions
        ];
    }
    
    private function get_service_color($service) {
        $colors = [
            'pool' => '#007cba',
            'massage' => '#d63638',
            'aqua_yoga' => '#00a32a'
        ];
        
        return isset($colors[$service]) ? $colors[$service] : '#666666';
    }
    
    private function clear_month_cache($year, $month) {
        $genders = ['all', 'male', 'female'];
        $services = ['*'];
        
        foreach ($genders as $gender) {
            foreach ($services as $service) {
                delete_transient("psj_{$year}_{$month}_{$gender}_{$service}");
            }
        }
    }
    
    public function check_admin_permission() {
        return current_user_can('manage_options');
    }
}

<?php
namespace PoolSessionsJalali;

class PostType {
    public function __construct() {
        add_action('init', [$this, 'register_post_type']);
        add_action('init', [$this, 'register_meta']);
        add_action('add_meta_boxes', [$this, 'add_meta_boxes']);
        add_action('save_post', [$this, 'save_meta']);
    }
    
    public function register_post_type() {
        register_post_type('pool_session', [
            'labels' => [
                'name' => 'سانس‌های استخر',
                'singular_name' => 'سانس استخر',
                'add_new' => 'افزودن سانس جدید',
                'add_new_item' => 'افزودن سانس جدید',
                'edit_item' => 'ویرایش سانس',
                'new_item' => 'سانس جدید',
                'view_item' => 'مشاهده سانس',
                'search_items' => 'جستجوی سانس‌ها',
                'not_found' => 'سانسی یافت نشد',
                'not_found_in_trash' => 'سانسی در سطل زباله یافت نشد'
            ],
            'public' => false,
            'show_ui' => true,
            'show_in_menu' => true,
            'supports' => ['title'],
            'capability_type' => 'post',
            'hierarchical' => false,
            'rewrite' => false,
            'query_var' => false
        ]);
    }
    
    public function register_meta() {
        register_post_meta('pool_session', 'gender', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('pool_session', 'service', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('pool_session', 'start_datetime', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('pool_session', 'end_datetime', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_text_field'
        ]);
        
        register_post_meta('pool_session', 'note', [
            'type' => 'string',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'sanitize_textarea_field'
        ]);
        
        register_post_meta('pool_session', 'capacity', [
            'type' => 'integer',
            'single' => true,
            'show_in_rest' => true,
            'sanitize_callback' => 'intval'
        ]);
    }
    
    public function add_meta_boxes() {
        add_meta_box(
            'pool_session_details',
            'جزئیات سانس',
            [$this, 'meta_box_callback'],
            'pool_session',
            'normal',
            'high'
        );
    }
    
    public function meta_box_callback($post) {
        wp_nonce_field('pool_session_meta', 'pool_session_nonce');
        
        $gender = get_post_meta($post->ID, 'gender', true);
        $service = get_post_meta($post->ID, 'service', true);
        $start_datetime = get_post_meta($post->ID, 'start_datetime', true);
        $end_datetime = get_post_meta($post->ID, 'end_datetime', true);
        $note = get_post_meta($post->ID, 'note', true);
        $capacity = get_post_meta($post->ID, 'capacity', true);
        ?>
        <table class="form-table">
            <tr>
                <th><label for="gender">جنسیت</label></th>
                <td>
                    <select name="gender" id="gender">
                        <option value="male" <?php selected($gender, 'male'); ?>>آقایان</option>
                        <option value="female" <?php selected($gender, 'female'); ?>>بانوان</option>
                        <option value="all" <?php selected($gender, 'all'); ?>>همه</option>
                    </select>
                </td>
            </tr>
            <tr>
                <th><label for="service">سرویس</label></th>
                <td><input type="text" name="service" id="service" value="<?php echo esc_attr($service); ?>" class="regular-text" /></td>
            </tr>
            <tr>
                <th><label for="start_datetime">زمان شروع</label></th>
                <td><input type="datetime-local" name="start_datetime" id="start_datetime" value="<?php echo esc_attr($start_datetime); ?>" /></td>
            </tr>
            <tr>
                <th><label for="end_datetime">زمان پایان</label></th>
                <td><input type="datetime-local" name="end_datetime" id="end_datetime" value="<?php echo esc_attr($end_datetime); ?>" /></td>
            </tr>
            <tr>
                <th><label for="note">یادداشت</label></th>
                <td><textarea name="note" id="note" rows="3" class="large-text"><?php echo esc_textarea($note); ?></textarea></td>
            </tr>
            <tr>
                <th><label for="capacity">ظرفیت</label></th>
                <td><input type="number" name="capacity" id="capacity" value="<?php echo esc_attr($capacity); ?>" min="1" /></td>
            </tr>
        </table>
        <?php
    }
    
    public function save_meta($post_id) {
        if (!isset($_POST['pool_session_nonce']) || !wp_verify_nonce($_POST['pool_session_nonce'], 'pool_session_meta')) {
            return;
        }
        
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        $fields = ['gender', 'service', 'start_datetime', 'end_datetime', 'note', 'capacity'];
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = $_POST[$field];
                if ($field === 'capacity') {
                    $value = intval($value);
                }
                update_post_meta($post_id, $field, $value);
            }
        }
    }
}

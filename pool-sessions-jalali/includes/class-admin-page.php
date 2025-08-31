<?php
namespace PoolSessionsJalali;

class AdminPage {
    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
    }
    
    public function add_admin_menu() {
        add_menu_page(
            'سانس‌های استخر',
            'سانس‌های استخر',
            'manage_options',
            'pool-sessions',
            [$this, 'admin_page_callback'],
            'dashicons-calendar-alt',
            30
        );
    }
    
    public function enqueue_admin_assets($hook) {
        if ($hook !== 'toplevel_page_pool-sessions') {
            return;
        }
        
        wp_enqueue_script('psj-admin', PSJ_PLUGIN_URL . 'assets/js/admin.js', ['jquery'], PSJ_VERSION, true);
        wp_enqueue_style('psj-admin', PSJ_PLUGIN_URL . 'assets/css/admin.css', [], PSJ_VERSION);
        
        wp_localize_script('psj-admin', 'psjAdmin', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('psj_admin_nonce'),
            'restUrl' => rest_url('pool/v1/'),
            'currentUser' => wp_get_current_user()->user_login
        ]);
    }
    
    public function admin_page_callback() {
        $jalali = new Jalali();
        $current_date = $jalali->get_current_jalali();
        $current_year = $current_date[0];
        $current_month = $current_date[1];
        ?>
        <div class="wrap">
            <h1>سانس‌های استخر</h1>
            
            <div class="psj-admin-controls">
                <div class="psj-date-picker">
                    <label>ماه:</label>
                    <select id="psj-month" class="psj-select">
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?php echo $m; ?>" <?php selected($m, $current_month); ?>>
                                <?php echo $this->get_month_name($m); ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                    
                    <label>سال:</label>
                    <select id="psj-year" class="psj-select">
                        <?php for ($y = $current_year - 2; $y <= $current_year + 2; $y++): ?>
                            <option value="<?php echo $y; ?>" <?php selected($y, $current_year); ?>>
                                <?php echo $y; ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <div class="psj-filters">
                    <label>جنسیت:</label>
                    <select id="psj-gender" class="psj-select">
                        <option value="all">همه</option>
                        <option value="male">آقایان</option>
                        <option value="female">بانوان</option>
                    </select>
                    
                    <label>سرویس:</label>
                    <select id="psj-service" class="psj-select">
                        <option value="*">همه سرویس‌ها</option>
                    </select>
                </div>
            </div>
            
            <div id="psj-calendar-admin" class="psj-calendar-admin"></div>
            
            <div class="psj-import-section">
                <h3>نمونه فایل‌ها و ایمپورت</h3>
                <div class="psj-sample-files">
                    <h4>دانلود نمونه فایل‌ها:</h4>
                    <p>
                        <a href="<?php echo $this->get_sample_file_url('csv'); ?>" class="button">CSV نمونه</a>
                        <a href="<?php echo $this->get_sample_file_url('xlsx'); ?>" class="button">XLSX نمونه</a>
                        <a href="<?php echo $this->get_sample_file_url('ics'); ?>" class="button">ICS نمونه</a>
                    </p>
                </div>
                
                <div class="psj-import-form">
                    <h4>ایمپورت فایل:</h4>
                    <form id="psj-import-form" enctype="multipart/form-data">
                        <input type="file" name="import_file" accept=".csv,.xlsx,.ics" required />
                        <button type="submit" class="button button-primary">ایمپورت</button>
                    </form>
                    <div id="psj-import-preview"></div>
                </div>
            </div>
        </div>
        
        <!-- Modal for editing sessions -->
        <div id="psj-session-modal" class="psj-modal" style="display: none;">
            <div class="psj-modal-content">
                <span class="psj-modal-close">&times;</span>
                <h3>مدیریت سانس‌های روز <span id="psj-modal-date"></span></h3>
                
                <div id="psj-sessions-list"></div>
                
                <form id="psj-add-session-form">
                    <h4>افزودن سانس جدید:</h4>
                    <table class="form-table">
                        <tr>
                            <th>زمان شروع:</th>
                            <td><input type="time" name="start_time" required /></td>
                        </tr>
                        <tr>
                            <th>زمان پایان:</th>
                            <td><input type="time" name="end_time" required /></td>
                        </tr>
                        <tr>
                            <th>جنسیت:</th>
                            <td>
                                <select name="gender" required>
                                    <option value="male">آقایان</option>
                                    <option value="female">بانوان</option>
                                    <option value="all">همه</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <th>سرویس:</th>
                            <td><input type="text" name="service" required /></td>
                        </tr>
                        <tr>
                            <th>یادداشت:</th>
                            <td><textarea name="note" rows="2"></textarea></td>
                        </tr>
                        <tr>
                            <th>ظرفیت:</th>
                            <td><input type="number" name="capacity" min="1" /></td>
                        </tr>
                    </table>
                    <button type="submit" class="button button-primary">افزودن سانس</button>
                </form>
            </div>
        </div>
        <?php
    }
    
    private function get_month_name($month) {
        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
            4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
            10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
        ];
        return $months[$month] ?? $month;
    }
    
    private function get_sample_file_url($type) {
        $upload_dir = wp_upload_dir();
        $file_path = $upload_dir['baseurl'] . '/pool-sessions-jalali/pool-sessions-sample.' . $type;
        
        if (file_exists($upload_dir['basedir'] . '/pool-sessions-jalali/pool-sessions-sample.' . $type)) {
            return $file_path;
        }
        
        return PSJ_PLUGIN_URL . 'assets/samples/pool-sessions-sample.' . $type;
    }
}

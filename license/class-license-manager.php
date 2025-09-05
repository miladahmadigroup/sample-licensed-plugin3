<?php
/**
 * کلاس مدیریت لایسنس - نسخه جدول مشترک
 */

if (!defined('ABSPATH')) {
    exit;
}

class SLP_License_Manager {
    
    private static $instance = null;
    private $api;
    
    /**
     * Singleton
     */
    public static function get_instance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Constructor
     */
    private function __construct() {
        $this->api = new SLP_License_API();
        $this->init_hooks();
    }
    
    /**
     * راه‌اندازی hooks
     */
    private function init_hooks() {
        // چک لایسنس در هر بارگذاری صفحه ادمین
        add_action('admin_init', array($this, 'check_license_status'));
        
        // نمایش پیام‌های لایسنس
        add_action('admin_notices', array($this, 'show_license_notices'));
        
        // AJAX handlers
        add_action('wp_ajax_slp_activate_license', array($this, 'ajax_activate_license'));
        add_action('wp_ajax_slp_deactivate_license', array($this, 'ajax_deactivate_license'));
        add_action('wp_ajax_slp_check_license', array($this, 'ajax_check_license'));
    }
    
    /**
     * بررسی وضعیت لایسنس
     */
    public function check_license_status() {
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        
        // هر 12 ساعت یکبار چک کن
        $last_check = get_transient('slp_last_check_' . SLP_PRODUCT_SLUG);
        
        if (!$last_check && $license_info['status'] == 3) {
            $this->verify_license();
            set_transient('slp_last_check_' . SLP_PRODUCT_SLUG, time(), 12 * HOUR_IN_SECONDS);
        }
    }
    
    /**
     * بررسی لایسنس از سرور
     */
    public static function verify_license() {
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        
        if (empty($license_info['key'])) {
            Shared_License_Manager::save_license_data(
                SLP_PRODUCT_SLUG,
                SLP_PRODUCT_NAME,
                '',
                0, // لایسنس ایجاد نشده
                array()
            );
            return false;
        }
        
        $api = new SLP_License_API();
        $result = $api->verify_license($license_info['key']);
        
        if ($result['valid']) {
            Shared_License_Manager::save_license_data(
                SLP_PRODUCT_SLUG,
                SLP_PRODUCT_NAME,
                $license_info['key'],
                3, // معتبر
                $result['data']
            );
            return true;
        } else {
            Shared_License_Manager::save_license_data(
                SLP_PRODUCT_SLUG,
                SLP_PRODUCT_NAME,
                $license_info['key'],
                2, // نامعتبر
                array()
            );
            return false;
        }
    }
    
    /**
     * نمایش پیام‌های مربوط به لایسنس
     */
    public function show_license_notices() {
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        $page = $_GET['page'] ?? '';
        
        // فقط در صفحات افزونه نمایش بده
        if (strpos($page, 'slp-') !== 0) {
            return;
        }
        
        switch ($license_info['status']) {
            case 0: // لایسنس ایجاد نشده
                $this->show_notice('warning', 
                    sprintf(
                        __('لطفاً کلید لایسنس را وارد کنید. <a href="%s">ورود لایسنس</a>', 'sample-licensed'),
                        admin_url('admin.php?page=slp-license')
                    )
                );
                break;
                
            case 1: // ثبت نشده
                $this->show_notice('warning', 
                    sprintf(
                        __('لایسنس ثبت نشده است. <a href="%s">ثبت لایسنس</a>', 'sample-licensed'),
                        admin_url('admin.php?page=slp-license')
                    )
                );
                break;
                
            case 2: // نامعتبر
                $this->show_notice('error', 
                    sprintf(
                        __('کلید لایسنس نامعتبر است. <a href="%s">بررسی لایسنس</a>', 'sample-licensed'),
                        admin_url('admin.php?page=slp-license')
                    )
                );
                break;
                
            case 4: // افزونه غیرفعال شده
                $this->show_notice('info', 
                    __('افزونه غیرفعال شده بود. لایسنس مجدداً فعال شد.', 'sample-licensed')
                );
                // بازگرداندن به وضعیت معتبر
                Shared_License_Manager::save_license_data(
                    SLP_PRODUCT_SLUG,
                    SLP_PRODUCT_NAME,
                    $license_info['key'],
                    3,
                    $license_info['data']
                );
                break;
                
            case 5: // غیرفعال توسط کاربر
                $this->show_notice('warning', 
                    __('لایسنس توسط کاربر غیرفعال شده است.', 'sample-licensed')
                );
                break;
                
            case 6: // غیرفعال توسط ادمین
                $this->show_notice('error', 
                    __('لایسنس توسط مدیر سایت غیرفعال شده است. برای فعالسازی مجدد با پشتیبانی تماس بگیرید.', 'sample-licensed')
                );
                break;
        }
    }
    
    /**
     * نمایش نوتیس
     */
    private function show_notice($type, $message) {
        $class = 'notice notice-' . $type . ' is-dismissible';
        printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), $message);
    }
    
    /**
     * AJAX: فعالسازی لایسنس
     */
    public function ajax_activate_license() {
        check_ajax_referer('slp_license_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $license_key = sanitize_text_field($_POST['license_key']);
        
        if (empty($license_key)) {
            wp_send_json_error('لطفاً کلید لایسنس را وارد کنید');
        }
        
        // فعالسازی
        $result = $this->api->activate_license($license_key);
        
        if ($result['success']) {
            Shared_License_Manager::save_license_data(
                SLP_PRODUCT_SLUG,
                SLP_PRODUCT_NAME,
                $license_key,
                3, // معتبر
                $result['data']
            );
            
            wp_send_json_success(array(
                'message' => 'لایسنس با موفقیت فعال شد',
                'data' => $result['data']
            ));
        } else {
            Shared_License_Manager::save_license_data(
                SLP_PRODUCT_SLUG,
                SLP_PRODUCT_NAME,
                $license_key,
                2, // نامعتبر
                array()
            );
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * AJAX: غیرفعالسازی لایسنس
     */
    public function ajax_deactivate_license() {
        check_ajax_referer('slp_license_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        $license_key = $license_info['key'];
        
        if (empty($license_key)) {
            wp_send_json_error('کلید لایسنسی یافت نشد');
        }
        
        // غیرفعالسازی
        $result = $this->api->deactivate_license($license_key);
        
        if ($result['success']) {
            // تغییر وضعیت به غیرفعال توسط کاربر
            Shared_License_Manager::save_license_data(
                SLP_PRODUCT_SLUG,
                SLP_PRODUCT_NAME,
                '',
                5, // غیرفعال توسط کاربر
                array()
            );
            
            wp_send_json_success('لایسنس با موفقیت غیرفعال شد');
        } else {
            wp_send_json_error($result['message']);
        }
    }
    
    /**
     * AJAX: بررسی لایسنس
     */
    public function ajax_check_license() {
        check_ajax_referer('slp_license_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error('دسترسی غیرمجاز');
        }
        
        $is_valid = $this->verify_license();
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        
        if ($is_valid) {
            wp_send_json_success(array(
                'message' => 'لایسنس معتبر است',
                'status' => $license_info['status'],
                'data' => $license_info['data']
            ));
        } else {
            wp_send_json_error(array(
                'message' => Shared_License_Manager::get_status_name($license_info['status']),
                'status' => $license_info['status']
            ));
        }
    }
    
    /**
     * دریافت اطلاعات لایسنس برای نمایش
     */
public static function get_license_info() {
    $info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
    
    // Debug: برای دیدن اطلاعات واقعی
    if (defined('WP_DEBUG') && WP_DEBUG) {
        error_log('SLP License Info: ' . print_r($info, true));
    }
    
    // اطمینان از وجود status
    if (!isset($info['status']) || $info['status'] === null) {
        $info['status'] = 0; // پیش‌فرض
    }
    
    return array(
        'key' => $info['key'] ?? '',
        'status' => (int)$info['status'], // 🎯 تبدیل اجباری به عدد
        'data' => $info['data'] ?? array(),
        'activated_at' => $info['activated_at'] ?? null,
        'expires_at' => $info['expires_at'] ?? null,
        'deactivated_by' => $info['deactivated_by'] ?? null
    );
}
    
    /**
     * بررسی امکان استفاده از افزونه
     */
    public static function can_use_plugin() {
        $info = self::get_license_info();
        return ($info['status'] == 3); // فقط در وضعیت معتبر
    }
    
    /**
     * نمایش وضعیت لایسنس با آیکون و کلاس
     */
    public static function display_license_status($status = null) {
        if ($status === null) {
            $info = self::get_license_info();
            $status = $info['status'];
        }
        
        $status_info = self::get_status_display_info($status);
        
        return sprintf(
            '<span class="slp-status %s">%s %s</span>',
            $status_info['class'],
            $status_info['icon'],
            $status_info['text']
        );
    }
    
    /**
     * دریافت اطلاعات نمایش وضعیت
     */
    public static function get_status_display_info($status) {
        $status_map = array(
            0 => array('text' => 'لایسنس ایجاد نشده', 'icon' => '⚪', 'class' => 'slp-status-empty'),
            1 => array('text' => 'ثبت نشده', 'icon' => '🔴', 'class' => 'slp-status-inactive'),
            2 => array('text' => 'نامعتبر', 'icon' => '❌', 'class' => 'slp-status-invalid'),
            3 => array('text' => 'معتبر', 'icon' => '✅', 'class' => 'slp-status-active'),
            4 => array('text' => 'افزونه غیرفعال', 'icon' => '⚠️', 'class' => 'slp-status-plugin-off'),
            5 => array('text' => 'غیرفعال توسط کاربر', 'icon' => '🔒', 'class' => 'slp-status-user-off'),
            6 => array('text' => 'غیرفعال توسط ادمین', 'icon' => '🚫', 'class' => 'slp-status-admin-off')
        );
        
        return $status_map[$status] ?? $status_map[0];
    }
    
    /**
     * بررسی امکان دانلود/استفاده بر اساس وضعیت
     */
    public static function can_download($status = null) {
        if ($status === null) {
            $info = self::get_license_info();
            $status = $info['status'];
        }
        
        // وضعیت‌هایی که امکان دانلود دارند
        $downloadable_statuses = array(1, 2, 3, 4, 5);
        
        return in_array($status, $downloadable_statuses);
    }
    
    /**
     * بررسی اینکه آیا وضعیت فعال است
     */
    public static function is_status_blocked($status = null) {
        if ($status === null) {
            $info = self::get_license_info();
            $status = $info['status'];
        }
        
        // وضعیت‌هایی که مسدود هستند
        return in_array($status, array(0, 6));
    }
    
    /**
     * تغییر وضعیت لایسنس به غیرفعال توسط ادمین
     */
    public static function admin_deactivate() {
        $info = self::get_license_info();
        
        Shared_License_Manager::save_license_data(
            SLP_PRODUCT_SLUG,
            SLP_PRODUCT_NAME,
            $info['key'],
            6, // غیرفعال توسط ادمین
            $info['data']
        );
        
        return true;
    }
    
    /**
     * فعالسازی مجدد توسط ادمین
     */
    public static function admin_activate() {
        $info = self::get_license_info();
        
        if ($info['status'] == 6 && !empty($info['key'])) {
            // بررسی مجدد از سرور
            $api = new SLP_License_API();
            $result = $api->verify_license($info['key']);
            
            if ($result['valid']) {
                Shared_License_Manager::save_license_data(
                    SLP_PRODUCT_SLUG,
                    SLP_PRODUCT_NAME,
                    $info['key'],
                    3, // معتبر
                    $result['data']
                );
                return true;
            }
        }
        
        return false;
    }
    
    /**
     * دریافت پیام مناسب برای هر وضعیت
     */
    public static function get_status_message($status = null) {
        if ($status === null) {
            $info = self::get_license_info();
            $status = $info['status'];
        }
        
        $messages = array(
            0 => 'هنوز لایسنسی ایجاد نشده است. لطفاً کلید لایسنس را وارد کنید.',
            1 => 'لایسنس برای این افزونه ثبت نشده یا افزونه فعال نیست.',
            2 => 'کلید لایسنس نامعتبر است. لطفاً کلید صحیح را وارد کنید.',
            3 => 'لایسنس معتبر است و افزونه کامل فعال می‌باشد.',
            4 => 'افزونه قبلاً غیرفعال شده بود اما اکنون مجدداً فعال شده است.',
            5 => 'لایسنس توسط کاربر غیرفعال شده است.',
            6 => 'لایسنس توسط مدیر سایت غیرفعال شده است. برای فعالسازی مجدد با پشتیبانی تماس بگیرید.'
        );
        
        return $messages[$status] ?? $messages[0];
    }
    
    /**
     * CSS برای وضعیت‌ها
     */
    public static function get_status_css() {
        return '
        <style>
        .slp-status { 
            padding: 4px 8px; 
            border-radius: 4px; 
            font-weight: 500; 
            display: inline-block; 
            font-size: 14px; 
        }
        .slp-status-empty { 
            background: #f0f0f1; 
            color: #646970; 
        }
        .slp-status-inactive { 
            background: #fcf9e8; 
            color: #996800; 
        }
        .slp-status-invalid { 
            background: #facfd2; 
            color: #a00; 
        }
        .slp-status-active { 
            background: #d4f4dd; 
            color: #00a32a; 
        }
        .slp-status-plugin-off { 
            background: #fff3cd; 
            color: #856404; 
        }
        .slp-status-user-off { 
            background: #e7e3ff; 
            color: #5f3dc4; 
        }
        .slp-status-admin-off { 
            background: #721c24; 
            color: #fff; 
        }
        </style>';
    }
}
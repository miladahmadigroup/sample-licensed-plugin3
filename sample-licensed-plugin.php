<?php
/**
 * Plugin Name: افزونه نمونه لایسنس‌دار
 * Plugin URI: https://yourdomain.com
 * Description: یک افزونه نمونه برای تست سیستم لایسنس با جدول مشترک
 * Version: 2.0.0
 * Author: Your Name
 * Text Domain: sample-licensed
 */

// جلوگیری از دسترسی مستقیم
if (!defined('ABSPATH')) {
    exit;
}

// تعریف ثابت‌های افزونه
define('SLP_VERSION', '2.0.0');
define('SLP_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('SLP_PLUGIN_URL', plugin_dir_url(__FILE__));
define('SLP_PLUGIN_BASENAME', plugin_basename(__FILE__));

// مشخصات محصول برای لایسنس
define('SLP_PRODUCT_NAME', 'test5');
define('SLP_PRODUCT_SLUG', 'test5');
define('SLP_API_KEY', 'lm_58602a56771b12318aa9ab5c3bd912aadf1c0a84977a16e9ef1669d124a5');
define('SLP_LICENSE_SERVER', 'https://technolomi.com'); // آدرس سرور لایسنس شما

/**
 * کلاس اصلی افزونه
 */
class Sample_Licensed_Plugin {
    
    private static $instance = null;
    
    /**
     * Singleton pattern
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
        // بارگذاری فایل‌های مورد نیاز
        $this->load_dependencies();
        
        // راه‌اندازی hooks
        $this->init_hooks();
    }
    
    /**
     * بارگذاری وابستگی‌ها
     */
    private function load_dependencies() {
        // بارگذاری کلاس جدول مشترک
        require_once SLP_PLUGIN_PATH . 'license/class-shared-license-manager.php';
        
        // بارگذاری کلاس مدیریت لایسنس
        require_once SLP_PLUGIN_PATH . 'license/class-license-manager.php';
        require_once SLP_PLUGIN_PATH . 'license/class-license-api.php';
        require_once SLP_PLUGIN_PATH . 'license/class-license-admin.php';
    }
    
    /**
     * راه‌اندازی hooks
     */
    private function init_hooks() {
        // فعالسازی افزونه
        register_activation_hook(__FILE__, array($this, 'activate'));
        
        // غیرفعالسازی افزونه
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
        
        // راه‌اندازی افزونه
        add_action('plugins_loaded', array($this, 'init'));
        
        // بارگذاری ترجمه‌ها
        add_action('init', array($this, 'load_textdomain'));
        
        // بررسی دوره‌ای لایسنس
        add_action('wp', array($this, 'schedule_license_checks'));
    }
    
    /**
     * فعالسازی افزونه
     */
    public function activate() {
        // ایجاد جدول مشترک (اگر وجود ندارد)
        Shared_License_Manager::create_shared_license_table();
        
        // ثبت افزونه در جدول با وضعیت پیش‌فرض
        Shared_License_Manager::save_license_data(
            SLP_PRODUCT_SLUG,
            SLP_PRODUCT_NAME,
            '', // کلید خالی
            0,  // وضعیت: لایسنس ایجاد نشده
            array('version' => SLP_VERSION)
        );
        
        flush_rewrite_rules();
    }
    
    /**
     * غیرفعالسازی افزونه
     */
    public function deactivate() {
        // علامت‌گذاری به عنوان غیرفعال شده توسط کاربر
        Shared_License_Manager::mark_plugin_deactivated(SLP_PRODUCT_SLUG);
        
        // غیرفعالسازی لایسنس از سرور
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        
        if (!empty($license_info['key']) && $license_info['status'] == 3) {
            $license_api = new SLP_License_API();
            $license_api->deactivate_license($license_info['key']);
        }
        
        // حذف cron jobs
        wp_clear_scheduled_hook('slp_check_license_' . SLP_PRODUCT_SLUG);
        
        flush_rewrite_rules();
    }
    
    /**
     * مقداردهی اولیه
     */
    public function init() {
        // بررسی وجود جدول
        global $wpdb;
        $table_name = $wpdb->prefix . 'plugin_licenses';
        
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") != $table_name) {
            Shared_License_Manager::create_shared_license_table();
        }
        
        // راه‌اندازی سیستم لایسنس
        SLP_License_Manager::get_instance();
        
        // راه‌اندازی صفحات ادمین
        if (is_admin()) {
            new SLP_License_Admin();
        }
        
        // بررسی دوره‌ای وضعیت لایسنس
        $this->schedule_license_check();
        
        // بررسی لایسنس قبل از اجرای عملکردهای اصلی
        add_action('admin_init', array($this, 'check_license_before_use'));
        add_action('wp_loaded', array($this, 'check_license_before_use'));
    }
    
    /**
     * بارگذاری فایل‌های ترجمه
     */
    public function load_textdomain() {
        load_plugin_textdomain(
            'sample-licensed',
            false,
            dirname(plugin_basename(__FILE__)) . '/languages/'
        );
    }
    
    /**
     * زمان‌بندی بررسی لایسنس
     */
    private function schedule_license_check() {
        $hook_name = 'slp_check_license_' . SLP_PRODUCT_SLUG;
        
        if (!wp_next_scheduled($hook_name)) {
            wp_schedule_event(time(), 'twicedaily', $hook_name);
        }
        
        add_action($hook_name, array($this, 'verify_license_periodically'));
    }
    
    /**
     * زمان‌بندی بررسی‌های دوره‌ای
     */
    public function schedule_license_checks() {
        // بررسی هر 12 ساعت
        if (!wp_next_scheduled('slp_periodic_check')) {
            wp_schedule_event(time(), 'twicedaily', 'slp_periodic_check');
        }
        
        add_action('slp_periodic_check', array($this, 'periodic_license_maintenance'));
    }
    
    /**
     * نگهداری دوره‌ای لایسنس‌ها
     */
    public function periodic_license_maintenance() {
        // بررسی انقضای لایسنس‌ها
        Shared_License_Manager::check_expired_licenses();
        
        // بررسی وضعیت لایسنس این افزونه
        $this->verify_license_periodically();
    }
    
    /**
     * بررسی دوره‌ای لایسنس
     */
    public function verify_license_periodically() {
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        
        // فقط اگر لایسنس فعال است بررسی کن
        if ($license_info['status'] == 3 && !empty($license_info['key'])) {
            $api = new SLP_License_API();
            $result = $api->verify_license($license_info['key']);
            
            if (!$result['valid']) {
                // اگر لایسنس نامعتبر شد، وضعیت را تغییر بده
                Shared_License_Manager::save_license_data(
                    SLP_PRODUCT_SLUG,
                    SLP_PRODUCT_NAME,
                    $license_info['key'],
                    2, // نامعتبر
                    $license_info['data']
                );
                
                // ارسال نوتیفیکیشن به ادمین
                $this->notify_admin_license_invalid();
            }
        }
    }
    
    /**
     * اطلاع‌رسانی به ادمین در صورت نامعتبر شدن لایسنس
     */
    private function notify_admin_license_invalid() {
        // ایمیل به ادمین
        $admin_email = get_option('admin_email');
        $subject = 'لایسنس افزونه ' . SLP_PRODUCT_NAME . ' نامعتبر شده';
        $message = 'لایسنس افزونه ' . SLP_PRODUCT_NAME . ' در سایت ' . get_site_url() . ' نامعتبر شده است.';
        
        wp_mail($admin_email, $subject, $message);
        
        // ثبت در لاگ
        error_log("License became invalid for plugin: " . SLP_PRODUCT_SLUG);
    }
    
    /**
     * بررسی لایسنس قبل از استفاده
     */
    public function check_license_before_use() {
        static $checked = false;
        
        if ($checked) {
            return;
        }
        $checked = true;
        
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        
        // اگر لایسنس معتبر نیست، عملکردهای اصلی را محدود کن
        if ($license_info['status'] != 3) {
            add_action('admin_notices', array($this, 'show_license_warning'));
            
            // غیرفعال کردن برخی عملکردها
            $this->disable_premium_features();
        }
    }
    
    /**
     * نمایش هشدار لایسنس
     */
    public function show_license_warning() {
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        $status_name = Shared_License_Manager::get_status_name($license_info['status']);
        
        $class = 'notice notice-warning';
        $message = sprintf(
            __('افزونه %s نیاز به لایسنس معتبر دارد. وضعیت فعلی: %s. <a href="%s">مدیریت لایسنس</a>', 'sample-licensed'),
            SLP_PRODUCT_NAME,
            $status_name,
            admin_url('admin.php?page=slp-license')
        );
        
        printf('<div class="%1$s"><p>%2$s</p></div>', esc_attr($class), $message);
    }
    
    /**
     * غیرفعال کردن ویژگی‌های پریمیوم
     */
    private function disable_premium_features() {
        // در اینجا می‌توانید ویژگی‌هایی که نیاز به لایسنس دارند را غیرفعال کنید
        // مثال:
        // remove_action('wp_head', array($this, 'premium_feature'));
        // remove_filter('the_content', array($this, 'premium_content_filter'));
    }
    
    /**
     * بررسی وضعیت لایسنس برای نمایش محتوا
     */
    public static function is_licensed() {
        $license_info = Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
        return ($license_info['status'] == 3);
    }
    
    /**
     * دریافت اطلاعات لایسنس
     */
    public static function get_license_info() {
        return Shared_License_Manager::get_license_info(SLP_PRODUCT_SLUG);
    }
    
    /**
     * API عمومی برای سایر بخش‌های افزونه
     */
    public function get_license_status() {
        $info = self::get_license_info();
        return $info['status'];
    }
    
    public function get_license_key() {
        $info = self::get_license_info();
        return $info['key'];
    }
    
    public function is_license_active() {
        return self::is_licensed();
    }
}

// راه‌اندازی افزونه
Sample_Licensed_Plugin::get_instance();
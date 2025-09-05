<?php
/**
 * فایل: license/class-shared-license-manager.php
 * مسیر: /wp-content/plugins/sample-licensed-plugin/license/class-shared-license-manager.php
 * 
 * این فایل باید در پوشه license افزونه نمونه قرار گیرد
 */

if (!defined('ABSPATH')) {
    exit;
}

class Shared_License_Manager {
    
    /**
     * ایجاد جدول مشترک لایسنس
     */
    public static function create_shared_license_table() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'plugin_licenses';
        $charset_collate = $wpdb->get_charset_collate();
        
        $sql = "CREATE TABLE IF NOT EXISTS $table_name (
            id int(11) NOT NULL AUTO_INCREMENT,
            plugin_slug varchar(100) NOT NULL,
            plugin_name varchar(255) NOT NULL,
            license_key varchar(100) DEFAULT NULL,
            license_status tinyint(1) DEFAULT 0 COMMENT '0=نشده، 1=ثبت نشده، 2=نامعتبر، 3=معتبر، 4=افزونه غیرفعال، 5=کاربر غیرفعال، 6=ادمین غیرفعال',
            domain varchar(255) NOT NULL,
            activated_at datetime DEFAULT NULL,
            deactivated_at datetime DEFAULT NULL,
            deactivated_by varchar(20) DEFAULT NULL COMMENT 'user, admin',
            expires_at datetime DEFAULT NULL,
            last_check datetime DEFAULT NULL,
            response_data text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_plugin_domain (plugin_slug, domain),
            KEY idx_plugin_slug (plugin_slug),
            KEY idx_license_status (license_status),
            KEY idx_domain (domain)
        ) $charset_collate;";
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
        
        // بررسی موفقیت ایجاد جدول
        if ($wpdb->get_var("SHOW TABLES LIKE '$table_name'") == $table_name) {
            error_log('Shared license table created successfully: ' . $table_name);
            return true;
        } else {
            error_log('Failed to create shared license table: ' . $table_name);
            return false;
        }
    }
    
    /**
     * ذخیره یا بروزرسانی اطلاعات لایسنس
     */
    public static function save_license_data($plugin_slug, $plugin_name, $license_key, $status, $data = array()) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'plugin_licenses';
        $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // بررسی وجود رکورد برای این افزونه و دامنه
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_name WHERE plugin_slug = %s AND domain = %s",
            $plugin_slug, $domain
        ));
        
        $db_data = array(
            'plugin_slug' => $plugin_slug,
            'plugin_name' => $plugin_name,
            'license_key' => $license_key,
            'license_status' => self::normalize_status($status),
            'domain' => $domain,
            'last_check' => current_time('mysql'),
            'response_data' => json_encode($data),
            'updated_at' => current_time('mysql')
        );
        
        // تنظیم فیلدهای زمانی بر اساس وضعیت
        $numeric_status = self::normalize_status($status);
        
        if ($numeric_status == 3) { // معتبر
            $db_data['activated_at'] = current_time('mysql');
            $db_data['deactivated_at'] = null;
            $db_data['deactivated_by'] = null;
        } elseif (in_array($numeric_status, [5, 6])) { // غیرفعال شده
            $db_data['deactivated_at'] = current_time('mysql');
            $db_data['deactivated_by'] = ($numeric_status == 6) ? 'admin' : 'user';
        }
        
        if (isset($data['expires_at']) && !empty($data['expires_at'])) {
            $db_data['expires_at'] = $data['expires_at'];
        }
        
        if ($existing) {
            // بروزرسانی
            $result = $wpdb->update($table_name, $db_data, array('id' => $existing));
            return $result !== false;
        } else {
            // درج جدید
            $db_data['created_at'] = current_time('mysql');
            $result = $wpdb->insert($table_name, $db_data);
            return $result !== false;
        }
    }
    
    /**
     * دریافت اطلاعات لایسنس برای افزونه خاص
     */
    public static function get_license_info($plugin_slug) {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'plugin_licenses';
        $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        $license_data = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_name WHERE plugin_slug = %s AND domain = %s",
            $plugin_slug, $domain
        ), ARRAY_A);
        
        if ($license_data) {
            return array(
                'key' => $license_data['license_key'] ?? '',
                'status' => $license_data['license_status'] ?? 0,
                'data' => json_decode($license_data['response_data'] ?? '{}', true),
                'activated_at' => $license_data['activated_at'],
                'expires_at' => $license_data['expires_at'],
                'deactivated_by' => $license_data['deactivated_by']
            );
        }
        
        // اگر رکوردی وجود نداشت، یک رکورد پیش‌فرض ایجاد کن
        self::save_license_data($plugin_slug, '', '', 0);
        
        return array(
            'key' => '',
            'status' => 0,
            'data' => array(),
            'activated_at' => null,
            'expires_at' => null,
            'deactivated_by' => null
        );
    }
    
    /**
     * دریافت لیست تمام افزونه‌های لایسنسی در سایت
     */
    public static function get_all_licensed_plugins() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'plugin_licenses';
        $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE domain = %s ORDER BY plugin_name",
            $domain
        ));
    }
    
    /**
     * تبدیل وضعیت به عدد
     */
    private static function normalize_status($status) {
        if (is_numeric($status)) {
            return (int)$status;
        }
        
        $status_map = array(
            'not_created' => 0,
            'empty' => 0,
            'not_registered' => 1,
            'inactive' => 1,
            'invalid' => 2,
            'active' => 3,
            'valid' => 3,
            'plugin_deactivated' => 4,
            'user_deactivated' => 5,
            'admin_deactivated' => 6
        );
        
        return $status_map[$status] ?? 0;
    }
    
    /**
     * دریافت نام وضعیت
     */
    public static function get_status_name($status) {
        $names = array(
            0 => 'لایسنس ایجاد نشده',
            1 => 'ثبت نشده یا افزونه غیرفعال',
            2 => 'لایسنس نامعتبر',
            3 => 'لایسنس معتبر',
            4 => 'افزونه غیرفعال شده',
            5 => 'غیرفعال توسط کاربر',
            6 => 'غیرفعال توسط ادمین'
        );
        
        return $names[$status] ?? 'نامشخص';
    }
    
    /**
     * بررسی امکان استفاده از افزونه
     */
    public static function can_use_plugin($plugin_slug) {
        $info = self::get_license_info($plugin_slug);
        
        // فقط در وضعیت 3 (معتبر) امکان استفاده وجود دارد
        return ($info['status'] == 3);
    }
    
    /**
     * علامت‌گذاری افزونه به عنوان غیرفعال شده توسط کاربر
     */
    public static function mark_plugin_deactivated($plugin_slug) {
        $info = self::get_license_info($plugin_slug);
        
        if ($info['status'] == 3) { // اگر قبلاً معتبر بود
            self::save_license_data(
                $plugin_slug,
                $info['data']['plugin_name'] ?? '',
                $info['key'],
                4, // افزونه غیرفعال شده
                $info['data']
            );
        }
    }
    
    /**
     * بررسی انقضای لایسنس‌ها
     */
    public static function check_expired_licenses() {
        global $wpdb;
        
        $table_name = $wpdb->prefix . 'plugin_licenses';
        $domain = $_SERVER['HTTP_HOST'] ?? 'localhost';
        
        // پیدا کردن لایسنس‌های منقضی شده
        $expired = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name 
             WHERE domain = %s 
             AND license_status = 3 
             AND expires_at IS NOT NULL 
             AND expires_at < NOW()",
            $domain
        ));
        
        foreach ($expired as $license) {
            // تغییر وضعیت به نامعتبر
            $wpdb->update(
                $table_name,
                array(
                    'license_status' => 2,
                    'updated_at' => current_time('mysql')
                ),
                array('id' => $license->id)
            );
            
            error_log("License expired for plugin: {$license->plugin_slug}");
        }
        
        return count($expired);
    }
}
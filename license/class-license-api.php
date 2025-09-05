<?php
/**
 * کلاس ارتباط با API سرور لایسنس
 * 
 * این کلاس مسئول ارتباط با سرور اصلی برای مدیریت لایسنس است
 */

if (!defined('ABSPATH')) {
    exit;
}

class SLP_License_API {
    
    /**
     * آدرس سرور لایسنس
     */
    private $api_url;
    
    /**
     * کلید API
     */
    private $api_key;
    
    /**
     * مشخصات محصول
     */
    private $product_name;
    private $product_slug;
    
    /**
     * Constructor
     */
    public function __construct() {
        $this->api_url = SLP_LICENSE_SERVER . '/wp-json/license-manager/v1/';
        $this->api_key = SLP_API_KEY;
        $this->product_name = SLP_PRODUCT_NAME;
        $this->product_slug = SLP_PRODUCT_SLUG;
    }
    
    /**
     * فعالسازی لایسنس
     */
    public function activate_license($license_key) {
        $url = $this->api_url . 'activate';
        
        $data = array(
            'i0' => $this->product_name,
            'i1' => $this->product_slug,
            'i2' => $license_key,
            'i3' => $this->get_domain(),
            'i4' => $this->api_key
        );
        
        $response = $this->make_request($url, $data);
        
        if (is_wp_error($response)) {
            return array(
                'success' => false,
                'message' => 'خطا در ارتباط با سرور: ' . $response->get_error_message()
            );
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['i5']) && $body['i5'] == 2) {
            return array(
                'success' => true,
                'message' => $body['message'] ?? 'لایسنس فعال شد',
                'data' => $body
            );
        } else {
            return array(
                'success' => false,
                'message' => $body['message'] ?? 'فعالسازی ناموفق بود'
            );
        }
    }
    
    /**
     * بررسی اعتبار لایسنس
     */
    public function verify_license($license_key) {
        $url = $this->api_url . 'verify';
        
        $data = array(
            'i0' => $this->product_name,
            'i1' => $this->product_slug,
            'i2' => $license_key,
            'i3' => $this->get_domain(),
            'i4' => $this->api_key
        );
        
        $response = $this->make_request($url, $data);
        
        if (is_wp_error($response)) {
            $this->log_error('Verify Error: ' . $response->get_error_message());
            return array(
                'valid' => false,
                'message' => 'خطا در ارتباط با سرور'
            );
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        if (isset($body['i5']) && $body['i5'] == 2) {
            return array(
                'valid' => true,
                'message' => 'لایسنس معتبر است',
                'data' => $body
            );
        } else {
            return array(
                'valid' => false,
                'message' => $body['message'] ?? 'لایسنس نامعتبر است'
            );
        }
    }
    
    /**
     * غیرفعالسازی لایسنس
     */
    public function deactivate_license($license_key = null) {
        if ($license_key === null) {
            $license_key = get_option('slp_license_key');
        }
        
        if (empty($license_key)) {
            return array(
                'success' => true,
                'message' => 'کلید لایسنسی یافت نشد'
            );
        }
        
        $url = $this->api_url . 'deactivate';
        
        $data = array(
            'i0' => $this->product_name,
            'i1' => $this->product_slug,
            'i2' => $license_key,
            'i3' => $this->get_domain(),
            'i4' => $this->api_key,
            'disable_license' => true
        );
        
        $response = $this->make_request($url, $data);
        
        if (is_wp_error($response)) {
            $this->log_error('Deactivate Error: ' . $response->get_error_message());
            // حتی در صورت خطا، لایسنس محلی را پاک کن
            return array(
                'success' => true,
                'message' => 'لایسنس محلی غیرفعال شد'
            );
        }
        
        $body = json_decode(wp_remote_retrieve_body($response), true);
        
        return array(
            'success' => true,
            'message' => $body['message'] ?? 'لایسنس غیرفعال شد'
        );
    }
    
    /**
     * ارسال درخواست به API
     */
    private function make_request($url, $data) {
        $args = array(
            'method' => 'POST',
            'timeout' => 30,
            'redirection' => 5,
            'httpversion' => '1.1',
            'blocking' => true,
            'headers' => array(
                'Content-Type' => 'application/json',
                'Accept' => 'application/json',
                'User-Agent' => 'SLP/' . SLP_VERSION . ' (WordPress/' . get_bloginfo('version') . ')'
            ),
            'body' => json_encode($data),
            'cookies' => array(),
            'sslverify' => false // برای localhost
        );
        
        // لاگ درخواست (فقط در حالت debug)
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $this->log_request($url, $data);
        }
        
        $response = wp_remote_post($url, $args);
        
        // لاگ پاسخ (فقط در حالت debug)
        if (defined('WP_DEBUG') && WP_DEBUG && !is_wp_error($response)) {
            $this->log_response($response);
        }
        
        return $response;
    }
    
    /**
     * دریافت دامنه فعلی
     */
    private function get_domain() {
        $domain = $_SERVER['HTTP_HOST'] ?? '';
        
        // حذف www
        $domain = str_replace('www.', '', $domain);
        
        // حذف پورت
        $domain = explode(':', $domain)[0];
        
        return $domain;
    }
    
    /**
     * لاگ درخواست (برای debug)
     */
    private function log_request($url, $data) {
        if (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG) {
            return;
        }
        
        error_log('=== SLP License API Request ===');
        error_log('URL: ' . $url);
        error_log('Data: ' . json_encode($data));
    }
    
    /**
     * لاگ پاسخ (برای debug)
     */
    private function log_response($response) {
        if (!defined('WP_DEBUG_LOG') || !WP_DEBUG_LOG) {
            return;
        }
        
        $code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        
        error_log('=== SLP License API Response ===');
        error_log('Status Code: ' . $code);
        error_log('Body: ' . $body);
    }
    
    /**
     * لاگ خطا
     */
    private function log_error($message) {
        if (defined('WP_DEBUG_LOG') && WP_DEBUG_LOG) {
            error_log('SLP License Error: ' . $message);
        }
    }
    
    /**
     * بررسی اتصال به سرور
     */
    public function test_connection() {
        $url = SLP_LICENSE_SERVER . '/wp-json/';
        
        $response = wp_remote_get($url, array(
            'timeout' => 10,
            'sslverify' => false
        ));
        
        if (is_wp_error($response)) {
            return array(
                'connected' => false,
                'message' => 'خطا در اتصال: ' . $response->get_error_message()
            );
        }
        
        $code = wp_remote_retrieve_response_code($response);
        
        if ($code === 200) {
            return array(
                'connected' => true,
                'message' => 'اتصال برقرار است'
            );
        } else {
            return array(
                'connected' => false,
                'message' => 'کد پاسخ: ' . $code
            );
        }
    }
}
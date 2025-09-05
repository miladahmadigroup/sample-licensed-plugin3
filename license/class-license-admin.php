<?php
/**
 * کلاس مدیریت صفحات ادمین
 * 
 * ایجاد منوها و صفحات مدیریت لایسنس در داشبورد
 */

if (!defined('ABSPATH')) {
    exit;
}

class SLP_License_Admin {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('admin_menu', array($this, 'add_admin_menus'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_assets'));
    }
    
    /**
     * افزودن منوهای ادمین
     */
    public function add_admin_menus() {
        // منوی اصلی - صفحه خوش آمدید
        add_menu_page(
            __('افزونه نمونه', 'sample-licensed'),
            __('افزونه نمونه', 'sample-licensed'),
            'manage_options',
            'slp-dashboard',
            array($this, 'render_dashboard_page'),
            'dashicons-admin-plugins',
            30
        );
        
        // زیرمنو - صفحه لایسنس
        add_submenu_page(
            'slp-dashboard',
            __('مدیریت لایسنس', 'sample-licensed'),
            __('لایسنس', 'sample-licensed'),
            'manage_options',
            'slp-license',
            array($this, 'render_license_page')
        );
    }
    
    /**
     * بارگذاری فایل‌های CSS و JS ادمین
     */
    public function enqueue_admin_assets($hook) {
        // فقط در صفحات افزونه
        if (strpos($hook, 'slp-') === false) {
            return;
        }
        
        // CSS
        wp_enqueue_style(
            'slp-admin-style',
            SLP_PLUGIN_URL . 'license/assets/admin.css',
            array(),
            SLP_VERSION
        );
        
        // JavaScript
        wp_enqueue_script(
            'slp-admin-script',
            SLP_PLUGIN_URL . 'license/assets/admin.js',
            array('jquery'),
            SLP_VERSION,
            true
        );
        
        // ارسال داده‌ها به JavaScript
        wp_localize_script('slp-admin-script', 'slp_admin', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('slp_license_nonce'),
            'messages' => array(
                'activating' => __('در حال فعالسازی...', 'sample-licensed'),
                'deactivating' => __('در حال غیرفعالسازی...', 'sample-licensed'),
                'checking' => __('در حال بررسی...', 'sample-licensed'),
                'success' => __('عملیات با موفقیت انجام شد', 'sample-licensed'),
                'error' => __('خطا در انجام عملیات', 'sample-licensed'),
                'confirm_deactivate' => __('آیا از غیرفعالسازی لایسنس مطمئن هستید؟', 'sample-licensed')
            )
        ));
    }
    
    /**
     * رندر صفحه داشبورد (خوش آمدید)
     */
    public function render_dashboard_page() {
        $license_info = SLP_License_Manager::get_license_info();
        ?>
        <div class="wrap slp-dashboard">
            <h1><?php _e('افزونه نمونه لایسنس‌دار', 'sample-licensed'); ?></h1>
            
            <div class="slp-welcome-panel">
                <div class="slp-welcome-content">
                    <h2><?php _e('خوش آمدید! 👋', 'sample-licensed'); ?></h2>
                    <p class="about-description">
                        <?php _e('این یک افزونه نمونه برای تست سیستم مدیریت لایسنس است.', 'sample-licensed'); ?>
                    </p>
                    
                    <div class="slp-welcome-columns">
                        <div class="slp-welcome-column">
                            <h3><?php _e('🚀 شروع سریع', 'sample-licensed'); ?></h3>
                            <ul>
                                <li><?php _e('1. لایسنس خود را فعال کنید', 'sample-licensed'); ?></li>
                                <li><?php _e('2. از امکانات افزونه استفاده کنید', 'sample-licensed'); ?></li>
                                <li><?php _e('3. در صورت نیاز لایسنس را مدیریت کنید', 'sample-licensed'); ?></li>
                            </ul>
                            
                            <?php if ($license_info['status'] !== 'active'): ?>
                                <a href="<?php echo admin_url('admin.php?page=slp-license'); ?>" class="button button-primary button-hero">
                                    <?php _e('فعالسازی لایسنس', 'sample-licensed'); ?>
                                </a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="slp-welcome-column">
                            <h3><?php _e('📊 وضعیت فعلی', 'sample-licensed'); ?></h3>
                            <div class="slp-status-box">
                                <p>
                                    <strong><?php _e('وضعیت لایسنس:', 'sample-licensed'); ?></strong>
                                    <?php $this->display_license_status($license_info['status']); ?>
                                </p>
                                <p>
                                    <strong><?php _e('نسخه افزونه:', 'sample-licensed'); ?></strong>
                                    <span><?php echo SLP_VERSION; ?></span>
                                </p>
                                <p>
                                    <strong><?php _e('دامنه:', 'sample-licensed'); ?></strong>
                                    <span><?php echo esc_html($_SERVER['HTTP_HOST']); ?></span>
                                </p>
                            </div>
                        </div>
                        
                        <div class="slp-welcome-column">
                            <h3><?php _e('🔗 لینک‌های مفید', 'sample-licensed'); ?></h3>
                            <ul>
                                <li>
                                    <a href="<?php echo admin_url('admin.php?page=slp-license'); ?>">
                                        <?php _e('مدیریت لایسنس', 'sample-licensed'); ?>
                                    </a>
                                </li>
                                <li>
                                    <a href="#" target="_blank">
                                        <?php _e('مستندات افزونه', 'sample-licensed'); ?>
                                    </a>
                                </li>
                                <li>
                                    <a href="#" target="_blank">
                                        <?php _e('پشتیبانی', 'sample-licensed'); ?>
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- اطلاعات تکنیکی -->
            <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
            <div class="slp-debug-info">
                <h3><?php _e('اطلاعات Debug', 'sample-licensed'); ?></h3>
                <pre><?php 
                    echo 'Product Name: ' . SLP_PRODUCT_NAME . "\n";
                    echo 'Product Slug: ' . SLP_PRODUCT_SLUG . "\n";
                    echo 'API Server: ' . SLP_LICENSE_SERVER . "\n";
                    echo 'API Key: ' . substr(SLP_API_KEY, 0, 20) . '...' . "\n";
                    echo 'License Status: ' . $license_info['status'] . "\n";
                    if (!empty($license_info['key'])) {
                        echo 'License Key: ' . substr($license_info['key'], 0, 4) . '-****-****-' . substr($license_info['key'], -4);
                    }
                ?></pre>
            </div>
            <?php endif; ?>
        </div>
        <?php
    }
    
    /**
     * رندر صفحه مدیریت لایسنس
     */
    public function render_license_page() {
        $license_info = SLP_License_Manager::get_license_info();
        $api = new SLP_License_API();
        $connection_test = $api->test_connection();
        ?>
        <div class="wrap slp-license-page">
            <h1><?php _e('مدیریت لایسنس', 'sample-licensed'); ?></h1>
            
            <!-- بررسی اتصال به سرور -->
            <div class="slp-connection-status">
                <?php if ($connection_test['connected']): ?>
                    <div class="notice notice-success">
                        <p>✅ <?php _e('اتصال به سرور لایسنس برقرار است', 'sample-licensed'); ?></p>
                    </div>
                <?php else: ?>
                    <div class="notice notice-error">
                        <p>❌ <?php echo esc_html($connection_test['message']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="slp-license-wrapper">
                <div class="slp-license-form-container">
                    <div class="slp-card">
                        <h2><?php _e('اطلاعات لایسنس', 'sample-licensed'); ?></h2>
                        
                        <table class="form-table">
                            <tr>
                                <th scope="row"><?php _e('وضعیت فعلی:', 'sample-licensed'); ?></th>
                                <td><?php $this->display_license_status($license_info['status']); ?></td>
                            </tr>
                            
                            <tr>
                                <th scope="row"><?php _e('کلید لایسنس:', 'sample-licensed'); ?></th>
                                <td>
                                    <?php if ($license_info['status'] === 'active'): ?>
                                        <div class="slp-license-key-display">
                                            <code><?php echo esc_html($license_info['key']); ?></code>
                                            <button type="button" class="button" onclick="slpCopyLicense('<?php echo esc_attr($license_info['key']); ?>')">
                                                <?php _e('کپی', 'sample-licensed'); ?>
                                            </button>
                                        </div>
                                    <?php else: ?>
                                        <input type="text" 
                                               id="slp_license_key" 
                                               class="regular-text" 
                                               placeholder="XXXX-XXXX-XXXX-XXXX"
                                               value="<?php echo esc_attr($license_info['key']); ?>">
                                    <?php endif; ?>
                                </td>
                            </tr>
                            
                            <?php if (!empty($license_info['data']['expires_at'])): ?>
                            <tr>
                                <th scope="row"><?php _e('تاریخ انقضا:', 'sample-licensed'); ?></th>
                                <td><?php echo date_i18n('Y/m/d', strtotime($license_info['data']['expires_at'])); ?></td>
                            </tr>
                            <?php endif; ?>
                            
                            <tr>
                                <th scope="row"><?php _e('محصول:', 'sample-licensed'); ?></th>
                                <td><?php echo SLP_PRODUCT_NAME; ?></td>
                            </tr>
                            
                            <tr>
                                <th scope="row"><?php _e('دامنه ثبت شده:', 'sample-licensed'); ?></th>
                                <td><?php echo esc_html($_SERVER['HTTP_HOST']); ?></td>
                            </tr>
                        </table>
                        
                        <div class="slp-license-actions">
                            <?php if ($license_info['status'] !== 'active'): ?>
                                <button type="button" id="slp-activate-btn" class="button button-primary">
                                    <?php _e('فعالسازی لایسنس', 'sample-licensed'); ?>
                                </button>
                            <?php else: ?>
                                <button type="button" id="slp-check-btn" class="button">
                                    <?php _e('بررسی وضعیت', 'sample-licensed'); ?>
                                </button>
                                <button type="button" id="slp-deactivate-btn" class="button button-secondary">
                                    <?php _e('غیرفعالسازی', 'sample-licensed'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                        
                        <div id="slp-license-message" class="slp-message" style="display:none;"></div>
                    </div>
                </div>
                
                <div class="slp-license-info-container">
                    <div class="slp-card">
                        <h3><?php _e('❓ راهنما', 'sample-licensed'); ?></h3>
                        <p><?php _e('برای استفاده از افزونه باید لایسنس معتبر داشته باشید.', 'sample-licensed'); ?></p>
                        
                        <h4><?php _e('مراحل فعالسازی:', 'sample-licensed'); ?></h4>
                        <ol>
                            <li><?php _e('کلید لایسنس خریداری شده را وارد کنید', 'sample-licensed'); ?></li>
                            <li><?php _e('روی دکمه "فعالسازی لایسنس" کلیک کنید', 'sample-licensed'); ?></li>
                            <li><?php _e('منتظر تایید از سرور بمانید', 'sample-licensed'); ?></li>
                        </ol>
                        
                        <h4><?php _e('توجه:', 'sample-licensed'); ?></h4>
                        <ul>
                            <li><?php _e('هر لایسنس فقط برای یک دامنه قابل استفاده است', 'sample-licensed'); ?></li>
                            <li><?php _e('برای انتقال لایسنس، ابتدا آن را غیرفعال کنید', 'sample-licensed'); ?></li>
                            <li><?php _e('وضعیت لایسنس به صورت دوره‌ای بررسی می‌شود', 'sample-licensed'); ?></li>
                        </ul>
                    </div>
                    
                    <?php if (defined('WP_DEBUG') && WP_DEBUG): ?>
                    <div class="slp-card">
                        <h3><?php _e('🐛 Debug Info', 'sample-licensed'); ?></h3>
                        <div class="slp-debug-data">
                            <pre><?php print_r($license_info); ?></pre>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * نمایش وضعیت لایسنس
     */
private function display_license_status($status) {
    // Debug: برای دیدن مقدار واقعی status
    if (defined('WP_DEBUG') && WP_DEBUG) {
        echo '<!-- DEBUG: Status value = ' . var_export($status, true) . ' -->';
    }
    
    // تبدیل status به عدد صحیح
    $numeric_status = is_numeric($status) ? (int)$status : 0;
    
    switch ($numeric_status) {
        case 3:
            echo '<span class="slp-status slp-status-active">✅ ' . __('فعال', 'sample-licensed') . '</span>';
            break;
        case 1:
            echo '<span class="slp-status slp-status-inactive">⚠️ ' . __('غیرفعال', 'sample-licensed') . '</span>';
            break;
        case 2:
            echo '<span class="slp-status slp-status-invalid">❌ ' . __('نامعتبر', 'sample-licensed') . '</span>';
            break;
        case 4:
            echo '<span class="slp-status slp-status-expired">⏰ ' . __('منقضی شده', 'sample-licensed') . '</span>';
            break;
        case 5:
            echo '<span class="slp-status slp-status-user-off">🔒 ' . __('غیرفعال توسط کاربر', 'sample-licensed') . '</span>';
            break;
        case 6:
            echo '<span class="slp-status slp-status-admin-off">🚫 ' . __('غیرفعال توسط ادمین', 'sample-licensed') . '</span>';
            break;
        case 0:
        default:
            echo '<span class="slp-status slp-status-empty">⚪ ' . __('وارد نشده', 'sample-licensed') . '</span>';
            break;
    }
}
}
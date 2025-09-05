/**
 * جاوااسکریپت مدیریت لایسنس
 */

jQuery(document).ready(function($) {
    
    // فعالسازی لایسنس
// فعالسازی لایسنس - نسخه اصلاح شده
$('#slp-activate-btn').on('click', function(e) {
    e.preventDefault();
    
    var button = $(this);
    var licenseKey = $('#slp_license_key').val().trim();
    
    if (!licenseKey) {
        showMessage('error', 'لطفاً کلید لایسنس را وارد کنید');
        return;
    }
    
    // غیرفعال کردن دکمه
    button.prop('disabled', true).text(slp_admin.messages.activating);
    
    // ارسال درخواست AJAX
    $.ajax({
        url: slp_admin.ajax_url,
        type: 'POST',
        data: {
            action: 'slp_activate_license',
            license_key: licenseKey,
            nonce: slp_admin.nonce
        },
        success: function(response) {
            if (response.success) {
                showMessage('success', response.data.message);
                
                // 🎯 اصلاح اصلی: بلافاصله وضعیت رو به فعال تغییر بده
                updateStatusDisplay(3); // 3 = معتبر
                
                // بازخوانی صفحه بعد از 2 ثانیه
                setTimeout(function() {
                    location.reload();
                }, 2000);
            } else {
                showMessage('error', response.data || slp_admin.messages.error);
                button.prop('disabled', false).text('فعالسازی لایسنس');
            }
        },
        error: function() {
            showMessage('error', 'خطا در ارتباط با سرور');
            button.prop('disabled', false).text('فعالسازی لایسنس');
        }
    });
});
    
    // غیرفعالسازی لایسنس
    $('#slp-deactivate-btn').on('click', function(e) {
        e.preventDefault();
        
        if (!confirm(slp_admin.messages.confirm_deactivate)) {
            return;
        }
        
        var button = $(this);
        button.prop('disabled', true).text(slp_admin.messages.deactivating);
        
        $.ajax({
            url: slp_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'slp_deactivate_license',
                nonce: slp_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage('success', response.data);
                    setTimeout(function() {
                        location.reload();
                    }, 2000);
                } else {
                    showMessage('error', response.data || slp_admin.messages.error);
                    button.prop('disabled', false).text('غیرفعالسازی');
                }
            },
            error: function() {
                showMessage('error', 'خطا در ارتباط با سرور');
                button.prop('disabled', false).text('غیرفعالسازی');
            }
        });
    });
    
    // بررسی وضعیت لایسنس
    $('#slp-check-btn').on('click', function(e) {
        e.preventDefault();
        
        var button = $(this);
        button.prop('disabled', true).text(slp_admin.messages.checking);
        
        $.ajax({
            url: slp_admin.ajax_url,
            type: 'POST',
            data: {
                action: 'slp_check_license',
                nonce: slp_admin.nonce
            },
            success: function(response) {
                if (response.success) {
                    showMessage('success', response.data.message);
                    
                    // به‌روزرسانی وضعیت نمایش داده شده
                    updateStatusDisplay(response.data.status);
                } else {
                    showMessage('warning', response.data.message || 'لایسنس نامعتبر است');
                }
                button.prop('disabled', false).text('بررسی وضعیت');
            },
            error: function() {
                showMessage('error', 'خطا در ارتباط با سرور');
                button.prop('disabled', false).text('بررسی وضعیت');
            }
        });
    });
    
    /**
     * نمایش پیام
     */
    function showMessage(type, message) {
        var messageBox = $('#slp-license-message');
        
        messageBox
            .removeClass('success error warning info')
            .addClass(type)
            .html(message)
            .fadeIn();
        
        // پنهان کردن پیام بعد از 5 ثانیه
        setTimeout(function() {
            messageBox.fadeOut();
        }, 5000);
    }
    
    /**
     * به‌روزرسانی نمایش وضعیت
     */
/**
 * به‌روزرسانی نمایش وضعیت - نسخه اصلاح شده
 */
function updateStatusDisplay(status) {
    var statusText = '';
    var statusClass = '';
    
    // تبدیل status عددی به string در صورت نیاز
    if (typeof status === 'number') {
        switch(status) {
            case 0:
                status = 'empty';
                break;
            case 1:
                status = 'inactive';
                break;
            case 2:
                status = 'invalid';
                break;
            case 3:
                status = 'active';
                break;
            case 4:
                status = 'plugin_off';
                break;
            case 5:
                status = 'user_off';
                break;
            case 6:
                status = 'admin_off';
                break;
            default:
                status = 'empty';
        }
    }
    
    switch(status) {
        case 'active':
        case 3:
            statusText = '✅ فعال';
            statusClass = 'slp-status-active';
            break;
        case 'invalid':
        case 2:
            statusText = '❌ نامعتبر';
            statusClass = 'slp-status-invalid';
            break;
        case 'expired':
            statusText = '⏰ منقضی شده';
            statusClass = 'slp-status-expired';
            break;
        case 'inactive':
        case 1:
            statusText = '⚠️ غیرفعال';
            statusClass = 'slp-status-inactive';
            break;
        case 'plugin_off':
        case 4:
            statusText = '⚠️ افزونه غیرفعال';
            statusClass = 'slp-status-plugin-off';
            break;
        case 'user_off':
        case 5:
            statusText = '🔒 غیرفعال توسط کاربر';
            statusClass = 'slp-status-user-off';
            break;
        case 'admin_off':
        case 6:
            statusText = '🚫 غیرفعال توسط ادمین';
            statusClass = 'slp-status-admin-off';
            break;
        case 'empty':
        case 0:
        default:
            statusText = '⚪ وارد نشده';
            statusClass = 'slp-status-empty';
    }
    
    // به‌روزرسانی المنت وضعیت در صفحه
    var statusElements = document.querySelectorAll('.slp-status');
    statusElements.forEach(function(element) {
        element.className = 'slp-status ' + statusClass;
        element.innerHTML = statusText;
    });
    
    console.log('Status updated to:', statusText, 'Class:', statusClass);
}
    
    /**
     * کپی کلید لایسنس
     */
    window.slpCopyLicense = function(licenseKey) {
        // ایجاد یک textarea موقت
        var tempInput = $('<textarea>');
        $('body').append(tempInput);
        tempInput.val(licenseKey).select();
        
        try {
            // کپی به کلیپ‌بورد
            document.execCommand('copy');
            showMessage('info', 'کلید لایسنس کپی شد');
        } catch(err) {
            showMessage('error', 'خطا در کپی کردن');
        }
        
        // حذف textarea موقت
        tempInput.remove();
    };
    
    /**
     * فرمت کردن کلید لایسنس
     */
    $('#slp_license_key').on('input', function() {
        var value = $(this).val().toUpperCase();
        
        // حذف کاراکترهای غیرمجاز
        value = value.replace(/[^A-Z0-9-]/g, '');
        
        // اضافه کردن dash بعد از هر 4 کاراکتر
        if (value.length > 0 && value.indexOf('-') === -1) {
            var formatted = '';
            for (var i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0 && i < 16) {
                    formatted += '-';
                }
                formatted += value[i];
            }
            value = formatted;
        }
        
        // محدود کردن به 19 کاراکتر (XXXX-XXXX-XXXX-XXXX)
        if (value.length > 19) {
            value = value.substring(0, 19);
        }
        
        $(this).val(value);
    });
    
    /**
     * بررسی خودکار هنگام بارگذاری صفحه
     */
    if ($('.slp-license-page').length > 0) {
        // نمایش وضعیت اتصال
        checkConnectionStatus();
    }
    
    /**
     * بررسی وضعیت اتصال به سرور
     */
    function checkConnectionStatus() {
        var connectionStatus = $('.slp-connection-status');
        
        // اگر المنت وجود داشت و دارای کلاس notice-error بود
        if (connectionStatus.find('.notice-error').length > 0) {
            // تلاش مجدد برای اتصال بعد از 5 ثانیه
            setTimeout(function() {
                connectionStatus.append('<p style="color: #666;">🔄 تلاش مجدد برای اتصال...</p>');
                
                // می‌توانید اینجا یک درخواست AJAX برای تست اتصال بفرستید
            }, 5000);
        }
    }
    
    /**
     * نمایش/مخفی کردن اطلاعات Debug
     */
    $('.slp-debug-info h3').on('click', function() {
        $(this).next('pre').slideToggle();
    });
    
    $('.slp-debug-data').on('click', function() {
        $(this).find('pre').slideToggle();
    });
    
    /**
     * انیمیشن برای دکمه‌ها هنگام hover
     */
    $('.button').hover(
        function() {
            $(this).css('transform', 'translateY(-2px)');
        },
        function() {
            $(this).css('transform', 'translateY(0)');
        }
    );
    
    /**
     * اعتبارسنجی فرم قبل از ارسال
     */
    function validateLicenseKey(key) {
        // بررسی طول کلید
        if (key.length !== 19) {
            return false;
        }
        
        // بررسی فرمت XXXX-XXXX-XXXX-XXXX
        var pattern = /^[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/;
        return pattern.test(key);
    }
    
    /**
     * هندل کردن کلیدهای میانبر
     */
    $(document).keydown(function(e) {
        // Ctrl+S برای ذخیره/فعالسازی
        if (e.ctrlKey && e.which === 83) {
            e.preventDefault();
            
            if ($('#slp-activate-btn').length > 0 && !$('#slp-activate-btn').prop('disabled')) {
                $('#slp-activate-btn').click();
            }
        }
    });
    
    /**
     * نمایش tooltip برای راهنمایی
     */
    $('.slp-status').attr('title', 'کلیک برای اطلاعات بیشتر').css('cursor', 'help');
    
    /**
     * ذخیره خودکار کلید در localStorage (برای جلوگیری از گم شدن)
     */
    $('#slp_license_key').on('blur', function() {
        var key = $(this).val();
        if (key) {
            localStorage.setItem('slp_temp_license_key', key);
        }
    });
    
    // بازیابی کلید ذخیره شده موقت
    if ($('#slp_license_key').length > 0 && !$('#slp_license_key').val()) {
        var savedKey = localStorage.getItem('slp_temp_license_key');
        if (savedKey) {
            $('#slp_license_key').val(savedKey);
            showMessage('info', 'کلید لایسنس قبلی بازیابی شد');
        }
    }
    
    /**
     * پاک کردن کلید موقت بعد از فعالسازی موفق
     */
    $(document).ajaxSuccess(function(event, xhr, settings) {
        if (settings.data && settings.data.indexOf('slp_activate_license') !== -1) {
            if (xhr.responseJSON && xhr.responseJSON.success) {
                localStorage.removeItem('slp_temp_license_key');
            }
        }
    });
});
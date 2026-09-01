<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Factory.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Mobipace.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_FarazSms.php';

class Reglog_Admin_Settings
{
    public function __construct()
    {
        if (is_admin()) {
            add_action('admin_menu', array($this, 'add_menu'));
            add_action('admin_init', array($this, 'register_settings'));
            add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        }
    }

    public function add_menu()
    {
        add_menu_page(
            'RegLog Settings',
            'RegLog',
            'manage_options',
            'reglog-settings',
            array($this, 'render_settings_page'),
            'dashicons-lock'
        );

        add_submenu_page(
            'reglog-settings',
            'Settings',
            'Settings',
            'manage_options',
            'reglog-settings',
            array($this, 'render_settings_page')
        );

        add_submenu_page(
            'reglog-settings',
            'SMS Test',
            'SMS Test',
            'manage_options',
            'reglog-sms-test',
            array($this, 'render_sms_test_page')
        );
    }

    public function enqueue_admin_scripts($hook)
    {
        if ('toplevel_page_reglog-settings' !== $hook) {
            return;
        }
        wp_add_inline_script('jquery', $this->get_admin_inline_js());
    }

    private function get_admin_inline_js()
    {
        ob_start();
?>
        jQuery(document).ready(function($) {
        function toggleGatewayFields() {
        var selected = $('#reglog_sms_gateway').val();
        $('.reglog-gateway-fields').hide();
        $('.reglog-gateway-' + selected).show();
        }
        toggleGatewayFields();
        $(document).on('change', '#reglog_sms_gateway', toggleGatewayFields);
        });
    <?php
        return ob_get_clean();
    }

    public function register_settings()
    {
        register_setting('reglog_settings_group', 'reglog_google_auth_enabled');
        register_setting('reglog_settings_group', 'reglog_google_client_id');
        register_setting('reglog_settings_group', 'reglog_google_client_secret');

        register_setting('reglog_settings_group', 'reglog_sms_gateway');
        register_setting('reglog_settings_group', 'reglog_otp_enabled');

        register_setting('reglog_settings_group', 'reglog_sms_username');
        register_setting('reglog_settings_group', 'reglog_sms_password');
        register_setting('reglog_settings_group', 'reglog_sms_sender_name');

        register_setting('reglog_settings_group', 'reglog_farazsms_username');
        register_setting('reglog_settings_group', 'reglog_farazsms_password');
        register_setting('reglog_settings_group', 'reglog_farazsms_sender_number');
        register_setting('reglog_settings_group', 'reglog_farazsms_api_key');

        register_setting('reglog_settings_group', 'reglog_billing_phone_enabled');
        register_setting('reglog_settings_group', 'reglog_profile_phone_enabled');
        register_setting('reglog_settings_group', 'reglog_persian_mode_enabled');
        register_setting('reglog_settings_group', 'reglog_phone_required');

        add_settings_section(
            'reglog_google_section',
            'Google authentication',
            '__return_null',
            'reglog-settings'
        );

        add_settings_section(
            'reglog_sms_section',
            'SMS authentication settings',
            '__return_null',
            'reglog-settings'
        );

        add_settings_section(
            'reglog_billing_section',
            'Billing form settings',
            '__return_null',
            'reglog-settings'
        );

        add_settings_section(
            'reglog_profile_section',
            'Profile / Edit Account settings',
            '__return_null',
            'reglog-settings'
        );

        add_settings_section(
            'reglog_general_section',
            'General settings (زبان و الزام‌آوری فیلدها)',
            '__return_null',
            'reglog-settings'
        );

        add_settings_field(
            'reglog_google_auth_enabled',
            'Enable Google login/register',
            array($this, 'field_google_auth_enabled'),
            'reglog-settings',
            'reglog_google_section'
        );
        add_settings_field(
            'reglog_google_client_id',
            'Google Client ID',
            array($this, 'field_google_client_id'),
            'reglog-settings',
            'reglog_google_section'
        );
        add_settings_field(
            'reglog_google_client_secret',
            'Google Client Secret',
            array($this, 'field_google_client_secret'),
            'reglog-settings',
            'reglog_google_section'
        );

        add_settings_field(
            'reglog_sms_gateway',
            'SMS Gateway Provider',
            array($this, 'field_sms_gateway'),
            'reglog-settings',
            'reglog_sms_section'
        );
        add_settings_field(
            'reglog_otp_enabled',
            'OTP Verification',
            array($this, 'field_otp_enabled'),
            'reglog-settings',
            'reglog_sms_section'
        );

        add_settings_field(
            'reglog_sms_username',
            'Mobipace Username',
            array($this, 'field_sms_username'),
            'reglog-settings',
            'reglog_sms_section'
        );
        add_settings_field(
            'reglog_sms_password',
            'Mobipace Password',
            array($this, 'field_sms_password'),
            'reglog-settings',
            'reglog_sms_section'
        );
        add_settings_field(
            'reglog_sms_sender_name',
            'Mobipace Sender Name',
            array($this, 'field_sms_sender_name'),
            'reglog-settings',
            'reglog_sms_section'
        );

        add_settings_field(
            'reglog_farazsms_username',
            'فراز اس ام اس - نام کاربری',
            array($this, 'field_farazsms_username'),
            'reglog-settings',
            'reglog_sms_section'
        );
        add_settings_field(
            'reglog_farazsms_password',
            'فراز اس ام اس - رمز عبور',
            array($this, 'field_farazsms_password'),
            'reglog-settings',
            'reglog_sms_section'
        );
        add_settings_field(
            'reglog_farazsms_sender_number',
            'فراز اس ام اس - شماره خط ارسال',
            array($this, 'field_farazsms_sender_number'),
            'reglog-settings',
            'reglog_sms_section'
        );
        add_settings_field(
            'reglog_farazsms_api_key',
            'فراز اس ام اس - API Key (اختیاری)',
            array($this, 'field_farazsms_api_key'),
            'reglog-settings',
            'reglog_sms_section'
        );

        add_settings_field(
            'reglog_billing_phone_enabled',
            'افزودن شماره موبایل به صورتحساب',
            array($this, 'field_billing_phone_enabled'),
            'reglog-settings',
            'reglog_billing_section'
        );

        add_settings_field(
            'reglog_profile_phone_enabled',
            'نمایش شماره موبایل ثبت‌نام در ویرایش حساب کاربری',
            array($this, 'field_profile_phone_enabled'),
            'reglog-settings',
            'reglog_profile_section'
        );

        add_settings_field(
            'reglog_phone_required',
            'الزامی بودن شماره موبایل در ثبت‌نام',
            array($this, 'field_phone_required'),
            'reglog-settings',
            'reglog_general_section'
        );
        add_settings_field(
            'reglog_persian_mode_enabled',
            'حالت فارسی / راست‌چین (RTL)',
            array($this, 'field_persian_mode_enabled'),
            'reglog-settings',
            'reglog_general_section'
        );
    }

    public function field_sms_gateway()
    {
        $value = get_option('reglog_sms_gateway', 'mobipace');
        $gateways = Reglog_Sms_Gateway_Factory::get_gateway_labels();
    ?>
        <select name="reglog_sms_gateway" id="reglog_sms_gateway">
            <?php foreach ($gateways as $key => $label) : ?>
                <option value="<?php echo esc_attr($key); ?>" <?php selected($value, $key); ?>>
                    <?php echo esc_html($label); ?>
                </option>
            <?php endforeach; ?>
        </select>
        <p class="description">انتخاب پنل ارسال اس ام اس (قابل توسعه برای پنل‌های دیگر در آینده)</p>
    <?php
    }

    public function field_otp_enabled()
    {
        $value = get_option('reglog_otp_enabled', 'enabled');
    ?>
        <select name="reglog_otp_enabled" id="reglog_otp_enabled">
            <option value="enabled" <?php selected($value, 'enabled'); ?>>فعال (کد تایید ارسال می‌شود)</option>
            <option value="disabled" <?php selected($value, 'disabled'); ?>>غیرفعال (ثبت نام بدون کد تایید)</option>
        </select>
        <p class="description">در صورت غیرفعال بودن، کاربران با شماره موبایل ثبت‌نام می‌کنند اما کد تایید ارسال نمی‌شود و نیازی به وارد کردن آن نیست.</p>
    <?php
    }

    public function field_billing_phone_enabled()
    {
        $value = get_option('reglog_billing_phone_enabled', 'disabled');
    ?>
        <label for="reglog_billing_phone_enabled">
            <input type="checkbox" name="reglog_billing_phone_enabled" id="reglog_billing_phone_enabled" value="enabled" <?php checked($value, 'enabled'); ?>>
            فعال سازی افزودن شماره موبایل کاربر به فرم صورتحساب
        </label>
        <p class="description">
            با فعال کردن این گزینه، شماره موبایل ثبت‌نام کاربر به صورت فیلد «شماره موبایل ثبت‌نام» به فرم‌های صورتحساب افزوده می‌شود:<br>
            - فرم پیش‌فرض صورتحساب ووکامرس (Checkout)<br>
            - ویجت صورتحساب المنتور (Checkout Form / Billing Form)<br>
            توجه: این فیلد در فرم صورتحساب به‌صورت خالی نمایش داده می‌شود تا کاربر بتواند در صورت نیاز شماره دیگری وارد کند.
        </p>
    <?php
    }

    public function field_profile_phone_enabled()
    {
        $value = get_option('reglog_profile_phone_enabled', 'disabled');
    ?>
        <label for="reglog_profile_phone_enabled">
            <input type="checkbox" name="reglog_profile_phone_enabled" id="reglog_profile_phone_enabled" value="enabled" <?php checked($value, 'enabled'); ?>>
            فعال سازی نمایش و ویرایش شماره موبایل ثبت‌نام در صفحات ویرایش حساب کاربری
        </label>
        <p class="description">
            با فعال کردن این گزینه، فیلد «شماره موبایل ثبت‌نام» در صفحات زیر افزوده می‌شود و کاربر می‌تواند شماره موبایل خود را مشاهده و ویرایش کند:<br>
            - صفحه ویرایش پروفایل در پنل مدیریت وردپرس (User Profile)<br>
            - صفحه ویرایش اطلاعات حساب کاربری در ووکامرس (My Account → Edit Account)<br>
            - افزودن کاربر جدید و ویرایش کاربر در پنل ادمین توسط مدیر
        </p>
    <?php
    }

    public function field_phone_required()
    {
        $value = get_option('reglog_phone_required', 'disabled');
    ?>
        <label for="reglog_phone_required">
            <input type="checkbox" name="reglog_phone_required" id="reglog_phone_required" value="enabled" <?php checked($value, 'enabled'); ?>>
            فعال سازی الزامی بودن شماره موبایل در فرم ثبت‌نام
        </label>
        <p class="description">
            در صورت فعال بودن، کاربران حتما باید در فرم ثبت‌نام شماره موبایل را وارد کنند (فیلد شماره موبایل دیگر اختیاری نیست).
        </p>
    <?php
    }

    public function field_persian_mode_enabled()
    {
        $value = get_option('reglog_persian_mode_enabled', 'disabled');
    ?>
        <label for="reglog_persian_mode_enabled">
            <input type="checkbox" name="reglog_persian_mode_enabled" id="reglog_persian_mode_enabled" value="enabled" <?php checked($value, 'enabled'); ?>>
            فعال سازی حالت فارسی و راست‌چین (RTL) برای همه فرم‌ها
        </label>
        <p class="description">
            با فعال کردن این گزینه، همه فرم‌های ورود، ثبت‌نام و بازیابی رمز عبور به فارسی ترجمه شده و با چیدمان راست‌چین (RTL) نمایش داده می‌شوند.
        </p>
    <?php
    }

    public static function is_persian_mode()
    {
        return 'enabled' === get_option('reglog_persian_mode_enabled', 'disabled');
    }

    public static function is_phone_required()
    {
        return 'enabled' === get_option('reglog_phone_required', 'disabled');
    }

    public function field_sms_username()
    {
        $value = get_option('reglog_sms_username', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-mobipace">
            <input type="text" name="reglog_sms_username" id="reglog_sms_username" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        </div>
    <?php
    }

    public function field_sms_password()
    {
        $value = get_option('reglog_sms_password', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-mobipace">
            <input type="password" name="reglog_sms_password" id="reglog_sms_password" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        </div>
    <?php
    }

    public function field_sms_sender_name()
    {
        $value = get_option('reglog_sms_sender_name', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-mobipace">
            <input type="text" name="reglog_sms_sender_name" id="reglog_sms_sender_name" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        </div>
    <?php
    }

    public function field_farazsms_username()
    {
        $value = get_option('reglog_farazsms_username', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-farazsms" style="display:none;">
            <input type="text" name="reglog_farazsms_username" id="reglog_farazsms_username" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        </div>
    <?php
    }

    public function field_farazsms_password()
    {
        $value = get_option('reglog_farazsms_password', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-farazsms" style="display:none;">
            <input type="password" name="reglog_farazsms_password" id="reglog_farazsms_password" value="<?php echo esc_attr($value); ?>" class="regular-text" />
        </div>
    <?php
    }

    public function field_farazsms_sender_number()
    {
        $value = get_option('reglog_farazsms_sender_number', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-farazsms" style="display:none;">
            <input type="text" name="reglog_farazsms_sender_number" id="reglog_farazsms_sender_number" value="<?php echo esc_attr($value); ?>" class="regular-text" />
            <p class="description">مثال: 300012345</p>
        </div>
    <?php
    }

    public function field_farazsms_api_key()
    {
        $value = get_option('reglog_farazsms_api_key', '');
    ?>
        <div class="reglog-gateway-fields reglog-gateway-farazsms" style="display:none;">
            <input type="text" name="reglog_farazsms_api_key" id="reglog_farazsms_api_key" value="<?php echo esc_attr($value); ?>" class="regular-text" />
            <p class="description">اختیاری - در صورت دارا بودن API Key مستقیم از پنل فراز اس ام اس</p>
        </div>
    <?php
    }

    public function field_google_auth_enabled()
    {
        $value = get_option('reglog_google_auth_enabled', 'disabled');
    ?>
        <select name="reglog_google_auth_enabled" id="reglog_google_auth_enabled">
            <option value="disabled" <?php selected($value, 'disabled'); ?>>Disabled</option>
            <option value="enabled" <?php selected($value, 'enabled'); ?>>Enabled</option>
        </select>
    <?php
    }

    public function field_google_client_id()
    {
        $value = get_option('reglog_google_client_id', '');
    ?>
        <input type="text" name="reglog_google_client_id" id="reglog_google_client_id" value="<?php echo esc_attr($value); ?>" class="regular-text" />
    <?php
    }

    public function field_google_client_secret()
    {
        $value = get_option('reglog_google_client_secret', '');
    ?>
        <input type="password" name="reglog_google_client_secret" id="reglog_google_client_secret" value="<?php echo esc_attr($value); ?>" class="regular-text" />
    <?php
    }

    public function render_settings_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
    ?>
        <div class="wrap">
            <h1>RegLog Settings</h1>
            <form action="options.php" method="post">
                <?php
                settings_fields('reglog_settings_group');
                do_settings_sections('reglog-settings');
                submit_button();
                ?>
            </form>
        </div>
    <?php
    }

    public function render_sms_test_page()
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $sms = Reglog_Sms_Gateway_Factory::get_instance();
        $gateway_label = Reglog_Sms_Gateway_Factory::get_gateway_labels();
        $current_gateway = get_option('reglog_sms_gateway', 'mobipace');

        $balance = false;
        if ($sms && method_exists($sms, 'check_balance')) {
            $balance = $sms->check_balance();
        }

        $sent_message = '';
        $error_message = '';

        if (isset($_POST['send_test_sms'])) {
            check_admin_referer('reglog_test_sms_action', 'reglog_test_sms_nonce');
            $phone = sanitize_text_field($_POST['test_phone']);
            $code = rand(1000, 9999);

            if ($sms && $sms->send_verification_code($phone, $code)) {
                $sent_message = 'Test SMS sent successfully to ' . esc_html($phone) . ' with code ' . $code;
            } else {
                $error_message = 'Failed to send test SMS. Please check your settings.';
            }
        }
    ?>
        <div class="wrap">
            <h1>SMS Test & Balance</h1>

            <?php if ($sent_message) : ?>
                <div class="updated">
                    <p><?php echo esc_html($sent_message); ?></p>
                </div>
            <?php endif; ?>
            <?php if ($error_message) : ?>
                <div class="error">
                    <p><?php echo esc_html($error_message); ?></p>
                </div>
            <?php endif; ?>

            <div class="card">
                <h2>Gateway: <?php echo isset($gateway_label[$current_gateway]) ? esc_html($gateway_label[$current_gateway]) : esc_html($current_gateway); ?></h2>
                <p>Current Balance: <strong><?php echo $balance !== false ? esc_html($balance) : 'Error fetching balance'; ?></strong></p>
            </div>

            <div class="card">
                <h2>Send Test SMS</h2>
                <form method="post">
                    <?php wp_nonce_field('reglog_test_sms_action', 'reglog_test_sms_nonce'); ?>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="test_phone">Phone Number</label></th>
                            <td><input name="test_phone" type="text" id="test_phone" value="" class="regular-text" placeholder="e.g. 989123456789"></td>
                        </tr>
                    </table>
                    <p class="submit">
                        <input type="submit" name="send_test_sms" id="submit" class="button button-primary" value="Send Test SMS">
                    </p>
                </form>
            </div>
        </div>
        <style>
            .card {
                background: #fff;
                border: 1px solid #ccd0d4;
                border-radius: 4px;
                padding: 20px;
                margin-top: 20px;
                max-width: 600px;
            }
        </style>
<?php
    }
}

new Reglog_Admin_Settings();

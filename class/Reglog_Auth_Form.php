<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Factory.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Mobipace.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_FarazSms.php';
include_once REGLOG_DIR . 'class/Reglog_Admin_Settings.php';

class Reglog_Auth_Form
{

    public function __construct()
    {
        add_shortcode('reglog-login-form', array($this, 'reglog_render_login_form'));
        add_shortcode('reglog-register-form', array($this, 'reglog_render_register_form'));

        add_action('wp_enqueue_scripts', array($this, 'reglog_enqueue_scripts'));

        add_action('wp_ajax_nopriv_reglog_login', array($this, 'reglog_ajax_login'));
        add_action('wp_ajax_nopriv_reglog_register', array($this, 'reglog_ajax_register'));
        add_action('wp_ajax_nopriv_reglog_direct_reset_password', array($this, 'reglog_ajax_direct_reset_password'));
        add_action('wp_ajax_nopriv_reglog_send_otp', array($this, 'reglog_ajax_send_otp'));
    }

    public static function is_otp_enabled()
    {
        return 'enabled' === get_option('reglog_otp_enabled', 'enabled');
    }

    public static function is_phone_required()
    {
        return Reglog_Admin_Settings::is_phone_required();
    }

    public static function is_persian_mode()
    {
        return Reglog_Admin_Settings::is_persian_mode();
    }

    public static function get_text($key)
    {
        $persian = self::is_persian_mode();

        $strings = array(
            'logged_in_msg'      => $persian ? 'شما وارد شده‌اید.' : 'You are logged in.',
            'logout'             => $persian ? 'خروج' : 'Logout',
            'first_name'         => $persian ? 'نام' : 'First name',
            'last_name'          => $persian ? 'نام خانوادگی' : 'Last name',
            'email_optional'     => $persian ? 'ایمیل (اختیاری)' : 'Email (optional)',
            'email_or_phone'     => $persian ? 'ایمیل یا شماره موبایل' : 'Email or mobile phone',
            'phone'              => $persian ? 'شماره موبایل' : 'Mobile phone',
            'phone_required'     => $persian ? 'شماره موبایل' : 'Mobile phone (required)',
            'password'           => $persian ? 'رمز عبور' : 'Password',
            'new_password'       => $persian ? 'رمز عبور جدید' : 'New password',
            'confirm_password'   => $persian ? 'تکرار رمز عبور جدید' : 'Confirm new password',
            'verification_code'  => $persian ? 'کد تایید' : 'Verification Code',
            'sign_up'            => $persian ? 'ثبت‌نام' : 'Sign up',
            'log_in'             => $persian ? 'ورود' : 'Log in',
            'reset_password'     => $persian ? 'بازیابی رمز عبور' : 'Reset password',
            'back_to_login'      => $persian ? 'بازگشت به فرم ورود' : 'Back to login',
            'send_code'          => $persian ? 'ارسال کد' : 'Send Code',
            'sending'            => $persian ? 'در حال ارسال...' : 'Sending...',
            'resend_in'          => $persian ? 'ارسال مجدد پس از ' : 'Resend in ',
            'invalid_phone'      => $persian ? 'لطفا شماره موبایل معتبر وارد کنید.' : 'Please enter a valid phone number',
            'phone_required_msg' => $persian ? 'شماره موبایل الزامی است.' : 'Mobile phone is required.',
            'phone_verified'     => $persian ? 'شماره موبایل تایید شد (نیازی به کد تایید نیست).' : 'Phone number verified (OTP disabled)',
            'otp_sent'           => $persian ? 'کد تایید ارسال شد.' : 'Verification code sent',
            'otp_disabled_msg'   => $persian ? 'لطفا رمز عبور خود را برای ورود وارد کنید.' : 'Please enter your password to login',
            'otp_invalid'        => $persian ? 'کد تایید صحیح نیست.' : 'Invalid verification code',
            'sms_fail'           => $persian ? 'ارسال اس ام اس ناموفق بود.' : 'Failed to send SMS',
            'sms_not_configured' => $persian ? 'پنل اس ام اس تنظیم نشده است.' : 'SMS gateway not configured',
            'phone_not_found'    => $persian ? 'شماره موبایل پیدا نشد.' : 'Could not find a phone number',
            'email_not_found'    => $persian ? 'ایمیل پیدا نشد.' : 'Could not find an email',
            'otp_or_pass_required' => $persian ? 'لطفا کد تایید یا رمز عبور را وارد کنید.' : 'Verification code or password is required',
            'pass_or_otp_required' => $persian ? 'رمز عبور یا کد تایید الزامی است.' : 'Password or verification code is required',
            'wrong_creds'        => $persian ? 'نام کاربری یا رمز عبور اشتباه است.' : 'Wrong username or password',
            'login_success'      => $persian ? 'ورود شما با موفقیت انجام شد.' : 'Your login successfully',
            'email_or_phone_req' => $persian ? 'ایمیل یا شماره موبایل الزامی است.' : 'Email or mobile phone is required',
            'email_exists'       => $persian ? 'این ایمیل قبلا ثبت شده است.' : 'This email has already been registered.',
            'phone_exists'       => $persian ? 'این شماره موبایل قبلا ثبت شده است.' : 'This phone number is already registered.',
            'register_success'   => $persian ? 'ثبت‌نام با موفقیت انجام شد.' : 'Registration successful',
            'all_fields_required' => $persian ? 'تمام فیلدها الزامی هستند.' : 'All fields are required',
            'pass_short'         => $persian ? 'رمز عبور باید حداقل ۶ کاراکتر باشد.' : 'Password must be at least 6 characters long',
            'invalid_input'      => $persian ? 'لطفا ایمیل یا شماره موبایل معتبر وارد کنید.' : 'Please enter a valid email address or phone number',
            'user_not_found'     => $persian ? 'کاربری با این مشخصات پیدا نشد.' : 'No user with these specifications was found.',
            'pass_changed'       => $persian ? 'رمز عبور با موفقیت تغییر کرد. در حال بازگشت به فرم ورود...' : 'Password changed successfully. Returning to login form...',
            'pass_mismatch'      => $persian ? 'رمزهای عبور با هم مطابقت ندارند.' : 'Passwords do not match',
            'connection_error'   => $persian ? 'خطا در برقراری ارتباط.' : 'Connection error',
            'invalid_request'    => $persian ? 'درخواست معتبر نیست.' : 'Invalid request',
            'resetting_pass'     => $persian ? 'در حال بازیابی رمز عبور...' : 'Resetting password...',
            'pass_min_char'      => $persian ? 'رمز عبور باید حداقل ۶ کاراکتر باشد.' : 'Password must be at least 6 characters',
            'conn_error'         => $persian ? 'خطا در ارسال درخواست.' : 'Error sending request',
        );

        return isset($strings[$key]) ? $strings[$key] : $key;
    }

    public static function get_all_texts_for_js()
    {
        return array(
            'invalid_phone'       => self::get_text('invalid_phone'),
            'phone_required_msg'  => self::get_text('phone_required_msg'),
            'phone_verified'      => self::get_text('phone_verified'),
            'otp_sent'            => self::get_text('otp_sent'),
            'otp_disabled_msg'    => self::get_text('otp_disabled_msg'),
            'sms_fail'            => self::get_text('sms_fail'),
            'sending'             => self::get_text('sending'),
            'send_code'           => self::get_text('send_code'),
            'resend_in'           => self::get_text('resend_in'),
            'pass_mismatch'       => self::get_text('pass_mismatch'),
            'pass_min_char'       => self::get_text('pass_min_char'),
            'resetting_pass'      => self::get_text('resetting_pass'),
            'connection_error'    => self::get_text('conn_error'),
        );
    }

    public function reglog_ajax_send_otp()
    {
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';

        if (empty($phone) || !preg_match('/^\d{10,15}$/', $phone)) {
            wp_send_json_error(array('message' => self::get_text('invalid_phone')));
            return;
        }

        if (!self::is_otp_enabled()) {
            wp_send_json_success(array(
                'message'      => self::get_text('phone_verified'),
                'otp_disabled' => true,
            ));
            return;
        }

        $sms = Reglog_Sms_Gateway_Factory::get_instance();

        if (!$sms) {
            wp_send_json_error(array('message' => self::get_text('sms_not_configured')));
            return;
        }

        $code = rand(100000, 999999);
        set_transient('reglog_otp_' . $phone, $code, 5 * MINUTE_IN_SECONDS);

        if ($sms->send_verification_code($phone, $code)) {
            wp_send_json_success(array('message' => self::get_text('otp_sent')));
        } else {
            wp_send_json_error(array('message' => self::get_text('sms_fail')));
        }
    }

    public function reglog_enqueue_scripts()
    {
        wp_enqueue_style('reglog-auth-css', REGLOG_ASSETS_URL . 'css/reglog-auth.css', array(), '1.0');
        wp_enqueue_style('reglog-animate-css', REGLOG_ASSETS_URL . 'css/animate.min.css', array(), '1.0');
        wp_enqueue_style('reglog-sweetalert-css', REGLOG_ASSETS_URL . 'css/sweetalert2.css', array(), '1.0');

        wp_enqueue_script('reglog-auth-js', REGLOG_ASSETS_URL . 'js/reglog-auth.js', array('jquery'), '1.0', true);
        wp_enqueue_script('reglog-sweetalert', REGLOG_ASSETS_URL . 'js/sweetalert2.js', array('jquery'), '1.0', true);

        wp_localize_script('reglog-auth-js', 'customAuth', array(
            'ajax_url'     => admin_url('admin-ajax.php'),
            'redirect_url' => home_url()
        ));

        wp_localize_script('reglog-auth-js', 'reglog_ajax', array(
            'ajax_url'        => admin_url('admin-ajax.php'),
            'nonce'           => wp_create_nonce('reglog_nonce'),
            'otp_enabled'     => self::is_otp_enabled(),
            'persian_mode'    => self::is_persian_mode(),
            'phone_required'  => self::is_phone_required(),
            'i18n'            => self::get_all_texts_for_js(),
        ));
    }

    public function reglog_render_login_form()
    {
        ob_start();

        if (is_user_logged_in()) {
            echo '<p>' . esc_html(self::get_text('logged_in_msg')) . ' <a href="' . wp_logout_url(home_url()) . '">' . esc_html(self::get_text('logout')) . '</a></p>';
        } else {
            include REGLOG_DIR . 'view/login-form.php';
        }

        return ob_get_clean();
    }

    public function reglog_render_register_form()
    {
        ob_start();

        if (is_user_logged_in()) {
            return false;
        } else {
            include REGLOG_DIR . 'view/register-form.php';
        }

        return ob_get_clean();
    }

    public function reglog_ajax_login()
    {
        $username_or_phone = isset($_POST['login_email_phone']) ? sanitize_text_field($_POST['login_email_phone']) : '';
        $password = isset($_POST['login_password']) ? $_POST['login_password'] : '';
        $otp = isset($_POST['login_otp']) ? sanitize_text_field($_POST['login_otp']) : '';

        $user_login = $username_or_phone;

        if (preg_match('/^\d{10,15}$/', $username_or_phone)) {
            $users = get_users(array(
                'meta_key'   => 'phone_number',
                'meta_value' => $username_or_phone,
                'number'     => 1
            ));
            if (!empty($users)) {
                $user_login = $users[0]->user_login;

                if (self::is_otp_enabled()) {
                    if ($otp) {
                        $stored_otp = get_transient('reglog_otp_' . $username_or_phone);
                        if ($otp != $stored_otp) {
                            wp_send_json_error(array('message' => self::get_text('otp_invalid')));
                            return;
                        }
                        delete_transient('reglog_otp_' . $username_or_phone);
                    } else {
                        if (empty($password)) {
                            wp_send_json_error(array('message' => self::get_text('otp_or_pass_required')));
                            return;
                        }
                    }
                }
            } else {
                wp_send_json_error(array('message' => self::get_text('phone_not_found')));
                return;
            }
        } else if (is_email($username_or_phone)) {
            $user = get_user_by('email', $username_or_phone);
            if ($user) {
                $user_login = $user->user_login;
            } else {
                wp_send_json_error(array('message' => self::get_text('email_not_found')));
                return;
            }
        }

        if (empty($password) && self::is_otp_enabled() && empty($otp)) {
            wp_send_json_error(array('message' => self::get_text('pass_or_otp_required')));
            return;
        }

        if (!empty($password)) {
            $creds = array(
                'user_login'    => $user_login,
                'user_password' => $password,
                'remember'      => true
            );
            $user = wp_signon($creds, false);
        } else {
            $user = get_user_by('login', $user_login);
            if ($user) {
                wp_set_current_user($user->ID);
                wp_set_auth_cookie($user->ID);
            } else {
                $user = new WP_Error('invalid_user', 'User not found');
            }
        }

        if (is_wp_error($user)) {
            wp_send_json_error(array('message' => self::get_text('wrong_creds')));
        } else {
            wp_send_json_success(array('message' => self::get_text('login_success'), 'redirect' => home_url()));
        }
    }

    public function reglog_ajax_register()
    {
        $first_name = isset($_POST['reg_first_name']) ? sanitize_text_field($_POST['reg_first_name']) : '';
        $last_name = isset($_POST['reg_last_name']) ? sanitize_text_field($_POST['reg_last_name']) : '';
        $email = isset($_POST['reg_email']) ? sanitize_email($_POST['reg_email']) : '';
        $phone = isset($_POST['reg_phone']) ? sanitize_text_field($_POST['reg_phone']) : '';
        $password = isset($_POST['reg_password']) ? $_POST['reg_password'] : '';
        $otp = isset($_POST['reg_otp']) ? sanitize_text_field($_POST['reg_otp']) : '';

        if (empty($email) && empty($phone)) {
            if (self::is_phone_required()) {
                wp_send_json_error(array('message' => self::get_text('phone_required_msg')));
            } else {
                wp_send_json_error(array('message' => self::get_text('email_or_phone_req')));
            }
            return;
        }

        if (self::is_phone_required() && empty($phone)) {
            wp_send_json_error(array('message' => self::get_text('phone_required_msg')));
            return;
        }

        if (!empty($phone)) {
            if (!preg_match('/^\d{10,15}$/', $phone)) {
                wp_send_json_error(array('message' => self::get_text('invalid_phone')));
                return;
            }

            if (self::is_otp_enabled()) {
                $stored_otp = get_transient('reglog_otp_' . $phone);
                if (!$otp || $otp != $stored_otp) {
                    wp_send_json_error(array('message' => self::get_text('otp_invalid')));
                    return;
                }
                delete_transient('reglog_otp_' . $phone);
            }

            $existing_phone_user = get_users(array(
                'meta_key'   => 'phone_number',
                'meta_value' => $phone,
                'number'     => 1
            ));
            if (!empty($existing_phone_user)) {
                wp_send_json_error(array('message' => self::get_text('phone_exists')));
                return;
            }
        }

        if (!empty($email) && email_exists($email)) {
            wp_send_json_error(array('message' => self::get_text('email_exists')));
            return;
        }

        $username_base = sanitize_user(strtolower($first_name . '_' . $last_name));
        if (empty($username_base)) {
            $username_base = 'user_' . strtolower(wp_generate_password(6, false));
        }

        $username = $username_base;
        $counter = 1;
        while (username_exists($username)) {
            $username = $username_base . '_' . $counter;
            $counter++;
        }

        $user_data = array(
            'user_login' => $username,
            'user_pass'  => $password,
            'user_email' => !empty($email) ? $email : '',
            'first_name' => $first_name,
            'last_name'  => $last_name
        );

        $user_id = wp_insert_user($user_data);

        if (!is_wp_error($user_id)) {
            if (!empty($phone)) {
                update_user_meta($user_id, 'phone_number', $phone);
            }

            if (!empty($email) && !empty($phone)) {
                update_user_meta($user_id, 'registration_type', 'email_and_phone');
            } elseif (!empty($email)) {
                update_user_meta($user_id, 'registration_type', 'email_only');
            } elseif (!empty($phone)) {
                update_user_meta($user_id, 'registration_type', 'phone_only');
            }
        }

        if (is_wp_error($user_id)) {
            wp_send_json_error(array('message' => $user_id->get_error_message()));
        } else {
            wp_set_current_user($user_id);
            wp_set_auth_cookie($user_id);
            wp_send_json_success(array('message' => self::get_text('register_success'), 'redirect' => home_url()));
        }
    }

    public function reglog_ajax_direct_reset_password()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'reglog_nonce')) {
            wp_send_json_error(array('message' => self::get_text('invalid_request')));
            return;
        }

        $username_or_phone = isset($_POST['username']) ? sanitize_text_field($_POST['username']) : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';

        if (empty($username_or_phone) || empty($new_password)) {
            wp_send_json_error(array('message' => self::get_text('all_fields_required')));
            return;
        }

        if (strlen($new_password) < 6) {
            wp_send_json_error(array('message' => self::get_text('pass_short')));
            return;
        }

        $user = null;

        if (preg_match('/^\d{10,15}$/', $username_or_phone)) {
            $users = get_users(array(
                'meta_key'   => 'phone_number',
                'meta_value' => $username_or_phone,
                'number'     => 1
            ));
            if (!empty($users)) {
                $user = $users[0];
            }
        } else if (is_email($username_or_phone)) {
            $user = get_user_by('email', $username_or_phone);
        } else {
            wp_send_json_error(array('message' => self::get_text('invalid_input')));
            return;
        }

        if (!$user) {
            wp_send_json_error(array('message' => self::get_text('user_not_found')));
            return;
        }

        wp_set_password($new_password, $user->ID);

        wp_send_json_success(array(
            'message' => self::get_text('pass_changed')
        ));
    }
}

new Reglog_Auth_Form();

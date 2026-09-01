<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Factory.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Mobipace.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_FarazSms.php';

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

    public function reglog_ajax_send_otp()
    {
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';

        if (empty($phone) || !preg_match('/^\d{10,15}$/', $phone)) {
            wp_send_json_error(array('message' => 'Invalid phone number'));
            return;
        }

        if (!self::is_otp_enabled()) {
            wp_send_json_success(array(
                'message' => 'OTP is disabled',
                'otp_disabled' => true,
            ));
            return;
        }

        $sms = Reglog_Sms_Gateway_Factory::get_instance();

        if (!$sms) {
            wp_send_json_error(array('message' => 'SMS gateway not configured'));
            return;
        }

        $code = rand(100000, 999999);
        set_transient('reglog_otp_' . $phone, $code, 5 * MINUTE_IN_SECONDS);

        if ($sms->send_verification_code($phone, $code)) {
            wp_send_json_success(array('message' => 'Verification code sent'));
        } else {
            wp_send_json_error(array('message' => 'Failed to send SMS'));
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
            'ajax_url' => admin_url('admin-ajax.php'),
            'redirect_url' => home_url()
        ));

        wp_localize_script('reglog-auth-js', 'reglog_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('reglog_nonce'),
            'otp_enabled' => self::is_otp_enabled(),
        ));
    }

    public function reglog_render_login_form()
    {
        ob_start();

        if (is_user_logged_in()) {
            echo '<p>You are logged in. <a href="' . wp_logout_url(home_url()) . '">Logout</a></p>';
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
                'meta_key' => 'phone_number',
                'meta_value' => $username_or_phone,
                'number' => 1
            ));
            if (!empty($users)) {
                $user_login = $users[0]->user_login;

                if (self::is_otp_enabled()) {
                    if ($otp) {
                        $stored_otp = get_transient('reglog_otp_' . $username_or_phone);
                        if ($otp != $stored_otp) {
                            wp_send_json_error(array('message' => 'Invalid verification code'));
                            return;
                        }
                        delete_transient('reglog_otp_' . $username_or_phone);
                    } else {
                        if (empty($password)) {
                            wp_send_json_error(array('message' => 'Verification code or password is required'));
                            return;
                        }
                    }
                }
            } else {
                wp_send_json_error(array('message' => 'Could not find a phone number'));
                return;
            }
        } else if (is_email($username_or_phone)) {
            $user = get_user_by('email', $username_or_phone);
            if ($user) {
                $user_login = $user->user_login;
            } else {
                wp_send_json_error(array('message' => 'Could not find an email'));
                return;
            }
        }

        if (empty($password) && self::is_otp_enabled() && empty($otp)) {
            wp_send_json_error(array('message' => 'Password or verification code is required'));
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
            wp_send_json_error(array('message' => 'Wrong username or password'));
        } else {
            wp_send_json_success(array('message' => 'Your login successfully', 'redirect' => home_url()));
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
            wp_send_json_error(array('message' => 'Email or mobile phone is required'));
            return;
        }

        if (!empty($phone)) {
            if (!preg_match('/^\d{10,15}$/', $phone)) {
                wp_send_json_error(array('message' => 'Invalid phone number'));
                return;
            }

            if (self::is_otp_enabled()) {
                $stored_otp = get_transient('reglog_otp_' . $phone);
                if (!$otp || $otp != $stored_otp) {
                    wp_send_json_error(array('message' => 'Invalid verification code'));
                    return;
                }
                delete_transient('reglog_otp_' . $phone);
            }

            $existing_phone_user = get_users(array(
                'meta_key' => 'phone_number',
                'meta_value' => $phone,
                'number' => 1
            ));
            if (!empty($existing_phone_user)) {
                wp_send_json_error(array('message' => 'This phone number is already registered.'));
                return;
            }
        }

        if (!empty($email) && email_exists($email)) {
            wp_send_json_error(array('message' => 'This email has already been registered.'));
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
            wp_send_json_success(array('message' => 'Registration successful', 'redirect' => home_url()));
        }
    }

    public function reglog_ajax_direct_reset_password()
    {
        if (!isset($_POST['nonce']) || !wp_verify_nonce($_POST['nonce'], 'reglog_nonce')) {
            wp_send_json_error(array('message' => 'Invalid request'));
            return;
        }

        $username_or_phone = isset($_POST['username']) ? sanitize_text_field($_POST['username']) : '';
        $new_password = isset($_POST['new_password']) ? $_POST['new_password'] : '';

        if (empty($username_or_phone) || empty($new_password)) {
            wp_send_json_error(array('message' => 'All fields are required'));
            return;
        }

        if (strlen($new_password) < 6) {
            wp_send_json_error(array('message' => 'Password must be at least 6 characters long'));
            return;
        }

        $user = null;

        if (preg_match('/^\d{10,15}$/', $username_or_phone)) {
            $users = get_users(array(
                'meta_key' => 'phone_number',
                'meta_value' => $username_or_phone,
                'number' => 1
            ));
            if (!empty($users)) {
                $user = $users[0];
            }
        } else if (is_email($username_or_phone)) {
            $user = get_user_by('email', $username_or_phone);
        } else {
            wp_send_json_error(array('message' => 'Please enter a valid email address or phone number'));
            return;
        }

        if (!$user) {
            wp_send_json_error(array('message' => 'No user with these specifications was found.'));
            return;
        }

        wp_set_password($new_password, $user->ID);

        wp_send_json_success(array(
            'message' => 'Password changed successfully. Returning to login form...'
        ));
    }
}

new Reglog_Auth_Form();

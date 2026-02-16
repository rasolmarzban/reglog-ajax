<?php

if (! defined('ABSPATH')) exit;

class Reglog_Auth_Form
{

    public function __construct()
    {
        // Shortcode to display form
        add_shortcode('reglog-login-form', array($this, 'reglog_render_login_form'));
        add_shortcode('reglog-register-form', array($this, 'reglog_render_register_form'));



        // Load JS for AJAX
        add_action('wp_enqueue_scripts', array($this, 'reglog_enqueue_scripts'));

        // AJAX endpoints (logged-out users)
        add_action('wp_ajax_nopriv_reglog_login', array($this, 'reglog_ajax_login'));
        add_action('wp_ajax_nopriv_reglog_register', array($this, 'reglog_ajax_register'));
        add_action('wp_ajax_nopriv_reglog_direct_reset_password', array($this, 'reglog_ajax_direct_reset_password'));
    }

    // Enqueue JavaScript file for AJAX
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
            'nonce' => wp_create_nonce('reglog_nonce')
        ));
    }

    // Render HTML form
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

    // Render HTML form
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



    // AJAX: Handle login request
    public function reglog_ajax_login()
    {
        $username_or_phone = sanitize_text_field($_POST['login_email_phone']);
        $password = $_POST['login_password'];

        $user_login = $username_or_phone;

        // If it's a phone number, find corresponding user
        if (preg_match('/^\d{10,15}$/', $username_or_phone)) {
            $users = get_users(array(
                'meta_key' => 'phone_number',
                'meta_value' => $username_or_phone,
                'number' => 1
            ));
            if (!empty($users)) {
                $user_login = $users[0]->user_login;
            } else {
                wp_send_json_error(array('message' => 'Could not find a phone number'));
                return;
            }
        } else if (is_email($username_or_phone)) {
            // If it's an email, find user by email
            $user = get_user_by('email', $username_or_phone);
            if ($user) {
                $user_login = $user->user_login;
            } else {
                wp_send_json_error(array('message' => 'Could not find an email'));
                return;
            }
        }

        $creds = array(
            'user_login'    => $user_login,
            'user_password' => $password,
            'remember'      => true
        );

        $user = wp_signon($creds, false);

        if (is_wp_error($user)) {
            wp_send_json_error(array('message' => 'Wrong username or password'));
        } else {
            wp_send_json_success(array('message' => 'Your login successfully', 'redirect' => home_url()));
        }
    }

    // AJAX: Handle register request
    public function reglog_ajax_register()
    {
        $first_name = sanitize_text_field($_POST['reg_first_name']);
        $last_name = sanitize_text_field($_POST['reg_last_name']);
        $email = sanitize_email($_POST['reg_email']);
        $phone = sanitize_text_field($_POST['reg_phone']);
        $password = $_POST['reg_password'];

        if (empty($email) && empty($phone)) {
            wp_send_json_error(array('message' => 'Email or mobile phone is required'));
            return;
        }

        if (!empty($phone)) {
            if (!preg_match('/^\d{10,15}$/', $phone)) {
                wp_send_json_error(array('message' => 'Invalid phone number'));
                return;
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

        $username = sanitize_user(strtolower($first_name . '_' . $last_name));

        // Create user data
        $user_data = array(
            'user_login' => $username,
            'user_pass' => $password,
            'user_email' => !empty($email) ? $email : '',
            'first_name' => $first_name,
            'last_name' => $last_name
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
            // Set user as current and authenticate
            wp_set_current_user($user_id);
            wp_set_auth_cookie($user_id);
            wp_send_json_success(array('message' => 'Registration successful', 'redirect' => home_url()));
        }
    }

    // AJAX: Handle direct reset password request
    public function reglog_ajax_direct_reset_password()
    {
        // Verify nonce for security
        if (!wp_verify_nonce($_POST['nonce'], 'reglog_nonce')) {
            wp_send_json_error(array('message' => 'Invalid request'));
            return;
        }

        $username_or_phone = sanitize_text_field($_POST['username']);
        $new_password = $_POST['new_password'];

        if (empty($username_or_phone) || empty($new_password)) {
            wp_send_json_error(array('message' => 'All fields are required'));
            return;
        }

        // Validate password length
        if (strlen($new_password) < 6) {
            wp_send_json_error(array('message' => 'Password must be at least 6 characters long'));
            return;
        }

        $user = null;

        // Check if it's a phone number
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
            // If it's an email
            $user = get_user_by('email', $username_or_phone);
        } else {
            wp_send_json_error(array('message' => 'Please enter a valid email address or phone number'));
            return;
        }

        if (!$user) {
            wp_send_json_error(array('message' => 'No user with these specifications was found.'));
            return;
        }

        // Reset the password directly
        wp_set_password($new_password, $user->ID);

        wp_send_json_success(array(
            'message' => 'Password changed successfully. Returning to login form...'
        ));
    }
}

new Reglog_Auth_Form();

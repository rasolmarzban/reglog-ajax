<?php

if (! defined('ABSPATH')) exit;

class Reglog_Google_Auth
{
    public static function is_enabled()
    {
        $value = get_option('reglog_google_auth_enabled', 'disabled');
        $client_id = trim(get_option('reglog_google_client_id', ''));
        $client_secret = trim(get_option('reglog_google_client_secret', ''));
        return $value === 'enabled' && $client_id !== '' && $client_secret !== '';
    }

    public static function get_client_id()
    {
        return trim(get_option('reglog_google_client_id', ''));
    }

    public static function get_client_secret()
    {
        return trim(get_option('reglog_google_client_secret', ''));
    }

    public static function get_redirect_uri()
    {
        return home_url('/?reglog_google_callback=1');
    }

    public static function get_auth_url($mode = 'login')
    {
        $client_id = self::get_client_id();
        $redirect_uri = self::get_redirect_uri();
        $scope = 'openid email profile';
        $state = $mode;

        $args = array(
            'client_id' => $client_id,
            'redirect_uri' => $redirect_uri,
            'response_type' => 'code',
            'scope' => $scope,
            'access_type' => 'online',
            'include_granted_scopes' => 'true',
            'state' => $state,
            'prompt' => 'select_account',
        );

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($args);
    }

    public static function render_login_button()
    {
        if (!self::is_enabled()) {
            return '';
        }

        $url = self::get_auth_url('login');
        $icon = REGLOG_ASSETS_URL . 'img/icons8-google-96.png';

        return '<div class="reglog-google-auth"><a href="' . esc_url($url) . '" class="reglog-google-login-button"><img src="' . esc_url($icon) . '" alt="Google logo" class="reglog-google-icon" /><span>Continue with Google</span></a></div>';
    }

    public static function render_register_button()
    {
        if (!self::is_enabled()) {
            return '';
        }

        $url = self::get_auth_url('register');

        $icon = REGLOG_ASSETS_URL . 'img/icons8-google-96.png';

        return '<div class="reglog-google-auth"><a href="' . esc_url($url) . '" class="reglog-google-register-button"><img src="' . esc_url($icon) . '" alt="Google logo" class="reglog-google-icon" /><span>Sign up with Google</span></a></div>';
    }

    public static function init()
    {
        add_action('init', array(__CLASS__, 'handle_callback'));
    }

    public static function handle_callback()
    {
        if (!isset($_GET['reglog_google_callback']) || $_GET['reglog_google_callback'] !== '1') {
            return;
        }

        if (!self::is_enabled()) {
            wp_redirect(home_url());
            exit;
        }

        if (!isset($_GET['code'])) {
            wp_redirect(home_url());
            exit;
        }

        $mode = isset($_GET['state']) ? sanitize_text_field(wp_unslash($_GET['state'])) : 'login';

        $client_id = self::get_client_id();
        $client_secret = self::get_client_secret();
        $redirect_uri = self::get_redirect_uri();

        $response = wp_remote_post('https://oauth2.googleapis.com/token', array(
            'body' => array(
                'code' => sanitize_text_field(wp_unslash($_GET['code'])),
                'client_id' => $client_id,
                'client_secret' => $client_secret,
                'redirect_uri' => $redirect_uri,
                'grant_type' => 'authorization_code',
            ),
            'timeout' => 15,
        ));

        if (is_wp_error($response)) {
            wp_redirect(home_url());
            exit;
        }

        $code = wp_remote_retrieve_response_code($response);
        if ($code !== 200) {
            wp_redirect(home_url());
            exit;
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        if (!is_array($data) || !isset($data['access_token'])) {
            wp_redirect(home_url());
            exit;
        }

        $user_info_response = wp_remote_get('https://www.googleapis.com/oauth2/v2/userinfo?access_token=' . urlencode($data['access_token']), array(
            'timeout' => 15,
        ));

        if (is_wp_error($user_info_response)) {
            wp_redirect(home_url());
            exit;
        }

        $user_body = wp_remote_retrieve_body($user_info_response);
        $user_data = json_decode($user_body, true);

        if (!is_array($user_data) || !isset($user_data['id'])) {
            wp_redirect(home_url());
            exit;
        }

        $google_id = $user_data['id'];
        $email = isset($user_data['email']) ? $user_data['email'] : '';
        $first_name = isset($user_data['given_name']) ? $user_data['given_name'] : '';
        $last_name = isset($user_data['family_name']) ? $user_data['family_name'] : '';

        $users = get_users(array(
            'meta_key' => 'google_id',
            'meta_value' => $google_id,
            'number' => 1,
        ));

        $user = null;

        if (!empty($users)) {
            $user = $users[0];
        } elseif ($email !== '') {
            $user = get_user_by('email', $email);
        }

        if (!$user && $mode === 'register' && $email !== '') {
            $username_base = sanitize_user(current(explode('@', $email)));
            if ($username_base === '') {
                $username_base = 'google_' . substr($google_id, 0, 10);
            }

            $username = $username_base;
            $suffix = 1;
            while (username_exists($username)) {
                $username = $username_base . '_' . $suffix;
                $suffix++;
            }

            $password = wp_generate_password(32);

            $user_id = wp_insert_user(array(
                'user_login' => $username,
                'user_pass' => $password,
                'user_email' => $email,
                'first_name' => $first_name,
                'last_name' => $last_name,
            ));

            if (!is_wp_error($user_id)) {
                $user = get_user_by('id', $user_id);
            }
        }

        if (!$user) {
            wp_redirect(home_url());
            exit;
        }

        update_user_meta($user->ID, 'google_id', $google_id);

        wp_set_current_user($user->ID);
        wp_set_auth_cookie($user->ID);

        wp_redirect(home_url());
        exit;
    }
}

Reglog_Google_Auth::init();

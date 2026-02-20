<?php

if (! defined('ABSPATH')) exit;

class Reglog_Admin_Settings
{
    public function __construct()
    {
        if (is_admin()) {
            add_action('admin_menu', array($this, 'add_menu'));
            add_action('admin_init', array($this, 'register_settings'));
        }
    }

    public function add_menu()
    {
        add_options_page(
            'RegLog Settings',
            'RegLog',
            'manage_options',
            'reglog-settings',
            array($this, 'render_settings_page')
        );
    }

    public function register_settings()
    {
        register_setting('reglog_settings_group', 'reglog_google_auth_enabled');
        register_setting('reglog_settings_group', 'reglog_google_client_id');
        register_setting('reglog_settings_group', 'reglog_google_client_secret');

        add_settings_section(
            'reglog_google_section',
            'Google authentication',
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
}

new Reglog_Admin_Settings();

<?php

if (! defined('ABSPATH')) exit;

class Reglog_User_Admin
{
    public function __construct()
    {
        if (is_admin()) {
            add_filter('manage_users_columns', array($this, 'add_phone_column'));
            add_action('manage_users_custom_column', array($this, 'render_phone_column'), 10, 3);
        }
    }

    public function add_phone_column($columns)
    {
        $columns['phone_number'] = 'Mobile phone';
        return $columns;
    }

    public function render_phone_column($output, $column_name, $user_id)
    {
        if ($column_name === 'phone_number') {
            $phone = get_user_meta($user_id, 'phone_number', true);
            if ($phone) {
                return esc_html($phone);
            }
            return '';
        }

        return $output;
    }
}

new Reglog_User_Admin();

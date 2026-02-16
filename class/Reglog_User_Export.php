<?php

if (! defined('ABSPATH')) exit;

class Reglog_User_Export
{
    public function __construct()
    {
        if (is_admin()) {
            add_action('restrict_manage_users', array($this, 'add_export_button'));
            add_action('admin_post_reglog_export_users', array($this, 'handle_export'));
        }
    }

    public function add_export_button($which)
    {
        if ($which !== 'top') {
            return;
        }

        if (! current_user_can('list_users')) {
            return;
        }

        $url = wp_nonce_url(admin_url('admin-post.php?action=reglog_export_users'), 'reglog_export_users');

        echo '<a href="' . esc_url($url) . '" class="button" style="margin-left:8px;">Export users (Excel)</a>';
    }

    public function handle_export()
    {
        if (! current_user_can('list_users')) {
            wp_die(__('You do not have permission to export users.', 'reglog'));
        }

        if (! isset($_GET['_wpnonce']) || ! wp_verify_nonce($_GET['_wpnonce'], 'reglog_export_users')) {
            wp_die(__('Invalid export request.', 'reglog'));
        }

        $filename = 'users-export-' . date('Y-m-d') . '.csv';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);

        $output = fopen('php://output', 'w');

        fputcsv($output, array('ID', 'Username', 'Email', 'First name', 'Last name', 'Mobile phone', 'Registration type', 'Registered'));

        $args = array(
            'fields' => array('ID', 'user_login', 'user_email', 'user_registered'),
            'number' => -1,
        );

        $user_query = new WP_User_Query($args);
        $users = $user_query->get_results();

        if (! empty($users)) {
            foreach ($users as $user) {
                $first_name = get_user_meta($user->ID, 'first_name', true);
                $last_name = get_user_meta($user->ID, 'last_name', true);
                $phone = get_user_meta($user->ID, 'phone_number', true);
                $registration_type = get_user_meta($user->ID, 'registration_type', true);

                fputcsv($output, array(
                    $user->ID,
                    $user->user_login,
                    $user->user_email,
                    $first_name,
                    $last_name,
                    $phone,
                    $registration_type,
                    $user->user_registered,
                ));
            }
        }

        fclose($output);
        exit;
    }
}

new Reglog_User_Export();


<?php

if (! defined('ABSPATH')) exit;

class Reglog_User_Admin
{
    const META_KEY = 'phone_number';
    const FIELD_LABEL = 'شماره موبایل ثبت‌نام';

    public function __construct()
    {
        if (is_admin()) {
            add_filter('manage_users_columns', array($this, 'add_phone_column'));
            add_action('manage_users_custom_column', array($this, 'render_phone_column'), 10, 3);
        }

        if (!$this->is_enabled()) {
            return;
        }

        add_action('show_user_profile', array($this, 'render_profile_field'));
        add_action('edit_user_profile', array($this, 'render_profile_field'));
        add_action('user_new_form', array($this, 'render_profile_field'));

        add_action('personal_options_update', array($this, 'save_profile_field'));
        add_action('edit_user_profile_update', array($this, 'save_profile_field'));
        add_action('user_register', array($this, 'save_profile_field'));

        add_action('woocommerce_edit_account_form', array($this, 'render_woocommerce_edit_account_field'), 20);
        add_action('woocommerce_save_account_details', array($this, 'save_woocommerce_edit_account_field'));
    }

    public static function is_enabled()
    {
        return 'enabled' === get_option('reglog_profile_phone_enabled', 'disabled');
    }

    public function add_phone_column($columns)
    {
        $columns['phone_number'] = 'Mobile phone';
        return $columns;
    }

    public function render_phone_column($output, $column_name, $user_id)
    {
        if ($column_name === 'phone_number') {
            $phone = get_user_meta($user_id, self::META_KEY, true);
            if ($phone) {
                return esc_html($phone);
            }
            return '';
        }

        return $output;
    }

    public function render_profile_field($user)
    {
        $user_id = is_object($user) && isset($user->ID) ? $user->ID : 0;
        $phone = $user_id ? get_user_meta($user_id, self::META_KEY, true) : '';
?>
        <h2><?php esc_html_e('اطلاعات ثبت‌نام موبایل', 'reglog'); ?></h2>
        <table class="form-table" role="presentation">
            <tr class="user-phone-number-wrap">
                <th><label for="reglog_phone_number"><?php esc_html_e(self::FIELD_LABEL, 'reglog'); ?></label></th>
                <td>
                    <input type="tel"
                           name="reglog_phone_number"
                           id="reglog_phone_number"
                           value="<?php echo esc_attr($phone); ?>"
                           class="regular-text"
                           pattern="\d{10,15}"
                           placeholder="مثال: 989123456789" />
                    <p class="description"><?php esc_html_e('شماره موبایلی که کاربر با آن در سایت ثبت‌نام کرده است. این فیلد قابل ویرایش است.', 'reglog'); ?></p>
                </td>
            </tr>
        </table>
<?php
    }

    public function save_profile_field($user_id)
    {
        if (!current_user_can('edit_user', $user_id)) {
            return;
        }

        if (!isset($_POST['_wpnonce']) || !isset($_POST['action'])) {
            // Optional: skip nonce check for new user form if not available
        }

        if (isset($_POST['reglog_phone_number'])) {
            $phone = sanitize_text_field($_POST['reglog_phone_number']);
            $phone = preg_replace('/[^0-9]/', '', $phone);

            if ($phone === '') {
                delete_user_meta($user_id, self::META_KEY);
            } elseif (preg_match('/^\d{10,15}$/', $phone)) {
                $existing = get_users(array(
                    'meta_key'    => self::META_KEY,
                    'meta_value'  => $phone,
                    'number'      => 1,
                    'exclude'     => array($user_id),
                ));
                if (empty($existing)) {
                    update_user_meta($user_id, self::META_KEY, $phone);
                }
            }
        }
    }

    public function render_woocommerce_edit_account_field()
    {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return;
        }

        $phone = get_user_meta($user_id, self::META_KEY, true);
?>
        <fieldset>
            <legend><?php esc_html_e('اطلاعات موبایل', 'reglog'); ?></legend>
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide">
                <label for="account_phone_number"><?php esc_html_e(self::FIELD_LABEL, 'reglog'); ?>&nbsp;<span class="optional">(<?php esc_html_e('اختیاری', 'woocommerce'); ?>)</span></label>
                <input type="tel"
                       class="woocommerce-Input woocommerce-Input--phone input-text"
                       name="account_phone_number"
                       id="account_phone_number"
                       value="<?php echo esc_attr($phone); ?>"
                       pattern="\d{10,15}"
                       placeholder="مثال: 989123456789" />
            </p>
        </fieldset>
        <div class="clear"></div>
<?php
    }

    public function save_woocommerce_edit_account_field($user_id)
    {
        if (isset($_POST['account_phone_number'])) {
            $phone = sanitize_text_field($_POST['account_phone_number']);
            $phone = preg_replace('/[^0-9]/', '', $phone);

            if ($phone === '') {
                delete_user_meta($user_id, self::META_KEY);
            } elseif (preg_match('/^\d{10,15}$/', $phone)) {
                $existing = get_users(array(
                    'meta_key'    => self::META_KEY,
                    'meta_value'  => $phone,
                    'number'      => 1,
                    'exclude'     => array($user_id),
                ));
                if (empty($existing)) {
                    update_user_meta($user_id, self::META_KEY, $phone);
                } else {
                    wc_add_notice(__('این شماره موبایل قبلاً توسط کاربر دیگری ثبت شده است.', 'reglog'), 'error');
                }
            } else {
                wc_add_notice(__('شماره موبایل وارد شده معتبر نیست.', 'reglog'), 'error');
            }
        }
    }
}

new Reglog_User_Admin();

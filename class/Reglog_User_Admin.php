<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Admin_Settings.php';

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

        add_action('user_profile_update_errors', array($this, 'validate_profile_field'), 10, 3);
        add_action('user_register', array($this, 'validate_and_save_new_user_field'), 10, 1);

        add_action('personal_options_update', array($this, 'save_profile_field'));
        add_action('edit_user_profile_update', array($this, 'save_profile_field'));

        add_action('woocommerce_edit_account_form', array($this, 'render_woocommerce_edit_account_field'), 20);
        add_action('woocommerce_save_account_details_errors', array($this, 'validate_woocommerce_edit_account_field'), 10, 2);
        add_action('woocommerce_save_account_details', array($this, 'save_woocommerce_edit_account_field'));

        add_action('admin_notices', array($this, 'maybe_render_admin_error'));
    }

    public static function is_enabled()
    {
        return 'enabled' === get_option('reglog_profile_phone_enabled', 'disabled');
    }

    public static function is_persian_mode()
    {
        return Reglog_Admin_Settings::is_persian_mode();
    }

    public function get_text($key)
    {
        $persian = self::is_persian_mode();

        $strings = array(
            'col_mobile'       => $persian ? 'شماره موبایل' : 'Mobile phone',
            'profile_title'    => $persian ? 'اطلاعات ثبت‌نام موبایل' : 'Mobile registration info',
            'placeholder'      => $persian ? 'مثال: 989123456789' : 'e.g. 989123456789',
            'description'      => $persian ? 'شماره موبایلی که کاربر با آن در سایت ثبت‌نام کرده است. این فیلد قابل ویرایش است.' : 'Mobile number used during registration. This field is editable.',
            'fieldset_title'   => $persian ? 'اطلاعات موبایل' : 'Mobile info',
            'required'         => $persian ? 'الزامی' : 'Required',
            'required_error'   => $persian ? 'فیلد شماره موبایل ثبت‌نام الزامی است.' : 'Registered phone number field is required.',
            'invalid_error'    => $persian ? 'شماره موبایل وارد شده معتبر نیست.' : 'Invalid phone number format.',
            'duplicate_error'  => $persian ? 'این شماره موبایل قبلاً توسط کاربر دیگری ثبت شده است.' : 'This phone number is already registered by another user.',
        );

        return isset($strings[$key]) ? $strings[$key] : $key;
    }

    public function add_phone_column($columns)
    {
        $columns['phone_number'] = $this->get_text('col_mobile');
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
        $label = self::FIELD_LABEL;
        $title = $this->get_text('profile_title');
        $placeholder = $this->get_text('placeholder');
        $description = $this->get_text('description');
        $required_mark = '<span class="description"><span class="required" aria-required="true">*</span></span>';
?>
        <h2><?php echo esc_html($title); ?></h2>
        <table class="form-table" role="presentation">
            <tr class="user-phone-number-wrap form-required">
                <th scope="row">
                    <label for="reglog_phone_number"><?php echo esc_html($label); ?> <?php echo $required_mark; ?></label>
                </th>
                <td>
                    <input type="tel"
                        name="reglog_phone_number"
                        id="reglog_phone_number"
                        value="<?php echo esc_attr($phone); ?>"
                        class="regular-text"
                        pattern="\d{10,15}"
                        required
                        aria-required="true"
                        placeholder="<?php echo esc_attr($placeholder); ?>" />
                    <p class="description"><?php echo esc_html($description); ?></p>
                </td>
            </tr>
        </table>
    <?php
    }

    public function validate_profile_field(&$errors, $update, $user)
    {
        $phone = isset($_POST['reglog_phone_number']) ? sanitize_text_field($_POST['reglog_phone_number']) : '';
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if ($phone === '') {
            $errors->add('reglog_phone_required', $this->get_text('required_error'));
            return;
        }

        if (!preg_match('/^\d{10,15}$/', $phone)) {
            $errors->add('reglog_phone_invalid', $this->get_text('invalid_error'));
            return;
        }

        $user_id = is_object($user) && isset($user->ID) ? $user->ID : 0;
        if ($user_id) {
            $existing = get_users(array(
                'meta_key'    => self::META_KEY,
                'meta_value'  => $phone,
                'number'      => 1,
                'exclude'     => array($user_id),
            ));
            if (!empty($existing)) {
                $errors->add('reglog_phone_duplicate', $this->get_text('duplicate_error'));
            }
        }
    }

    public function validate_and_save_new_user_field($user_id)
    {
        $phone = isset($_POST['reglog_phone_number']) ? sanitize_text_field($_POST['reglog_phone_number']) : '';
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if ($phone === '') {
            set_transient('reglog_profile_required_error_' . $user_id, 1, 60);
            wp_die(
                esc_html($this->get_text('required_error')),
                esc_html__('Error', 'reglog'),
                array('back_link' => true)
            );
            return;
        }

        if (!preg_match('/^\d{10,15}$/', $phone)) {
            wp_die(
                esc_html($this->get_text('invalid_error')),
                esc_html__('Error', 'reglog'),
                array('back_link' => true)
            );
            return;
        }

        $existing = get_users(array(
            'meta_key'   => self::META_KEY,
            'meta_value' => $phone,
            'number'     => 1,
            'exclude'    => array($user_id),
        ));
        if (!empty($existing)) {
            wp_die(
                esc_html($this->get_text('duplicate_error')),
                esc_html__('Error', 'reglog'),
                array('back_link' => true)
            );
            return;
        }

        update_user_meta($user_id, self::META_KEY, $phone);
    }

    public function save_profile_field($user_id)
    {
        if (!current_user_can('edit_user', $user_id)) {
            return;
        }

        if (isset($_POST['reglog_phone_number'])) {
            $phone = sanitize_text_field($_POST['reglog_phone_number']);
            $phone = preg_replace('/[^0-9]/', '', $phone);

            if ($phone === '') {
                return;
            }

            if (preg_match('/^\d{10,15}$/', $phone)) {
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

    public function maybe_render_admin_error()
    {
        // Reserved for future transient-based admin notices
    }

    public function render_woocommerce_edit_account_field()
    {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return;
        }

        $phone = get_user_meta($user_id, self::META_KEY, true);
        $title = $this->get_text('fieldset_title');
        $placeholder = $this->get_text('placeholder');
        $required_mark = '<abbr class="required" title="' . esc_attr($this->get_text('required')) . '">*</abbr>';
    ?>
        <fieldset>
            <legend><?php echo esc_html($title); ?></legend>
            <p class="woocommerce-form-row woocommerce-form-row--wide form-row form-row-wide validate-required" data-priority="25">
                <label for="account_phone_number">
                    <?php echo esc_html(self::FIELD_LABEL); ?>&nbsp;<?php echo $required_mark; ?>
                </label>
                <input type="tel"
                    class="woocommerce-Input woocommerce-Input--phone input-text"
                    name="account_phone_number"
                    id="account_phone_number"
                    value="<?php echo esc_attr($phone); ?>"
                    pattern="\d{10,15}"
                    required
                    aria-required="true"
                    placeholder="<?php echo esc_attr($placeholder); ?>" />
            </p>
        </fieldset>
        <div class="clear"></div>
<?php
    }

    public function validate_woocommerce_edit_account_field($errors, $user)
    {
        $user_id = is_object($user) && isset($user->ID) ? $user->ID : get_current_user_id();
        $phone = isset($_POST['account_phone_number']) ? sanitize_text_field($_POST['account_phone_number']) : '';
        $phone = preg_replace('/[^0-9]/', '', $phone);

        if ($phone === '') {
            wc_add_notice(__($this->get_text('required_error'), 'reglog'), 'error');
            return;
        }

        if (!preg_match('/^\d{10,15}$/', $phone)) {
            wc_add_notice(__($this->get_text('invalid_error'), 'reglog'), 'error');
            return;
        }

        if ($user_id) {
            $existing = get_users(array(
                'meta_key'    => self::META_KEY,
                'meta_value'  => $phone,
                'number'      => 1,
                'exclude'     => array($user_id),
            ));
            if (!empty($existing)) {
                wc_add_notice(__($this->get_text('duplicate_error'), 'reglog'), 'error');
            }
        }
    }

    public function save_woocommerce_edit_account_field($user_id)
    {
        if (isset($_POST['account_phone_number'])) {
            $phone = sanitize_text_field($_POST['account_phone_number']);
            $phone = preg_replace('/[^0-9]/', '', $phone);

            if ($phone === '') {
                return;
            }

            if (preg_match('/^\d{10,15}$/', $phone)) {
                $existing = get_users(array(
                    'meta_key'    => self::META_KEY,
                    'meta_value'  => $phone,
                    'number'      => 1,
                    'exclude'     => array($user_id),
                ));
                if (empty($existing)) {
                    update_user_meta($user_id, self::META_KEY, $phone);
                } else {
                    wc_add_notice(__($this->get_text('duplicate_error'), 'reglog'), 'error');
                }
            }
        }
    }
}

new Reglog_User_Admin();

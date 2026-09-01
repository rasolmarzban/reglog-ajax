<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Admin_Settings.php';

class Reglog_Billing_Form_Integration
{
    const FIELD_KEY = 'reglog_registered_phone';
    const FIELD_LABEL = 'شماره موبایل ثبت‌نام';

    public function __construct()
    {
        if (!$this->is_enabled()) {
            return;
        }

        add_action('woocommerce_checkout_fields', array($this, 'add_woocommerce_billing_field'));
        add_action('woocommerce_checkout_process', array($this, 'validate_woocommerce_field'));
        add_action('woocommerce_checkout_update_order_meta', array($this, 'save_woocommerce_field'));
        add_action('woocommerce_admin_order_data_after_billing_address', array($this, 'display_admin_order_field'));

        add_filter('woocommerce_billing_fields', array($this, 'filter_woocommerce_billing_fields'));

        add_action('wp_footer', array($this, 'elementor_checkout_inline_assets'), 999);

        add_action('elementor_pro/forms/render_field/tel', array($this, 'add_elementor_form_field_markup'), 10, 3);
        add_action('elementor-pro/forms/pre_render', array($this, 'maybe_inject_elementor_checkout_field'), 10, 1);

        add_filter('elementor_pro/forms/field_types', array($this, 'register_elementor_field_type'));
        add_action('elementor/element/field_section_fields/before_section_end', array($this, 'extend_elementor_field_controls'), 20, 2);
    }

    public static function is_enabled()
    {
        return 'enabled' === get_option('reglog_billing_phone_enabled', 'disabled');
    }

    public static function is_persian_mode()
    {
        return Reglog_Admin_Settings::is_persian_mode();
    }

    public static function get_current_user_registered_phone()
    {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return '';
        }
        $phone = get_user_meta($user_id, 'phone_number', true);
        return $phone ? (string) $phone : '';
    }

    private function get_text($key)
    {
        $persian = self::is_persian_mode();

        $strings = array(
            'placeholder'       => self::FIELD_LABEL,
            'required_mark'     => true,
            'required_error'    => $persian ? 'فیلد شماره موبایل ثبت‌نام در صورتحساب الزامی است.' : 'Registered phone number on billing is required.',
            'invalid_error'     => $persian ? 'شماره موبایل ثبت‌نام وارد شده معتبر نیست.' : 'Invalid registered phone number format.',
            'hint_prefix'       => $persian ? 'شماره ثبت‌نام شما: ' : 'Your registered number: ',
            'hint_suffix'       => $persian ? ' (در صورت متفاوت بودن شماره جدید را وارد کنید)' : ' (enter a new one if different)',
        );

        return isset($strings[$key]) ? $strings[$key] : $key;
    }

    public function add_woocommerce_billing_field($fields)
    {
        if (!isset($fields['billing'])) {
            return $fields;
        }

        $priority = 25;
        if (isset($fields['billing']['billing_phone'])) {
            $priority = (isset($fields['billing']['billing_phone']['priority']) ? $fields['billing']['billing_phone']['priority'] : 20) + 5;
        }

        $fields['billing'][self::FIELD_KEY] = array(
            'type'        => 'tel',
            'label'       => self::FIELD_LABEL,
            'placeholder' => $this->get_text('placeholder'),
            'required'    => true,
            'class'       => array('form-row-wide', 'validate-required'),
            'clear'       => true,
            'priority'    => $priority,
            'default'     => '',
            'custom_attributes' => array(
                'pattern'      => '\d{10,15}',
                'required'     => 'required',
                'aria-required' => 'true',
                'autocomplete' => 'off',
            ),
        );

        return $fields;
    }

    public function filter_woocommerce_billing_fields($fields)
    {
        if (isset($fields['billing_phone'])) {
            $registered_phone = self::get_current_user_registered_phone();
        }

        if (!isset($fields[self::FIELD_KEY])) {
            $priority = 25;
            if (isset($fields['billing_phone']) && isset($fields['billing_phone']['priority'])) {
                $priority = $fields['billing_phone']['priority'] + 5;
            }

            $fields[self::FIELD_KEY] = array(
                'type'        => 'tel',
                'label'       => self::FIELD_LABEL,
                'placeholder' => $this->get_text('placeholder'),
                'required'    => true,
                'class'       => array('form-row-wide', 'validate-required'),
                'clear'       => true,
                'priority'    => $priority,
                'default'     => '',
                'custom_attributes' => array(
                    'pattern'       => '\d{10,15}',
                    'required'      => 'required',
                    'aria-required' => 'true',
                    'autocomplete'  => 'off',
                ),
            );
        }

        return $fields;
    }

    public function validate_woocommerce_field()
    {
        $value = isset($_POST[self::FIELD_KEY]) ? sanitize_text_field($_POST[self::FIELD_KEY]) : '';
        $value = preg_replace('/[^0-9]/', '', $value);

        if ($value === '') {
            wc_add_notice(
                '<strong>' . esc_html(self::FIELD_LABEL) . '</strong> ' . esc_html($this->get_text('required_error')),
                'error'
            );
            return;
        }

        if (!preg_match('/^\d{10,15}$/', $value)) {
            wc_add_notice(
                '<strong>' . esc_html(self::FIELD_LABEL) . '</strong> ' . esc_html($this->get_text('invalid_error')),
                'error'
            );
            return;
        }
    }

    public function save_woocommerce_field($order_id)
    {
        if (isset($_POST[self::FIELD_KEY])) {
            $value = sanitize_text_field($_POST[self::FIELD_KEY]);
            $value = preg_replace('/[^0-9]/', '', $value);
            update_post_meta($order_id, '_' . self::FIELD_KEY, $value);
        }
    }

    public function display_admin_order_field($order)
    {
        $value = get_post_meta($order->get_id(), '_' . self::FIELD_KEY, true);
        if ($value) {
            echo '<p><strong>' . esc_html(self::FIELD_LABEL) . ':</strong> ' . esc_html($value) . '</p>';
        }
    }

    public function register_elementor_field_type($field_types)
    {
        if (!isset($field_types['reglog_registered_phone'])) {
            $field_types['reglog_registered_phone'] = esc_html__(self::FIELD_LABEL, 'reglog');
        }
        return $field_types;
    }

    public function extend_elementor_field_controls($element, $args)
    {
        // Reserved
    }

    public function add_elementor_form_field_markup($item, $item_index, $widget)
    {
        // Reserved
    }

    public function maybe_inject_elementor_checkout_field($form_widget)
    {
        // Reserved
    }

    public function elementor_checkout_inline_assets()
    {
        if (!is_checkout()) {
            return;
        }

        $registered_phone = self::get_current_user_registered_phone();
        $field_label = self::FIELD_LABEL;
        $placeholder = $this->get_text('placeholder');
        $required_mark = '<abbr class="required" title="required">*</abbr>';
        $hint_prefix = $this->get_text('hint_prefix');
        $hint_suffix = $this->get_text('hint_suffix');
        $required_error = $this->get_text('required_error');
        $invalid_error = $this->get_text('invalid_error');
?>
        <style>
            .reglog-billing-phone-hint {
                font-size: 12px;
                color: #888;
                margin-top: 2px;
                display: block;
            }

            .reglog-injected .required {
                color: #a00;
                margin: 0 2px;
                text-decoration: none;
                border: 0;
            }

            .reglog-injected input:invalid {
                border-color: #a00;
            }
        </style>
        <script>
            jQuery(document).ready(function($) {
                var fieldKey = '<?php echo self::FIELD_KEY; ?>';
                var regPhone = <?php echo wp_json_encode($registered_phone); ?>;
                var fieldLabel = <?php echo wp_json_encode($field_label); ?>;
                var placeholder = <?php echo wp_json_encode($placeholder); ?>;
                var requiredError = <?php echo wp_json_encode($required_error); ?>;
                var invalidError = <?php echo wp_json_encode($invalid_error); ?>;
                var hintPrefix = <?php echo wp_json_encode($hint_prefix); ?>;
                var hintSuffix = <?php echo wp_json_encode($hint_suffix); ?>;

                function injectAfterBillingPhone() {
                    var wcTarget = $('#billing_phone_field, p[id$="_billing_phone_field"]');
                    var elTarget = $('[data-id*="billing_phone"], [name*="billing_phone"]').closest('.elementor-field-group, .form-row');

                    var target = wcTarget.length ? wcTarget : elTarget;

                    if (!target.length) {
                        target = $('form.checkout, form.woocommerce-checkout, .elementor-form').find('.form-row, .elementor-field-group').last();
                    }

                    if (!target.length || target.next('p#' + fieldKey + '_field, #reglog-wrap-' + fieldKey).length) {
                        return;
                    }

                    var hint = regPhone ?
                        '<small class="reglog-billing-phone-hint">' + escHtml(hintPrefix) + escHtml(regPhone) + escHtml(hintSuffix) + '</small>' :
                        '';

                    var html = '' +
                        '<p class="form-row form-row-wide reglog-injected validate-required" id="' + fieldKey + '_field" data-priority="25">' +
                        '<label for="' + fieldKey + '">' +
                        escHtml(fieldLabel) + ' ' +
                        '<abbr class="required" title="required">*</abbr>' +
                        '</label>' +
                        '<span class="woocommerce-input-wrapper">' +
                        '<input type="tel" class="input-text" name="' + fieldKey + '" id="' + fieldKey + '" ' +
                        'placeholder="' + escHtml(placeholder) + '" value="" autocomplete="off" ' +
                        'pattern="\\d{10,15}" required aria-required="true">' +
                        '</span>' +
                        hint +
                        '</p>';

                    target.after(html);
                }

                function escHtml(str) {
                    return String(str).replace(/[&<>"']/g, function(s) {
                        return ({
                            '&': '&amp;',
                            '<': '&lt;',
                            '>': '&gt;',
                            '"': '&quot;',
                            "'": '&#39;'
                        })[s];
                    });
                }

                function validateField() {
                    var $field = $('#' + fieldKey);
                    if (!$field.length) return;
                    var val = ($field.val() || '').replace(/\D/g, '');

                    if (val === '') {
                        // WooCommerce notices will handle this; also flag inline
                        $field.addClass('woocommerce-invalid');
                        return false;
                    }
                    if (!/^\d{10,15}$/.test(val)) {
                        $field.addClass('woocommerce-invalid');
                        return false;
                    }
                    $field.removeClass('woocommerce-invalid');
                    return true;
                }

                injectAfterBillingPhone();

                $(document.body).on('updated_checkout checkout_error updated_shipping_method', function() {
                    setTimeout(injectAfterBillingPhone, 100);
                });

                setTimeout(injectAfterBillingPhone, 500);
                setTimeout(injectAfterBillingPhone, 1500);

                $(document).on('blur change input', '#' + fieldKey, validateField);

                $(document).on('submit', 'form.woocommerce-checkout, form.checkout, form.elementor-form', function(e) {
                    var $field = $('#' + fieldKey);
                    if (!$field.length) return;
                    var val = ($field.val() || '').replace(/\D/g, '');

                    if (val === '' || !/^\d{10,15}$/.test(val)) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (typeof wc_add_notice === 'function') {
                            wc_add_notice(fieldLabel + ': ' + (val === '' ? requiredError : invalidError), 'error');
                        }
                        $field.focus();
                        return false;
                    }
                });
            });
        </script>
<?php
    }
}

new Reglog_Billing_Form_Integration();

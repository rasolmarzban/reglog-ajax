<?php

if (! defined('ABSPATH')) exit;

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

    public static function get_current_user_registered_phone()
    {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return '';
        }
        $phone = get_user_meta($user_id, 'phone_number', true);
        return $phone ? (string) $phone : '';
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
            'placeholder' => self::FIELD_LABEL,
            'required'    => false,
            'class'       => array('form-row-wide'),
            'clear'       => true,
            'priority'    => $priority,
            'default'     => '',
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
                'placeholder' => self::FIELD_LABEL,
                'required'    => false,
                'class'       => array('form-row-wide'),
                'clear'       => true,
                'priority'    => $priority,
                'default'     => '',
            );
        }

        return $fields;
    }

    public function save_woocommerce_field($order_id)
    {
        if (isset($_POST[self::FIELD_KEY])) {
            $value = sanitize_text_field($_POST[self::FIELD_KEY]);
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
        // This hook is used to signal injection is possible; the real work is done via filter hooks
    }

    public function add_elementor_form_field_markup($item, $item_index, $widget)
    {
        // Placeholder for direct field rendering inside Elementor forms loop
    }

    public function maybe_inject_elementor_checkout_field($form_widget)
    {
        // Reserved for advanced Elementor Pro checkout widget integration
    }

    public function elementor_checkout_inline_assets()
    {
        if (!is_checkout()) {
            return;
        }

        $registered_phone = self::get_current_user_registered_phone();
?>
        <style>
            .reglog-billing-phone-hint {
                font-size: 12px;
                color: #888;
                margin-top: 2px;
                display: block;
            }
        </style>
        <script>
        jQuery(document).ready(function($) {
            var fieldKey = '<?php echo self::FIELD_KEY; ?>';
            var regPhone = <?php echo wp_json_encode($registered_phone); ?>;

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

                var html = '' +
                    '<p class="form-row form-row-wide reglog-injected" id="' + fieldKey + '_field" data-priority="25">' +
                        '<label for="' + fieldKey + '"><?php echo esc_js(self::FIELD_LABEL); ?> <?php echo apply_filters('reglog_billing_field_required', '') ? '<abbr class="required" title="required">*</abbr>' : ''; ?></label>' +
                        '<span class="woocommerce-input-wrapper">' +
                            '<input type="tel" class="input-text" name="' + fieldKey + '" id="' + fieldKey + '" placeholder="<?php echo esc_js(self::FIELD_LABEL); ?>" value="" autocomplete="off">' +
                        '</span>' +
                        (regPhone ? '<small class="reglog-billing-phone-hint">شماره ثبت‌نام شما: ' + escHtml(regPhone) + ' (در صورت متفاوت بودن شماره جدید را وارد کنید)</small>' : '') +
                    '</p>';

                target.after(html);
            }

            function escHtml(str) {
                return String(str).replace(/[&<>"']/g, function(s) {
                    return ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;' })[s];
                });
            }

            injectAfterBillingPhone();

            $(document.body).on('updated_checkout checkout_error updated_shipping_method', function() {
                setTimeout(injectAfterBillingPhone, 100);
            });

            setTimeout(injectAfterBillingPhone, 500);
            setTimeout(injectAfterBillingPhone, 1500);
        });
        </script>
<?php
    }
}

new Reglog_Billing_Form_Integration();

<?php

if (! defined('ABSPATH')) exit;

class Reglog_Sms_Gateway_Factory
{
    private static $gateways = array();

    public static function register_gateway($key, $class_name)
    {
        self::$gateways[$key] = $class_name;
    }

    public static function get_registered_gateways()
    {
        if (empty(self::$gateways)) {
            self::register_default_gateways();
        }
        return self::$gateways;
    }

    public static function get_gateway_labels()
    {
        $gateways = self::get_registered_gateways();
        $labels = array();
        foreach ($gateways as $key => $class) {
            if (class_exists($class) && method_exists($class, 'get_gateway_label')) {
                $labels[$key] = call_user_func(array($class, 'get_gateway_label'));
            } else {
                $labels[$key] = ucfirst($key);
            }
        }
        return $labels;
    }

    private static function register_default_gateways()
    {
        self::register_gateway('mobipace', 'Reglog_Sms_Gateway_Mobipace');
        self::register_gateway('farazsms', 'Reglog_Sms_Gateway_FarazSms');
    }

    public static function get_instance($gateway_key = null)
    {
        if (null === $gateway_key) {
            $gateway_key = get_option('reglog_sms_gateway', 'mobipace');
        }

        $gateways = self::get_registered_gateways();

        if (!isset($gateways[$gateway_key])) {
            $gateway_key = 'mobipace';
        }

        $class_name = $gateways[$gateway_key];

        if (!class_exists($class_name)) {
            return false;
        }

        $config = self::get_gateway_config($gateway_key);
        return new $class_name($config);
    }

    private static function get_gateway_config($gateway_key)
    {
        switch ($gateway_key) {
            case 'mobipace':
                return array(
                    'username'    => get_option('reglog_sms_username', ''),
                    'password'    => get_option('reglog_sms_password', ''),
                    'sender_name' => get_option('reglog_sms_sender_name', ''),
                );

            case 'farazsms':
                return array(
                    'username'    => get_option('reglog_farazsms_username', ''),
                    'password'    => get_option('reglog_farazsms_password', ''),
                    'sender_number' => get_option('reglog_farazsms_sender_number', ''),
                );

            default:
                return apply_filters('reglog_sms_gateway_config_' . $gateway_key, array());
        }
    }

    public static function get_settings_fields($gateway_key)
    {
        $gateways = self::get_registered_gateways();

        if (!isset($gateways[$gateway_key])) {
            return array();
        }

        $class_name = $gateways[$gateway_key];

        if (class_exists($class_name) && method_exists($class_name, 'get_settings_fields')) {
            return call_user_func(array($class_name, 'get_settings_fields'));
        }

        return array();
    }
}

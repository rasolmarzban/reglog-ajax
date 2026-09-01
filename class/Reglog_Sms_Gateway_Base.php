<?php

if (! defined('ABSPATH')) exit;

abstract class Reglog_Sms_Gateway_Base implements Reglog_Sms_Gateway_Interface
{
    protected $config = array();

    public function __construct($config = array())
    {
        $this->config = wp_parse_args($config, $this->get_default_config());
    }

    abstract public function send_verification_code($phone_number, $code);
    abstract public function check_balance();
    abstract public function get_gateway_name();

    protected function get_default_config()
    {
        return array();
    }

    protected function format_phone_number($phone)
    {
        $phone = preg_replace('/[^0-9]/', '', $phone);
        $phone = ltrim($phone, '00');
        $phone = ltrim($phone, '+');
        return $phone;
    }

    protected function make_request($url, $data, $headers = array(), $method = 'POST')
    {
        $args = array(
            'method'  => $method,
            'timeout' => 30,
            'headers' => wp_parse_args($headers, array(
                'Content-Type' => 'application/json',
            )),
            'sslverify' => true,
        );

        if ('POST' === $method && !empty($data)) {
            $args['body'] = is_array($data) ? wp_json_encode($data) : $data;
            if (is_array($data) && empty($headers['Content-Type'])) {
                $args['headers']['Content-Type'] = 'application/json';
            }
        }

        $response = wp_remote_request($url, $args);

        if (is_wp_error($response)) {
            return false;
        }

        $http_code = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);

        if ($http_code >= 200 && $http_code < 300 && $body) {
            $decoded = json_decode($body, true);
            return (json_last_error() === JSON_ERROR_NONE) ? $decoded : $body;
        }

        return false;
    }
}

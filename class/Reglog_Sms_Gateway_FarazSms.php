<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Interface.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Base.php';

class Reglog_Sms_Gateway_FarazSms extends Reglog_Sms_Gateway_Base
{
    const API_BASE_URL = 'https://ippanel.com/services.jspd';

    public static function get_gateway_label()
    {
        return 'فراز اس ام اس (ippanel)';
    }

    public function get_gateway_name()
    {
        return 'farazsms';
    }

    public static function get_settings_fields()
    {
        return array(
            array(
                'id'    => 'reglog_farazsms_username',
                'label' => 'نام کاربری فراز اس ام اس',
                'type'  => 'text',
            ),
            array(
                'id'    => 'reglog_farazsms_password',
                'label' => 'رمز عبور فراز اس ام اس',
                'type'  => 'password',
            ),
            array(
                'id'    => 'reglog_farazsms_sender_number',
                'label' => 'شماره خط ارسال',
                'type'  => 'text',
                'description' => 'مثال: 300012345',
            ),
        );
    }

    protected function get_default_config()
    {
        return array(
            'username'      => '',
            'password'      => '',
            'sender_number' => '',
        );
    }

    public function send_verification_code($phone_number, $code)
    {
        if (empty($this->config['username']) || empty($this->config['password'])) {
            return false;
        }

        $message_body = sprintf(__('Your verification code is: %s', 'reglog'), $code);
        $recipient = $this->format_phone_number($phone_number);

        $params = array(
            'uname'   => $this->config['username'],
            'pass'    => $this->config['password'],
            'from'    => $this->config['sender_number'],
            'message' => $message_body,
            'to'      => json_encode(array($recipient)),
            'op'      => 'send',
        );

        $response = $this->make_request(self::API_BASE_URL, $params, array('Content-Type' => 'application/x-www-form-urlencoded'));

        if (false === $response) {
            return false;
        }

        if (is_array($response)) {
            $str = implode('', $response);
        } else {
            $str = (string) $response;
        }

        $result = explode(',', $str);
        if (isset($result[0]) && $result[0] > 0) {
            return true;
        }

        return $this->send_via_rest($phone_number, $code);
    }

    private function send_via_rest($phone_number, $code)
    {
        $api_url = 'https://api2.ippanel.com/api/v1/sms/send/webservice/single';
        $api_key = get_option('reglog_farazsms_api_key', '');

        if (empty($api_key)) {
            if (empty($this->config['username']) || empty($this->config['password'])) {
                return false;
            }
            $api_key = $this->config['username'] . '.' . $this->config['password'];
        }

        $message_body = sprintf(__('Your verification code is: %s', 'reglog'), $code);

        $headers = array(
            'Content-Type' => 'application/json',
            'apikey'       => $api_key,
        );

        $data = array(
            'sender'          => $this->config['sender_number'],
            'recipient'       => array($this->format_phone_number($phone_number)),
            'message'         => $message_body,
        );

        $response = $this->make_request($api_url, $data, $headers);

        if ($response && isset($response['status']) && $response['status'] === 'success') {
            return true;
        }

        if (is_string($response) && strpos($response, 'success') !== false) {
            return true;
        }

        return false;
    }

    public function check_balance()
    {
        if (empty($this->config['username']) || empty($this->config['password'])) {
            return false;
        }

        $params = array(
            'uname' => $this->config['username'],
            'pass'  => $this->config['password'],
            'op'    => 'credit',
        );

        $response = $this->make_request(self::API_BASE_URL, $params, array('Content-Type' => 'application/x-www-form-urlencoded'));

        if (false === $response) {
            return $this->check_balance_via_rest();
        }

        if (is_numeric(trim($response))) {
            return trim($response);
        }

        if (is_array($response) && isset($response[0]) && is_numeric($response[0])) {
            return $response[0];
        }

        return $this->check_balance_via_rest();
    }

    private function check_balance_via_rest()
    {
        $api_url = 'https://api2.ippanel.com/api/v1/sms/account/info';
        $api_key = get_option('reglog_farazsms_api_key', '');

        if (empty($api_key)) {
            if (empty($this->config['username']) || empty($this->config['password'])) {
                return false;
            }
            $api_key = $this->config['username'] . '.' . $this->config['password'];
        }

        $headers = array(
            'Content-Type' => 'application/json',
            'apikey'       => $api_key,
        );

        $response = $this->make_request($api_url, array(), $headers, 'GET');

        if ($response && isset($response['data']['credit'])) {
            return $response['data']['credit'];
        }

        return false;
    }
}

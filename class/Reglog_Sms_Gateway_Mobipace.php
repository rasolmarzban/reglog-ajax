<?php

if (! defined('ABSPATH')) exit;

include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Interface.php';
include_once REGLOG_DIR . 'class/Reglog_Sms_Gateway_Base.php';

class Reglog_Sms_Gateway_Mobipace extends Reglog_Sms_Gateway_Base
{
    private $session_id;
    private $session_expires;

    public static function get_gateway_label()
    {
        return 'Mobipace';
    }

    public function get_gateway_name()
    {
        return 'mobipace';
    }

    public static function get_settings_fields()
    {
        return array(
            array(
                'id' => 'reglog_sms_username',
                'label' => 'Mobipace Username',
                'type' => 'text',
            ),
            array(
                'id' => 'reglog_sms_password',
                'label' => 'Mobipace Password',
                'type' => 'password',
            ),
            array(
                'id' => 'reglog_sms_sender_name',
                'label' => 'Mobipace Sender Name',
                'type' => 'text',
            ),
        );
    }

    protected function get_default_config()
    {
        return array(
            'username'    => '',
            'password'    => '',
            'sender_name' => '',
        );
    }

    public function authenticate()
    {
        $url = 'https://api.mobipace.com:444/v3/Authorize';

        $data = array(
            'Username' => $this->config['username'],
            'Password' => $this->config['password'],
        );

        $response = $this->make_request($url, $data);

        if ($response && isset($response['StatusCode']) && $response['StatusCode'] == 101) {
            $this->session_id = $response['SessionId'];
            $this->session_expires = time() + 1200;
            return true;
        }

        return false;
    }

    public function send_verification_code($phone_number, $code)
    {
        if (!$this->is_session_valid()) {
            if (!$this->authenticate()) {
                return false;
            }
        }

        $message_body = sprintf(__('Your verification code is: %s', 'reglog'), $code);

        $url = 'https://api.mobipace.com:444/v3/Send';

        $data = array(
            'SessionId' => $this->session_id,
            'Sender'    => $this->config['sender_name'],
            'Messages'  => array(
                array(
                    'Recipient' => $this->format_phone_number($phone_number),
                    'Body'      => $message_body,
                    'Reference' => uniqid('sms_', true),
                ),
            ),
        );

        $response = $this->make_request($url, $data);

        if ($response && isset($response['StatusCode']) && $response['StatusCode'] == 101) {
            return true;
        }

        return false;
    }

    public function check_delivery_status($reference_ids)
    {
        if (!$this->is_session_valid()) {
            if (!$this->authenticate()) {
                return false;
            }
        }

        $url = 'https://api.mobipace.com:444/v3/QueryMessages';

        $data = array(
            'SessionId'  => $this->session_id,
            'References' => $reference_ids,
        );

        return $this->make_request($url, $data);
    }

    public function check_balance()
    {
        if (!$this->is_session_valid()) {
            if (!$this->authenticate()) {
                return false;
            }
        }

        $url = 'https://api.mobipace.com:444/v3/QueryBalance';

        $data = array(
            'SessionId' => $this->session_id,
        );

        $response = $this->make_request($url, $data);

        if ($response && isset($response['Balance'])) {
            return $response['Balance'];
        }

        return false;
    }

    private function is_session_valid()
    {
        return ($this->session_id && time() < $this->session_expires);
    }
}

<?php

if (! defined('ABSPATH')) exit;

interface Reglog_Sms_Gateway_Interface
{
    public function send_verification_code($phone_number, $code);
    public function check_balance();
    public function get_gateway_name();
}

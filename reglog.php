<?php
/*
Plugin Name: RegLog Auth Form
Description: RegLog is a WordPress login & register form with email/phone with AJAX
Version: 1.1
Author: RasoulMarzban
Author URI: https://github.com/rasolmarzban
License: GPL2
*/

if (! defined('ABSPATH')) exit;

define('REGLOG_DIR', trailingslashit(plugin_dir_path(__FILE__)));
define('REGLOG_URL', trailingslashit(plugin_dir_url(__FILE__)));
define('REGLOG_ASSETS_URL', trailingslashit(REGLOG_URL . 'assets'));

include_once REGLOG_DIR . 'class/Reglog_Auth_Form.php';
include_once REGLOG_DIR . 'class/Reglog_User_Admin.php';
include_once REGLOG_DIR . 'class/Reglog_User_Export.php';
include_once REGLOG_DIR . 'class/Reglog_Admin_Settings.php';
include_once REGLOG_DIR . 'class/Reglog_Google_Auth.php';
include_once REGLOG_DIR . 'class/Reglog_Billing_Form_Integration.php';

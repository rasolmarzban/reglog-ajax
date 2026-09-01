<?php
$otp_enabled = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_otp_enabled() : true;
$persian = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_persian_mode() : false;
$phone_required = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_phone_required() : false;
$dir_attr = $persian ? 'rtl' : 'ltr';
$text_align = $persian ? 'text-align:right;' : '';
$t = array(
    'first_name'        => Reglog_Auth_Form::get_text('first_name'),
    'last_name'         => Reglog_Auth_Form::get_text('last_name'),
    'email_optional'    => Reglog_Auth_Form::get_text('email_optional'),
    'phone'             => $phone_required ? Reglog_Auth_Form::get_text('phone_required') : Reglog_Auth_Form::get_text('phone'),
    'verification_code' => Reglog_Auth_Form::get_text('verification_code'),
    'password'          => Reglog_Auth_Form::get_text('password'),
    'sign_up'           => Reglog_Auth_Form::get_text('sign_up'),
    'send_code'         => Reglog_Auth_Form::get_text('send_code'),
);
$phone_req_attr = $phone_required ? 'required' : '';
?>
<div id="reglog-register-container" style="direction:<?php echo esc_attr($dir_attr); ?>;max-width:400px;margin:auto;<?php echo esc_attr($text_align); ?>">
    <form id="reglog-register-form" data-phone-required="<?php echo $phone_required ? '1' : '0'; ?>" data-persian="<?php echo $persian ? '1' : '0'; ?>">
        <input type="text" name="reg_first_name" placeholder="<?php echo esc_attr($t['first_name']); ?>" required><br><br>
        <input type="text" name="reg_last_name" placeholder="<?php echo esc_attr($t['last_name']); ?>" required><br><br>
        <input type="email" name="reg_email" placeholder="<?php echo esc_attr($t['email_optional']); ?>"><br><br>
        <div class="phone-verification-group">
            <input type="tel" name="reg_phone" id="reg_phone" placeholder="<?php echo esc_attr($t['phone']); ?>" <?php echo $phone_req_attr; ?>>
            <?php if ($otp_enabled) : ?>
                <button type="button" id="send-reg-otp" class="send-otp-btn"><?php echo esc_html($t['send_code']); ?></button>
            <?php endif; ?>
        </div><br>
        <div id="reg-otp-group" style="display:none;">
            <input type="text" name="reg_otp" placeholder="<?php echo esc_attr($t['verification_code']); ?>"><br><br>
        </div>
        <input type="password" name="reg_password" placeholder="<?php echo esc_attr($t['password']); ?>" required><br><br>
        <button type="submit"><?php echo esc_html($t['sign_up']); ?></button>
        <?php if ( class_exists('Reglog_Google_Auth') && Reglog_Google_Auth::is_enabled() ) : ?>
            <?php echo Reglog_Google_Auth::render_register_button(); ?>
        <?php endif; ?>
    </form>
</div>

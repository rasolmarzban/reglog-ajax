<?php
$otp_enabled = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_otp_enabled() : true;
$persian = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_persian_mode() : false;
$dir_attr = $persian ? 'rtl' : 'ltr';
$text_align = $persian ? 'text-align:right;' : '';
$t = array(
    'email_or_phone'    => Reglog_Auth_Form::get_text('email_or_phone'),
    'verification_code' => Reglog_Auth_Form::get_text('verification_code'),
    'password'          => Reglog_Auth_Form::get_text('password'),
    'log_in'            => Reglog_Auth_Form::get_text('log_in'),
    'reset_password'    => Reglog_Auth_Form::get_text('reset_password'),
    'back_to_login'     => Reglog_Auth_Form::get_text('back_to_login'),
    'send_code'         => Reglog_Auth_Form::get_text('send_code'),
    'username_field'    => Reglog_Auth_Form::get_text('email_or_phone'),
    'new_password'      => Reglog_Auth_Form::get_text('new_password'),
    'confirm_password'  => Reglog_Auth_Form::get_text('confirm_password'),
);
?>
<div id="reglog-login-container" style="direction:<?php echo esc_attr($dir_attr); ?>;max-width:400px;margin:auto;<?php echo esc_attr($text_align); ?>">
    <form id="reglog-login-form">
        <div class="phone-verification-group">
            <input type="text" name="login_email_phone" id="login_email_phone" placeholder="<?php echo esc_attr($t['email_or_phone']); ?>" required>
            <button type="button" id="send-login-otp" class="send-otp-btn" style="display:none;<?php echo !$otp_enabled ? 'display:none !important;' : ''; ?>"><?php echo esc_html($t['send_code']); ?></button>
        </div><br>
        <div id="login-otp-group" style="display:none;">
            <input type="text" name="login_otp" placeholder="<?php echo esc_attr($t['verification_code']); ?>"><br><br>
        </div>
        <input type="password" name="login_password" id="login_password" placeholder="<?php echo esc_attr($t['password']); ?>"><br><br>
        <button type="submit"><?php echo esc_html($t['log_in']); ?></button>
        <?php if ( class_exists('Reglog_Google_Auth') && Reglog_Google_Auth::is_enabled() ) : ?>
            <?php echo Reglog_Google_Auth::render_login_button(); ?>
        <?php endif; ?>
        <p><a href="#" id="reset-password-link"><?php echo esc_html($t['reset_password']); ?></a></p>
    </form>

    <div id="reset-password-container" style="display:none;">
        <form id="reglog-reset-password-form">
            <input type="text" name="reset_username" placeholder="<?php echo esc_attr($t['username_field']); ?>" required><br><br>
            <input type="password" name="new_password" placeholder="<?php echo esc_attr($t['new_password']); ?>" required minlength="6"><br><br>
            <input type="password" name="confirm_password" placeholder="<?php echo esc_attr($t['confirm_password']); ?>" required minlength="6"><br><br>
            <button type="submit"><?php echo esc_html($t['reset_password']); ?></button>
            <p><a href="#" id="back-to-login-link"><?php echo esc_html($t['back_to_login']); ?></a></p>
        </form>
    </div>

    <div id="login-message"></div>
</div>

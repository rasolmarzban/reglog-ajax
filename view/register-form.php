<?php
$otp_enabled = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_otp_enabled() : true;
?>
<div id="reglog-register-container" style="direction:ltr;max-width:400px;margin:auto;">
    <form id="reglog-register-form">
        <input type="text" name="reg_first_name" placeholder="First name" required><br><br>
        <input type="text" name="reg_last_name" placeholder="Last name" required><br><br>
        <input type="email" name="reg_email" placeholder="Email (optional)"><br><br>
        <div class="phone-verification-group">
            <input type="tel" name="reg_phone" id="reg_phone" placeholder="Mobile phone (optional)">
            <?php if ($otp_enabled) : ?>
                <button type="button" id="send-reg-otp" class="send-otp-btn">Send Code</button>
            <?php endif; ?>
        </div><br>
        <div id="reg-otp-group" style="display:<?php echo $otp_enabled ? 'none' : 'none !important'; ?>;">
            <input type="text" name="reg_otp" placeholder="Verification Code"><br><br>
        </div>
        <input type="password" name="reg_password" placeholder="Password" required><br><br>
        <button type="submit">Sign up</button>
        <?php if ( class_exists('Reglog_Google_Auth') && Reglog_Google_Auth::is_enabled() ) : ?>
            <?php echo Reglog_Google_Auth::render_register_button(); ?>
        <?php endif; ?>
    </form>
</div>

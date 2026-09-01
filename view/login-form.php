<?php
$otp_enabled = class_exists('Reglog_Auth_Form') ? Reglog_Auth_Form::is_otp_enabled() : true;
?>
<div id="reglog-login-container" style="direction:ltr;max-width:400px;margin:auto;">
    <form id="reglog-login-form">
        <div class="phone-verification-group">
            <input type="text" name="login_email_phone" id="login_email_phone" placeholder="Email or mobile phone" required>
            <button type="button" id="send-login-otp" class="send-otp-btn" style="display:none;<?php echo !$otp_enabled ? 'display:none !important;' : ''; ?>">Send Code</button>
        </div><br>
        <div id="login-otp-group" style="display:none;">
            <input type="text" name="login_otp" placeholder="Verification Code"><br><br>
        </div>
        <input type="password" name="login_password" id="login_password" placeholder="Password"><br><br>
        <button type="submit">Log in</button>
        <?php if ( class_exists('Reglog_Google_Auth') && Reglog_Google_Auth::is_enabled() ) : ?>
            <?php echo Reglog_Google_Auth::render_login_button(); ?>
        <?php endif; ?>
        <p><a href="#" id="reset-password-link">Reset password</a></p>
    </form>

    <div id="reset-password-container" style="display:none;">
        <form id="reglog-reset-password-form">
            <input type="text" name="reset_username" placeholder="Email or mobile phone" required><br><br>
            <input type="password" name="new_password" placeholder="New password" required minlength="6"><br><br>
            <input type="password" name="confirm_password" placeholder="Confirm new password" required minlength="6"><br><br>
            <button type="submit">Reset password</button>
            <p><a href="#" id="back-to-login-link">Back to login</a></p>
        </form>
    </div>

    <div id="login-message"></div>
</div>

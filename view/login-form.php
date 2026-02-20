<div id="reglog-login-container" style="direction:ltr;max-width:400px;margin:auto;">
    <!-- Login Form -->
    <!-- <h3>Login</h3> -->
    <form id="reglog-login-form">
        <input type="text" name="login_email_phone" placeholder="Email or mobile phone" required><br><br>
        <input type="password" name="login_password" placeholder="Password" required><br><br>
        <button type="submit">Log in</button>
        <?php if ( class_exists('Reglog_Google_Auth') && Reglog_Google_Auth::is_enabled() ) : ?>
            <?php echo Reglog_Google_Auth::render_login_button(); ?>
        <?php endif; ?>
        <p><a href="#" id="reset-password-link">Reset password</a></p>
    </form>

    <!-- Reset Password Form (Hidden by default) -->
    <div id="reset-password-container" style="display:none;">
        <!-- <h3>Reset password</h3> -->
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

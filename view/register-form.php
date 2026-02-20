<div id="reglog-register-container" style="direction:ltr;max-width:400px;margin:auto;">
    <!-- Register Form -->
    <!-- <h3>Register</h3> -->
    <form id="reglog-register-form">
        <input type="text" name="reg_first_name" placeholder="First name" required><br><br>
        <input type="text" name="reg_last_name" placeholder="Last name" required><br><br>
        <input type="email" name="reg_email" placeholder="Email (optional)"><br><br>
        <input type="tel" name="reg_phone" placeholder="Mobile phone (optional)"><br><br>
        <input type="password" name="reg_password" placeholder="Password" required><br><br>
        <button type="submit">Sign up</button>
        <?php if ( class_exists('Reglog_Google_Auth') && Reglog_Google_Auth::is_enabled() ) : ?>
            <?php echo Reglog_Google_Auth::render_register_button(); ?>
        <?php endif; ?>
    </form>
</div>

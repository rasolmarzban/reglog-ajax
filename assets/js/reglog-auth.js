jQuery(document).ready(function ($) {
  const Toast = Swal.mixin({
    toast: true,
    position: "top-end",
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
      toast.onmouseenter = Swal.stopTimer;
      toast.onmouseleave = Swal.resumeTimer;
    },
  });

  // Login form AJAX
  $("#reglog-login-form").on("submit", function (e) {
    e.preventDefault();
    let formData = $(this).serialize() + "&action=reglog_login";

    $.post(customAuth.ajax_url, formData, function (response) {
      if (response.success) {
        Toast.fire({
          icon: "success",
          title: response.data.message,
        });
        window.location.href = response.data.redirect;
      } else {
        Toast.fire({
          icon: "error",
          title: response.data.message,
        });
      }
    });
  });

  // Register form AJAX
  $("#reglog-register-form").on("submit", function (e) {
    e.preventDefault();
    let formData = $(this).serialize() + "&action=reglog_register";

    $.post(customAuth.ajax_url, formData, function (response) {
      if (response.success) {
        Toast.fire({
          icon: "success",
          title: response.data.message,
        });
        window.location.href = response.data.redirect;
      } else {
        Toast.fire({
          icon: "error",
          title: response.data.message,
        });
      }
    });
  });

  // Show reset password form
  $("#reset-password-link").click(function (e) {
    e.preventDefault();
    $("#reglog-login-form").hide();
    $("#reset-password-container").show();
  });

  // Back to login form
  $("#back-to-login-link").click(function (e) {
    e.preventDefault();
    $("#reset-password-container").hide();
    $("#reglog-login-form").show();
  });

  // Handle reset password form submission
  $("#reglog-reset-password-form").submit(function (e) {
    e.preventDefault();

    var newPassword = $('input[name="new_password"]').val();
    var confirmPassword = $('input[name="confirm_password"]').val();
    var username = $('input[name="reset_username"]').val();

    // Validate passwords match
    if (newPassword !== confirmPassword) {
      Toast.fire({
        icon: "error",
        title: "Passwords do not match",
      });
      return;
    }

    // Validate password length
    if (newPassword.length < 6) {
      Toast.fire({
        icon: "error",
        title: "Password must be at least 6 characters",
      });
      return;
    }

    var formData = {
      action: "reglog_direct_reset_password",
      username: username,
      new_password: newPassword,
      nonce: reglog_ajax.nonce,
    };

    $.ajax({
      url: reglog_ajax.ajax_url,
      type: "POST",
      data: formData,
      beforeSend: function () {
        Toast.fire({
          icon: "info",
          title: "Resetting password...",
        });
      },
      success: function (response) {
        if (response.success) {
          Toast.fire({
            icon: "success",
            title: response.data.message,
          });
          $("#reglog-reset-password-form")[0].reset();
          // Redirect to login after 2 seconds
          setTimeout(function() {
            $("#reset-password-container").hide();
            $("#reglog-login-form").show();
          }, 2000);
        } else {
          Toast.fire({
            icon: "error",
            title: response.data.message,
          });
        }
      },
      error: function () {
        Toast.fire({
          icon: "error",
          title: "Error sending request",
        });
      },
    });
  });
});

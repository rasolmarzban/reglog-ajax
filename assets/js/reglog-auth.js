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

  const OTP_ENABLED = (typeof reglog_ajax !== "undefined" && reglog_ajax.otp_enabled === true) || typeof reglog_ajax === "undefined";
  const PERSIAN_MODE = typeof reglog_ajax !== "undefined" && reglog_ajax.persian_mode === true;
  const PHONE_REQUIRED = typeof reglog_ajax !== "undefined" && reglog_ajax.phone_required === true;
  const I18N = typeof reglog_ajax !== "undefined" && reglog_ajax.i18n ? reglog_ajax.i18n : {};

  if (PERSIAN_MODE) {
    Toast.mixin({ position: "top-start" });
  }

  function t(key, fallback) {
    if (I18N && typeof I18N[key] === "string") return I18N[key];
    return fallback;
  }

  $("#reglog-login-form").on("submit", function (e) {
    e.preventDefault();
    let formData = $(this).serialize() + "&action=reglog_login";

    $.post(customAuth.ajax_url, formData, function (response) {
      if (response.success) {
        Toast.fire({
          icon: "success",
          title: response.data.message,
        });
        if (response.data.redirect) {
          window.location.href = response.data.redirect;
        }
      } else {
        Toast.fire({
          icon: "error",
          title: response.data.message,
        });
      }
    });
  });

  $("#reglog-register-form").on("submit", function (e) {
    e.preventDefault();
    const $form = $(this);

    let phoneVal = $("#reg_phone").val() || "";
    if (PHONE_REQUIRED) {
      phoneVal = $.trim(phoneVal);
      if (phoneVal === "" || !/^\d{10,15}$/.test(phoneVal)) {
        Toast.fire({
          icon: "error",
          title: t("invalid_phone", "Please enter a valid phone number"),
        });
        $("#reg_phone").focus();
        return;
      }
    }

    let formData = $form.serialize() + "&action=reglog_register";

    $.post(customAuth.ajax_url, formData, function (response) {
      if (response.success) {
        Toast.fire({
          icon: "success",
          title: response.data.message,
        });
        if (response.data.redirect) {
          window.location.href = response.data.redirect;
        }
      } else {
        Toast.fire({
          icon: "error",
          title: response.data.message,
        });
      }
    });
  });

  $("#reset-password-link").click(function (e) {
    e.preventDefault();
    $("#reglog-login-form").hide();
    $("#reset-password-container").show();
  });

  $("#back-to-login-link").click(function (e) {
    e.preventDefault();
    $("#reset-password-container").hide();
    $("#reglog-login-form").show();
  });

  $("#send-reg-otp").click(function () {
    let phone = $("#reg_phone").val();
    if (!phone || !/^\d{10,15}$/.test(phone)) {
      Toast.fire({ icon: "error", title: t("invalid_phone", "Please enter a valid phone number") });
      return;
    }

    if (!OTP_ENABLED) {
      $("#reg-otp-group").hide();
      Toast.fire({ icon: "success", title: t("phone_verified", "Phone number verified (OTP disabled)") });
      return;
    }

    let btn = $(this);
    btn.prop("disabled", true).text(t("sending", "Sending..."));

    $.post(customAuth.ajax_url, { action: "reglog_send_otp", phone: phone }, function (response) {
      if (response.success) {
        if (response.data && response.data.otp_disabled) {
          $("#reg-otp-group").hide();
          Toast.fire({ icon: "success", title: response.data.message });
          btn.prop("disabled", false).text(t("send_code", "Send Code"));
        } else {
          Toast.fire({ icon: "success", title: response.data.message });
          $("#reg-otp-group").show();
          startTimer(btn, 60);
        }
      } else {
        Toast.fire({ icon: "error", title: response.data.message });
        btn.prop("disabled", false).text(t("send_code", "Send Code"));
      }
    }).fail(function () {
      Toast.fire({ icon: "error", title: t("connection_error", "Connection error") });
      btn.prop("disabled", false).text(t("send_code", "Send Code"));
    });
  });

  $("#send-login-otp").click(function () {
    let phone = $("#login_email_phone").val();
    if (!phone || !/^\d{10,15}$/.test(phone)) {
      Toast.fire({ icon: "error", title: t("invalid_phone", "Please enter a valid phone number") });
      return;
    }

    if (!OTP_ENABLED) {
      $("#login-otp-group").hide();
      $("#login_password").show();
      Toast.fire({ icon: "success", title: t("otp_disabled_msg", "Please enter your password to login") });
      return;
    }

    let btn = $(this);
    btn.prop("disabled", true).text(t("sending", "Sending..."));

    $.post(customAuth.ajax_url, { action: "reglog_send_otp", phone: phone }, function (response) {
      if (response.success) {
        if (response.data && response.data.otp_disabled) {
          $("#login-otp-group").hide();
          $("#login_password").show();
          Toast.fire({ icon: "success", title: t("otp_disabled_msg", "Please enter your password") });
          btn.prop("disabled", false).text(t("send_code", "Send Code"));
        } else {
          Toast.fire({ icon: "success", title: response.data.message });
          $("#login-otp-group").show();
          $("#login_password").hide();
          startTimer(btn, 60);
        }
      } else {
        Toast.fire({ icon: "error", title: response.data.message });
        btn.prop("disabled", false).text(t("send_code", "Send Code"));
      }
    }).fail(function () {
      Toast.fire({ icon: "error", title: t("connection_error", "Connection error") });
      btn.prop("disabled", false).text(t("send_code", "Send Code"));
    });
  });

  $("#login_email_phone").on("input", function () {
    let val = $(this).val();
    if (/^\d{10,15}$/.test(val)) {
      if (OTP_ENABLED) {
        $("#send-login-otp").show();
      } else {
        $("#send-login-otp").hide();
        $("#login_password").show();
      }
    } else {
      $("#send-login-otp").hide();
      $("#login-otp-group").hide();
      $("#login_password").show();
    }
  });

  function startTimer(btn, seconds) {
    let timer = seconds;
    let interval = setInterval(function () {
      btn.text(t("resend_in", "Resend in ") + timer + "s");
      timer--;
      if (timer < 0) {
        clearInterval(interval);
        btn.prop("disabled", false).text(t("send_code", "Send Code"));
      }
    }, 1000);
  }

  $("#reglog-reset-password-form").submit(function (e) {
    e.preventDefault();

    var newPassword = $('input[name="new_password"]').val();
    var confirmPassword = $('input[name="confirm_password"]').val();
    var username = $('input[name="reset_username"]').val();

    if (newPassword !== confirmPassword) {
      Toast.fire({
        icon: "error",
        title: t("pass_mismatch", "Passwords do not match"),
      });
      return;
    }

    if (newPassword.length < 6) {
      Toast.fire({
        icon: "error",
        title: t("pass_min_char", "Password must be at least 6 characters"),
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
          title: t("resetting_pass", "Resetting password..."),
        });
      },
      success: function (response) {
        if (response.success) {
          Toast.fire({
            icon: "success",
            title: response.data.message,
          });
          $("#reglog-reset-password-form")[0].reset();
          setTimeout(function () {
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
          title: t("connection_error", "Error sending request"),
        });
      },
    });
  });

  if (!OTP_ENABLED) {
    $("#reg-otp-group, #login-otp-group").hide();
    $("#send-reg-otp, #send-login-otp").hide();
  }
});

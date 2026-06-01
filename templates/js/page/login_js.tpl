<script>
function normalMessage(type, title, message) {
    $(".errors").html('<div class="alert alert-' + type + ' alert-has-icon"><div class="alert-icon"><i class="far fa-lightbulb"></i></div><div class="alert-body"><button class="close" data-dismiss="alert"><span>&times;</span></button><div class="alert-title">' + title + '</div>' + message + '</div></div>').slideDown();
}

document.addEventListener('DOMContentLoaded', function() {
    var form = document.querySelector('.authenticate');
    var submitBtn = document.querySelector('.btn-submit');

    // ── Fetch API login submit (replaces $.ajaxForm) ─────────────────────────
    form.addEventListener('submit', function(e) {
        e.preventDefault();

        // Collect all form fields including hidden _key, category, submitted
        var body = {};
        new FormData(form).forEach(function(val, key) { body[key] = val; });

        // Show loading state on button
        if (submitBtn) submitBtn.classList.add('btn-progress');

        Api.post('{$base_url}serverside/forms/login.php', body)
            .then(function(data) {

                // response:1 — login success, reload after timer
                if (data.response == 1) {
                    if (submitBtn) submitBtn.classList.add('disabled');
                    var t1;
                    Swal.fire({
                        title: "Success",
                        icon: "success",
                        html: data.msg,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: { confirmButton: 'btn-primary' },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: function() {
                            Swal.showLoading();
                            var b = Swal.getPopup().querySelector("b");
                            t1 = setInterval(function() {
                                if (b) b.textContent = '' + Swal.getTimerLeft();
                            }, 100);
                        },
                        willClose: function() { clearInterval(t1); }
                    }).then(function(result) {
                        if (result.dismiss === Swal.DismissReason.timer) location.reload();
                    });
                }

                // response:2 — invalid site key
                if (data.response == 2) {
                    Swal.fire({
                        title: "Failed",
                        html: data.msg,
                        icon: "error",
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: function() { Swal.getConfirmButton().blur(); }
                    });
                }

                // response:3 — wrong credentials
                if (data.response == 3) {
                    Swal.fire({
                        title: "Failed",
                        html: data.errormsg,
                        icon: "error",
                        allowOutsideClick: false,
                        allowEscapeKey: false
                    });
                }

                // response:4 — 2FA / confirmation required
                if (data.response == 4) {
                    if (submitBtn) submitBtn.disabled = true;
                    var t4;
                    Swal.fire({
                        title: "Success",
                        icon: "success",
                        html: data.msg,
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        customClass: { confirmButton: 'btn-primary' },
                        timer: 3000,
                        timerProgressBar: true,
                        didOpen: function() {
                            Swal.showLoading();
                            var b = Swal.getPopup().querySelector("b");
                            t4 = setInterval(function() {
                                if (b) b.textContent = '' + Swal.getTimerLeft();
                            }, 100);
                        },
                        willClose: function() { clearInterval(t4); }
                    }).then(function(result) {
                        if (result.dismiss === Swal.DismissReason.timer) {
                            location.href = "confirmation?id=" + data.id;
                        }
                    });
                }
            })
            .catch(function(err) {
                // HTTP errors (500, 403, 0), timeouts, non-JSON responses
                var tc;
                Swal.fire({
                    title: "Error",
                    icon: "error",
                    html: "Failed getting data from ajax.<br><b>" + (err.statusCode || '') + "</b>",
                    allowOutsideClick: false,
                    allowEscapeKey: false,
                    customClass: { confirmButton: 'btn-primary' },
                    timer: 3000,
                    timerProgressBar: true,
                    didOpen: function() {
                        Swal.showLoading();
                        var b = Swal.getPopup().querySelector("b");
                        tc = setInterval(function() {
                            if (b) b.textContent = '' + Swal.getTimerLeft();
                        }, 100);
                    },
                    willClose: function() { clearInterval(tc); }
                }).then(function(result) {
                    if (result.dismiss === Swal.DismissReason.timer) location.reload();
                });
            })
            .finally(function() {
                if (submitBtn) submitBtn.classList.remove('btn-progress');
            });
    });

    // ── Password visibility toggle ────────────────────────────────────────────
    var passwordField = document.getElementById("user_pass");
    var togglePassword = document.querySelector(".password-toggle-icon i");
    if (togglePassword && passwordField) {
        togglePassword.addEventListener("click", function() {
            if (passwordField.type === "password") {
                passwordField.type = "text";
                togglePassword.classList.remove("fa-eye");
                togglePassword.classList.add("fa-eye-slash");
            } else {
                passwordField.type = "password";
                togglePassword.classList.remove("fa-eye-slash");
                togglePassword.classList.add("fa-eye");
            }
        });
    }
});
</script>
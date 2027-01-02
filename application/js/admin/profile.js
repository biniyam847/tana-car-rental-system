
document.addEventListener("DOMContentLoaded", function () {
    // Password visibility
    const passwordToggles = document.querySelectorAll(".password-toggle");

    passwordToggles.forEach(function (toggle) {
        toggle.addEventListener("click", function () {
            const targetId = toggle.dataset.target;
            const passwordInput = document.getElementById(targetId);
            const icon = toggle.querySelector("i");

            if (!passwordInput) {
                return;
            }

            if (passwordInput.type === "password") {
                passwordInput.type = "text";
                icon.classList.remove("fa-eye");
                icon.classList.add("fa-eye-slash");
                toggle.setAttribute("aria-label", "Hide password");
            } else {
                passwordInput.type = "password";
                icon.classList.remove("fa-eye-slash");
                icon.classList.add("fa-eye");
                toggle.setAttribute("aria-label", "Show password");
            }
        });
    });

    // Close feedback message
    const feedbackMessage = document.querySelector(".profile-feedback");
    const feedbackClose = document.querySelector(".feedback-close");

    if (feedbackMessage) {
        if (feedbackClose) {
            feedbackClose.addEventListener("click", function () {
                feedbackMessage.remove();
            });
        }

        setTimeout(function () {
            if (feedbackMessage.isConnected) {
                feedbackMessage.remove();
            }
        }, 5000);
    }

    // Password form validation
    const passwordForm = document.querySelector(".change-password-form");

    if (passwordForm) {
        passwordForm.addEventListener("submit", function (event) {
            const currentPassword = document.getElementById("current_password");
            const newPassword = document.getElementById("new_password");
            const confirmPassword = document.getElementById("confirm_password");

            if (!currentPassword || !newPassword || !confirmPassword) {
                return;
            }

            const currentValue = currentPassword.value.trim();
            const newValue = newPassword.value;
            const confirmValue = confirmPassword.value;

            if (!currentValue || !newValue || !confirmValue) {
                event.preventDefault();
                alert("Please fill in all password fields.");
                return;
            }

            if (newValue.length < 8) {
                event.preventDefault();
                alert("Your new password must contain at least 8 characters.");
                newPassword.focus();
                return;
            }

            if (!/[A-Za-z]/.test(newValue) || !/[0-9]/.test(newValue)) {
                event.preventDefault();
                alert("Your new password must contain at least one letter and one number.");
                newPassword.focus();
                return;
            }

            if (newValue !== confirmValue) {
                event.preventDefault();
                alert("New password and confirm password do not match.");
                confirmPassword.focus();
                return;
            }

            if (newValue === currentValue) {
                event.preventDefault();
                alert("Your new password must be different from your current password.");
                newPassword.focus();
            }
        });
    }
});

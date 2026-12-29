
document.addEventListener('DOMContentLoaded', function () {

  const el = (id) => document.getElementById(id);

  // Preserve the booking redirect when opening the login page.
  const params = new URLSearchParams(window.location.search);
  const redirectTarget = params.get('redirect');

  if (redirectTarget === 'booking') {
    document.querySelectorAll('a[href="login.php"]').forEach(function (link) {
      link.href = 'login.php?redirect=booking';
    });
  }

  // Show and hide passwords.
  function wireToggle(inputId, btnId, iconId) {
    const input = el(inputId);
    const btn = el(btnId);
    const icon = el(iconId);

    if (!input || !btn || !icon) return;

    btn.addEventListener('click', function () {
      const isPass = input.type === 'password';

      input.type = isPass ? 'text' : 'password';

      icon.className = isPass
        ? 'fa-regular fa-eye-slash'
        : 'fa-regular fa-eye';
    });
  }

  wireToggle('reg-password', 'toggle-reg-password', 'reg-password-icon');

  wireToggle(
    'reg-confirm-password',
    'toggle-confirm-password',
    'confirm-password-icon'
  );

  // Registration form validation.
  const form = el('register-form');
  const errorAlert = el('register-error-alert');
  const errorMessage = el('register-error-message');

  const submitBtn = el('register-submit-btn');
  const spinner = el('register-spinner');
  const btnLabel = el('register-btn-label');

  function showError(message) {
    if (errorMessage) {
      errorMessage.textContent = message;
    }

    if (errorAlert) {
      errorAlert.classList.remove('hidden');
    }
  }

  if (form) {
    form.addEventListener('submit', function (event) {

      const fullNameInput = el('reg-fullname');
      const emailInput = el('reg-email');
      const phoneInput = el('reg-phone');
      const passwordInput = el('reg-password');
      const confirmInput = el('reg-confirm-password');

      const fullName = fullNameInput.value.trim();
      const email = emailInput.value.trim();
      const phone = phoneInput.value.trim();
      const password = passwordInput.value;
      const confirmPassword = confirmInput.value;

      // Hide the previous error.
      if (errorAlert) {
        errorAlert.classList.add('hidden');
      }

      if (fullName.length < 2) {
        event.preventDefault();
        showError('Please enter your full name.');
        fullNameInput.focus();
        return;
      }

      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        event.preventDefault();
        showError('Please enter a valid email address.');
        emailInput.focus();
        return;
      }

      if (!/^\+?[\d\s\-()]{9,18}$/.test(phone)) {
        event.preventDefault();
        showError('Please enter a valid phone number.');
        phoneInput.focus();
        return;
      }

      if (password.length < 8) {
        event.preventDefault();
        showError('Password must be at least 8 characters long.');
        passwordInput.focus();
        return;
      }

      if (password !== confirmPassword) {
        event.preventDefault();
        showError('Passwords do not match. Please re-enter your confirmation password.');
        confirmInput.focus();
        return;
      }

      // Allow PHP to process registration.
      if (submitBtn) submitBtn.disabled = true;

      if (spinner) {
        spinner.classList.remove('hidden');
      }

      if (btnLabel) {
        btnLabel.textContent = 'Creating Account...';
      }

    });
  }

});

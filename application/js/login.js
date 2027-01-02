
document.addEventListener('DOMContentLoaded', function () {

  const loginForm = document.getElementById('login-form');
  const emailInput = document.getElementById('login-email');
  const passwordInput = document.getElementById('login-password');

  const errorAlert = document.getElementById('login-error-alert');
  const errorMessage = document.getElementById('login-error-message');

  const submitBtn = document.getElementById('login-submit-btn');
  const spinner = document.getElementById('login-spinner');
  const btnLabel = document.getElementById('login-btn-label');

  const togglePasswordBtn = document.getElementById('toggle-password-visibility');
  const passwordIcon = document.getElementById('password-visibility-icon');

  const forgotTrigger = document.getElementById('forgot-password-trigger');
  const forgotPanel = document.getElementById('forgot-password-panel');


  /*  Login Alert Functions*/

  function showError(message) {

    if (errorMessage) {
      errorMessage.textContent = message;
    }

    if (errorAlert) {
      errorAlert.classList.remove('hidden');
    }

  }


  /* Email Validation*/

  function isValidEmail(email) {

    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

  }


  /* Show / Hide Password */

  if (togglePasswordBtn && passwordInput) {

    togglePasswordBtn.addEventListener('click', function () {

      const isHidden = passwordInput.type === 'password';

      passwordInput.type = isHidden ? 'text' : 'password';

      if (passwordIcon) {

        passwordIcon.className = isHidden
          ? 'fa-regular fa-eye-slash'
          : 'fa-regular fa-eye';

      }

    });

  }


  /*   Forgot Password Notification */

  if (forgotTrigger && forgotPanel) {

    forgotTrigger.addEventListener('click', function () {

      forgotPanel.classList.remove('hidden');

    });

  }


  /* Login Form Validation and Submission */

  if (loginForm) {

    loginForm.addEventListener('submit', function (event) {

      const email = emailInput ? emailInput.value.trim() : '';
      const password = passwordInput ? passwordInput.value : '';

      if (!isValidEmail(email)) {

        event.preventDefault();

        showError('Please enter a valid email address.');

        return;

      }

      if (!password) {

        event.preventDefault();

        showError('Please enter your password.');

        return;

      }


      /* Login Loading State */

      if (submitBtn) {
        submitBtn.disabled = true;
      }

      if (spinner) {
        spinner.classList.remove('hidden');
      }

      if (btnLabel) {
        btnLabel.textContent = 'Signing in...';
      }

    });

  }

});

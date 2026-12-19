document.addEventListener('DOMContentLoaded', function () {
  const params = new URLSearchParams(window.location.search);
  const redirectTarget = params.get('redirect');

  const pendingNotice = document.getElementById('pending-booking-notice');
  const pendingText = document.getElementById('pending-booking-text');

  const errorAlert = document.getElementById('login-error-alert');
  const errorMessage = document.getElementById('login-error-message');
  const successAlert = document.getElementById('login-success-alert');
  const successMessage = document.getElementById('login-success-message');

  const loginForm = document.getElementById('login-form');
  const emailInput = document.getElementById('login-email');
  const passwordInput = document.getElementById('login-password');
  const submitBtn = document.getElementById('login-submit-btn');
  const spinner = document.getElementById('login-spinner');
  const btnLabel = document.getElementById('login-btn-label');

  const togglePasswordBtn = document.getElementById('toggle-password-visibility');
  const passwordIcon = document.getElementById('password-visibility-icon');

  const forgotTrigger = document.getElementById('forgot-password-trigger');
  const forgotPanel = document.getElementById('forgot-password-panel');
  const closeForgotBtn = document.getElementById('close-forgot-panel');
  const recoveryEmailInput = document.getElementById('recovery-email');
  const sendRecoveryBtn = document.getElementById('send-recovery-btn');
  const recoveryFeedback = document.getElementById('recovery-feedback');

  function getPendingBooking() {
    try {
      const raw =
        sessionStorage.getItem('tanaCar_pending_booking') ||
        localStorage.getItem('tanaCar_pending_booking');
      return raw ? JSON.parse(raw) : null;
    } catch (e) {
      return null;
    }
  }

  function showError(message) {
    if (successAlert) successAlert.classList.add('hidden');
    if (errorMessage) errorMessage.textContent = message;
    if (errorAlert) errorAlert.classList.remove('hidden');
  }

  function showSuccess(message) {
    if (errorAlert) errorAlert.classList.add('hidden');
    if (successMessage) successMessage.textContent = message;
    if (successAlert) successAlert.classList.remove('hidden');
  }

  function isValidEmail(email) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);
  }

  const pendingBooking = getPendingBooking();

  if (redirectTarget === 'booking' && pendingBooking) {
    if (pendingNotice) pendingNotice.classList.remove('hidden');
    if (pendingText && pendingBooking.carName) {
      pendingText.textContent =
        'Sign in to complete your booking for ' +
        pendingBooking.carName +
        ' (' +
        (pendingBooking.pickupLocation || 'Poly') +
        ', ' +
        (pendingBooking.pickupDate || '') +
        ' to ' +
        (pendingBooking.returnDate || '') +
        ').';
    }

    document.querySelectorAll('a[href="signup.html"]').forEach(function (link) {
      link.href = 'signup.html?redirect=booking';
    });
  }

  if (togglePasswordBtn && passwordInput) {
    togglePasswordBtn.addEventListener('click', function () {
      const isHidden = passwordInput.type === 'password';
      passwordInput.type = isHidden ? 'text' : 'password';
      if (passwordIcon) {
        passwordIcon.className = isHidden ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
      }
    });
  }

  if (forgotTrigger && forgotPanel) {
    forgotTrigger.addEventListener('click', function () {
      forgotPanel.classList.remove('hidden');
      if (recoveryEmailInput && emailInput && emailInput.value) {
        recoveryEmailInput.value = emailInput.value.trim();
      }
    });
  }

  if (closeForgotBtn && forgotPanel) {
    closeForgotBtn.addEventListener('click', function () {
      forgotPanel.classList.add('hidden');
      if (recoveryFeedback) recoveryFeedback.classList.add('hidden');
    });
  }

  if (sendRecoveryBtn && recoveryEmailInput && recoveryFeedback) {
    sendRecoveryBtn.addEventListener('click', function () {
      const recoveryEmail = recoveryEmailInput.value.trim();
      if (!isValidEmail(recoveryEmail)) {
        recoveryFeedback.textContent = 'Please enter a valid registered email address.';
        recoveryFeedback.classList.remove('hidden');
        return;
      }

      recoveryFeedback.textContent =
        'If an account exists for ' + recoveryEmail + ', a reset link has been sent.';
      recoveryFeedback.classList.remove('hidden');
    });
  }

  if (loginForm) {
    loginForm.addEventListener('submit', function (event) {
      event.preventDefault();

      const email = emailInput ? emailInput.value.trim() : '';
      const password = passwordInput ? passwordInput.value : '';

      if (!isValidEmail(email)) {
        showError('Please enter a valid email address.');
        return;
      }

      if (!password) {
        showError('Please enter your password.');
        return;
      }

      if (submitBtn) submitBtn.disabled = true;
      if (spinner) spinner.classList.remove('hidden');
      if (btnLabel) btnLabel.textContent = 'Signing in...';

      localStorage.setItem('tanaCar_customer_logged_in', 'true');
      localStorage.setItem(
        'tanaCar_user',
        JSON.stringify({
          email: email,
          name: email.split('@')[0]
        })
      );

      if (redirectTarget === 'booking' && pendingBooking) {
        showSuccess('Signed in successfully. Completing your booking...');

        const query = new URLSearchParams({
          ref: pendingBooking.bookingRef || '',
          id: pendingBooking.carId || '',
          location: pendingBooking.pickupLocation || 'Poly',
          pickup: pendingBooking.pickupDate || '',
          return: pendingBooking.returnDate || '',
          pickupTime: pendingBooking.pickupTime || '',
          returnTime: pendingBooking.returnTime || ''
        });

        setTimeout(function () {
          window.location.href = 'booking-confirmation.html?' + query.toString();
        }, 600);
      } else {
        showSuccess('Signed in successfully. Redirecting...');
        setTimeout(function () {
          window.location.href = 'index.html';
        }, 600);
      }
    });
  }
});
document.addEventListener('DOMContentLoaded', function () {
  const el = (id) => document.getElementById(id);
  const params = new URLSearchParams(window.location.search);
  const redirectTarget = params.get('redirect');

  let pendingBooking = null;
  try {
    const raw =
      sessionStorage.getItem('tanaCar_pending_booking') ||
      localStorage.getItem('tanaCar_pending_booking');
    if (raw) pendingBooking = JSON.parse(raw);
  } catch (e) {}

  if (redirectTarget === 'booking' && pendingBooking) {
    const notice = el('pending-booking-notice');
    const noticeText = el('pending-booking-text');

    if (noticeText) {
      noticeText.textContent =
        'Create your account to complete your ' +
        (pendingBooking.carName || 'vehicle') +
        ' booking (' +
        (pendingBooking.pickupLocation || 'Poly') +
        ' pickup' +
        (pendingBooking.pickupDate && pendingBooking.returnDate
          ? ', ' + pendingBooking.pickupDate + ' to ' + pendingBooking.returnDate
          : '') +
        '). Your dates and details are preserved.';
    }
    if (notice) notice.classList.remove('hidden');

    document.querySelectorAll('a[href="login.html"]').forEach(function (link) {
      link.href = 'login.html?redirect=booking';
    });
  }

  function wireToggle(inputId, btnId, iconId) {
    const input = el(inputId);
    const btn = el(btnId);
    const icon = el(iconId);
    if (!input || !btn || !icon) return;

    btn.addEventListener('click', function () {
      const isPass = input.type === 'password';
      input.type = isPass ? 'text' : 'password';
      icon.className = isPass ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
    });
  }

  wireToggle('reg-password', 'toggle-reg-password', 'reg-password-icon');
  wireToggle('reg-confirm-password', 'toggle-confirm-password', 'confirm-password-icon');

  const form = el('register-form');
  const errorAlert = el('register-error-alert');
  const errorMessage = el('register-error-message');
  const successAlert = el('register-success-alert');
  const successMessage = el('register-success-message');
  const submitBtn = el('register-submit-btn');
  const spinner = el('register-spinner');
  const btnLabel = el('register-btn-label');

  let isSubmitting = false;

  function showError(msg) {
    if (successAlert) successAlert.classList.add('hidden');
    if (errorMessage) errorMessage.textContent = msg;
    if (errorAlert) errorAlert.classList.remove('hidden');
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      e.preventDefault();
      if (isSubmitting) return;

      const fullNameInput = el('reg-fullname');
      const emailInput = el('reg-email');
      const phoneInput = el('reg-phone');
      const passwordInput = el('reg-password');
      const confirmInput = el('reg-confirm-password');

      const fullName = fullNameInput ? fullNameInput.value.trim() : '';
      const email = emailInput ? emailInput.value.trim() : '';
      const phone = phoneInput ? phoneInput.value.trim() : '';
      const password = passwordInput ? passwordInput.value : '';
      const confirmPassword = confirmInput ? confirmInput.value : '';

      if (fullName.length < 2) {
        showError('Please enter your full name.');
        if (fullNameInput) fullNameInput.focus();
        return;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showError('Please enter a valid email address.');
        if (emailInput) emailInput.focus();
        return;
      }
      if (!/^\+?[\d\s\-()]{9,18}$/.test(phone)) {
        showError('Please enter a valid phone number (e.g., +251 972 058 707).');
        if (phoneInput) phoneInput.focus();
        return;
      }
      if (password.length < 8) {
        showError('Password must be at least 8 characters long.');
        if (passwordInput) passwordInput.focus();
        return;
      }
      if (password !== confirmPassword) {
        showError('Passwords do not match. Please re-enter your confirmation password.');
        if (confirmInput) confirmInput.focus();
        return;
      }

      isSubmitting = true;
      if (errorAlert) errorAlert.classList.add('hidden');
      if (submitBtn) submitBtn.disabled = true;
      if (spinner) spinner.classList.remove('hidden');
      if (btnLabel) btnLabel.textContent = 'Creating Account...';

      setTimeout(function () {
        try {
          localStorage.setItem('tanaCar_customer_logged_in', 'true');
          localStorage.setItem(
            'tanaCar_user',
            JSON.stringify({
              name: fullName,
              email: email,
              phone: phone
            })
          );
        } catch (err) {}

        const goToConfirmation = redirectTarget === 'booking' && Boolean(pendingBooking);
        let destination = 'index.html';

        if (goToConfirmation) {
          const query = new URLSearchParams({
            ref: pendingBooking.bookingRef || '',
            id: pendingBooking.carId || '',
            location: pendingBooking.pickupLocation || 'Poly',
            pickup: pendingBooking.pickupDate || '',
            return: pendingBooking.returnDate || '',
            pickupTime: pendingBooking.pickupTime || '',
            returnTime: pendingBooking.returnTime || ''
          });
          destination = 'booking-confirmation.html?' + query.toString();
        } else if (redirectTarget === 'booking') {
          destination = 'booking.html';
        }

        if (successMessage) {
          successMessage.textContent = goToConfirmation
            ? 'Account created! Completing your booking...'
            : 'Account created successfully! Redirecting to TanaCarRental...';
        }
        if (successAlert) successAlert.classList.remove('hidden');

        setTimeout(function () {
          window.location.href = destination;
        }, 600);
      }, 400);
    });
  }
});
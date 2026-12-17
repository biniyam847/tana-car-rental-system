const el = (id) => document.getElementById(id);
let pendingBooking = null;
try {
  const raw = sessionStorage.getItem('polycar_pending_booking');
  if (raw) pendingBooking = JSON.parse(raw);
} catch (e) {}

if (pendingBooking) {
  el('pending-booking-text').textContent = `Create your account to complete your ${pendingBooking.carName || 'vehicle'} booking (${pendingBooking.pickupLocation || 'Poly'} pickup). Your dates and details are preserved.`;
  el('pending-booking-notice').classList.remove('hidden');
}

function wireToggle(inputId, btnId, iconId) {
  const input = el(inputId);
  const btn = el(btnId);
  const icon = el(iconId);
  if (!input || !btn || !icon) return;

  btn.addEventListener('click', () => {
    const isPass = input.type === 'password';
    input.type = isPass ? 'text' : 'password';
    icon.className = isPass ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
  });
}

wireToggle('reg-password', 'toggle-reg-password', 'reg-password-icon');
wireToggle('reg-confirm-password', 'toggle-confirm-password', 'confirm-password-icon');

const form = el('register-form');
let isSubmitting = false;

function showError(msg) {
  el('register-success-alert').classList.add('hidden');
  el('register-error-message').textContent = msg;
  el('register-error-alert').classList.remove('hidden');
}

if (form) {
  form.addEventListener('submit', (e) => {
    e.preventDefault();
    if (isSubmitting) return;

    const fullName = el('reg-fullname').value.trim();
    const email = el('reg-email').value.trim();
    const phone = el('reg-phone').value.trim();
    const password = el('reg-password').value;
    const confirmPassword = el('reg-confirm-password').value;

    if (fullName.length < 2) {
      showError('Please enter your full name.');
      el('reg-fullname').focus();
      return;
    }
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      showError('Please enter a valid email address.');
      el('reg-email').focus();
      return;
    }
    if (!/^\+?[\d\s\-()]{9,18}$/.test(phone)) {
      showError('Please enter a valid phone number (e.g., +251 972 058 707).');
      el('reg-phone').focus();
      return;
    }
    if (password.length < 8) {
      showError('Password must be at least 8 characters long.');
      el('reg-password').focus();
      return;
    }
    if (password !== confirmPassword) {
      showError('Passwords do not match. Please re-enter your confirmation password.');
      el('reg-confirm-password').focus();
      return;
    }

    isSubmitting = true;
    el('register-error-alert').classList.add('hidden');
    el('register-submit-btn').disabled = true;
    el('register-spinner').classList.remove('hidden');
    el('register-btn-label').textContent = 'Creating Account...';

    setTimeout(() => {
      try {
        sessionStorage.setItem('polycar_customer_logged_in', 'true');
        sessionStorage.setItem('polycar_customer_email', email);
        sessionStorage.setItem('polycar_customer_name', fullName);
      } catch (err) {}

      const hasPending = Boolean(pendingBooking) || new URLSearchParams(window.location.search).get('redirect') === 'booking';
      const destination = hasPending ? 'booking.html' : 'index.html';

      el('register-success-message').textContent = hasPending
        ? 'Account created! Returning to your preserved booking...'
        : 'Account created successfully! Redirecting to PolyCarRental...';
      el('register-success-alert').classList.remove('hidden');

      isSubmitting = false;
      el('register-submit-btn').disabled = false;
      el('register-spinner').classList.add('hidden');
      el('register-btn-label').textContent = 'Create Account';

      window.location.href = destination;
    }, 700);
  });
}
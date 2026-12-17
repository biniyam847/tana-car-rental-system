const el = (id) => document.getElementById(id);

let pendingBooking = null;
try {
  const raw = sessionStorage.getItem('polycar_pending_booking');
  if (raw) pendingBooking = JSON.parse(raw);
} catch (e) {}

if (pendingBooking) {
  el('pending-booking-text').textContent = `Sign in to complete your ${pendingBooking.carName || 'vehicle'} booking (${pendingBooking.pickupLocation || 'Poly'} pickup). Your dates and details are preserved.`;
  el('pending-booking-notice').classList.remove('hidden');
}

el('toggle-password-visibility').addEventListener('click', () => {
  const input = el('login-password');
  const icon = el('password-visibility-icon');
  const isPass = input.type === 'password';
  input.type = isPass ? 'text' : 'password';
  icon.className = isPass ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
});

const forgotPanel = el('forgot-password-panel');
el('forgot-password-trigger').addEventListener('click', () => {
  forgotPanel.classList.toggle('hidden');
  if (!forgotPanel.classList.contains('hidden') && !el('recovery-email').value) {
    el('recovery-email').value = el('login-email').value.trim();
  }
});

el('close-forgot-panel').addEventListener('click', () => forgotPanel.classList.add('hidden'));

el('send-recovery-btn').addEventListener('click', () => {
  const email = el('recovery-email').value.trim();
  const feedback = el('recovery-feedback');
  const valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email);

  feedback.textContent = valid
    ? `Password recovery instructions sent to ${email}.`
    : 'Please enter a valid registered email address.';
  feedback.className = valid ? 'recovery-feedback recovery-success' : 'recovery-feedback recovery-error';
});

let isSubmitting = false;

function showError(msg) {
  el('login-success-alert').classList.add('hidden');
  el('login-error-message').textContent = msg;
  el('login-error-alert').classList.remove('hidden');
}

el('login-form').addEventListener('submit', (e) => {
  e.preventDefault();
  if (isSubmitting) return;

  const email = el('login-email').value.trim();
  const password = el('login-password').value;

  if (!email) {
    showError('Email address is required.');
    el('login-email').focus();
    return;
  }
  if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
    showError('Please enter a valid email address.');
    el('login-email').focus();
    return;
  }
  if (!password) {
    showError('Password is required.');
    el('login-password').focus();
    return;
  }
  if (password.length < 6) {
    showError('Password must be at least 6 characters.');
    el('login-password').focus();
    return;
  }

  isSubmitting = true;
  el('login-error-alert').classList.add('hidden');
  el('login-submit-btn').disabled = true;
  el('login-spinner').classList.remove('hidden');
  el('login-btn-label').textContent = 'Signing in...';

  setTimeout(() => {
    try {
      sessionStorage.setItem('polycar_customer_logged_in', 'true');
      sessionStorage.setItem('polycar_customer_email', email);
    } catch (err) {}

    const hasPending = Boolean(pendingBooking) || new URLSearchParams(window.location.search).get('redirect') === 'booking';
    const destination = hasPending ? 'booking.html' : 'index.html';

    el('login-success-message').textContent = hasPending
      ? 'Signed in! Returning to your preserved booking...'
      : 'Signed in! Redirecting to PolyCarRental...';
    el('login-success-alert').classList.remove('hidden');

    isSubmitting = false;
    el('login-submit-btn').disabled = false;
    el('login-spinner').classList.add('hidden');
    el('login-btn-label').textContent = 'Sign In';

    window.location.href = destination;
  }, 700);
});
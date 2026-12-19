document.addEventListener('DOMContentLoaded', function () {
  const AIRPORT_FEE = 500;
  const allCars = typeof cars !== 'undefined' ? cars : [];

  function setText(id, value) {
    const el = document.getElementById(id);
    if (el && value !== undefined && value !== null && value !== '') {
      el.textContent = value;
    }
  }

  function formatETB(amount) {
    return Number(amount || 0).toLocaleString('en-US') + ' ETB';
  }

  function formatDate(dateStr) {
    if (!dateStr) return '—';
    const parsed = new Date(dateStr + 'T00:00:00');
    if (isNaN(parsed.getTime())) return dateStr;
    return parsed.toLocaleDateString('en-US', {
      month: 'short',
      day: 'numeric',
      year: 'numeric'
    });
  }

  function formatTime(timeStr) {
    if (!timeStr) return '—';
    if (timeStr.toUpperCase().includes('AM') || timeStr.toUpperCase().includes('PM')) {
      return timeStr;
    }
    const parts = timeStr.split(':');
    if (parts.length < 2) return timeStr;
    let hour = Number(parts[0]);
    const minute = parts[1];
    const suffix = hour >= 12 ? 'PM' : 'AM';
    hour = hour % 12 || 12;
    return String(hour).padStart(2, '0') + ':' + minute + ' ' + suffix;
  }

  function showError(message) {
    const errorState = document.getElementById('booking-error-state');
    const confirmedContent = document.getElementById('booking-confirmed-content');
    const errorText = document.getElementById('booking-error-text');

    if (confirmedContent) confirmedContent.classList.add('hidden');
    if (errorState) errorState.classList.remove('hidden');
    if (errorText && message) errorText.textContent = message;
  }

  function renderConfirmation(record) {
    const errorState = document.getElementById('booking-error-state');
    const confirmedContent = document.getElementById('booking-confirmed-content');

    if (!record) {
      showError('We could not find a booking record to display. Please choose a vehicle and submit a booking first.');
      return;
    }

    const matchedCar = allCars.find(function (item) {
      return String(item.id) === String(record.carId);
    });

    const carName = record.carName || (matchedCar ? matchedCar.name : 'Selected Vehicle');
    const carCategory = record.carCategory || (matchedCar ? matchedCar.category : '—');
    const carImage = record.carImage || (matchedCar ? matchedCar.image : '');
    const carAlt = (matchedCar && matchedCar.alt) ? matchedCar.alt : carName;
    const transmission = record.transmission || (matchedCar ? matchedCar.transmission : '—');
    const seatsRaw = record.seats || (matchedCar ? matchedCar.seats : '—');
    const seatsText = String(seatsRaw).toLowerCase().includes('seat') ? seatsRaw : seatsRaw + ' Seats';
    const fuel = record.fuelType || record.fuel || (matchedCar ? matchedCar.fuel : 'Petrol');
    const fuelIcon = (matchedCar && matchedCar.fuelIcon) ? matchedCar.fuelIcon : 'fa-solid fa-gas-pump';

    const pricePerDay = Number(record.pricePerDay || record.dailyRate || (matchedCar ? matchedCar.price : 0));
    const days = Math.max(1, Number(record.rentalDays || record.days || 1));
    const isAirport = String(record.pickupLocation || '').toLowerCase().includes('airport');
    const pickupLocationText = isAirport ? 'Bahir Dar Airport' : 'Poly';
    const pickupFee = isAirport
      ? (record.pickupFee !== undefined ? Number(record.pickupFee) : AIRPORT_FEE)
      : 0;
    const baseCost = Number(record.baseRentalCost || (pricePerDay * days));
    const finalTotal = Number(record.finalTotal || (baseCost + pickupFee));

    const bookingRef = record.bookingRef || ('TAN-' + new Date().getFullYear() + '-0001');
    const bookingStatus = record.status || 'Pending Approval';

    if (errorState) errorState.classList.add('hidden');
    if (confirmedContent) confirmedContent.classList.remove('hidden');

    document.title = 'Booking ' + bookingRef + ' — TanaCarRental';

    setText('hero-booking-ref', bookingRef);
    setText('hero-booking-status', bookingStatus);
    setText('status-info-label', bookingStatus);

    setText('customer-full-name', record.customerName || 'Guest Customer');
    setText('customer-phone', record.customerPhone || 'Not provided yet');
    setText('customer-email', record.customerEmail || 'Not provided yet');

    const durationText = days + (days === 1 ? ' Day' : ' Days');
    setText('detail-pickup-location', pickupLocationText);
    setText('detail-duration', durationText);
    setText('detail-pickup-date', formatDate(record.pickupDate));
    setText('detail-pickup-time', formatTime(record.pickupTime));
    setText('detail-return-date', formatDate(record.returnDate));
    setText('detail-return-time', formatTime(record.returnTime));

    setText('pay-price-per-day', formatETB(pricePerDay));
    setText('pay-rental-days', durationText);
    setText('pay-base-cost', formatETB(baseCost));

    const feeRow = document.getElementById('pay-pickup-fee-row');
    if (feeRow) {
      if (pickupFee > 0) {
        setText('pay-pickup-fee-label', 'Airport pickup additional fee');
        setText('pay-pickup-fee', formatETB(pickupFee));
        feeRow.classList.remove('hidden');
      } else {
        feeRow.classList.add('hidden');
      }
    }

    setText('pay-final-total', formatETB(finalTotal));

    setText('car-category-badge', carCategory);
    setText('reserved-car-name', carName);
    setText('reserved-car-transmission', transmission);
    setText('reserved-car-seats', seatsText);
    setText('reserved-car-fuel', fuel);
    setText('reserved-car-rate', formatETB(pricePerDay));

    const fuelIconEl = document.getElementById('reserved-car-fuel-icon');
    if (fuelIconEl) fuelIconEl.className = fuelIcon;

    const imgEl = document.getElementById('reserved-car-image');
    if (imgEl && carImage) {
      imgEl.src = carImage;
      imgEl.alt = carAlt;
    }
  }

  const params = new URLSearchParams(window.location.search);
  if (params.get('status') === 'error') {
    showError('We could not verify this booking reference under your account. Please check your bookings list or contact support.');
    return;
  }

  let bookingRecord = null;
  let savedUser = null;

  try {
    const rawBooking =
      sessionStorage.getItem('tanaCar_pending_booking') ||
      localStorage.getItem('tanaCar_pending_booking');
    const rawUser =
      sessionStorage.getItem('tanaCar_user') ||
      localStorage.getItem('tanaCar_user');

    if (rawBooking) bookingRecord = JSON.parse(rawBooking);
    if (rawUser) savedUser = JSON.parse(rawUser);
  } catch (err) {
    bookingRecord = null;
  }

  // Fallback to URL parameters if browser storage wasn't preserved across pages
  if (!bookingRecord && params.get('id')) {
    const start = params.get('pickup') ? new Date(params.get('pickup') + 'T00:00:00') : null;
    const end = params.get('return') ? new Date(params.get('return') + 'T00:00:00') : null;
    const days = start && end && end > start
      ? Math.ceil((end - start) / (1000 * 60 * 60 * 24))
      : 1;

    bookingRecord = {
      bookingRef: params.get('ref') || ('TAN-' + new Date().getFullYear() + '-0001'),
      status: 'Pending Approval',
      carId: params.get('id'),
      pickupLocation: params.get('location') || 'Poly',
      pickupDate: params.get('pickup') || '',
      pickupTime: params.get('ptime') || '09:00',
      returnDate: params.get('return') || '',
      returnTime: params.get('rtime') || '09:00',
      rentalDays: days
    };
  }

  if (bookingRecord && savedUser) {
    bookingRecord.customerName = bookingRecord.customerName || savedUser.fullName || savedUser.name;
    bookingRecord.customerEmail = bookingRecord.customerEmail || savedUser.email;
    bookingRecord.customerPhone = bookingRecord.customerPhone || savedUser.phone;
  }

  renderConfirmation(bookingRecord);
});
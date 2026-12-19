document.addEventListener('DOMContentLoaded', function () {
  const allCars = typeof cars !== 'undefined' ? cars : [];
  if (allCars.length === 0) return;

  const AIRPORT_FEE = 500;
  const params = new URLSearchParams(window.location.search);
  const carId = params.get('id');

  let selectedCar = allCars.find(function (item) {
    return String(item.id) === String(carId);
  });

  if (!selectedCar) {
    selectedCar = allCars[0];
  }

  document.title = 'Book ' + selectedCar.name + ' — TanaCarRental';
  const detailsLink = document.getElementById('breadcrumb-details-link');
  if (detailsLink) {
    detailsLink.href = 'car-details.html?id=' + selectedCar.id;
  }

  const carImage = document.getElementById('booking-car-image');
  if (carImage) {
    carImage.src = selectedCar.image;
    carImage.alt = selectedCar.alt || selectedCar.name;
  }

  const carCategory = document.getElementById('booking-car-category');
  if (carCategory) carCategory.textContent = selectedCar.category;

  const carName = document.getElementById('booking-car-name');
  if (carName) carName.textContent = selectedCar.name;

  const carPrice = document.getElementById('booking-car-price');
  if (carPrice) carPrice.textContent = selectedCar.price.toLocaleString('en-US') + ' ETB';

  const carTransmission = document.getElementById('booking-car-transmission');
  if (carTransmission) carTransmission.textContent = selectedCar.transmission;

  const carSeats = document.getElementById('booking-car-seats');
  if (carSeats) carSeats.textContent = selectedCar.seats;

  const carFuel = document.getElementById('booking-car-fuel');
  if (carFuel) carFuel.textContent = selectedCar.fuel;

  const carFuelIcon = document.getElementById('booking-car-fuel-icon');
  if (carFuelIcon && selectedCar.fuelIcon) {
    carFuelIcon.className = selectedCar.fuelIcon;
  }

  const availabilityNote = document.getElementById('booking-availability-note');
  if (availabilityNote && selectedCar.availability !== 'Available') {
    availabilityNote.classList.remove('hidden');
  }

  const bookingForm = document.getElementById('booking-form');
  const locationSelect = document.getElementById('booking-pickup-location');
  const pickupDateInput = document.getElementById('booking-pickup-date');
  const pickupTimeInput = document.getElementById('booking-pickup-time');
  const returnDateInput = document.getElementById('booking-return-date');
  const returnTimeInput = document.getElementById('booking-return-time');

  const summaryDailyRate = document.getElementById('summary-daily-rate');
  const summaryDuration = document.getElementById('summary-duration');
  const summaryRentalTotal = document.getElementById('summary-rental-total');
  const summaryPickupLocation = document.getElementById('summary-pickup-location');
  const summaryAdditional = document.getElementById('summary-additional');
  const summaryFinalTotal = document.getElementById('summary-final-total');

  const validationError = document.getElementById('booking-validation-error');
  const validationMessage = document.getElementById('booking-validation-message');
  const confirmationAlert = document.getElementById('booking-confirmation-alert');
  const confirmationDetail = document.getElementById('booking-confirmation-detail');

  const today = new Date();
  const threeDaysLater = new Date(today);
  threeDaysLater.setDate(today.getDate() + 3);

  const paramLocation = params.get('location');
  if (locationSelect && paramLocation) {
    if (paramLocation === 'Bahir Dar Airport' || paramLocation === 'Airport') {
      locationSelect.value = 'Bahir Dar Airport';
    } else {
      locationSelect.value = 'Poly';
    }
  }

  if (pickupDateInput) {
    pickupDateInput.value = params.get('pickup') || today.toISOString().split('T')[0];
  }

  if (returnDateInput) {
    returnDateInput.value = params.get('return') || threeDaysLater.toISOString().split('T')[0];
    if (pickupDateInput && pickupDateInput.value) {
      returnDateInput.min = pickupDateInput.value;
    }
  }

  function validateDates() {
    if (!pickupDateInput || !returnDateInput || !pickupDateInput.value || !returnDateInput.value) {
      return { valid: false, message: 'Please select both pickup and return dates.' };
    }

    returnDateInput.min = pickupDateInput.value;
    const start = new Date(pickupDateInput.value + 'T00:00:00');
    const end = new Date(returnDateInput.value + 'T00:00:00');

    if (end <= start) {
      return { valid: false, message: 'Return date must be after pickup date.' };
    }

    return { valid: true, start: start, end: end };
  }

  function updatePriceSummary() {
    const dateCheck = validateDates();
    let days = 1;

    if (dateCheck.valid) {
      days = Math.ceil((dateCheck.end - dateCheck.start) / (1000 * 60 * 60 * 24));
      if (validationError) validationError.classList.add('hidden');
    } else {
      if (validationMessage) validationMessage.textContent = dateCheck.message;
      if (validationError) validationError.classList.remove('hidden');
      if (confirmationAlert) confirmationAlert.classList.add('hidden');
    }

    const location = locationSelect ? locationSelect.value : 'Poly';
    const pickupFee = location === 'Bahir Dar Airport' ? AIRPORT_FEE : 0;
    const baseCost = days * selectedCar.price;
    const finalTotal = baseCost + pickupFee;

    if (summaryDailyRate) summaryDailyRate.textContent = selectedCar.price.toLocaleString('en-US') + ' ETB';
    if (summaryDuration) summaryDuration.textContent = days + (days === 1 ? ' Day' : ' Days');
    if (summaryRentalTotal) summaryRentalTotal.textContent = baseCost.toLocaleString('en-US') + ' ETB';
    if (summaryPickupLocation) summaryPickupLocation.textContent = location;
    if (summaryAdditional) summaryAdditional.textContent = pickupFee.toLocaleString('en-US') + ' ETB';
    if (summaryFinalTotal) summaryFinalTotal.textContent = finalTotal.toLocaleString('en-US') + ' ETB';

    return {
      valid: dateCheck.valid,
      days: days,
      location: location,
      pickupFee: pickupFee,
      baseCost: baseCost,
      finalTotal: finalTotal
    };
  }

  updatePriceSummary();

  if (locationSelect) locationSelect.addEventListener('change', updatePriceSummary);
  if (pickupDateInput) pickupDateInput.addEventListener('change', updatePriceSummary);
  if (returnDateInput) returnDateInput.addEventListener('change', updatePriceSummary);

  if (bookingForm) {
    bookingForm.addEventListener('submit', function (e) {
      e.preventDefault();

      const summary = updatePriceSummary();
      if (!summary.valid) return;

      const randomCode = String(Math.floor(1000 + Math.random() * 9000));
      const bookingRef = 'TAN-' + new Date().getFullYear() + '-' + randomCode;

      let savedUser = null;
      try {
        const userRaw =
          sessionStorage.getItem('tanaCar_user') ||
          localStorage.getItem('tanaCar_user');
        if (userRaw) savedUser = JSON.parse(userRaw);
      } catch (err) {}

      const pendingBooking = {
        bookingRef: bookingRef,
        status: 'Pending Approval',
        carId: selectedCar.id,
        carName: selectedCar.name,
        carCategory: selectedCar.category,
        carImage: selectedCar.image,
        transmission: selectedCar.transmission,
        seats: selectedCar.seats,
        fuelType: selectedCar.fuel,
        pickupLocation: summary.location,
        pickupDate: pickupDateInput.value,
        pickupTime: pickupTimeInput ? pickupTimeInput.value : '09:00',
        returnDate: returnDateInput.value,
        returnTime: returnTimeInput ? returnTimeInput.value : '09:00',
        rentalDays: summary.days,
        pricePerDay: selectedCar.price,
        baseRentalCost: summary.baseCost,
        pickupFee: summary.pickupFee,
        finalTotal: summary.finalTotal,
        customerName: savedUser ? (savedUser.fullName || savedUser.name) : '',
        customerEmail: savedUser ? savedUser.email : '',
        customerPhone: savedUser ? savedUser.phone : ''
      };

      try {
        sessionStorage.setItem('tanaCar_pending_booking', JSON.stringify(pendingBooking));
        localStorage.setItem('tanaCar_pending_booking', JSON.stringify(pendingBooking));
      } catch (err) {}

      if (confirmationDetail) {
        confirmationDetail.textContent =
          'Reservation prepared for ' +
          selectedCar.name +
          ' (' +
          summary.days +
          (summary.days === 1 ? ' Day' : ' Days') +
          ', ' +
          summary.location +
          ' pickup, ' +
          summary.finalTotal.toLocaleString('en-US') +
          ' ETB).';
      }

      if (confirmationAlert) {
        confirmationAlert.classList.remove('hidden');
      }

      const query = new URLSearchParams({
        ref: bookingRef,
        id: selectedCar.id,
        location: summary.location,
        pickup: pickupDateInput.value,
        ptime: pickupTimeInput ? pickupTimeInput.value : '09:00',
        return: returnDateInput.value,
        rtime: returnTimeInput ? returnTimeInput.value : '09:00'
      });

      const isLoggedIn =
        sessionStorage.getItem('tanaCar_customer_logged_in') === 'true' ||
        localStorage.getItem('tanaCar_customer_logged_in') === 'true';

      if (isLoggedIn) {
        window.location.href = 'booking-confirmation.html?' + query.toString();
      } else {
        window.location.href = 'login.html?redirect=booking';
      }
    });
  }
});
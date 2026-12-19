document.addEventListener('DOMContentLoaded', function () {
  const allCars = typeof cars !== 'undefined' ? cars : [];
  if (allCars.length === 0) return;

  const params = new URLSearchParams(window.location.search);
  const carId = params.get('id');

  let selectedCar = allCars.find(function (item) {
    return String(item.id) === String(carId);
  });

  if (!selectedCar) {
    selectedCar = allCars[0];
  }

  document.title = selectedCar.name + ' — Car Details | TanaCarRental';
  const breadcrumbName = document.getElementById('breadcrumb-car-name');
  if (breadcrumbName) breadcrumbName.textContent = selectedCar.name;

  const carImage = document.getElementById('detail-car-image');
  if (carImage) {
    carImage.src = selectedCar.image;
    carImage.alt = selectedCar.alt || selectedCar.name;
  }

  const carCategory = document.getElementById('detail-car-category');
  if (carCategory) carCategory.textContent = selectedCar.category;

  const carBadge = document.getElementById('detail-car-badge');
  if (carBadge) {
    const isAvailable = selectedCar.availability === 'Available';
    carBadge.textContent = selectedCar.availability;
    carBadge.className = 'detail-badge ' + (isAvailable ? 'badge-available' : 'badge-unavailable');
  }

  const carName = document.getElementById('detail-car-name');
  if (carName) carName.textContent = selectedCar.name;

  const carPrice = document.getElementById('detail-car-price');
  if (carPrice) carPrice.textContent = selectedCar.price.toLocaleString() + ' ETB';

  const carDesc = document.getElementById('detail-car-desc');
  if (carDesc) carDesc.textContent = selectedCar.description;


  const specTransmission = document.getElementById('spec-transmission');
  if (specTransmission) specTransmission.textContent = selectedCar.transmission;

  const specFuel = document.getElementById('spec-fuel');
  if (specFuel) specFuel.textContent = selectedCar.fuel;

  const specSeats = document.getElementById('spec-seats');
  if (specSeats) specSeats.textContent = selectedCar.seats;

  const specYear = document.getElementById('spec-year');
  if (specYear) specYear.textContent = selectedCar.year || '2024';

  const specEngine = document.getElementById('spec-engine');
  if (specEngine) specEngine.textContent = selectedCar.engine || '1.8L';

  const specClimate = document.getElementById('spec-climate');
  if (specClimate) specClimate.textContent = selectedCar.climate || 'Yes';


  const featuresList = document.getElementById('detail-features-list');
  if (featuresList && Array.isArray(selectedCar.features) && selectedCar.features.length > 0) {
    featuresList.innerHTML = '';
    selectedCar.features.forEach(function (feature) {
      const li = document.createElement('li');
      li.innerHTML = '<i class="fa-solid fa-circle-check"></i><span>' + feature + '</span>';
      featuresList.appendChild(li);
    });
  }


  const bookingTitle = document.getElementById('booking-car-title');
  if (bookingTitle) bookingTitle.textContent = 'Book ' + selectedCar.name;

  const bookingRate = document.getElementById('booking-car-rate');
  if (bookingRate) bookingRate.textContent = selectedCar.price.toLocaleString() + ' ETB';

  const locationSelect = document.getElementById('booking-pickup-location');
  const pickupInput = document.getElementById('booking-pickup-date');
  const returnInput = document.getElementById('booking-return-date');
  const durationText = document.getElementById('booking-duration-text');
  const feeText = document.getElementById('booking-fee-text');
  const bookingError = document.getElementById('booking-error');
  const quickBookingForm = document.getElementById('quick-booking-form');

  const AIRPORT_FEE = 500;


  const today = new Date();
  const tomorrow = new Date(today);
  tomorrow.setDate(today.getDate() + 1);

  if (pickupInput && !pickupInput.value) {
    pickupInput.value = today.toISOString().split('T')[0];
  }
  if (returnInput && !returnInput.value) {
    returnInput.value = tomorrow.toISOString().split('T')[0];
  }

  function getPickupFee() {
    if (!locationSelect) return 0;
    return locationSelect.value === 'Bahir Dar Airport' ? AIRPORT_FEE : 0;
  }

  function updateEstimate() {
    if (!pickupInput || !returnInput || !durationText) return true;
    const start = pickupInput.value ? new Date(pickupInput.value) : null;
    const end = returnInput.value ? new Date(returnInput.value) : null;

    if (start && end && end < start) {
      if (bookingError) bookingError.classList.remove('hidden');
      return false;
    }

    if (bookingError) bookingError.classList.add('hidden');
    let days = 1;
    if (start && end && end > start) {
      days = Math.ceil((end - start) / (1000 * 60 * 60 * 24));
    }

    const rentalSubtotal = days * selectedCar.price;
    const pickupFee = getPickupFee();
    const grandTotal = rentalSubtotal + pickupFee;

    durationText.innerHTML =
      'Estimated total for ' +
      days +
      ' ' +
      (days === 1 ? 'day' : 'days') +
      ': <strong>' +
      grandTotal.toLocaleString() +
      ' ETB</strong>';

    if (feeText) {
      feeText.innerHTML =
        pickupFee > 0
          ? 'Airport Pickup Fee: <strong>+500 ETB</strong>'
          : 'Poly Branch Pickup Fee: <strong>Free (0 ETB)</strong>';
    }

    return true;
  }

  updateEstimate();

  if (locationSelect) locationSelect.addEventListener('change', updateEstimate);
  if (pickupInput) pickupInput.addEventListener('change', updateEstimate);
  if (returnInput) returnInput.addEventListener('change', updateEstimate);

  if (quickBookingForm) {
    quickBookingForm.addEventListener('submit', function (e) {
      e.preventDefault();
      if (!updateEstimate()) return;

      const pickupFee = getPickupFee();
      const query = new URLSearchParams({
        id: selectedCar.id,
        location: locationSelect ? locationSelect.value : 'Poly',
        pickup: pickupInput ? pickupInput.value : '',
        return: returnInput ? returnInput.value : '',
        fee: String(pickupFee),
      });

      window.location.href = 'booking.html?' + query.toString();
    });
  }


  const similarGrid = document.getElementById('similar-cars-grid');
  if (similarGrid) {
    const sameCategory = allCars.filter(function (item) {
      return String(item.id) !== String(selectedCar.id) && item.category === selectedCar.category;
    });
    const otherCars = allCars.filter(function (item) {
      return String(item.id) !== String(selectedCar.id) && item.category !== selectedCar.category;
    });
    const similarCars = sameCategory.concat(otherCars).slice(0, 3);

    similarGrid.innerHTML = '';
    similarCars.forEach(function (car) {
      const card = document.createElement('article');
      card.className = 'car-card';
      card.innerHTML = `
        <div class="car-image-box">
          <img src="${car.image}" alt="${car.alt || car.name}" class="car-image">
        </div>
        <div class="similar-card-body">
          <h3>${car.name}</h3>
          <footer class="similar-card-footer">
            <div class="price-value">
              <strong>${car.price.toLocaleString()} ETB</strong>
              <span>/day</span>
            </div>
            <a href="car-details.html?id=${car.id}" class="btn btn-primary btn-sm">View Details</a>
          </footer>
        </div>
      `;
      similarGrid.appendChild(card);
    });
  }
});
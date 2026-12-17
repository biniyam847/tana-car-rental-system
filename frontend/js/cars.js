
const cars = [
  {
    id: 1,
    name: 'Toyota Corolla',
    category: 'Sedan',
    description: 'High-efficiency urban commuter with smooth handling and great mileage.',
    image: '../images/cars/Toyota Corolla.jpg',
    alt: 'Silver Toyota Corolla Sedan',
    availability: 'Available',
    seats: '5 Seats',
    transmission: 'Auto',
    fuel: 'Petrol',
    fuelIcon: 'fa-solid fa-gas-pump',
    climate: 'A/C',
    price: 7500,
    wishlist: false,
    featured: true
  },
  {
    id: 2,
    name: 'BMW X5',
    category: 'SUV',
    description: 'Executive all-wheel-drive SUV with spacious cabin and refined comfort.',
    image: '../images/cars/BMW X5.jpg',
    alt: 'Dark slate grey BMW X5 SUV',
    availability: 'Available',
    seats: '5 Seats',
    transmission: 'Auto',
    fuel: 'Petrol',
    fuelIcon: 'fa-solid fa-gas-pump',
    climate: 'Climate',
    price: 15000,
    wishlist: false,
    featured: true
  },
  {
    id: 3,
    name: 'Hyundai Tucson',
    category: 'SUV',
    description: 'Spacious cabin with modern driver-assist technology and cargo room.',
    image: '../images/cars/Hyundai Tucson.jpeg',
    alt: 'Pearl white Hyundai Tucson SUV',
    availability: 'Unavailable',
    seats: '5 Seats',
    transmission: 'Manual',
    fuel: 'Diesel',
    fuelIcon: 'fa-solid fa-gas-pump',
    climate: 'A/C',
    price: 10000,
    wishlist: false,
    featured: true
  },
  {
    id: 4,
    name: 'Mercedes-Benz C-Class',
    category: 'Sedan',
    description: 'Refined executive comfort with quiet cabin and responsive handling.',
    image: '../images/cars/Mercedes-Benz C-Class.webp',
    alt: 'Obsidian black Mercedes-Benz C-Class Sedan',
    availability: 'Available',
    seats: '5 Seats',
    transmission: 'Auto',
    fuel: 'Petrol',
    fuelIcon: 'fa-solid fa-gas-pump',
    climate: 'Climate',
    price: 12500,
    wishlist: false,
    featured: true
  },
  {
    id: 5,
    name: 'Honda Civic',
    category: 'Sedan',
    description: 'Agile compact sedan with modern safety suite and comfortable seating.',
    image: '../images/cars/Honda Civic.webp',
    alt: 'Metallic silver-blue Honda Civic Sedan',
    availability: 'Available',
    seats: '5 Seats',
    transmission: 'Auto',
    fuel: 'Petrol',
    fuelIcon: 'fa-solid fa-gas-pump',
    climate: 'A/C',
    price: 8500,
    wishlist: false,
    featured: false
  },
  {
    id: 6,
    name: 'Toyota RAV4',
    category: 'SUV',
    description: 'Versatile all-wheel-drive SUV with hybrid fuel economy and comfort.',
    image: '../images/cars/Toyota RAV4.webp',
    alt: 'Silver-grey Toyota RAV4 Hybrid SUV',
    availability: 'Available',
    seats: '5 Seats',
    transmission: 'Auto',
    fuel: 'Hybrid',
    fuelIcon: 'fa-solid fa-leaf',
    climate: 'Dual A/C',
    price: 11000,
    wishlist: false,
    featured: false
  }
];

document.addEventListener('DOMContentLoaded', function () {
  const carsGrid = document.getElementById('cars-grid');
  if (!carsGrid) return;

  const navLinks = document.querySelectorAll('.nav-link');

  navLinks.forEach(function (link) {
    link.addEventListener('click', function () {
      navLinks.forEach(function (item) {
        item.classList.remove('active');
      });
      link.classList.add('active');
    });
  });

  const filterForm = document.getElementById('fleet-filter-form');
  const searchInput = document.getElementById('filter-search');
  const categorySelect = document.getElementById('filter-category');
  const transmissionSelect = document.getElementById('filter-transmission');
  const fuelSelect = document.getElementById('filter-fuel');
  const minPriceInput = document.getElementById('filter-min-price');
  const maxPriceInput = document.getElementById('filter-max-price');
  const availabilitySelect = document.getElementById('filter-availability');
  const sortSelect = document.getElementById('sort-select');
  const resetFiltersBtn = document.getElementById('reset-filters-btn');
  const emptyResetBtn = document.getElementById('empty-reset-btn');
  const resultsCount = document.getElementById('results-count');
  const emptyState = document.getElementById('empty-filter-state');
  const paginationWrap = document.getElementById('pagination-wrap');
  const prevPageBtn = document.getElementById('prev-page-btn');
  const nextPageBtn = document.getElementById('next-page-btn');
  const pageNumbers = document.getElementById('page-numbers');
  const pageInfo = document.getElementById('page-info');

  const carsPerPage = 6;
  let currentPage = 1;

  function createCarCard(car) {
    const card = document.createElement('article');
    card.className = 'car-card';

    const badgeClass = car.availability === 'Available' ? 'badge-available' : 'badge-unavailable';
    const wishlistBtnClass = car.wishlist ? 'wishlist-btn active' : 'wishlist-btn';
    const heartIconClass = car.wishlist ? 'fa-solid fa-heart' : 'fa-regular fa-heart';

    card.innerHTML = `
      <div class="car-image-box">
        <img src="${car.image}" alt="${car.alt}" class="car-image">
        <span class="badge ${badgeClass}">${car.availability}</span>
        <button type="button" class="${wishlistBtnClass}">
          <i class="${heartIconClass}"></i>
        </button>
      </div>
      <div class="car-body">
        <div class="car-info">
          <span class="car-category">${car.category}</span>
          <h3>${car.name}</h3>
          <p class="car-desc">${car.description}</p>
          <div class="car-specs">
            <div class="spec-item">
              <i class="fa-solid fa-user"></i>
              <span>${car.seats}</span>
            </div>
            <div class="spec-item">
              <i class="fa-solid fa-gear"></i>
              <span class="spec-transmission">${car.transmission}</span>
            </div>
            <div class="spec-item">
              <i class="${car.fuelIcon}"></i>
              <span class="spec-fuel">${car.fuel}</span>
            </div>
            <div class="spec-item">
              <i class="fa-solid fa-snowflake"></i>
              <span>${car.climate}</span>
            </div>
          </div>
        </div>
        <footer class="car-footer">
          <div class="car-price">
            <span class="price-label">Daily Rate</span>
            <div class="price-value">
              <strong>${car.price.toLocaleString()} ETB</strong>
              <span>/day</span>
            </div>
          </div>
          <div class="car-actions">
            <a href="car-details.html?id=${car.id}" class="btn btn-outline btn-sm">Details</a>
            <a href="booking.html?id=${car.id}" class="btn btn-primary btn-sm">Rent Now</a>
          </div>
        </footer>
      </div>
    `;

    const wishlistBtn = card.querySelector('.wishlist-btn');
    wishlistBtn.addEventListener('click', function () {
      car.wishlist = !car.wishlist;
      wishlistBtn.classList.toggle('active');

      const icon = wishlistBtn.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-regular');
        icon.classList.toggle('fa-solid');
      }
    });

    return card;
  }

  function updateCars(resetPage) {
    if (resetPage) currentPage = 1;

    const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
    const category = categorySelect ? categorySelect.value.toLowerCase() : 'all';
    const transmission = transmissionSelect ? transmissionSelect.value.toLowerCase() : 'all';
    const fuel = fuelSelect ? fuelSelect.value.toLowerCase() : 'all';
    const availability = availabilitySelect ? availabilitySelect.value.toLowerCase() : 'all';
    const minPrice = minPriceInput && minPriceInput.value !== '' ? Number(minPriceInput.value) : null;
    const maxPrice = maxPriceInput && maxPriceInput.value !== '' ? Number(maxPriceInput.value) : null;
    const sortBy = sortSelect ? sortSelect.value : 'default';

    const matchedCars = cars.filter(function (car) {
      const carName = car.name.toLowerCase();
      const carCategory = car.category.toLowerCase();
      const carTransmission = car.transmission.toLowerCase().includes('auto') ? 'automatic' : 'manual';
      const carFuel = car.fuel.toLowerCase();
      const carAvailability = car.availability.toLowerCase();

      return (
        (!query || carName.includes(query) || carCategory.includes(query)) &&
        (category === 'all' || carCategory === category) &&
        (transmission === 'all' || carTransmission === transmission) &&
        (fuel === 'all' || carFuel === fuel) &&
        (availability === 'all' || carAvailability === availability) &&
        (minPrice === null || car.price >= minPrice) &&
        (maxPrice === null || car.price <= maxPrice)
      );
    });

    if (sortBy === 'price-asc') {
      matchedCars.sort(function (a, b) {
        return a.price - b.price;
      });
    } else if (sortBy === 'price-desc') {
      matchedCars.sort(function (a, b) {
        return b.price - a.price;
      });
    } else if (sortBy === 'newest') {
      matchedCars.reverse();
    }

    const totalPages = Math.max(1, Math.ceil(matchedCars.length / carsPerPage));
    if (currentPage > totalPages) currentPage = totalPages;

    const startIndex = (currentPage - 1) * carsPerPage;
    const pageCars = matchedCars.slice(startIndex, startIndex + carsPerPage);

    carsGrid.innerHTML = '';
    pageCars.forEach(function (car) {
      carsGrid.appendChild(createCarCard(car));
    });

    if (resultsCount) {
      resultsCount.textContent = matchedCars.length > 0
        ? `Showing ${startIndex + 1}–${startIndex + pageCars.length} of ${matchedCars.length} vehicles`
        : 'Showing 0 vehicles';
    }

    if (emptyState) {
      emptyState.style.display = matchedCars.length > 0 ? 'none' : 'block';
    }

    if (paginationWrap) {
      paginationWrap.style.display = matchedCars.length > 0 ? 'flex' : 'none';
    }

    if (prevPageBtn) {
      prevPageBtn.disabled = currentPage <= 1;
      prevPageBtn.classList.toggle('page-disabled', currentPage <= 1);
    }

    if (nextPageBtn) {
      nextPageBtn.disabled = currentPage >= totalPages;
      nextPageBtn.classList.toggle('page-disabled', currentPage >= totalPages);
    }

    if (pageInfo) {
      pageInfo.textContent = `Page ${currentPage} of ${totalPages}`;
    }

    if (pageNumbers) {
      pageNumbers.innerHTML = '';
      for (let i = 1; i <= totalPages; i++) {
        const pageBtn = document.createElement('button');
        pageBtn.type = 'button';
        pageBtn.textContent = i;
        pageBtn.className = i === currentPage ? 'page-num active' : 'page-num';

        pageBtn.addEventListener('click', function () {
          currentPage = i;
          updateCars(false);
          document.querySelector('.cars-section').scrollIntoView({ behavior: 'smooth' });
        });

        pageNumbers.appendChild(pageBtn);
      }
    }
  }

  function resetFilters() {
    if (filterForm) filterForm.reset();
    if (sortSelect) sortSelect.value = 'default';
    updateCars(true);
  }

  if (filterForm) {
    filterForm.addEventListener('submit', function (event) {
      event.preventDefault();
      updateCars(true);
    });
  }

  if (searchInput) {
    searchInput.addEventListener('input', function () { updateCars(true); });
    searchInput.addEventListener('search', function () { updateCars(true); });
  }
  if (minPriceInput) minPriceInput.addEventListener('input', function () { updateCars(true); });
  if (maxPriceInput) maxPriceInput.addEventListener('input', function () { updateCars(true); });
  if (categorySelect) categorySelect.addEventListener('change', function () { updateCars(true); });
  if (transmissionSelect) transmissionSelect.addEventListener('change', function () { updateCars(true); });
  if (fuelSelect) fuelSelect.addEventListener('change', function () { updateCars(true); });
  if (availabilitySelect) availabilitySelect.addEventListener('change', function () { updateCars(true); });
  if (sortSelect) sortSelect.addEventListener('change', function () { updateCars(true); });
  if (resetFiltersBtn) resetFiltersBtn.addEventListener('click', resetFilters);
  if (emptyResetBtn) emptyResetBtn.addEventListener('click', resetFilters);

  if (prevPageBtn) {
    prevPageBtn.addEventListener('click', function () {
      if (currentPage > 1) {
        currentPage--;
        updateCars(false);
        document.querySelector('.cars-section').scrollIntoView({ behavior: 'smooth' });
      }
    });
  }

  if (nextPageBtn) {
    nextPageBtn.addEventListener('click', function () {
      currentPage++;
      updateCars(false);
      document.querySelector('.cars-section').scrollIntoView({ behavior: 'smooth' });
    });
  }

  updateCars(true);
});
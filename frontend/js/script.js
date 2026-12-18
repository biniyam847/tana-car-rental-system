document.addEventListener('DOMContentLoaded', function () {
  const navLinks = document.querySelectorAll('.nav-link');

  navLinks.forEach(function (link) {
    link.addEventListener('click', function () {
      navLinks.forEach(function (item) {
        item.classList.remove('active');
      });
      link.classList.add('active');
    });
  });

  const mobileMenuToggle = document.getElementById('mobile-menu-toggle');
  const mobileNav = document.getElementById('mobile-nav');

  if (mobileMenuToggle && mobileNav) {
    mobileMenuToggle.addEventListener('click', function () {
      mobileNav.classList.toggle('open');

      const icon = mobileMenuToggle.querySelector('i');
      if (icon) {
        if (mobileNav.classList.contains('open')) {
          icon.classList.remove('fa-bars');
          icon.classList.add('fa-xmark');
        } else {
          icon.classList.remove('fa-xmark');
          icon.classList.add('fa-bars');
        }
      }
    });

    const mobileLinks = mobileNav.querySelectorAll('a');
    mobileLinks.forEach(function (link) {
      link.addEventListener('click', function () {
        mobileNav.classList.remove('open');
        const icon = mobileMenuToggle.querySelector('i');
        if (icon) {
          icon.classList.remove('fa-xmark');
          icon.classList.add('fa-bars');
        }
      });
    });

    window.addEventListener('resize', function () {
      if (window.innerWidth > 768 && mobileNav.classList.contains('open')) {
        mobileNav.classList.remove('open');
        const icon = mobileMenuToggle.querySelector('i');
        if (icon) {
          icon.classList.remove('fa-xmark');
          icon.classList.add('fa-bars');
        }
      }
    });
  }

  const featuredGrid = document.getElementById('featured-cars-grid');
  const allCars = typeof cars !== 'undefined' ? cars : [];

  const featuredCars = allCars.filter(function (car) {
    return car.featured === true;
  });

  function createFeaturedCard(car) {
    const card = document.createElement('article');
    card.className = `car-card ${car.category.toLowerCase()}`;

    const isAvailable = car.availability === 'Available';
    const badgeClass = isAvailable ? 'badge-available' : 'badge-rented';
    const badgeText = isAvailable ? 'Available' : 'Rented';
    const wishlistBtnClass = car.wishlist ? 'wishlist-btn active' : 'wishlist-btn';
    const heartIconClass = car.wishlist ? 'fa-solid fa-heart' : 'fa-regular fa-heart';

    card.innerHTML = `
      <div class="car-image-box">
        <img src="${car.image}" alt="${car.alt}" class="car-image">
        <span class="badge ${badgeClass}">${badgeText}</span>
        <button type="button" class="${wishlistBtnClass}">
          <i class="${heartIconClass}"></i>
        </button>
      </div>
      <div class="car-body">
        <div class="car-info">
          <h3>${car.name}</h3>
          <p class="car-desc">${car.description}</p>
          <div class="car-specs">
            <div class="spec-item">
              <i class="fa-solid fa-user"></i>
              <span>${car.seats}</span>
            </div>
            <div class="spec-item">
              <i class="fa-solid fa-gear"></i>
              <span>${car.transmission}</span>
            </div>
            <div class="spec-item">
              <i class="${car.fuelIcon}"></i>
              <span>${car.fuel}</span>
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

  if (featuredGrid) {
    featuredGrid.innerHTML = '';
    featuredCars.forEach(function (car) {
      featuredGrid.appendChild(createFeaturedCard(car));
    });
  }
});
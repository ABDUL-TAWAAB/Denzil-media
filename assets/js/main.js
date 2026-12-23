// Denzil Media - Clean Vanilla JavaScript
document.addEventListener('DOMContentLoaded', () => {
  // Booking calculator if on booking page
  const serviceSelect = document.getElementById('service_select');
  const durationSelect = document.getElementById('duration_select');
  const priceDisplay = document.getElementById('total_price_display');
  const priceInput = document.getElementById('total_amount_input');
  const bookingForm = document.querySelector('[data-booking-form]');

  if (bookingForm) {
    const submitButton = bookingForm.querySelector('button[name="submit_booking"]');
    bookingForm.addEventListener('submit', () => {
      if (submitButton) {
        submitButton.disabled = true;
        submitButton.textContent = 'Submitting...';
        bookingForm.setAttribute('aria-busy', 'true');
      }
    });
  }

  const baseRates = {
    'srv-photo': 1800,
    'srv-video': 4200,
    'srv-podcast': 2500
  };

  function updatePrice() {
    if (!serviceSelect || !priceDisplay) return;
    const selectedOption = serviceSelect.options[serviceSelect.selectedIndex];
    const base = selectedOption ? parseFloat(selectedOption.dataset.price) || 0 : 0;
    const durationMultiplier = durationSelect ? parseFloat(durationSelect.value) || 1 : 1;
    const total = base * durationMultiplier;

    priceDisplay.textContent = 'GH₵ ' + total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    if (priceInput) {
      priceInput.value = total;
    }
  }

  if (serviceSelect) {
    serviceSelect.addEventListener('change', updatePrice);
  }
  if (durationSelect) {
    durationSelect.addEventListener('change', updatePrice);
  }

  // Portfolio category filter
  const portfolioFilter = document.querySelector('.portfolio-filter');
  if (portfolioFilter) {
    const filterBtns = portfolioFilter.querySelectorAll('[data-filter]');
    const categorySections = document.querySelectorAll('[data-category-section]');

    filterBtns.forEach(btn => {
      btn.addEventListener('click', () => {
        const filter = btn.getAttribute('data-filter');

        filterBtns.forEach(button => {
          button.classList.toggle('active', button === btn);
          button.setAttribute('aria-pressed', button === btn ? 'true' : 'false');
        });

        categorySections.forEach(section => {
          const matches = filter === 'all' || section.dataset.categorySection === filter;
          section.hidden = !matches;
        });
      });
    });

    filterBtns.forEach((btn, index) => {
      btn.setAttribute('aria-pressed', index === 0 ? 'true' : 'false');
    });
  }

  // Navigation toggle for mobile
  const navToggle = document.querySelector('.nav-toggle');
  const mainNavigation = document.querySelector('.main-navigation');

  if (navToggle && mainNavigation) {
    const closeNavigation = () => {
      mainNavigation.classList.remove('open');
      navToggle.setAttribute('aria-expanded', 'false');
    };

    navToggle.addEventListener('click', () => {
      const isOpen = mainNavigation.classList.toggle('open');
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
    });

    mainNavigation.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', closeNavigation);
    });

    document.addEventListener('keydown', event => {
      if (event.key === 'Escape') {
        closeNavigation();
        navToggle.focus();
      }
    });

    window.addEventListener('resize', () => {
      if (window.innerWidth > 900) {
        closeNavigation();
      }
    });
  }
});

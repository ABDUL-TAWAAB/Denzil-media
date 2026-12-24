// Denzil Media - Clean Vanilla JavaScript
document.addEventListener('DOMContentLoaded', () => {
  const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  if (!prefersReducedMotion) {
    document.documentElement.classList.add('page-transitions-ready');
  }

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

  document.addEventListener('invalid', event => {
    const form = event.target.form;
    if (form) {
      form.dataset.hasValidationErrors = 'true';
      event.target.setAttribute('aria-invalid', 'true');
    }
  }, true);

  document.addEventListener('input', event => {
    const control = event.target;
    const form = control.form;
    if (!form || form.dataset.hasValidationErrors !== 'true') return;

    if (control.validity.valid) {
      control.removeAttribute('aria-invalid');
    }
    if (form.checkValidity()) {
      delete form.dataset.hasValidationErrors;
    }
  });

  document.addEventListener('submit', event => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.matches('[data-booking-form]')) return;
    if (event.defaultPrevented || !form.checkValidity()) return;

    if (form.dataset.submitting === 'true') {
      event.preventDefault();
      return;
    }

    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
    if (event.submitter) {
      event.submitter.classList.add('is-loading');
    }
  });

  if (!prefersReducedMotion && 'IntersectionObserver' in window) {
    const revealTargets = document.querySelectorAll(
      '.section-header, .project-heading, .project-cover, .hero-grid > *, .grid-2 > .card, .grid-3 > .card, .portfolio-grid > .portfolio-card, .project-gallery > *, .section > .container > .card, .section > .container > .grid-2, .section > .container > .grid-3'
    );
    const staggerGroups = new Set(document.querySelectorAll(
      '.grid-2 > .card, .grid-3 > .card, .portfolio-grid > .portfolio-card, .project-gallery > *'
    ));
    const staggerCounts = new Map();
    const revealObserver = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add('is-visible');
        revealObserver.unobserve(entry.target);
      });
    }, { threshold: 0.1, rootMargin: '0px 0px -6% 0px' });

    document.documentElement.classList.add('scroll-reveal-ready');
    revealTargets.forEach(element => {
      if (element.matches('.grid-2, .grid-3') && element.querySelector('.card, .portfolio-card')) return;

      element.classList.add('reveal-item');
      if (staggerGroups.has(element)) {
        const group = element.parentElement;
        const index = staggerCounts.get(group) || 0;
        element.style.setProperty('--reveal-delay', `${Math.min(index * 75, 300)}ms`);
        staggerCounts.set(group, index + 1);
      }
      revealObserver.observe(element);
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
      document.body.classList.remove('nav-open');
    };

    navToggle.addEventListener('click', () => {
      const isOpen = !mainNavigation.classList.contains('open');
      mainNavigation.classList.toggle('open', isOpen);
      navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
      document.body.classList.toggle('nav-open', isOpen);
    });

    mainNavigation.querySelectorAll('a').forEach(link => {
      link.addEventListener('click', closeNavigation);
    });

    document.addEventListener('click', event => {
      if (!mainNavigation.classList.contains('open')) return;
      if (mainNavigation.contains(event.target) || navToggle.contains(event.target)) return;
      closeNavigation();
    });

    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && mainNavigation.classList.contains('open')) {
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

  if (!prefersReducedMotion) {
    let navigationPending = false;
    document.addEventListener('click', event => {
      if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
      const target = event.target;
      const link = target instanceof Element ? target.closest('a[href]') : null;
      if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;

      const destination = new URL(link.href, window.location.href);
      if (destination.origin !== window.location.origin || !/^https?:$/.test(destination.protocol)) return;
      if (destination.pathname === window.location.pathname && destination.search === window.location.search && destination.hash) return;
      if (destination.href === window.location.href || navigationPending) return;

      event.preventDefault();
      navigationPending = true;
      document.body.classList.add('page-leaving');
      window.setTimeout(() => window.location.assign(destination.href), 160);
    });
  }

  window.addEventListener('pageshow', () => {
    document.body.classList.remove('page-leaving', 'nav-open');
    const nav = document.querySelector('.main-navigation');
    const toggle = document.querySelector('.nav-toggle');
    if (nav) nav.classList.remove('open');
    if (toggle) toggle.setAttribute('aria-expanded', 'false');
  });
});

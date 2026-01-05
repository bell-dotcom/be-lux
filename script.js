(function () {
  'use strict';

  function safeParseJSON(str, fallback) {
    try { return JSON.parse(str); } catch (e) { return fallback; }
  }

  function debounce(fn, wait) {
    let t;
    return function (...args) { clearTimeout(t); t = setTimeout(() => fn.apply(this, args), wait); };
  }

  document.addEventListener('DOMContentLoaded', function () {
    const header = document.querySelector('.navbar');
    if (header) {
      const updateHeaderShadow = () => header.classList.toggle('shadow-sm', window.scrollY > 20);
      updateHeaderShadow();
      window.addEventListener('scroll', debounce(updateHeaderShadow, 10));
    }

    const cartCountEl = document.getElementById('cart-count');
    const wishCountEl = document.getElementById('wish-count');

    function getStoredCount(key) {
      const v = safeParseJSON(window.localStorage.getItem(key), []);
      return Array.isArray(v) ? v.length : 0;
    }

    function updateCounters() {
      try {
        if (cartCountEl && (!cartCountEl.textContent || cartCountEl.textContent.trim() === '0')) cartCountEl.textContent = getStoredCount('cart');
        if (wishCountEl && (!wishCountEl.textContent || wishCountEl.textContent.trim() === '0')) wishCountEl.textContent = getStoredCount('wish');
      } catch (e) {}
    }
    updateCounters();

    window.addEventListener('storage', function (e) { if (e.key === 'cart' || e.key === 'wish') updateCounters(); });

    document.querySelectorAll('img.card-img-top, img.img-fluid').forEach(img => {
      if (!img.hasAttribute('loading')) img.setAttribute('loading', 'lazy');
    });

    window.__Belaire = window.__Belaire || {};
    window.__Belaire.updateCounters = updateCounters;
  });
})();
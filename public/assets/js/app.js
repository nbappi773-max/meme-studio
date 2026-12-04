/* Meme Studio — app.js (M1). Shared client behaviour: Lucide icons,
 * CSRF token helper for fetch(), dismissible flashes. No framework.
 * Later milestones add per-tool JS under assets/js/tools/ (M3/M4).
 */
(function () {
  'use strict';

  // Render Lucide icons (self-hosted UMD). If the file failed to load,
  // <i data-lucide> stays empty — never substitute emoji (FR-ICON-03).
  if (window.lucide && typeof window.lucide.createIcons === 'function') {
    window.lucide.createIcons();
  }

  // CSRF token for fetch() POSTs (read from the <meta> tag in layouts).
  function csrfToken() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }
  window.memeStudio = window.memeStudio || {};
  window.memeStudio.csrfToken = csrfToken;

  // Dismiss a flash message on click.
  document.addEventListener('click', function (event) {
    var flash = event.target.closest('.flash');
    if (flash && event.target === flash) {
      flash.remove();
    }
  });

  // --- M7: landing page — mobile menu + 6mo/1yr pricing toggle. ---
  // Both are guarded: they only run on pages that actually have the
  // elements (the landing layout). Prices are read from the data-*
  // attributes the server rendered from the plans table — this script
  // never invents a price, it only swaps which stored price is shown.
  document.addEventListener('DOMContentLoaded', function () {
    var menuBtn = document.querySelector('[data-landing-menu]');
    var nav = document.querySelector('.landing-nav');
    if (menuBtn && nav) {
      menuBtn.addEventListener('click', function () {
        var open = nav.classList.toggle('landing-nav-open');
        menuBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
      });
    }

    var toggles = document.querySelectorAll('[data-pricing-toggle]');
    if (toggles.length > 0) {
      toggles.forEach(function (btn) {
        btn.addEventListener('click', function () {
          var duration = btn.getAttribute('data-pricing-toggle'); // '6mo' | '1yr'
          toggles.forEach(function (other) {
            other.setAttribute('aria-pressed', other === btn ? 'true' : 'false');
          });
          document.querySelectorAll('[data-price-6mo]').forEach(function (card) {
            var value = card.querySelector('[data-price-value]');
            var label = card.querySelector('[data-price-duration]');
            if (value) {
              value.textContent = card.getAttribute(duration === '1yr' ? 'data-price-1yr' : 'data-price-6mo') || '';
            }
            if (label) {
              label.textContent = duration === '1yr'
                ? (btn.getAttribute('data-label-1yr') || '')
                : (btn.getAttribute('data-label-6mo') || '');
            }
          });
        });
      });
    }
  });
})();

/* Meme Studio — theme.js (M1). Loaded in <head> BEFORE paint: no flash of
 * the wrong theme (FR-PROFILE-02). Preference order: localStorage mirror
 * (fast, pre-paint) -> server preference (data-theme-pref on <html>, from
 * users.theme_preference) -> system. System follows prefers-color-scheme
 * LIVE via matchMedia (FR-PROFILE-03). Choosing a theme applies instantly
 * and saves via AJAX to profile/theme + localStorage (FR-PROFILE-01/02).
 * No framework, no storage of the remember-me token here — theme only.
 */
(function () {
  'use strict';
  var STORAGE_KEY = 'meme_studio_theme';
  var root = document.documentElement;

  function systemTheme() {
    return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
  }

  function resolve(pref) {
    if (pref === 'light' || pref === 'dark') { return pref; }
    return systemTheme(); // 'system' or anything unknown
  }

  function apply(pref) {
    var theme = resolve(pref);
    root.setAttribute('data-theme', theme);
    if (theme === 'dark') { root.classList.add('dark'); } else { root.classList.remove('dark'); }
    root.setAttribute('data-theme-pref', pref);
    var switcher = document.querySelector('[data-theme-switcher]');
    if (switcher && switcher.value !== pref) { switcher.value = pref; }
    document.querySelectorAll('[data-theme-option]').forEach(function (btn) {
      var active = btn.getAttribute('data-theme-option') === pref;
      btn.classList.toggle('theme-option-active', active);
      btn.setAttribute('aria-checked', active ? 'true' : 'false');
    });
  }

  function storedPref() {
    try { return window.localStorage.getItem(STORAGE_KEY); } catch (e) { return null; }
  }

  function savePref(pref) {
    try { window.localStorage.setItem(STORAGE_KEY, pref); } catch (e) { /* private mode: server still saves */ }
  }

  function persist(pref, url, csrf) {
    if (!url) { return; }
    var body = new URLSearchParams({ theme: pref, _csrf: csrf || '' });
    fetch(url, {
      method: 'POST',
      headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
      body: body.toString(),
      credentials: 'same-origin'
    }).then(function (r) { return r.json(); }).then(function (data) {
      if (data && data.ok) {
        var note = document.querySelector('[data-theme-saved-note]');
        if (note) { note.classList.remove('hidden'); }
      }
    }).catch(function () { /* Theme already applied locally; server save retries next change. */ });
  }

  // --- First paint: localStorage wins (instant), server pref is the fallback.
  var initial = storedPref() || root.getAttribute('data-theme-pref') || 'system';
  apply(initial);

  // --- Live System switching (FR-PROFILE-03).
  var media = window.matchMedia('(prefers-color-scheme: dark)');
  function onSystemChange() {
    var pref = storedPref() || root.getAttribute('data-theme-pref') || 'system';
    if (pref === 'system') { apply('system'); }
  }
  if (media.addEventListener) { media.addEventListener('change', onSystemChange); }
  else if (media.addListener) { media.addListener(onSystemChange); }

  // --- Controls (wired after DOM is ready; first paint already applied).
  document.addEventListener('DOMContentLoaded', function () {
    var switcher = document.querySelector('[data-theme-switcher]');
    if (switcher) {
      switcher.addEventListener('change', function () {
        var pref = switcher.value;
        savePref(pref);
        apply(pref);
        persist(pref, switcher.getAttribute('data-save-url'), switcher.getAttribute('data-csrf'));
      });
    }
    document.querySelectorAll('[data-theme-option]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        var pref = btn.getAttribute('data-theme-option');
        savePref(pref);
        apply(pref);
        persist(pref, btn.getAttribute('data-save-url'), btn.getAttribute('data-csrf'));
      });
    });
  });
})();

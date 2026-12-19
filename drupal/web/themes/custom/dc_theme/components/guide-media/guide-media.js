/**
 * Videos und Bilder fremder Server erst nach einem Klick laden (ADR-0052).
 * Vorher gibt es keine Anfrage an den Anbieter. YouTube läuft über youtube-nocookie.com.
 */
(function () {
  'use strict';

  function load(item) {
    if (!item || item.getAttribute('data-loaded')) { return; }
    var src = item.getAttribute('data-src');
    var title = item.getAttribute('data-title') || '';
    var holder = item.querySelector('.guide-media__placeholder');
    if (!src || !holder) { return; }
    item.setAttribute('data-loaded', '1');
    var el;
    if (item.getAttribute('data-guide-media') === 'video') {
      el = document.createElement('iframe');
      el.className = 'guide-media__frame';
      el.src = src;
      el.title = title || 'Video';
      el.setAttribute('loading', 'lazy');
      el.setAttribute('allowfullscreen', '');
      el.setAttribute('allow', 'encrypted-media; picture-in-picture; fullscreen');
      el.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
      el.setAttribute('sandbox', 'allow-scripts allow-same-origin allow-presentation allow-popups allow-popups-to-escape-sandbox');
    } else {
      el = document.createElement('img');
      el.className = 'guide-media__image';
      el.alt = title;
      el.setAttribute('referrerpolicy', 'no-referrer');
      el.setAttribute('loading', 'lazy');
      el.setAttribute('decoding', 'async');
      el.addEventListener('error', function () {
        var p = document.createElement('p');
        p.className = 'guide-media__error';
        p.textContent = 'Das Bild konnte nicht geladen werden.';
        el.replaceWith(p);
      });
      el.src = src;
    }
    holder.replaceWith(el);
  }

  // Einwilligung über Klaro: bereits Erlaubtes lädt von selbst, „Immer erlauben“ merkt sich die Wahl.
  function manager() {
    return (window.Drupal && Drupal.behaviors && Drupal.behaviors.klaro && Drupal.behaviors.klaro.manager) || null;
  }

  function granted(m, name) {
    try { return m.getConsent(name) === true; } catch (err) { return false; }
  }

  function sync() {
    var m = manager();
    if (!m) { return false; }
    document.documentElement.classList.add('has-klaro');
    document.querySelectorAll('[data-guide-media]:not([data-loaded])').forEach(function (item) {
      if (granted(m, item.getAttribute('data-service'))) { load(item); }
    });
    return true;
  }

  var tries = 0;
  var watching = false;
  function boot() {
    var m = manager();
    if (m) {
      sync();
      if (!watching && typeof m.watch === 'function') {
        watching = true;
        m.watch({ update: function (obj, type) { if (type === 'saveConsents') { sync(); } } });
      }
      return;
    }
    if (tries++ < 40) { setTimeout(boot, 250); }
  }
  if (document.querySelector('[data-guide-media]')) {
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', boot); } else { boot(); }
  }

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) { return; }
    // „Immer erlauben“ öffnet das Einwilligungs-Fenster: Man sieht, was man
    // erlaubt, und stimmt dort selbst zu. Geladen wird nach dem Speichern.
    var always = t.closest('.guide-media__always');
    if (always) {
      var link = always.closest('.guide-media').querySelector('.guide-media__settings');
      if (link) { link.click(); }
      return;
    }
    var one = t.closest('.guide-media__load');
    if (one) { load(one.closest('[data-guide-media]')); return; }
    var all = t.closest('.guide-media__all');
    if (all) {
      var root = all.closest('.guide-media');
      root.querySelectorAll('[data-guide-media]').forEach(load);
      all.remove();
    }
  });
})();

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

  document.addEventListener('click', function (e) {
    var t = e.target;
    if (!t || !t.closest) { return; }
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

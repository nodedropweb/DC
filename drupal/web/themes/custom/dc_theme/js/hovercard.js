/**
 * Mini-Profil am Autorennamen (ADR-0051).
 * Lädt die Karte erst beim Überfahren oder Fokussieren, zeigt nur öffentliche Angaben.
 * Mit Tastatur: Fokus öffnet, Esc schließt. Auf Touch-Geräten öffnet der erste Tipp die Karte.
 */
(function () {
  'use strict';
  var cache = new Map();
  var card = null;
  var owner = null;
  var showTimer = 0;
  var hideTimer = 0;
  var seq = 0;

  function close() {
    clearTimeout(showTimer);
    clearTimeout(hideTimer);
    if (card) { card.remove(); card = null; }
    if (owner) { owner.removeAttribute('aria-describedby'); owner = null; }
  }

  function place(link) {
    var r = link.getBoundingClientRect();
    var w = card.offsetWidth;
    var left = Math.max(8, Math.min(window.scrollX + r.left, window.scrollX + document.documentElement.clientWidth - w - 8));
    var top = window.scrollY + r.bottom + 6;
    if (r.bottom + card.offsetHeight + 12 > window.innerHeight && r.top > card.offsetHeight + 12) {
      top = window.scrollY + r.top - card.offsetHeight - 6;
    }
    card.style.left = left + 'px';
    card.style.top = top + 'px';
  }

  function show(link) {
    var url = link.getAttribute('data-dc-card-url');
    if (!url) { return; }
    var my = ++seq;
    close();
    owner = link;
    card = document.createElement('div');
    card.className = 'dc-hovercard';
    card.id = 'dc-hovercard-' + my;
    card.setAttribute('role', 'dialog');
    card.setAttribute('aria-label', link.textContent.trim());
    card.innerHTML = '<p class="dc-hovercard__loading">…</p>';
    card.addEventListener('mouseenter', function () { clearTimeout(hideTimer); });
    card.addEventListener('mouseleave', function () { scheduleHide(); });
    document.body.appendChild(card);
    link.setAttribute('aria-describedby', card.id);
    place(link);
    var done = function (html) {
      if (my !== seq || !card) { return; }
      if (!html) { close(); return; }
      card.innerHTML = html;
      place(link);
    };
    if (cache.has(url)) { done(cache.get(url)); return; }
    fetch(url, {credentials: 'same-origin', headers: {Accept: 'text/html'}})
      .then(function (r) { return r.ok ? r.text() : ''; })
      .then(function (html) { cache.set(url, html); done(html); })
      .catch(function () { done(''); });
  }

  function scheduleHide() {
    clearTimeout(hideTimer);
    hideTimer = setTimeout(close, 250);
  }

  function target(e) {
    return e.target && e.target.closest ? e.target.closest('a[data-dc-card]') : null;
  }

  document.addEventListener('mouseover', function (e) {
    var link = target(e);
    if (!link || link === owner) { if (link) { clearTimeout(hideTimer); } return; }
    clearTimeout(showTimer);
    showTimer = setTimeout(function () { show(link); }, 350);
  });
  document.addEventListener('mouseout', function (e) {
    var link = target(e);
    if (!link) { return; }
    clearTimeout(showTimer);
    scheduleHide();
  });
  document.addEventListener('focusin', function (e) {
    var link = target(e);
    if (link && link !== owner) { show(link); }
  });
  document.addEventListener('focusout', function (e) {
    if (target(e)) { scheduleHide(); }
  });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && card) { var l = owner; close(); if (l) { l.focus(); } }
  });
  document.addEventListener('click', function (e) {
    var link = target(e);
    if (link && window.matchMedia('(hover: none)').matches && link !== owner) {
      e.preventDefault();
      show(link);
      return;
    }
    if (card && !card.contains(e.target) && !link) { close(); }
  });
  window.addEventListener('scroll', function () { if (card) { place(owner); } }, {passive: true});
})();

/**
 * Umschalter Dunkel/Hell. Dunkel ist der Standard. Die Wahl wird nur lokal im
 * Browser (localStorage) gespeichert: kein Cookie, keine Übertragung an den Server.
 */
(function () {
  'use strict';
  var KEY = 'dc-theme';
  var root = document.documentElement;
  function apply(value) {
    if (value === 'light') { root.setAttribute('data-theme', 'light'); } else { root.removeAttribute('data-theme'); }
  }
  try { apply(localStorage.getItem(KEY)); } catch (e) { /* Speicher gesperrt: Standard bleibt */ }
  document.addEventListener('DOMContentLoaded', function () {
    var button = document.querySelector('[data-theme-toggle]');
    if (!button) { return; }
    function refresh() {
      var light = root.getAttribute('data-theme') === 'light';
      button.setAttribute('aria-pressed', light ? 'true' : 'false');
      button.textContent = light ? 'Dunkel' : 'Hell';
    }
    button.addEventListener('click', function () {
      var next = root.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
      apply(next);
      try { localStorage.setItem(KEY, next); } catch (e) { /* ignorieren */ }
      refresh();
    });
    refresh();
  });
}());

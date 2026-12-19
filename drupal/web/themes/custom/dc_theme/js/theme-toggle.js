/**
 * Darstellung: Modus (Dunkel, Hell) und Farbschema (Dracula, Drupal e.V.). Dunkel und Dracula sind der Standard.
 * Die Wahl wird nur lokal im Browser (localStorage) gespeichert: kein Cookie, keine Übertragung an den Server.
 * Das Skript steht im Kopf der Seite und setzt die Attribute vor dem ersten Zeichnen (kein Aufblitzen).
 */
(function () {
  'use strict';
  var KEYS = {theme: 'dc-theme', palette: 'dc-palette'};
  var PALETTES = ['dracula', 'drupalde'];
  var root = document.documentElement;
  function read(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
  function write(key, value) { try { localStorage.setItem(key, value); } catch (e) { /* Speicher gesperrt */ }}
  function applyTheme(value) { if (value === 'light') { root.setAttribute('data-theme', 'light'); } else { root.removeAttribute('data-theme'); } }
  function applyPalette(value) {
    if (value && value !== 'dracula' && PALETTES.indexOf(value) > -1) { root.setAttribute('data-palette', value); } else { root.removeAttribute('data-palette'); }
  }
  applyTheme(read(KEYS.theme));
  applyPalette(read(KEYS.palette));

  document.addEventListener('DOMContentLoaded', function () {
    var look = document.querySelector('[data-look]');
    if (!look) { return; }
    function sync() {
      var theme = root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
      var palette = root.getAttribute('data-palette') || 'dracula';
      [['dc-theme', theme], ['dc-palette', palette]].forEach(function (pair) {
        look.querySelectorAll('input[name="' + pair[0] + '"]').forEach(function (input) { input.checked = input.value === pair[1]; });
      });
    }
    look.addEventListener('change', function (event) {
      var input = event.target;
      if (input.name === 'dc-theme') { applyTheme(input.value); write(KEYS.theme, input.value); }
      if (input.name === 'dc-palette') { applyPalette(input.value); write(KEYS.palette, input.value); }
    });
    document.addEventListener('click', function (event) { if (look.open && !look.contains(event.target)) { look.open = false; } });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && look.open) { look.open = false; look.querySelector('summary').focus(); } });
    sync();
  });
}());

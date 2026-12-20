/**
 * Darstellung: Modus (Dunkel, Hell, Automatisch), Farbschema, Kontrast, Schriftgröße, Dichte und Bewegung.
 * Standard: Legacy (hell), normal. Die Wahl wird nur lokal im Browser (localStorage) gespeichert:
 * kein Cookie, keine Übertragung an den Server. Das Skript steht im Kopf der Seite und setzt die Attribute
 * vor dem ersten Zeichnen (kein Aufblitzen). Ohne JavaScript bleibt der Standard.
 */
(function () {
  'use strict';
  var root = document.documentElement;
  var SETTINGS = {
    'dc-theme': {attr: 'data-theme', def: 'dark', values: ['dark', 'light', 'auto']},
    'dc-palette': {attr: 'data-palette', def: 'legacy', none: 'dracula', values: ['dracula', 'legacy', 'drupalde', 'meer', 'wald', 'glut', 'schiefer']},
    'dc-contrast': {attr: 'data-contrast', def: 'normal', values: ['normal', 'high']},
    'dc-size': {attr: 'data-size', def: 'normal', values: ['normal', 'large', 'xlarge']},
    'dc-density': {attr: 'data-density', def: 'normal', values: ['normal', 'compact']},
    'dc-motion': {attr: 'data-motion', def: 'normal', values: ['normal', 'reduce']},
    'dc-dots': {attr: 'data-dots', def: 'off', values: ['off', 'on']}
  };
  var media = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;
  function read(key) { try { return localStorage.getItem(key); } catch (e) { return null; } }
  function write(key, value) { try { localStorage.setItem(key, value); } catch (e) { /* Speicher gesperrt */ } }
  function valid(key, value) { return SETTINGS[key].values.indexOf(value) > -1 ? value : SETTINGS[key].def; }

  // "Legacy" ist ohne eigene Wahl hell wie das alte Drupalcenter; dunkel gibt es auf Wunsch.
  function chosen(key) {
    var value = read(key);
    if (key === 'dc-theme' && value === null && chosen('dc-palette') === 'legacy') { return 'light'; }
    return valid(key, value);
  }

  function apply(key, value) {
    var s = SETTINGS[key];
    value = valid(key, value);
    if (key === 'dc-theme') {
      value = chosen(key);
      var light = value === 'light' || (value === 'auto' && media && media.matches);
      if (light) { root.setAttribute('data-theme', 'light'); } else { root.removeAttribute('data-theme'); }
      return;
    }
    // "none" ist der Wert, den das Grund-CSS ohne Attribut zeigt.
    if (value === (s.none || s.def)) { root.removeAttribute(s.attr); } else { root.setAttribute(s.attr, value); }
  }
  Object.keys(SETTINGS).forEach(function (key) { apply(key, read(key)); });
  if (media && media.addEventListener) {
    media.addEventListener('change', function () { if (valid('dc-theme', read('dc-theme')) === 'auto') { apply('dc-theme', 'auto'); } });
  }

  document.addEventListener('DOMContentLoaded', function () {
    var look = document.querySelector('[data-look]');
    if (!look) { return; }
    function sync() {
      Object.keys(SETTINGS).forEach(function (key) {
        var current = chosen(key);
        look.querySelectorAll('input[name="' + key + '"]').forEach(function (input) { input.checked = input.value === current; });
      });
    }
    look.addEventListener('change', function (event) {
      var input = event.target;
      if (SETTINGS[input.name]) {
        write(input.name, input.value);
        apply(input.name, input.value);
        if (input.name === 'dc-palette') { apply('dc-theme', read('dc-theme')); sync(); }
      }
    });
    var reset = look.querySelector('[data-look-reset]');
    if (reset) {
      reset.addEventListener('click', function () {
        Object.keys(SETTINGS).forEach(function (key) { try { localStorage.removeItem(key); } catch (e) { /* ignorieren */ } apply(key, null); });
        apply('dc-theme', null);
        sync();
      });
    }
    document.addEventListener('click', function (event) { if (look.open && !look.contains(event.target)) { look.open = false; } });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && look.open) { look.open = false; look.querySelector('summary').focus(); } });
    sync();
  });
}());

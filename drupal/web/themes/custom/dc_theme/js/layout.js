/**
 * Theme-Wahl im Menü "Design" (ADR-0072). Anders als Farben und Schrift muss der Server das Theme kennen,
 * deshalb ein Cookie: nur nach eigener Wahl, nur der Theme-Name, beim Standard-Theme wird er gelöscht.
 */
(function () {
  'use strict';

  function save(value, days) {
    document.cookie = 'dc_layout=' + value + '; Path=/; SameSite=Lax; Max-Age=' + days * 86400 + (location.protocol === 'https:' ? '; Secure' : '');
  }

  document.addEventListener('DOMContentLoaded', function () {
    var look = document.querySelector('[data-look]');
    if (!look) { return; }
    look.addEventListener('change', function (event) {
      var input = event.target;
      if (input.name !== 'dc-layout') { return; }
      if (input.value === input.getAttribute('data-default')) { save('', 0); }
      else { save(input.value, 365); }
      location.reload();
    });
    var reset = look.querySelector('[data-look-reset]');
    if (reset) {
      reset.addEventListener('click', function () {
        if (document.cookie.indexOf('dc_layout=') !== -1) { save('', 0); location.reload(); }
      });
    }
    // Im Theme dc_eu läuft theme-toggle.js nicht; Schließen daher auch hier.
    document.addEventListener('click', function (event) { if (look.open && !look.contains(event.target)) { look.open = false; } });
    document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && look.open) { look.open = false; look.querySelector('summary').focus(); } });
  });
}());

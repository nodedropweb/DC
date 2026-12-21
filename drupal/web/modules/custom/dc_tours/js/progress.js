/**
 * Rundgänge: Fortschrittsbalken über dem Zähler ("1 von 4").
 * Liest nur den Text des Zählers, speichert nichts und lädt nichts nach.
 */
((Drupal) => {
  const pattern = /(\d+)\D+(\d+)/;

  const decorate = (root) => {
    root.querySelectorAll('.tour-progress:not([data-tour-bar])').forEach((node) => {
      const match = pattern.exec(node.textContent || '');
      if (!match) {
        return;
      }
      const [, step, total] = match.map(Number);
      if (!total) {
        return;
      }
      node.dataset.tourBar = 'true';
      const bar = document.createElement('span');
      bar.className = 'tour-progress__bar';
      bar.setAttribute('aria-hidden', 'true');
      bar.style.setProperty('--tour-step', String(step));
      bar.style.setProperty('--tour-total', String(total));
      node.prepend(bar);
    });
  };

  Drupal.behaviors.dcTourProgress = {
    attach() {
      if (Drupal.dcTourObserver) {
        return;
      }
      Drupal.dcTourObserver = new MutationObserver((records) => {
        records.forEach((record) => {
          record.addedNodes.forEach((added) => {
            if (added.nodeType === 1) {
              decorate(added);
            }
          });
        });
      });
      Drupal.dcTourObserver.observe(document.body, { childList: true, subtree: true });
    },
  };
})(Drupal);

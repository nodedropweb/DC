/**
 * Färbt Codeblöcke mit highlight.js und setzt Sprachleiste und "Kopieren" darüber (ADR-0075).
 *
 * Nur <pre><code class="language-…">; Code im Fließtext und der Editor bleiben unberührt.
 * Es wird nichts nachgeladen und nichts gesendet.
 */
(function (Drupal, once, hljs) {
  'use strict';

  const NAMES = {
    php: 'PHP', javascript: 'JavaScript', css: 'CSS', html: 'HTML', xml: 'XML', twig: 'Twig', diff: 'Diff',
    bash: 'Bash', apache: 'Apache', nginx: 'Nginx', yaml: 'YAML', sql: 'SQL', json: 'JSON', plaintext: 'Text',
  };
  const MAX_LENGTH = 20000;

  Drupal.behaviors.dcHighlight = {
    attach(context) {
      once('dc-code', 'pre > code', context).forEach((code) => {
        if (code.closest('.ck, .ck-content, [contenteditable="true"]')) { return; }
        const pre = code.parentElement;
        const match = /(?:^|\s)language-([\w+-]+)/.exec(code.className);
        const lang = match ? match[1] : '';
        const text = code.textContent;
        if (hljs && lang && hljs.getLanguage(lang) && text.length <= MAX_LENGTH) { hljs.highlightElement(code); }

        const wrap = document.createElement('div');
        wrap.className = 'dc-code';
        pre.parentNode.insertBefore(wrap, pre);
        const bar = document.createElement('div');
        bar.className = 'dc-code__bar';
        const label = document.createElement('span');
        label.className = 'dc-code__lang';
        label.textContent = NAMES[lang] || lang || 'Code';
        bar.appendChild(label);
        if (navigator.clipboard && navigator.clipboard.writeText) {
          const button = document.createElement('button');
          button.type = 'button';
          button.className = 'dc-code__copy';
          button.textContent = Drupal.t('Kopieren');
          button.addEventListener('click', () => {
            navigator.clipboard.writeText(text).then(() => {
              button.textContent = Drupal.t('Kopiert');
              setTimeout(() => { button.textContent = Drupal.t('Kopieren'); }, 1600);
            }, () => { button.textContent = Drupal.t('Nicht möglich'); });
          });
          bar.appendChild(button);
        }
        wrap.appendChild(bar);
        wrap.appendChild(pre);
      });
    },
  };
}(Drupal, once, window.hljs));

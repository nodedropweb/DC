/**
 * Code-Hervorhebung ohne Fremdbibliothek (ADR-0043).
 *
 * Färbt <pre><code class="language-xyz"> beim Anzeigen ein. Es wird nichts nachgeladen und nichts
 * gesendet. Die Farben kommen aus css/code.css. Der Text wird nur als Text eingesetzt (kein innerHTML).
 * Der Editor (CKEditor) bleibt unberührt.
 */
(function (Drupal, once) {
  'use strict';

  const rule = (type, re, inner) => ({type, inner, re: new RegExp(re.source, re.flags.replace(/[gy]/g, '') + 'y')});
  const words = (list, flags) => new RegExp('\\b(?:' + list.trim().split(/\s+/).join('|') + ')\\b', flags || '');

  const CBLOCK = /\/\*[\s\S]*?\*\//;
  const DQ = /"(?:\\[\s\S]|[^"\\])*"/;
  const SQ = /'(?:\\[\s\S]|[^'\\])*'/;
  const NUM = /\b(?:0x[\da-f]+|\d+(?:\.\d+)?(?:e[+-]?\d+)?)\b/i;

  const L = {};

  L.php = [
    rule('comment', /\/\*[\s\S]*?\*\/|\/\/[^\n]*|#(?!\[)[^\n]*/),
    rule('meta', /#\[[^\]\n]*\]/),
    rule('string', DQ), rule('string', SQ),
    rule('tag', /<\?php|<\?=|\?>/),
    rule('variable', /\$[A-Za-z_]\w*/),
    rule('keyword', words('abstract and array as break callable case catch class clone const continue declare default do echo else elseif empty enddeclare endfor endforeach endif endswitch endwhile enum extends final finally fn for foreach function global goto if implements include include_once instanceof insteadof interface isset list match namespace new or print private protected public readonly require require_once return static switch throw trait try unset use var while xor yield')),
    rule('constant', words('true false null', 'i')),
    rule('number', NUM),
    rule('class', /\\?[A-Z]\w*(?:\\[A-Z]\w*)+|\b[A-Z]\w*(?=::)/),
    rule('function', /[A-Za-z_]\w*(?=\s*\()/),
  ];

  L.javascript = [
    rule('comment', /\/\*[\s\S]*?\*\/|\/\/[^\n]*/),
    rule('string', DQ), rule('string', SQ), rule('string', /`(?:\\[\s\S]|[^`\\])*`/),
    rule('keyword', words('async await break case catch class const continue debugger default delete do else export extends finally for from function if import in instanceof let new of return static super switch this throw try typeof var void while with yield')),
    rule('constant', words('true false null undefined NaN')),
    rule('number', NUM),
    rule('function', /[A-Za-z_$][\w$]*(?=\s*\()/),
  ];

  L.css = [
    rule('comment', CBLOCK),
    rule('string', DQ), rule('string', SQ),
    rule('keyword', /@[\w-]+/),
    rule('variable', /--[\w-]+/),
    rule('attr', /[\w-]+(?=\s*:(?!:))(?=[^{}]*[;}])/),
    rule('number', /#[\da-f]{3,8}\b/i),
    rule('number', /(?<![\w#.-])-?(?:\d*\.)?\d+(?:%|[a-z]{1,4})?/i),
    rule('function', /[\w-]+(?=\()/),
    rule('class', /[.#][A-Za-z_][\w-]*/),
  ];

  L.htmltag = [
    rule('tag', /<\/?[\w:-]+/),
    rule('punct', /\/?>/),
    rule('string', /"[^"]*"|'[^']*'/),
    rule('attr', /[\w:@.-]+/),
  ];
  L.html = [
    rule('comment', /<!--[\s\S]*?-->/),
    rule('meta', /<![\s\S]*?>/),
    rule('tag', /<\/?[A-Za-z][^>]*>/, 'htmltag'),
    rule('constant', /&#?\w+;/),
  ];

  L.twig = [
    rule('comment', /\{#[\s\S]*?#\}/),
    rule('keyword', /\{%[\s\S]*?%\}/),
    rule('variable', /\{\{[\s\S]*?\}\}/),
  ].concat(L.html);

  L.diff = [
    rule('meta', /^(?:\+\+\+|---|diff |index )[^\n]*/m),
    rule('meta', /^@@[^\n]*/m),
    rule('ins', /^\+[^\n]*/m),
    rule('del', /^-[^\n]*/m),
  ];

  L.bash = [
    rule('comment', /(?<![\w$])#[^\n]*/),
    rule('string', DQ), rule('string', SQ),
    rule('variable', /\$(?:\{[^}\n]*\}|\(|[\w@#?*!$-]+)/),
    rule('keyword', words('if then else elif fi for while until do done case esac function in select time')),
    rule('function', words('sudo apt apt-get composer drush git docker cd ls cp mv rm mkdir chmod chown cat echo export curl wget grep sed awk tar ssh scp rsync php npm yarn make systemctl service source ln touch find ddev lando')),
    rule('attr', /(?<=\s)--?[A-Za-z][\w-]*/),
    rule('number', /(?<![\w.-])\d+(?![\w.-])/),
  ];

  L.apache = [
    rule('comment', /#[^\n]*/),
    rule('tag', /<\/?[A-Za-z]+[^>\n]*>/),
    rule('keyword', /^[ \t]*[A-Za-z]+(?=[ \t])/m),
    rule('string', DQ), rule('string', SQ),
    rule('variable', /%\{[^}\n]*\}|%\d|\$\d|\$\{[^}\n]*\}/),
    rule('attr', /\[[A-Za-z,=!|\w-]+\]/),
    rule('number', NUM),
  ];

  L.nginx = [
    rule('comment', /#[^\n]*/),
    rule('string', DQ), rule('string', SQ),
    rule('variable', /\$[A-Za-z_]\w*/),
    rule('keyword', /(?<=^|[;{}]\s*)[a-z_]+(?=[ \t;])/m),
    rule('number', /\b\d+[kmgsmhd]?\b/),
    rule('punct', /[{};]/),
  ];

  L.yaml = [
    rule('comment', /(?<![^\s])#[^\n]*/),
    rule('attr', /^[ \t-]*["']?[\w./@-]+["']?(?=[ \t]*:(?:[ \t]|$))/m),
    rule('string', DQ), rule('string', SQ),
    rule('variable', /[&*][\w-]+|!\w+/),
    rule('constant', words('true false null yes no', 'i')),
    rule('constant', /(?<![\w])~(?![\w])/),
    rule('number', NUM),
  ];

  L.sql = [
    rule('comment', /--[^\n]*|\/\*[\s\S]*?\*\//),
    rule('string', SQ), rule('string', DQ),
    rule('string', /`[^`\n]*`/),
    rule('keyword', words('select from where and or not in is null like insert into values update set delete create alter drop table index join left right inner outer on group by order having limit offset as distinct union all primary key foreign references default auto_increment exists case when then else end', 'i')),
    rule('constant', words('true false null', 'i')),
    rule('number', NUM),
    rule('function', /[A-Za-z_]\w*(?=\s*\()/),
  ];

  L.json = [
    rule('attr', /"(?:\\.|[^"\\\n])*"(?=\s*:)/),
    rule('string', /"(?:\\.|[^"\\\n])*"/),
    rule('constant', words('true false null')),
    rule('number', /-?\b\d+(?:\.\d+)?(?:e[+-]?\d+)?\b/i),
  ];

  const ALIAS = {
    js: 'javascript', jsx: 'javascript', mjs: 'javascript', xml: 'html', svg: 'html', sh: 'bash', shell: 'bash',
    zsh: 'bash', yml: 'yaml', htaccess: 'apache', conf: 'nginx', patch: 'diff', mysql: 'sql',
  };
  const NAMES = {
    php: 'PHP', javascript: 'JavaScript', css: 'CSS', html: 'HTML', xml: 'XML', twig: 'Twig', diff: 'Diff',
    bash: 'Bash', apache: 'Apache', nginx: 'Nginx', yaml: 'YAML', sql: 'SQL', json: 'JSON', plaintext: 'Text',
  };
  const MAX_LENGTH = 20000;

  function tokenize(rules, code) {
    const out = [];
    let plain = '';
    let i = 0;
    const flush = () => { if (plain) { out.push(['', plain]); plain = ''; } };
    while (i < code.length) {
      let hit = null;
      for (const r of rules) {
        r.re.lastIndex = i;
        const m = r.re.exec(code);
        if (m && m[0].length) { hit = [r, m[0]]; break; }
      }
      if (hit) {
        flush();
        if (hit[0].inner) { tokenize(L[hit[0].inner], hit[1]).forEach((t) => out.push(t)); }
        else { out.push([hit[0].type, hit[1]]); }
        i += hit[1].length;
      }
      else { plain += code[i]; i += 1; }
    }
    flush();
    return out;
  }

  const resolve = (lang) => ALIAS[lang] || lang;

  Drupal.dcHighlight = {
    languages: () => Object.keys(L).filter((k) => k !== 'htmltag'),
    tokenize: (lang, code) => (L[resolve(lang)] ? tokenize(L[resolve(lang)], code) : [['', code]]),
  };

  function render(tokens) {
    const frag = document.createDocumentFragment();
    tokens.forEach(([type, text]) => {
      if (!type) { frag.appendChild(document.createTextNode(text)); return; }
      const span = document.createElement('span');
      span.className = 'dc-tok dc-tok--' + type;
      span.textContent = text;
      frag.appendChild(span);
    });
    return frag;
  }

  Drupal.behaviors.dcCodeHighlight = {
    attach(context) {
      once('dc-code', 'pre > code', context).forEach((code) => {
        if (code.closest('.ck, .ck-content, [contenteditable="true"]')) { return; }
        const pre = code.parentElement;
        const m = /(?:^|\s)language-([\w+-]+)/.exec(code.className);
        const lang = m ? m[1] : '';
        const key = resolve(lang);
        const text = code.textContent;
        if (L[key] && key !== 'htmltag' && text.length <= MAX_LENGTH) { code.replaceChildren(render(tokenize(L[key], text))); }

        const wrap = document.createElement('div');
        wrap.className = 'dc-code';
        pre.parentNode.insertBefore(wrap, pre);
        const bar = document.createElement('div');
        bar.className = 'dc-code__bar';
        const label = document.createElement('span');
        label.className = 'dc-code__lang';
        label.textContent = NAMES[key] || (lang ? lang : 'Code');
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
}(Drupal, once));

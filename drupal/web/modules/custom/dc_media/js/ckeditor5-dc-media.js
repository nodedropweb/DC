/**
 * Zwei Knöpfe: YouTube-Video und Bild per Link. Eingefügt wird nur ein Link in
 * eigener Zeile; daraus macht der Filter dc_media die Klick-zum-Laden-Anzeige.
 */
(function (CKEditor5) {
  'use strict';

  const BUTTONS = [
    {
      name: 'dcVideo', label: 'YouTube-Video', ask: 'Adresse des YouTube-Videos:',
      wrong: 'Das ist keine Adresse eines YouTube-Videos.',
      valid: (u) => /^https:\/\/(youtu\.be\/|((www\.|m\.)?youtube(-nocookie)?\.com)\/(watch\?|embed\/|shorts\/|live\/))/i.test(u),
    },
    {
      name: 'dcImage', label: 'Bild per Link', ask: 'Adresse des Bildes (https, endet auf .png, .jpg, .webp oder .gif):',
      wrong: 'Die Adresse muss mit https beginnen und direkt auf eine Bilddatei zeigen.',
      valid: (u) => /^https:\/\/[^\/\s]+\/[^\s?#]*\.(png|jpe?g|webp|gif)([?#]\S*)?$/i.test(u),
    },
  ];

  class DcMedia extends CKEditor5.core.Plugin {
    static get pluginName() {
      return 'DcMedia';
    }

    init() {
      const editor = this.editor;
      BUTTONS.forEach((def) => {
        editor.ui.componentFactory.add(def.name, (locale) => {
          const button = new CKEditor5.ui.ButtonView(locale);
          button.set({ label: def.label, withText: true, tooltip: def.label });
          button.on('execute', () => {
            const url = (window.prompt(def.ask) || '').trim();
            if (!url) {
              return;
            }
            if (/\s/.test(url) || !def.valid(url)) {
              window.alert(def.wrong);
              return;
            }
            this.insert(url);
            editor.editing.view.focus();
          });
          return button;
        });
      });
    }

    insert(url) {
      const model = this.editor.model;
      model.change((writer) => {
        let line = model.document.selection.getFirstPosition().parent;
        if (!line.is('element', 'paragraph') || !line.isEmpty) {
          const next = writer.createElement('paragraph');
          writer.insert(next, line, 'after');
          line = next;
        }
        writer.insertText(url, { linkHref: url }, line, 0);
        const after = writer.createElement('paragraph');
        writer.insert(after, line, 'after');
        writer.setSelection(after, 0);
      });
    }
  }

  CKEditor5.dcMedia = { DcMedia };
})(window.CKEditor5);

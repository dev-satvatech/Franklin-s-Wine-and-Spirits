/*
 * The visual editor (Quill) for textareas marked data-rich-text. The textarea stays in the form and always has the text, so
 * without this file it is a normal field. The server keeps only simple formatting: App\Support\RichText.
 */
(function () {
  'use strict';
  if (!window.Quill) return;

  /** Text from before the editor has no tags: its lines become paragraphs, as RichText::html shows it. The field keeps it as it is until someone types. */
  function html(text) {
    if (/<\/?(p|br|strong|em|u|s|h[1-6]|ul|ol|li|blockquote|a|b|i|del|strike|div)\b[^>]*>/i.test(text)) return text;
    return text.trim().split(/\n+/).map(function (line) {
      var p = document.createElement('p');
      p.textContent = line;
      return p.outerHTML;
    }).join('');
  }

  document.querySelectorAll('[data-rich-text]').forEach(function (field) {
    var box = document.createElement('div');
    box.className = 'rich-editor';
    var area = document.createElement('div');
    box.append(area);
    field.after(box);
    field.hidden = true;

    var quill = new Quill(area, {
      theme: 'snow',
      formats: ['header', 'bold', 'italic', 'underline', 'strike', 'list', 'blockquote', 'link'],
      modules: {
        toolbar: [[{ header: 2 }, { header: 3 }], ['bold', 'italic', 'underline', 'strike'], [{ list: 'bullet' }, { list: 'ordered' }], ['blockquote', 'link'], ['clean']]
      }
    });
    var label = document.querySelector('label[for="' + field.id + '"]');
    label.id = label.id || field.id + '-label';
    quill.root.setAttribute('role', 'textbox');
    quill.root.setAttribute('aria-multiline', 'true');
    quill.root.setAttribute('aria-labelledby', label.id);
    quill.root.setAttribute('aria-describedby', field.getAttribute('aria-describedby'));
    label.addEventListener('click', function () { quill.focus(); });
    var names = { '.ql-header[value="2"]': 'Heading', '.ql-header[value="3"]': 'Smaller heading', '.ql-list[value="bullet"]': 'Bulleted list', '.ql-list[value="ordered"]': 'Numbered list', '.ql-clean': 'Remove formatting' };
    Object.keys(names).forEach(function (selector) { box.querySelector(selector).setAttribute('aria-label', names[selector]); });
    box.querySelectorAll('.ql-toolbar button').forEach(function (button) { button.title = button.getAttribute('aria-label').replace(/^./, function (c) { return c.toUpperCase(); }); });

    if (field.matches(':disabled')) quill.enable(false);
    if (field.value.trim()) quill.setContents(quill.clipboard.convert({ html: html(field.value) }), 'silent');
    quill.on('text-change', function () {
      field.value = quill.getText().trim() ? quill.getSemanticHTML() : '';
    });
  });
})();

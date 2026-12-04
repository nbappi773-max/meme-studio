/* Meme Studio — docs.js (M3, FR-TOOL-09). Live preview of the ready-made
 * document: every form field replaces its {{key}} token in the template
 * HTML as the shop types. Export is a normal form POST (server PDF).
 * Print prints the preview area.
 */
(function () {
  'use strict';
  var T = window.MemeTools;
  var preview = document.getElementById('docs-preview');
  var jsonEl = document.getElementById('docs-template-json');
  if (!preview || !jsonEl) return;

  var templateHtml = '';
  try {
    templateHtml = JSON.parse(jsonEl.textContent || '{}').html || '';
  } catch (err) {
    templateHtml = '';
  }

  function render() {
    var data = {};
    document.querySelectorAll('.docs-field').forEach(function (el) {
      data[el.dataset.key] = el.value;
    });
    preview.innerHTML = T.renderTokens(templateHtml, data);
  }

  document.querySelectorAll('.docs-field').forEach(function (el) {
    el.addEventListener('input', render);
    el.addEventListener('change', render);
  });
  var printBtn = document.getElementById('docs-print');
  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
  render();
})();

/* Meme Studio — ocr.js (M3, FR-TOOL-21). Upload a photo, run free OCR in
 * the browser with Tesseract.js (eng + ben), and put the recognised text
 * into the EDITABLE correction box — the shop must review and correct it
 * before export. Export is a normal form POST of the corrected text only.
 * If Tesseract.js failed to load, the Run button explains that instead of
 * failing silently. Honest limit (also shown on the page): free OCR is
 * fair on neat handwriting, weak on messy handwriting.
 */
(function () {
  'use strict';
  var fileInput = document.getElementById('ocr-file');
  var img = document.getElementById('ocr-img');
  var imgWrap = document.getElementById('ocr-img-wrap');
  var runBtn = document.getElementById('ocr-run');
  var progressEl = document.getElementById('ocr-progress');
  var textEl = document.getElementById('ocr-text');
  var printBtn = document.getElementById('ocr-print');
  if (!fileInput || !runBtn) return;

  var imageDataUrl = null;

  fileInput.addEventListener('change', function () {
    var file = fileInput.files[0];
    if (!file || file.type.indexOf('image/') !== 0) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      imageDataUrl = e.target.result;
      img.src = imageDataUrl;
      imgWrap.classList.remove('hidden');
      runBtn.disabled = false;
      if (progressEl) progressEl.textContent = '';
    };
    reader.readAsDataURL(file);
  });

  runBtn.addEventListener('click', function () {
    if (!imageDataUrl) return;
    if (typeof Tesseract === 'undefined') {
      if (progressEl) progressEl.textContent = 'OCR library did not load. Check your connection and reload the page.';
      return;
    }
    runBtn.disabled = true;
    if (progressEl) progressEl.textContent = 'Reading text… 0%';
    Tesseract.recognize(imageDataUrl, 'eng+ben', {
      logger: function (m) {
        if (m.status === 'recognizing text' && progressEl) {
          progressEl.textContent = 'Reading text… ' + Math.round((m.progress || 0) * 100) + '%';
        }
      }
    }).then(function (result) {
      textEl.value = (result.data && result.data.text ? result.data.text : '').trim();
      if (progressEl) progressEl.textContent = 'Done — please read and correct the text before exporting.';
      textEl.focus();
    }).catch(function () {
      if (progressEl) progressEl.textContent = 'OCR failed for this image. Try a clearer, brighter photo.';
    }).finally(function () {
      runBtn.disabled = false;
    });
  });

  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
})();

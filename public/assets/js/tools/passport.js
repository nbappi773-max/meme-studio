/* Meme Studio — passport.js (M3, FR-TOOL-01–03). Upload/capture, guided crop
 * locked to the passport ratio, brightness/contrast, copies on A4 (default)
 * or 4R with cut guides, one-tap print-ready PDF export (jsPDF).
 * Preview/crop never count; Export saves to the server once (one use) and
 * downloads the same PDF. If jsPDF failed to load, Export falls back to
 * browser print of the preview sheet and says plainly that nothing was
 * saved or counted.
 */
(function () {
  'use strict';
  var T = window.MemeTools;
  var DPI = 96; // preview/export resolution; jsPDF embeds the sheet at 300 DPI metadata via print size
  var MM = DPI / 25.4;

  var fileInput = document.getElementById('passport-file');
  var img = document.getElementById('passport-img');
  var wrap = document.getElementById('passport-crop-wrap');
  var presetSel = document.getElementById('passport-preset');
  var sheetSel = document.getElementById('passport-sheet');
  var copiesInput = document.getElementById('passport-copies');
  var brightInput = document.getElementById('passport-brightness');
  var contrastInput = document.getElementById('passport-contrast');
  var preview = document.getElementById('passport-preview');
  var exportBtn = document.getElementById('passport-export');
  var printBtn = document.getElementById('passport-print');
  var statusEl = document.getElementById('passport-status');
  if (!fileInput || !preview) return;

  var cropper = null;
  var loadedImage = null;
  var sheetCanvas = null;

  function presetSize() {
    var opt = presetSel.options[presetSel.selectedIndex];
    return { w: parseFloat(opt.dataset.w), h: parseFloat(opt.dataset.h) };
  }

  function sheetSizeMm() {
    return sheetSel.value === '4R' ? { w: 101.6, h: 152.4 } : { w: 210, h: 297 };
  }

  function filters() {
    return {
      brightness: parseInt(brightInput.value, 10) || 100,
      contrast: parseInt(contrastInput.value, 10) || 100
    };
  }

  function renderSheet() {
    if (!loadedImage) return;
    var preset = presetSize();
    var sheet = sheetSizeMm();
    var copies = Math.max(1, Math.min(40, parseInt(copiesInput.value, 10) || 8));
    var f = filters();
    var photoW = Math.round(preset.w * MM);
    var photoH = Math.round(preset.h * MM);
    var canvas = document.createElement('canvas');
    canvas.width = Math.round(sheet.w * MM);
    canvas.height = Math.round(sheet.h * MM);
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    var photo = T.croppedCanvas(cropper, img, photoW, photoH, f.brightness, f.contrast);
    if (!photo) return;
    var margin = Math.round(10 * MM);
    var gap = Math.round(3 * MM);
    var cols = Math.max(1, Math.floor((canvas.width - margin * 2 + gap) / (photoW + gap)));
    var x = margin;
    var y = margin;
    var placed = 0;
    ctx.setLineDash([4, 4]);
    ctx.strokeStyle = '#999999';
    ctx.lineWidth = 1;
    for (var i = 0; i < copies; i++) {
      if (x + photoW > canvas.width - margin + 1) { x = margin; y += photoH + gap; }
      if (y + photoH > canvas.height - margin + 1) break;
      ctx.drawImage(photo, x, y);
      ctx.strokeRect(x - 1, y - 1, photoW + 2, photoH + 2);
      x += photoW + gap;
      placed++;
    }
    ctx.setLineDash([]);
    sheetCanvas = canvas;
    preview.innerHTML = '';
    var label = document.createElement('p');
    label.className = 'text-xs';
    label.style.color = '#1B1713';
    label.textContent = placed + ' / ' + copies + ' copies placed';
    preview.appendChild(label);
    var shown = document.createElement('canvas');
    var scale = Math.min(1, 400 / canvas.width);
    shown.width = Math.round(canvas.width * scale);
    shown.height = Math.round(canvas.height * scale);
    shown.getContext('2d').drawImage(canvas, 0, 0, shown.width, shown.height);
    shown.style.maxWidth = '100%';
    preview.appendChild(shown);
    preview.style.opacity = '1';
    if (statusEl) statusEl.textContent = '';
  }

  function loadFile(file) {
    if (!file || file.type.indexOf('image/') !== 0) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      if (cropper) { cropper.destroy(); cropper = null; }
      img.src = e.target.result;
      img.onload = function () {
        loadedImage = img;
        wrap.classList.remove('hidden');
        var preset = presetSize();
        cropper = T.initCropper(img, preset.w / preset.h);
        renderSheet();
      };
    };
    reader.readAsDataURL(file);
  }

  fileInput.addEventListener('change', function () { loadFile(fileInput.files[0]); });
  presetSel.addEventListener('change', function () {
    var preset = presetSize();
    if (cropper) cropper.setAspectRatio(preset.w / preset.h);
    renderSheet();
  });
  sheetSel.addEventListener('change', renderSheet);
  copiesInput.addEventListener('input', renderSheet);
  brightInput.addEventListener('input', function () {
    document.getElementById('brightness-val').textContent = brightInput.value;
    renderSheet();
  });
  contrastInput.addEventListener('input', function () {
    document.getElementById('contrast-val').textContent = contrastInput.value;
    renderSheet();
  });

  exportBtn.addEventListener('click', function () {
    if (!sheetCanvas) {
      if (statusEl) statusEl.textContent = 'Choose a photo first.';
      return;
    }
    if (!T.jsPdfAvailable()) {
      if (statusEl) statusEl.textContent = 'PDF library did not load. Use Print instead — nothing was saved and no use was counted.';
      window.print();
      return;
    }
    exportBtn.disabled = true;
    if (statusEl) statusEl.textContent = 'Preparing PDF…';
    var sheet = sheetSizeMm();
    var pdf = new window.jspdf.jsPDF({
      orientation: sheet.h > sheet.w ? 'portrait' : 'landscape',
      unit: 'mm',
      format: sheetSel.value === '4R' ? [sheet.w, sheet.h] : 'a4'
    });
    pdf.addImage(sheetCanvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, sheet.w, sheet.h);
    var blob = pdf.output('blob');
    var preset = presetSize();
    var f = filters();
    var source = null;
    if (cropper) {
      var srcCanvas = T.croppedCanvas(cropper, img, Math.round(preset.w * MM), Math.round(preset.h * MM), f.brightness, f.contrast);
      if (srcCanvas) source = srcCanvas.toDataURL('image/jpeg', 0.92);
    }
    var extra = {
      sheet_size: sheetSel.value,
      preset: presetSel.value,
      copies: copiesInput.value,
      brightness: String(f.brightness),
      contrast: String(f.contrast),
      title: 'Passport sheet'
    };
    if (source) extra.source_data = source;
    T.savePdf(blob, '?route=shop/tools/passport/save', extra, statusEl)
      .then(function () { exportBtn.disabled = false; });
  });

  printBtn.addEventListener('click', function () { window.print(); });
})();

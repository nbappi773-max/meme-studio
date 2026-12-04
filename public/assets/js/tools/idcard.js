/* Meme Studio — idcard.js (M3, FR-TOOL-04). Front + back upload, auto-crop
 * each side to the card ratio (85.6 x 54 mm), both sides at actual size on
 * one A4 page, colour / B&W, front-only option, PDF export (jsPDF).
 * Preview/crop never count; Export saves once (one use) and downloads.
 */
(function () {
  'use strict';
  var T = window.MemeTools;
  var MM = 96 / 25.4;
  var CARD_W_MM = 85.6;
  var CARD_H_MM = 54;

  var frontInput = document.getElementById('idcard-front-file');
  var backInput = document.getElementById('idcard-back-file');
  var frontImg = document.getElementById('idcard-front-img');
  var backImg = document.getElementById('idcard-back-img');
  var frontWrap = document.getElementById('idcard-front-wrap');
  var backWrap = document.getElementById('idcard-back-wrap');
  var layoutSel = document.getElementById('idcard-layout');
  var colourSel = document.getElementById('idcard-colour');
  var preview = document.getElementById('idcard-preview');
  var exportBtn = document.getElementById('idcard-export');
  var printBtn = document.getElementById('idcard-print');
  var statusEl = document.getElementById('idcard-status');
  if (!frontInput || !preview) return;

  var frontCropper = null;
  var backCropper = null;
  var frontLoaded = false;
  var backLoaded = false;
  var sheetCanvas = null;

  function loadSide(input, imgEl, wrapEl, setCropper) {
    var file = input.files[0];
    if (!file || file.type.indexOf('image/') !== 0) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      imgEl.src = e.target.result;
      imgEl.onload = function () {
        wrapEl.classList.remove('hidden');
        setCropper(T.initCropper(imgEl, CARD_W_MM / CARD_H_MM));
        renderSheet();
      };
    };
    reader.readAsDataURL(file);
  }

  function sideCanvas(cropper, imgEl) {
    if (!imgEl.src) return null;
    var canvas = T.croppedCanvas(
      cropper, imgEl,
      Math.round(CARD_W_MM * MM), Math.round(CARD_H_MM * MM),
      100, 100
    );
    if (!canvas) return null;
    if (colourSel.value === 'bw') {
      var ctx = canvas.getContext('2d');
      var data = ctx.getImageData(0, 0, canvas.width, canvas.height);
      for (var i = 0; i < data.data.length; i += 4) {
        var grey = Math.round(0.299 * data.data[i] + 0.587 * data.data[i + 1] + 0.114 * data.data[i + 2]);
        data.data[i] = grey; data.data[i + 1] = grey; data.data[i + 2] = grey;
      }
      ctx.putImageData(data, 0, 0);
    }
    return canvas;
  }

  function renderSheet() {
    var canvas = document.createElement('canvas');
    canvas.width = Math.round(210 * MM);
    canvas.height = Math.round(297 * MM);
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    var margin = Math.round(15 * MM);
    var gap = Math.round(10 * MM);
    var y = margin;
    var placed = 0;
    if (frontLoaded) {
      var front = sideCanvas(frontCropper, frontImg);
      if (front) { ctx.drawImage(front, margin, y); y += front.height + gap; placed++; }
    }
    if (layoutSel.value === 'both' && backLoaded) {
      var back = sideCanvas(backCropper, backImg);
      if (back) { ctx.drawImage(back, margin, y); placed++; }
    }
    if (placed === 0) return;
    sheetCanvas = canvas;
    preview.innerHTML = '';
    var shown = document.createElement('canvas');
    var scale = Math.min(1, 400 / canvas.width);
    shown.width = Math.round(canvas.width * scale);
    shown.height = Math.round(canvas.height * scale);
    shown.getContext('2d').drawImage(canvas, 0, 0, shown.width, shown.height);
    shown.style.maxWidth = '100%';
    preview.appendChild(shown);
    preview.style.opacity = '1';
  }

  frontInput.addEventListener('change', function () {
    if (frontCropper) { frontCropper.destroy(); frontCropper = null; }
    frontLoaded = true;
    loadSide(frontInput, frontImg, frontWrap, function (c) { frontCropper = c; });
  });
  backInput.addEventListener('change', function () {
    if (backCropper) { backCropper.destroy(); backCropper = null; }
    backLoaded = true;
    loadSide(backInput, backImg, backWrap, function (c) { backCropper = c; });
  });
  layoutSel.addEventListener('change', renderSheet);
  colourSel.addEventListener('change', renderSheet);

  exportBtn.addEventListener('click', function () {
    if (!sheetCanvas) {
      if (statusEl) statusEl.textContent = 'Upload the front of the card first.';
      return;
    }
    if (!T.jsPdfAvailable()) {
      if (statusEl) statusEl.textContent = 'PDF library did not load. Use Print instead — nothing was saved and no use was counted.';
      window.print();
      return;
    }
    exportBtn.disabled = true;
    if (statusEl) statusEl.textContent = 'Preparing PDF…';
    var pdf = new window.jspdf.jsPDF({ orientation: 'portrait', unit: 'mm', format: 'a4' });
    pdf.addImage(sheetCanvas.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, 210, 297);
    var blob = pdf.output('blob');
    T.savePdf(blob, '?route=shop/tools/idcard/save', {
      layout: layoutSel.value,
      colour: colourSel.value,
      title: 'ID card A4'
    }, statusEl).then(function () { exportBtn.disabled = false; });
  });

  printBtn.addEventListener('click', function () { window.print(); });
})();

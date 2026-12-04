/* Meme Studio — a4doc.js (M3, FR-TOOL-05). Phone photo of a document:
 * corner-drag perspective correction + straighten, clean B&W / colour
 * enhance, fitted on A4, print-ready PDF (jsPDF). Multi-page input combines
 * into one PDF in the order shown.
 *
 * Perspective correction is a canvas homography implemented here (no
 * dependency): the four dragged corners define a quad, solved to a 3x3
 * homography and applied by inverse-mapping each output pixel. If OpenCV.js
 * ever loads on the page it is used instead (same corners, same output);
 * the canvas path is the fallback and the default. Correction/preview never
 * count; Export saves once (one use) and downloads.
 */
(function () {
  'use strict';
  var T = window.MemeTools;
  var OUT_W = 794;   // A4 at ~96 DPI (preview/export); jsPDF places it at true A4 size
  var OUT_H = 1123;

  var fileInput = document.getElementById('a4doc-file');
  var editor = document.getElementById('a4doc-editor');
  var canvas = document.getElementById('a4doc-canvas');
  var modeSel = document.getElementById('a4doc-mode');
  var contrastInput = document.getElementById('a4doc-contrast');
  var applyBtn = document.getElementById('a4doc-apply');
  var autoBtn = document.getElementById('a4doc-auto');
  var pageList = document.getElementById('a4doc-page-list');
  var preview = document.getElementById('a4doc-preview');
  var exportBtn = document.getElementById('a4doc-export');
  var printBtn = document.getElementById('a4doc-print');
  var statusEl = document.getElementById('a4doc-status');
  if (!fileInput || !canvas) return;

  var pages = []; // {name, img, corners:[[x,y]x4] normalised 0..1, enhanced:HTMLCanvasElement|null}
  var current = -1;
  var dragCorner = -1;

  function defaultCorners() {
    var m = 0.06;
    return [[m, m], [1 - m, m], [1 - m, 1 - m], [m, 1 - m]];
  }

  function addPage(file) {
    if (!file || file.type.indexOf('image/') !== 0) return;
    var reader = new FileReader();
    reader.onload = function (e) {
      var img = new Image();
      img.onload = function () {
        pages.push({ name: file.name, img: img, corners: defaultCorners(), enhanced: null });
        current = pages.length - 1;
        editor.classList.remove('hidden');
        drawEditor();
        renderPageList();
      };
      img.src = e.target.result;
    };
    reader.readAsDataURL(file);
  }

  function drawEditor() {
    if (current < 0) return;
    var page = pages[current];
    var ctx = canvas.getContext('2d');
    var scale = Math.min(1, 800 / page.img.width);
    canvas.width = Math.round(page.img.width * scale);
    canvas.height = Math.round(page.img.height * scale);
    ctx.drawImage(page.img, 0, 0, canvas.width, canvas.height);
    ctx.strokeStyle = '#F28B45';
    ctx.lineWidth = 2;
    ctx.beginPath();
    page.corners.forEach(function (c, i) {
      var x = c[0] * canvas.width;
      var y = c[1] * canvas.height;
      if (i === 0) ctx.moveTo(x, y); else ctx.lineTo(x, y);
    });
    ctx.closePath();
    ctx.stroke();
    page.corners.forEach(function (c) {
      var x = c[0] * canvas.width;
      var y = c[1] * canvas.height;
      ctx.fillStyle = '#244BB5';
      ctx.beginPath();
      ctx.arc(x, y, 12, 0, Math.PI * 2);
      ctx.fill();
      ctx.fillStyle = '#fff';
      ctx.beginPath();
      ctx.arc(x, y, 5, 0, Math.PI * 2);
      ctx.fill();
    });
  }

  function canvasPos(event) {
    var rect = canvas.getBoundingClientRect();
    return {
      x: (event.clientX - rect.left) / rect.width,
      y: (event.clientY - rect.top) / rect.height
    };
  }

  canvas.addEventListener('pointerdown', function (event) {
    if (current < 0) return;
    var pos = canvasPos(event);
    var best = -1;
    var bestDist = 0.08;
    pages[current].corners.forEach(function (c, i) {
      var d = Math.hypot(c[0] - pos.x, c[1] - pos.y);
      if (d < bestDist) { bestDist = d; best = i; }
    });
    dragCorner = best;
    canvas.setPointerCapture(event.pointerId);
  });
  canvas.addEventListener('pointermove', function (event) {
    if (dragCorner < 0 || current < 0) return;
    var pos = canvasPos(event);
    pages[current].corners[dragCorner] = [
      Math.max(0, Math.min(1, pos.x)),
      Math.max(0, Math.min(1, pos.y))
    ];
    pages[current].enhanced = null;
    drawEditor();
  });
  canvas.addEventListener('pointerup', function () { dragCorner = -1; });

  /* Solve Ax = b (n x n) by Gaussian elimination with partial pivoting. */
  function solveLinear(A, b) {
    var n = b.length;
    var M = A.map(function (row, i) { return row.concat([b[i]]); });
    for (var col = 0; col < n; col++) {
      var pivot = col;
      for (var r = col + 1; r < n; r++) {
        if (Math.abs(M[r][col]) > Math.abs(M[pivot][col])) pivot = r;
      }
      if (Math.abs(M[pivot][col]) < 1e-12) return null;
      var tmp = M[col]; M[col] = M[pivot]; M[pivot] = tmp;
      for (var r2 = col + 1; r2 < n; r2++) {
        var factor = M[r2][col] / M[col][col];
        for (var c = col; c <= n; c++) M[r2][c] -= factor * M[col][c];
      }
    }
    var x = new Array(n).fill(0);
    for (var i = n - 1; i >= 0; i--) {
      var sum = M[i][n];
      for (var j = i + 1; j < n; j++) sum -= M[i][j] * x[j];
      x[i] = sum / M[i][i];
    }
    return x;
  }

  /* Homography mapping destination (x,y) to source pixels, from the four
   * destination corners (the A4 rectangle) to the four source corners. */
  function homography(srcPts, dstPts) {
    var A = [];
    var b = [];
    for (var i = 0; i < 4; i++) {
      var sx = srcPts[i][0];
      var sy = srcPts[i][1];
      var dx = dstPts[i][0];
      var dy = dstPts[i][1];
      A.push([dx, dy, 1, 0, 0, 0, -sx * dx, -sx * dy]);
      b.push(sx);
      A.push([0, 0, 0, dx, dy, 1, -sy * dx, -sy * dy]);
      b.push(sy);
    }
    var h = solveLinear(A, b);
    if (!h) return null;
    return [h[0], h[1], h[2], h[3], h[4], h[5], h[6], h[7], 1];
  }

  /* Warp + enhance one page into an A4 canvas. OpenCV.js path first when
   * it loaded (cv.getPerspectiveTransform); otherwise the canvas warp. */
  function enhancePage(page) {
    if (page.enhanced) return page.enhanced;
    var srcCanvas = document.createElement('canvas');
    srcCanvas.width = page.img.width;
    srcCanvas.height = page.img.height;
    srcCanvas.getContext('2d').drawImage(page.img, 0, 0);
    var srcPts = page.corners.map(function (c) {
      return [c[0] * srcCanvas.width, c[1] * srcCanvas.height];
    });
    var out = document.createElement('canvas');
    out.width = OUT_W;
    out.height = OUT_H;
    if (typeof cv !== 'undefined' && cv.getPerspectiveTransform) {
      try {
        var srcMat = cv.imread(srcCanvas);
        var dstMat = new cv.Mat();
        var srcTri = cv.matFromArray(4, 1, cv.CV_32FC2, srcPts.flat());
        var dstTri = cv.matFromArray(4, 1, cv.CV_32FC2, [0, 0, OUT_W, 0, OUT_W, OUT_H, 0, OUT_H]);
        var M = cv.getPerspectiveTransform(srcTri, dstTri);
        cv.warpPerspective(srcMat, dstMat, M, new cv.Size(OUT_W, OUT_H));
        cv.imshow(out, dstMat);
        srcMat.delete(); dstMat.delete(); srcTri.delete(); dstTri.delete(); M.delete();
      } catch (err) {
        out = warpCanvas(srcCanvas, srcPts);
      }
    } else {
      out = warpCanvas(srcCanvas, srcPts);
    }
    applyEnhance(out);
    page.enhanced = out;
    return out;
  }

  function warpCanvas(srcCanvas, srcPts) {
    var out = document.createElement('canvas');
    out.width = OUT_W;
    out.height = OUT_H;
    var srcCtx = srcCanvas.getContext('2d');
    var srcData = srcCtx.getImageData(0, 0, srcCanvas.width, srcCanvas.height);
    var outCtx = out.getContext('2d');
    var outData = outCtx.createImageData(OUT_W, OUT_H);
    var dstPts = [[0, 0], [OUT_W, 0], [OUT_W, OUT_H], [0, OUT_H]];
    var H = homography(srcPts, dstPts);
    if (!H) {
      outCtx.drawImage(srcCanvas, 0, 0, OUT_W, OUT_H);
      return out;
    }
    var sw = srcCanvas.width;
    var sh = srcCanvas.height;
    for (var y = 0; y < OUT_H; y++) {
      for (var x = 0; x < OUT_W; x++) {
        var w = H[6] * x + H[7] * y + H[8];
        var sx = Math.round((H[0] * x + H[1] * y + H[2]) / w);
        var sy = Math.round((H[3] * x + H[4] * y + H[5]) / w);
        var oi = (y * OUT_W + x) * 4;
        if (sx < 0 || sy < 0 || sx >= sw || sy >= sh) {
          outData.data[oi] = 255; outData.data[oi + 1] = 255; outData.data[oi + 2] = 255; outData.data[oi + 3] = 255;
        } else {
          var si = (sy * sw + sx) * 4;
          outData.data[oi] = srcData.data[si];
          outData.data[oi + 1] = srcData.data[si + 1];
          outData.data[oi + 2] = srcData.data[si + 2];
          outData.data[oi + 3] = 255;
        }
      }
    }
    outCtx.putImageData(outData, 0, 0);
    return out;
  }

  function applyEnhance(canvasEl) {
    var ctx = canvasEl.getContext('2d');
    var data = ctx.getImageData(0, 0, canvasEl.width, canvasEl.height);
    var contrast = (parseInt(contrastInput.value, 10) || 100) / 100;
    var factor = (259 * (contrast * 255 - 128)) / (255 * (259 - contrast * 128)) || 1;
    var bw = modeSel.value === 'bw';
    for (var i = 0; i < data.data.length; i += 4) {
      var r = data.data[i];
      var g = data.data[i + 1];
      var b = data.data[i + 2];
      if (bw) {
        var grey = 0.299 * r + 0.587 * g + 0.114 * b;
        r = g = b = grey;
      }
      r = Math.max(0, Math.min(255, factor * (r - 128) + 128));
      g = Math.max(0, Math.min(255, factor * (g - 128) + 128));
      b = Math.max(0, Math.min(255, factor * (b - 128) + 128));
      data.data[i] = r; data.data[i + 1] = g; data.data[i + 2] = b;
    }
    ctx.putImageData(data, 0, 0);
  }

  function renderPageList() {
    pageList.innerHTML = '';
    pages.forEach(function (page, i) {
      var li = document.createElement('li');
      var btn = document.createElement('button');
      btn.type = 'button';
      btn.textContent = page.name + (i === current ? ' (editing)' : '');
      btn.className = 'underline';
      btn.addEventListener('click', function () {
        current = i;
        drawEditor();
        renderPageList();
        renderPreview();
      });
      li.appendChild(btn);
      var up = document.createElement('button');
      up.type = 'button';
      up.textContent = ' ↑';
      up.addEventListener('click', function () { movePage(i, -1); });
      var down = document.createElement('button');
      down.type = 'button';
      down.textContent = ' ↓';
      down.addEventListener('click', function () { movePage(i, 1); });
      var del = document.createElement('button');
      del.type = 'button';
      del.textContent = ' ✕';
      del.addEventListener('click', function () {
        pages.splice(i, 1);
        current = Math.min(current, pages.length - 1);
        drawEditor();
        renderPageList();
        renderPreview();
      });
      li.appendChild(up);
      li.appendChild(down);
      li.appendChild(del);
      pageList.appendChild(li);
    });
  }

  function movePage(i, dir) {
    var j = i + dir;
    if (j < 0 || j >= pages.length) return;
    var tmp = pages[i];
    pages[i] = pages[j];
    pages[j] = tmp;
    current = j;
    renderPageList();
  }

  function renderPreview() {
    if (current < 0) return;
    var enhanced = enhancePage(pages[current]);
    preview.innerHTML = '';
    var shown = document.createElement('canvas');
    var scale = Math.min(1, 400 / enhanced.width);
    shown.width = Math.round(enhanced.width * scale);
    shown.height = Math.round(enhanced.height * scale);
    shown.getContext('2d').drawImage(enhanced, 0, 0, shown.width, shown.height);
    shown.style.maxWidth = '100%';
    preview.appendChild(shown);
    preview.style.opacity = '1';
  }

  fileInput.addEventListener('change', function () {
    Array.prototype.forEach.call(fileInput.files, addPage);
    fileInput.value = '';
  });
  applyBtn.addEventListener('click', function () {
    if (current < 0) return;
    pages[current].enhanced = null;
    renderPreview();
    if (statusEl) statusEl.textContent = 'Page corrected.';
  });
  autoBtn.addEventListener('click', function () {
    if (current < 0) return;
    pages[current].corners = defaultCorners();
    pages[current].enhanced = null;
    drawEditor();
    renderPreview();
  });
  modeSel.addEventListener('change', function () {
    pages.forEach(function (p) { p.enhanced = null; });
    renderPreview();
  });
  contrastInput.addEventListener('input', function () {
    document.getElementById('a4doc-contrast-val').textContent = contrastInput.value;
    pages.forEach(function (p) { p.enhanced = null; });
    renderPreview();
  });

  exportBtn.addEventListener('click', function () {
    if (pages.length === 0) {
      if (statusEl) statusEl.textContent = 'Add a photo of a document first.';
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
    pages.forEach(function (page, i) {
      var enhanced = enhancePage(page);
      if (i > 0) pdf.addPage('a4', 'portrait');
      pdf.addImage(enhanced.toDataURL('image/jpeg', 0.92), 'JPEG', 0, 0, 210, 297);
    });
    var blob = pdf.output('blob');
    T.savePdf(blob, '?route=shop/tools/a4doc/save', {
      mode: modeSel.value,
      pages: String(pages.length),
      title: 'A4 document'
    }, statusEl).then(function () { exportBtn.disabled = false; });
  });

  printBtn.addEventListener('click', function () { window.print(); });
})();

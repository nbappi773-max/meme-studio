/* Meme Studio — Image suite (M4): resize FR-TOOL-17, KB compression
 * FR-TOOL-18, format conversion FR-TOOL-19, image to PDF FR-TOOL-20.
 * One file serves the four pages: it wires up whichever app container is
 * present (img-resize-app / img-compress-app / img-convert-app /
 * img-to-pdf-app). Processing is Canvas-first; the server GD endpoint is
 * the fallback. Bulk: one rule for every file, per-file pass/fail, one ZIP
 * (one trial use). JPG output flattens transparency onto white.
 */
'use strict';

(function () {
  if (typeof document === 'undefined') return;
  var BN = document.documentElement.lang !== 'en';
  var S = {
    pickFirst: BN ? 'আগে একটি ছবি বেছে নিন।' : 'Choose an image first.',
    tooBig: BN ? 'ফাইলটি খুব বড়।' : 'File is too large.',
    failed: BN ? 'ব্যর্থ হয়েছে। আবার চেষ্টা করুন।' : 'Failed. Please try again.',
    saved: BN ? 'সংরক্ষিত হয়েছে।' : 'Saved.',
    processing: BN ? 'প্রসেস হচ্ছে…' : 'Processing…',
    done: BN ? 'শেষ।' : 'Done.',
    pass: BN ? 'পাস' : 'Pass',
    fail: BN ? 'ফেল' : 'Fail',
    kbImpossible: BN ? 'এই KB সীমা মানা যাচ্ছে না — সীমা বাড়ান বা সাইজ ছোট করার অনুমতি দিন।' : 'This KB limit cannot be met — raise the limit or allow shrinking.',
    noJszip: BN ? 'ZIP লাইব্রেরি লোড হয়নি।' : 'ZIP library did not load.',
    tooMany: BN ? 'এক ব্যাচে অনেক বেশি ফাইল।' : 'Too many files in one batch.',
    original: BN ? 'আসল' : 'Original',
    result: BN ? 'ফলাফল' : 'Result',
    kb: BN ? 'KB' : 'KB'
  };

  function $(id) { return document.getElementById(id); }
  function kb(bytes) { return (bytes / 1024).toFixed(1) + ' ' + S.kb; }
  function extOf(name) { var m = /\.([^.]+)$/.exec(name || ''); return m ? m[1].toLowerCase() : 'jpg'; }

  function loadImage(file) {
    return new Promise(function (resolve, reject) {
      var img = new Image();
      var url = URL.createObjectURL(file);
      img.onload = function () { resolve({ img: img, url: url }); };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('bad image')); };
      img.src = url;
    });
  }

  function canvasToBlob(canvas, type, quality) {
    return new Promise(function (resolve) { canvas.toBlob(function (b) { resolve(b); }, type, quality); });
  }

  function drawCover(img, w, h) {
    var canvas = document.createElement('canvas');
    canvas.width = w; canvas.height = h;
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, w, h);
    ctx.drawImage(img, 0, 0, w, h);
    return canvas;
  }

  /* Fit an image into w×h keeping aspect (letterbox on white). */
  function drawFit(img, w, h) {
    var canvas = document.createElement('canvas');
    canvas.width = w; canvas.height = h;
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, w, h);
    var scale = Math.min(w / img.naturalWidth, h / img.naturalHeight);
    var dw = Math.max(1, Math.round(img.naturalWidth * scale));
    var dh = Math.max(1, Math.round(img.naturalHeight * scale));
    ctx.drawImage(img, (w - dw) / 2, (h - dh) / 2, dw, dh);
    return canvas;
  }

  function fitKb(canvas, type, targetBytes) {
    if (type === 'image/png') {
      return canvasToBlob(canvas, type).then(function (blob) { return { blob: blob, quality: null }; });
    }
    var lo = 0.30, hi = 0.92, best = null;
    function step() {
      if (lo > hi) return Promise.resolve(best);
      var mid = (lo + hi) / 2;
      return canvasToBlob(canvas, type, mid).then(function (blob) {
        if (!blob) return Promise.resolve(best);
        if (blob.size <= targetBytes) { best = { blob: blob, quality: mid }; lo = mid + 0.01; }
        else { hi = mid - 0.01; }
        return step();
      });
    }
    return step().then(function (found) {
      if (found) return found;
      return canvasToBlob(canvas, type, 0.30).then(function (blob) { return { blob: blob, quality: 0.30 }; });
    });
  }

  function postForm(url, fd) {
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: S.failed }; }); });
  }

  function downloadBlob(blob, name) {
    var a = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = name;
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
  }

  function saveAndDownload(app, tool, blob, name, extra) {
    var fd = new FormData();
    fd.append('_csrf', app.dataset.csrf || '');
    fd.append('tool', tool);
    fd.append('output_file', blob, name);
    var picker = $('customer-picker');
    if (picker && picker.value) fd.append('customer_id', picker.value);
    Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
    return postForm(app.dataset.saveUrl, fd).then(function (res) {
      if (!res.ok) { alert(res.error || S.failed); return false; }
      downloadBlob(blob, name);
      return true;
    });
  }

  function saveBulkAndDownload(app, tool, blob, name, count) {
    var fd = new FormData();
    fd.append('_csrf', app.dataset.csrf || '');
    fd.append('tool', tool);
    fd.append('file_count', String(count));
    fd.append('output_file', blob, name);
    var picker = $('customer-picker');
    if (picker && picker.value) fd.append('customer_id', picker.value);
    return postForm(app.dataset.saveBulkUrl, fd).then(function (res) {
      if (!res.ok) { alert(res.error || S.failed); return false; }
      downloadBlob(blob, name);
      return true;
    });
  }

  function serverProcess(app, file, extra) {
    var fd = new FormData();
    fd.append('_csrf', app.dataset.csrf || '');
    fd.append('image', file);
    var picker = $('customer-picker');
    if (picker && picker.value) fd.append('customer_id', picker.value);
    Object.keys(extra || {}).forEach(function (k) { fd.append(k, extra[k]); });
    return fetch(app.dataset.processUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) return r.json().then(function (j) { throw new Error(j.error || S.failed); });
        return r.blob();
      });
  }

  function zipBlobs(entries) {
    if (typeof JSZip === 'undefined') { alert(S.noJszip); return Promise.reject(new Error('no jszip')); }
    var zip = new JSZip();
    entries.forEach(function (e) { zip.file(e.name, e.blob); });
    return zip.generateAsync({ type: 'blob' });
  }

  /* ============================== RESIZE ============================== */
  (function resizePage() {
    var app = $('img-resize-app');
    if (!app) return;
    var maxImageMb = parseInt(app.dataset.maxImageMb || '10', 10);
    var maxBulk = parseInt(app.dataset.maxBulk || '50', 10);
    var file = null, loaded = null, aspect = 1, mode = 'pixels';
    var fileInput = $('img-resize-file');
    var wInput = $('img-resize-w'), hInput = $('img-resize-h');
    var lockInput = $('img-resize-lock');
    var pctInput = $('img-resize-pct');
    var formatSel = $('img-resize-format');
    var qualityInput = $('img-resize-quality');

    function targetSize() {
      if (mode === 'percent') {
        var pct = Math.max(1, Math.min(400, parseInt(pctInput.value || '100', 10))) / 100;
        return { w: Math.max(1, Math.round(loaded.img.naturalWidth * pct)), h: Math.max(1, Math.round(loaded.img.naturalHeight * pct)) };
      }
      return { w: Math.max(1, parseInt(wInput.value || '1', 10)), h: Math.max(1, parseInt(hInput.value || '1', 10)) };
    }
    function mime() {
      var f = formatSel.value;
      return f === 'png' ? 'image/png' : (f === 'webp' ? 'image/webp' : 'image/jpeg');
    }
    function ext() { return formatSel.value === 'png' ? 'png' : (formatSel.value === 'webp' ? 'webp' : 'jpg'); }

    function preview() {
      if (!loaded) return;
      var size = targetSize();
      var canvas = drawFit(loaded.img, size.w, size.h);
      var out = $('img-resize-canvas');
      out.width = size.w; out.height = size.h;
      out.getContext('2d').drawImage(canvas, 0, 0);
      $('img-resize-preview').classList.remove('hidden');
      canvasToBlob(canvas, mime(), parseInt(qualityInput.value || '88', 10) / 100).then(function (blob) {
        $('img-resize-meta').textContent = size.w + ' × ' + size.h + ' · ' + (blob ? kb(blob.size) : '—');
        loaded.blob = blob; loaded.canvas = canvas; loaded.size = size;
        $('img-resize-download').disabled = !blob;
      });
    }

    if (fileInput) fileInput.addEventListener('change', function () {
      file = fileInput.files[0];
      if (!file || file.size > maxImageMb * 1024 * 1024) { alert(S.tooBig); return; }
      loadImage(file).then(function (res) {
        loaded = res;
        aspect = res.img.naturalWidth / res.img.naturalHeight;
        $('img-resize-orig').textContent = S.original + ': ' + res.img.naturalWidth + ' × ' + res.img.naturalHeight + ' · ' + kb(file.size);
        if (mode === 'pixels' && lockInput.checked) { hInput.value = Math.round(parseInt(wInput.value || '300', 10) / aspect); }
        $('img-resize-server').disabled = false;
        preview();
      });
    });
    if (wInput) wInput.addEventListener('input', function () {
      if (lockInput.checked && loaded) hInput.value = Math.max(1, Math.round(parseInt(wInput.value || '1', 10) / aspect));
      preview();
    });
    if (hInput) hInput.addEventListener('input', function () {
      if (lockInput.checked && loaded) wInput.value = Math.max(1, Math.round(parseInt(hInput.value || '1', 10) * aspect));
      preview();
    });
    if (pctInput) pctInput.addEventListener('input', preview);
    if (qualityInput) qualityInput.addEventListener('input', function () {
      $('img-resize-quality-val').textContent = qualityInput.value;
      preview();
    });
    if (formatSel) formatSel.addEventListener('change', preview);
    document.querySelectorAll('.img-mode').forEach(function (btn) {
      btn.addEventListener('click', function () {
        mode = btn.dataset.mode;
        document.querySelectorAll('.img-mode').forEach(function (b) {
          b.classList.toggle('img-mode-active', b === btn);
          b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
        });
        $('img-resize-pixels').classList.toggle('hidden', mode !== 'pixels');
        $('img-resize-percent').classList.toggle('hidden', mode !== 'percent');
        preview();
      });
    });
    document.querySelectorAll('.img-preset').forEach(function (btn) {
      btn.addEventListener('click', function () {
        mode = 'pixels';
        wInput.value = btn.dataset.w;
        hInput.value = btn.dataset.h;
        document.querySelectorAll('.img-mode').forEach(function (b) {
          b.classList.toggle('img-mode-active', b.dataset.mode === 'pixels');
        });
        $('img-resize-pixels').classList.remove('hidden');
        $('img-resize-percent').classList.add('hidden');
        preview();
      });
    });

    var dl = $('img-resize-download');
    if (dl) dl.addEventListener('click', function () {
      if (!loaded || !loaded.blob) { alert(S.pickFirst); return; }
      var size = loaded.size;
      var name = 'resized-' + size.w + 'x' + size.h + '.' + ext();
      saveAndDownload(app, 'img_resize', loaded.blob, name, {
        width: String(size.w), height: String(size.h), format: ext(),
        quality: qualityInput.value
      }).then(function (ok) {
        if (ok) {
          var fd = new FormData();
          fd.append('_csrf', app.dataset.csrf || '');
          fd.append('width', String(size.w));
          fd.append('height', String(size.h));
          fetch(app.dataset.rememberUrl, { method: 'POST', body: fd, credentials: 'same-origin' }).catch(function () {});
        }
      });
    });
    var srv = $('img-resize-server');
    if (srv) srv.addEventListener('click', function () {
      if (!file) { alert(S.pickFirst); return; }
      var size = targetSize();
      serverProcess(app, file, {
        mode: mode, width: String(size.w), height: String(size.h),
        percent: pctInput.value, keep_aspect: lockInput.checked ? '1' : '',
        format: ext(), quality: qualityInput.value
      }).then(function (blob) {
        downloadBlob(blob, 'resized-' + size.w + 'x' + size.h + '.' + ext());
      }).catch(function (e) { alert(e.message); });
    });

    /* bulk */
    var bulkInput = $('img-resize-bulk-files');
    var bulkFiles = [];
    if (bulkInput) bulkInput.addEventListener('change', function () {
      bulkFiles = Array.prototype.slice.call(bulkInput.files || []);
      $('img-resize-bulk-run').disabled = bulkFiles.length === 0;
      if (bulkFiles.length > maxBulk) alert(S.tooMany);
    });
    var bulkRun = $('img-resize-bulk-run');
    var bulkRows = $('img-resize-bulk-rows');
    var bulkOut = [];
    if (bulkRun) bulkRun.addEventListener('click', function () {
      var files = bulkFiles.slice(0, maxBulk);
      bulkOut = [];
      bulkRows.innerHTML = '';
      $('img-resize-bulk-status').textContent = S.processing;
      var chain = Promise.resolve();
      files.forEach(function (f) {
        chain = chain.then(function () {
          return loadImage(f).then(function (res) {
            var size = targetSize();
            var canvas = drawFit(res.img, size.w, size.h);
            return canvasToBlob(canvas, mime(), parseInt(qualityInput.value || '88', 10) / 100).then(function (blob) {
              var name = f.name.replace(/\.[^.]+$/, '') + '-' + size.w + 'x' + size.h + '.' + ext();
              bulkOut.push({ name: name, blob: blob, ok: !!blob });
              var li = document.createElement('li');
              li.textContent = name + ' — ' + (blob ? kb(blob.size) : S.fail);
              bulkRows.appendChild(li);
              URL.revokeObjectURL(res.url);
            });
          }).catch(function () {
            var li = document.createElement('li');
            li.textContent = f.name + ' — ' + S.fail;
            bulkRows.appendChild(li);
          });
        });
      });
      chain.then(function () {
        $('img-resize-bulk-status').textContent = S.done;
        $('img-resize-bulk-zip').disabled = bulkOut.filter(function (o) { return o.ok; }).length === 0;
      });
    });
    var bulkZip = $('img-resize-bulk-zip');
    if (bulkZip) bulkZip.addEventListener('click', function () {
      var ok = bulkOut.filter(function (o) { return o.ok && o.blob; });
      if (!ok.length) return;
      zipBlobs(ok).then(function (blob) {
        saveBulkAndDownload(app, 'img_resize', blob, 'resized-bulk-' + new Date().toISOString().slice(0, 10) + '.zip', ok.length);
      }).catch(function () {});
    });
  })();

  /* ============================ COMPRESS ============================== */
  (function compressPage() {
    var app = $('img-compress-app');
    if (!app) return;
    var maxImageMb = parseInt(app.dataset.maxImageMb || '10', 10);
    var maxBulk = parseInt(app.dataset.maxBulk || '50', 10);
    var file = null, loaded = null, targetKb = 100, result = null;
    var fileInput = $('img-compress-file');
    var formatSel = $('img-compress-format');
    var shrinkInput = $('img-compress-shrink');

    function mime() {
      var f = formatSel.value;
      return f === 'png' ? 'image/png' : (f === 'webp' ? 'image/webp' : 'image/jpeg');
    }
    function ext() { return formatSel.value === 'png' ? 'png' : (formatSel.value === 'webp' ? 'webp' : 'jpg'); }

    function runOne(img, name) {
      var canvas = document.createElement('canvas');
      canvas.width = img.naturalWidth; canvas.height = img.naturalHeight;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(img, 0, 0);
      var type = mime();
      function attempt(cv, scale) {
        return fitKb(cv, type, targetKb * 1024).then(function (fit) {
          if (fit.blob && fit.blob.size <= targetKb * 1024) return { blob: fit.blob, width: cv.width, height: cv.height, met: true };
          if (!shrinkInput.checked || scale <= 0.5) return { blob: fit.blob, width: cv.width, height: cv.height, met: false };
          var smaller = document.createElement('canvas');
          smaller.width = Math.max(1, Math.round(cv.width * 0.85));
          smaller.height = Math.max(1, Math.round(cv.height * 0.85));
          smaller.getContext('2d').drawImage(cv, 0, 0, smaller.width, smaller.height);
          return attempt(smaller, scale * 0.85);
        });
      }
      return attempt(canvas, 1).then(function (r) {
        r.name = name;
        return r;
      });
    }

    if (fileInput) fileInput.addEventListener('change', function () {
      file = fileInput.files[0];
      if (!file || file.size > maxImageMb * 1024 * 1024) { alert(S.tooBig); return; }
      loadImage(file).then(function (res) {
        loaded = res;
        $('img-compress-orig').textContent = S.original + ': ' + res.img.naturalWidth + ' × ' + res.img.naturalHeight + ' · ' + kb(file.size);
        $('img-compress-run').disabled = false;
        $('img-compress-server').disabled = false;
      });
    });
    document.querySelectorAll('.img-target').forEach(function (btn) {
      btn.addEventListener('click', function () {
        document.querySelectorAll('.img-target').forEach(function (b) {
          b.classList.toggle('img-target-active', b === btn);
          b.setAttribute('aria-checked', b === btn ? 'true' : 'false');
        });
        var custom = $('img-compress-kb-custom');
        if (custom) custom.style.display = btn.dataset.kb === 'custom' ? '' : 'none';
        targetKb = btn.dataset.kb === 'custom'
          ? Math.max(5, parseInt((custom && custom.value) || '100', 10))
          : parseInt(btn.dataset.kb, 10);
      });
    });
    var customKb = $('img-compress-kb-custom');
    if (customKb) customKb.addEventListener('input', function () {
      targetKb = Math.max(5, parseInt(customKb.value || '100', 10));
    });

    var runBtn = $('img-compress-run');
    var runLabel = runBtn ? runBtn.innerHTML : '';
    if (runBtn) runBtn.addEventListener('click', function () {
      if (!loaded) { alert(S.pickFirst); return; }
      runBtn.disabled = true;
      runBtn.textContent = S.processing;
      runOne(loaded.img, file.name).then(function (r) {
        result = r;
        var out = $('img-compress-canvas');
        out.width = r.width; out.height = r.height;
        var tmpImg = new Image();
        tmpImg.onload = function () { out.getContext('2d').drawImage(tmpImg, 0, 0); URL.revokeObjectURL(tmpImg.src); };
        tmpImg.src = URL.createObjectURL(r.blob);
        $('img-compress-result').classList.remove('hidden');
        $('img-compress-meta').textContent = S.original + ': ' + kb(file.size) + ' → ' + S.result + ': ' + kb(r.blob.size) + ' · ' + r.width + ' × ' + r.height;
        var warn = $('img-compress-warn');
        if (!r.met) { warn.textContent = S.kbImpossible + ' (' + kb(r.blob.size) + ')'; warn.classList.remove('hidden'); }
        else warn.classList.add('hidden');
        $('img-compress-download').disabled = !r.met;
        runBtn.disabled = false;
        runBtn.innerHTML = runLabel;
      });
    });
    var dl = $('img-compress-download');
    if (dl) dl.addEventListener('click', function () {
      if (!result || !result.met) return;
      var name = file.name.replace(/\.[^.]+$/, '') + '-compressed.' + ext();
      saveAndDownload(app, 'img_compress', result.blob, name, { target_kb: String(targetKb), format: ext() });
    });
    var srv = $('img-compress-server');
    if (srv) srv.addEventListener('click', function () {
      if (!file) { alert(S.pickFirst); return; }
      serverProcess(app, file, { target_kb: String(targetKb), format: ext(), allow_shrink: shrinkInput.checked ? '1' : '' })
        .then(function (blob) { downloadBlob(blob, file.name.replace(/\.[^.]+$/, '') + '-compressed.' + ext()); })
        .catch(function (e) { alert(e.message); });
    });

    /* bulk */
    var bulkInput = $('img-compress-bulk-files');
    var bulkFiles = [];
    if (bulkInput) bulkInput.addEventListener('change', function () {
      bulkFiles = Array.prototype.slice.call(bulkInput.files || []);
      $('img-compress-bulk-run').disabled = bulkFiles.length === 0;
      if (bulkFiles.length > maxBulk) alert(S.tooMany);
    });
    var bulkOut = [];
    var bulkRun = $('img-compress-bulk-run');
    if (bulkRun) bulkRun.addEventListener('click', function () {
      var files = bulkFiles.slice(0, maxBulk);
      bulkOut = [];
      var tbody = $('img-compress-bulk-rows');
      tbody.innerHTML = '';
      $('img-compress-bulk-table').hidden = false;
      $('img-compress-bulk-status').textContent = S.processing;
      var chain = Promise.resolve();
      files.forEach(function (f) {
        chain = chain.then(function () {
          return loadImage(f).then(function (res) {
            return runOne(res.img, f.name).then(function (r) {
              var outName = f.name.replace(/\.[^.]+$/, '') + '-compressed.' + ext();
              bulkOut.push({ name: outName, blob: r.blob, ok: r.met });
              var tr = document.createElement('tr');
              tr.innerHTML = '<td></td><td>' + kb(f.size) + '</td><td>' + kb(r.blob.size) + '</td><td>' + (r.met ? S.pass : S.fail) + '</td>';
              tr.firstChild.textContent = f.name;
              tbody.appendChild(tr);
              URL.revokeObjectURL(res.url);
            });
          }).catch(function () {
            var tr = document.createElement('tr');
            tr.innerHTML = '<td></td><td>—</td><td>—</td><td>' + S.fail + '</td>';
            tr.firstChild.textContent = f.name;
            tbody.appendChild(tr);
          });
        });
      });
      chain.then(function () {
        $('img-compress-bulk-status').textContent = S.done;
        $('img-compress-bulk-zip').disabled = bulkOut.filter(function (o) { return o.ok; }).length === 0;
      });
    });
    var bulkZip = $('img-compress-bulk-zip');
    if (bulkZip) bulkZip.addEventListener('click', function () {
      var ok = bulkOut.filter(function (o) { return o.ok && o.blob; });
      if (!ok.length) return;
      zipBlobs(ok).then(function (blob) {
        saveBulkAndDownload(app, 'img_compress', blob, 'compressed-bulk-' + new Date().toISOString().slice(0, 10) + '.zip', ok.length);
      }).catch(function () {});
    });
  })();

  /* ============================ CONVERT =============================== */
  (function convertPage() {
    var app = $('img-convert-app');
    if (!app) return;
    var maxImageMb = parseInt(app.dataset.maxImageMb || '10', 10);
    var maxBulk = parseInt(app.dataset.maxBulk || '50', 10);
    var file = null, loaded = null, result = null;
    var fileInput = $('img-convert-file');
    var formatSel = $('img-convert-format');
    var qualityInput = $('img-convert-quality');

    function mime() {
      var f = formatSel.value;
      return f === 'png' ? 'image/png' : (f === 'webp' ? 'image/webp' : 'image/jpeg');
    }
    function ext() { return formatSel.value; }

    function convertOne(img) {
      var canvas = document.createElement('canvas');
      canvas.width = img.naturalWidth; canvas.height = img.naturalHeight;
      var ctx = canvas.getContext('2d');
      ctx.fillStyle = '#ffffff';
      ctx.fillRect(0, 0, canvas.width, canvas.height);
      ctx.drawImage(img, 0, 0);
      return canvasToBlob(canvas, mime(), parseInt(qualityInput.value || '88', 10) / 100)
        .then(function (blob) { return { blob: blob, canvas: canvas, width: canvas.width, height: canvas.height }; });
    }

    if (fileInput) fileInput.addEventListener('change', function () {
      file = fileInput.files[0];
      if (!file || file.size > maxImageMb * 1024 * 1024) { alert(S.tooBig); return; }
      loadImage(file).then(function (res) {
        loaded = res;
        $('img-convert-orig').textContent = S.original + ': ' + res.img.naturalWidth + ' × ' + res.img.naturalHeight + ' · ' + kb(file.size) + ' · ' + extOf(file.name);
        $('img-convert-run').disabled = false;
        $('img-convert-server').disabled = false;
      });
    });
    if (qualityInput) qualityInput.addEventListener('input', function () {
      $('img-convert-quality-val').textContent = qualityInput.value;
    });
    var runBtn = $('img-convert-run');
    if (runBtn) runBtn.addEventListener('click', function () {
      if (!loaded) { alert(S.pickFirst); return; }
      convertOne(loaded.img).then(function (r) {
        result = r;
        var out = $('img-convert-canvas');
        out.width = r.width; out.height = r.height;
        out.getContext('2d').drawImage(r.canvas, 0, 0);
        $('img-convert-result').classList.remove('hidden');
        $('img-convert-meta').textContent = r.width + ' × ' + r.height + ' · ' + kb(r.blob.size) + ' · ' + ext().toUpperCase();
        $('img-convert-download').disabled = false;
      });
    });
    var dl = $('img-convert-download');
    if (dl) dl.addEventListener('click', function () {
      if (!result) return;
      var name = file.name.replace(/\.[^.]+$/, '') + '.' + ext();
      saveAndDownload(app, 'img_convert', result.blob, name, { format: ext(), quality: qualityInput.value });
    });
    var srv = $('img-convert-server');
    if (srv) srv.addEventListener('click', function () {
      if (!file) { alert(S.pickFirst); return; }
      serverProcess(app, file, { format: ext(), quality: qualityInput.value })
        .then(function (blob) { downloadBlob(blob, file.name.replace(/\.[^.]+$/, '') + '.' + ext()); })
        .catch(function (e) { alert(e.message); });
    });

    /* bulk */
    var bulkInput = $('img-convert-bulk-files');
    var bulkFiles = [];
    if (bulkInput) bulkInput.addEventListener('change', function () {
      bulkFiles = Array.prototype.slice.call(bulkInput.files || []);
      $('img-convert-bulk-run').disabled = bulkFiles.length === 0;
      if (bulkFiles.length > maxBulk) alert(S.tooMany);
    });
    var bulkOut = [];
    var bulkRun = $('img-convert-bulk-run');
    if (bulkRun) bulkRun.addEventListener('click', function () {
      var files = bulkFiles.slice(0, maxBulk);
      bulkOut = [];
      var rows = $('img-convert-bulk-rows');
      rows.innerHTML = '';
      $('img-convert-bulk-status').textContent = S.processing;
      var chain = Promise.resolve();
      files.forEach(function (f) {
        chain = chain.then(function () {
          return loadImage(f).then(function (res) {
            return convertOne(res.img).then(function (r) {
              var name = f.name.replace(/\.[^.]+$/, '') + '.' + ext();
              bulkOut.push({ name: name, blob: r.blob, ok: !!r.blob });
              var li = document.createElement('li');
              li.textContent = name + ' — ' + (r.blob ? kb(r.blob.size) : S.fail);
              rows.appendChild(li);
              URL.revokeObjectURL(res.url);
            });
          }).catch(function () {
            var li = document.createElement('li');
            li.textContent = f.name + ' — ' + S.fail;
            rows.appendChild(li);
          });
        });
      });
      chain.then(function () {
        $('img-convert-bulk-status').textContent = S.done;
        $('img-convert-bulk-zip').disabled = bulkOut.filter(function (o) { return o.ok; }).length === 0;
      });
    });
    var bulkZip = $('img-convert-bulk-zip');
    if (bulkZip) bulkZip.addEventListener('click', function () {
      var ok = bulkOut.filter(function (o) { return o.ok && o.blob; });
      if (!ok.length) return;
      zipBlobs(ok).then(function (blob) {
        saveBulkAndDownload(app, 'img_convert', blob, 'converted-bulk-' + new Date().toISOString().slice(0, 10) + '.zip', ok.length);
      }).catch(function () {});
    });
  })();

  /* ============================ TO PDF ================================ */
  (function toPdfPage() {
    var app = $('img-to-pdf-app');
    if (!app) return;
    var maxImageMb = parseInt(app.dataset.maxImageMb || '10', 10);
    var files = [];
    var layout = 'single';
    var listEl = $('img-to-pdf-list');
    var fileInput = $('img-to-pdf-files');

    function renderList() {
      listEl.innerHTML = '';
      files.forEach(function (f, idx) {
        var li = document.createElement('li');
        li.className = 'card flex items-center gap-2 p-2';
        var label = document.createElement('span');
        label.className = 'flex-1';
        label.textContent = (idx + 1) + '. ' + f.name;
        var up = document.createElement('button');
        up.type = 'button'; up.className = 'btn-ghost'; up.textContent = '↑';
        up.setAttribute('aria-label', 'Move up');
        up.disabled = idx === 0;
        up.addEventListener('click', function () {
          var tmp = files[idx - 1]; files[idx - 1] = files[idx]; files[idx] = tmp;
          renderList();
        });
        var down = document.createElement('button');
        down.type = 'button'; down.className = 'btn-ghost'; down.textContent = '↓';
        down.setAttribute('aria-label', 'Move down');
        down.disabled = idx === files.length - 1;
        down.addEventListener('click', function () {
          var tmp = files[idx + 1]; files[idx + 1] = files[idx]; files[idx] = tmp;
          renderList();
        });
        var rm = document.createElement('button');
        rm.type = 'button'; rm.className = 'btn-ghost'; rm.textContent = '✕';
        rm.setAttribute('aria-label', 'Remove');
        rm.addEventListener('click', function () { files.splice(idx, 1); renderList(); });
        li.appendChild(label); li.appendChild(up); li.appendChild(down); li.appendChild(rm);
        listEl.appendChild(li);
      });
      $('img-to-pdf-build').disabled = files.length === 0;
    }

    if (fileInput) fileInput.addEventListener('change', function () {
      Array.prototype.forEach.call(fileInput.files || [], function (f) {
        if (f.size <= maxImageMb * 1024 * 1024) files.push(f);
      });
      renderList();
    });
    document.querySelectorAll('.img-pdf-layout').forEach(function (btn) {
      btn.addEventListener('click', function () {
        layout = btn.dataset.layout;
        document.querySelectorAll('.img-pdf-layout').forEach(function (b) {
          b.classList.toggle('img-pdf-layout-active', b === btn);
          b.setAttribute('aria-checked', b === btn ? 'true' : 'false');
        });
      });
    });
    var buildBtn = $('img-to-pdf-build');
    if (buildBtn) buildBtn.addEventListener('click', function () {
      if (!files.length) return;
      var status = $('img-to-pdf-status');
      status.textContent = S.processing;
      buildBtn.disabled = true;
      var fd = new FormData();
      fd.append('_csrf', app.dataset.csrf || '');
      fd.append('layout', layout);
      files.forEach(function (f) { fd.append('images[]', f); });
      var picker = $('customer-picker');
      if (picker && picker.value) fd.append('customer_id', picker.value);
      fetch(app.dataset.buildUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
        .then(function (r) {
          if (!r.ok) return r.json().then(function (j) { throw new Error(j.error || S.failed); });
          return r.blob();
        })
        .then(function (blob) {
          downloadBlob(blob, 'images-' + new Date().toISOString().slice(0, 10) + '.pdf');
          status.textContent = S.done;
        })
        .catch(function (e) { status.textContent = e.message; })
        .finally(function () { buildBtn.disabled = files.length === 0; });
    });
  })();
})();

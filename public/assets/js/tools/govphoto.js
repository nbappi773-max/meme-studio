/* Meme Studio — Gov photo & signature (M4, FR-TOOL-10/11/12).
 * Cropper.js for the guided crop (square for photo, wide for signature);
 * if Cropper fails to load, a centre-crop on canvas is used instead and the
 * page says so. KB target is met in the browser by binary-searching the
 * JPEG quality; the server re-validates exact pixels + KB before saving.
 * Bulk: the same size + KB rules for every file, per-file pass/fail list,
 * one ZIP (one trial use). No eval. Works offline once loaded except the
 * CDN libraries themselves.
 */
'use strict';

(function () {
  if (typeof document === 'undefined') return;
  var BN = document.documentElement.lang !== 'en';
  var S = {
    pickFirst: BN ? 'আগে একটি ছবি বেছে নিন।' : 'Choose a photo first.',
    tooBig: BN ? 'ফাইলটি খুব বড়।' : 'File is too large.',
    cropFirst: BN ? 'আগে ক্রপ করুন।' : 'Crop the image first.',
    kbImpossible: BN ? 'এই KB সীমা মানা যাচ্ছে না — ছবিটি নষ্ট হয়ে যাবে। সীমা বাড়ান।' : 'This KB limit cannot be met without ruining the image. Raise the limit.',
    saved: BN ? 'সংরক্ষিত হয়েছে।' : 'Saved.',
    failed: BN ? 'ব্যর্থ হয়েছে। আবার চেষ্টা করুন।' : 'Failed. Please try again.',
    processing: BN ? 'প্রসেস হচ্ছে…' : 'Processing…',
    done: BN ? 'শেষ।' : 'Done.',
    pass: BN ? 'পাস' : 'Pass',
    fail: BN ? 'ফেল' : 'Fail',
    noCropper: BN ? 'ক্রপ লাইব্রেরি লোড হয়নি — মাঝখান থেকে ক্রপ করা হয়েছে।' : 'Crop library did not load — centre crop was used instead.',
    noJszip: BN ? 'ZIP লাইব্রেরি লোড হয়নি — ফাইলগুলো আলাদাভাবে ডাউনলোড করুন।' : 'ZIP library did not load — download the files one by one.',
    tooMany: BN ? 'এক ব্যাচে অনেক বেশি ফাইল।' : 'Too many files in one batch.',
    kb: BN ? 'KB' : 'KB',
    px: BN ? 'পিক্সেল' : 'px'
  };

  function $(id) { return document.getElementById(id); }
  function kb(bytes) { return (bytes / 1024).toFixed(1) + ' ' + S.kb; }

  var app = $('govphoto-app');
  if (!app) return;
  var csrf = app.dataset.csrf || '';
  var photoW = parseInt(app.dataset.photoW || '300', 10);
  var photoH = parseInt(app.dataset.photoH || '300', 10);
  var sigW = parseInt(app.dataset.sigW || '300', 10);
  var sigH = parseInt(app.dataset.sigH || '80', 10);
  var maxImageMb = parseInt(app.dataset.maxImageMb || '10', 10);
  var maxBulk = parseInt(app.dataset.maxBulk || '50', 10);
  var saveUrl = app.dataset.saveUrl || '';
  var saveBulkUrl = app.dataset.saveBulkUrl || '';
  var processUrl = app.dataset.processUrl || '';

  var kind = 'photo';
  var cropper = null;
  var currentImage = null;   /* HTMLImageElement of the loaded photo */
  var currentFile = null;
  var resultBlob = null;
  var resultMeta = null;
  var customerPicker = $('customer-picker');

  function dims() { return kind === 'signature' ? { w: sigW, h: sigH } : { w: photoW, h: photoH }; }
  function targetKb() {
    var sel = $('govphoto-kb');
    if (sel && sel.value === 'custom') {
      var custom = $('govphoto-kb-custom');
      return Math.max(10, parseInt((custom && custom.value) || '100', 10));
    }
    return Math.max(10, parseInt((sel && sel.value) || '100', 10));
  }

  /* ---- signature clean-up: near-white pixels become pure white ---- */
  function cleanSignature(canvas) {
    var ctx = canvas.getContext('2d');
    var img = ctx.getImageData(0, 0, canvas.width, canvas.height);
    var d = img.data;
    for (var i = 0; i < d.length; i += 4) {
      if (d[i] >= 225 && d[i + 1] >= 225 && d[i + 2] >= 225) {
        d[i] = 255; d[i + 1] = 255; d[i + 2] = 255;
      } else {
        var g = Math.max(0, Math.min(255, Math.round((0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2] - 20) * 1.15)));
        d[i] = g; d[i + 1] = g; d[i + 2] = g;
      }
    }
    ctx.putImageData(img, 0, 0);
  }

  function canvasToBlob(canvas, quality) {
    return new Promise(function (resolve) {
      canvas.toBlob(function (b) { resolve(b); }, 'image/jpeg', quality);
    });
  }

  /* Binary-search JPEG quality until the blob fits the KB target. */
  function fitKb(canvas, targetBytes) {
    var lo = 0.30, hi = 0.92, best = null;
    function step() {
      if (lo > hi) return Promise.resolve(best);
      var mid = (lo + hi) / 2;
      return canvasToBlob(canvas, mid).then(function (blob) {
        if (!blob) return Promise.resolve(best);
        if (blob.size <= targetBytes) { best = { blob: blob, quality: mid }; lo = mid + 0.01; }
        else { hi = mid - 0.01; }
        return step();
      });
    }
    return step().then(function (found) {
      if (found) return found;
      return canvasToBlob(canvas, 0.30).then(function (blob) { return { blob: blob, quality: 0.30 }; });
    });
  }

  function drawCroppedToCanvas() {
    var d = dims();
    var canvas = document.createElement('canvas');
    canvas.width = d.w; canvas.height = d.h;
    var ctx = canvas.getContext('2d');
    ctx.fillStyle = '#ffffff';
    ctx.fillRect(0, 0, d.w, d.h);
    if (cropper) {
      var cropped = cropper.getCroppedCanvas({ width: d.w, height: d.h, fillColor: '#ffffff' });
      if (cropped) { ctx.drawImage(cropped, 0, 0); }
    } else if (currentImage) {
      /* Centre-crop fallback when Cropper.js did not load. */
      var iw = currentImage.naturalWidth, ih = currentImage.naturalHeight;
      var ratio = d.w / d.h, ir = iw / ih;
      var sw, sh, sx, sy;
      if (ir > ratio) { sh = ih; sw = ih * ratio; sx = (iw - sw) / 2; sy = 0; }
      else { sw = iw; sh = iw / ratio; sx = 0; sy = (ih - sh) / 2; }
      ctx.drawImage(currentImage, sx, sy, sw, sh, 0, 0, d.w, d.h);
    }
    if (kind === 'signature') cleanSignature(canvas);
    return canvas;
  }

  function showResult(canvas, fit) {
    var d = dims();
    var out = $('govphoto-canvas');
    var outCtx = out.getContext('2d');
    out.width = d.w; out.height = d.h;
    outCtx.drawImage(canvas, 0, 0);
    $('govphoto-result').classList.remove('hidden');
    $('govphoto-meta').textContent = d.w + ' × ' + d.h + ' ' + S.px + ' · ' + kb(fit.blob.size);
    var warn = $('govphoto-warn');
    if (fit.blob.size > targetKb() * 1024) {
      warn.textContent = S.kbImpossible + ' (' + kb(fit.blob.size) + ')';
      warn.classList.remove('hidden');
    } else {
      warn.classList.add('hidden');
    }
    resultBlob = fit.blob;
    resultMeta = { width: d.w, height: d.h, bytes: fit.blob.size, met: fit.blob.size <= targetKb() * 1024 };
    $('govphoto-download').disabled = !resultMeta.met;
  }

  function loadImageFile(file) {
    if (!file || file.size > maxImageMb * 1024 * 1024) {
      alert(S.tooBig);
      return;
    }
    currentFile = file;
    var url = URL.createObjectURL(file);
    var img = $('govphoto-img');
    img.style.display = 'block';
    $('govphoto-nophoto').style.display = 'none';
    img.onload = function () {
      currentImage = img;
      if (cropper) { cropper.destroy(); cropper = null; }
      var d = dims();
      if (window.Cropper) {
        cropper = new Cropper(img, {
          aspectRatio: d.w / d.h,
          viewMode: 1,
          autoCropArea: 0.9,
          background: false,
          guides: true
        });
      } else {
        $('govphoto-warn') && ($('govphoto-warn').textContent = S.noCropper, $('govphoto-warn').classList.remove('hidden'));
      }
      $('govphoto-apply').disabled = false;
      $('govphoto-server').disabled = false;
    };
    img.src = url;
  }

  /* ---- single ---- */
  var fileInput = $('govphoto-file');
  if (fileInput) fileInput.addEventListener('change', function () { loadImageFile(fileInput.files[0]); });

  document.querySelectorAll('.govphoto-kind').forEach(function (btn) {
    btn.addEventListener('click', function () {
      kind = btn.dataset.kind;
      document.querySelectorAll('.govphoto-kind').forEach(function (b) {
        b.classList.toggle('govphoto-kind-active', b === btn);
        b.setAttribute('aria-checked', b === btn ? 'true' : 'false');
      });
      resultBlob = null;
      $('govphoto-download').disabled = true;
      if (currentImage) loadImageFile(currentFile);
    });
  });

  var kbSel = $('govphoto-kb');
  if (kbSel) kbSel.addEventListener('change', function () {
    var custom = $('govphoto-kb-custom');
    if (custom) custom.style.display = kbSel.value === 'custom' ? '' : 'none';
  });

  var applyBtn = $('govphoto-apply');
  var applyLabel = applyBtn ? applyBtn.innerHTML : '';
  if (applyBtn) applyBtn.addEventListener('click', function () {
    if (!currentImage) { alert(S.pickFirst); return; }
    applyBtn.disabled = true;
    applyBtn.textContent = S.processing;
    var canvas = drawCroppedToCanvas();
    fitKb(canvas, targetKb() * 1024).then(function (fit) {
      showResult(canvas, fit);
      applyBtn.disabled = false;
      applyBtn.innerHTML = applyLabel;
    });
  });

  function postForm(url, formData) {
    return fetch(url, { method: 'POST', body: formData, credentials: 'same-origin' })
      .then(function (r) { return r.json().catch(function () { return { ok: false, error: S.failed }; }); });
  }

  var downloadBtn = $('govphoto-download');
  if (downloadBtn) downloadBtn.addEventListener('click', function () {
    if (!resultBlob || !resultMeta || !resultMeta.met) { alert(S.cropFirst); return; }
    var d = dims();
    var name = (kind === 'signature' ? 'signature-' : 'photo-') + d.w + 'x' + d.h + '.jpg';
    /* Save to the customer workspace first (counts one use), then download. */
    var fd = new FormData();
    fd.append('_csrf', csrf);
    fd.append('kind', kind);
    fd.append('target_kb', String(targetKb()));
    fd.append('output_file', resultBlob, name);
    if (customerPicker && customerPicker.value) fd.append('customer_id', customerPicker.value);
    postForm(saveUrl, fd).then(function (res) {
      if (!res.ok) { alert(res.error || S.failed); return; }
      var a = document.createElement('a');
      a.href = URL.createObjectURL(resultBlob);
      a.download = name;
      a.click();
      setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      var remaining = document.querySelector('[data-uses-remaining]');
      if (remaining && typeof res.remaining === 'number') remaining.textContent = res.remaining;
      alert(S.saved);
    });
  });

  /* Server fallback: upload the original, the server crops to exact size. */
  var serverBtn = $('govphoto-server');
  if (serverBtn) serverBtn.addEventListener('click', function () {
    if (!currentFile) { alert(S.pickFirst); return; }
    var fd = new FormData();
    fd.append('_csrf', csrf);
    fd.append('kind', kind);
    fd.append('target_kb', String(targetKb()));
    fd.append('photo', currentFile);
    if (customerPicker && customerPicker.value) fd.append('customer_id', customerPicker.value);
    serverBtn.disabled = true;
    fetch(processUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        if (!r.ok) return r.json().then(function (j) { throw new Error(j.error || S.failed); });
        return r.blob();
      })
      .then(function (blob) {
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        var d = dims();
        a.download = (kind === 'signature' ? 'signature-' : 'photo-') + d.w + 'x' + d.h + '.jpg';
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      })
      .catch(function (e) { alert(e.message); })
      .finally(function () { serverBtn.disabled = false; });
  });

  /* ---- bulk ---- */
  var bulkInput = $('govphoto-bulk-files');
  var bulkFiles = [];
  var bulkResults = [];
  if (bulkInput) bulkInput.addEventListener('change', function () {
    bulkFiles = Array.prototype.slice.call(bulkInput.files || []);
    $('govphoto-bulk-run').disabled = bulkFiles.length === 0;
    if (bulkFiles.length > maxBulk) alert(S.tooMany);
  });

  function processOneBulk(file) {
    return new Promise(function (resolve) {
      var img = new Image();
      var url = URL.createObjectURL(file);
      img.onload = function () {
        var d = dims();
        var canvas = document.createElement('canvas');
        canvas.width = d.w; canvas.height = d.h;
        var ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, d.w, d.h);
        var iw = img.naturalWidth, ih = img.naturalHeight;
        var ratio = d.w / d.h, ir = iw / ih;
        var sw, sh, sx, sy;
        if (ir > ratio) { sh = ih; sw = ih * ratio; sx = (iw - sw) / 2; sy = 0; }
        else { sw = iw; sh = iw / ratio; sx = 0; sy = (ih - sh) / 2; }
        ctx.drawImage(img, sx, sy, sw, sh, 0, 0, d.w, d.h);
        if (kind === 'signature') cleanSignature(canvas);
        URL.revokeObjectURL(url);
        fitKb(canvas, targetKb() * 1024).then(function (fit) {
          resolve({
            name: file.name.replace(/\.[^.]+$/, '') + '-' + d.w + 'x' + d.h + '.jpg',
            blob: fit.blob, width: d.w, height: d.h,
            met: fit.blob.size <= targetKb() * 1024
          });
        });
      };
      img.onerror = function () { URL.revokeObjectURL(url); resolve({ name: file.name, blob: null, met: false, error: true }); };
      img.src = url;
    });
  }

  function renderBulkRows() {
    var tbody = $('govphoto-bulk-rows');
    var table = $('govphoto-bulk-table');
    if (!tbody || !table) return;
    table.hidden = bulkResults.length === 0;
    tbody.innerHTML = '';
    bulkResults.forEach(function (r) {
      var tr = document.createElement('tr');
      var status = r.error ? S.fail : (r.met ? S.pass : S.fail);
      tr.innerHTML = '<td></td><td>' + r.width + '×' + r.height + '</td><td>' + (r.blob ? kb(r.blob.size) : '—') + '</td><td>' + status + '</td>';
      tr.firstChild.textContent = r.name;
      tbody.appendChild(tr);
    });
  }

  var bulkRun = $('govphoto-bulk-run');
  if (bulkRun) bulkRun.addEventListener('click', function () {
    var files = bulkFiles.slice(0, maxBulk);
    bulkResults = [];
    renderBulkRows();
    $('govphoto-bulk-status').textContent = S.processing;
    bulkRun.disabled = true;
    var chain = Promise.resolve();
    files.forEach(function (f) {
      chain = chain.then(function () {
        return processOneBulk(f).then(function (r) {
          bulkResults.push(r);
          renderBulkRows();
          $('govphoto-bulk-status').textContent = bulkResults.length + ' / ' + files.length;
        });
      });
    });
    chain.then(function () {
      bulkRun.disabled = false;
      var ok = bulkResults.filter(function (r) { return r.met; });
      $('govphoto-bulk-zip').disabled = ok.length === 0;
      $('govphoto-bulk-status').textContent = S.done + ' ' + ok.length + '/' + bulkResults.length;
    });
  });

  var bulkZip = $('govphoto-bulk-zip');
  if (bulkZip) bulkZip.addEventListener('click', function () {
    if (typeof JSZip === 'undefined') { alert(S.noJszip); return; }
    var ok = bulkResults.filter(function (r) { return r.met && r.blob; });
    if (ok.length === 0) return;
    var zip = new JSZip();
    ok.forEach(function (r) { zip.file(r.name, r.blob); });
    zip.generateAsync({ type: 'blob' }).then(function (blob) {
      var fd = new FormData();
      fd.append('_csrf', csrf);
      fd.append('file_count', String(ok.length));
      fd.append('output_file', blob, 'gov-photos.zip');
      if (customerPicker && customerPicker.value) fd.append('customer_id', customerPicker.value);
      return postForm(saveBulkUrl, fd).then(function (res) {
        if (!res.ok) { alert(res.error || S.failed); return; }
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'gov-photos-' + new Date().toISOString().slice(0, 10) + '.zip';
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
      });
    });
  });

})();

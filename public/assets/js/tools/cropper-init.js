/* Meme Studio — cropper-init.js (M3). Shared Cropper.js + save helper for
 * the image-layout tools (passport, idcard, a4doc, cv photo).
 * Cropper.js loads from CDN; when it fails, cropping is skipped gracefully
 * (the whole photo is used) and a warning is shown — the tool never dies
 * silently. No emoji; plain text status only.
 */
(function () {
  'use strict';

  window.MemeTools = window.MemeTools || {};

  function csrfToken() {
    if (window.memeStudio && typeof window.memeStudio.csrfToken === 'function') {
      return window.memeStudio.csrfToken();
    }
    var meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') : '';
  }

  function customerId() {
    var picker = document.getElementById('customer-picker');
    return picker ? picker.value : '';
  }

  function showCdnWarning() {
    document.querySelectorAll('[data-cdn-warning]').forEach(function (el) {
      el.hidden = false;
    });
  }

  /* Create a Cropper on imgEl locked to aspectRatio (w/h). Returns the
   * Cropper instance, or null when Cropper.js did not load (graceful). */
  function initCropper(imgEl, aspectRatio) {
    if (typeof Cropper === 'undefined') {
      showCdnWarning();
      return null;
    }
    return new Cropper(imgEl, {
      aspectRatio: aspectRatio,
      viewMode: 1,
      dragMode: 'move',
      autoCropArea: 0.9,
      responsive: true,
      background: false,
      guides: true,
      center: true,
      highlight: true,
      cropBoxMovable: true,
      cropBoxResizable: true,
      toggleDragModeOnDblclick: false
    });
  }

  /* Cropped canvas from a Cropper (or the whole image when no Cropper).
   * brightness/contrast are percentages (100 = unchanged), applied with
   * the canvas 2D filter so the preview and the export match. */
  function croppedCanvas(cropper, imgEl, outW, outH, brightness, contrast) {
    var src;
    if (cropper) {
      src = cropper.getCroppedCanvas({ width: outW, height: outH, imageSmoothingQuality: 'high' });
    } else {
      src = document.createElement('canvas');
      src.width = outW;
      src.height = outH;
      var sctx = src.getContext('2d');
      sctx.drawImage(imgEl, 0, 0, outW, outH);
    }
    if (!src) return null;
    var out = document.createElement('canvas');
    out.width = outW;
    out.height = outH;
    var ctx = out.getContext('2d');
    ctx.filter = 'brightness(' + (brightness || 100) + '%) contrast(' + (contrast || 100) + '%)';
    ctx.drawImage(src, 0, 0);
    ctx.filter = 'none';
    return out;
  }

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
  }

  /* Replace {{key}} tokens in a template string with escaped values.
   * Keys listed in rawKeys are inserted unescaped (caller-owned HTML such
   * as the CV photo <img>); everything else is escaped. */
  function renderTokens(html, data, rawKeys) {
    var raw = rawKeys || [];
    return String(html || '').replace(/\{\{\s*([a-zA-Z0-9_.\-]+)\s*\}\}/g, function (m, key) {
      var value = data[key];
      if (value === undefined || value === null) return '';
      if (raw.indexOf(key) !== -1) return String(value);
      if (Array.isArray(value)) return escapeHtml(value.join(', '));
      return escapeHtml(String(value));
    });
  }

  /* Save one finished PDF to the server (counts exactly ONE use) and, on
   * success, trigger the browser download of the same bytes. The caller
   * disables its export button while this runs, so one click = one save.
   * Returns a Promise<boolean>. On failure the counter was NOT incremented
   * (the server only records after a successful store). */
  function savePdf(pdfBlob, saveUrl, extraFields, statusEl) {
    var form = new FormData();
    form.append('_csrf', csrfToken());
    form.append('customer_id', customerId());
    form.append('output_file', pdfBlob, 'output.pdf');
    Object.keys(extraFields || {}).forEach(function (key) {
      form.append(key, extraFields[key]);
    });
    return fetch(saveUrl, { method: 'POST', body: form, credentials: 'same-origin' })
      .then(function (resp) { return resp.json().then(function (json) { return { status: resp.status, json: json }; }); })
      .then(function (result) {
        if (!result.json.ok) {
          if (statusEl) statusEl.textContent = result.json.error || 'Save failed.';
          return false;
        }
        if (statusEl) {
          statusEl.textContent = 'Saved.';
        }
        var url = URL.createObjectURL(pdfBlob);
        var a = document.createElement('a');
        a.href = url;
        a.download = 'output.pdf';
        document.body.appendChild(a);
        a.click();
        a.remove();
        setTimeout(function () { URL.revokeObjectURL(url); }, 5000);
        var remainingEl = document.querySelector('[data-uses-remaining]');
        if (remainingEl && typeof result.json.remaining === 'number') {
          remainingEl.textContent = remainingEl.textContent.replace(/\d+/, String(result.json.remaining));
        }
        return true;
      })
      .catch(function () {
        if (statusEl) statusEl.textContent = 'Could not reach the server. The file was not saved and no use was counted.';
        return false;
      });
  }

  function jsPdfAvailable() {
    return typeof window.jspdf !== 'undefined' && window.jspdf.jsPDF;
  }

  window.MemeTools.csrfToken = csrfToken;
  window.MemeTools.customerId = customerId;
  window.MemeTools.showCdnWarning = showCdnWarning;
  window.MemeTools.initCropper = initCropper;
  window.MemeTools.croppedCanvas = croppedCanvas;
  window.MemeTools.escapeHtml = escapeHtml;
  window.MemeTools.renderTokens = renderTokens;
  window.MemeTools.savePdf = savePdf;
  window.MemeTools.jsPdfAvailable = jsPdfAvailable;
})();

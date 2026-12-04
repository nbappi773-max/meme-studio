/* Meme Studio — PDF tools (M4, FR-TOOL-15/16). Seven tabs on one page.
 * Every tool inspects the PDF first (page count + size) before processing.
 * Downloads come back as file blobs; JSON answers mean a fallback or a
 * clear error (scanned PDF, limit exceeded, no server renderer).
 * PDF-to-image browser fallback: when the server has no Ghostscript or
 * Poppler, PDF.js renders each page to canvas and the images are zipped
 * (labelled in the UI as the browser render, not a server render).
 */
'use strict';

(function () {
  if (typeof document === 'undefined') return;
  var BN = document.documentElement.lang !== 'en';
  var S = {
    pickFirst: BN ? 'আগে একটি PDF বেছে নিন।' : 'Choose a PDF first.',
    pickTwo: BN ? 'কমপক্ষে দুটি PDF বেছে নিন।' : 'Choose at least two PDFs.',
    failed: BN ? 'ব্যর্থ হয়েছে। আবার চেষ্টা করুন।' : 'Failed. Please try again.',
    processing: BN ? 'প্রসেস হচ্ছে…' : 'Processing…',
    done: BN ? 'শেষ।' : 'Done.',
    pages: BN ? 'পেজ' : 'pages',
    size: BN ? 'সাইজ' : 'Size',
    resaveNote: BN ? 'সার্ভারে Ghostscript নেই, তাই ফাইলটি শুধু নতুন করে সাজানো হয়েছে — সাইজ খুব একটা কমবে না।' : 'No Ghostscript on the server, so the file was only re-saved — expect little shrinkage.',
    browserRender: BN ? 'সার্ভারে রেন্ডারার নেই — ব্রাউজারে PDF.js দিয়ে পেজগুলো ছবি করা হচ্ছে।' : 'No server renderer — rendering pages in the browser with PDF.js.',
    scanned: BN ? 'এটি স্ক্যান করা PDF — এতে লেখার লেয়ার নেই। OCR টুল ব্যবহার করুন।' : 'This is a scanned PDF with no text layer. Use the OCR tool.',
    saved: BN ? 'সংরক্ষিত হয়েছে।' : 'Saved.',
    beforeAfter: BN ? 'আগে' : 'Before',
    after: BN ? 'পরে' : 'After',
    outputSize: BN ? 'আউটপুট সাইজ' : 'Output size'
  };

  function $(id) { return document.getElementById(id); }
  function kb(bytes) {
    if (bytes >= 1048576) return (bytes / 1048576).toFixed(2) + ' MB';
    return (bytes / 1024).toFixed(1) + ' KB';
  }

  var app = $('pdf-tools-app');
  if (!app) return;
  var csrf = app.dataset.csrf || '';
  var inspectUrl = app.dataset.inspectUrl || '';
  var ocrUrl = app.dataset.ocrUrl || '';

  function panelEl(key) { return document.querySelector('[data-panel="' + key + '"]'); }
  function inspectEl(key) { var p = panelEl(key); return p ? p.querySelector('.pdf-inspect') : null; }
  function statusEl(key) { var p = panelEl(key); return p ? p.querySelector('.pdf-status') : null; }
  function progressEl(key) { var p = panelEl(key); return p ? p.querySelector('.pdf-progress') : null; }
  function progressBar(key) { var p = panelEl(key); return p ? p.querySelector('.pdf-progress-bar') : null; }
  function customerId() { var p = $('customer-picker'); return p && p.value ? p.value : ''; }

  function setProgress(key, pct) {
    var wrap = progressEl(key), bar = progressBar(key);
    if (!wrap || !bar) return;
    wrap.classList.toggle('hidden', pct === null);
    if (pct !== null) bar.style.width = Math.max(0, Math.min(100, pct)) + '%';
  }

  /* ---- tabs ---- */
  document.querySelectorAll('.pdf-tab').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var key = btn.dataset.tab;
      document.querySelectorAll('.pdf-tab').forEach(function (b) {
        b.classList.toggle('pdf-tab-active', b === btn);
        b.setAttribute('aria-selected', b === btn ? 'true' : 'false');
      });
      document.querySelectorAll('.pdf-panel').forEach(function (p) {
        p.classList.toggle('hidden', p.dataset.panel !== key);
      });
    });
  });

  /* ---- inspect one PDF ---- */
  function inspect(file, key) {
    var fd = new FormData();
    fd.append('_csrf', csrf);
    fd.append('pdf', file);
    return fetch(inspectUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) { return r.json(); })
      .then(function (res) {
        var el = inspectEl(key);
        if (!res.ok) { if (el) el.textContent = res.error || S.failed; return null; }
        if (el) {
          el.textContent = (res.pages !== null ? res.pages + ' ' + S.pages + ' · ' : '') + S.size + ': ' + res.size_human
            + (res.limit_error ? ' — ' + res.limit_error : '');
        }
        return res;
      })
      .catch(function () { return null; });
  }

  /* ---- generic file download from a POST ---- */
  function postForFile(url, fd, key, filename) {
    setProgress(key, 30);
    return fetch(url, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        var type = r.headers.get('content-type') || '';
        if (!r.ok || type.indexOf('application/json') !== -1) {
          return r.json().then(function (j) {
            var err = new Error(j.error || S.failed);
            err.json = j;
            throw err;
          });
        }
        setProgress(key, 80);
        var method = r.headers.get('X-PDF-Method');
        var before = r.headers.get('X-PDF-Before');
        var after = r.headers.get('X-PDF-After');
        return r.blob().then(function (blob) {
          return { blob: blob, method: method, before: before, after: after };
        });
      })
      .then(function (res) {
        setProgress(key, 100);
        var a = document.createElement('a');
        a.href = URL.createObjectURL(res.blob);
        a.download = filename;
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
        var st = statusEl(key);
        if (st) {
          var msg = S.done + ' — ' + S.outputSize + ': ' + kb(res.blob.size);
          if (res.method) {
            msg += ' · ' + (res.method === 'ghostscript' ? 'Ghostscript' : S.resaveNote);
            if (res.before && res.after) msg += ' (' + S.beforeAfter + ' ' + kb(parseInt(res.before, 10)) + ' → ' + S.after + ' ' + kb(parseInt(res.after, 10)) + ')';
          }
          st.textContent = msg;
        }
        setTimeout(function () { setProgress(key, null); }, 800);
        return res;
      })
      .catch(function (e) {
        setProgress(key, null);
        var st = statusEl(key);
        if (st) st.textContent = e.message;
        throw e;
      });
  }

  function baseForm() {
    var fd = new FormData();
    fd.append('_csrf', csrf);
    var cid = customerId();
    if (cid) fd.append('customer_id', cid);
    return fd;
  }

  /* ---- merge ---- */
  var mergeFiles = [];
  var mergeInput = $('pdf-merge-files');
  function renderMergeList() {
    var list = $('pdf-merge-list');
    if (!list) return;
    list.innerHTML = '';
    mergeFiles.forEach(function (f, idx) {
      var li = document.createElement('li');
      li.className = 'card flex items-center gap-2 p-2';
      var label = document.createElement('span');
      label.className = 'flex-1';
      label.textContent = (idx + 1) + '. ' + f.name + ' (' + kb(f.size) + ')';
      var up = document.createElement('button');
      up.type = 'button'; up.className = 'btn-ghost'; up.textContent = '↑'; up.disabled = idx === 0;
      up.addEventListener('click', function () { var t = mergeFiles[idx - 1]; mergeFiles[idx - 1] = mergeFiles[idx]; mergeFiles[idx] = t; renderMergeList(); });
      var down = document.createElement('button');
      down.type = 'button'; down.className = 'btn-ghost'; down.textContent = '↓'; down.disabled = idx === mergeFiles.length - 1;
      down.addEventListener('click', function () { var t = mergeFiles[idx + 1]; mergeFiles[idx + 1] = mergeFiles[idx]; mergeFiles[idx] = t; renderMergeList(); });
      var rm = document.createElement('button');
      rm.type = 'button'; rm.className = 'btn-ghost'; rm.textContent = '✕';
      rm.addEventListener('click', function () { mergeFiles.splice(idx, 1); renderMergeList(); });
      li.appendChild(label); li.appendChild(up); li.appendChild(down); li.appendChild(rm);
      list.appendChild(li);
    });
    var run = $('pdf-merge-run');
    if (run) run.disabled = mergeFiles.length < 2;
  }
  if (mergeInput) mergeInput.addEventListener('change', function () {
    mergeFiles = Array.prototype.slice.call(mergeInput.files || []);
    mergeFiles.forEach(function (f) { inspect(f, 'pdf_merge'); });
    renderMergeList();
  });
  var mergeRun = $('pdf-merge-run');
  if (mergeRun) mergeRun.addEventListener('click', function () {
    if (mergeFiles.length < 2) { alert(S.pickTwo); return; }
    var fd = baseForm();
    mergeFiles.forEach(function (f) { fd.append('pdfs[]', f); });
    fd.append('order', JSON.stringify(mergeFiles.map(function (_, i) { return i; })));
    postForFile(app.dataset.mergeUrl, fd, 'pdf_merge', 'merged-' + new Date().toISOString().slice(0, 10) + '.pdf').catch(function () {});
  });

  /* ---- single-file tools: split / reorder / compress / to-image / to-text / pagenum ---- */
  function wireSingle(inputId, runId, key, onFile) {
    var input = $(inputId);
    var run = $(runId);
    var file = null;
    if (input) input.addEventListener('change', function () {
      file = input.files[0] || null;
      if (!file) { if (run) run.disabled = true; return; }
      inspect(file, key).then(function (res) {
        if (run) run.disabled = !res || !!res.limit_error;
        if (res && onFile) onFile(file, res);
      });
    });
    return {
      file: function () { return file; },
      run: run
    };
  }

  /* split */
  var split = wireSingle('pdf-split-file', 'pdf-split-run', 'pdf_split');
  document.querySelectorAll('.pdf-split-mode').forEach(function (btn) {
    btn.addEventListener('click', function () {
      document.querySelectorAll('.pdf-split-mode').forEach(function (b) {
        b.classList.toggle('pdf-split-mode-active', b === btn);
        b.setAttribute('aria-checked', b === btn ? 'true' : 'false');
      });
      var ranges = $('pdf-split-ranges');
      if (ranges) ranges.classList.toggle('hidden', btn.dataset.mode !== 'range');
    });
  });
  var splitRun = $('pdf-split-run');
  if (splitRun) splitRun.addEventListener('click', function () {
    var file = split.file();
    if (!file) { alert(S.pickFirst); return; }
    var mode = 'pages';
    var ranges = [];
    var active = document.querySelector('.pdf-split-mode-active');
    if (active && active.dataset.mode === 'range') {
      mode = 'range';
      var text = ($('pdf-split-range-text') || {}).value || '';
      text.split(',').forEach(function (part) {
        var m = /(\d+)\s*-\s*(\d+)/.exec(part.trim());
        if (m) ranges.push([parseInt(m[1], 10), parseInt(m[2], 10)]);
      });
      if (!ranges.length) { alert(S.failed); return; }
    }
    var fd = baseForm();
    fd.append('pdf', file);
    fd.append('mode', mode);
    if (mode === 'range') fd.append('ranges', JSON.stringify(ranges));
    postForFile(app.dataset.splitUrl, fd, 'pdf_split', 'split-' + new Date().toISOString().slice(0, 10) + (mode === 'pages' || ranges.length > 1 ? '.zip' : '.pdf')).catch(function () {});
  });

  /* reorder */
  var reorderPages = [];
  var reorder = wireSingle('pdf-reorder-file', 'pdf-reorder-run', 'pdf_reorder', function (file, res) {
    var list = $('pdf-reorder-list');
    reorderPages = [];
    if (!list) return;
    var count = res.pages || 0;
    for (var p = 1; p <= count; p++) reorderPages.push(p);
    renderReorderList();
  });
  function renderReorderList() {
    var list = $('pdf-reorder-list');
    if (!list) return;
    list.innerHTML = '';
    reorderPages.forEach(function (p, idx) {
      var li = document.createElement('li');
      li.className = 'card flex items-center gap-2 p-2';
      var label = document.createElement('span');
      label.className = 'flex-1';
      label.textContent = 'Page ' + p;
      var up = document.createElement('button');
      up.type = 'button'; up.className = 'btn-ghost'; up.textContent = '↑'; up.disabled = idx === 0;
      up.addEventListener('click', function () {
        var t = reorderPages[idx - 1]; reorderPages[idx - 1] = reorderPages[idx]; reorderPages[idx] = t;
        renderReorderList();
      });
      var down = document.createElement('button');
      down.type = 'button'; down.className = 'btn-ghost'; down.textContent = '↓'; down.disabled = idx === reorderPages.length - 1;
      down.addEventListener('click', function () {
        var t = reorderPages[idx + 1]; reorderPages[idx + 1] = reorderPages[idx]; reorderPages[idx] = t;
        renderReorderList();
      });
      li.appendChild(label); li.appendChild(up); li.appendChild(down);
      list.appendChild(li);
    });
  }
  var reorderRun = $('pdf-reorder-run');
  if (reorderRun) reorderRun.addEventListener('click', function () {
    var file = reorder.file();
    if (!file) { alert(S.pickFirst); return; }
    var fd = baseForm();
    fd.append('pdf', file);
    fd.append('order', JSON.stringify(reorderPages));
    postForFile(app.dataset.reorderUrl, fd, 'pdf_reorder', 'reordered-' + new Date().toISOString().slice(0, 10) + '.pdf').catch(function () {});
  });

  /* compress */
  var compress = wireSingle('pdf-compress-file', 'pdf-compress-run', 'pdf_compress');
  var compressRun = $('pdf-compress-run');
  if (compressRun) compressRun.addEventListener('click', function () {
    var file = compress.file();
    if (!file) { alert(S.pickFirst); return; }
    var fd = baseForm();
    fd.append('pdf', file);
    fd.append('quality', ($('pdf-compress-quality') || {}).value || 'screen');
    postForFile(app.dataset.compressUrl, fd, 'pdf_compress', 'compressed-' + new Date().toISOString().slice(0, 10) + '.pdf').catch(function () {});
  });

  /* to-image (server, or PDF.js browser fallback) */
  var toImage = wireSingle('pdf-to-image-file', 'pdf-to-image-run', 'pdf_to_image');
  var toImageRun = $('pdf-to-image-run');
  if (toImageRun) toImageRun.addEventListener('click', function () {
    var file = toImage.file();
    if (!file) { alert(S.pickFirst); return; }
    var fd = baseForm();
    fd.append('pdf', file);
    fd.append('format', ($('pdf-to-image-format') || {}).value || 'jpg');
    fd.append('dpi', ($('pdf-to-image-dpi') || {}).value || '150');
    var st = statusEl('pdf_to_image');
    setProgress('pdf_to_image', 20);
    fetch(app.dataset.toImageUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        var type = r.headers.get('content-type') || '';
        if (type.indexOf('application/json') !== -1) return r.json().then(function (j) { return { json: j }; });
        if (!r.ok) return r.json().then(function (j) { throw new Error(j.error || S.failed); });
        return r.blob().then(function (blob) { return { blob: blob }; });
      })
      .then(function (res) {
        if (res.json) {
          if (res.json.fallback === 'browser') {
            if (st) st.textContent = S.browserRender;
            return renderWithPdfJs(file, res.json.pages || 0);
          }
          throw new Error(res.json.error || S.failed);
        }
        setProgress('pdf_to_image', 100);
        var a = document.createElement('a');
        a.href = URL.createObjectURL(res.blob);
        a.download = 'pdf-images-' + new Date().toISOString().slice(0, 10) + '.zip';
        a.click();
        setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
        if (st) st.textContent = S.done + ' — ' + S.outputSize + ': ' + kb(res.blob.size);
        setTimeout(function () { setProgress('pdf_to_image', null); }, 800);
      })
      .catch(function (e) { setProgress('pdf_to_image', null); if (st) st.textContent = e.message; });
  });

  function renderWithPdfJs(file, pages) {
    var st = statusEl('pdf_to_image');
    if (typeof pdfjsLib === 'undefined' && typeof window.pdfjsLib === 'undefined') {
      if (st) st.textContent = S.failed;
      return Promise.resolve();
    }
    var lib = window.pdfjsLib;
    if (lib && lib.GlobalWorkerOptions) {
      lib.GlobalWorkerOptions.workerSrc = 'https://cdn.jsdelivr.net/npm/pdfjs-dist@4.2.67/build/pdf.worker.min.js';
    }
    var format = ($('pdf-to-image-format') || {}).value || 'jpg';
    var dpi = parseInt(($('pdf-to-image-dpi') || {}).value || '150', 10);
    var scale = dpi / 72;
    return file.arrayBuffer().then(function (buf) {
      return lib.getDocument({ data: buf }).promise;
    }).then(function (pdf) {
      var total = pdf.numPages;
      var entries = [];
      var chain = Promise.resolve();
      for (var p = 1; p <= total; p++) {
        (function (pageNo) {
          chain = chain.then(function () {
            return pdf.getPage(pageNo).then(function (page) {
              var viewport = page.getViewport({ scale: scale });
              var canvas = document.createElement('canvas');
              canvas.width = Math.round(viewport.width);
              canvas.height = Math.round(viewport.height);
              var ctx = canvas.getContext('2d');
              ctx.fillStyle = '#ffffff';
              ctx.fillRect(0, 0, canvas.width, canvas.height);
              return page.render({ canvasContext: ctx, viewport: viewport }).promise.then(function () {
                return new Promise(function (resolve) {
                  canvas.toBlob(function (blob) {
                    entries.push({ name: 'page-' + pageNo + '.' + format, blob: blob });
                    if (st) st.textContent = pageNo + ' / ' + total;
                    setProgress('pdf_to_image', Math.round((pageNo / total) * 90));
                    resolve();
                  }, format === 'png' ? 'image/png' : 'image/jpeg', 0.9);
                });
              });
            });
          });
        })(p);
      }
      return chain.then(function () {
        if (typeof JSZip === 'undefined') { if (st) st.textContent = S.failed; return; }
        var zip = new JSZip();
        entries.forEach(function (e) { zip.file(e.name, e.blob); });
        return zip.generateAsync({ type: 'blob' }).then(function (blob) {
          var fd = new FormData();
          fd.append('_csrf', csrf);
          fd.append('file_count', String(entries.length));
          fd.append('output_file', blob, 'pdf-images.zip');
          var cid = customerId();
          if (cid) fd.append('customer_id', cid);
          return fetch(app.dataset.toImageUrl + '/save-bulk', { method: 'POST', body: fd, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (res) {
              if (!res.ok) throw new Error(res.error || S.failed);
              var a = document.createElement('a');
              a.href = URL.createObjectURL(blob);
              a.download = 'pdf-images-' + new Date().toISOString().slice(0, 10) + '.zip';
              a.click();
              setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
              if (st) st.textContent = S.done + ' — ' + entries.length + ' ' + S.pages;
              setProgress('pdf_to_image', null);
            });
        });
      });
    }).catch(function (e) {
      setProgress('pdf_to_image', null);
      if (st) st.textContent = e.message || S.failed;
    });
  }

  /* to-text */
  var toText = wireSingle('pdf-to-text-file', 'pdf-to-text-run', 'pdf_to_text');
  var toTextBlob = null;
  var toTextRun = $('pdf-to-text-run');
  if (toTextRun) toTextRun.addEventListener('click', function () {
    var file = toText.file();
    if (!file) { alert(S.pickFirst); return; }
    var fd = baseForm();
    fd.append('pdf', file);
    var st = statusEl('pdf_to_text');
    var out = $('pdf-to-text-out');
    setProgress('pdf_to_text', 30);
    fetch(app.dataset.toTextUrl, { method: 'POST', body: fd, credentials: 'same-origin' })
      .then(function (r) {
        var type = r.headers.get('content-type') || '';
        if (type.indexOf('application/json') !== -1) return r.json().then(function (j) { return { json: j }; });
        if (!r.ok) return r.json().then(function (j) { throw new Error(j.error || S.failed); });
        return r.blob().then(function (blob) { return { blob: blob }; });
      })
      .then(function (res) {
        setProgress('pdf_to_text', null);
        if (res.json) {
          if (res.json.scanned) {
            if (st) {
              st.innerHTML = '';
              st.appendChild(document.createTextNode(S.scanned + ' '));
              var a = document.createElement('a');
              a.href = ocrUrl;
              a.className = 'underline';
              a.textContent = 'OCR';
              st.appendChild(a);
            }
            return;
          }
          throw new Error(res.json.error || S.failed);
        }
        toTextBlob = res.blob;
        return res.blob.text().then(function (text) {
          if (out) out.value = text;
          if (st) st.textContent = S.done + ' — ' + kb(res.blob.size);
          var dl = $('pdf-to-text-download');
          if (dl) dl.disabled = false;
        });
      })
      .catch(function (e) { setProgress('pdf_to_text', null); if (st) st.textContent = e.message; });
  });
  var toTextCopy = $('pdf-to-text-copy');
  if (toTextCopy) toTextCopy.addEventListener('click', function () {
    var out = $('pdf-to-text-out');
    if (!out || !out.value) return;
    if (navigator.clipboard && navigator.clipboard.writeText) navigator.clipboard.writeText(out.value);
    else { out.select(); document.execCommand('copy'); }
  });
  var toTextDl = $('pdf-to-text-download');
  if (toTextDl) toTextDl.addEventListener('click', function () {
    if (!toTextBlob) return;
    var a = document.createElement('a');
    a.href = URL.createObjectURL(toTextBlob);
    var f = toText.file();
    a.download = (f ? f.name.replace(/\.pdf$/i, '') : 'pdf-text') + '.txt';
    a.click();
    setTimeout(function () { URL.revokeObjectURL(a.href); }, 5000);
  });

  /* page numbers */
  var pagenum = wireSingle('pdf-pagenum-file', 'pdf-pagenum-run', 'pdf_pagenum');
  var pagenumRun = $('pdf-pagenum-run');
  if (pagenumRun) pagenumRun.addEventListener('click', function () {
    var file = pagenum.file();
    if (!file) { alert(S.pickFirst); return; }
    var fd = baseForm();
    fd.append('pdf', file);
    fd.append('position', ($('pdf-pagenum-position') || {}).value || 'bc');
    fd.append('format', ($('pdf-pagenum-format') || {}).value || 'n');
    postForFile(app.dataset.pagenumUrl, fd, 'pdf_pagenum', 'numbered-' + new Date().toISOString().slice(0, 10) + '.pdf').catch(function () {});
  });
})();

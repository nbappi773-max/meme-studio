/* Meme Studio — cv.js (M3, FR-TOOL-06/07). Live preview from the form +
 * the selected design; switching designs keeps the entered data (the form
 * is never reset, only the preview template changes). Photo: square crop
 * (Cropper.js) stored as a data URL in the hidden photo_data field.
 * Export is a normal form POST (server PDF); the draft button posts to
 * save-draft instead. Print prints the preview area.
 */
(function () {
  'use strict';
  var T = window.MemeTools;
  var form = document.getElementById('cv-form');
  if (!form) return;

  var designs = [];
  try {
    designs = JSON.parse(document.getElementById('cv-designs-json').textContent || '[]');
  } catch (err) {
    designs = [];
  }
  var designIdInput = document.getElementById('cv-design-id');
  var preview = document.getElementById('cv-preview');
  var photoBlock = document.getElementById('cv-photo-block');
  var photoFile = document.getElementById('cv-photo-file');
  var photoImg = document.getElementById('cv-photo-img');
  var photoWrap = document.getElementById('cv-photo-wrap');
  var photoData = document.getElementById('cv-photo-data');
  var printBtn = document.getElementById('cv-print');
  var cropper = null;

  function currentDesign() {
    var id = parseInt(designIdInput.value, 10);
    for (var i = 0; i < designs.length; i++) {
      if (designs[i].id === id) return designs[i];
    }
    return designs[0] || null;
  }

  function formData() {
    var data = {};
    var fields = ['full_name', 'title', 'phone', 'email', 'address', 'summary'];
    fields.forEach(function (name) {
      var el = form.querySelector('[name="' + name + '"]');
      data[name] = el ? el.value : '';
    });
    var skillsEl = form.querySelector('[name="skills"]');
    data.skills = skillsEl ? skillsEl.value.split('\n').map(function (s) { return s.trim(); }).filter(Boolean).join(', ') : '';
    ['education', 'experience'].forEach(function (group) {
      var rows = [];
      for (var i = 0; i < 2; i++) {
        var row = {};
        form.querySelectorAll('[name^="' + group + '[' + i + ']"]').forEach(function (el) {
          var match = el.name.match(/\[([a-z_]+)\]$/);
          if (match && el.value.trim() !== '') row[match[1]] = el.value.trim();
        });
        if (Object.keys(row).length > 0) rows.push(row);
      }
      data[group] = rows.map(function (r) { return Object.values(r).join(' — '); }).join('<br>');
      data[group + '_rows'] = rows;
    });
    data.photo = photoData.value
      ? '<img src="' + T.escapeHtml(photoData.value) + '" style="width:110px;height:140px;object-fit:cover;border:1px solid #999;">'
      : '';
    return data;
  }

  function renderPreview() {
    var design = currentDesign();
    if (!design || !preview) return;
    var data = formData();
    var html = T.renderTokens(design.html, data, ['photo']);
    // Lists: {{education}} / {{experience}} hold <br>-joined rows; the
    // token renderer escaped them, so restore the <br> separators.
    html = html.replace(/&lt;br&gt;/g, '<br>');
    preview.innerHTML = html;
    var supportsPhoto = !!design.supports_photo;
    if (photoBlock) photoBlock.style.display = supportsPhoto ? '' : 'none';
    if (!supportsPhoto) photoData.value = '';
  }

  document.querySelectorAll('.cv-design-btn').forEach(function (btn) {
    btn.addEventListener('click', function () {
      designIdInput.value = btn.dataset.designId;
      document.querySelectorAll('.cv-design-btn').forEach(function (b) {
        b.classList.remove('cv-design-active');
        b.setAttribute('aria-pressed', 'false');
      });
      btn.classList.add('cv-design-active');
      btn.setAttribute('aria-pressed', 'true');
      renderPreview(); // form values untouched — data is kept
    });
  });

  form.addEventListener('input', renderPreview);

  if (photoFile) {
    photoFile.addEventListener('change', function () {
      var file = photoFile.files[0];
      if (!file || file.type.indexOf('image/') !== 0) return;
      var reader = new FileReader();
      reader.onload = function (e) {
        if (cropper) { cropper.destroy(); cropper = null; }
        photoImg.src = e.target.result;
        photoImg.onload = function () {
          photoWrap.classList.remove('hidden');
          cropper = T.initCropper(photoImg, 1);
          if (!cropper) {
            photoData.value = e.target.result; // no Cropper: use whole photo
            renderPreview();
            return;
          }
          // Store the cropped photo whenever the crop box changes.
          photoImg.addEventListener('crop', function () {
            var c = T.croppedCanvas(cropper, photoImg, 220, 280, 100, 100);
            if (c) {
              photoData.value = c.toDataURL('image/jpeg', 0.9);
              renderPreview();
            }
          });
          var c0 = T.croppedCanvas(cropper, photoImg, 220, 280, 100, 100);
          if (c0) photoData.value = c0.toDataURL('image/jpeg', 0.9);
          renderPreview();
        };
      };
      reader.readAsDataURL(file);
    });
  }

  if (printBtn) printBtn.addEventListener('click', function () { window.print(); });
  renderPreview();
})();

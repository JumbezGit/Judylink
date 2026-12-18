(function () {
  'use strict';

  const formats = {
    jpeg: { mime: 'image/jpeg', extension: 'jpg', label: 'JPG' },
    png: { mime: 'image/png', extension: 'png', label: 'PNG' },
    webp: { mime: 'image/webp', extension: 'webp', label: 'WebP' },
  };
  const limits = [20, 50, 100, 200, 500, 1024].map((kb) => ({ kb, bytes: kb * 1024, label: kb === 1024 ? '1 MB' : `${kb} KB` }));

  const escapeHtml = (value) => String(value).replace(/[&<>'"]/g, (char) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#039;', '"': '&quot;' }[char]));
  const formatBytes = (bytes) => bytes < 1024 ? `${bytes} B` : bytes < 1048576 ? `${(bytes / 1024).toFixed(1)} KB` : `${(bytes / 1048576).toFixed(2)} MB`;
  const reduction = (original, compressed) => original ? Math.max(0, (1 - compressed / original) * 100).toFixed(1) : '0.0';

  function injectStyles() {
    if (document.querySelector('#smartImageOptimizerStyles')) return;
    const style = document.createElement('style');
    style.id = 'smartImageOptimizerStyles';
    style.textContent = `
      .sio-modal{position:fixed;inset:0;z-index:100;display:none;align-items:center;justify-content:center;padding:1rem;background:rgba(15,23,42,.72)}
      .sio-modal.is-open{display:flex}.sio-dialog{width:min(980px,100%);max-height:calc(100vh - 2rem);overflow:auto;border:1px solid #cbd5e1;border-radius:12px;background:#fff;box-shadow:0 24px 70px rgba(15,23,42,.28)}
      .sio-header{display:flex;align-items:center;justify-content:space-between;gap:1rem;padding:1rem 1.25rem;border-bottom:1px solid #e2e8f0}.sio-header h2{margin:0;color:#0f172a;font-size:1.05rem}.sio-close{border:0;background:#f1f5f9;color:#334155;border-radius:7px;width:34px;height:34px;cursor:pointer}
      .sio-body{display:grid;gap:1rem;padding:1.25rem}.sio-previews{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:1rem}.sio-preview{min-width:0;border:1px solid #e2e8f0;border-radius:8px;padding:.75rem}.sio-preview h3{margin:0 0 .5rem;color:#334155;font-size:.85rem}.sio-output-frame{position:relative}.sio-preview img{display:block;width:100%;height:160px;object-fit:contain;border-radius:6px;background:#f8fafc}.sio-output-placeholder{position:absolute;inset:0;display:grid;place-content:center;gap:.35rem;text-align:center;color:#94a3b8;font-size:.78rem}.sio-output-placeholder i{font-size:1.8rem}.sio-hidden{display:none !important}.sio-meta{display:flex;flex-wrap:wrap;gap:.5rem 1rem;margin-top:.6rem;color:#64748b;font-size:.78rem}.sio-controls{display:none}.sio-field{display:grid;gap:.3rem;color:#334155;font-size:.78rem;font-weight:600}.sio-field input,.sio-field select{width:100%;min-height:38px;border:1px solid #cbd5e1;border-radius:6px;padding:.45rem .6rem;background:#fff;color:#0f172a}.sio-field input[type=range]{padding:0}.sio-error{display:none;border-radius:6px;background:#fef2f2;color:#b91c1c;padding:.65rem .75rem;font-size:.8rem}.sio-error.is-visible{display:block}.sio-footer{display:flex;justify-content:flex-end;gap:.6rem;padding:1rem 1.25rem;border-top:1px solid #e2e8f0}.sio-button{border:0;border-radius:6px;padding:.6rem .85rem;font:inherit;font-size:.82rem;font-weight:600;cursor:pointer}.sio-button.primary{background:#2fabe1;color:#fff}.sio-button.secondary{background:#e2e8f0;color:#334155}.sio-button:disabled{cursor:wait;opacity:.6}.sio-status{color:#64748b;font-size:.78rem;align-self:center;justify-self:center;text-align:center}.sio-status.is-ready{color:#16a34a !important}
      body.admin-dark .sio-dialog,.admin-dark-ready body .sio-dialog{border-color:#334155;background:#1e293b;color:#e2e8f0;box-shadow:none}body.admin-dark .sio-header,.admin-dark-ready body .sio-header,body.admin-dark .sio-footer,.admin-dark-ready body .sio-footer{border-color:#334155;background:#1e293b}body.admin-dark .sio-header h2,.admin-dark-ready body .sio-header h2,body.admin-dark .sio-preview h3,.admin-dark-ready body .sio-preview h3,body.admin-dark .sio-field,.admin-dark-ready body .sio-field{color:#e2e8f0}body.admin-dark .sio-close,.admin-dark-ready body .sio-close,body.admin-dark .sio-button.secondary,.admin-dark-ready body .sio-button.secondary{background:#334155;color:#e2e8f0}body.admin-dark .sio-preview,.admin-dark-ready body .sio-preview{border-color:#334155}body.admin-dark .sio-preview img,.admin-dark-ready body .sio-preview img,body.admin-dark .sio-field input,body.admin-dark .sio-field select,.admin-dark-ready body .sio-field input,.admin-dark-ready body .sio-field select{border-color:#475569;background:#0f172a;color:#e2e8f0}body.admin-dark .sio-help,body.admin-dark .sio-meta,body.admin-dark .sio-status,.admin-dark-ready body .sio-help,.admin-dark-ready body .sio-meta,.admin-dark-ready body .sio-status{color:#94a3b8}body.admin-dark .sio-error,.admin-dark-ready body .sio-error{background:#450a0a;color:#fecaca}
      @media(max-width:700px){.sio-modal{align-items:flex-start;padding:.5rem}.sio-dialog{height:calc(100vh - 1rem);height:calc(100dvh - 1rem);max-height:none;display:flex;flex-direction:column;border-radius:8px}.sio-header{flex-shrink:0;padding:.7rem .8rem}.sio-body{flex:1;min-height:0;overflow-y:auto;gap:.7rem;padding:.8rem}.sio-previews{grid-template-columns:1fr 1fr}.sio-controls{grid-template-columns:repeat(3,minmax(0,1fr))}.sio-quality-field{grid-column:1 / -1}.sio-preview{padding:.5rem}.sio-preview img{height:100px}.sio-footer{flex-shrink:0;padding:.7rem .8rem;background:#fff}}
      @media(max-width:440px){.sio-preview img{height:110px}.sio-meta{margin-top:.35rem}.sio-button{flex:1;padding:.55rem .5rem}}
    `;
    document.head.appendChild(style);
  }

  function makeModal() {
    injectStyles();
    const modal = document.createElement('div');
    modal.className = 'sio-modal';
    modal.setAttribute('role', 'dialog');
    modal.setAttribute('aria-modal', 'true');
    modal.innerHTML = `<div class="sio-dialog">
      <div class="sio-header"><h2>Smart Image Optimizer</h2><button class="sio-close" type="button" aria-label="Close">&times;</button></div>
      <div class="sio-body">
        <div class="sio-previews"><div class="sio-preview"><h3>Original image</h3><img data-sio-original alt="Original preview"><div class="sio-meta" data-sio-original-meta></div></div><div class="sio-preview"><h3>Processed image</h3><div class="sio-output-frame"><img class="sio-hidden" data-sio-output alt="Processed preview"><span data-sio-output-placeholder><i class="fa-solid fa-image"></i><span>Processing...</span></span></div><div class="sio-meta" data-sio-output-meta></div></div></div>
        <div class="sio-controls">
          <label class="sio-field">Preset<select data-sio-preset data-sio-fixed disabled><option value="custom">Custom</option><option value="passport-square">Passport square (300 x 300)</option><option value="passport-portrait">Passport portrait (300 x 400)</option><option value="thumbnail">Thumbnail (800 x 600)</option></select></label>
          <label class="sio-field">Format<select data-sio-format data-sio-fixed disabled><option value="jpeg">JPG</option><option value="png">PNG</option><option value="webp" selected>WebP</option></select></label>
          <label class="sio-field">Maximum file size<select data-sio-limit data-sio-fixed disabled>${limits.map((limit) => `<option value="${limit.bytes}"${limit.bytes === 1048576 ? ' selected' : ''}>${limit.label}</option>`).join('')}</select></label>
          <label class="sio-field sio-quality-field">Quality <input data-sio-quality data-sio-fixed disabled type="range" min="20" max="100" value="100"><span data-sio-quality-value>100%</span></label>
          <label class="sio-field">Width (px)<input data-sio-width data-sio-fixed disabled type="number" min="1" placeholder="Original"></label>
          <label class="sio-field">Height (px)<input data-sio-height data-sio-fixed disabled type="number" min="1" placeholder="Original"></label>
          <label class="sio-field">Aspect ratio<select data-sio-ratio data-sio-fixed disabled><option value="free">Free crop</option><option value="1">1:1 square</option><option value="0.75">3:4 portrait</option><option value="1.333333">4:3 landscape</option></select></label>
          <label class="sio-field">Crop position<select data-sio-position data-sio-fixed disabled><option value="center">Center</option><option value="top">Top</option><option value="bottom">Bottom</option><option value="left">Left</option><option value="right">Right</option></select></label>
        </div>
        <div class="sio-error" data-sio-error></div><div class="sio-status" data-sio-status></div>
      </div><div class="sio-footer"><button class="sio-button secondary" type="button" data-sio-cancel>Cancel</button><button class="sio-button primary" type="button" data-sio-use disabled>Use Image</button></div>
    </div>`;
    document.body.appendChild(modal);
    return modal;
  }

  function readImage(file) {
    return new Promise((resolve, reject) => {
      const url = URL.createObjectURL(file);
      const image = new Image();
      image.onload = () => { URL.revokeObjectURL(url); resolve(image); };
      image.onerror = () => { URL.revokeObjectURL(url); reject(new Error('The selected file is not a readable image.')); };
      image.src = url;
    });
  }

  function blobFromCanvas(canvas, mime, quality) {
    return new Promise((resolve, reject) => canvas.toBlob((blob) => blob ? resolve(blob) : reject(new Error(`This browser cannot create ${mime}.`)), mime, quality));
  }

  async function render(image, state) {
    const sourceWidth = image.naturalWidth;
    const sourceHeight = image.naturalHeight;
    let cropWidth = sourceWidth;
    let cropHeight = sourceHeight;
    const ratio = state.ratio === 'free' ? null : Number(state.ratio);
    if (ratio) {
      if (sourceWidth / sourceHeight > ratio) cropWidth = Math.round(sourceHeight * ratio); else cropHeight = Math.round(sourceWidth / ratio);
    }
    let cropX = Math.round((sourceWidth - cropWidth) / 2);
    let cropY = Math.round((sourceHeight - cropHeight) / 2);
    if (state.position === 'left') cropX = 0;
    if (state.position === 'right') cropX = sourceWidth - cropWidth;
    if (state.position === 'top') cropY = 0;
    if (state.position === 'bottom') cropY = sourceHeight - cropHeight;
    const width = Math.max(1, Number(state.width) || Math.round(cropWidth));
    const height = Math.max(1, Number(state.height) || Math.round(ratio ? width / ratio : cropHeight * (width / cropWidth)));
    const canvas = document.createElement('canvas');
    canvas.width = width; canvas.height = height;
    const context = canvas.getContext('2d', { alpha: state.format !== 'jpeg' });
    if (state.format === 'jpeg') { context.fillStyle = '#fff'; context.fillRect(0, 0, width, height); }
    context.imageSmoothingEnabled = true; context.imageSmoothingQuality = 'high';
    context.drawImage(image, cropX, cropY, cropWidth, cropHeight, 0, 0, width, height);
    const format = formats[state.format];
    let quality = Number(state.quality) / 100;
    let blob = await blobFromCanvas(canvas, format.mime, quality);
    while (blob.size > state.limit && quality > 0.2) { quality = Math.max(.2, quality - .08); blob = await blobFromCanvas(canvas, format.mime, quality); }
    if (blob.size > state.limit) throw new Error(`This image cannot reach ${formatBytes(state.limit)} at ${width} x ${height}. Reduce the dimensions or choose a larger limit.`);
    return { blob, width, height, mime: format.mime, name: `judylink-image.${format.extension}` };
  }

  function process(file) {
    if (!file) return Promise.resolve(null);
    if (!/^image\/(jpeg|png|webp)$/.test(file.type)) return Promise.reject(new Error('Please choose a JPG, PNG or WebP image.'));
    const modal = makeModal();
    const originalPreview = modal.querySelector('[data-sio-original]');
    const outputPreview = modal.querySelector('[data-sio-output]');
    const outputPlaceholder = modal.querySelector('[data-sio-output-placeholder]');
    const originalMeta = modal.querySelector('[data-sio-original-meta]');
    const outputMeta = modal.querySelector('[data-sio-output-meta]');
    const error = modal.querySelector('[data-sio-error]');
    const status = modal.querySelector('[data-sio-status]');
    const formatInput = modal.querySelector('[data-sio-format]');
    const limitInput = modal.querySelector('[data-sio-limit]');
    const qualityInput = modal.querySelector('[data-sio-quality]');
    const qualityValue = modal.querySelector('[data-sio-quality-value]');
    const widthInput = modal.querySelector('[data-sio-width]');
    const heightInput = modal.querySelector('[data-sio-height]');
    const ratioInput = modal.querySelector('[data-sio-ratio]');
    const positionInput = modal.querySelector('[data-sio-position]');
    const presetInput = modal.querySelector('[data-sio-preset]');
    const useButton = modal.querySelector('[data-sio-use]');
    let output = null;
    let outputUrl = '';
    let resolveResult;
    const promise = new Promise((resolve) => { resolveResult = resolve; });
    const close = (result) => { if (outputUrl) URL.revokeObjectURL(outputUrl); modal.remove(); resolveResult(result); };
    const setBusy = (busy) => { useButton.disabled = busy || !output; status.classList.toggle('is-ready', false); status.innerHTML = busy ? '<i class="fa-solid fa-spinner fa-spin mr-1"></i> Processing...' : ''; };
    const update = async () => {
      error.classList.remove('is-visible'); output = null; useButton.disabled = true; outputPreview.classList.add('sio-hidden'); outputPlaceholder.classList.remove('sio-hidden'); setBusy(true);
      try {
        const result = await render(await readImage(file), { format: formatInput.value, limit: Number(limitInput.value), quality: qualityInput.value, width: widthInput.value, height: heightInput.value, ratio: ratioInput.value, position: positionInput.value });
        output = new File([result.blob], result.name, { type: result.mime, lastModified: Date.now() });
        if (outputUrl) URL.revokeObjectURL(outputUrl); outputUrl = URL.createObjectURL(output); outputPreview.src = outputUrl; outputPreview.classList.remove('sio-hidden'); outputPlaceholder.classList.add('sio-hidden');
        outputMeta.innerHTML = `<span>${formatBytes(output.size)}</span><span>${result.width} x ${result.height}px</span><span>${reduction(file.size, output.size)}% smaller</span>`;
        useButton.disabled = false; status.classList.add('is-ready'); status.innerHTML = '<i class="fa-solid fa-circle-check mr-1"></i> Image ready.';
      } catch (err) { error.textContent = err.message || 'Could not process this image.'; error.classList.add('is-visible'); status.textContent = ''; }
      setBusy(false); useButton.disabled = !output; if (output) { status.classList.add('is-ready'); status.innerHTML = '<i class="fa-solid fa-circle-check mr-1"></i> Image ready.'; }
    };
    const applyPreset = () => { const presets = { 'passport-square': [300, 300], 'passport-portrait': [300, 400], thumbnail: [800, 600] }; const value = presets[presetInput.value]; if (value) { widthInput.value = value[0]; heightInput.value = value[1]; ratioInput.value = (value[0] / value[1]).toString(); } };
    const lockOutputRatio = (changed) => { const ratio = ratioInput.value === 'free' ? 0 : Number(ratioInput.value); if (!ratio) return; if (changed === widthInput) heightInput.value = Math.max(1, Math.round(Number(widthInput.value || 1) / ratio)); else widthInput.value = Math.max(1, Math.round(Number(heightInput.value || 1) * ratio)); };
    originalPreview.src = URL.createObjectURL(file); originalMeta.innerHTML = `<span>${formatBytes(file.size)}</span><span>${file.type.replace('image/', '').toUpperCase()}</span>`;
    readImage(file).then((image) => { originalMeta.innerHTML += `<span>${image.naturalWidth} x ${image.naturalHeight}px</span>`; }).catch(() => {});
    const imageUrl = originalPreview.src;
    modal.querySelector('.sio-close').onclick = () => { URL.revokeObjectURL(imageUrl); close(null); };
    modal.querySelector('[data-sio-cancel]').onclick = () => { URL.revokeObjectURL(imageUrl); close(null); };
    useButton.onclick = () => { URL.revokeObjectURL(imageUrl); close(output); };
    qualityInput.oninput = () => { qualityValue.textContent = `${qualityInput.value}%`; };
    presetInput.onchange = () => { applyPreset(); update(); };
    modal.querySelectorAll('input,select').forEach((input) => { if (input !== presetInput && input !== qualityInput && input !== widthInput && input !== heightInput) input.onchange = update; });
    widthInput.onchange = () => { lockOutputRatio(widthInput); update(); };
    heightInput.onchange = () => { lockOutputRatio(heightInput); update(); };
    ratioInput.onchange = () => { lockOutputRatio(widthInput); update(); };
    qualityInput.onchange = update;
    modal.classList.add('is-open');
    applyPreset(); update();
    return promise;
  }

  window.SmartImageOptimizer = { process };
})();

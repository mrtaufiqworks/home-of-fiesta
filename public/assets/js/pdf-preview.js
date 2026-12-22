/* Safe PDF preview: PDF.js renders pages to <canvas>. PDF JavaScript, XFA and forms are disabled; no native viewer/plugin is used. */
const box = document.getElementById('pdf-pages');
const status = document.getElementById('pdf-status');
const MAX_PAGES = 50;
let scale = 1;
let doc = null;

async function render() {
  box.textContent = '';
  const width = Math.min(box.clientWidth || 800, 1000);
  const n = Math.min(doc.numPages, MAX_PAGES);
  for (let i = 1; i <= n; i++) {
    const page = await doc.getPage(i);
    const base = page.getViewport({ scale: 1 });
    const vp = page.getViewport({ scale: (width / base.width) * scale });
    const dpr = window.devicePixelRatio || 1;
    const canvas = document.createElement('canvas');
    canvas.className = 'pdf-page';
    canvas.width = Math.floor(vp.width * dpr);
    canvas.height = Math.floor(vp.height * dpr);
    canvas.style.width = Math.floor(vp.width) + 'px';
    canvas.setAttribute('aria-label', 'Halaman ' + i);
    box.appendChild(canvas);
    await page.render({ canvasContext: canvas.getContext('2d'), viewport: vp, transform: dpr !== 1 ? [dpr, 0, 0, dpr, 0, 0] : null }).promise;
    status.textContent = 'Halaman ' + i + ' / ' + doc.numPages + (doc.numPages > MAX_PAGES ? ' (pratonton ' + MAX_PAGES + ' halaman pertama)' : '');
  }
}

(async () => {
  try {
    const pdfjs = await import(box.dataset.lib);
    pdfjs.GlobalWorkerOptions.workerSrc = box.dataset.worker;
    doc = await pdfjs.getDocument({
      url: box.dataset.src, withCredentials: true,
      isEvalSupported: false, enableXfa: false, disableAutoFetch: false,
    }).promise;
    await render();
  } catch (e) {
    status.textContent = 'Pratonton tidak dapat dipaparkan. Sila muat turun fail untuk melihatnya.';
  }
  document.getElementById('pdf-zoom-in').addEventListener('click', () => { if (doc && scale < 2.5) { scale += 0.25; render(); } });
  document.getElementById('pdf-zoom-out').addEventListener('click', () => { if (doc && scale > 0.5) { scale -= 0.25; render(); } });
})();

/* Tampilan besar foto galeri: <dialog>, panah kiri/kanan, Esc, geser di HP. */
(function () {
  var kisi = document.querySelector('[data-gl-kisi]');
  if (!kisi || typeof HTMLDialogElement !== 'function') return;
  var tautan = Array.prototype.slice.call(kisi.querySelectorAll('[data-gl-besar]'));
  var d = document.createElement('dialog');
  d.className = 'gl-dialog';
  d.setAttribute('aria-label', 'Foto kegiatan');
  d.innerHTML = '<div class="gl-dialog-isi"><img alt=""><p class="gl-dialog-ket"></p></div>'
    + '<button type="button" class="gl-tutup" aria-label="Tutup">&times;</button>'
    + '<button type="button" class="gl-mundur" aria-label="Foto sebelumnya">&#8249;</button>'
    + '<button type="button" class="gl-maju" aria-label="Foto berikutnya">&#8250;</button>';
  document.body.appendChild(d);
  var img = d.querySelector('img'), ket = d.querySelector('.gl-dialog-ket'), kini = 0;

  function tampil(i) {
    kini = (i + tautan.length) % tautan.length;
    var a = tautan[kini];
    img.src = a.getAttribute('href');
    img.alt = a.querySelector('img').alt;
    ket.textContent = a.getAttribute('data-ket') || '';
    var n = document.createElement('span');
    n.textContent = (kini + 1) + ' / ' + tautan.length;
    ket.appendChild(n);
    var lain = tautan[(kini + 1) % tautan.length];
    (new Image()).src = lain.getAttribute('href');
  }
  tautan.forEach(function (a, i) {
    a.addEventListener('click', function (e) { e.preventDefault(); tampil(i); d.showModal(); });
  });
  d.querySelector('.gl-tutup').addEventListener('click', function () { d.close(); });
  d.querySelector('.gl-mundur').addEventListener('click', function () { tampil(kini - 1); });
  d.querySelector('.gl-maju').addEventListener('click', function () { tampil(kini + 1); });
  d.addEventListener('click', function (e) { if (e.target === d || e.target.classList.contains('gl-dialog-isi')) d.close(); });
  d.addEventListener('keydown', function (e) {
    if (e.key === 'ArrowLeft') tampil(kini - 1);
    if (e.key === 'ArrowRight') tampil(kini + 1);
  });
  d.addEventListener('close', function () { var a = tautan[kini]; if (a) a.focus(); });
  var x0 = null;
  d.addEventListener('touchstart', function (e) { x0 = e.touches[0].clientX; }, { passive: true });
  d.addEventListener('touchend', function (e) {
    if (x0 === null) return;
    var dx = e.changedTouches[0].clientX - x0; x0 = null;
    if (Math.abs(dx) > 50) tampil(kini + (dx < 0 ? 1 : -1));
  }, { passive: true });
  if (tautan.length < 2) { d.querySelector('.gl-mundur').hidden = true; d.querySelector('.gl-maju').hidden = true; }
})();

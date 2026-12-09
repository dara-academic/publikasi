/* Unggah foto galeri: dikecilkan di peramban (sisi panjang maks. 2000 px,
   JPEG 86%), lalu dikirim satu per satu. Batas hosting 5 berkas per
   kiriman jadi tidak berlaku, dan foto HP 8 MB cukup dikirim ~500 KB. */
(function () {
  var form = document.querySelector('[data-gl-unggah]');
  if (!form || !window.fetch || !window.FormData) return;
  var input = form.querySelector('input[type=file]');
  var antre = form.querySelector('[data-gl-antre]');
  var tombol = form.querySelector('[data-gl-kirim]');

  function kecilkan(file) {
    if (!window.createImageBitmap) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bmp) {
      var maks = 2000, s = Math.min(1, maks / Math.max(bmp.width, bmp.height));
      var c = document.createElement('canvas');
      c.width = Math.round(bmp.width * s); c.height = Math.round(bmp.height * s);
      c.getContext('2d').drawImage(bmp, 0, 0, c.width, c.height);
      return new Promise(function (ok) {
        c.toBlob(function (b) { ok(b || file); }, 'image/jpeg', 0.86);
      });
    }).catch(function () { return file; });
  }

  function kirim(blob, nama) {
    var fd = new FormData();
    ['csrf', 'aksi', 'slug'].forEach(function (n) { fd.append(n, form.elements[n].value); });
    fd.append('foto', blob, nama.replace(/\.[^.]+$/, '') + '.jpg');
    return fetch(form.action, { method: 'POST', body: fd, credentials: 'same-origin', headers: { 'X-Requested-With': 'fetch' } })
      .then(function (r) { return r.json(); })
      .catch(function () { return { ok: false, galat: 'Server tidak menjawab. Coba masuk ulang.' }; });
  }

  form.addEventListener('submit', function (e) {
    var files = Array.prototype.slice.call(input.files || []);
    if (!files.length) return;
    e.preventDefault();
    tombol.disabled = true; input.disabled = true;
    antre.innerHTML = '';
    var baris = files.map(function (f) {
      var li = document.createElement('li');
      li.textContent = f.name + ' · menunggu';
      antre.appendChild(li);
      return li;
    });
    var gagal = 0, i = 0;
    (function lanjut() {
      if (i >= files.length) {
        if (!gagal) { location.href = location.pathname + location.search + '#foto'; location.reload(); }
        else { tombol.disabled = false; input.disabled = false; antre.insertAdjacentHTML('beforeend', '<li class="gl-catat">Muat ulang halaman untuk melihat foto yang berhasil.</li>'); }
        return;
      }
      var f = files[i], li = baris[i];
      li.textContent = f.name + ' · memproses';
      kecilkan(f).then(function (b) { return kirim(b, f.name); }).then(function (h) {
        li.textContent = f.name + (h.ok ? ' · selesai' : ' · gagal: ' + (h.galat || ''));
        li.className = h.ok ? 'gl-ok' : 'gl-gagal';
        if (!h.ok) gagal++;
        i++; lanjut();
      });
    })();
  });
})();

/* Pencarian di sisi pengunjung, tanpa server.

   Indeksnya baru diunduh ketika kotak pencarian benar-benar disentuh, jadi
   pengunjung yang tidak berniat mencari tidak ikut menanggung 92 KB itu.

   Penilaian kecocokan: kata yang muncul di judul jauh lebih berarti daripada
   kata yang muncul di badan teks, dan semua kata yang diketik harus ada,
   supaya mengetik dua kata justru mempersempit hasil, bukan melebarkannya. */
(function () {
  var kotak = document.querySelector('.cari-input');
  if (!kotak) return;

  var panel = document.querySelector('.cari-hasil');
  var bungkus = document.querySelector('.cari');
  var indeks = null, memuat = false, pilih = -1, butir = [];
  var naik = kotak.getAttribute('data-naik') || '';

  function muat() {
    if (indeks || memuat) return Promise.resolve();
    memuat = true;
    return Promise.all([
      fetch(naik + 'assets/cari.json').then(function (r) { return r.json(); }).catch(function () { return []; }),
      fetch(naik + 'cari-materi.php').then(function (r) { return r.json(); }).catch(function () { return []; })
    ]).then(function (bagian) {
      indeks = (bagian[0] || []).concat(bagian[1] || []);
    }).catch(function () { indeks = []; });
  }

  /* Judul tanpa nama pemilik situs, supaya "Paper Scopus" dinilai sebagai dua kata. */
  function judulPendek(b) {
    return b.j.toLowerCase().replace(/,?\s*(karya |portal )?dr\. despinur dara.*$/, '').replace(/, materi kuliah$/, '').trim() || b.j.toLowerCase();
  }
  function awalKata(teks, k) {
    var p = teks.indexOf(k);
    while (p > 0 && /[a-z0-9]/.test(teks.charAt(p - 1))) p = teks.indexOf(k, p + 1);
    return p;
  }

  /* longgar: halaman tetap ikut walau tidak memuat semua kata, dipakai hanya bila
     pencocokan penuh tidak menghasilkan apa pun. */
  function nilai(b, kata, longgar) {
    var total = 0, kena = 0, judul = judulPendek(b), kel = b.k.toLowerCase();
    for (var i = 0; i < kata.length; i++) {
      var k = kata[i], diJudul = awalKata(judul, k) >= 0, sebagian = judul.indexOf(k) >= 0;
      if (b.t.indexOf(k) < 0 && !sebagian) { if (longgar) continue; return 0; }
      kena++;
      total += diJudul ? 14 : sebagian ? 8 : 0;
      if (diJudul && !/[a-z0-9]/.test(judul.charAt(awalKata(judul, k) + k.length))) total += 4;
      total += kel.indexOf(k) >= 0 ? 3 : 0;
      total += Math.min(b.t.split(k).length - 1, 4);
      if (awalKata(b.t, k) < 0 && !sebagian) total -= 2;
    }
    if (!kena) return 0;
    if (b.t.length < 300) total += 6;                                        // entri ringkas: semua katanya kata kunci
    if (/\(p\d+\)$/.test(judul) && !/^p\d+$/.test(kata.join(''))) total -= 5;  // halaman mata kuliah didahulukan dari pertemuannya
    var frasa = kata.join(' ');
    if (judul === frasa) total += 30;
    else if (judul.indexOf(frasa) === 0) total += 8;
    else if (kata.length > 1 && judul.indexOf(frasa) >= 0) total += 6;
    /* makin besar bagian judul yang terisi kata pencarian, makin tepat halamannya */
    if (judul.indexOf(kata[0]) >= 0) total += 12 * Math.min(frasa.length / judul.length, 1);
    return Math.max(total, 1) + kena * (longgar ? 40 : 0);
  }

  /* Salah ketik: cari kata terdekat di judul dan teks (selisih satu huruf,
     dua untuk kata panjang). Huruf yang tertukar dihitung satu selisih. */
  var kamus = null;
  function jarak(a, b) {
    if (Math.abs(a.length - b.length) > 2) return 9;
    var d = [], i, j;
    for (i = 0; i <= a.length; i++) { d[i] = [i]; }
    for (j = 0; j <= b.length; j++) d[0][j] = j;
    for (i = 1; i <= a.length; i++) for (j = 1; j <= b.length; j++) {
      d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
      if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) d[i][j] = Math.min(d[i][j], d[i - 2][j - 2] + 1);
    }
    return d[a.length][b.length];
  }
  window.jarakKata = jarak;   // dipakai tanya.js
  function betulkan(k) {
    if (k.length < 4) return k;
    if (!kamus) {
      kamus = {};
      (indeks || []).forEach(function (b) {
        (b.t.match(/[a-z]{4,}/g) || []).forEach(function (w) { kamus[w] = (kamus[w] || 0) + 1; });
        (b.j.toLowerCase().match(/[a-z]{4,}/g) || []).forEach(function (w) { kamus[w] = (kamus[w] || 0) + 20; });
      });
    }
    if ((indeks || []).some(function (b) { return b.t.indexOf(k) >= 0; })) return k;
    var terbaik = k, batas = k.length >= 8 ? 2 : 1, skor = 0;
    for (var w in kamus) {
      var n = jarak(k, w);
      if (n > batas) continue;
      var v = (3 - n) * 100000 + kamus[w];
      if (v > skor) { skor = v; terbaik = w; }
    }
    return terbaik;
  }

  function sorot(teks, kata) {
    var aman = teks.replace(/[&<>]/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;' }[c];
    });
    kata.forEach(function (k) {
      if (k.length < 2) return;
      var pola = new RegExp('(' + k.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'ig');
      aman = aman.replace(pola, '<mark>$1</mark>');
    });
    return aman;
  }

  function gambar(kata, pesan) {
    if (!butir.length) {
      panel.innerHTML = '<p class="cari-kosong">Tidak ada yang cocok. Coba kata lain, '
        + 'misalnya nama mata kuliah, nama jurnal, atau istilah metodologi.</p>';
      panel.hidden = false;
      return;
    }
    panel.innerHTML = (pesan ? '<p class="cari-pesan">' + sorot(pesan, []) + '</p>' : '') + butir.map(function (b, i) {
      return '<a class="cari-butir' + (i === pilih ? ' kini' : '') + '" href="' + naik + b.u + '">'
        + '<span class="cari-kel">' + b.k + '</span>'
        + '<span class="cari-judul">' + sorot(b.j, kata) + '</span>'
        + '<span class="cari-ringkas">' + sorot(b.r, kata) + '</span></a>';
    }).join('');
    panel.hidden = false;
  }

  function urutkan(kata, longgar) {
    return (indeks || []).map(function (b) { return { b: b, n: nilai(b, kata, longgar) }; })
      .filter(function (x) { return x.n > 0; })
      .sort(function (a, b) { return b.n - a.n; })
      .slice(0, 8).map(function (x) { return x.b; });
  }

  function cari() {
    var q = kotak.value.trim().toLowerCase();
    pilih = -1;
    if (q.length < 2) { panel.hidden = true; butir = []; return; }
    var kata = q.split(/\s+/).filter(Boolean);
    var pesan = '';
    butir = urutkan(kata);
    if (!butir.length) {
      var betul = kata.map(betulkan);
      if (betul.join(' ') !== kata.join(' ')) {
        butir = urutkan(betul);
        if (butir.length) { pesan = 'Menampilkan hasil untuk "' + betul.join(' ') + '"'; kata = betul; }
      }
      if (!butir.length && kata.length > 1) {
        var inti = betul.filter(function (k) { return k.length > 2; });
        butir = urutkan(inti, true);
        if (butir.length) { pesan = 'Tidak ada halaman yang memuat semua kata. Yang paling dekat:'; kata = inti; }
      }
    }
    gambar(kata, pesan);
  }

  var tunda;
  kotak.addEventListener('input', function () {
    clearTimeout(tunda);
    tunda = setTimeout(function () { muat().then(cari); }, 120);
  });
  kotak.addEventListener('focus', muat);

  kotak.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') { panel.hidden = true; kotak.blur(); return; }
    if (panel.hidden) return;
    var tautan = panel.querySelectorAll('.cari-butir');
    if (!tautan.length) return;
    if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
      e.preventDefault();
      pilih += e.key === 'ArrowDown' ? 1 : -1;
      if (pilih < 0) pilih = tautan.length - 1;
      if (pilih >= tautan.length) pilih = 0;
      tautan.forEach(function (a, i) { a.classList.toggle('kini', i === pilih); });
      tautan[pilih].scrollIntoView({ block: 'nearest' });
    } else if (e.key === 'Enter' && pilih >= 0) {
      e.preventDefault();
      tautan[pilih].click();
    }
  });

  document.addEventListener('click', function (e) {
    if (!bungkus.contains(e.target)) panel.hidden = true;
  });
})();

/* Batang kemajuan baca, hanya dipasang di halaman yang memang panjang.
   Di halaman pendek batang seperti ini tidak memberi tahu apa pun dan hanya
   menambah gerakan yang mengganggu. */
(function () {
  if (document.documentElement.scrollHeight < window.innerHeight * 3) return;
  var batang = document.createElement('div');
  batang.className = 'baca-maju';
  document.body.appendChild(batang);
  var tunggu = false;
  function gambar() {
    var tinggi = document.documentElement.scrollHeight - window.innerHeight;
    batang.style.width = (tinggi > 0 ? (window.scrollY / tinggi) * 100 : 0) + '%';
    tunggu = false;
  }
  window.addEventListener('scroll', function () {
    if (!tunggu) { tunggu = true; requestAnimationFrame(gambar); }
  }, { passive: true });
  gambar();
})();

/* Pengirim catatan kunjungan.

   Memakai gambar satu piksel, bukan permintaan jaringan biasa, supaya tidak
   terhalang penyekat iklan yang lazim dan tidak menunda pemuatan halaman.
   Tidak ada kuki, tidak ada penyimpanan di peramban, dan tidak ada data yang
   pergi ke pihak ketiga. */
(function () {
  if (location.hostname === 'localhost' || location.protocol === 'file:') return;
  try {
    var akar = document.querySelector('.cari-input');
    var naik = akar ? akar.getAttribute('data-naik') || '' : '';
    var g = new Image(1, 1);
    g.src = naik + 'catat.php?h=' + encodeURIComponent(location.pathname)
          + '&r=' + encodeURIComponent(document.referrer || '')
          + '&w=' + window.innerWidth
          + '&_=' + Math.random().toString(36).slice(2);
  } catch (e) { /* pencatatan tidak boleh mengganggu halaman */ }
})();

/* ------------------------------------------------------------------
   Tombol kembali ke atas. Dibuat dari sini, bukan ditulis di markup,
   supaya 98 halaman tidak perlu disunting satu per satu. Muncul hanya
   setelah pembaca melewati kira-kira dua layar, karena di halaman
   pendek ia cuma jadi hiasan yang menghalangi sudut baca.
   ------------------------------------------------------------------ */
(function () {
  var b = document.createElement('button');
  b.className = 'ke-atas';
  b.setAttribute('aria-label', 'Kembali ke atas');
  b.innerHTML = '↑';
  document.body.appendChild(b);
  b.addEventListener('click', function () {
    window.scrollTo({ top: 0, behavior: (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) ? 'auto' : 'smooth' });
  });
  var tunda = false;
  window.addEventListener('scroll', function () {
    if (tunda) return;
    tunda = true;
    requestAnimationFrame(function () {
      b.classList.toggle('tampil', window.scrollY > window.innerHeight * 2);
      tunda = false;
    });
  }, { passive: true });
})();

/* ------------------------------------------------------------------
   Gerak muncul saat digulir. Elemen bertanda .muncul memudar naik saat
   masuk layar. Dimatikan bila pengguna meminta gerak dikurangi, dan
   diberi tanda tampil langsung bila IntersectionObserver tak tersedia.
   Kelas .muncul dibubuhkan dari sini pada blok-blok utama, supaya tidak
   perlu menyunting markup tiap halaman.
   ------------------------------------------------------------------ */
(function () {
  var kurangiGerak = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var sasaran = document.querySelectorAll(
    '.ak-utama > h2, .ak-utama .ak-pintu, .ak-utama .ak-angka, .ak-utama .ak-sumber,' +
    '.ak-utama .mt-kartu, .ak-utama .book, .ak-utama .rs-kartu, .ak-utama .ws-kartu,' +
    '.ak-utama .card, .ak-utama .glos-group, .ak-utama .prog-pil, .ak-utama .bm-kartu');
  if (!sasaran.length) return;
  if (kurangiGerak || !('IntersectionObserver' in window)) {
    sasaran.forEach(function (el) { el.classList.add('muncul', 'tampil'); });
    return;
  }
  sasaran.forEach(function (el) { el.classList.add('muncul'); });
  var io = new IntersectionObserver(function (masuk) {
    masuk.forEach(function (e) {
      if (e.isIntersecting) { e.target.classList.add('tampil'); io.unobserve(e.target); }
    });
  }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
  sasaran.forEach(function (el) { io.observe(el); });
  /* Jaring pengaman: apa pun yang belum tampil dalam 1,2 detik dipaksa
     muncul, supaya observer yang meleset tak pernah menyembunyikan konten. */
  setTimeout(function () {
    sasaran.forEach(function (el) { el.classList.add('tampil'); });
  }, 1200);
})();

/* ------------------------------------------------------------------
   Pengalih tema terang/gelap. Pilihan disimpan di localStorage supaya
   bertahan antarhalaman dan antar kunjungan. Untuk mencegah kedip putih
   saat mode gelap, penerapan awal sebaiknya sedini mungkin; di sini
   dijalankan begitu skrip termuat, dan tombol memutar ikonnya.
   ------------------------------------------------------------------ */
(function () {
  var akar = document.documentElement;
  function pasang(tema) {
    if (tema === 'dark') akar.setAttribute('data-theme', 'dark');
    else akar.removeAttribute('data-theme');
    /* ikon bulan/matahari sudah ada di tombol; CSS memilih yang tampil */
    document.querySelectorAll('[data-tema-tombol]').forEach(function (b) {
      b.setAttribute('aria-pressed', tema === 'dark' ? 'true' : 'false');
    });
  }
  var tersimpan;
  try { tersimpan = localStorage.getItem('tema'); } catch (e) {}
  pasang(tersimpan === 'dark' ? 'dark' : 'terang');
  document.querySelectorAll('[data-tema-tombol]').forEach(function (b) {
    b.addEventListener('click', function () {
      var gelap = akar.getAttribute('data-theme') === 'dark';
      var baru = gelap ? 'terang' : 'dark';
      pasang(baru);
      try { localStorage.setItem('tema', baru); } catch (e) {}
    });
  });
})();

/* ------------------------------------------------------------------
   Angka menghitung naik. Elemen .hitung dengan data-akhir memanjat dari
   nol saat masuk layar, sekali saja. Dimatikan bila gerak dikurangi.
   ------------------------------------------------------------------ */
(function () {
  /* hanya angka yang punya target; label lain bernama .hitung (misalnya "10 publikasi")
     dulu ikut tertimpa menjadi 0 */
  var angka = document.querySelectorAll('.hitung[data-akhir]');
  if (!angka.length) return;
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) {
    return; /* biarkan angka akhir apa adanya */
  }
  function jalan(el) {
    var akhir = parseInt(el.dataset.akhir, 10) || 0, t0 = null;
    function tik(t) {
      if (!t0) t0 = t;
      var p = Math.min((t - t0) / 900, 1);
      el.textContent = Math.round(akhir * (1 - Math.pow(1 - p, 3)));
      if (p < 1) requestAnimationFrame(tik);
    }
    el.textContent = '0'; requestAnimationFrame(tik);
  }
  var io = new IntersectionObserver(function (masuk) {
    masuk.forEach(function (e) { if (e.isIntersecting) { jalan(e.target); io.unobserve(e.target); } });
  }, { threshold: 0.4 });
  angka.forEach(function (el) { io.observe(el); });
})();

/* Ketukan kunjungan halaman: tanpa cookie, tanpa data pribadi, hanya
   menambah hitungan per path di server. */
(function () {
  try {
    var p = location.pathname || '/';
    if (navigator.sendBeacon) {
      var fd = new FormData();
      fd.append('p', p);
      navigator.sendBeacon('/hit.php', fd);
    }
  } catch (e) {}
})();

/* Simpan untuk nanti: bookmark halaman di localStorage, tanpa server. */
(function () {
  var KEY = 'dara_simpan';
  function baca() { try { return JSON.parse(localStorage.getItem(KEY) || '[]'); } catch (e) { return []; } }
  function tulis(a) { try { localStorage.setItem(KEY, JSON.stringify(a)); } catch (e) {} }
  function esc(x) { var t = document.createElement('div'); t.textContent = x == null ? '' : x; return t.innerHTML; }

  var rak = document.getElementById('tersimpan-rak');
  if (rak) {
    var render = function () {
      var a = baca();
      if (!a.length) { rak.innerHTML = '<p class="admin-kosong">Belum ada yang disimpan. Buka halaman mana pun, lalu tekan tombol "Simpan untuk nanti" di bagian atas halaman.</p>'; return; }
      rak.innerHTML = a.map(function (it, i) {
        return '<div class="simpan-item"><a href="' + esc(it.url) + '"><b>' + esc(it.judul) + '</b></a>'
          + '<button type="button" class="simpan-hapus" data-i="' + i + '" aria-label="Hapus dari tersimpan">Hapus</button></div>';
      }).join('');
    };
    rak.addEventListener('click', function (e) {
      var b = e.target.closest('.simpan-hapus'); if (!b) return;
      var a = baca(); a.splice(+b.getAttribute('data-i'), 1); tulis(a); render();
    });
    render();
    return;
  }

  var main = document.querySelector('main.ak-utama');
  if (!main || document.querySelector('.admin-band')) return;
  var grup = document.body.getAttribute('data-grup');
  if (grup === 'beranda') return;
  var url = location.pathname;
  var judul = (document.title || url).split(/[,|]/)[0].trim() || document.title;
  function ada() { return baca().some(function (x) { return x.url === url; }); }
  /* Di halaman yang punya baris aksi (Cetak, Sitasi, Bagikan), tombol Simpan
     ikut di baris itu; di halaman lain ia melayang di pojok. */
  var baris = document.querySelector('.aksi-row');
  var IKON_SIMPAN = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6.5 3.5h11a1 1 0 0 1 1 1v16l-6.5-3.8L5.5 20.5v-16a1 1 0 0 1 1-1z"/></svg>';
  var IKON_OK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>';
  var btn = document.createElement('button');
  /* tanpa baris aksi: masuk ke baris jejak lokasi bila ada, baru mengambang sebagai cadangan */
  var remah = !baris && document.querySelector('main .remah');
  btn.type = 'button'; btn.className = baris ? 'aksi-btn simpan-aksi' : (remah ? 'simpan-remah' : 'simpan-apung');
  var sync = function () {
    var s = ada(); btn.classList.toggle('aktif', s);
    btn.innerHTML = s ? IKON_OK + 'Tersimpan' : IKON_SIMPAN + (baris ? 'Simpan' : 'Simpan untuk nanti');
  };
  btn.addEventListener('click', function () {
    var a = baca();
    if (ada()) a = a.filter(function (x) { return x.url !== url; });
    else a.unshift({ judul: judul, url: url });
    tulis(a); sync();
  });
  sync();
  if (baris) {
    var bagikan = baris.querySelector('.bagikan');
    baris.insertBefore(btn, bagikan || null);
  } else if (remah) {
    remah.appendChild(btn);
  } else {
    document.body.appendChild(btn);
  }
})();

/* Tanya jawab: memuat komentar yang disetujui dan mengirim pertanyaan baru.
   Blok formulirnya cukup ditulis di sebagian halaman; di halaman konten lain
   yang layak, blok itu dipasang sendiri dari sini supaya "Tanya jawab" tampil
   konsisten tanpa menyunting tiap halaman. */
(function () {
  function layakKomentar() {
    var p = location.pathname.toLowerCase();
    if (p === '/' || p.endsWith('/') || /\/index\.html$/.test(p)) return false; // beranda & indeks folder
    if (/(admin|masuk|keluar|akun|rekap|tersimpan|progres|setup|kelola)/.test(p)) return false;
    if (/\/bimbingan\//.test(p)) return false;
    if (!document.querySelector('header .nav')) return false;   // halaman admin/utilitas tanpa nav utama
    return !!document.querySelector('main.ak-utama');
  }
  function buatBlokKomentar() {
    var sec = document.createElement('section');
    sec.className = 'section';
    sec.innerHTML = '<div class="container"><div class="komentar-wrap">'
      + '<h2>Tanya jawab</h2>'
      + '<p class="komentar-sub">Ada yang mau ditanyakan soal halaman ini? Tulis di bawah. Pertanyaan tampil setelah ditinjau.</p>'
      + '<form class="komentar-form">'
      + '<input type="text" class="kf-nama masuk-input" aria-label="Nama" placeholder="Nama (boleh inisial)" maxlength="60" autocomplete="name" required>'
      + '<textarea class="kf-isi masuk-input" aria-label="Pertanyaan atau komentar" rows="3" placeholder="Pertanyaan atau komentar Anda" maxlength="1000" required></textarea>'
      + '<input type="text" class="kf-web" tabindex="-1" autocomplete="off" aria-hidden="true">'
      + '<button type="submit" class="masuk-tombol">Kirim pertanyaan</button>'
      + '<p class="kf-pesan" role="status" aria-live="polite"></p>'
      + '</form><div class="komentar-daftar"></div></div></div>';
    return sec;
  }

  var wrap = document.querySelector('.komentar-wrap');
  if (!wrap) {
    if (!layakKomentar()) return;
    var utama = document.querySelector('main.ak-utama');
    var sec = buatBlokKomentar();
    utama.appendChild(sec);
    wrap = sec.querySelector('.komentar-wrap');
  }
  var hal = document.body.getAttribute('data-hal') || location.pathname;
  /* komentar.php ada di akar situs; halaman sub-folder butuh prefix naik. */
  var akarCari = document.querySelector('.cari-input');
  var naik = akarCari ? (akarCari.getAttribute('data-naik') || '') : '';
  var daftar = wrap.querySelector('.komentar-daftar');
  var form = wrap.querySelector('.komentar-form');
  var pesan = wrap.querySelector('.kf-pesan');
  var esc = function (x) { var t = document.createElement('div'); t.textContent = x == null ? '' : x; return t.innerHTML; };
  /* Bentuk ringkas: satu baris ajakan; formulir baru terbuka saat diklik.
     Tanpa JavaScript, formulir tetap tampil utuh seperti biasa. */
  (function () {
    var sub = wrap.querySelector('.komentar-sub');
    var baris = document.createElement('div');
    baris.className = 'kf-ringkas';
    baris.innerHTML = '<p>Ada pertanyaan soal halaman ini? Pertanyaan tampil setelah ditinjau.</p>'
      + '<button type="button" class="kf-buka" aria-expanded="false">Tulis pertanyaan</button>';
    form.parentNode.insertBefore(baris, form);
    if (sub) sub.hidden = true;
    form.hidden = true;
    wrap.classList.add('ringkas');
    baris.querySelector('.kf-buka').addEventListener('click', function () {
      form.hidden = false; baris.hidden = true; this.setAttribute('aria-expanded', 'true');
      var n = form.querySelector('.kf-nama'); if (n) n.focus();
    });
  })();
  var token = '';
  fetch(naik + 'komentar.php?hal=' + encodeURIComponent(hal)).then(function (r) { return r.json(); }).then(function (d) {
    token = d.token || '';
    if (!d.komentar || !d.komentar.length) { daftar.innerHTML = ''; return; }
    daftar.innerHTML = d.komentar.map(function (k) {
      var bal = k.balasan ? '<div class="komentar-balas"><b>Dr. Dara menjawab</b><p>' + esc(k.balasan) + '</p></div>' : '';
      return '<div class="komentar-item"><p class="komentar-kepala"><b>' + esc(k.nama) + '</b><span>' + esc(k.waktu) + '</span></p><p class="komentar-isi">' + esc(k.isi) + '</p>' + bal + '</div>';
    }).join('');
  }).catch(function () {});
  form.addEventListener('submit', function (e) {
    e.preventDefault();
    var fd = new FormData();
    fd.append('hal', hal);
    fd.append('nama', form.querySelector('.kf-nama').value);
    fd.append('isi', form.querySelector('.kf-isi').value);
    fd.append('web', form.querySelector('.kf-web').value);
    fd.append('csrf', token);
    pesan.textContent = 'Mengirim...';
    fetch(naik + 'komentar.php', { method: 'POST', body: fd }).then(function (r) { return r.json(); }).then(function (d) {
      pesan.textContent = d.pesan || (d.ok ? 'Terkirim.' : 'Gagal mengirim.');
      if (d.ok) { form.querySelector('.kf-nama').value = ''; form.querySelector('.kf-isi').value = ''; }
    }).catch(function () { pesan.textContent = 'Gagal mengirim. Coba lagi.'; });
  });
})();

/* ------------------------------------------------------------------
   Tab semester di halaman mata kuliah.

   Materi statis yang sudah ada dianggap Semester 124. Materi unggahan
   dosen (materi-mk.php) dikelompokkan per semester, mis. 125, dan tampil
   sebagai pertemuan bernomor lengkap dengan sampulnya. Halaman kuliah
   tetap statis; tab dan panel semester dibangun di sisi klien.
   ------------------------------------------------------------------ */
(function () {
  var ol = document.querySelector('main .glos-wrap .tl');
  if (!ol) return;
  var cocok = location.pathname.match(/\/mata-kuliah\/([a-z0-9\-]+)\.html$/);
  if (!cocok || cocok[1] === 'index') return;
  var slug = cocok[1];
  var SEM_DASAR = '124', SEM_INI_V = '125';

  function el(tag, kelas) { var e = document.createElement(tag); if (kelas) e.className = kelas; return e; }
  function labelSem(s) { return s === SEM_INI_V ? 'Semester ini' : (s === SEM_DASAR ? 'Semester lalu' : 'Semester ' + s); }
  function baru(tgl) {
    if (!tgl) return false;
    var t = new Date(tgl + 'T00:00:00');
    if (isNaN(t.getTime())) return false;
    var beda = (Date.now() - t.getTime()) / 86400000;
    return beda >= 0 && beda <= 10;
  }
  function ukuran(b) {
    if (b >= 1048576) return (Math.round(b / 1048576 * 10) / 10) + ' MB';
    if (b >= 1024) return Math.round(b / 1024) + ' KB';
    return (b || 0) + ' B';
  }
  var IKON = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M12 12v6"/><path d="M9.5 15.5 12 18l2.5-2.5"/></svg>';

  function kartu(it) {
    var li = el('li', 'tl-butir tl-ada tl-unggah');
    var no = el('span', 'tl-no');
    no.textContent = it.pertemuan ? ('P' + it.pertemuan) : '+';
    li.appendChild(no);

    var sampul;
    if (it.sampul) {
      sampul = el('span', 'tl-sampul');
      var img = el('img');
      img.src = '../' + it.sampul;
      img.alt = 'Sampul ' + (it.judul || 'materi');
      img.loading = 'lazy'; img.decoding = 'async';
      sampul.appendChild(img);
    } else {
      sampul = el('span', 'tl-sampul tl-sampul-kosong');
      sampul.setAttribute('aria-hidden', 'true');
      sampul.innerHTML = IKON;
    }
    if (baru(it.tanggal)) { var bd = el('span', 'tl-baru'); bd.textContent = 'Baru'; sampul.appendChild(bd); }
    li.appendChild(sampul);

    var teks = el('div', 'tl-teks');
    var b = el('b'); b.textContent = it.judul || 'Materi'; teks.appendChild(b);
    if (it.deskripsi) { var top = el('span', 'tl-topik'); top.textContent = it.deskripsi; teks.appendChild(top); }
    var a = el('a', 'pk-unduh');
    a.href = '../unduh.php?mk=' + encodeURIComponent(it.mk) + '&f=' + encodeURIComponent(it.berkas);
    a.target = '_blank'; a.rel = 'noopener';
    a.appendChild(document.createTextNode('Unduh PDF '));
    var meta = el('span');
    var mt = ukuran(it.ukuran);
    if (it.unduh_teks) mt += ' · ' + it.unduh_teks + '× diunduh';
    meta.textContent = mt;
    a.appendChild(meta);
    teks.appendChild(a);
    li.appendChild(teks);
    return li;
  }

  function setStat(sem, panel) {
    var sb = document.querySelectorAll('.statbar .s');
    for (var i = 0; i < sb.length; i++) {
      var sp = sb[i].querySelector('span'), b = sb[i].querySelector('b');
      if (!sp || !b) continue;
      if (/semester/i.test(sp.textContent || '')) b.textContent = sem;
      else if (/materi siap unduh/i.test(sp.textContent || '')) b.textContent = String(panel.querySelectorAll('.tl-butir').length);
    }
  }

  fetch('../materi-mk.php?mk=' + encodeURIComponent(slug))
    .then(function (r) { return r.json(); })
    .then(function (d) {
      var daftar = (d && d.materi) || [];
      if (!daftar.length) return;
      SEM_DASAR = (d && d.sem_lalu) || SEM_DASAR;
      SEM_INI_V = (d && d.sem_ini) || SEM_INI_V;
      /* Halaman statis semester berjalan (mis. MK 125) menandai semesternya
         sendiri lewat data-sem; unggahan semester yang sama digabung ke daftarnya. */
      if (ol.getAttribute('data-sem')) SEM_DASAR = ol.getAttribute('data-sem');

      var perSem = {};
      daftar.forEach(function (it) {
        var s = it.semester || SEM_INI_V;
        (perSem[s] = perSem[s] || []).push(it);
      });

      var wrap = ol.closest('.glos-wrap');
      var kepala = wrap.querySelector('.section-head');

      var panel124 = el('div', 'sem-panel'); panel124.setAttribute('data-sem', SEM_DASAR);
      panel124.setAttribute('role', 'tabpanel'); panel124.setAttribute('tabindex', '0');
      var pindah = [], n = ol;
      while (n) { pindah.push(n); n = n.nextElementSibling; }
      pindah.forEach(function (x) { panel124.appendChild(x); });
      if (perSem[SEM_DASAR]) {
        var olStatik = panel124.querySelector('.tl');
        perSem[SEM_DASAR].sort(function (a, b) { return (a.pertemuan || 99) - (b.pertemuan || 99); })
          .forEach(function (it) { olStatik.appendChild(kartu(it)); });
        delete perSem[SEM_DASAR];
      }

      if (!Object.keys(perSem).length) {          /* satu semester saja: tanpa tab */
        kepala.after(panel124);
        setStat(SEM_DASAR, panel124);
        document.dispatchEvent(new Event('materi:terpasang'));
        return;
      }
      var semua = [SEM_DASAR];
      Object.keys(perSem).forEach(function (s) { if (semua.indexOf(s) < 0) semua.push(s); });
      semua.sort(function (a, b) { return parseInt(a, 10) - parseInt(b, 10); });

      var bar = el('div', 'sem-tabs'); bar.setAttribute('role', 'tablist');
      var panels = {}; panels[SEM_DASAR] = panel124;

      semua.forEach(function (s) {
        if (!panels[s]) {
          var p = el('div', 'sem-panel'); p.setAttribute('data-sem', s);
          p.setAttribute('role', 'tabpanel'); p.setAttribute('tabindex', '0');
          var ul = el('ol', 'tl');
          (perSem[s] || []).sort(function (a, b) { return (a.pertemuan || 99) - (b.pertemuan || 99); })
            .forEach(function (it) { ul.appendChild(kartu(it)); });
          p.appendChild(ul);
          panels[s] = p;
        }
        var t = el('button', 'sem-tab'); t.type = 'button';
        t.setAttribute('role', 'tab'); t.setAttribute('data-sem', s);
        t.textContent = labelSem(s) + ' (' + panels[s].querySelectorAll('.tl-butir').length + ')';
        bar.appendChild(t);
      });

      kepala.after(bar);
      var titik = bar;
      semua.forEach(function (s) { titik.after(panels[s]); titik = panels[s]; });

      var aktif = semua[semua.length - 1];
      function pilih(s) {
        semua.forEach(function (x) {
          var on = x === s;
          panels[x].hidden = !on;
          var tb = bar.querySelector('.sem-tab[data-sem="' + x + '"]');
          if (tb) { tb.classList.toggle('aktif', on); tb.setAttribute('aria-selected', on ? 'true' : 'false'); }
        });
        setStat(semua.join(' & '), wrap);   /* jumlah semua semester, sama dengan yang tertulis di daftar */
      }
      bar.addEventListener('click', function (e) {
        var t = e.target.closest('.sem-tab');
        if (t) pilih(t.getAttribute('data-sem'));
      });
      bar.addEventListener('keydown', function (e) {
        if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
        var tabs = [].slice.call(bar.querySelectorAll('.sem-tab'));
        var i = tabs.indexOf(document.activeElement); if (i < 0) i = 0;
        i = e.key === 'ArrowRight' ? (i + 1) % tabs.length : (i - 1 + tabs.length) % tabs.length;
        tabs[i].focus(); pilih(tabs[i].getAttribute('data-sem'));
        e.preventDefault();
      });
      pilih(aktif);
      document.dispatchEvent(new Event('materi:terpasang'));
    })
    .catch(function () {});
})();

/* ------------------------------------------------------------------
   Tab semester di halaman Pengajaran (daftar mata kuliah).

   Kartu mata kuliah yang tampil sekarang dianggap Semester lalu. Tab
   Semester ini menampilkan mata kuliah yang sudah punya materi semester
   berjalan (125), jumlahnya ditarik dari materi-ringkas.php.
   ------------------------------------------------------------------ */
(function () {
  if (!/\/mengajar\.html$/.test(location.pathname)) return;
  var grid = document.querySelector('.kursus-rak');
  if (!grid) return;

  function el(tag, kelas) { var e = document.createElement(tag); if (kelas) e.className = kelas; return e; }
  var SEM_INI_V = '125', SEM_LALU_V = '124';
  function labelSem(s) { return s === SEM_INI_V ? 'Semester ini' : (s === SEM_LALU_V ? 'Semester lalu' : 'Semester ' + s); }

  fetch('materi-ringkas.php').then(function (r) { return r.json(); }).then(function (d) {
    d = d || {};
    SEM_INI_V = d.sem_ini || SEM_INI_V;
    SEM_LALU_V = d.sem_lalu || SEM_LALU_V;
    var kuliah = d.kuliah || {};

    /* Mata kuliah tambahan buatan admin. Kartunya dibuat per tab: tampil di
       Semester lalu hanya bila memang punya materi semester lalu, dan tampil
       di Semester ini bila punya materi semester ini atau belum punya materi
       sama sekali (mata kuliah baru pasti milik semester berjalan). Dulu
       semuanya masuk Semester lalu dengan tulisan "0 materi". */
    var IKON_MK = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5z"/></svg>';
    function kartuTambahan(t, n) {
      var a = el('a', 'materi-kartu');
      a.href = 'mata-kuliah.php?mk=' + encodeURIComponent(t.slug);
      var foto = t.sampul && /^assets\/mk\/[a-z0-9-]+\.webp(\?v=\d+)?$/.test(t.sampul);
      var sampul = el('span', foto ? 'materi-sampul materi-sampul-foto' : 'materi-sampul materi-sampul-kosong');
      sampul.setAttribute('aria-hidden', 'true');
      if (foto) {
        var im = el('img'); im.src = t.sampul; im.alt = ''; im.loading = 'lazy'; im.decoding = 'async';
        im.width = 640; im.height = 360;
        sampul.appendChild(im);
      } else {
        sampul.innerHTML = IKON_MK;
      }
      /* nama mata kuliah ditulis di ubinnya, meniru sampul asli yang memuat judul */
      var sj = el('span', 'materi-sampul-judul'); sj.textContent = t.nama || t.slug;
      sampul.appendChild(sj);
      a.appendChild(sampul);
      var b = el('b'); b.textContent = t.nama || t.slug; a.appendChild(b);
      var jml = el('span', 'materi-jml');
      jml.textContent = n > 0 ? n + ' materi' : 'Materi segera diunggah';
      a.appendChild(jml);
      return a;
    }
    /* Mata kuliah tambahan yang slug-nya sama dengan kartu statis tidak
       dibuatkan kartu lagi; jumlah materinya sudah ditambahkan ke kartu statis. */
    var slugStatis = {};
    [].forEach.call(grid.querySelectorAll('.materi-kartu'), function (c) {
      var m0 = (c.getAttribute('href') || '').match(/mata-kuliah\/([a-z0-9\-]+)\.html/);
      if (m0) slugStatis[m0[1]] = true;
    });
    var tambahan = (d.tambahan || []).filter(function (t) { return t && t.slug && !slugStatis[t.slug]; });
    tambahan.forEach(function (t) {
      var nLalu = (kuliah[t.slug] && kuliah[t.slug][SEM_LALU_V]) || 0;
      if (nLalu > 0) grid.appendChild(kartuTambahan(t, nLalu));
    });

    var induk = grid.parentNode;
    var bar = el('div', 'sem-tabs'); bar.setAttribute('role', 'tablist');

    var pLalu = el('div', 'sem-panel'); pLalu.setAttribute('data-sem', SEM_LALU_V);
    pLalu.setAttribute('role', 'tabpanel'); pLalu.setAttribute('tabindex', '0');
    induk.insertBefore(pLalu, grid); pLalu.appendChild(grid);

    var pIni = el('div', 'sem-panel'); pIni.setAttribute('data-sem', SEM_INI_V); pIni.hidden = true;
    pIni.setAttribute('role', 'tabpanel'); pIni.setAttribute('tabindex', '0');
    var gridIni = el('div', 'materi-rak kursus-rak');
    var ada = false, statisIni = false;
    [].forEach.call(grid.querySelectorAll('.materi-kartu'), function (card) {
      var href = card.getAttribute('href') || '';
      var m = href.match(/mata-kuliah\/([a-z0-9\-]+)\.html/);
      if (!m) return;
      var n = (kuliah[m[1]] && kuliah[m[1]][SEM_INI_V]) || 0;
      /* MK yang halaman statisnya sudah semester berjalan pindah utuh ke tab Semester ini */
      if (card.getAttribute('data-semester') === SEM_INI_V) {
        var jmlS = card.querySelector('.materi-jml');
        if (jmlS && n > 0) jmlS.textContent = (parseInt(jmlS.textContent, 10) + n) + ' materi';
        gridIni.appendChild(card);
        ada = true; statisIni = true;
        return;
      }
      if (n > 0) {
        var c = card.cloneNode(true);
        var jml = c.querySelector('.materi-jml');
        if (jml) jml.textContent = n + ' materi';
        gridIni.appendChild(c);
        ada = true;
      }
    });
    tambahan.forEach(function (t) {
      var nIni = (kuliah[t.slug] && kuliah[t.slug][SEM_INI_V]) || 0;
      if (nIni > 0 || !(t.jml > 0)) { gridIni.appendChild(kartuTambahan(t, nIni)); ada = true; }
    });
    if (!ada) {
      var kos = el('p', 'hal-sub');
      kos.textContent = 'Materi semester ini diunggah bertahap tiap minggu. Buka mata kuliahnya untuk melihat yang sudah tersedia.';
      pIni.appendChild(kos);
    }
    pIni.appendChild(gridIni);

    induk.insertBefore(bar, pLalu);
    induk.insertBefore(pIni, pLalu.nextSibling);

    [SEM_LALU_V, SEM_INI_V].forEach(function (s) {
      var t = el('button', 'sem-tab'); t.type = 'button'; t.setAttribute('data-sem', s);
      t.textContent = labelSem(s); bar.appendChild(t);
    });
    function pilih(s) {
      pLalu.hidden = (s !== SEM_LALU_V); pIni.hidden = (s !== SEM_INI_V);
      [].forEach.call(bar.querySelectorAll('.sem-tab'), function (b) {
        var on = b.getAttribute('data-sem') === s;
        b.classList.toggle('aktif', on); b.setAttribute('aria-selected', on ? 'true' : 'false');
      });
    }
    bar.addEventListener('click', function (e) {
      var t = e.target.closest('.sem-tab'); if (t) pilih(t.getAttribute('data-sem'));
    });
    bar.addEventListener('keydown', function (e) {
      if (e.key !== 'ArrowLeft' && e.key !== 'ArrowRight') return;
      var tabs = [].slice.call(bar.querySelectorAll('.sem-tab'));
      var i = tabs.indexOf(document.activeElement); if (i < 0) i = 0;
      i = e.key === 'ArrowRight' ? (i + 1) % tabs.length : (i - 1 + tabs.length) % tabs.length;
      tabs[i].focus(); pilih(tabs[i].getAttribute('data-sem'));
      e.preventDefault();
    });
    pilih(statisIni ? SEM_INI_V : SEM_LALU_V);
  }).catch(function () {});
})();

/* ------------------------------------------------------------------
   Kemajuan belajar per pengunjung di halaman mata kuliah.

   Tiap materi bisa ditandai "selesai"; tersimpan di localStorage peramban
   pengunjung sendiri (tanpa server, tanpa akun). Di atas daftar tampil bar
   kemajuan. Dipasang ulang saat materi unggahan disisipkan.
   ------------------------------------------------------------------ */
(function () {
  if (!/\/mata-kuliah\/[a-z0-9\-]+\.html$/.test(location.pathname) && location.pathname !== '/mata-kuliah.php') return;
  var wrap = document.querySelector('main .glos-wrap');
  if (!wrap) return;

  var KUNCI = 'dara_dibaca';
  function baca() { try { return JSON.parse(localStorage.getItem(KUNCI) || '{}') || {}; } catch (e) { return {}; } }
  function tulis(o) { try { localStorage.setItem(KUNCI, JSON.stringify(o)); } catch (e) {} }
  function idButir(li) { var a = li.querySelector('.pk-unduh') || li.querySelector('a'); return a ? (a.getAttribute('href') || '') : ''; }

  var bar = document.createElement('div');
  bar.className = 'materi-progres';
  bar.innerHTML = '<b class="materi-progres-teks"></b><span class="materi-progres-rel"><span class="materi-progres-isi"></span></span>';
  var kepala = wrap.querySelector('.section-head');
  if (kepala) kepala.appendChild(bar); else wrap.insertBefore(bar, wrap.firstChild);
  var teks = bar.querySelector('.materi-progres-teks');
  var isi = bar.querySelector('.materi-progres-isi');

  function perbarui() {
    var butir = wrap.querySelectorAll('.tl-butir');
    var dibaca = baca(), total = 0, selesai = 0;
    butir.forEach(function (li) { var id = idButir(li); if (!id) return; total++; if (dibaca[id]) selesai++; });
    var pct = total ? Math.round(selesai / total * 100) : 0;
    teks.textContent = 'Kemajuan belajar: ' + selesai + ' dari ' + total + ' materi (' + pct + '%)';
    isi.style.width = pct + '%';
    bar.hidden = total === 0;
  }

  function tandai(li) {
    li.classList.add('tl-selesai');
    var teksEl = li.querySelector('.tl-teks');
    if (teksEl && !teksEl.querySelector('.tl-selesai-tanda')) {
      var badge = document.createElement('span');
      badge.className = 'tl-selesai-tanda';
      badge.textContent = '✓ Selesai';
      var unduh = teksEl.querySelector('.pk-unduh');
      if (unduh) unduh.insertAdjacentElement('afterend', badge);
      else teksEl.appendChild(badge);
    }
  }
  function pasang() {
    var dibaca = baca();
    wrap.querySelectorAll('.tl-butir').forEach(function (li) {
      var id = idButir(li); if (!id) return;
      if (dibaca[id]) tandai(li);
      /* Tandai selesai otomatis saat materi diunduh; pengunjung tak perlu klik apa pun lagi. */
      var unduh = li.querySelector('.pk-unduh');
      if (unduh && !unduh.getAttribute('data-selesai-pasang')) {
        unduh.setAttribute('data-selesai-pasang', '1');
        unduh.addEventListener('click', function () {
          var d = baca();
          if (!d[id]) { d[id] = 1; tulis(d); }
          tandai(li);
          perbarui();
        });
      }
    });
    perbarui();
  }

  pasang();
  document.addEventListener('materi:terpasang', pasang);
})();


/* ------------------------------------------------------------------
   Rak "Semua materi kuliah": mata kuliah baru buatan admin.

   Halaman ini statis dan hanya memuat tujuh mata kuliah bawaan, padahal
   ia berjanji memajang semua mata kuliah yang materinya sudah ada. Mata
   kuliah tambahan yang sudah punya materi disisipkan dari
   materi-ringkas.php, dengan ubin nama sebagai sampul.
   ------------------------------------------------------------------ */
(function () {
  if (!/\/mata-kuliah\/(index\.html)?$/.test(location.pathname)) return;
  var rak = document.querySelector('[data-rak-baru]') || document.querySelector('.mk-rak');
  if (!rak) return;
  fetch('../materi-ringkas.php', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
    (d && d.tambahan || []).forEach(function (t) {
      if (!t || !t.slug || !(t.jml > 0)) return;
      /* mata kuliah yang sudah punya ubin sendiri di rak semester tidak diulang */
      if (document.querySelector('.mk-ubin[href="' + t.slug + '.html"]')) return;
      var a = document.createElement('a');
      a.className = 'mk-ubin'; a.href = '../mata-kuliah.php?mk=' + encodeURIComponent(t.slug);
      a.setAttribute('data-semester', d.sem_ini || '');
      var s = document.createElement('span');
      if (t.sampul) {
        s.className = 'mk-sampul';
        var im = document.createElement('img');
        im.src = '../' + t.sampul; im.alt = 'Sampul ' + (t.nama || t.slug);
        im.width = 640; im.height = 360; im.loading = 'lazy'; im.decoding = 'async';
        s.appendChild(im);
      } else {
        s.className = 'mk-sampul materi-sampul-kosong'; s.setAttribute('aria-hidden', 'true');
        var sj = document.createElement('span'); sj.className = 'materi-sampul-judul'; sj.textContent = t.nama || t.slug;
        s.appendChild(sj);
      }
      a.appendChild(s);
      var isi = document.createElement('span'); isi.className = 'mk-isi';
      var b = document.createElement('b'); b.textContent = t.nama || t.slug; isi.appendChild(b);
      var k = document.createElement('span'); k.className = 'mk-kode'; k.textContent = 'Semester ' + (d.sem_ini || '') + ' · baru'; isi.appendChild(k);
      var st = document.createElement('span'); st.className = 'mk-status'; st.textContent = t.jml + ' materi siap unduh'; isi.appendChild(st);
      a.appendChild(isi);
      rak.insertBefore(a, rak.firstChild);   /* yang baru di depan */
      var grup = rak.closest('.mk-grup');
      if (grup) grup.hidden = false;
    });
    if (typeof window.mkSaring === 'function') window.mkSaring();
  }).catch(function () {});
})();

/* Tata letak lebar: navigasi "Di halaman ini" menempel di samping pada layar lebar.
   Dibangun dari judul bagian (h2) halaman; halaman paper, kisi materi, glosarium, admin,
   dan halaman masuk dilewati karena punya tata letak sendiri. */
(function () {
  var wadah = document.querySelector('.ak-halaman');
  var main = wadah && wadah.querySelector('main.ak-utama');
  if (!main || document.querySelector('.paper-body, .admin-band, .masuk-panggung, .mk-rak, .glos-item, .tj-tata')) return;
  var lewati = /^(Lanjut membaca|Tanya jawab|Rujukan)$/i;
  var judul = Array.prototype.filter.call(main.querySelectorAll('h2'), function (h) {
    return !h.closest('aside, .lanjut, .dp-rujukan, .sr-only, .hal-hero') && !h.classList.contains('sr-only') && !lewati.test(h.textContent.trim());
  });
  if (judul.length < 3) return;
  var dipakai = {};
  var butir = judul.map(function (h) {
    var sasaran = h.closest('section[id]') || h;
    if (!sasaran.id) {
      var dasar = h.textContent.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '') || 'bagian';
      var id = dasar, n = 2; while (document.getElementById(id) || dipakai[id]) id = dasar + '-' + n++;
      sasaran.id = id;
    }
    dipakai[sasaran.id] = 1;
    return { el: sasaran, teks: h.textContent.trim() };
  });
  var rel = document.createElement('aside');
  rel.className = 'ak-rel'; rel.setAttribute('aria-label', 'Di halaman ini');
  rel.innerHTML = '<p class="ak-rel-judul">Di halaman ini</p><ol>' + butir.map(function (b) {
    var t = document.createElement('span'); t.textContent = b.teks;
    return '<li><a href="#' + b.el.id + '">' + t.innerHTML + '</a></li>';
  }).join('') + '</ol><a class="ak-rel-atas" href="#konten">Kembali ke atas</a>';
  wadah.classList.add('dk');
  wadah.appendChild(rel);
  var tautan = rel.querySelectorAll('ol a');
  if (!('IntersectionObserver' in window)) return;
  var io = new IntersectionObserver(function (isi) {
    isi.forEach(function (e) {
      if (!e.isIntersecting) return;
      tautan.forEach(function (a) { a.classList.toggle('aktif', a.getAttribute('href') === '#' + e.target.id); });
    });
  }, { rootMargin: '-90px 0px -65% 0px' });
  butir.forEach(function (b) { io.observe(b.el); });
})();

/* Sentuhan modern: muncul halus saat digulir, sorotan cahaya mengikuti kursor,
   dan bayangan bilah navigasi saat halaman digulir. Semua dimatikan bila
   pengguna memilih gerak dikurangi. */
/* Tanda "Baru" kedaluwarsa: elemen ber-data-baru-hingga="YYYY-MM-DD" dihapus setelah tanggal itu lewat */
(function () {
  var kini = new Date();
  document.querySelectorAll('[data-baru-hingga]').forEach(function (e) {
    var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(e.getAttribute('data-baru-hingga') || '');
    if (m && kini > new Date(+m[1], +m[2] - 1, +m[3], 23, 59, 59)) e.remove();
  });
})();

(function () {
  var gerakKurang = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  var bar = document.querySelector('.ak-bar');
  if (bar) {
    var cek = function () { bar.classList.toggle('tergulir', window.scrollY > 8); };
    window.addEventListener('scroll', cek, { passive: true }); cek();
  }
  if (gerakKurang) return;
  if ('IntersectionObserver' in window) {
    var SASARAN = '.ubin, .b2-jalur-k, .mb-kartu, .b2-langkah li, .td-kartu, .pb-kartu, .hook-item, .karya-kartu, .kp-kartu, .b2-angka > div, .lanjut li, .dp-tahap, .card, .rs-kartu, .kolab, .mbaru-ubin, .tp-daftar li, .ws-ubin, .book, .dp-unduh-kartu';
    var el = Array.prototype.slice.call(document.querySelectorAll(SASARAN));
    var io = new IntersectionObserver(function (isi) {
      isi.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('tampak'); io.unobserve(e.target); } });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });
    el.forEach(function (x) {
      var r = x.getBoundingClientRect();
      if (r.top < window.innerHeight * 0.92) return;   /* yang sudah terlihat saat dibuka tidak dianimasikan */
      var urut = Array.prototype.indexOf.call(x.parentElement.children, x) % 4;
      x.style.transitionDelay = (urut * 70) + 'ms';
      x.classList.add('tampak-awal'); io.observe(x);
    });
  }
  var sorot = document.querySelectorAll('.ubin, .b2-jalur-k');
  Array.prototype.forEach.call(sorot, function (k) {
    k.classList.add('sorot-kursor');
    if (getComputedStyle(k).position === 'static') k.style.position = 'relative';
    k.addEventListener('pointermove', function (e) {
      var r = k.getBoundingClientRect();
      k.style.setProperty('--mx', (e.clientX - r.left) + 'px'); k.style.setProperty('--my', (e.clientY - r.top) + 'px');
    });
  });
})();
/* ------------------------------------------------------------------
   Saring tahun pada rak karya: setiap wadah [data-saring-tahun] yang anaknya
   bertanda data-tahun mendapat deretan tombol tahun. Tombol dibangun dari data,
   jadi tahun baru ikut muncul sendiri. Pilihan tersimpan di alamat (?tahun=).
   ------------------------------------------------------------------ */
(function () {
  var rak = [].slice.call(document.querySelectorAll('[data-saring-tahun]'));
  if (!rak.length) return;
  var awal = (location.search.match(/[?&]tahun=(\d{4})/) || [])[1] || '';
  rak.forEach(function (r) {
    var butir = [].slice.call(r.querySelectorAll(':scope > [data-tahun]'));
    var hitung = {};
    butir.forEach(function (b) { var t = b.getAttribute('data-tahun'); hitung[t] = (hitung[t] || 0) + 1; });
    var tahun = Object.keys(hitung).sort().reverse();
    if (tahun.length < 2) return;
    var jenis = r.getAttribute('data-saring-tahun') || 'karya';
    var bar = document.createElement('div');
    bar.className = 'ks-tahun saring-tahun';
    bar.setAttribute('role', 'group');
    bar.setAttribute('aria-label', 'Saring ' + jenis + ' menurut tahun');
    var tb = function (t, label, n) { return '<button type="button" data-th="' + t + '" aria-pressed="false">' + label + '<b>' + n + '</b></button>'; };
    bar.innerHTML = tb('', 'Semua', butir.length) + tahun.map(function (t) { return tb(t, t, hitung[t]); }).join('');
    r.parentNode.insertBefore(bar, r);
    var tombol = [].slice.call(bar.querySelectorAll('button'));
    function terap(t) {
      butir.forEach(function (b) { b.hidden = !!t && b.getAttribute('data-tahun') !== t; });
      tombol.forEach(function (x) { x.setAttribute('aria-pressed', String(x.getAttribute('data-th') === t)); });
    }
    tombol.forEach(function (x) { x.addEventListener('click', function () { terap(x.getAttribute('data-th')); }); });
    terap(hitung[awal] ? awal : '');
  });
})();
/* Tabel lebar (lebih dari dua kolom) diberi label per sel, supaya di HP bisa ditumpuk menjadi kartu. */
(function () {
  [].forEach.call(document.querySelectorAll('main table'), function (t) {
    var kepala = t.querySelectorAll('thead th');
    if (kepala.length < 3 || t.closest('.slide, .sd-slide') || t.classList.contains('dampak-tabel')) return;
    var label = [].map.call(kepala, function (th) { return th.textContent.replace(/\s+/g, ' ').trim(); });
    [].forEach.call(t.querySelectorAll('tbody tr'), function (tr) {
      [].forEach.call(tr.children, function (td, i) { if (label[i] && !td.hasAttribute('data-label')) td.setAttribute('data-label', label[i]); });
    });
    t.classList.add('tabel-tumpuk');
  });
})();

/* ------------------------------------------------------------------
   Halaman mata kuliah (gelombang 3): panel samping berisi kemajuan belajar
   dan lompat ke pertemuan, penanda nomor pertemuan yang terlewati, dan
   satu tanda "Baru" bila seluruh materi mata kuliah itu baru.
   Dibangun ulang saat materi unggahan masuk atau tab semester berganti.
   ------------------------------------------------------------------ */
(function () {
  var cocok = location.pathname.match(/\/mata-kuliah\/([a-z0-9\-]+)\.html$/);
  if (!cocok || cocok[1] === 'index') return;
  var wrap = document.querySelector('main .glos-wrap');
  if (!wrap || !wrap.querySelector('.tl')) return;
  var kepala = wrap.querySelector('.section-head');
  wrap.classList.add('mk-tata');

  var panel = document.createElement('aside');
  panel.className = 'mk-panel';
  panel.setAttribute('aria-label', 'Navigasi materi');
  panel.innerHTML = '<div class="mkp-blok mkp-maju"></div>' +
    '<div class="mkp-blok mkp-lompat-blok"><p class="mkp-judul">Lompat ke pertemuan</p><nav class="mkp-lompat" aria-label="Lompat ke pertemuan"></nav></div>';
  var maju = panel.querySelector('.mkp-maju');
  var progres = wrap.querySelector('.materi-progres');
  if (progres) maju.appendChild(progres); else maju.remove();
  var kuis = document.querySelector('main aside.lanjut a[href*="kuis.html"]');
  if (kuis) {
    var bk = document.createElement('div'); bk.className = 'mkp-blok';
    var ak = document.createElement('a'); ak.className = 'mkp-kuis'; ak.href = kuis.getAttribute('href');
    ak.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 11l3 3 8-8"/><path d="M20 12v7a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h9"/></svg><span></span>';
    ak.querySelector('span').textContent = kuis.textContent;
    bk.appendChild(ak); panel.appendChild(bk);
  }
  var nav = panel.querySelector('.mkp-lompat');

  function nomor(li) {
    var t = ((li.querySelector('.tl-no') || {}).textContent || '').trim();
    var x = /^P(\d+)$/.exec(t); return x ? +x[1] : null;
  }
  function terlihat(li) { var p = li.closest('.sem-panel'); return !p || !p.hidden; }
  function labelJeda(a, b) { return a === b ? 'P' + a : (b - a === 1 ? 'P' + a + ' dan P' + b : 'P' + a + ' sampai P' + b); }
  var pengamat = null;

  function bangun() {
    if (kepala && panel.previousElementSibling !== kepala) kepala.after(panel);
    else if (!kepala && !panel.parentNode) wrap.insertBefore(panel, wrap.firstChild);

    /* nomor pertemuan yang terlewati */
    [].forEach.call(wrap.querySelectorAll('.tl-jeda'), function (e) { e.remove(); });
    [].forEach.call(wrap.querySelectorAll('.tl'), function (ol) {
      var lalu = null;
      [].slice.call(ol.children).forEach(function (li) {
        if (!li.classList.contains('tl-butir')) return;
        var n = nomor(li);
        if (lalu !== null && n !== null && n - lalu > 1) {
          var j = document.createElement('li'); j.className = 'tl-jeda';
          j.textContent = 'Tidak ada materi untuk ' + labelJeda(lalu + 1, n - 1);
          ol.insertBefore(j, li);
        }
        if (n !== null) lalu = n;
      });
      /* seluruh materi baru: tanda per butir disembunyikan, cukup satu di judul */
      var butir = ol.querySelectorAll(':scope > .tl-butir');
      var baru = ol.querySelectorAll(':scope > .tl-butir .tanda-baru');
      ol.classList.toggle('tl-semua-baru', butir.length > 1 && baru.length === butir.length);
    });
    var semua = wrap.querySelector('.tl-semua-baru');
    var h2 = kepala && kepala.querySelector('h2');
    if (semua && h2 && !h2.querySelector('.mkp-baru')) {
      var contoh = semua.querySelector('.tanda-baru');
      var t = document.createElement('span'); t.className = 'tanda-baru mkp-baru'; t.textContent = 'Semua materi baru';
      if (contoh && contoh.getAttribute('data-baru-hingga')) t.setAttribute('data-baru-hingga', contoh.getAttribute('data-baru-hingga'));
      h2.appendChild(t);
    }

    /* lompat ke pertemuan */
    nav.innerHTML = '';
    var daftar = [].filter.call(wrap.querySelectorAll('.tl-butir'), terlihat);
    var sudah = {};
    daftar.forEach(function (li, i) {
      var n = nomor(li);
      if (!li.id) {
        var dasar = n !== null ? 'pertemuan-' + n : 'materi-' + (i + 1), id = dasar, k = 2;
        while (document.getElementById(id)) id = dasar + '-' + (k++);
        li.id = id;
      }
      var label = ((li.querySelector('.tl-no') || {}).textContent || String(i + 1)).trim();
      if (sudah[label]) { if (!li.classList.contains('tl-selesai')) sudah[label].classList.remove('selesai'); return; }
      var a = document.createElement('a');
      sudah[label] = a;
      a.href = '#' + li.id;
      a.textContent = ((li.querySelector('.tl-no') || {}).textContent || String(i + 1)).trim();
      var judul = li.querySelector('.tl-teks b'); if (judul) a.title = judul.textContent;
      if (li.classList.contains('tl-selesai')) a.classList.add('selesai');
      nav.appendChild(a);
    });
    panel.querySelector('.mkp-lompat-blok').hidden = daftar.length < 2;

    /* sorot pertemuan yang sedang dibaca */
    if (pengamat) pengamat.disconnect();
    if ('IntersectionObserver' in window && daftar.length > 1) {
      pengamat = new IntersectionObserver(function (isi) {
        isi.forEach(function (e) {
          if (!e.isIntersecting) return;
          var label = ((e.target.querySelector('.tl-no') || {}).textContent || '').trim();
          [].forEach.call(nav.children, function (a) { a.classList.toggle('kini', a === sudah[label]); });
        });
      }, { rootMargin: '-30% 0px -60% 0px' });
      daftar.forEach(function (li) { pengamat.observe(li); });
    }
  }

  bangun();
  document.addEventListener('materi:terpasang', function () { setTimeout(bangun, 0); });
  document.addEventListener('click', function (e) {
    if (e.target.closest('.sem-tab')) setTimeout(bangun, 0);
    else if (e.target.closest('.tl-butir .pk-unduh')) setTimeout(bangun, 60);
  });
})();

/* ------------------------------------------------------------------
   Halaman bedah paper (gelombang 3): isi dikelompokkan per bagian
   bernomor, tiga bagian inti argumen diberi kartu sorotan, kontribusi
   dipecah per paragraf, dan kotak akses dibuat seragam untuk paper
   berlangganan maupun akses terbuka. Kata-kata tidak diubah.
   ------------------------------------------------------------------ */
(function () {
  var prose = document.querySelector('.paper-body > .prose');
  if (!prose || prose.classList.contains('pb-tata')) return;
  var bagian = null, n = 0;
  [].slice.call(prose.children).forEach(function (e) {
    if (e.tagName === 'H2') {
      bagian = document.createElement('section');
      bagian.className = 'pb-bagian';
      bagian.setAttribute('data-bagian', e.id || '');
      prose.insertBefore(bagian, e);
      var no = document.createElement('span'); no.className = 'pb-no'; no.setAttribute('aria-hidden', 'true');
      no.textContent = String(++n).padStart(2, '0');
      e.insertBefore(no, e.firstChild);
    }
    if (bagian) bagian.appendChild(e);
  });
  prose.classList.add('pb-tata');
  ['research-gap', 'problem-statement', 'novelty'].forEach(function (id) {
    var s = prose.querySelector('.pb-bagian[data-bagian="' + id + '"]'); if (s) s.classList.add('pb-sorot');
  });
  var akses = prose.querySelector('.pb-bagian[data-bagian="akses"]');
  if (akses) {
    var kartu = document.createElement('div');
    var tertutup = !!akses.querySelector('.access-note');
    kartu.className = 'pb-akses ' + (tertutup ? 'pb-akses-tutup' : 'pb-akses-buka');
    var ikon = document.createElement('span'); ikon.className = 'pb-akses-ikon'; ikon.setAttribute('aria-hidden', 'true');
    ikon.innerHTML = tertutup
      ? '<svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>'
      : '<svg viewBox="0 0 24 24"><rect x="4" y="11" width="16" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 7.5-2"/></svg>';
    var isi = document.createElement('div'); isi.className = 'pb-akses-isi';
    [].slice.call(akses.children).forEach(function (e) { if (e.tagName !== 'H2') isi.appendChild(e); });
    kartu.appendChild(ikon); kartu.appendChild(isi); akses.appendChild(kartu);
  }
  var toc = document.querySelector('.paper-body > .toc');
  if (toc) toc.classList.add('pb-toc');
})();

/* GELOMBANG 7: cetak. Semua akordion dibuka dan tema dipaksa terang selama
   mencetak, lalu dikembalikan seperti semula. */
(function () {
  var dibuka = [], tema = null;
  window.addEventListener('beforeprint', function () {
    document.querySelectorAll('details:not([open])').forEach(function (d) { d.open = true; dibuka.push(d); });
    tema = document.documentElement.getAttribute('data-theme');
    if (tema === 'dark') document.documentElement.setAttribute('data-theme', 'light');
  });
  window.addEventListener('afterprint', function () {
    dibuka.forEach(function (d) { d.open = false; });
    dibuka = [];
    if (tema === 'dark') document.documentElement.setAttribute('data-theme', 'dark');
  });
})();

/* ------------------------------------------------------------------
   Jumlah materi di daftar mata kuliah (beranda dan Semua materi kuliah).

   Angka di HTML hanya menghitung materi bawaan. Materi yang diunggah
   lewat panel ditambahkan di sini, supaya angkanya sama dengan halaman
   mata kuliahnya.
   ------------------------------------------------------------------ */
(function () {
  var kartu = [].slice.call(document.querySelectorAll('.mb-kartu, .tm-mk a, .mk-ubin'));
  if (!kartu.length) return;
  var dalam = /\/mata-kuliah\//.test(location.pathname), statis = {};
  kartu.forEach(function (a) { var m = (a.getAttribute('href') || '').match(/([a-z0-9\-]+)\.html$/); if (m) statis[m[1]] = 1; });
  fetch((dalam ? '../' : '') + 'materi-ringkas.php', { cache: 'no-store' }).then(function (r) { return r.json(); }).then(function (d) {
    var kuliah = (d && d.kuliah) || {};
    function jumlah(slug) { var k = kuliah[slug] || {}; return Object.keys(k).reduce(function (n, s) { return n + (k[s] || 0); }, 0); }
    kartu.forEach(function (a) {
      var m = (a.getAttribute('href') || '').match(/([a-z0-9\-]+)\.html$/), n = m ? jumlah(m[1]) : 0;
      if (!n) return;
      var t = a.querySelector('.mb-jml, .mk-status, small');
      if (t) t.textContent = (parseInt(t.textContent, 10) + n) + ' materi siap unduh';
      var k = a.querySelector('.mk-kode, .mb-meta');
      if (k) k.textContent = k.textContent.replace(/Semester (\d+)/, function (_, s) {
        var semua = [s]; Object.keys(kuliah[m[1]]).forEach(function (x) { if (semua.indexOf(x) < 0) semua.push(x); });
        return 'Semester ' + semua.sort().join(' & ');
      });
    });
    var jm = document.querySelector('[data-jml-materi]'), jk = document.querySelector('[data-jml-mk]');
    if (jm) jm.textContent = parseInt(jm.textContent, 10) + Object.keys(kuliah).reduce(function (n, s) { return n + jumlah(s); }, 0);
    if (jk) jk.textContent = parseInt(jk.textContent, 10) + (d.tambahan || []).filter(function (t) { return t && t.jml > 0 && !statis[t.slug]; }).length;
  }).catch(function () {});
})();

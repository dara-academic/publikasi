/* Tanya situs: asisten pencarian tanpa AI.
   Pertanyaan pengunjung dicocokkan dengan daftar pertanyaan umum (tanya.json)
   dan indeks isi situs (cari.json), lalu dijawab singkat dengan tautan ke
   halaman yang paling relevan. Pencocokan berjalan di peramban. Teks
   pertanyaan yang diketik (bukan tombol saran) dicatat tanpa identitas lewat
   tanya-catat.php, bersama tanda terjawab atau tidak, supaya Dara tahu isi
   apa yang paling dicari dan belum tersedia. */
(function () {
  'use strict';
  if (window.__tanyaSitus) return;
  window.__tanyaSitus = true;

  var skrip = document.currentScript;
  var AKAR = skrip ? new URL('../', skrip.src).href : (location.origin + '/');
  var KUNCI = 'tanya-situs-log';

  var BUANG = ('apa apakah bagaimana gimana gmn cara caranya yang di ke dari untuk utk buat saya aku sy kami kita bisa dapat ada adakah mau ingin pengen ' +
    'tentang soal mengenai dong ya yah kak bu ibu pak bapak min admin ini itu dan atau dengan dgn mana dimana kapan siapa berapa adalah ' +
    'nya kah lah sih deh tolong mohon minta info informasi cari mencari lihat melihat halaman situs website web dr dara despinur bisakah ' +
    'apa saja seperti juga sudah belum akan harus perlu boleh tidak gak nggak tdk the of and to in for a an is').split(' ');
  var STOP = {};
  BUANG.forEach(function (w) { STOP[w] = 1; });

  function rata(s) {
    return (s || '').toLowerCase()
      .normalize('NFD').replace(/[̀-ͯ]/g, '')
      .replace(/[^a-z0-9\s-]/g, ' ').replace(/-/g, ' ')
      .replace(/\s+/g, ' ').trim();
  }
  function akar(w) {
    if (w.length > 6) w = w.replace(/(nya|kah|lah|pun)$/, '');
    if (w.length > 6) w = w.replace(/(kan|an)$/, '');
    return w;
  }
  function token(s) {
    return rata(s).split(' ').filter(function (w) { return w && !STOP[w] && (w.length > 1 || /\d/.test(w)); }).map(akar);
  }
  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; });
  }
  function alamat(u) {
    return /^(https?:|mailto:)/.test(u) ? u : AKAR + u;
  }

  /* ---------- data ---------- */
  var NIAT = null, INDEKS = null, ISTILAH = [], KAMUS = {}, muat = null;
  function siapkan() {
    if (muat) return muat;
    muat = Promise.all([
      fetch(AKAR + 'assets/tanya.json').then(function (r) { return r.json(); }).catch(function () { return []; }),
      fetch(AKAR + 'assets/cari.json').then(function (r) { return r.json(); }).catch(function () { return []; }),
      fetch(AKAR + 'assets/istilah.json').then(function (r) { return r.json(); }).catch(function () { return []; })
    ]).then(function (h) {
      NIAT = h[0].map(function (n) {
        return { n: n, frasa: n.kata.map(function (k) { return { r: ' ' + rata(k) + ' ', t: token(k) }; }) };
      });
      ISTILAH = h[2].map(function (x) {
        return { x: x, f: [x.i].concat(x.a.split(',')).map(rata).filter(Boolean), d: ' ' + rata(x.d) + ' ' };
      });
      [].concat(h[0].map(function (n) { return n.kata.join(' '); }), h[1].map(function (b) { return b.j + ' ' + b.t; }),
        h[2].map(function (x) { return x.i + ' ' + x.a + ' ' + x.d; })).forEach(function (s) {
        rata(s).split(' ').forEach(function (w) { if (w.length > 3) KAMUS[w] = (KAMUS[w] || 0) + 1; });
      });
      INDEKS = h[1].map(function (b) {
        return { b: b, j: set(token(b.j)), k: set(token(b.k)), r: set(token(b.r)), t: set(token(b.t)) };
      });
    });
    return muat;
  }
  function set(arr) { var o = {}; arr.forEach(function (w) { o[w] = 1; }); return o; }
  function ada(s, w) {
    if (s[w]) return 1;
    if (w.length < 4) return 0;
    for (var k in s) { if (k.length >= 4 && (k.indexOf(w) === 0 || w.indexOf(k) === 0)) return 0.7; }
    return 0;
  }

  /* ---------- pencocokan ---------- */
  function cocokNiat(q, qt) {
    var rq = ' ' + rata(q) + ' ', terbaik = null, nilai = 0;
    var tutupTerbaik = {};
    NIAT.forEach(function (x) {
      var skor = [], tutup = {};
      x.frasa.forEach(function (f) {
        var v = 0;
        if (rq.indexOf(f.r) > -1) v = 1 + 2 * Math.max(1, f.t.length);
        else if (f.t.length > 1 && f.t.every(function (w) { return qt.indexOf(w) > -1; })) v = 2 * f.t.length;
        if (v) { skor.push(v); f.t.forEach(function (w) { tutup[w] = 1; }); }
      });
      if (!skor.length) return;
      skor.sort(function (a, b) { return b - a; });
      /* frasa terpanjang yang cocok menentukan; frasa lain hanya penambah kecil,
         supaya "daftar bimbingan skripsi" jatuh ke niat pendaftaran, bukan niat umum */
      var s = skor[0] + 0.3 * skor.slice(1).reduce(function (a, b) { return a + b; }, 0);
      if (s > nilai) { nilai = s; terbaik = x.n; tutupTerbaik = tutup; }
    });
    if (nilai < 3) return null;
    var cakup = qt.length ? qt.filter(function (w) { return tutupTerbaik[w]; }).length / qt.length : 1;
    return { n: terbaik, s: nilai, cakup: cakup };
  }
  function cariHalaman(qt, q) {
    var ke = /\b(?:pertemuan|minggu|p)\s?(?:ke\s?)?0?(\d{1,2})\b/.exec(rata(q || ''));
    if (!qt.length) return [];
    var hasil = [];
    INDEKS.forEach(function (x) {
      var s = 0, kena = 0;
      qt.forEach(function (w) {
        var a = Math.max(ada(x.j, w) * 4, ada(x.k, w) * 2, ada(x.r, w) * 2, ada(x.t, w));
        if (a > 0) kena++;
        s += a;
      });
      if (kena / qt.length < 0.5) return;
      s *= kena / qt.length;
      if (/\/p\d+[a-z]?-\d+\.html$/.test(x.b.u)) s *= 0.85;
      /* "pertemuan 3": halaman pertemuan itu didahulukan */
      if (ke && new RegExp('/p0?' + ke[1] + '[a-z]?-\\d+\\.html$').test(x.b.u)) s *= 1.8;
      hasil.push({ b: x.b, s: s });
    });
    hasil.sort(function (a, b) { return b.s - a.s; });
    return hasil.filter(function (h) { return h.s >= 2.5; }).slice(0, 3);
  }
  function judul(b) { return b.j.replace(/, (Dr\. )?Despinur Dara$/, '').replace(/, Karya Dr\. Despinur Dara$/, ''); }

  /* salah ketik: kata yang tidak dikenal situs diganti kata terdekatnya */
  function betulkan(q) {
    if (!window.jarakKata) return q;
    return rata(q).split(' ').map(function (w) {
      if (w.length < 4 || STOP[w] || KAMUS[w] || KAMUS[akar(w)]) return w;
      var terbaik = w, skor = 0, batas = w.length >= 8 ? 2 : 1;
      for (var k in KAMUS) {
        if (k.charAt(0) !== w.charAt(0)) continue;
        var n = window.jarakKata(w, k);
        if (n <= batas && (3 - n) * 100000 + KAMUS[k] > skor) { skor = (3 - n) * 100000 + KAMUS[k]; terbaik = k; }
      }
      return terbaik;
    }).join(' ');
  }
  /* "apa itu desk reject": definisi dari Glosarium dijawab langsung */
  function cocokIstilah(q) {
    var r = rata(q), inti = r.replace(/^(tolong |mohon )?(jelaskan |apa(kah)? (itu|arti(nya)?|maksud(nya)?|yang dimaksud( dengan)?|pengertian|beda(nya)?) |(arti|maksud|definisi|pengertian|istilah)( dari| kata| istilah)? )/, '')
      .replace(/ (itu apa|artinya apa|maksudnya apa|apa artinya|apa maksudnya|apa itu|apa sih|artinya|maksudnya|itu)$/, '').trim();
    var tanyaArti = inti !== r, dapat = null, panjang = 0;
    ISTILAH.forEach(function (s) {
      s.f.forEach(function (f) {
        if (inti === f ? (tanyaArti || f.indexOf(' ') > 0) : (tanyaArti && (' ' + inti + ' ').indexOf(' ' + f + ' ') > -1)) {
          if (f.length > panjang) { panjang = f.length; dapat = s.x; }
        }
      });
    });
    return dapat;
  }
  function kartuIstilah(x) {
    return '<p><b>' + esc(x.i) + '</b>' + (x.a ? ' (' + esc(x.a) + ')' : '') + '. ' + esc(x.d) + '</p>' +
      '<div class="tanya-tautan"><a href="' + esc(alamat('glosarium.html#' + x.u)) + '">Lihat di Glosarium</a></div>';
  }

  var hasilTerakhir = 'kosong';
  function jawab(q) {
    hasilTerakhir = 'kosong';
    q = betulkan(q);
    var istilah = cocokIstilah(q);
    if (istilah) { hasilTerakhir = 'niat'; return kartuIstilah(istilah); }
    var qt = token(q), n = cocokNiat(q, qt), hal = cariHalaman(qt, q);
    if (n && n.n.id === 'salam' && qt.length > 2 && hal.length) n = null;
    var html = '';
    /* pertanyaan spesifik ("materi kepemimpinan"): halaman yang judulnya cocok didahulukan */
    if (n && n.n.id !== 'salam' && n.cakup <= 0.5 && hal.length && hal[0].s >= 5) {
      hasilTerakhir = 'halaman';
      html = '<p>Ini halaman yang paling cocok dengan pertanyaan Anda:</p>' + kartu(hal);
      var sisa = n.n.tautan.filter(function (t) { return !hal.some(function (h) { return h.b.u === t[1].split('#')[0]; }); });
      if (sisa.length) html += '<p class="tanya-sub">Lihat juga</p><div class="tanya-tautan">' + sisa.map(function (t) {
        return '<a href="' + esc(alamat(t[1])) + '">' + esc(t[0]) + '</a>';
      }).join('') + '</div>';
      return html;
    }
    if (n) {
      hasilTerakhir = 'niat';
      html += '<p>' + esc(n.n.jawab).replace(/dara@unj\.ac\.id/g, '<a href="mailto:dara@unj.ac.id">dara@unj.ac.id</a>') + '</p>';
      var dipakai = {};
      if (n.n.tautan.length) {
        html += '<div class="tanya-tautan">' + n.n.tautan.map(function (t) {
          dipakai[t[1].split('#')[0]] = 1;
          return '<a href="' + esc(alamat(t[1])) + '">' + esc(t[0]) + '</a>';
        }).join('') + '</div>';
      }
      var lain = hal.filter(function (h) { return !dipakai[h.b.u] && h.s >= 4; }).slice(0, 2);
      if (lain.length && n.n.id !== 'salam') html += '<p class="tanya-sub">Halaman terkait</p>' + kartu(lain);
      return html;
    }
    if (hal.length) { hasilTerakhir = 'halaman'; }
    if (hal.length) return '<p>Ini halaman yang paling cocok dengan pertanyaan Anda:</p>' + kartu(hal);
    var sebut = qt.length && ISTILAH.filter(function (s) { return qt.every(function (w) { return s.d.indexOf(' ' + w) > -1; }); })[0];
    if (sebut) { hasilTerakhir = 'halaman'; return '<p>Dibahas di Glosarium, pada istilah berikut:</p>' + kartuIstilah(sebut.x); }
    return '<p>Saya belum menemukan halaman yang cocok. Coba kata kunci lain, misalnya nama mata kuliah, "bimbingan skripsi", atau "memilih jurnal". ' +
      'Untuk pertanyaan pribadi, hubungi Dr. Dara lewat surel <a href="mailto:dara@unj.ac.id">dara@unj.ac.id</a>.</p>';
  }
  function kartu(arr) {
    return '<div class="tanya-kartu">' + arr.map(function (h) {
      return '<a href="' + esc(alamat(h.b.u)) + '"><small>' + esc(h.b.k) + '</small><b>' + esc(judul(h.b)) + '</b><span>' + esc(h.b.r) + '</span></a>';
    }).join('') + '</div>';
  }

  /* ---------- tampilan ---------- */
  var SARAN = ['Cara daftar bimbingan', 'Materi kuliah', 'Memilih jurnal Scopus', 'Template balasan reviewer', 'Kontak Dr. Dara'];
  var tombol, panel, log, isian, terbuka = false;

  function bangun() {
    tombol = document.createElement('button');
    tombol.type = 'button';
    tombol.className = 'tanya-tombol';
    tombol.setAttribute('aria-expanded', 'false');
    tombol.setAttribute('aria-controls', 'tanya-panel');
    tombol.setAttribute('aria-label', 'Tanya isi situs');
    tombol.innerHTML = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true"><path fill="currentColor" d="M4 4h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H9l-4.6 3.5A.9.9 0 0 1 3 20.8V6a2 2 0 0 1 1-2zm4 6.2a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6zm4 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6zm4 0a1.3 1.3 0 1 0 0 2.6 1.3 1.3 0 0 0 0-2.6z"/></svg><span>Tanya</span>';

    panel = document.createElement('section');
    panel.id = 'tanya-panel';
    panel.className = 'tanya-panel';
    panel.setAttribute('role', 'dialog');
    panel.setAttribute('aria-label', 'Tanya isi situs');
    panel.hidden = true;
    panel.innerHTML =
      '<header class="tanya-kepala"><div><b>Tanya situs</b><small>Jawaban diambil dari isi situs ini. Pertanyaan dicatat tanpa identitas untuk melengkapi isi.</small></div>' +
      '<button type="button" class="tanya-tutup" aria-label="Tutup">&times;</button></header>' +
      '<div class="tanya-log" role="log" aria-live="polite"></div>' +
      '<form class="tanya-form" autocomplete="off"><label class="sr-only" for="tanya-isian">Pertanyaan</label>' +
      '<input id="tanya-isian" type="text" maxlength="200" placeholder="Tulis pertanyaan Anda" enterkeyhint="send">' +
      '<button type="submit" aria-label="Kirim"><svg viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path fill="currentColor" d="M3.4 20.4 21 12 3.4 3.6 3.4 10l12.6 2-12.6 2z"/></svg></button></form>';

    document.body.appendChild(panel);
    document.body.appendChild(tombol);
    document.body.classList.add('ada-tanya');
    log = panel.querySelector('.tanya-log');
    isian = panel.querySelector('input');

    tombol.addEventListener('click', function () { terbuka ? tutup() : buka(); });
    panel.querySelector('.tanya-tutup').addEventListener('click', tutup);
    panel.querySelector('form').addEventListener('submit', function (e) {
      e.preventDefault();
      var q = isian.value.trim();
      if (q) { isian.value = ''; tanya(q); }
    });
    panel.addEventListener('keydown', function (e) { if (e.key === 'Escape') { tutup(); } });
    log.addEventListener('click', function (e) {
      var s = e.target.closest('.tanya-saran button');
      if (s) tanya(s.textContent, true);
    });

    pulihkan();
  }

  function buka() {
    terbuka = true;
    panel.hidden = false;
    tombol.setAttribute('aria-expanded', 'true');
    tombol.classList.add('aktif');
    siapkan();
    if (!log.children.length) sapa();
    log.scrollTop = log.scrollHeight;
    setTimeout(function () { isian.focus(); }, 30);
  }
  function tutup() {
    terbuka = false;
    panel.hidden = true;
    tombol.setAttribute('aria-expanded', 'false');
    tombol.classList.remove('aktif');
    tombol.focus();
  }
  function sapa() {
    tambah('bot', '<p>Halo. Saya membantu mencari informasi di situs ini, seperti bimbingan, materi kuliah, paper, dan panduan publikasi. Silakan bertanya, atau pilih salah satu:</p>' +
      '<div class="tanya-saran">' + SARAN.map(function (s) { return '<button type="button">' + esc(s) + '</button>'; }).join('') + '</div>', true);
  }
  function tambah(siapa, html, tanpaSimpan) {
    var d = document.createElement('div');
    d.className = 'tanya-pesan tanya-' + siapa;
    d.innerHTML = html;
    log.appendChild(d);
    log.scrollTop = log.scrollHeight;
    if (!tanpaSimpan) simpan(siapa, html);
  }
  /* catatan tanpa identitas: hanya teks pertanyaan dan hasil pencocokan */
  function catat(q, h) {
    try {
      if (!navigator.sendBeacon || !/^https?:$/.test(location.protocol)) return;
      var fd = new FormData(); fd.append('q', q.slice(0, 200)); fd.append('h', h);
      navigator.sendBeacon(AKAR + 'tanya-catat.php', fd);
    } catch (e) {}
  }
  function tanya(q, dariSaran) {
    tambah('saya', '<p>' + esc(q) + '</p>');
    var tunggu = document.createElement('div');
    tunggu.className = 'tanya-pesan tanya-bot tanya-tunggu';
    tunggu.innerHTML = '<span></span><span></span><span></span>';
    tunggu.setAttribute('aria-label', 'Mencari');
    log.appendChild(tunggu);
    log.scrollTop = log.scrollHeight;
    siapkan().then(function () {
      setTimeout(function () {
        tunggu.remove();
        tambah('bot', jawab(q));
        if (!dariSaran) catat(q, hasilTerakhir);
      }, 250);
    });
  }

  /* riwayat singkat bertahan selama tab terbuka, supaya percakapan tidak hilang saat pindah halaman */
  function simpan(siapa, html) {
    try {
      var a = JSON.parse(sessionStorage.getItem(KUNCI) || '[]');
      a.push([siapa, html]);
      sessionStorage.setItem(KUNCI, JSON.stringify(a.slice(-12)));
    } catch (e) { /* penyimpanan dimatikan: abaikan */ }
  }
  function pulihkan() {
    try {
      var a = JSON.parse(sessionStorage.getItem(KUNCI) || '[]');
      if (!a.length) return;
      sapa();
      a.forEach(function (p) {
        var d = document.createElement('div');
        d.className = 'tanya-pesan tanya-' + (p[0] === 'saya' ? 'saya' : 'bot');
        d.innerHTML = p[1];
        log.appendChild(d);
      });
    } catch (e) { /* abaikan */ }
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', bangun);
  else bangun();
})();

/* Dashboard monitoring bimbingan (bimbingan/progres.php).
   Data publik dibaca dari <script id="data-mon" type="application/json">:
   nama, jenjang, kelompok, judul, urutan tahap, dan label status saja. */
(function () {
  var sumber = document.getElementById('data-mon');
  if (!sumber) return;
  var D = JSON.parse(sumber.textContent);
  var MHS = D.mhs, TAHAP = D.tahap, NAMA_J = D.jenjang;
  MHS.forEach(function (m) { m.lulus = m.st === 'lulus'; m.cari = (m.n + ' ' + m.ju).toLowerCase(); });

  var $ = function (id) { return document.getElementById(id); };
  var fJ = 'semua', fS = 'semua', q = '', hal = 1, PER = 10;
  var gerakOk = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  function esc(s) {
    return String(s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }
  function inisial(n) {
    var k = String(n).trim().split(/\s+/);
    return ((k[0] || '').charAt(0) + (k[1] ? k[1].charAt(0) : '')).toUpperCase();
  }
  function angka(el, akhir, akhiran) {
    akhiran = akhiran || '';
    if (!gerakOk) { el.textContent = akhir + akhiran; return; }
    var t0 = null, awal = parseInt(el.textContent, 10) || 0;
    function tik(t) {
      if (!t0) t0 = t;
      var p = Math.min((t - t0) / 650, 1);
      el.textContent = Math.round(awal + (akhir - awal) * (1 - Math.pow(1 - p, 3))) + akhiran;
      if (p < 1) requestAnimationFrame(tik);
    }
    requestAnimationFrame(tik);
  }

  /* Tooltip: hover dan fokus papan ketik menampilkan isi yang sama. */
  var tip = document.createElement('div');
  tip.className = 'db-tip'; tip.setAttribute('role', 'tooltip'); tip.id = 'db-tip';
  document.body.appendChild(tip);
  function posisi(x, y) {
    var w = tip.offsetWidth, h = tip.offsetHeight;
    tip.style.transform = 'translate(' + Math.max(8, Math.min(x + 14, innerWidth - w - 8)) + 'px,' + Math.max(8, y - h - 12) + 'px)';
  }
  function pasangTip(el, html) {
    el.addEventListener('mouseenter', function (e) { tip.innerHTML = html; tip.classList.add('tampil'); posisi(e.clientX, e.clientY); });
    el.addEventListener('mousemove', function (e) { posisi(e.clientX, e.clientY); });
    el.addEventListener('mouseleave', function () { tip.classList.remove('tampil'); });
    el.addEventListener('focus', function () { var r = el.getBoundingClientRect(); tip.innerHTML = html; tip.classList.add('tampil'); posisi(r.left + r.width / 2, r.top); });
    el.addEventListener('blur', function () { tip.classList.remove('tampil'); });
  }

  function dalamJenjang(m) { return fJ === 'semua' || m.j === fJ; }

  function render() {
    var set = MHS.filter(function (m) { return dalamJenjang(m) && m.st !== 'tunggu'; });
    var lulus = set.filter(function (m) { return m.lulus; }).length;
    var rasio = set.length ? Math.round(lulus / set.length * 100) : 0;
    angka($('k-total'), set.length); angka($('k-jalan'), set.length - lulus);
    angka($('k-lulus'), lulus); angka($('k-rasio'), rasio, '%');
    var hit = { S1: 0, S2: 0, S3: 0 };
    set.forEach(function (m) { hit[m.j] = (hit[m.j] || 0) + 1; });
    $('k-total-ket').textContent = fJ === 'semua' ? 'S1 ' + hit.S1 + ' · S2 ' + hit.S2 + ' · S3 ' + hit.S3 : NAMA_J[fJ];
    $('k-meter').style.width = rasio + '%';

    /* Sebaran tahap per jenjang */
    var corong = $('corong'); corong.innerHTML = '';
    Object.keys(TAHAP).forEach(function (j) {
      if (fJ !== 'semua' && fJ !== j) return;
      var anggota = MHS.filter(function (m) { return m.j === j && m.st !== 'tunggu'; });
      if (!anggota.length) return;
      var per = TAHAP[j].map(function (_, i) { return anggota.filter(function (m) { return m.s - 1 === i; }).length; });
      var maks = Math.max.apply(null, per) || 1;
      var blok = document.createElement('div');
      blok.innerHTML = '<h3>' + esc(NAMA_J[j]) + ' <span>' + anggota.length + ' mahasiswa</span></h3>';
      TAHAP[j].forEach(function (lbl, i) {
        var n = per[i], akhir = i === TAHAP[j].length - 1;
        var r = document.createElement('div');
        r.className = 'db-tahap' + (akhir ? ' lulus' : '') + (n ? '' : ' nol');
        r.tabIndex = 0;
        r.setAttribute('aria-label', lbl + ': ' + n + ' mahasiswa');
        r.innerHTML = '<span class="db-tahap-nama" aria-hidden="true">' + esc(lbl) + '</span><span class="db-tahap-isi" aria-hidden="true"><b></b><span>' + n + '</span></span>';
        blok.appendChild(r);
        pasangTip(r, '<b>' + esc(lbl) + '</b><br>' + n + ' dari ' + anggota.length + ' mahasiswa ' + j + ' (' + Math.round(n / anggota.length * 100) + '%)');
        var lebar = (n / maks * 82) + '%';
        if (gerakOk) requestAnimationFrame(function () { requestAnimationFrame(function () { r.querySelector('b').style.width = lebar; }); });
        else r.querySelector('b').style.width = lebar;
      });
      corong.appendChild(blok);
    });

    /* Per kelompok angkatan */
    var grup = {};
    set.forEach(function (m) { (grup[m.k] = grup[m.k] || { j: m.j, l: 0, b: 0 })[m.lulus ? 'l' : 'b']++; });
    var kunci = Object.keys(grup).sort(function (a, b) { return grup[a].j.localeCompare(grup[b].j) || a.localeCompare(b); });
    var maksG = Math.max.apply(null, kunci.map(function (k) { return grup[k].l + grup[k].b; }).concat([1]));
    var akt = $('akt'); akt.innerHTML = '';
    kunci.forEach(function (k) {
      var g = grup[k], n = g.l + g.b;
      var d = document.createElement('div');
      d.className = 'db-akt'; d.tabIndex = 0;
      d.setAttribute('aria-label', k + ': ' + g.l + ' lulus, ' + g.b + ' berjalan');
      d.innerHTML = '<div class="db-akt-atas" aria-hidden="true"><b>' + esc(k) + '</b><span>' + g.l + ' lulus · ' + g.b + ' berjalan</span></div>' +
        '<div class="db-akt-batang" aria-hidden="true" style="width:' + (n / maksG * 100) + '%">' +
        (g.l ? '<b class="lulus" style="flex:' + g.l + '"></b>' : '') +
        (g.b ? '<b class="jalan" style="flex:' + g.b + '"></b>' : '') + '</div>';
      pasangTip(d, '<b>' + esc(k) + '</b><br>' + n + ' mahasiswa: ' + g.l + ' lulus (' + Math.round(g.l / n * 100) + '%), ' + g.b + ' berjalan');
      akt.appendChild(d);
    });
    tabel();
  }

  function tabel() {
    var baris = MHS.filter(function (m) {
      return dalamJenjang(m)
        && (fS === 'semua' || (fS === 'lulus' && m.lulus) || (fS === 'jalan' && m.st === 'jalan') || (fS === 'tunggu' && m.st === 'tunggu'))
        && (!q || m.cari.indexOf(q) !== -1);
    }).sort(function (a, b) {
      var ua = { tunggu: 0, jalan: 1, lulus: 2 };
      return (ua[a.st] - ua[b.st]) || (b.s / b.t - a.s / a.t) || a.n.localeCompare(b.n);
    });
    var total = Math.max(1, Math.ceil(baris.length / PER));
    if (hal > total) hal = total;
    var awal = (hal - 1) * PER;
    $('t-badan').innerHTML = baris.slice(awal, awal + PER).map(function (m) {
      var bar = '';
      for (var i = 0; i < m.t; i++) bar += '<i class="' + (i < m.s ? 'isi' : '') + '"></i>';
      var kls = m.lulus ? ' lulus' : (m.st === 'tunggu' ? ' tunggu' : '');
      return '<tr><td><div class="db-mhs"><span class="db-av' + kls + '" aria-hidden="true">' + esc(inisial(m.n)) + '</span><span>' + esc(m.n) +
        '<small>' + esc(NAMA_J[m.j] || m.j) + '<span class="db-kel-hp"> · ' + esc(m.k.replace(/^(Skripsi|Tesis S2|Disertasi S3)\s*/, '') || m.k) + '</span></small>' + (m.ju ? '<small class="db-judul" title="' + esc(m.ju) + '">' + esc(m.ju) + '</small>' : '') + '</span></div></td>' +
        '<td>' + esc(m.k.replace(/^(Skripsi|Tesis S2|Disertasi S3)\s*/, '') || m.k) + '</td>' +
        '<td>' + (m.t ? '<div class="db-maju"><div class="db-maju-bar' + kls + '" role="img" aria-label="Tahap ' + m.s + ' dari ' + m.t + '">' + bar + '</div><span>' + m.s + '/' + m.t + '</span></div>' : '') + '</td>' +
        '<td><span class="db-pil' + kls + '">' + esc(m.l) + '</span></td></tr>';
    }).join('') || '<tr><td colspan="4">Tidak ada mahasiswa yang cocok.</td></tr>';
    $('t-hasil').textContent = baris.length ? (awal + 1) + '–' + Math.min(awal + PER, baris.length) + ' dari ' + baris.length + ' mahasiswa' : 'Tidak ada yang cocok';
    $('t-hal').textContent = 'Halaman ' + hal + ' dari ' + total;
    $('t-mundur').disabled = hal <= 1;
    $('t-maju').disabled = hal >= total;
  }

  function pasangSeg(id, atr, set) {
    var tombol = document.querySelectorAll('#' + id + ' button');
    Array.prototype.forEach.call(tombol, function (b) {
      b.addEventListener('click', function () {
        Array.prototype.forEach.call(tombol, function (x) { x.setAttribute('aria-pressed', x === b ? 'true' : 'false'); });
        hal = 1; set(b.getAttribute('data-' + atr));
      });
    });
  }
  pasangSeg('seg-jenjang', 'j', function (v) { fJ = v; render(); });
  pasangSeg('seg-status', 's', function (v) { fS = v; tabel(); });
  $('cari').addEventListener('input', function (e) { q = e.target.value.toLowerCase().trim(); hal = 1; tabel(); });
  $('t-mundur').addEventListener('click', function () { hal--; tabel(); });
  $('t-maju').addEventListener('click', function () { hal++; tabel(); });

  /* Tema: sama dengan situs (localStorage 'tema'). */
  var tTema = $('tema');
  if (tTema) tTema.addEventListener('click', function () {
    var r = document.documentElement, baru = r.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
    if (baru === 'dark') r.setAttribute('data-theme', 'dark'); else r.removeAttribute('data-theme');
    try { localStorage.setItem('tema', baru); } catch (e) {}
  });

  /* Menu samping: tandai bagian yang sedang terlihat. */
  var tautan = Array.prototype.slice.call(document.querySelectorAll('.db-menu a[href^="#"]'));
  var bagian = tautan.map(function (a) { return document.getElementById(a.getAttribute('href').slice(1)); });
  var antre = false;
  function tandai() {
    antre = false;
    var batas = innerHeight * 0.3, kini = 0;
    bagian.forEach(function (s, i) { if (s && s.getBoundingClientRect().top <= batas) kini = i; });
    if (innerHeight + scrollY >= document.documentElement.scrollHeight - 4) kini = bagian.length - 1;
    tautan.forEach(function (a, i) { a.classList.toggle('aktif', i === kini); });
  }
  addEventListener('scroll', function () { if (!antre) { antre = true; requestAnimationFrame(tandai); } }, { passive: true });

  render();
  tandai();
})();

/* Halaman ini tidak memuat cari.js, jadi kunjungannya dicatat dari sini. */
(function () {
  if (location.hostname === 'localhost' || location.protocol === 'file:') return;
  try {
    new Image(1, 1).src = '../catat.php?h=' + encodeURIComponent(location.pathname) + '&r=' + encodeURIComponent(document.referrer || '') + '&w=' + window.innerWidth + '&_=' + Math.random().toString(36).slice(2);
    var f = new FormData(); f.append('p', location.pathname); navigator.sendBeacon('/hit.php', f);
  } catch (e) { /* pencatatan tidak boleh mengganggu halaman */ }
})();

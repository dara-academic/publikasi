/* Infografis kunjungan di kaki beranda, menggantikan logo dan nama. Data gabungan dari
   kunjungan.php. Bila datanya tidak ada, logo dan nama tetap tampil. */
(function () {
  var b = document.getElementById('kunjungan');
  if (!b || !window.fetch) return;
  var BLN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
  function tgl(t, pendek) { var p = t.split('-'); var n = BLN[+p[1] - 1]; return +p[2] + ' ' + (pendek ? n.slice(0, 3) : n + ' ' + p[0]); }
  function id(n) { return n.toLocaleString('id-ID'); }
  fetch('kunjungan.php').then(function (r) { return r.ok ? r.json() : null; }).then(function (d) {
    if (!d || !d.total) return;
    b.querySelector('[data-k=total]').textContent = id(d.total);
    b.querySelector('[data-k=sejak]').textContent = 'kunjungan halaman sejak ' + tgl(d.sejak);
    b.querySelector('[data-k=ini]').textContent = id(d.hari_ini);
    b.querySelector('[data-k=bulan]').textContent = id(d.bulan);
    b.querySelector('[data-k=rata]').textContent = id(Math.round(d.total / Math.max(1, d.umur)));
    var W = 600, H = 120, maks = Math.max.apply(null, d.hari.map(function (x) { return x[1]; })) || 1, puncak = 0;
    var t = d.hari.map(function (x, i) { if (x[1] > d.hari[puncak][1]) puncak = i; return [i * W / (d.hari.length - 1), H - x[1] / maks * (H - 34)]; });
    var garis = t.map(function (p, i) { return (i ? 'L' : 'M') + p[0].toFixed(1) + ' ' + p[1].toFixed(1); }).join('');
    var g = b.querySelector('.kj-grafik');
    g.setAttribute('aria-label', 'Grafik kunjungan 30 hari terakhir, tertinggi ' + d.hari[puncak][1] + ' pada ' + tgl(d.hari[puncak][0]));
    g.innerHTML = '<svg viewBox="-8 0 616 ' + (H + 4) + '" aria-hidden="true"><path class="kj-isi" d="' + garis + 'L' + W + ' ' + H + 'L0 ' + H + 'Z"/><path class="kj-garis" d="' + garis + '"/><path class="kj-dasar" d="M0 ' + H + 'H' + W + '"/><circle cx="0" cy="0" r="5.5"/></svg><span class="kj-tanda"></span><small><span>' + tgl(d.hari[0][0], 1) + '</span><span>Hari ini</span></small>';
    var c = g.querySelector('circle'), l = g.querySelector('.kj-tanda');
    function pilih(i) {
      c.setAttribute('cx', t[i][0]); c.setAttribute('cy', t[i][1]);
      l.innerHTML = '<b>' + id(d.hari[i][1]) + '</b> ' + tgl(d.hari[i][0], 1);
      l.style.left = Math.min(88, Math.max(12, (t[i][0] + 8) / 616 * 100)) + '%';
      l.style.top = (t[i][1] / (H + 4) * g.firstChild.clientHeight) + 'px';
    }
    b.hidden = false; b.nextElementSibling.hidden = true; pilih(puncak);
    g.addEventListener('pointermove', function (e) {
      var r = g.firstChild.getBoundingClientRect();
      pilih(Math.max(0, Math.min(t.length - 1, Math.round(((e.clientX - r.left) / r.width * 616 - 8) / W * (t.length - 1)))));
    });
    g.addEventListener('pointerleave', function () { pilih(puncak); });
    window.addEventListener('resize', function () { pilih(puncak); });
  }).catch(function () {});
})();

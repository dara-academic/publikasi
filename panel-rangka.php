<?php
/* ------------------------------------------------------------------
   Kerangka panel: menu samping, bilah atas, dan judul halaman. Dipakai
   semua halaman admin dan halaman Bimbingan saya milik mahasiswa, supaya
   menunya hanya ditulis di satu tempat. Tampilan: assets/panel.css.
   ------------------------------------------------------------------ */
require_once __DIR__ . '/bimbingan-ronde.php';

function _re($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
function ikon_panel(string $n): string {
    $p = [
        'beranda' => '<rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/>',
        'antrean' => '<path d="M4 13V6a2 2 0 0 1 2-2h12a2 2 0 0 1 2 2v7"/><path d="M4 13h4l2 3h4l2-3h4v5a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2z"/>',
        'orang' => '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 11a3 3 0 1 0 0-6M22 21c0-3-2-5-5-5.5"/>',
        'grafik' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'buku' => '<path d="M4 5a2 2 0 0 1 2-2h13v16H6a2 2 0 0 0-2 2z"/><path d="M4 21a2 2 0 0 0 2 2h13v-4"/>',
        'berkas' => '<path d="M6 2h8l5 5v15H6z"/><path d="M14 2v5h5M9 13h7M9 17h7"/>',
        'cari' => '<path d="M4 4h12v16H4z"/><path d="M8 8h4M8 12h4M20 6v14"/>',
        'foto' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="2"/><path d="m4 18 6-5 4 3 3-3 4 4"/>',
        'tanya' => '<path d="M21 12a8 8 0 0 1-8 8H4l2-3a8 8 0 1 1 15-5z"/>',
        'kunci' => '<circle cx="8" cy="15" r="4"/><path d="m11 12 9-9M16 7l3 3"/>',
        'surel' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>',
        'cadang' => '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
        'situs' => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18"/>',
        'keluar' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'tema' => '<path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/>',
        'kirim' => '<path d="m22 2-7 20-4-9-9-4z"/><path d="M22 2 11 13"/>',
        'jam' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'centang' => '<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',
        'toga' => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
        'luar' => '<path d="M14 4h6v6M20 4l-9 9M18 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h5"/>',
        'menu' => '<path d="M4 6h16M4 12h16M4 18h16"/>',
    ][$n] ?? '';
    return '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/* Angka penanda di menu admin. */
function hitung_panel(): array {
    static $h = null;
    return $h ??= [
        'naskah'    => count(array_filter(muat_ronde(), 'di_dosen')),
        'pendaftar' => count(muat_daftar_akun()) + count(muat_antrean()),
        'komentar'  => count(array_filter(komentar_semua(), fn($k) => ($k['status'] ?? '') !== 'setuju')),
    ];
}

function menu_admin(): array {
    $h = hitung_panel();
    return [
        '' => [['admin', '/admin.php', 'beranda', 'Ringkasan', 0]],
        'Bimbingan' => [
            ['antrean', '/admin-antrean.php', 'antrean', 'Periksa naskah', $h['naskah']],
            ['bimbingan', '/admin-bimbingan.php', 'orang', 'Mahasiswa', $h['pendaftar']],
        ],
        'Konten situs' => [
            ['materi', '/admin-materi.php', 'berkas', 'Materi kuliah', 0],
            ['bedah', '/admin-bedah.php', 'cari', 'Bedah paper', 0],
            ['buku', '/admin-buku.php', 'buku', 'Buku', 0],
            ['galeri', '/admin-galeri.php', 'foto', 'Galeri', 0],
            ['komentar', '/admin-komentar.php', 'tanya', 'Tanya jawab', $h['komentar']],
        ],
        'Sistem' => [
            ['statistik', '/admin-statistik.php', 'grafik', 'Kunjungan', 0],
            ['akun', '/akun.php', 'kunci', 'Akun', 0],
            ['surel', '/admin-surel.php', 'surel', 'Notifikasi surel', 0],
            ['cadangan', '/admin-cadangan.php', 'cadang', 'Cadangan data', 0],
        ],
    ];
}
function menu_mahasiswa(): array {
    return [
        'Bimbingan' => [
            ['saya', '/bimbingan/rekap.php', 'beranda', 'Bimbingan saya', 0],
            ['papan', '/bimbingan/progres.php', 'grafik', 'Papan monitoring', 0],
        ],
        'Panduan' => [
            ['panduan', '/bimbingan/panduan.html', 'berkas', 'Panduan bimbingan', 0],
            ['desain', '/bimbingan/desain-penelitian.html', 'buku', 'Desain penelitian', 0],
        ],
    ];
}

function rangka_buka(string $judul, string $aktif, array $pengguna, bool $admin = true): void {
    $menu = $admin ? menu_admin() : menu_mahasiswa();
    $peran = $admin ? 'Dosen dan admin' : ($pengguna['peran'] === 'mahasiswa' ? 'Mahasiswa' : 'Dosen');
    ?>
<body class="ak pn" data-grup="mengajar">
<script>try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}</script>
<a class="pn-lewati" href="#konten">Lewati menu</a>
<div class="pn-rangka">
  <aside class="pn-samping" id="pn-samping">
    <a class="pn-merek" href="<?= $admin ? '/admin.php' : '/bimbingan/rekap.php' ?>"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg><span>Belajar Bersama Dara<small><?= $admin ? 'Panel pengelola' : 'Portal bimbingan' ?></small></span></a>
    <nav class="pn-menu" aria-label="Menu panel">
<?php foreach ($menu as $grup => $butir): ?>
<?php if ($grup !== ''): ?>
      <p><?= _re($grup) ?></p>
<?php endif; foreach ($butir as [$k, $url, $ikon, $teks, $n]): ?>
      <a href="<?= $url ?>"<?= $k === $aktif ? ' class="aktif" aria-current="page"' : '' ?>><?= ikon_panel($ikon) ?><span><?= _re($teks) ?></span><?= $n ? '<b class="pn-lencana" aria-label="' . (int) $n . ' menunggu">' . (int) $n . '</b>' : '' ?></a>
<?php endforeach; endforeach; ?>
    </nav>
    <div class="pn-kaki">
      <a href="/index.html"><?= ikon_panel('situs') ?><span>Lihat situs</span></a>
      <a href="/keluar.php"><?= ikon_panel('keluar') ?><span>Keluar</span></a>
    </div>
  </aside>
  <div class="pn-badan">
    <header class="pn-atas">
      <button class="pn-tombol-menu" type="button" aria-controls="pn-samping" aria-expanded="false" aria-label="Buka menu"><?= ikon_panel('menu') ?></button>
      <h1><?= _re($judul) ?></h1>
      <button class="pn-ikon" type="button" id="pn-tema" aria-label="Ganti tema terang atau gelap"><?= ikon_panel('tema') ?></button>
      <a class="pn-orang" href="/ganti-sandi.php" title="Ganti sandi"><i aria-hidden="true"><?= _re(mb_strtoupper(mb_substr(trim(preg_replace('/^(Prof|Dr)\.?\s+/i', '', $pengguna['nama'])), 0, 1))) ?></i><span><b><?= _re($pengguna['nama']) ?></b><small><?= $peran ?> &middot; Ganti sandi</small></span></a>
    </header>
    <main class="pn-isi" id="konten">
<?php
}
function rangka_tutup(): void { ?>
    </main>
  </div>
</div>
<script>
(function () {
  var a = document.documentElement, t = document.getElementById('pn-tema'), m = document.querySelector('.pn-tombol-menu'), r = document.querySelector('.pn-rangka');
  t.addEventListener('click', function () {
    var gelap = a.getAttribute('data-theme') === 'dark';
    if (gelap) a.removeAttribute('data-theme'); else a.setAttribute('data-theme', 'dark');
    try { localStorage.setItem('tema', gelap ? 'light' : 'dark'); } catch (e) {}
  });
  function buka(ya) { r.classList.toggle('buka', ya); m.setAttribute('aria-expanded', ya ? 'true' : 'false'); }
  m.addEventListener('click', function (e) { e.stopPropagation(); buka(!r.classList.contains('buka')); });
  document.querySelector('.pn-badan').addEventListener('click', function () { buka(false); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') buka(false); });
})();
</script>
<?php
}

/* Log kunjungan harian dari catat.php (data/<hari>.tsv), dijumlahkan per hari:
   kunjungan halaman dan pengunjung unik hari itu. Kunci larik = tanggal. */
function log_kunjungan(): array {
    static $k = null;
    if ($k !== null) return $k;
    $k = [];
    $tsv = glob(__DIR__ . '/data/[0-9][0-9][0-9][0-9]-[0-9][0-9]-[0-9][0-9].tsv') ?: [];
    sort($tsv);
    foreach ($tsv as $f) {
        $h = @fopen($f, 'r');
        if (!$h) continue;
        $n = 0; $orang = [];
        while (($b = fgets($h)) !== false) {
            $c = explode("\t", $b, 3);
            if (count($c) < 3) continue;
            $n++; $orang[$c[1]] = 1;
        }
        fclose($h);
        $k[basename($f, '.tsv')] = ['kunjungan' => $n, 'orang' => count($orang)];
    }
    return $k;
}
function jumlah_kunjungan(string $sejak = '', string $kolom = 'kunjungan'): int {
    $n = 0;
    foreach (log_kunjungan() as $t => $x) if ($t >= $sejak) $n += $x[$kolom];
    return $n;
}
function angka_id(int $n): string { return number_format($n, 0, ',', '.'); }
/* Batang kunjungan harian; hari tanpa kunjungan tetap tampil sebagai nol. */
function grafik_kunjungan(int $hari = 14): string {
    $log = log_kunjungan(); $a = [];
    for ($i = $hari - 1; $i >= 0; $i--) { $t = date('Y-m-d', strtotime("-$i days")); $a[$t] = $log[$t] ?? ['kunjungan' => 0, 'orang' => 0]; }
    $maks = max(1, max(array_column($a, 'kunjungan')));
    $h = '<div class="pn-grafik' . ($hari > 14 ? ' padat' : '') . '" role="img" aria-label="Kunjungan halaman ' . $hari . ' hari terakhir, tertinggi ' . $maks . ' dalam sehari">';
    foreach ($a as $t => $x) {
        $h .= '<div title="' . tanggal_singkat($t) . ': ' . $x['kunjungan'] . ' kunjungan, ' . $x['orang'] . ' pengunjung"><em>' . ($x['kunjungan'] ?: '') . '</em><i style="height:'
            . max(2, (int) round($x['kunjungan'] / $maks * 100)) . 'px"></i><small>' . (int) substr($t, 8, 2) . '/' . (int) substr($t, 5, 2) . '</small></div>';
    }
    return $h . '</div>';
}

/* Satu ronde sebagai percakapan: kiriman mahasiswa, lalu jawaban dosen.
   $mode: 'ganti' menampilkan formulir ganti tautan (mahasiswa),
   'periksa' menampilkan formulir keputusan (dosen). */
function kartu_ronde(array $r, array $m, string $mode, string $csrf): string {
    $inisial = fn(string $n) => _re(mb_strtoupper(mb_substr(trim($n), 0, 1)));
    $h = '<article class="pn-ronde" id="r' . (int) $r['id'] . '"><header><b>R' . (int) $r['no'] . '</b><span>' . _re($r['bagian']) . '</span>'
       . '<em class="pn-st ' . warna_ronde($r['status']) . '" style="font-style:normal">' . _re(label_ronde($r)) . '</em></header><div class="pn-dialog">';
    $h .= '<div class="pn-ucap"><i aria-hidden="true">' . $inisial($m['nama']) . '</i><div><b>' . _re($m['nama']) . '</b><time>' . tanggal_singkat($r['dikirim']) . _re(substr($r['dikirim'], 10)) . '</time>'
       . '<p>' . _re($r['pesan'] !== '' ? $r['pesan'] : 'Mengirim naskah.') . '</p>'
       . '<div class="pn-aksi"><a class="pn-btn garis kecil" href="' . _re($r['tautan']) . '" target="_blank" rel="noopener noreferrer"'
       . ($mode === 'periksa' && $r['status'] === 'menunggu' ? ' data-periksa="' . (int) $r['id'] . '"' : '') . '>' . ikon_panel('luar') . 'Buka naskah dan komentar</a></div></div></div>';
    if ($r['diputus'] !== '' && !di_dosen($r)) {
        $h .= '<div class="pn-ucap dosen"><i aria-hidden="true">D</i><div><b>Dosen pembimbing</b><time>' . tanggal_singkat($r['diputus']) . _re(substr($r['diputus'], 10)) . '</time>'
           . '<p>' . _re($r['status'] === 'tautan-gagal' ? 'Tautan belum bisa dibuka.' : 'Hasil: ' . label_ronde($r) . '. Komentar ada di berkas.')
           . ($r['ringkas'] !== '' ? ' ' . _re($r['ringkas']) : '') . '</p></div></div>';
    }
    $h .= '</div>';
    if ($mode === 'ganti') {
        $h .= '<details><summary>Ganti tautan</summary><form method="post" class="pn-form">' . $csrf . '<input type="hidden" name="aksi" value="tautan"><input type="hidden" name="id" value="' . (int) $r['id'] . '">'
            . '<label>Tautan Google Drive yang benar<input class="masuk-input" type="url" name="tautan" maxlength="500" required value="' . _re($r['tautan']) . '"></label>'
            . '<div class="pn-aksi"><button class="pn-btn kecil">Simpan tautan</button></div></form></details>';
    } elseif ($mode === 'periksa') {
        $form = '<form method="post" class="pn-form">' . $csrf . '<input type="hidden" name="aksi" value="putuskan"><input type="hidden" name="id" value="' . (int) $r['id'] . '"><input type="hidden" name="lihat" value="' . _re($r['status']) . '">'
            . '<fieldset class="pn-pilih"><legend>Keputusan</legend>';
        foreach (pilihan_keputusan($m) as $k => $t) $form .= '<label><input type="radio" name="keputusan" value="' . $k . '" required' . ($k === $r['status'] ? ' checked' : '') . '><span>' . _re($t) . '</span></label>';
        $form .= '</fieldset><label>Ringkasan untuk mahasiswa (boleh kosong)<textarea class="masuk-input" name="ringkas" maxlength="500">' . _re($r['ringkas']) . '</textarea>'
            . '<small>Catatan lengkap ditulis sebagai komentar di berkas. Ringkasan ini tetap tersimpan walaupun berkasnya dihapus.</small></label>'
            . '<div class="pn-aksi"><button class="pn-btn">Simpan keputusan</button></div></form>';
        $h .= di_dosen($r) ? '<div class="pn-putus">' . $form . '</div>' : '<details><summary>Perbaiki keputusan</summary>' . $form . '</details>';
    }
    return $h . '</article>';
}

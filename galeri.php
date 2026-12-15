<?php
/* ------------------------------------------------------------------
   Galeri kegiatan, halaman publik.

   Tanpa parameter: daftar kegiatan (kartu sampul), terbaru dulu.
   ?k=<slug>: satu kegiatan dengan narasi dan kisi foto; foto dibuka
   besar lewat assets/galeri.js, tanpa JS tautannya membuka gambarnya.
   Isi dikelola di admin-galeri.php. Kegiatan tanpa foto tidak tampil.
   ------------------------------------------------------------------ */
require __DIR__ . '/sesi.php';

function ee($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
function tgl_galeri(string $ymd): string {
    $b = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $p = explode('-', $ymd);
    return count($p) === 3 ? ((int) $p[2]) . ' ' . $b[(int) $p[1]] . ' ' . $p[0] : $ymd;
}
function cuplik(string $s, int $n): string {
    $s = trim(preg_replace('/\s+/', ' ', $s));
    if (mb_strlen($s) <= $n) return $s;
    $s = mb_substr($s, 0, $n);
    return rtrim(mb_substr($s, 0, (int) mb_strrpos($s, ' ')), ' ,.;:') . '...';
}
function foto_url(array $g, string $f): string { return 'unggahan/galeri/' . rawurlencode($g['slug']) . '/' . rawurlencode($f); }

$SITUS  = 'https://despinurdara.id/';
$masuk  = pengguna_sekarang();
$admin  = $masuk && $masuk['peran'] === 'admin';
$semua  = array_values(array_filter(muat_galeri(), fn($g) => !empty($g['foto'])));
$kini   = null;
if (isset($_GET['k'])) {
    $kode = (string) $_GET['k'];
    foreach ($semua as $g) if ($g['slug'] === $kode) $kini = $g;
    if (!$kini) http_response_code(404);
}
if ($kini) {
    $sp = $kini['foto'][(int) ($kini['sampul'] ?? 0)] ?? $kini['foto'][0];
    $judul_hal = $kini['judul'];
    $desk      = cuplik($kini['narasi'] ?: ($kini['judul'] . ', ' . tgl_galeri($kini['tanggal'])), 155);
    $kanon     = $SITUS . 'galeri.php?k=' . rawurlencode($kini['slug']);
    $og_img    = $SITUS . foto_url($kini, $sp['f']);
    $noindex   = false;
} else {
    $judul_hal = 'Galeri Kegiatan';
    $desk      = 'Dokumentasi kegiatan Dr. Despinur Dara: mengajar, seminar, workshop, dan pengabdian.';
    $kanon     = $SITUS . 'galeri.php';
    $og_img    = '';
    $noindex   = !$semua || isset($_GET['k']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<script>(function(){try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= ee($judul_hal) ?>, Dr. Despinur Dara</title>
<meta name="description" content="<?= ee($desk) ?>">
<?php if ($noindex): ?><meta name="robots" content="noindex"><?php else: ?><link rel="canonical" href="<?= ee($kanon) ?>">
<meta property="og:title" content="<?= ee($judul_hal) ?>">
<meta property="og:description" content="<?= ee($desk) ?>">
<meta property="og:type" content="website">
<meta property="og:url" content="<?= ee($kanon) ?>">
<?php if ($og_img): ?><meta property="og:image" content="<?= ee($og_img) ?>"><?php endif; ?><?php endif; ?>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="assets/galeri.css?v=<?= filemtime(__DIR__ . '/assets/galeri.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
</head>
<body class="ak" data-grup="profil">
<a class="skip-link" href="#konten">Lewati ke konten utama</a>
<header class="ak-bar">
  <div class="ak-bar-isi">
    <a class="ak-nama" href="index.html"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg><span>Belajar Bersama Dara</span></a>
    <button class="nav-toggle" aria-label="Buka menu" aria-expanded="false"><span></span><span></span><span></span></button>
    <div class="cari">
      <label class="sr-only" for="cari">Cari isi situs</label>
      <input class="cari-input" id="cari" type="search" autocomplete="off"
             placeholder="Cari materi, paper, buku" data-naik="">
      <div class="cari-hasil" hidden></div>
    </div>
    <nav class="nav" aria-label="Navigasi utama">
        <a href="index.html">Beranda</a>
        <div class="nav-group">
          <button class="nav-btn" type="button" aria-expanded="false" aria-haspopup="true">Pengajaran<span class="caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-menu">
            <a href="mengajar.html">Ringkasan pengajaran</a>
            <a href="mata-kuliah/index.html">Semua materi kuliah</a>
            <a href="tersimpan.html">Materi tersimpan</a>
          </div>
        </div>
        <div class="nav-group">
          <button class="nav-btn" type="button" aria-expanded="false" aria-haspopup="true">Bimbingan<span class="caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-menu">
            <a href="bimbingan/index.html">Bimbingan karya ilmiah</a>
            <a href="bimbingan/panduan.html">Panduan mahasiswa bimbingan</a>
            <a href="bimbingan/desain-penelitian.html">Desain penelitian</a>
            <a href="bimbingan/progres.php">Monitoring bimbingan</a>
            <a href="bimbingan/daftar.php">Daftar bimbingan</a>
          </div>
        </div>
        <div class="nav-group">
          <button class="nav-btn" type="button" aria-expanded="false" aria-haspopup="true">Riset<span class="caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-menu">
            <a href="penelitian.html">Penelitian</a>
            <a href="laporan-penelitian/index.html">Laporan penelitian</a>
            <a href="bedah-publikasi.html">Bedah publikasi</a>
            <a href="scopus/index.html">Paper Scopus</a>
            <a href="buku/index.html">Buku</a>
            <a href="kolaborasi.html">Kolaborasi</a>
            <a href="mulai-dari-sini.html">Mulai dari sini</a>
            <a href="glosarium.html">Glosarium istilah</a>
          </div>
        </div>
        <a href="pengabdian.html">Pengabdian</a>
        <div class="nav-group active">
          <button class="nav-btn" type="button" aria-expanded="false" aria-haspopup="true">Profil<span class="caret" aria-hidden="true">&#9662;</span></button>
          <div class="nav-menu">
            <a href="tentang.html">Profil</a>
            <a href="galeri.php" class="active">Galeri kegiatan</a>
          </div>
        </div>
        <a class="nav-masuk" href="masuk.php"><svg viewBox="0 0 24 24" aria-hidden="true" class="nav-masuk-ikon"><rect x="5" y="10.5" width="14" height="10" rx="2.2"/><path d="M8 10.5V7.5a4 4 0 0 1 8 0v3"/></svg>Masuk</a>
    </nav>
    <button class="tema-tombol" type="button" aria-label="Ganti tema terang/gelap" title="Ganti tema" data-tema-tombol><svg class="ikon ikon-bulan" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M20 14.5A8.5 8.5 0 1 1 9.5 4a7 7 0 0 0 10.5 10.5z"/></svg><svg class="ikon ikon-matahari" viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6L6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4L6 18M18 6l1.4-1.4"/></svg></button>
  </div>
</header>

<div class="ak-halaman">
<main class="ak-utama" id="konten">
<?php if ($kini): $foto = $kini['foto']; ?>
  <nav class="remah" aria-label="Jejak lokasi"><a href="index.html">Beranda</a><span class="remah-pisah">&rsaquo;</span><a href="galeri.php">Galeri kegiatan</a><span class="remah-pisah">&rsaquo;</span><span class="remah-kini"><?= ee(cuplik($kini['judul'], 60)) ?></span></nav>

  <header class="hal-hero gl-kepala">
    <p class="kicker">Kegiatan</p>
    <h1><?= ee($kini['judul']) ?></h1>
    <p class="gl-meta"><time datetime="<?= ee($kini['tanggal']) ?>"><?= ee(tgl_galeri($kini['tanggal'])) ?></time><?php if ($kini['tempat']): ?><span aria-hidden="true">&middot;</span><?= ee($kini['tempat']) ?><?php endif; ?><span aria-hidden="true">&middot;</span><?= count($foto) ?> foto</p>
    <?php if ($admin): ?><div class="hal-aksi"><a class="tombol-x kedua" href="admin-galeri.php?ubah=<?= ee($kini['slug']) ?>">Ubah kegiatan</a></div><?php endif; ?>
  </header>

  <?php if (trim($kini['narasi']) !== ''): ?>
    <section class="hal-bagian gl-narasi">
      <?php foreach (preg_split("/\n{2,}/", trim($kini['narasi'])) as $par): ?>
        <p><?= nl2br(ee($par)) ?></p>
      <?php endforeach; ?>
    </section>
  <?php endif; ?>

  <section class="hal-bagian">
    <h2 class="sr-only">Foto kegiatan</h2>
    <ul class="gl-kisi" data-gl-kisi>
      <?php foreach ($foto as $i => $ft): ?>
        <li><a href="<?= ee(foto_url($kini, $ft['f'])) ?>" data-gl-besar data-w="<?= (int) ($ft['w'] ?? 0) ?>" data-h="<?= (int) ($ft['h'] ?? 0) ?>" data-ket="<?= ee($ft['ket'] ?? '') ?>">
          <img src="<?= ee(foto_url($kini, $ft['k'])) ?>" alt="<?= ee(($ft['ket'] ?? '') !== '' ? $ft['ket'] : 'Foto ' . ($i + 1) . ', ' . $kini['judul']) ?>" loading="<?= $i < 6 ? 'eager' : 'lazy' ?>" decoding="async">
        </a><?php if (($ft['ket'] ?? '') !== ''): ?><span class="gl-ket"><?= ee($ft['ket']) ?></span><?php endif; ?></li>
      <?php endforeach; ?>
    </ul>
  </section>

  <p class="admin-pulang"><a href="galeri.php">&larr; Semua kegiatan</a></p>

<?php else: ?>
  <nav class="remah" aria-label="Jejak lokasi"><a href="index.html">Beranda</a><span class="remah-pisah">&rsaquo;</span><span class="remah-kini">Galeri kegiatan</span></nav>

  <header class="hal-hero">
    <p class="kicker">Dokumentasi</p>
    <h1>Galeri kegiatan</h1>
    <p class="hal-lead">Mengajar, seminar, workshop, sidang, dan pengabdian.</p>
    <?php if ($admin): ?><div class="hal-aksi"><a class="tombol-x utama" href="admin-galeri.php">Tambah kegiatan</a></div><?php endif; ?>
  </header>

  <?php if (isset($_GET['k'])): ?>
    <p class="masuk-galat" role="alert">Kegiatan yang dicari tidak ditemukan.</p>
  <?php endif; ?>

  <?php if (!$semua): ?>
    <section class="hal-bagian">
      <p class="admin-kosong">Dokumentasi kegiatan sedang disiapkan.</p>
    </section>
  <?php else: ?>
    <section class="hal-bagian">
      <div class="gl-rak">
        <?php foreach ($semua as $g): $sp = $g['foto'][(int) ($g['sampul'] ?? 0)] ?? $g['foto'][0]; ?>
          <a class="gl-kartu" href="galeri.php?k=<?= ee($g['slug']) ?>">
            <span class="gl-sampul">
              <img src="<?= ee(foto_url($g, $sp['k'])) ?>" alt="" loading="lazy" decoding="async">
              <span class="gl-jumlah"><?= count($g['foto']) ?> foto</span>
            </span>
            <span class="gl-teks">
              <span class="gl-tgl"><?= ee(tgl_galeri($g['tanggal'])) ?><?= $g['tempat'] ? ' &middot; ' . ee($g['tempat']) : '' ?></span>
              <b><?= ee($g['judul']) ?></b>
              <?php if (trim($g['narasi']) !== ''): ?><span class="gl-cuplik"><?= ee(cuplik($g['narasi'], 130)) ?></span><?php endif; ?>
            </span>
          </a>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
<?php endif; ?>

</main>
</div>

<footer class="site-footer">
  <div class="container">
    <div class="kaki-peta">
      <div class="kaki-brand">
        <p class="kaki-brand-nama"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg>Dr. Despinur Dara</p>
        <p class="kaki-brand-ket">Dosen Manajemen SDM, Fakultas Ekonomi dan Bisnis Universitas Negeri Jakarta. Materi kuliah, publikasi, dan bimbingan dalam satu tempat.</p>
      </div>
      <div class="kaki-kolom">
        <h2 class="kaki-judul">Jelajahi</h2>
        <ul>
          <li><a href="mata-kuliah/index.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 5.5C10 4 7 3.6 4 4v14c3-.4 6 0 8 1.5 2-1.5 5-1.9 8-1.5V4c-3-.4-6 0-8 1.5z"/><path d="M12 5.5v14"/></svg>Materi kuliah</a></li>
          <li><a href="bedah-publikasi.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="M15.5 15.5L20.5 20.5"/><path d="M8 10.5h5M10.5 8v5"/></svg>Bedah publikasi</a></li>
          <li><a href="penelitian.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M9.5 3.5h5"/><path d="M10.5 3.5v5.2L5.2 17a3 3 0 0 0 2.6 4.5h8.4a3 3 0 0 0 2.6-4.5l-5.3-8.3V3.5"/><path d="M7.5 14.5h9"/></svg>Penelitian</a></li>
          <li><a href="kolaborasi.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8.5" r="3"/><circle cx="16.5" cy="8.5" r="3"/><path d="M2.5 19.5c.6-3 2.8-4.7 5.5-4.7 1.6 0 3 .6 4 1.7 1-1.1 2.4-1.7 4-1.7 2.7 0 4.9 1.7 5.5 4.7"/></svg>Kolaborasi</a></li>
          <li><a href="galeri.php"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="10" r="1.8"/><path d="M21 15.5l-5-5L6 19"/></svg>Galeri kegiatan</a></li>
          <li><a href="tentang.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="8.2" r="3.6"/><path d="M5 20c.8-3.6 3.6-5.6 7-5.6s6.2 2 7 5.6"/></svg>Profil</a></li>
        </ul>
      </div>
      <div class="kaki-kolom">
        <h2 class="kaki-judul">Profil akademik</h2>
        <ul>
          <li><a href="https://scholar.google.com/citations?user=eeb8VR0AAAAJ&amp;hl=id" target="_blank" rel="noopener noreferrer"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 4L2.5 9 12 14l9.5-5z"/><path d="M6 11.2V16c0 1.5 2.7 2.6 6 2.6s6-1.1 6-2.6v-4.8"/></svg>Google Scholar</a></li>
          <li><a href="https://www.scopus.com/authid/detail.uri?authorId=57219945924" target="_blank" rel="noopener noreferrer"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M12 3.5l8.5 4.2-8.5 4.2-8.5-4.2z"/><path d="M3.5 12l8.5 4.2 8.5-4.2"/><path d="M3.5 16.3l8.5 4.2 8.5-4.2"/></svg>Scopus</a></li>
          <li><a href="https://sinta.kemdiktisaintek.go.id/authors/profile/6728883/" target="_blank" rel="noopener noreferrer"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8z"/><path d="M14 3v5h5"/><path d="M8.5 13h7M8.5 16.5h5"/></svg>SINTA</a></li>
          <li><a href="https://orcid.org/0000-0001-7291-4643" target="_blank" rel="noopener noreferrer"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M9.2 10.4v6"/><path d="M9.2 7.9h.01"/><path d="M12.7 16.4v-6h1.8a3 3 0 0 1 0 6z"/></svg>ORCID</a></li>
          <li><a href="https://www.linkedin.com/in/despinur-dara-77674193/" target="_blank" rel="noopener noreferrer"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M7.6 10.6v6M7.6 7.5h.01"/><path d="M11.6 16.6v-6M11.6 13.2c0-1.5 1-2.6 2.5-2.6s2.5 1.1 2.5 2.6v3.4"/></svg>LinkedIn</a></li>
        </ul>
      </div>
      <div class="kaki-kontak kaki-kolom">
        <h2 class="kaki-judul">Bantuan</h2>
        <ul>
          <li><a href="mailto:dara@unj.ac.id"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="2"/><path d="M3 6.5l9 6 9-6"/></svg>Hubungi lewat surel</a></li>
          <li><a href="tersimpan.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><path d="M6.5 3.5h11a1 1 0 0 1 1 1v16l-6.5-3.8L5.5 20.5v-16a1 1 0 0 1 1-1z"/></svg>Materi tersimpan</a></li>
          <li><a href="kolaborasi.html"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="8" cy="8.5" r="3"/><circle cx="16.5" cy="8.5" r="3"/><path d="M2.5 19.5c.6-3 2.8-4.7 5.5-4.7 1.6 0 3 .6 4 1.7 1-1.1 2.4-1.7 4-1.7 2.7 0 4.9 1.7 5.5 4.7"/></svg>Ajak kolaborasi riset</a></li>
          <li><a href="masuk.php"><svg class="kaki-ikon" viewBox="0 0 24 24" aria-hidden="true"><rect x="5.5" y="10.5" width="13" height="9.5" rx="2"/><path d="M8.5 10.5V7.8a3.5 3.5 0 0 1 7 0v2.7"/><path d="M12 14.5v2.5"/></svg>Masuk area bimbingan</a></li>
        </ul>
      </div>
    </div>
    <p class="kaki-bawah">&copy; 2026 Dr. Despinur Dara &middot; Materi ajar boleh dipakai ulang dengan mencantumkan sumber &middot; Tanpa iklan</p>
  </div>
</footer>

<script>
document.addEventListener('click', function (e) {
  var btn = e.target.closest('.nav-btn');
  document.querySelectorAll('.nav-group.open').forEach(function (g) {
    if (!btn || g !== btn.parentElement) {
      g.classList.remove('open');
      g.querySelector('.nav-btn').setAttribute('aria-expanded', 'false');
    }
  });
  if (btn) {
    var open = btn.parentElement.classList.toggle('open');
    btn.setAttribute('aria-expanded', open);
    return;
  }
  var tgl = e.target.closest('.nav-toggle');
  if (tgl) {
    var open2 = document.querySelector('.nav').classList.toggle('open');
    tgl.setAttribute('aria-expanded', open2);
  }
});
document.addEventListener('keydown', function (e) {
  if (e.key !== 'Escape') return;
  var terbuka = document.querySelector('.nav-group.open');
  if (terbuka) {
    terbuka.classList.remove('open');
    var b = terbuka.querySelector('.nav-btn');
    b.setAttribute('aria-expanded', 'false');
    b.focus();
    return;
  }
  var nav = document.querySelector('.nav.open');
  if (nav) {
    nav.classList.remove('open');
    var t = document.querySelector('.nav-toggle');
    t.setAttribute('aria-expanded', 'false');
    t.focus();
  }
});
</script>
<script src="assets/galeri.js?v=<?= filemtime(__DIR__ . '/assets/galeri.js') ?>" defer></script>
<script src="assets/cari.js?v=<?= filemtime(__DIR__ . '/assets/cari.js') ?>" defer></script>
<script src="assets/tanya.js?v=<?= filemtime(__DIR__ . '/assets/tanya.js') ?>" defer></script>
</body>
</html>

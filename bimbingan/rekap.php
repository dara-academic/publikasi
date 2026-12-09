<?php
/* ------------------------------------------------------------------
   Rincian bimbingan, area terbatas.

   Mahasiswa melihat datanya sendiri: status, tahapan jenjangnya, dan
   riwayat perubahan status. Baris dicari lewat tautan akun (NIM), lalu
   nama sebagai cadangan. Dosen melihat seluruh daftar tanpa bisa
   mengubah; pengubahan hanya di panel Manajemen bimbingan milik admin.
   ------------------------------------------------------------------ */
require __DIR__ . '/../bimbingan-inti.php';
$pengguna = wajib_masuk_segar();
$admin = $pengguna['peran'] === 'admin';
$lihat_semua = in_array($pengguna['peran'], ['admin', 'dosen'], true);

$mhs = muat_mhs();
usort($mhs, fn($a, $b) => [$a['jenjang'], $a['kelompok'], $a['nama']] <=> [$b['jenjang'], $b['kelompok'], $b['nama']]);
$milikku = $lihat_semua ? null : mhs_milik($pengguna['email'], $pengguna['nama']);

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Rincian Bimbingan, Portal Dr. Despinur Dara</title>
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="ak" data-grup="mengajar">
<header class="ak-bar">
  <div class="ak-bar-isi">
    <a class="ak-nama" href="../index.html"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg><span>Belajar Bersama Dara</span></a>
    <span class="rekap-siapa">Masuk sebagai <b><?= e($pengguna['nama']) ?></b>
      <?php if ($admin): ?>&middot; <a href="../admin-bimbingan.php">Kelola bimbingan</a><?php endif; ?>
      &middot; <a href="../ganti-sandi.php">Ganti sandi</a>
      &middot; <a href="../keluar.php">Keluar</a></span>
  </div>
</header>
<div class="ak-halaman bim-lebar">
<main class="ak-utama" id="konten">
  <nav class="remah" aria-label="Jejak lokasi"><a href="../index.html">Beranda</a><span class="remah-pisah">&rsaquo;</span><a href="progres.php">Monitoring bimbingan</a><span class="remah-pisah">&rsaquo;</span><span class="remah-kini">Rincian bimbingan</span></nav>

  <section class="hero hero-tipis">
    <div class="container">
      <p class="kicker">Area terbatas</p>
      <h1><?= $lihat_semua ? 'Rincian bimbingan' : 'Bimbingan saya' ?></h1>
      <p class="lead">Diperbarui <?= e(tanggal_data_mhs()) ?>.</p>
    </div>
  </section>

  <div class="container">
<?php if ($lihat_semua): ?>
<?php if ($admin): ?>
    <p><a class="btn primary" href="../admin-bimbingan.php">Buka manajemen bimbingan</a></p>
<?php endif; ?>
    <div class="rekap-gulir"><table class="rekap-tabel">
      <thead><tr><th>Nama</th><th>Jenjang</th><th>NIM</th><th>Judul</th><th>Status</th></tr></thead>
      <tbody>
<?php foreach ($mhs as $m): ?>
        <tr><td><b><?= e($m['nama']) ?></b><small class="bim-kecil"><?= e($m['kelompok']) ?> &middot; <?= e($m['peran']) ?></small></td>
          <td><?= e($m['jenjang']) ?></td><td><?= e($m['nim'] ?: '-') ?></td>
          <td class="rekap-ket"><?= e($m['judul'] ?: '-') ?></td>
          <td><?= e(label_status($m['jenjang'], $m['status'])) ?><?= $m['tgl_status'] !== '' ? '<small class="bim-kecil">sejak ' . e($m['tgl_status']) . '</small>' : '' ?></td></tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
<?php elseif ($milikku): $m = $milikku; $urut = urut_status($m['jenjang'], $m['status']); ?>
    <div class="bim-saya">
      <div>
        <p class="bim-saya-nama"><?= e($m['nama']) ?></p>
        <p class="bim-kecil"><?= e($m['jenjang']) ?> &middot; <?= e(JENJANG[$m['jenjang']] ?? '') ?> &middot; <?= e($m['kelompok']) ?><?= $m['nim'] !== '' ? ' &middot; NIM ' . e($m['nim']) : '' ?></p>
        <p class="bim-saya-judul"><?= e($m['judul'] ?: 'Judul penelitian belum tercatat.') ?></p>
        <p>Status: <span class="bim-st bim-st-<?= sudah_lulus($m) ? 'lulus' : ($urut <= 0 ? 'awal' : 'tengah') ?>"><?= e(label_status($m['jenjang'], $m['status'])) ?></span></p>
      </div>
      <ol class="bim-tahapan">
<?php foreach (array_values(status_jenjang($m['jenjang'])) as $i => $lbl): ?>
        <li class="<?= $i < $urut ? 'sudah' : ($i === $urut ? 'kini' : '') ?>"><?= e($lbl) ?></li>
<?php endforeach; ?>
      </ol>
    </div>
    <p class="bim-lanjut-panduan">Langkah berikutnya sesuai status Anda ada di <a href="desain-penelitian.html#status">panduan desain penelitian</a>.</p>
    <h2>Riwayat status</h2>
    <ol class="bim-riwayat">
<?php foreach (array_reverse($m['riwayat'] ?? []) as $r): ?>
      <li><b><?= e(label_status($m['jenjang'], $r['ke'])) ?></b> <span><?= e($r['tgl']) ?><?= $r['catatan'] !== '' ? ' &middot; ' . e($r['catatan']) : '' ?></span></li>
<?php endforeach; ?>
<?php if (empty($m['riwayat'])): ?>
      <li><span>Belum ada riwayat.</span></li>
<?php endif; ?>
    </ol>
    <p>Bila data ini tidak sesuai, sampaikan lewat <a href="mailto:dara@unj.ac.id">dara@unj.ac.id</a>.</p>
<?php else: ?>
    <p>Akun <b><?= e($pengguna['nama']) ?></b> belum tertaut ke data bimbingan.
      Hubungi <a href="mailto:dara@unj.ac.id">dara@unj.ac.id</a>.</p>
<?php endif; ?>
  </div>
</main>
</div>
</body>
</html>

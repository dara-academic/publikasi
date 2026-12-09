<?php
/* ------------------------------------------------------------------
   Monitoring Pelaksanaan Bimbingan Tugas Akhir Mahasiswa. Terbuka penuh.
   Tampilan dashboard (9 Des 2026): angka utama, sebaran tahap per jenjang,
   kelulusan per kelompok angkatan, dan daftar mahasiswa.

   Yang tampil publik hanya nama, judul penelitian, jenjang, kelompok, dan
   status (ketetapan Dr. Dara). NIM, surel, dan catatan tidak pernah dikirim
   ke halaman ini. Status mengikuti urutan per jenjang di bimbingan-inti.php:
   S1 lima tahap, S2 lima tahap, S3 sembilan tahap. Pendaftar yang belum
   disetujui ikut tampil dengan status menunggu.
   Tampilan: assets/monitoring.css, perilaku: assets/monitoring.js.
   ------------------------------------------------------------------ */
require __DIR__ . '/../bimbingan-inti.php';

$mhs = muat_mhs();
$tunggu = [];
foreach (muat_daftar_akun() as $a) $tunggu[] = ['nama' => $a['nama'], 'jenjang' => $a['jenjang'], 'kelompok' => kelompok_bawaan($a['jenjang'], $a['angkatan'])];
foreach (muat_antrean() as $a) {
    $k = (string) $a['kelompok'];
    $j = mb_stripos($k, 'Disertasi') !== false ? 'S3' : (mb_stripos($k, 'Tesis') !== false ? 'S2' : 'S1');
    $tunggu[] = ['nama' => $a['nama'], 'jenjang' => $j, 'kelompok' => $k];
}

$total = count($mhs);
$n_lulus = count(array_filter($mhs, 'sudah_lulus'));
$rasio = $total ? (int) round($n_lulus / $total * 100) : 0;
$per_j = [];
foreach (JENJANG as $j => $_) $per_j[$j] = count(array_filter($mhs, fn($m) => $m['jenjang'] === $j));
/* Kemajuan 30 hari terakhir: berapa mahasiswa yang naik tahap (dan berapa di
   antaranya lulus). Hanya angka agregat; tanggal per mahasiswa tidak dikirim. */
$batas_gerak = date('Y-m-d', strtotime('-30 days'));
$n_naik = 0; $n_lulus_baru = 0;
foreach ($mhs as $m) {
    $naik = false;
    foreach ($m['riwayat'] ?? [] as $r) {
        if (($r['tgl'] ?? '') < $batas_gerak || ($r['dari'] ?? '') === '') continue;
        if (urut_status($m['jenjang'], (string) $r['ke']) > urut_status($m['jenjang'], (string) $r['dari'])) $naik = true;
    }
    if ($naik) { $n_naik++; if (sudah_lulus($m)) $n_lulus_baru++; }
}

usort($mhs, fn($a, $b) => [$a['jenjang'], $a['kelompok'], $a['nama']] <=> [$b['jenjang'], $b['kelompok'], $b['nama']]);

/* Data publik untuk dashboard: tanpa NIM, surel, akun, dan catatan. */
$data = ['tahap' => [], 'jenjang' => [], 'mhs' => []];
foreach (JENJANG as $j => $t) { $data['tahap'][$j] = array_values(status_jenjang($j)); $data['jenjang'][$j] = $j . ' · ' . $t; }
foreach ($mhs as $m) {
    $urut = urut_status($m['jenjang'], $m['status']);
    $data['mhs'][] = [
        'n' => (string) $m['nama'], 'j' => (string) $m['jenjang'], 'k' => (string) $m['kelompok'],
        'ju' => (string) ($m['judul'] ?? ''), 's' => $urut + 1, 't' => count(status_jenjang($m['jenjang'])),
        'l' => label_status($m['jenjang'], $m['status']), 'st' => sudah_lulus($m) ? 'lulus' : 'jalan',
    ];
}
foreach ($tunggu as $m) {
    $data['mhs'][] = ['n' => (string) $m['nama'], 'j' => (string) $m['jenjang'], 'k' => (string) $m['kelompok'],
        'ju' => '', 's' => 0, 't' => 0, 'l' => 'Menunggu persetujuan', 'st' => 'tunggu'];
}

function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
function tanggal_id(string $t): string {
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $x) ? (int) $x[3] . ' ' . $bulan[(int) $x[2]] . ' ' . $x[1] : $t;
}
$ver = fn($f) => filemtime(__DIR__ . '/../assets/' . $f);
$diperbarui = tanggal_id(tanggal_data_mhs());
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<script>(function(){try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<title>Monitoring Pelaksanaan Bimbingan Tugas Akhir Mahasiswa, Dr. Despinur Dara</title>
<meta name="description" content="Monitoring bimbingan tugas akhir <?= $total ?> mahasiswa S1, S2, dan S3 Dr. Despinur Dara: <?= $n_lulus ?> lulus. Nama, judul, dan status diperbarui langsung.">
<link rel="canonical" href="https://despinurdara.id/bimbingan/progres.php">
<link rel="icon" href="../assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../assets/monitoring.css?v=<?= $ver('monitoring.css') ?>">
</head>
<body class="db-badan">
<div class="db">
  <aside class="db-samping">
    <a class="db-merek" href="../index.html"><svg viewBox="0 0 100 100" aria-hidden="true"><rect width="100" height="100" rx="24" fill="#0e6e6d"/><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg><span>Belajar Bersama Dara</span></a>
    <nav class="db-menu" aria-label="Menu monitoring">
      <p>Monitoring</p>
      <a class="aktif" href="#ringkasan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="7" height="9" rx="2"/><rect x="14" y="3" width="7" height="5" rx="2"/><rect x="14" y="12" width="7" height="9" rx="2"/><rect x="3" y="16" width="7" height="5" rx="2"/></svg>Ringkasan</a>
      <a href="#tahap"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M7 12h10M10 18h4"/></svg>Tahapan</a>
      <a href="#angkatan"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/></svg>Per angkatan</a>
      <a href="#daftar"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6M17 11a3 3 0 1 0 0-6M22 21c0-3-2-5-5-5.5"/></svg>Mahasiswa</a>
      <p>Bimbingan</p>
      <a href="lulus.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg>Lulusan</a>
      <a href="panduan.html"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 4h16v16H4z"/><path d="M8 9h8M8 13h8M8 17h5"/></svg>Panduan</a>
      <a href="daftar.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>Daftar akun</a>
      <a href="../masuk.php"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg>Masuk</a>
    </nav>
    <p class="db-samping-kaki">Yang tampil hanya nama, kelompok, judul, dan status. NIM dan catatan tidak ditampilkan.</p>
  </aside>

  <main class="db-utama" id="konten">
    <nav class="db-remah" aria-label="Jejak lokasi"><a href="../index.html">Beranda</a> › <a href="index.html">Bimbingan karya ilmiah</a> › <span>Monitoring bimbingan</span></nav>
    <div class="db-atas" id="ringkasan">
      <div>
        <h1>Monitoring Bimbingan Tugas Akhir</h1>
        <p class="db-sub"><span class="db-langsung">Data langsung</span> Diperbarui <?= e($diperbarui) ?></p>
      </div>
      <div class="db-atas-kanan">
        <label class="db-cari"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg><span class="sr">Cari nama atau judul</span><input id="cari" type="search" placeholder="Cari nama atau judul" autocomplete="off"></label>
        <button class="db-ikon-btn" id="tema" type="button" aria-label="Ganti tema terang atau gelap"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10Z"/></svg></button>
      </div>
    </div>

<?php if (!$mhs): ?>
    <div class="db-kartu"><p>Data bimbingan belum tersedia.</p></div>
<?php else: ?>
    <div class="db-saring">
      <span class="db-saring-label" id="lbl-j">Jenjang</span>
      <div class="db-seg" id="seg-jenjang" role="group" aria-labelledby="lbl-j">
        <button type="button" data-j="semua" aria-pressed="true">Semua</button>
<?php foreach (JENJANG as $j => $t): if (!$per_j[$j]) continue; ?>
        <button type="button" data-j="<?= $j ?>" aria-pressed="false"><?= $j ?> <?= $t ?></button>
<?php endforeach; ?>
      </div>
      <span class="db-saring-label" id="lbl-s">Status</span>
      <div class="db-seg" id="seg-status" role="group" aria-labelledby="lbl-s">
        <button type="button" data-s="semua" aria-pressed="true">Semua</button>
        <button type="button" data-s="jalan" aria-pressed="false">Berjalan</button>
        <button type="button" data-s="lulus" aria-pressed="false">Lulus</button>
<?php if ($tunggu): ?>
        <button type="button" data-s="tunggu" aria-pressed="false">Menunggu</button>
<?php endif; ?>
      </div>
    </div>

<?php if ($n_naik > 0): ?>
    <p class="db-gerak"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg><span><b><?= $n_naik ?> mahasiswa naik tahap</b> dalam 30 hari terakhir<?= $n_lulus_baru ? ', ' . $n_lulus_baru . ' di antaranya lulus' : '' ?>.</span></p>
<?php endif; ?>
    <section class="db-kpi-baris" aria-label="Angka utama">
      <div class="db-kartu db-kpi"><span class="db-kpi-label"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-6 7-6s7 2 7 6"/></svg></i>Mahasiswa</span><b class="db-kpi-angka" id="k-total"><?= $total ?></b><span class="db-kpi-ket" id="k-total-ket">S1 <?= $per_j['S1'] ?> · S2 <?= $per_j['S2'] ?> · S3 <?= $per_j['S3'] ?></span></div>
      <div class="db-kartu db-kpi"><span class="db-kpi-label"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 6v6l4 2"/><circle cx="12" cy="12" r="9"/></svg></i>Sedang berjalan</span><b class="db-kpi-angka" id="k-jalan"><?= $total - $n_lulus ?></b><span class="db-kpi-ket">belum sampai tahap akhir</span></div>
      <div class="db-kartu db-kpi"><span class="db-kpi-label"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg></i>Lulus</span><b class="db-kpi-angka" id="k-lulus"><?= $n_lulus ?></b><span class="db-kpi-ket">menuntaskan tahap akhir</span></div>
      <div class="db-kartu db-kpi"><span class="db-kpi-label"><i><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/></svg></i>Tingkat kelulusan</span><b class="db-kpi-angka" id="k-rasio"><?= $rasio ?>%</b><div class="db-meter" aria-hidden="true"><b id="k-meter" style="width:<?= $rasio ?>%"></b></div></div>
    </section>

    <div class="db-grid">
      <section class="db-kartu" id="tahap" aria-labelledby="h-tahap">
        <div class="db-kepala"><h2 id="h-tahap">Sebaran tahap</h2><span>jumlah mahasiswa di tiap tahap</span>
          <span class="db-kanan db-legenda"><span><i class="jalan"></i>Berjalan</span><span><i class="lulus"></i>Lulus</span></span></div>
        <div class="db-corong" id="corong"></div>
      </section>
      <section class="db-kartu" id="angkatan" aria-labelledby="h-akt">
        <div class="db-kepala"><h2 id="h-akt">Per kelompok angkatan</h2>
          <span class="db-kanan db-legenda"><span><i class="lulus"></i>Lulus</span><span><i class="jalan"></i>Berjalan</span></span></div>
        <div class="db-akt-daftar" id="akt"></div>
      </section>
    </div>

    <section class="db-kartu" id="daftar" aria-labelledby="h-daftar">
      <div class="db-kepala"><h2 id="h-daftar">Daftar mahasiswa</h2><span id="t-hasil" role="status"></span></div>
      <div class="db-gulir">
        <table>
          <thead><tr><th scope="col">Mahasiswa</th><th scope="col">Kelompok</th><th scope="col">Kemajuan</th><th scope="col">Status</th></tr></thead>
          <tbody id="t-badan">
<?php /* Isi awal untuk pembaca tanpa JavaScript dan mesin pencari; diganti monitoring.js. */ foreach ($mhs as $m): ?>
            <tr><td><?= e($m['nama']) ?><?= ($m['judul'] ?? '') !== '' ? ' <small>' . e($m['judul']) . '</small>' : '' ?></td><td><?= e($m['kelompok']) ?></td><td></td><td><?= e(label_status($m['jenjang'], $m['status'])) ?></td></tr>
<?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="db-tabel-kaki"><span id="t-hal"></span><span class="db-kanan"><button id="t-mundur" type="button">← Sebelumnya</button><button id="t-maju" type="button">Berikutnya →</button></span></div>
    </section>

    <div class="db-kartu db-ajak">
      <div>
        <b>Mahasiswa bimbingan baru</b>
        <p>Baca alur bimbingan dan aturannya, lalu buat akun dengan NIM Anda.</p>
      </div>
      <div class="db-ajak-tombol">
        <a class="utama" href="daftar.php">Daftar akun</a>
        <a href="panduan.html">Panduan mahasiswa</a>
      </div>
    </div>
    <p class="db-catatan">Diperbarui <?= e($diperbarui) ?>. Yang ditampilkan hanya nama, kelompok, judul, dan status bimbingan.</p>
<?php endif; ?>
  </main>
</div>
<script type="application/json" id="data-mon"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<script src="../assets/monitoring.js?v=<?= $ver('monitoring.js') ?>" defer></script>
</body>
</html>

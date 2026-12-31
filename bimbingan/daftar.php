<?php
/* ------------------------------------------------------------------
   Pendaftaran akun mahasiswa bimbingan.

   Mahasiswa membuat akunnya sendiri: NIM menjadi nama pengguna dan
   sandi dipilih sendiri. Semua pendaftaran menunggu persetujuan Dr. Dara
   di panel admin. Yang disimpan hanya hash sandi.

   Pagar formulir publik: token CSRF, pembatas percobaan per alamat,
   kolom jebakan untuk bot, dan tolakan untuk NIM yang sudah terdaftar
   atau masih menunggu.
   ------------------------------------------------------------------ */
require __DIR__ . '/../bimbingan-ronde.php';
mulai_sesi();

$galat = '';
$sukses = false;

$isi = ['nama' => '', 'nim' => '', 'jenjang' => '', 'angkatan' => '', 'prodi' => '', 'hp' => '', 'kontak' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '?';
    foreach ($isi as $k => $_) $isi[$k] = trim(preg_replace('/\s+/u', ' ', buang_tag((string) ($_POST[$k] ?? ''))));
    $isi['nim'] = preg_replace('/\s+/', '', $isi['nim']);
    $isi['kontak'] = strtolower($isi['kontak']);
    $isi['nama'] = nama_rapi($isi['nama']);
    $sandi = (string) ($_POST['sandi'] ?? '');
    $sandi2 = (string) ($_POST['sandi2'] ?? '');

    if ((string) ($_POST['situs_web'] ?? '') !== '') {
        $sukses = true;                       /* bot dibiarkan merasa berhasil */
    } elseif (!csrf_sah()) {
        $galat = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!boleh_mencoba('daftar-' . $ip, 25)) {
        $galat = 'Terlalu banyak percobaan dari jaringan ini. Coba lagi nanti.';
    } elseif (mb_strlen($isi['nama']) < 5 || mb_strlen($isi['nama']) > 80 || !preg_match('/^[\p{L}\'.,\- ]+$/u', $isi['nama'])) {
        $galat = 'Tulis nama lengkap sesuai data akademik, tanpa angka atau simbol.';
    } elseif (!preg_match('/^[0-9]{6,20}$/', $isi['nim'])) {
        $galat = 'NIM hanya berisi angka, 6 sampai 20 digit.';
    } elseif (!isset(JENJANG[$isi['jenjang']])) {
        $galat = 'Pilih jenjang.';
    } elseif (!preg_match('/^20\d\d$/', $isi['angkatan'])) {
        $galat = 'Angkatan ditulis empat angka, misalnya 2024.';
    } elseif (mb_strlen($isi['prodi']) < 3 || mb_strlen($isi['prodi']) > 80) {
        $galat = 'Jurusan wajib diisi.';
    } elseif (hp_rapi($isi['hp']) === '') {
        $galat = 'Nomor HP ditulis dengan awalan 08, 10 sampai 13 angka.';
    } elseif (strlen($isi['kontak']) > 120 || !filter_var($isi['kontak'], FILTER_VALIDATE_EMAIL)) {
        $galat = 'Alamat surel tidak sah.';
    } elseif (strlen($sandi) < 10) {
        $galat = 'Kata sandi minimal 10 karakter.';
    } elseif ($sandi !== $sandi2) {
        $galat = 'Kedua kata sandi tidak sama.';
    } elseif (empty($_POST['setuju'])) {
        $galat = 'Centang persetujuan penampilan data di papan monitoring.';
    } else {
        $menunggu = muat_daftar_akun();
        $nim_antre = array_column($menunggu, 'nim');
        if (nama_pengguna_ada($isi['nim'])) {
            $galat = 'NIM ini sudah punya akun. Silakan masuk, atau hubungi dara@unj.ac.id bila lupa sandi.';
        } elseif (in_array($isi['nim'], $nim_antre, true)) {
            $galat = 'NIM ini sudah mendaftar dan sedang menunggu persetujuan.';
        } elseif (count($menunggu) >= 200) {
            $galat = 'Antrean pendaftaran penuh. Hubungi dara@unj.ac.id.';
        } else {
            tambah_daftar_akun([
                'nama' => $isi['nama'], 'nim' => $isi['nim'], 'jenjang' => $isi['jenjang'],
                'angkatan' => $isi['angkatan'], 'prodi' => $isi['prodi'], 'hp' => hp_rapi($isi['hp']), 'judul' => '',
                'kontak' => $isi['kontak'], 'sandi' => password_hash($sandi, PASSWORD_DEFAULT),
                'waktu' => date('c'), 'setuju_tampil' => date('c'),
            ]);
            catat_gagal('daftar-' . $ip);     /* sekaligus penjatah: 25 kiriman per 15 menit, cukup untuk satu kelas sewifi */
            $sukses = true;
            kabar_dosen('Pendaftar baru: ' . $isi['nama'], $isi['nama'] . ' (' . $isi['jenjang'] . ', ' . $isi['prodi'] . ') mendaftar akun bimbingan dan menunggu persetujuan.', 'pendaftar');
        }
    }
}
$csrf = htmlspecialchars(token_csrf(), ENT_QUOTES);
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, follow">
<title>Daftar Akun Bimbingan, Portal Dr. Despinur Dara</title>
<link rel="icon" href="../assets/favicon.svg?v=tb1" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb1">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="../assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="ak halaman-masuk" data-grup="mengajar">
<header class="ak-bar">
  <div class="ak-bar-isi">
    <a class="ak-nama" href="../index.html"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><circle cx="31" cy="30" r="9.5" fill="#FFFFFF"/><circle cx="66" cy="16" r="9.5" fill="#E9B44C"/><path d="M48 92 C48 70 42 52 14 45 C12 68 24 86 48 92 Z" fill="#FFFFFF"/><path d="M52 92 C50 62 58 38 88 30 C94 62 80 86 52 92 Z" fill="#5CC4BE"/></svg><span>Belajar Bersama Dara</span></a>
  </div>
</header>
<main class="masuk-panggung">
  <section class="masuk-kartu">
<?php if ($sukses): ?>
    <p class="kicker">Pendaftaran terkirim</p>
    <h1>Menunggu persetujuan</h1>
    <p class="masuk-keterangan">Pendaftaran Anda sudah diterima. Setelah disetujui
      Dr. Dara, masuk ke portal bimbingan dengan <b>NIM</b> dan kata sandi yang Anda buat.
      Judul dan tautan naskah diisi setelah masuk.</p>
    <p class="masuk-kaki"><a href="progres.php">&larr; Lihat papan monitoring</a></p>
<?php else: ?>
    <p class="kicker">Mahasiswa bimbingan</p>
    <h1>Daftar akun</h1>
    <p class="masuk-keterangan">Untuk mahasiswa S1, S2, dan S3 yang dibimbing Dr. Dara.
      Akun aktif setelah disetujui. <a href="panduan.html">Baca panduan</a> sebelum mendaftar.
      <b>Semua kolom wajib diisi.</b></p>
<?php if ($galat): ?>
    <p class="masuk-galat" role="alert"><?= e($galat) ?></p>
<?php endif; ?>
    <form method="post" action="daftar.php">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <div class="jebakan" aria-hidden="true">
        <label for="situs_web">Situs web</label>
        <input id="situs_web" name="situs_web" type="text" tabindex="-1" autocomplete="off">
      </div>
      <label class="masuk-label" for="nama">Nama lengkap sesuai data akademik</label>
      <input class="masuk-input" id="nama" name="nama" type="text" value="<?= e($isi['nama']) ?>"
             autocomplete="name" minlength="5" maxlength="80" required autofocus>
      <label class="masuk-label" for="nim">NIM</label>
      <input class="masuk-input" id="nim" name="nim" type="text" value="<?= e($isi['nim']) ?>"
             inputmode="numeric" pattern="[0-9]{6,20}" maxlength="20" required>
      <label class="masuk-label" for="jenjang">Jenjang</label>
      <select class="masuk-input" id="jenjang" name="jenjang" required>
        <option value="" disabled<?= $isi['jenjang'] === '' ? ' selected' : '' ?>>Pilih jenjang</option>
<?php foreach (JENJANG as $j => $t): ?>
        <option value="<?= $j ?>"<?= $isi['jenjang'] === $j ? ' selected' : '' ?>><?= $j ?> &middot; <?= $t ?></option>
<?php endforeach; ?>
      </select>
      <label class="masuk-label" for="angkatan">Angkatan</label>
      <input class="masuk-input" id="angkatan" name="angkatan" type="text" value="<?= e($isi['angkatan']) ?>"
             inputmode="numeric" pattern="20[0-9]{2}" maxlength="4" placeholder="2024" required>
      <label class="masuk-label" for="prodi">Jurusan</label>
      <input class="masuk-input" id="prodi" name="prodi" type="text" value="<?= e($isi['prodi']) ?>" minlength="3" maxlength="80" required>
      <label class="masuk-label" for="hp">No HP (WhatsApp)</label>
      <input class="masuk-input" id="hp" name="hp" type="tel" value="<?= e($isi['hp']) ?>"
             inputmode="tel" autocomplete="tel" maxlength="20" placeholder="08xxxxxxxxxx" required>
      <label class="masuk-label" for="kontak">Surel aktif</label>
      <input class="masuk-input" id="kontak" name="kontak" type="email" value="<?= e($isi['kontak']) ?>"
             autocomplete="email" required>
      <label class="masuk-label" for="sandi">Kata sandi, minimal 10 karakter</label>
      <input class="masuk-input" id="sandi" name="sandi" type="password" minlength="10"
             autocomplete="new-password" required>
      <label class="masuk-label" for="sandi2">Ulangi kata sandi</label>
      <input class="masuk-input" id="sandi2" name="sandi2" type="password" minlength="10"
             autocomplete="new-password" required>
      <label class="pd-setuju"><input type="checkbox" name="setuju" value="1" required<?= !empty($_POST['setuju']) ? ' checked' : '' ?>>
        <span>Saya setuju nama, judul penelitian, dan status bimbingan saya ditampilkan di papan monitoring.</span></label>
      <button class="masuk-tombol" type="submit">Kirim pendaftaran</button>
    </form>
    <p class="masuk-kaki">NIM, nomor HP, dan surel hanya dipakai untuk keperluan bimbingan dan tidak ditampilkan ke publik.</p>
<?php endif; ?>
  </section>
  <p class="masuk-pulang"><a href="progres.php">&larr; Kembali ke papan monitoring</a></p>
</main>
</body>
</html>

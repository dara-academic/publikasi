<?php
/* ------------------------------------------------------------------
   Ganti kata sandi. Wajib bagi pemegang sandi bawaan, terbuka bagi
   siapa pun yang ingin mengganti. Sandi lama diminta lagi di sini
   supaya sesi yang tertinggal terbuka di komputer umum tidak bisa
   digunakan orang lain untuk membajak akun.
   ------------------------------------------------------------------ */
require __DIR__ . '/sesi.php';
$pengguna = wajib_masuk();
$galat = '';
$wajib = !empty($pengguna['wajib_ganti']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $lama = (string) ($_POST['sandi_lama'] ?? '');
    $baru = (string) ($_POST['sandi_baru'] ?? '');
    $ulang = (string) ($_POST['sandi_ulang'] ?? '');
    if (!csrf_sah()) {
        $galat = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif (!boleh_mencoba('ganti:' . $pengguna['email'])) {
        $galat = 'Terlalu banyak percobaan. Tunggu 15 menit lalu coba lagi.';
    } elseif (strlen($baru) < 10) {
        $galat = 'Kata sandi baru minimal 10 karakter.';
    } elseif ($baru !== $ulang) {
        $galat = 'Kata sandi baru dan ulangannya tidak sama.';
    } else {
        $sah = false;
        foreach (muat_pengguna() as $p) {
            if ($p['email'] === $pengguna['email']) {
                if (password_verify($lama, $p['sandi'])) {
                    $hash = password_hash($baru, PASSWORD_DEFAULT);
                    perbarui_pengguna($p['email'], [
                        'sandi' => $hash,
                        'wajib_ganti' => false,
                    ]);
                    /* perangkat ini tetap masuk, perangkat lain otomatis keluar */
                    session_regenerate_id(true);
                    $_SESSION['pengguna']['wajib_ganti'] = false;
                    $_SESSION['pengguna']['cap'] = cap_sandi($hash);
                    $sah = true;
                }
                break;
            }
        }
        if ($sah) {
            header('Location: ' . ($pengguna['peran'] === 'admin' ? '/akun.php' : '/bimbingan/rekap.php'));
            exit;
        }
        catat_gagal('ganti:' . $pengguna['email']);
        $galat = 'Kata sandi lama tidak cocok.';
    }
}
$csrf = htmlspecialchars(token_csrf(), ENT_QUOTES);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Ganti Kata Sandi, Portal Dr. Despinur Dara</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="ak halaman-masuk" data-grup="mengajar">
<header class="ak-bar">
  <div class="ak-bar-isi">
    <a class="ak-nama" href="index.html"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg><span>Belajar Bersama Dara</span></a>
    <span class="rekap-siapa"><b><?= htmlspecialchars($pengguna['nama'], ENT_QUOTES) ?></b>
      &middot; <a href="keluar.php">Keluar</a></span>
  </div>
</header>
<main class="masuk-panggung">
  <section class="masuk-kartu">
    <p class="kicker">Keamanan akun</p>
    <h1>Ganti kata sandi</h1>
    <p class="masuk-keterangan">
      <?= $wajib
          ? 'Anda masih memakai kode akses awal. Ganti dengan kata sandi pilihan sendiri untuk melanjutkan.'
          : 'Masukkan kata sandi lama, lalu tentukan penggantinya. Minimal 10 karakter.' ?>
    </p>
    <?php if ($galat): ?>
    <p class="masuk-galat" role="alert"><?= htmlspecialchars($galat, ENT_QUOTES) ?></p>
    <?php endif; ?>
    <form method="post" action="ganti-sandi.php">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <label class="masuk-label" for="sandi_lama"><?= $wajib ? 'Kode akses awal' : 'Kata sandi lama' ?></label>
      <input class="masuk-input" id="sandi_lama" name="sandi_lama" type="password"
             autocomplete="current-password" required autofocus>
      <label class="masuk-label" for="sandi_baru">Kata sandi baru</label>
      <input class="masuk-input" id="sandi_baru" name="sandi_baru" type="password"
             autocomplete="new-password" minlength="10" required>
      <label class="masuk-label" for="sandi_ulang">Ulangi kata sandi baru</label>
      <input class="masuk-input" id="sandi_ulang" name="sandi_ulang" type="password"
             autocomplete="new-password" minlength="10" required>
      <button class="masuk-tombol" type="submit">Simpan kata sandi baru</button>
    </form>
  </section>
</main>
</body>
</html>

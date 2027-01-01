<?php
/* ------------------------------------------------------------------
   Notifikasi email: pengaturan kotak pengirim, alamat dosen, dan catatan
   kirim. Hanya admin. Kata sandi kotak email tidak pernah ditampilkan
   kembali; kolomnya dibiarkan kosong bila tidak ingin menggantinya.
   ------------------------------------------------------------------ */
require __DIR__ . '/panel-rangka.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] !== 'admin') { header('Location: /bimbingan/rekap.php'); exit; }
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $k = konfig_surel(); $baik = true;
    if (!csrf_sah()) { $baik = false; $pesan = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'; }
    elseif (($_POST['aksi'] ?? '') === 'uji') {
        $galat = surel_aktif() ? kirim_surel($k['tujuan'], 'Uji notifikasi portal bimbingan', 'Notifikasi email portal bimbingan sudah berfungsi.', 'uji') : 'notifikasi belum aktif';
        $baik = $galat === '';
        $pesan = $baik ? 'Surel uji terkirim ke ' . $k['tujuan'] . '. Periksa juga folder spam.' : 'Surel uji gagal: ' . $galat . '.';
    } else {
        $baru = ['aktif' => !empty($_POST['aktif']), 'host' => strtolower(trim((string) ($_POST['host'] ?? ''))), 'port' => (int) ($_POST['port'] ?? 465),
            'pengguna' => strtolower(trim((string) ($_POST['pengguna'] ?? ''))), 'sandi' => (string) ($_POST['sandi'] ?? ''),
            'tujuan' => strtolower(trim((string) ($_POST['tujuan'] ?? ''))), 'google' => strtolower(trim((string) ($_POST['google'] ?? '')))];
        /* Sandi lama hanya dipakai lagi bila kotak dan servernya tidak berubah. */
        if ($baru['sandi'] === '' && $baru['host'] === ($k['host'] ?? '') && $baru['pengguna'] === ($k['pengguna'] ?? '')) $baru['sandi'] = $k['sandi'] ?? '';
        $pesan = '';
        if (!filter_var($baru['tujuan'], FILTER_VALIDATE_EMAIL)) $pesan = 'Alamat dosen tidak sah.';
        elseif ($baru['google'] !== '' && !filter_var($baru['google'], FILTER_VALIDATE_EMAIL)) $pesan = 'Akun Google dosen tidak sah.';
        elseif (!in_array($baru['port'], [465, 587], true)) $pesan = 'Port hanya 465 atau 587.';
        elseif ($baru['host'] !== '' && !preg_match('/^[a-z0-9.-]+\.[a-z]{2,}$/', $baru['host'])) $pesan = 'Alamat server email tidak sah.';
        elseif ($baru['aktif'] && !filter_var($baru['pengguna'], FILTER_VALIDATE_EMAIL)) $pesan = 'Isi alamat kotak pengirim.';
        elseif ($baru['aktif'] && ($baru['host'] === '' || $baru['sandi'] === '')) $pesan = 'Isi server dan kata sandi kotak pengirim sebelum mengaktifkan.';
        $baik = $pesan === '' && simpan_konfig_surel($baru);
        if ($pesan === '') $pesan = $baik ? 'Pengaturan disimpan.' . ($baru['aktif'] ? ' Kirim email uji untuk memastikan.' : '') : 'Pengaturan gagal disimpan.';
    }
    $_SESSION['pesan_surel'] = [$baik, $pesan];
    header('Location: /admin-surel.php'); exit;
}
[$baik, $pesan] = $_SESSION['pesan_surel'] ?? [true, ''];
unset($_SESSION['pesan_surel']);
$k = konfig_surel() + ['aktif' => false, 'host' => 'smtp.hostinger.com', 'port' => 465, 'pengguna' => '', 'tujuan' => 'dara@unj.ac.id', 'google' => ''];
$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
$log = array_reverse(array_slice(muat_log_surel(), -30));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Notifikasi email, Portal Dr. Despinur Dara</title>
<link rel="icon" href="/assets/favicon.svg?v=tb2" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb2">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="/assets/panel.css?v=<?= filemtime(__DIR__ . '/assets/panel.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php rangka_buka('Notifikasi surel', 'surel', $pengguna); ?>
<?php if ($pesan !== ''): ?>
      <p class="pn-pesan<?= $baik ? '' : ' galat' ?>" role="status"><?= e($pesan) ?></p>
<?php endif; ?>
      <p class="pn-lead">Email dikirim ke dosen saat ada pendaftar atau naskah masuk, dan ke mahasiswa saat akun disetujui atau naskah selesai diperiksa. Status sekarang: <b><?= surel_aktif() ? 'aktif' : 'belum aktif' ?></b>.</p>
      <form method="post" class="pn-kartu pn-form"><?= $csrf ?><input type="hidden" name="aksi" value="simpan">
        <h2 style="margin:0">Penerima</h2>
        <div class="pn-baris">
          <label>Alamat email dosen<input class="masuk-input" type="email" name="tujuan" required value="<?= e($k['tujuan']) ?>"><small>Pemberitahuan masuk ke sini, jadi muncul di HP lewat aplikasi email.</small></label>
          <label>Akun Google dosen (boleh kosong)<input class="masuk-input" type="email" name="google" value="<?= e($k['google']) ?>"><small>Ditampilkan ke mahasiswa sebagai akun yang diberi akses naskah.</small></label>
        </div>
        <h2 style="margin:6px 0 0">Kotak pengirim</h2>
        <div class="pn-baris">
          <label>Alamat kotak email<input class="masuk-input" type="email" name="pengguna" autocomplete="off" placeholder="notifikasi@despinurdara.id" value="<?= e($k['pengguna']) ?>"></label>
          <label>Kata sandi<input class="masuk-input" type="password" name="sandi" autocomplete="new-password" placeholder="<?= ($k['sandi'] ?? '') !== '' ? 'Tersimpan, kosongkan bila tidak diganti' : '' ?>"></label>
          <label>Server SMTP<input class="masuk-input" name="host" value="<?= e($k['host']) ?>"></label>
          <label>Port<select class="masuk-input" name="port"><option<?= (int) $k['port'] === 465 ? ' selected' : '' ?>>465</option><option<?= (int) $k['port'] === 587 ? ' selected' : '' ?>>587</option></select></label>
        </div>
        <label class="pd-setuju"><input type="checkbox" name="aktif" value="1"<?= $k['aktif'] ? ' checked' : '' ?>><span>Aktifkan pengiriman email</span></label>
        <div class="pn-aksi"><button class="pn-btn">Simpan pengaturan</button></div>
      </form>
<?php if (surel_aktif()): ?>
      <form method="post" class="pn-aksi"><?= $csrf ?><input type="hidden" name="aksi" value="uji"><button class="pn-btn garis">Kirim email uji ke <?= e($k['tujuan']) ?></button></form>
<?php endif; ?>
      <h2>Catatan kirim</h2>
<?php if (!$log): ?>
      <p class="pn-kosong">Belum ada email yang dikirim.</p>
<?php else: ?>
      <div class="pn-kartu pn-gulir"><table class="pn-tabel"><thead><tr><th>Waktu</th><th>Tujuan</th><th>Perihal</th><th>Hasil</th></tr></thead><tbody>
<?php foreach ($log as $x): ?>
        <tr><td><?= e($x['waktu']) ?></td><td><?= e($x['ke']) ?></td><td><?= e($x['perihal']) ?></td><td><?= e($x['hasil']) ?></td></tr>
<?php endforeach; ?>
      </tbody></table></div>
<?php endif; ?>
<?php rangka_tutup(); ?>
</body>
</html>

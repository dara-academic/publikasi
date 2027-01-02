<?php
/* ------------------------------------------------------------------
   Bimbingan saya: ruang kerja mahasiswa dengan dosen pembimbing.

   Mahasiswa melihat tahap, giliran siapa sekarang, seluruh ronde naskah
   beserta keputusan dosen, dan mengirim ronde berikutnya. Naskahnya tetap
   di Google Drive mahasiswa; yang disimpan hanya tautannya. Setiap tindakan
   dibatasi ke data milik akun yang sedang masuk.
   Akun dosen (bukan admin) melihat daftar tanpa bisa mengubah.
   ------------------------------------------------------------------ */
require __DIR__ . '/../panel-rangka.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] === 'admin') { header('Location: /admin-antrean.php'); exit; }
terapkan_migrasi();
$dosen = $pengguna['peran'] === 'dosen';
$m = $dosen ? null : mhs_milik($pengguna['email'], $pengguna['nama']);
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');
    $galat = ''; $pesan = '';
    if (!$m) {
        $galat = 'Akun ini belum tertaut ke data bimbingan.';
    } elseif (!csrf_sah()) {
        $galat = 'Sesi formulir kedaluwarsa. Periksa isiannya, lalu kirim lagi.';
        if ($aksi === 'kirim') foreach (['judul', 'bagian', 'tautan', 'pesan'] as $k) $_SESSION['isian_ronde'][$k] = mb_substr((string) ($_POST[$k] ?? ''), 0, 1000);
    } elseif ($aksi === 'kirim') {
        $h = kirim_ronde((int) $m['id'], $_POST);
        if (isset($h['galat'])) {
            $galat = $h['galat'];
            foreach (['judul', 'bagian', 'tautan', 'pesan'] as $k) $_SESSION['isian_ronde'][$k] = mb_substr((string) ($_POST[$k] ?? ''), 0, 1000);
        } else {
            $r = $h['ronde'];
            $pesan = 'R' . $r['no'] . ' terkirim. Hasil pemeriksaan akan muncul di halaman ini.';
            kabar_dosen('Naskah masuk: ' . $m['nama'] . ', R' . $r['no'],
                $m['nama'] . ' (' . $m['jenjang'] . ') mengirim naskah R' . $r['no'] . ', bagian ' . $r['bagian'] . '.');
        }
    } elseif ($aksi === 'tautan') {
        $galat = ganti_tautan((int) ($_POST['id'] ?? 0), (int) $m['id'], (string) ($_POST['tautan'] ?? ''));
        $pesan = 'Tautan naskah diperbarui.';
    } elseif ($aksi === 'profil') {
        $hp = hp_rapi((string) ($_POST['hp'] ?? ''));
        $prodi = _teks_bersih($_POST['prodi'] ?? '', 80);
        $surel = strtolower(trim((string) ($_POST['kontak'] ?? '')));
        if ($prodi === '') $galat = 'Jurusan wajib diisi.';
        elseif ($hp === '') $galat = 'Nomor HP ditulis dengan awalan 08, 10 sampai 13 angka.';
        elseif (!filter_var($surel, FILTER_VALIDATE_EMAIL)) $galat = 'Alamat email tidak sah.';
        else { ubah_mhs((int) $m['id'], ['hp' => $hp, 'prodi' => $prodi, 'kontak' => $surel]); $pesan = 'Data kontak disimpan.'; }
    }
    $_SESSION['pesan_ronde'] = $galat !== '' ? ['galat', $galat] : ['baik', $pesan];
    header('Location: /bimbingan/rekap.php' . ($galat !== '' && $aksi === 'kirim' ? '#kirim' : ''));
    exit;
}

[$nada, $pesan] = $_SESSION['pesan_ronde'] ?? ['', ''];
$isian = $_SESSION['isian_ronde'] ?? [];
unset($_SESSION['pesan_ronde'], $_SESSION['isian_ronde']);
$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Bimbingan saya, Portal Dr. Despinur Dara</title>
<link rel="icon" href="/assets/favicon.svg?v=tb2" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb2">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/../assets/style.css') ?>">
<link rel="stylesheet" href="/assets/panel.css?v=<?= filemtime(__DIR__ . '/../assets/panel.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php rangka_buka($dosen ? 'Rincian bimbingan' : 'Bimbingan saya', 'saya', $pengguna, false); ?>
<?php if ($pesan !== ''): ?>
      <p class="pn-pesan<?= $nada === 'galat' ? ' galat' : '' ?>" role="<?= $nada === 'galat' ? 'alert' : 'status' ?>"><?= e($pesan) ?></p>
<?php endif; ?>
<?php if ($dosen):
    $semua = muat_mhs();
    usort($semua, fn($a, $b) => [$a['jenjang'], $a['kelompok'], $a['nama']] <=> [$b['jenjang'], $b['kelompok'], $b['nama']]); ?>
      <div class="pn-kartu pn-gulir"><table class="pn-tabel">
        <thead><tr><th>Nama</th><th>Jenjang</th><th>NIM</th><th>Judul</th><th>Status</th></tr></thead>
        <tbody>
<?php foreach ($semua as $x): ?>
          <tr><td><b><?= e($x['nama']) ?></b><small><?= e($x['kelompok']) ?></small></td><td><?= e($x['jenjang']) ?></td><td><?= e($x['nim'] ?: '-') ?></td>
            <td><?= e($x['judul'] ?: '-') ?></td><td><?= e(label_status($x['jenjang'], $x['status'])) ?></td></tr>
<?php endforeach; ?>
        </tbody>
      </table></div>
<?php elseif (!$m): ?>
      <p class="pn-kosong">Akun <b><?= e($pengguna['nama']) ?></b> belum tertaut ke data bimbingan. Hubungi <a href="mailto:dara@unj.ac.id">dara@unj.ac.id</a>.</p>
<?php else:
    $urut = urut_status($m['jenjang'], $m['status']);
    $ronde = ronde_mhs((int) $m['id']);
    $akhir = $ronde[0] ?? null;
    $lulus = sudah_lulus($m);
    $karya = strtolower(JENJANG[$m['jenjang']] ?? 'penelitian');
    $no = !$akhir ? 1 : (int) $akhir['no'] + ($akhir['status'] === 'tautan-gagal' ? 0 : 1);
    $boleh = !$lulus && !($akhir && di_dosen($akhir));
    $lengkap = ($m['hp'] ?? '') !== '' && ($m['prodi'] ?? '') !== '' && ($m['kontak'] ?? '') !== '';
    /* Satu kalimat: sekarang giliran siapa. */
    if ($lulus) $giliran = ['toga', 'Bimbingan selesai', 'Selamat, Anda sudah lulus. Riwayat bimbingan tetap bisa dibaca di halaman ini.'];
    elseif (strncmp($m['status'], 'acc-', 4) === 0 && !($akhir && (di_dosen($akhir) || $akhir['status'] === 'tautan-gagal')))
        $giliran = ['centang', label_status($m['jenjang'], $m['status']), 'Naskah disetujui untuk maju ujian. Hasil ujian dicatat oleh Dr. Dara setelah ujian selesai.'];
    elseif (!$akhir) $giliran = ['kirim', 'Giliran Anda: kirim naskah pertama', 'Siapkan naskah di Google Drive, lalu kirim judul dan tautannya lewat formulir di bawah.'];
    elseif ($akhir['status'] === 'menunggu') $giliran = ['jam', 'R' . $akhir['no'] . ' menunggu diperiksa', 'Dikirim ' . tanggal_singkat($akhir['dikirim']) . '. Tautan masih bisa diganti sampai naskah mulai diperiksa.'];
    elseif ($akhir['status'] === 'diperiksa') $giliran = ['jam', 'R' . $akhir['no'] . ' sedang diperiksa', 'Dr. Dara sedang membaca naskah Anda. Komentar ditulis langsung di berkas Google Drive.'];
    elseif ($akhir['status'] === 'tautan-gagal') $giliran = ['kirim', 'Giliran Anda: perbaiki tautan R' . $akhir['no'], 'Naskah belum bisa dibuka. Atur aksesnya menjadi Pemberi komentar, lalu kirim ulang. Nomor ronde tidak bertambah.'];
    elseif ($akhir['status'] === 'acc') $giliran = ['kirim', 'Giliran Anda: kirim R' . $no, 'Tahap sekarang: ' . label_status($m['jenjang'], $m['status']) . '. Lanjutkan ke bagian berikutnya, lalu kirim naskahnya.'];
    elseif ($akhir['status'] === 'setuju') $giliran = ['centang', 'R' . $akhir['no'] . ' disetujui', 'Lanjutkan ke bagian berikutnya, lalu kirim sebagai R' . $no . '.'];
    else $giliran = ['kirim', 'Giliran Anda: kirim R' . $no, 'Baca komentar di berkas R' . $akhir['no'] . ', perbaiki, lalu kirim naskah berikutnya.'];
    $nilai = fn(string $k, string $bawaan = '') => e($isian[$k] ?? $bawaan);
?>
      <section class="pn-kartu pn-profil">
        <h2><?= e($m['nama']) ?></h2>
        <p class="pn-meta"><?= e($m['jenjang'] . ' ' . (JENJANG[$m['jenjang']] ?? '')) ?><?= ($m['prodi'] ?? '') !== '' ? ', ' . e($m['prodi']) : '' ?><?= $m['nim'] !== '' ? ' &middot; NIM ' . e($m['nim']) : '' ?></p>
        <p class="pn-judul"><?= e($m['judul'] ?: 'Judul ' . $karya . ' diisi saat mengirim naskah pertama.') ?></p>
        <ol class="pn-tahap" aria-label="Tahapan bimbingan">
<?php foreach (array_values(status_jenjang($m['jenjang'])) as $i => $lbl): ?>
          <li class="<?= $i < $urut || $lulus ? 'sudah' : ($i === $urut ? 'kini' : '') ?>"<?= $i === $urut ? ' aria-current="step"' : '' ?>><?= e($lbl) ?></li>
<?php endforeach; ?>
        </ol>
        <div class="pn-aksi" style="margin-top:18px"><a class="pn-btn garis kecil" href="/bimbingan/kartu.php"><?= ikon_panel('berkas') ?>Cetak kartu bimbingan</a></div>
      </section>

      <div class="pn-giliran"><?= ikon_panel($giliran[0]) ?><div><b><?= e($giliran[1]) ?></b><p><?= e($giliran[2]) ?></p></div></div>

<?php if (!$lengkap): ?>
      <section class="pn-kartu">
        <h2>Lengkapi data kontak</h2>
        <form method="post" class="pn-form"><?= $csrf ?><input type="hidden" name="aksi" value="profil">
          <div class="pn-baris">
            <label>Jurusan<input class="masuk-input" name="prodi" maxlength="80" required value="<?= e($m['prodi'] ?? '') ?>"></label>
            <label>No HP (WhatsApp)<input class="masuk-input" name="hp" type="tel" inputmode="tel" maxlength="20" required placeholder="08xxxxxxxxxx" value="<?= e($m['hp'] ?? '') ?>"></label>
            <label>Email<input class="masuk-input" name="kontak" type="email" maxlength="120" required value="<?= e($m['kontak']) ?>"></label>
          </div>
          <div class="pn-aksi"><button class="pn-btn">Simpan data</button></div>
        </form>
      </section>
<?php endif; ?>

<?php if ($boleh): $ulang = $akhir && $akhir['status'] === 'tautan-gagal'; $akses = konfig_surel()['google'] ?? ''; ?>
      <section class="pn-kartu" id="kirim">
        <h2><?= $ulang ? 'Kirim ulang R' . $no : 'Kirim naskah R' . $no ?></h2>
        <form method="post" class="pn-form"><?= $csrf ?><input type="hidden" name="aksi" value="kirim">
          <label>Judul <?= e($karya) ?><input class="masuk-input" name="judul" minlength="10" maxlength="300" required value="<?= $nilai('judul', $m['judul']) ?>">
            <small>Wajib diisi. Judul ini tampil di papan monitoring dan bisa diperbarui pada setiap kiriman.</small></label>
          <div class="pn-baris">
            <label>Bagian naskah<input class="masuk-input" name="bagian" maxlength="80" required placeholder="Proposal, Bab 4, atau naskah lengkap" value="<?= $nilai('bagian', $ulang ? $akhir['bagian'] : '') ?>"></label>
            <label>Tanggal kirim<input class="masuk-input" value="<?= tanggal_singkat(date('Y-m-d')) ?>, tercatat otomatis" disabled></label>
          </div>
          <label>Tautan Google Drive<input class="masuk-input" name="tautan" type="url" maxlength="500" required placeholder="https://docs.google.com/document/..." value="<?= $nilai('tautan') ?>">
            <small>Di Google Drive buka Bagikan, lalu <?= $akses !== '' ? 'tambahkan <b>' . e($akses) . '</b>' : 'pilih Siapa saja yang memiliki link' ?> sebagai <b>Pemberi komentar</b>. Pakai berkas baru untuk setiap ronde supaya komentar lama tetap terbaca.</small></label>
          <label><?= $no > 1 ? 'Yang diperbaiki sejak ronde sebelumnya' : 'Pesan untuk dosen (boleh kosong)' ?><textarea class="masuk-input" name="pesan" maxlength="1000"<?= $no > 1 ? ' required minlength="10"' : '' ?>><?= $nilai('pesan', $ulang ? $akhir['pesan'] : '') ?></textarea></label>
          <div class="pn-aksi"><button class="pn-btn"><?= ikon_panel('kirim') ?>Kirim R<?= $no ?></button></div>
        </form>
      </section>
<?php endif; ?>

      <h2>Riwayat naskah</h2>
<?php if (!$ronde): ?>
      <p class="pn-kosong">Belum ada naskah yang dikirim.</p>
<?php endif; foreach ($ronde as $r) echo kartu_ronde($r, $m, $r['id'] === $akhir['id'] && $r['status'] === 'menunggu' ? 'ganti' : '', $csrf); ?>

      <h2>Riwayat tahap</h2>
      <div class="pn-kartu pn-gulir"><table class="pn-tabel"><tbody>
<?php foreach (array_reverse($m['riwayat'] ?? []) as $x): ?>
        <tr><td><?= e(tanggal_singkat($x['tgl'])) ?></td><td><b><?= e(label_status($m['jenjang'], $x['ke'])) ?></b></td></tr>
<?php endforeach; if (empty($m['riwayat'])): ?>
        <tr><td>Belum ada perubahan tahap.</td></tr>
<?php endif; ?>
      </tbody></table></div>
      <p class="pn-meta">Ada data yang tidak sesuai? Sampaikan ke <a href="mailto:dara@unj.ac.id">dara@unj.ac.id</a>.</p>
<?php endif; ?>
<?php rangka_tutup(); ?>
</body>
</html>

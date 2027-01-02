<?php
/* ------------------------------------------------------------------
   Ringkasan panel admin: yang perlu ditindaklanjuti, kunjungan situs,
   naskah terbaru, dan jumlah isi situs. Hanya admin.
   ------------------------------------------------------------------ */
require __DIR__ . '/panel-rangka.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] !== 'admin') { header('Location: /bimbingan/rekap.php'); exit; }
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }

$h = hitung_panel();
$mhs = []; foreach (muat_mhs() as $x) $mhs[(int) $x['id']] = $x;
$lulus = count(array_filter($mhs, 'sudah_lulus'));
$ujian = count(array_filter($mhs, fn($m) => strncmp($m['status'], 'acc-', 4) === 0));
$tahan = count(array_filter($mhs, 'tertahan'));
$baru = array_values(array_filter(muat_ronde(), fn($r) => isset($mhs[(int) $r['mhs']])));
usort($baru, fn($a, $b) => strcmp($b['dikirim'], $a['dikirim']));
$baru = array_slice($baru, 0, 5);
$log = log_kunjungan();
$awal = (string) (array_key_first($log) ?? '');
$tugas = [
    [$h['naskah'], '/admin-antrean.php', 'Naskah menunggu diperiksa', 'Buka naskah, beri komentar, lalu simpan keputusan'],
    [$h['pendaftar'], '/admin-bimbingan.php', 'Pendaftar menunggu persetujuan', 'Akun mahasiswa aktif setelah disetujui'],
    [$ujian, '/admin-antrean.php?saring=ujian#aktif', 'ACC menunggu hasil ujian', 'Catat Lulus setelah ujian selesai'],
    [$tahan, '/admin-antrean.php?saring=tahan#aktif', 'Mahasiswa tertahan 3 bulan atau lebih', 'Belum naik tahap, perlu dihubungi'],
    [$h['komentar'], '/admin-komentar.php', 'Pertanyaan pengunjung', 'Setujui, balas, atau hapus'],
];
$isi = [['Materi kuliah', count(muat_materi()), '/admin-materi.php'], ['Paper', count(muat_paper()), '/admin-bedah.php'], ['Buku', count(muat_buku()), '/admin-buku.php'],
        ['Kegiatan di galeri', count(muat_galeri()), '/admin-galeri.php'], ['Akun', count(muat_pengguna()), '/akun.php']];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Ringkasan, Portal Dr. Despinur Dara</title>
<link rel="icon" href="/assets/favicon.svg?v=tb2" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb2">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="/assets/panel.css?v=<?= filemtime(__DIR__ . '/assets/panel.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php rangka_buka('Ringkasan', 'admin', $pengguna); ?>
<?php if (!surel_aktif()): ?>
      <div class="pn-pesan"><span>Notifikasi email belum aktif. Naskah dan pendaftar baru hanya terlihat di panel ini.</span><a class="pn-btn kecil" href="admin-surel.php">Atur notifikasi</a></div>
<?php endif; ?>
      <div class="pn-angka">
        <div><b><?= angka_id(jumlah_kunjungan()) ?></b><span>kunjungan halaman<?= $awal !== '' ? ' sejak ' . e(tanggal_singkat($awal)) : '' ?></span></div>
        <div><b><?= angka_id(jumlah_kunjungan(date('Y-m-d'))) ?></b><span>kunjungan hari ini</span></div>
        <div><b><?= count($mhs) - $lulus ?></b><span>mahasiswa dalam bimbingan</span></div>
        <div><b><?= $lulus ?></b><span>mahasiswa lulus</span></div>
      </div>
      <div class="pn-dua">
        <section class="pn-kartu">
          <h2>Perlu ditindaklanjuti</h2>
          <ul class="pn-tugas">
<?php foreach ($tugas as [$n, $url, $t, $ket]): ?>
            <li class="<?= $n ? 'ada' : '' ?>"><a href="<?= $url ?>"><b><?= (int) $n ?></b><span><?= e($t) ?><small><?= e($ket) ?></small></span></a></li>
<?php endforeach; ?>
          </ul>
        </section>
        <section class="pn-kartu">
          <h2>Isi situs</h2>
          <table class="pn-tabel"><tbody>
<?php foreach ($isi as [$t, $n, $url]): ?>
            <tr><td><a href="<?= $url ?>"><?= e($t) ?></a></td><td class="kanan"><b><?= (int) $n ?></b></td></tr>
<?php endforeach; ?>
          </tbody></table>
        </section>
      </div>
      <section class="pn-kartu">
        <h2>Kunjungan 14 hari terakhir</h2>
        <?= grafik_kunjungan(14) ?>
        <p class="pn-meta"><a href="admin-statistik.php">Lihat log kunjungan lengkap</a></p>
      </section>
<?php if ($baru): ?>
      <section class="pn-kartu pn-gulir">
        <h2>Naskah terbaru</h2>
        <table class="pn-tabel"><tbody>
<?php foreach ($baru as $r): $m = $mhs[(int) $r['mhs']]; ?>
          <tr><td><a href="admin-antrean.php?m=<?= (int) $m['id'] ?>"><?= e($m['nama']) ?></a><small>R<?= (int) $r['no'] ?>, <?= e($r['bagian']) ?></small></td><td><?= e(tanggal_singkat($r['dikirim'])) ?></td><td class="kanan"><span class="pn-st <?= warna_ronde($r['status']) ?>"><?= e(label_ronde($r)) ?></span></td></tr>
<?php endforeach; ?>
        </tbody></table>
      </section>
<?php endif; ?>
<?php rangka_tutup(); ?>
</body>
</html>

<?php
/* ------------------------------------------------------------------
   Statistik. Hanya admin.

   Ringkasan kunjungan, unduhan, dan buka paper/buku, dibaca dari
   penghitung sederhana di statistik.json. Tanpa cookie, tanpa pihak
   ketiga: semua angka dari server sendiri.
   ------------------------------------------------------------------ */
require __DIR__ . '/panel-rangka.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] !== 'admin') {
    header('Location: /bimbingan/rekap.php');
    exit;
}

function ee($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }

/* Catatan Tanya situs: kosongkan atas permintaan admin (CSRF wajib). */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['aksi'] ?? '') === 'kosongkan_tanya' && csrf_sah()) {
    hapus_catatan_tanya();
    header('Location: /admin-statistik.php#tanya');
    exit;
}
$tanya = muat_tanya();
uasort($tanya, fn($x, $y) => [(int) $y['n'], (string) $y['z']] <=> [(int) $x['n'], (string) $x['z']]);
$tanya_kosong = array_filter($tanya, fn($x) => ($x['h'] ?? '') === 'kosong');
$total_tanya = array_sum(array_map(fn($x) => (int) $x['n'], $tanya));

$stat = baca_statistik();
$lihat = $unduh = $buka = [];
foreach ($stat as $k => $v) {
    if (strncmp($k, 'lihat:', 6) === 0)      $lihat[substr($k, 6)] = (int) $v;
    elseif (strncmp($k, 'unduh:', 6) === 0)  $unduh[substr($k, 6)] = (int) $v;
    elseif (strncmp($k, 'buka:', 5) === 0)   $buka[substr($k, 5)]  = (int) $v;
}
arsort($lihat); arsort($unduh); arsort($buka);
$total_lihat = array_sum($lihat);
$total_unduh = array_sum($unduh);
$total_buka  = array_sum($buka);

$judul_paper = $judul_buku = [];
foreach (muat_paper() as $p) $judul_paper[(int) $p['id']] = $p['judul'];
foreach (muat_buku() as $b)  $judul_buku[(int) $b['id']]  = $b['judul'];

function nama_buka(string $k, array $jp, array $jb): string {
    [$t, $id] = array_pad(explode(':', $k, 2), 2, '');
    $id = (int) $id;
    if ($t === 'paper') return $jp[$id] ?? ('Paper #' . $id . ' (dihapus)');
    if ($t === 'buku')  return $jb[$id] ?? ('Buku #' . $id . ' (dihapus)');
    return $k;
}
$kosong = ($total_lihat + $total_unduh + $total_buka) === 0;

/* Perujuk dan perangkat dari log harian, 30 hari terakhir. */
$rujukan = []; $perangkat = ['Ponsel' => 0, 'Tablet' => 0, 'Desktop' => 0];
foreach (array_slice(array_keys(log_kunjungan()), -30) as $hari) {
    $fh = @fopen(__DIR__ . '/data/' . $hari . '.tsv', 'r');
    if (!$fh) continue;
    while (($ln = fgets($fh)) !== false) {
        $c = explode("\t", rtrim($ln, "\r\n"));
        if (count($c) < 5) continue;
        $w = (int) $c[4];
        if ($w > 0) $perangkat[$w < 768 ? 'Ponsel' : ($w < 1024 ? 'Tablet' : 'Desktop')]++;
        $host = $c[3] !== '' ? preg_replace('/^www\./', '', strtolower((string) (parse_url($c[3], PHP_URL_HOST) ?: $c[3]))) : '';
        if ($host !== '') $rujukan[$host] = ($rujukan[$host] ?? 0) + 1;
    }
    fclose($fh);
}
arsort($rujukan);
$ada_tsv = (bool) log_kunjungan();
$total_perangkat = array_sum($perangkat);
$awal_log = (string) (array_key_first(log_kunjungan()) ?? '');
/* Rekap per bulan, terbaru di atas. */
$bulanan = [];
foreach (log_kunjungan() as $t => $x) {
    $b = substr($t, 0, 7);
    $bulanan[$b] = ['kunjungan' => ($bulanan[$b]['kunjungan'] ?? 0) + $x['kunjungan'], 'orang' => ($bulanan[$b]['orang'] ?? 0) + $x['orang'], 'hari' => ($bulanan[$b]['hari'] ?? 0) + 1];
}
krsort($bulanan);
function nama_bulan(string $ym): string {
    $n = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    return ($n[(int) substr($ym, 5, 2) - 1] ?? '') . ' ' . substr($ym, 0, 4);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Statistik, Portal Dr. Despinur Dara</title>
<link rel="icon" href="assets/favicon.svg?v=tb2" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb2">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="/assets/panel.css?v=<?= filemtime(__DIR__ . '/assets/panel.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php rangka_buka('Kunjungan', 'statistik', $pengguna); ?>
  <p class="pn-lead">Angka kunjungan, unduhan, dan buka paper atau buku. Dihitung sendiri di server, tanpa cookie dan tanpa pihak ketiga.</p>

  <div class="pn-angka">
    <div><b><?= angka_id(jumlah_kunjungan()) ?></b><span>kunjungan halaman<?= $awal_log !== '' ? ' sejak ' . ee(tanggal_singkat($awal_log)) : '' ?></span></div>
    <div><b><?= angka_id(jumlah_kunjungan(date('Y-m-d'))) ?></b><span>hari ini, dari <?= angka_id(jumlah_kunjungan(date('Y-m-d'), 'orang')) ?> pengunjung</span></div>
    <div><b><?= angka_id(jumlah_kunjungan(date('Y-m-d', strtotime('-29 days')))) ?></b><span>30 hari terakhir</span></div>
    <div><b><?= angka_id($total_unduh) ?></b><span>unduhan materi</span></div>
    <div><b><?= angka_id($total_buka) ?></b><span>buka paper dan buku</span></div>
  </div>

  <?php if ($ada_tsv): ?>
    <section class="pn-kartu">
      <h2>Kunjungan 30 hari terakhir</h2>
      <?= grafik_kunjungan(30) ?>
    </section>
    <section class="pn-kartu pn-gulir">
      <h2>Rekap per bulan</h2>
      <table class="pn-tabel"><thead><tr><th>Bulan</th><th class="kanan">Kunjungan halaman</th><th class="kanan">Pengunjung harian</th><th class="kanan">Rata-rata per hari</th></tr></thead><tbody>
        <?php foreach ($bulanan as $b => $x): ?>
        <tr><td><?= ee(nama_bulan($b)) ?></td><td class="kanan"><b><?= angka_id($x['kunjungan']) ?></b></td><td class="kanan"><?= angka_id($x['orang']) ?></td><td class="kanan"><?= angka_id((int) round($x['kunjungan'] / $x['hari'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody></table>
      <p class="stat-catatan">Pengunjung dihitung per hari, jadi pengunjung yang datang pada dua hari berbeda terhitung dua kali. Mesin pencari tidak ikut dihitung.</p>
    </section>
  <?php endif; ?>

  <?php if ($kosong): ?>
    <section class="admin-kartu"><p class="admin-kosong">Belum ada data. Angka akan muncul begitu ada pengunjung, unduhan, atau klik paper/buku.</p></section>
  <?php else: ?>

    <section class="admin-kartu">
      <h2>Halaman terpopuler</h2>
      <?php if (!$lihat): ?><p class="admin-kosong">Belum ada kunjungan tercatat.</p><?php else: ?>
      <table class="stat-tabel">
        <tbody>
          <?php $i=0; foreach ($lihat as $hal => $n): if (++$i > 15) break; ?>
            <tr><td><a href="<?= ee($hal) ?>" target="_blank" rel="noopener"><?= ee($hal) ?></a></td><td class="stat-n"><?= number_format($n,0,',','.') ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

    <section class="admin-kartu">
      <h2>Materi paling banyak diunduh</h2>
      <?php if (!$unduh): ?><p class="admin-kosong">Belum ada unduhan tercatat.</p><?php else: ?>
      <table class="stat-tabel">
        <tbody>
          <?php $i=0; foreach ($unduh as $berkas => $n): if (++$i > 15) break; ?>
            <tr><td><?= ee($berkas) ?></td><td class="stat-n"><?= number_format($n,0,',','.') ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

    <section class="admin-kartu">
      <h2>Paper &amp; buku paling banyak dibuka</h2>
      <?php if (!$buka): ?><p class="admin-kosong">Belum ada klik tercatat.</p><?php else: ?>
      <table class="stat-tabel">
        <tbody>
          <?php $i=0; foreach ($buka as $k => $n): if (++$i > 15) break; ?>
            <tr><td><?= ee(nama_buka($k, $judul_paper, $judul_buku)) ?></td><td class="stat-n"><?= number_format($n,0,',','.') ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </section>

  <?php endif; ?>

  <?php if ($ada_tsv): ?>
    <div class="admin-kolom2">
      <section class="admin-kartu">
        <h2>Datang dari mana</h2>
        <?php if (!$rujukan): ?><p class="admin-kosong">Belum ada situs asal. Pengunjung datang langsung atau dari tautan yang tidak mengirim alamat asalnya.</p><?php else: ?>
        <table class="stat-tabel">
          <tbody>
            <?php $i = 0; foreach ($rujukan as $host => $n): if (++$i > 10) break; ?>
              <tr><td><?= ee($host) ?></td><td class="stat-n"><?= number_format($n, 0, ',', '.') ?></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </section>

      <section class="admin-kartu">
        <h2>Perangkat pengunjung</h2>
        <?php if ($total_perangkat === 0): ?><p class="admin-kosong">Belum ada data perangkat.</p><?php else: ?>
        <table class="stat-tabel">
          <tbody>
            <?php foreach ($perangkat as $nama => $n): $pct = round($n / $total_perangkat * 100); ?>
              <tr><td><?= ee($nama) ?></td><td class="stat-n"><?= $pct ?>% <span class="stat-kecil">(<?= number_format($n, 0, ',', '.') ?>)</span></td></tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>

  <section class="admin-kartu" id="tanya">
    <h2>Pertanyaan di Tanya situs</h2>
    <?php if (!$tanya): ?><p class="admin-kosong">Belum ada pertanyaan tercatat. Pertanyaan yang diketik pengunjung di tombol Tanya akan muncul di sini.</p><?php else: ?>
    <p class="stat-catatan"><?= number_format($total_tanya, 0, ',', '.') ?> pertanyaan dari <?= count($tanya) ?> teks berbeda. Dicatat tanpa identitas penanya.</p>
    <div class="admin-kolom2">
      <div>
        <h3 class="stat-sub">Belum terjawab</h3>
        <?php if (!$tanya_kosong): ?><p class="admin-kosong">Semua pertanyaan menemukan jawaban.</p><?php else: ?>
        <table class="stat-tabel"><tbody>
          <?php $i = 0; foreach ($tanya_kosong as $x): if (++$i > 20) break; ?>
            <tr><td><?= ee($x['t']) ?> <span class="stat-kecil"><?= ee($x['z']) ?></span></td><td class="stat-n"><?= (int) $x['n'] ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
      </div>
      <div>
        <h3 class="stat-sub">Paling sering ditanya</h3>
        <table class="stat-tabel"><tbody>
          <?php $i = 0; foreach ($tanya as $x): if (++$i > 20) break; ?>
            <tr><td><?= ee($x['t']) ?><?= ($x['h'] ?? '') === 'kosong' ? ' <span class="stat-kecil">belum terjawab</span>' : '' ?></td><td class="stat-n"><?= (int) $x['n'] ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
      </div>
    </div>
    <form method="post" class="stat-kosongkan" onsubmit="return confirm('Kosongkan semua catatan pertanyaan? Tindakan ini tidak bisa dibatalkan.');">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars(token_csrf(), ENT_QUOTES) ?>"><input type="hidden" name="aksi" value="kosongkan_tanya">
      <button type="submit" class="akun-tombol">Kosongkan catatan</button>
    </form>
    <?php endif; ?>
  </section>
<?php rangka_tutup(); ?>
</body>
</html>

<?php
/* ------------------------------------------------------------------
   Kartu bimbingan siap cetak, satu lembar A4 per mahasiswa.

   Isinya diambil dari riwayat ronde yang sudah diputus dosen, jadi tidak
   ada yang diketik ulang. Mahasiswa hanya bisa membuka kartunya sendiri;
   dosen (admin) membuka kartu siapa pun lewat ?m=<id>. Tautan naskah,
   nomor HP, dan surel sengaja tidak ikut tercetak.
   Kartu ini rekap dari portal, bukan pengganti buku bimbingan kampus.
   ------------------------------------------------------------------ */
require __DIR__ . '/../bimbingan-ronde.php';
$pengguna = wajib_masuk_segar();
$admin = $pengguna['peran'] === 'admin';
if ($admin) $m = ambil_mhs((int) ($_GET['m'] ?? 0));
elseif ($pengguna['peran'] === 'mahasiswa') $m = mhs_milik($pengguna['email'], $pengguna['nama']);
else $m = null;
if (!$m) { header('Location: ' . ($admin ? '/admin-antrean.php' : '/bimbingan/rekap.php')); exit; }
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }

const BARIS_KARTU = 8;      /* baris kosong ditambahkan sampai jumlah ini, untuk bimbingan tatap muka */
$semua = array_reverse(ronde_mhs((int) $m['id']));
$ronde = array_values(array_filter($semua, fn($r) => $r['diputus'] !== '' && !di_dosen($r) && $r['status'] !== 'tautan-gagal'));
$proses = count($semua) - count($ronde);
$karya = JENJANG[$m['jenjang']] ?? 'Penelitian';
$isi = fn(string $k) => ($m[$k] ?? '') !== '' ? $m[$k] : '-';
$kembali = $admin ? '/admin-antrean.php?m=' . (int) $m['id'] : '/bimbingan/rekap.php';
$sebutan = ($m['peran'] ?? '-') !== '-' && $m['peran'] !== '' ? $m['peran'] : 'Dosen pembimbing';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Kartu bimbingan <?= e($m['nama']) ?></title>
<link rel="icon" href="/assets/favicon.svg?v=tb2" type="image/svg+xml">
<style>
@page { size: A4 portrait; margin: 14mm 14mm 16mm; }
* { box-sizing: border-box; }
body { margin: 0; background: #e9eeed; color: #17211f; font: 14px/1.5 Aptos, Figtree, "Segoe UI", Arial, sans-serif; }
.alat { display: flex; flex-wrap: wrap; gap: 10px 14px; align-items: center; max-width: 210mm; margin: 0 auto; padding: 18px 16px 0; }
.alat a, .alat button { font: inherit; font-weight: 600; min-height: 44px; padding: 10px 18px; border-radius: 10px; border: 1px solid #1b6f6b; background: #fff; color: #14524f; text-decoration: none; cursor: pointer; }
.alat button { background: #1b6f6b; color: #fff; }
.alat a:focus-visible, .alat button:focus-visible { outline: 3px solid #e0a23b; outline-offset: 2px; }
.alat p { flex-basis: 100%; margin: 0; color: #3f4e4b; }
.lembar { max-width: 210mm; margin: 16px auto 32px; padding: 14mm; background: #fff; box-shadow: 0 6px 24px rgba(20, 60, 56, .14); }
.kepala { border-bottom: 2.5px solid #14524f; padding-bottom: 10px; margin-bottom: 14px; }
.kepala h1 { margin: 0; font-size: 22px; line-height: 1.25; color: #14524f; }
.kepala p { margin: 3px 0 0; color: #3f4e4b; }
.data { display: grid; grid-template-columns: 1fr 1fr; gap: 4px 28px; margin: 0 0 16px; }
.data div { display: grid; grid-template-columns: 96px 1fr; }
.data .penuh { grid-column: 1 / -1; }
.data dt { color: #3f4e4b; }
.data dd { margin: 0; font-weight: 600; overflow-wrap: anywhere; }
h2 { font-size: 15px; margin: 18px 0 6px; color: #14524f; }
.gulir { overflow-x: auto; }
table { width: 100%; border-collapse: collapse; font-size: 12.5px; line-height: 1.4; }
th, td { border: 1px solid #8fa3a0; padding: 6px 7px; text-align: left; vertical-align: top; overflow-wrap: anywhere; }
th { background: #e3efed; color: #14524f; }
.kartu { table-layout: fixed; min-width: 620px; }
.kartu td { height: 34px; }
.isi-catatan { white-space: pre-line; }
.t { text-align: center; }
th.t { white-space: nowrap; padding-inline: 3px; }
.ttd { display: grid; grid-template-columns: 1fr 1fr; gap: 40px; margin-top: 26px; }
.penutup { break-inside: avoid; }
.ttd p { margin: 0; }
.ttd .ruang { height: 66px; }
.ttd .nama { font-weight: 600; border-top: 1px solid #17211f; padding-top: 4px; }
.kaki { margin: 20px 0 0; font-size: 11.5px; color: #3f4e4b; }
@media (max-width: 640px) { .lembar { padding: 20px 16px; margin-top: 12px; } .data { grid-template-columns: 1fr; } .ttd { gap: 20px; } }
@media print {
  body { background: #fff; }
  .alat { display: none; }
  .lembar { max-width: none; margin: 0; padding: 0; box-shadow: none; }
  .data { grid-template-columns: 1fr 1fr; }
  .gulir { overflow: visible; }
  .kartu { min-width: 0; }
  thead { display: table-header-group; }
  tr { break-inside: avoid; }
  h2 { break-after: avoid; }
  th { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
}
</style>
</head>
<body>
<div class="alat">
  <button type="button" onclick="window.print()">Cetak atau simpan PDF</button>
  <a href="<?= e($kembali) ?>">Kembali</a>
<?php if ($proses): ?>
  <p>Naskah yang belum selesai diperiksa atau tautannya tidak bisa dibuka tidak masuk kartu.</p>
<?php endif; ?>
</div>
<main class="lembar">
  <header class="kepala">
    <h1>Kartu Bimbingan <?= e($karya) ?></h1>
    <p>Portal bimbingan Dr. Despinur Dara, despinurdara.id</p>
  </header>
  <dl class="data">
    <div><dt>Nama</dt><dd><?= e($m['nama']) ?></dd></div>
    <div><dt>NIM</dt><dd><?= e($isi('nim')) ?></dd></div>
    <div><dt>Jurusan</dt><dd><?= e($isi('prodi')) ?></dd></div>
    <div><dt>Jenjang</dt><dd><?= e($m['jenjang']) ?></dd></div>
    <div><dt>Pembimbing</dt><dd>Dr. Despinur Dara</dd></div>
    <div><dt>Angkatan</dt><dd><?= e($isi('angkatan')) ?></dd></div>
    <div class="penuh"><dt>Judul</dt><dd><?= e($isi('judul')) ?></dd></div>
    <div class="penuh"><dt>Tahap</dt><dd><?= e(label_status($m['jenjang'], $m['status'])) ?><?= ($m['tgl_status'] ?? '') !== '' ? ', ' . e(tanggal_singkat($m['tgl_status'])) : '' ?></dd></div>
  </dl>

  <h2>Catatan bimbingan: <?= count($ronde) ?> kali diperiksa</h2>
  <div class="gulir"><table class="kartu">
    <colgroup><col style="width:5%"><col style="width:12%"><col style="width:17%"><col style="width:12%"><col style="width:14%"><col><col style="width:11%"></colgroup>
    <thead><tr><th class="t">No</th><th>Dikirim</th><th>Bagian naskah</th><th>Diperiksa</th><th>Hasil</th><th>Catatan dosen</th><th class="t">Paraf</th></tr></thead>
    <tbody>
<?php foreach ($ronde as $i => $r): ?>
      <tr><td class="t"><?= $i + 1 ?></td><td><?= e(tanggal_singkat($r['dikirim'])) ?></td><td><?= e($r['bagian']) ?></td><td><?= e(tanggal_singkat($r['diputus'])) ?></td>
        <td><?= e(label_ronde($r)) ?></td><td class="isi-catatan"><?= e($r['ringkas'] !== '' ? $r['ringkas'] : 'Komentar di berkas naskah.') ?></td><td></td></tr>
<?php endforeach; for ($i = count($ronde); $i < BARIS_KARTU; $i++): ?>
      <tr class="kosong"><td class="t"><?= $i + 1 ?></td><td></td><td></td><td></td><td></td><td></td><td></td></tr>
<?php endfor; ?>
    </tbody>
  </table></div>

  <div class="penutup">
  <div class="ttd">
    <div><p>&nbsp;</p><p>Mahasiswa</p><div class="ruang"></div><p class="nama"><?= e($m['nama']) ?></p><p>NIM <?= e($isi('nim')) ?></p></div>
    <div><p>Tanggal: ........................................</p><p><?= e($sebutan) ?></p><div class="ruang"></div><p class="nama">Dr. Despinur Dara</p><p>NIP ........................................</p></div>
  </div>
  <p class="kaki">Dicetak dari portal pada <?= e(tanggal_singkat(date('Y-m-d'))) ?>, pukul <?= date('H.i') ?> WIB.<?= count($ronde) < BARIS_KARTU ? ' Baris kosong untuk bimbingan tatap muka atau sebelum memakai portal.' : '' ?> Sah setelah diparaf dan ditandatangani dosen pembimbing.</p>
  </div>
</main>
</body>
</html>

<?php
/* ------------------------------------------------------------------
   Periksa naskah: meja kerja dosen. Hanya admin (Dr. Dara).

   Tanpa parameter: naskah yang menunggu (paling lama di atas), lalu semua
   mahasiswa yang belum lulus dengan tombol untuk tahap berikutnya. Dengan ?m=<id>: seluruh
   percakapan satu mahasiswa.
   ------------------------------------------------------------------ */
require __DIR__ . '/panel-rangka.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] !== 'admin') { header('Location: /bimbingan/rekap.php'); exit; }
terapkan_migrasi();
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);
    if (!in_array($aksi, ['mulai', 'batal'], true)) unset($_SESSION['batal_maju']);
    if (!csrf_sah()) {
        if ($aksi === 'mulai') { http_response_code(403); exit; }
        $_SESSION['pesan_antrean'] = ['galat', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.', ''];
    } elseif ($aksi === 'mulai') {
        mulai_periksa($id);                 /* dipanggil di latar saat naskah dibuka */
        http_response_code(204);
        exit;
    } elseif ($aksi === 'putuskan') {
        $h = putuskan_ronde($id, (string) ($_POST['keputusan'] ?? ''), (string) ($_POST['ringkas'] ?? ''), $pengguna['nama'], (string) ($_POST['lihat'] ?? ''));
        if (isset($h['galat'])) {
            $_SESSION['pesan_antrean'] = ['galat', $h['galat'], ''];
        } else {
            $teks = teks_keputusan($h['ronde']);
            kabar_mhs($h['mhs'], 'Hasil bimbingan R' . $h['ronde']['no'], $teks);
            $_SESSION['pesan_antrean'] = ['baik', 'Keputusan R' . $h['ronde']['no'] . ' untuk ' . $h['mhs']['nama'] . ' tersimpan: ' . label_ronde($h['ronde']) . '.', tautan_wa($h['mhs'], $teks)];
        }
    } elseif ($aksi === 'maju') {
        $h = majukan_tahap($id, (string) ($_POST['tahap'] ?? ''), (string) ($_POST['tgl'] ?? ''));
        if (isset($h['mhs'])) {
            $m = $h['mhs'];
            $_SESSION['batal_maju'] = [$id, $m['status'], (string) $h['lama']['tgl_status']];
            $teks = 'Status bimbingan Anda diperbarui menjadi ' . label_status($m['jenjang'], $m['status']) . '.';
            kabar_mhs($m, 'Status bimbingan: ' . label_status($m['jenjang'], $m['status']), $teks);
            $_SESSION['pesan_antrean'] = ['baik', $m['nama'] . ' tercatat ' . label_status($m['jenjang'], $m['status']) . '.', tautan_wa($m, $teks)];
        } else {
            $_SESSION['pesan_antrean'] = ['galat', $h['galat'], ''];
        }
    } elseif ($aksi === 'batal') {
        [$bid, $btahap, $btgl] = $_SESSION['batal_maju'] ?? [0, '', ''];
        unset($_SESSION['batal_maju']);
        if ($bid && $bid === $id && batalkan_tahap($bid, $btahap, $btgl)) {
            $m = ambil_mhs($bid);
            $teks = 'Status bimbingan Anda dikoreksi menjadi ' . label_status($m['jenjang'], $m['status']) . '.';
            kabar_mhs($m, 'Koreksi status bimbingan', $teks);
            $_SESSION['pesan_antrean'] = ['baik', 'Dibatalkan. ' . $m['nama'] . ' kembali ke ' . label_status($m['jenjang'], $m['status']) . '.', ''];
        } else {
            $_SESSION['pesan_antrean'] = ['galat', 'Tidak bisa dibatalkan karena statusnya sudah berubah. Perbaiki lewat menu Mahasiswa.', ''];
        }
    }
    $kembali = (int) ($_GET['m'] ?? 0);
    header('Location: /admin-antrean.php' . ($kembali ? '?m=' . $kembali : ''));
    exit;
}

[$nada, $pesan, $wa] = $_SESSION['pesan_antrean'] ?? ['', '', ''];
unset($_SESSION['pesan_antrean']);
/* Tombol Batalkan hanya tampil sekali, tepat sesudah tahap dimajukan. */
$batal = $nada === 'baik' ? ($_SESSION['batal_maju'] ?? null) : null;
if (!$batal) unset($_SESSION['batal_maju']);
$csrf = '<input type="hidden" name="csrf" value="' . e(token_csrf()) . '">';

$mhs = []; foreach (muat_mhs() as $x) $mhs[(int) $x['id']] = $x;
$ronde = array_values(array_filter(muat_ronde(), fn($r) => isset($mhs[(int) $r['mhs']])));
$pilih = $mhs[(int) ($_GET['m'] ?? 0)] ?? null;
$antre = array_values(array_filter($ronde, 'di_dosen'));
usort($antre, fn($a, $b) => strcmp($a['dikirim'], $b['dikirim']));
$ujian = array_filter($mhs, fn($m) => strncmp($m['status'], 'acc-', 4) === 0);
$aktif = array_filter($mhs, fn($m) => !sudah_lulus($m));
$akhir = [];
foreach ($ronde as $r) if (!isset($akhir[$r['mhs']]) || $r['no'] > $akhir[$r['mhs']]['no']) $akhir[$r['mhs']] = $r;
/* Giliran mahasiswa dan tidak ada kegiatan 30 hari atau lebih. */
$diam = [];
foreach ($akhir as $mid => $r) if (!di_dosen($r) && !sudah_lulus($mhs[$mid]) && hari_sejak($r['diputus']) >= 30) $diam[$mid] = true;
$revisi = count(array_filter($akhir, fn($r) => !di_dosen($r) && !sudah_lulus($mhs[(int) $r['mhs']])));

function kepala_mhs(array $m, bool $tautan = true): string {
    $wa = hp_rapi((string) ($m['hp'] ?? ''));
    return '<b>' . ($tautan ? '<a href="?m=' . (int) $m['id'] . '">' . e($m['nama']) . '</a>' : e($m['nama'])) . '</b><small>'
        . e($m['jenjang'] . ' ' . (JENJANG[$m['jenjang']] ?? '')) . ($m['angkatan'] !== '' ? ', angkatan ' . e($m['angkatan']) : '') . '</small>';
}
/* Tombol untuk tahap berikutnya. Sama untuk semua mahasiswa yang belum lulus;
   bila naskahnya masih di meja dosen, tombolnya menuju kartu naskah itu. */
function form_maju(array $m, ?array $akhir, string $csrf): string {
    $b = tahap_berikut($m);
    if ($b === '') return '';
    $acc = strncmp($b, 'acc-', 4) === 0;
    if ($acc && $akhir && di_dosen($akhir)) return '<a class="pn-btn garis kecil" href="?m=' . (int) $m['id'] . '#r' . (int) $akhir['id'] . '">Periksa R' . (int) $akhir['no'] . '</a>';
    $t = ($acc ? 'Setujui ' : 'Catat ') . label_status($m['jenjang'], $b);
    return '<form method="post" class="pn-aksi pn-maju" data-tanya="' . e($t . ' untuk ' . $m['nama'] . '?') . '">' . $csrf
        . '<input type="hidden" name="aksi" value="maju"><input type="hidden" name="id" value="' . (int) $m['id'] . '"><input type="hidden" name="tahap" value="' . e($b) . '">'
        . '<input class="masuk-input" style="width:auto" type="date" name="tgl" required value="' . date('Y-m-d') . '" max="' . date('Y-m-d') . '" aria-label="Tanggal ' . ($acc ? 'persetujuan' : 'ujian') . '">'
        . '<button class="pn-btn kecil">' . e($t) . '</button></form>';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Periksa naskah, Portal Dr. Despinur Dara</title>
<link rel="icon" href="/assets/favicon.svg?v=tb2" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb2">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="/assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="/assets/panel.css?v=<?= filemtime(__DIR__ . '/assets/panel.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php rangka_buka($pilih ? $pilih['nama'] : 'Periksa naskah', 'antrean', $pengguna); ?>
<?php if ($pesan !== ''): ?>
      <div class="pn-pesan<?= $nada === 'galat' ? ' galat' : '' ?>" role="<?= $nada === 'galat' ? 'alert' : 'status' ?>"><span><?= e($pesan) ?></span><?php if ($wa !== ''): ?><a class="pn-btn kecil" href="<?= e($wa) ?>" target="_blank" rel="noopener noreferrer">Kabari lewat WhatsApp</a><?php endif; if ($batal): ?><form method="post"><?= $csrf ?><input type="hidden" name="aksi" value="batal"><input type="hidden" name="id" value="<?= (int) $batal[0] ?>"><button class="pn-btn garis kecil">Batalkan</button></form><?php endif; ?></div>
<?php endif; ?>
<?php if ($pilih): $m = $pilih; $milik = ronde_mhs((int) $m['id'], $ronde); $hp = hp_rapi((string) ($m['hp'] ?? '')); $urut = urut_status($m['jenjang'], $m['status']); ?>
      <p class="pn-lead"><a href="admin-antrean.php">&larr; Semua antrean</a></p>
      <section class="pn-kartu pn-profil">
        <p class="pn-meta" style="margin-top:0"><?= e($m['jenjang'] . ' ' . (JENJANG[$m['jenjang']] ?? '')) ?><?= ($m['prodi'] ?? '') !== '' ? ', ' . e($m['prodi']) : '' ?><?= $m['nim'] !== '' ? ' &middot; NIM ' . e($m['nim']) : '' ?><?= $m['angkatan'] !== '' ? ' &middot; Angkatan ' . e($m['angkatan']) : '' ?></p>
        <p class="pn-judul"><?= e($m['judul'] ?: 'Judul belum diisi.') ?></p>
        <ol class="pn-tahap" aria-label="Tahapan bimbingan">
<?php foreach (array_values(status_jenjang($m['jenjang'])) as $i => $lbl): ?>
          <li class="<?= $i < $urut || sudah_lulus($m) ? 'sudah' : ($i === $urut ? 'kini' : '') ?>"><?= e($lbl) ?></li>
<?php endforeach; ?>
        </ol>
        <div class="pn-aksi" style="margin-top:18px">
<?php if ($hp !== ''): ?>
          <a class="pn-btn garis kecil" href="https://wa.me/62<?= e(substr($hp, 1)) ?>" target="_blank" rel="noopener noreferrer">WhatsApp <?= e($hp) ?></a>
<?php endif; if ($m['kontak'] !== ''): ?>
          <a class="pn-btn garis kecil" href="mailto:<?= e($m['kontak']) ?>"><?= e($m['kontak']) ?></a>
<?php endif; ?>
          <a class="pn-btn garis kecil" href="/bimbingan/kartu.php?m=<?= (int) $m['id'] ?>">Cetak kartu bimbingan</a>
          <a class="pn-btn garis kecil" href="admin-bimbingan.php#m<?= (int) $m['id'] ?>">Ubah data atau tahap</a>
        </div>
      </section>
<?php if (!sudah_lulus($m)): ?>
      <h2>Tahap berikutnya</h2>
      <section class="pn-kartu"><?= form_maju($m, $milik[0] ?? null, $csrf) ?></section>
<?php endif; ?>
      <h2>Percakapan naskah</h2>
<?php if (!$milik): ?>
      <p class="pn-kosong">Mahasiswa ini belum mengirim naskah.</p>
<?php endif; foreach ($milik as $i => $r) echo kartu_ronde($r, $m, $i === 0 && $r['status'] !== 'acc' && !sudah_lulus($m) ? 'periksa' : '', $csrf); ?>
<?php else: ?>
      <div class="pn-angka">
        <div class="<?= $antre ? 'admin-menyala' : '' ?>"><b><?= count($antre) ?></b><span>naskah di meja dosen</span></div>
        <div><b><?= $revisi ?></b><span>menunggu kiriman mahasiswa</span></div>
        <div><b><?= count($ujian) ?></b><span>ACC, menunggu hasil ujian</span></div>
        <div class="<?= $diam ? 'admin-menyala' : '' ?>"><b><?= count($diam) ?></b><span>tidak aktif 30 hari</span></div>
      </div>

      <h2>Naskah menunggu</h2>
<?php if (!$antre): ?>
      <p class="pn-kosong">Tidak ada naskah yang menunggu. Kiriman mahasiswa muncul di sini, lengkap dengan tombol buka naskah, pilihan status, dan kolom keterangan.</p>
<?php endif; foreach ($antre as $r): $m = $mhs[(int) $r['mhs']]; $lama = hari_sejak($r['dikirim']); ?>
      <div class="pn-tabel" style="display:flex;justify-content:space-between;align-items:end;gap:12px;margin:16px 0 7px"><div><?= kepala_mhs($m) ?></div><span class="pn-st <?= $lama >= 7 ? 'besar' : 'tunggu' ?>"><?= $lama ? 'menunggu ' . $lama . ' hari' : 'masuk hari ini' ?></span></div>
      <?= kartu_ronde($r, $m, 'periksa', $csrf) ?>
<?php endforeach; ?>

      <h2 id="aktif">Mahasiswa belum lulus <span class="rekap-jumlah"><?= count($aktif) ?></span></h2>
<?php /* Yang baru berkegiatan di atas, sisanya urut jenjang dan nama. */
$kapan = fn($m) => isset($akhir[(int) $m['id']]) ? (di_dosen($akhir[(int) $m['id']]) ? $akhir[(int) $m['id']]['dikirim'] : $akhir[(int) $m['id']]['diputus']) : '';
uasort($aktif, fn($a, $b) => [$kapan($b), $a['jenjang'], $a['nama']] <=> [$kapan($a), $b['jenjang'], $b['nama']]);
if (!$aktif): ?>
      <p class="pn-kosong">Semua mahasiswa sudah lulus, atau belum ada yang ditambahkan di <a href="admin-bimbingan.php">menu Mahasiswa</a>.</p>
<?php else: ?>
      <p class="pn-meta">Tahap bisa disetujui di sini walaupun mahasiswa belum mengirim naskah lewat portal. Salah pilih diperbaiki di <a href="admin-bimbingan.php">menu Mahasiswa</a>.</p>
      <div class="bim-saring">
        <input class="masuk-input" type="search" id="aktif-cari" placeholder="Cari nama atau NIM" aria-label="Cari mahasiswa">
        <select class="masuk-input" id="aktif-jenjang" aria-label="Saring jenjang"><option value="">Semua jenjang</option><?php foreach (JENJANG as $j => $t): ?><option value="<?= $j ?>"><?= $j ?> <?= $t ?></option><?php endforeach; ?></select>
        <select class="masuk-input" id="aktif-saring" aria-label="Saring keadaan">
<?php $saring = (string) ($_GET['saring'] ?? ''); foreach (['' => 'Semua keadaan', 'acc' => 'Menunggu ACC', 'ujian' => 'Menunggu hasil ujian', 'tahan' => 'Tertahan 3 bulan atau lebih', 'diam' => 'Tidak aktif 30 hari'] as $k => $t): ?>
          <option value="<?= $k ?>"<?= $k === $saring ? ' selected' : '' ?>><?= $t ?></option>
<?php endforeach; ?>
        </select>
        <span class="bim-hitung" id="aktif-hitung" role="status"></span>
      </div>
      <div class="pn-kartu pn-gulir"><table class="pn-tabel" id="aktif-tabel">
        <thead><tr><th>Mahasiswa</th><th>Tahap sekarang</th><th>Naskah terakhir</th><th>Tahap berikutnya</th></tr></thead><tbody>
<?php foreach ($aktif as $m): $mid = (int) $m['id']; $r = $akhir[$mid] ?? null; $tahan = tertahan($m);
      $tanda = [strncmp($m['status'], 'acc-', 4) === 0 ? 'ujian' : 'acc']; if ($tahan) $tanda[] = 'tahan'; if (isset($diam[$mid])) $tanda[] = 'diam'; ?>
        <tr data-tanda="<?= implode(' ', $tanda) ?>" data-jenjang="<?= e($m['jenjang']) ?>" data-cari="<?= e(mb_strtolower($m['nama'] . ' ' . $m['nim'])) ?>"><td><?= kepala_mhs($m) ?></td>
          <td><?= e(label_status($m['jenjang'], $m['status'])) ?><small><?= $m['tgl_status'] !== '' ? 'sejak ' . e(tanggal_singkat($m['tgl_status'])) : '' ?></small><?php if ($tahan): ?><span class="bim-tahan<?= hari_di_tahap($m) >= 180 ? ' lama' : '' ?>">tertahan <?= (int) floor(hari_di_tahap($m) / 30) ?> bulan</span><?php endif; ?></td>
          <td><?php if ($r): ?>R<?= (int) $r['no'] ?> <span class="pn-st <?= warna_ronde($r['status']) ?>"><?= e(label_ronde($r)) ?></span><small><?= e(tanggal_singkat($kapan($m))) ?><?= isset($diam[$mid]) ? ', tidak aktif ' . hari_sejak($kapan($m)) . ' hari' : '' ?></small><?php else: ?>Belum ada<?php endif; ?></td>
          <td><?= form_maju($m, $r, $csrf) ?></td></tr>
<?php endforeach; ?>
      </tbody></table></div>
<?php endif; ?>
<?php endif; ?>
<?php rangka_tutup(); ?>
<script>
/* Membuka naskah menandainya sedang diperiksa, tanpa menunda tab barunya. */
document.querySelectorAll('[data-periksa]').forEach(function (a) {
  a.addEventListener('click', function () {
    var f = new FormData(), k = a.closest('.pn-ronde'), st = k.querySelector('.pn-st');
    f.append('aksi', 'mulai'); f.append('id', a.getAttribute('data-periksa')); f.append('csrf', k.querySelector('[name=csrf]').value);
    fetch('/admin-antrean.php', { method: 'POST', body: f, keepalive: true }).then(function (r) {
      if (r.ok) { st.textContent = 'Sedang diperiksa'; st.className = 'pn-st awal'; a.removeAttribute('data-periksa'); }
    }).catch(function () {});
  }, { once: true });
});
document.querySelectorAll('.pn-maju').forEach(function (f) {
  f.addEventListener('submit', function (ev) { if (!confirm(f.getAttribute('data-tanya'))) ev.preventDefault(); });
});
(function () {
  var cari = document.getElementById('aktif-cari'), jen = document.getElementById('aktif-jenjang'), hit = document.getElementById('aktif-hitung'), keadaan = document.getElementById('aktif-saring');
  if (!cari) return;
  var baris = [].slice.call(document.querySelectorAll('#aktif-tabel tbody tr'));
  function saring() {
    var q = cari.value.toLowerCase().trim(), n = 0;
    baris.forEach(function (b) {
      b.hidden = (q && b.dataset.cari.indexOf(q) === -1) || (jen.value && b.dataset.jenjang !== jen.value)
        || (keadaan.value && b.dataset.tanda.split(' ').indexOf(keadaan.value) === -1) ? true : false;
      if (!b.hidden) n++;
    });
    hit.textContent = n + ' tampil';
  }
  cari.addEventListener('input', saring); jen.addEventListener('input', saring); keadaan.addEventListener('input', saring); saring();
})();
</script>
</body>
</html>

<?php
/* ------------------------------------------------------------------
   Data hidup untuk beranda: jumlah materi terbuka, total unduhan, dan
   materi yang paling banyak diunduh.

   Statistik unduhan berupa penghitung kumulatif per berkas, tanpa
   tanggal, jadi yang ditampilkan jujur disebut "paling banyak diunduh",
   bukan "minggu ini". Judul materi semester lalu dibaca dari
   assets/materi-124.json (dibuat skrip/peta_materi.py); judul materi
   unggahan dibaca dari manifes materi. Yang keluar hanya angka agregat
   dan judul materi publik.
   ------------------------------------------------------------------ */
require __DIR__ . '/bimbingan-inti.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=300');

$nama  = mk_nama();
$peta  = json_decode((string) @file_get_contents(__DIR__ . '/assets/materi-124.json'), true) ?: [];

/* judul materi unggahan, dikunci dengan "<mk>/<berkas>" */
$unggah = [];
foreach (muat_materi() as $m) {
    $mk = (string) ($m['mk'] ?? '');
    $b  = basename((string) ($m['berkas'] ?? ''));
    if ($mk === '' || $b === '' || !isset($nama[$mk])) continue;
    $unggah[$mk . '/' . $b] = ['j' => (string) ($m['judul'] ?? $b), 'u' => mk_url($mk)];
}

$total = 0;
$per   = [];
foreach (baca_statistik() as $k => $n) {
    if (strncmp($k, 'unduh:', 6) !== 0) continue;
    $n = (int) $n;
    $total += $n;
    $kunci = substr($k, 6);
    $info  = $peta[$kunci] ?? $unggah[$kunci] ?? null;
    if ($info === null) continue;                 /* berkas yang sudah dihapus */
    $mk = strtok($kunci, '/');
    $per[] = ['j' => $info['j'], 'u' => $info['u'], 'mk' => $nama[$mk] ?? '', 'n' => $n];
}
usort($per, fn($a, $b) => $b['n'] <=> $a['n']);

/* Kegiatan terbaru untuk pita beranda: tiga kegiatan berfoto, terbaru dulu.
   Hanya judul, tanggal, tempat, alamat halaman, dan foto sampul kecil. */
$bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$kegiatan = [];
foreach (muat_galeri() as $g) {
    if (empty($g['foto']) || count($kegiatan) >= 3) continue;
    $sp = $g['foto'][(int) ($g['sampul'] ?? 0)] ?? $g['foto'][0];
    $t  = explode('-', (string) ($g['tanggal'] ?? ''));
    $kegiatan[] = [
        'j' => (string) $g['judul'],
        't' => count($t) === 3 ? ((int) $t[2]) . ' ' . $bulan[(int) $t[1]] . ' ' . $t[0] : '',
        'p' => (string) ($g['tempat'] ?? ''),
        'u' => 'galeri.php?k=' . rawurlencode((string) $g['slug']),
        'f' => 'unggahan/galeri/' . rawurlencode((string) $g['slug']) . '/' . rawurlencode((string) $sp['k']),
    ];
}

$bim = muat_mhs();
$bim_lulus = count(array_filter($bim, 'sudah_lulus'));
echo json_encode([
    'bimbingan' => ['aktif' => count($bim) - $bim_lulus, 'lulus' => $bim_lulus],
    'materi'  => count($peta) + count($unggah),
    'unduhan' => $total,
    'kegiatan' => $kegiatan,
    'populer' => array_slice(array_values(array_filter($per, fn($x) => $x['n'] >= 2)), 0, 5),
], JSON_UNESCAPED_UNICODE);

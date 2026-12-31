<?php
/* ------------------------------------------------------------------
   Angka kunjungan untuk infografis di beranda. Terbuka untuk umum, jadi
   hanya angka gabungan: total, 30 hari terakhir, dan jumlah per hari.
   Hasilnya disimpan 10 menit supaya log tidak dibaca ulang tiap kunjungan.
   ------------------------------------------------------------------ */
require __DIR__ . '/panel-rangka.php';
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: public, max-age=600');
header('X-Robots-Tag: noindex');
$simpan = __DIR__ . '/data/kunjungan-ringkas.json';
$d = is_file($simpan) && filemtime($simpan) > time() - 600 ? baca_json($simpan) : [];
if (!$d) {
    $log = log_kunjungan(); $hari = [];
    for ($i = 29; $i >= 0; $i--) { $t = date('Y-m-d', strtotime("-$i days")); $hari[] = [$t, (int) ($log[$t]['kunjungan'] ?? 0)]; }
    $awal = (string) (array_key_first($log) ?? '');
    $d = ['total' => jumlah_kunjungan(), 'sejak' => $awal, 'umur' => $awal !== '' ? hari_sejak($awal) + 1 : 0,
          'hari_ini' => jumlah_kunjungan(date('Y-m-d')), 'bulan' => array_sum(array_column($hari, 1)), 'hari' => $hari];
    $tmp = $simpan . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, json_encode($d)) === false || !@rename($tmp, $simpan)) @unlink($tmp);
}
echo json_encode($d);

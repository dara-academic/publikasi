<?php
/* ------------------------------------------------------------------
   Ronde bimbingan: transaksi antara mahasiswa dan dosen.

   Polanya seperti mengirim naskah ke jurnal. Mahasiswa mengirim R1 berupa
   judul dan tautan Google Drive, dosen menulis komentar langsung di berkas,
   lalu memberi keputusan di portal. Mahasiswa merevisi dan mengirim R2, dan
   seterusnya sampai Lulus. Naskah tidak pernah disimpan di server ini.

   Ronde dinomori lurus sepanjang bimbingan. Keputusan "tautan tidak bisa
   dibuka" mengembalikan ronde yang sama, jadi tidak menambah nomor.
   ------------------------------------------------------------------ */
require_once __DIR__ . '/bimbingan-inti.php';
require_once __DIR__ . '/surel.php';

const DOK_RONDE = 'ronde';
const ALAMAT_PORTAL = 'https://despinurdara.id';

const STATUS_RONDE = [
    'menunggu'     => 'Menunggu diperiksa',
    'diperiksa'    => 'Sedang diperiksa',
    'revisi-besar' => 'Revisi besar',
    'revisi-kecil' => 'Revisi kecil',
    'setuju'       => 'Disetujui',
    'acc'          => 'ACC',
    'tautan-gagal' => 'Tautan tidak bisa dibuka',
];
const RONDE_DI_DOSEN = ['menunggu', 'diperiksa'];

function label_ronde(array $r): string {
    if ($r['status'] === 'acc' && ($r['tahap'] ?? '') !== '') return $r['tahap'];
    return STATUS_RONDE[$r['status']] ?? $r['status'];
}
function warna_ronde(string $s): string {
    return ['menunggu' => 'tunggu', 'diperiksa' => 'awal', 'revisi-besar' => 'besar', 'revisi-kecil' => 'tunggu',
            'setuju' => 'tengah', 'acc' => 'lulus', 'tautan-gagal' => 'besar'][$s] ?? 'awal';
}
function di_dosen(array $r): bool { return in_array($r['status'], RONDE_DI_DOSEN, true); }

function tanggal_singkat(string $t): string {
    $b = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    return preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $t, $x) ? (int) $x[3] . ' ' . $b[(int) $x[2]] . ' ' . $x[1] : '';
}
function hari_sejak(string $t): int {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}/', $t)) return 0;
    return max(0, (int) round((strtotime(date('Y-m-d')) - strtotime(substr($t, 0, 10))) / 86400));
}
function teks_hari(int $n): string { return $n === 0 ? 'hari ini' : $n . ' hari'; }

/* ---------------- baca ---------------- */

function muat_ronde(): array { return baca_dok(DOK_RONDE)['ronde'] ?? []; }
/* Semua ronde satu mahasiswa, terbaru lebih dulu. */
function ronde_mhs(int $mhs, ?array $semua = null): array {
    $a = array_values(array_filter($semua ?? muat_ronde(), fn($r) => (int) $r['mhs'] === $mhs));
    usort($a, fn($x, $y) => (int) $y['no'] <=> (int) $x['no']);
    return $a;
}
function ambil_ronde(int $id): ?array {
    foreach (muat_ronde() as $r) if ((int) $r['id'] === $id) return $r;
    return null;
}
/* Tahap sesudah status sekarang, atau kosong bila sudah lulus. */
function tahap_berikut(array $m): string {
    $k = array_keys(status_jenjang($m['jenjang']));
    return $k[urut_status($m['jenjang'], $m['status']) + 1] ?? '';
}
/* Pilihan keputusan. ACC hanya muncul bila tahap berikutnya memang ACC, dan
   memakai nama tahapnya supaya jelas status apa yang akan tercatat. */
function pilihan_keputusan(array $m): array {
    $p = ['revisi-besar' => 'Revisi besar', 'revisi-kecil' => 'Revisi kecil', 'setuju' => 'Disetujui, lanjut bagian berikutnya'];
    $b = tahap_berikut($m);
    if (strncmp($b, 'acc-', 4) === 0) $p['acc'] = label_status($m['jenjang'], $b) . ', boleh maju ujian';
    $p['tautan-gagal'] = 'Tautan tidak bisa dibuka';
    return $p;
}

/* ---------------- pemeriksaan isian ---------------- */

/* Hanya alamat Google Drive atau Google Docs lewat https. Izin aksesnya
   tidak bisa diperiksa dari sini. */
function tautan_drive_sah(string $u): bool {
    if (strlen($u) > 500 || !filter_var($u, FILTER_VALIDATE_URL)) return false;
    $p = parse_url($u);
    return ($p['scheme'] ?? '') === 'https' && !isset($p['user']) && !isset($p['port'])
        && in_array(strtolower($p['host'] ?? ''), ['drive.google.com', 'docs.google.com'], true)
        && strlen($p['path'] ?? '') > 3;
}

/* ---------------- tulis ---------------- */

function _ronde_ubah(callable $fn) {
    return dengan_kunci(_dok_berkas(DOK_RONDE), function () use ($fn) {
        $dok = baca_dok(DOK_RONDE) ?? ['seq' => 0, 'ronde' => []];
        $hasil = $fn($dok);
        return $hasil;
    });
}

/* Kirim naskah. Mengembalikan ['galat' => ...] atau ['ronde' => baris].
   Sesudah "tautan tidak bisa dibuka", kiriman mengisi ronde yang sama. */
function kirim_ronde(int $mhs, array $in): array {
    return _ronde_ubah(function (array $dok) use ($mhs, $in) {
        $m = ambil_mhs($mhs);
        if (!$m) return ['galat' => 'Data bimbingan tidak ditemukan.'];
        if (sudah_lulus($m)) return ['galat' => 'Bimbingan sudah selesai.'];
        $akhir = ronde_mhs($mhs, $dok['ronde'])[0] ?? null;
        if ($akhir && di_dosen($akhir)) return ['galat' => 'R' . $akhir['no'] . ' masih di dosen. Ronde baru dikirim sesudah naskah itu diperiksa.'];
        $ulang = $akhir && $akhir['status'] === 'tautan-gagal';
        $no = $akhir ? (int) $akhir['no'] + ($ulang ? 0 : 1) : 1;

        $judul = _teks_bersih($in['judul'] ?? '', 300);
        $bagian = _teks_bersih($in['bagian'] ?? '', 80);
        $pesan = _teks_baris($in['pesan'] ?? '', 1000);
        $tautan = trim((string) ($in['tautan'] ?? ''));
        if (mb_strlen($judul) < 10) return ['galat' => 'Judul ' . strtolower(JENJANG[$m['jenjang']]) . ' wajib diisi, minimal 10 karakter.'];
        if ($bagian === '') return ['galat' => 'Isi bagian naskah yang dikirim, misalnya Proposal atau Bab 4.'];
        if (!tautan_drive_sah($tautan)) return ['galat' => 'Tautan harus berupa alamat Google Drive atau Google Docs yang diawali https.'];
        if ($no > 1 && mb_strlen($pesan) < 10) return ['galat' => 'Jelaskan yang diperbaiki sejak ronde sebelumnya, minimal 10 karakter.'];

        $kini = date('Y-m-d H:i');
        $isi = ['judul' => $judul, 'bagian' => $bagian, 'pesan' => $pesan, 'tautan' => $tautan,
                'dikirim' => $kini, 'status' => 'menunggu'];
        $jejak = ['waktu' => $kini, 'apa' => $ulang ? 'kirim ulang' : 'kirim', 'tautan' => $tautan];
        if ($ulang) {
            foreach ($dok['ronde'] as $i => $r) {
                if ((int) $r['id'] !== (int) $akhir['id']) continue;
                $baru = array_merge($r, $isi, ['ringkas' => '', 'diputus' => '']);
                $baru['jejak'][] = $jejak;
                $dok['ronde'][$i] = $baru;
            }
        } else {
            $dok['seq'] = (int) $dok['seq'] + 1;
            $baru = ['id' => $dok['seq'], 'mhs' => $mhs, 'no' => $no] + $isi
                  + ['ringkas' => '', 'diputus' => '', 'pemeriksa' => '', 'tahap' => '', 'jejak' => [$jejak]];
            $dok['ronde'][] = $baru;
        }
        if (!tulis_dok(DOK_RONDE, $dok)) return ['galat' => 'Data gagal disimpan di server. Coba lagi, dan kabari pengelola bila berulang.'];
        if ($judul !== ($m['judul'] ?? '')) ubah_mhs($mhs, ['judul' => $judul]);
        return ['ronde' => $baru, 'mhs' => ['judul' => $judul] + $m];
    });
}

/* Ganti tautan selama naskah belum mulai diperiksa. */
function ganti_tautan(int $id, int $mhs, string $tautan): string {
    $tautan = trim($tautan);
    if (!tautan_drive_sah($tautan)) return 'Tautan harus berupa alamat Google Drive atau Google Docs yang diawali https.';
    return _ronde_ubah(function (array $dok) use ($id, $mhs, $tautan) {
        foreach ($dok['ronde'] as $i => $r) {
            if ((int) $r['id'] !== $id || (int) $r['mhs'] !== $mhs) continue;
            if ($r['status'] !== 'menunggu') return 'Naskah sudah mulai diperiksa, jadi tautannya tidak bisa diganti.';
            $dok['ronde'][$i]['tautan'] = $tautan;
            $dok['ronde'][$i]['jejak'][] = ['waktu' => date('Y-m-d H:i'), 'apa' => 'ganti tautan', 'tautan' => $tautan];
            return tulis_dok(DOK_RONDE, $dok) ? '' : 'Data gagal disimpan di server. Coba lagi.';
        }
        return 'Ronde tidak ditemukan.';
    });
}

/* Dosen membuka naskah: statusnya menjadi sedang diperiksa. */
function mulai_periksa(int $id): bool {
    return _ronde_ubah(function (array $dok) use ($id) {
        foreach ($dok['ronde'] as $i => $r) {
            if ((int) $r['id'] !== $id || $r['status'] !== 'menunggu') continue;
            $dok['ronde'][$i]['status'] = 'diperiksa';
            $dok['ronde'][$i]['jejak'][] = ['waktu' => date('Y-m-d H:i'), 'apa' => 'mulai diperiksa'];
            tulis_dok(DOK_RONDE, $dok);
            return true;
        }
        return false;
    });
}

/* Simpan keputusan untuk ronde terakhir. Keputusan boleh diperbaiki selama
   mahasiswa belum mengirim lagi, kecuali ACC yang sudah mengubah tahap. $lihat adalah
   status yang tampil di layar saat formulir dibuka; bila sudah berubah di
   tab atau perangkat lain, keputusan ditolak supaya tidak menimpa. */
function putuskan_ronde(int $id, string $keputusan, string $ringkas, string $pemeriksa, string $lihat): array {
    return _ronde_ubah(function (array $dok) use ($id, $keputusan, $ringkas, $pemeriksa, $lihat) {
        foreach ($dok['ronde'] as $i => $r) {
            if ((int) $r['id'] !== $id) continue;
            $m = ambil_mhs((int) $r['mhs']);
            if (!$m) return ['galat' => 'Data mahasiswa tidak ditemukan.'];
            if ((int) ronde_mhs((int) $r['mhs'], $dok['ronde'])[0]['id'] !== $id) return ['galat' => 'Mahasiswa sudah mengirim ronde berikutnya.'];
            $sama = $r['status'] === $lihat || ($lihat === 'menunggu' && $r['status'] === 'diperiksa');
            if (!$sama) return ['galat' => 'Status ronde ini sudah berubah. Periksa lagi sebelum menyimpan.'];
            if ($r['status'] === 'acc') return ['galat' => 'ACC sudah mengubah tahap. Perbaiki lewat menu Mahasiswa.'];
            if (!isset(pilihan_keputusan($m)[$keputusan])) return ['galat' => 'Pilih keputusannya dulu.'];
            $kini = date('Y-m-d H:i');
            $tahap = $keputusan === 'acc' ? tahap_berikut($m) : '';
            $baru = array_merge($r, ['status' => $keputusan, 'ringkas' => _teks_baris($ringkas, 500), 'diputus' => $kini,
                'pemeriksa' => $pemeriksa, 'tahap' => $tahap !== '' ? label_status($m['jenjang'], $tahap) : '']);
            $baru['jejak'][] = ['waktu' => $kini, 'apa' => 'keputusan: ' . $keputusan];
            $dok['ronde'][$i] = $baru;
            if (!tulis_dok(DOK_RONDE, $dok)) return ['galat' => 'Data gagal disimpan di server. Coba lagi, dan kabari pengelola bila berulang.'];
            if ($tahap !== '') ubah_status([(int) $m['id']], $tahap, date('Y-m-d'), 'Dari R' . $r['no']);
            return ['ronde' => $baru, 'mhs' => ambil_mhs((int) $m['id'])];
        }
        return ['galat' => 'Ronde tidak ditemukan.'];
    });
}

/* Majukan satu tahap tanpa lewat ronde: ACC atau Lulus. Berlaku sama untuk
   semua mahasiswa yang belum lulus, termasuk yang belum pernah mengirim naskah
   lewat portal. $tahap harus tahap tepat sesudah status sekarang, supaya layar
   yang sudah usang tidak melompati tahap. Naskah yang masih di meja dosen
   diputuskan lewat kartunya, supaya rondenya tidak menggantung.
   Mengembalikan ['galat' => ...] atau ['mhs' => baris]. */
function majukan_tahap(int $mhs, string $tahap, string $tgl, string $catatan = ''): array {
    $m = ambil_mhs($mhs);
    if (!$m) return ['galat' => 'Data mahasiswa tidak ditemukan.'];
    if (!tanggal_sah($tgl) || $tgl > date('Y-m-d')) return ['galat' => 'Tanggal tidak sah atau belum tiba.'];
    if ($tahap === '' || tahap_berikut($m) !== $tahap) return ['galat' => 'Tahap mahasiswa sudah berubah. Periksa lagi.'];
    $acc = strncmp($tahap, 'acc-', 4) === 0;
    $akhir = ronde_mhs($mhs)[0] ?? null;
    if ($acc && $akhir && di_dosen($akhir)) return ['galat' => 'Naskah R' . $akhir['no'] . ' masih menunggu. Pilih ACC di kartu naskahnya.'];
    if ($catatan === '') $catatan = $acc ? 'Disetujui dosen' : 'Hasil ujian';
    return ubah_status([$mhs], $tahap, $tgl, $catatan) ? ['mhs' => ambil_mhs($mhs), 'lama' => $m] : ['galat' => 'Data gagal disimpan di server. Coba lagi.'];
}

function hapus_ronde_mhs(int $mhs): void {
    _ronde_ubah(function (array $dok) use ($mhs) {
        $sisa = array_values(array_filter($dok['ronde'], fn($r) => (int) $r['mhs'] !== $mhs));
        if (count($sisa) === count($dok['ronde'])) return;
        $dok['ronde'] = $sisa;
        tulis_dok(DOK_RONDE, $dok);
    });
}

/* ---------------- kabar ---------------- */

/* Isi email sengaja hanya kabar dan alamat portal. Ringkasan dan tautan
   naskah tidak ikut dikirim. */
function kabar_dosen(string $perihal, string $isi, string $jenis = 'bimbingan'): void {
    $ke = konfig_surel()['tujuan'] ?? '';
    if ($ke !== '') antre_surel($ke, $perihal, $isi . "\n\nBuka antrean: " . ALAMAT_PORTAL . "/admin-antrean.php", $jenis);
}
function kabar_mhs(array $m, string $perihal, string $isi): void {
    if (($m['kontak'] ?? '') === '') return;
    antre_surel($m['kontak'], $perihal, 'Yth. ' . $m['nama'] . ",\n\n" . $isi . "\n\nMasuk ke portal: " . ALAMAT_PORTAL . '/masuk.php');
}
function teks_keputusan(array $r): string {
    return $r['status'] === 'tautan-gagal'
        ? 'Tautan naskah R' . $r['no'] . ' belum bisa dibuka. Berikan akses Pemberi komentar, lalu kirim ulang tautannya di portal.'
        : 'Naskah R' . $r['no'] . ' sudah diperiksa. Hasil: ' . label_ronde($r) . '. Komentar ada di berkas Google Drive.';
}
/* Alamat wa.me dengan pesan siap kirim, untuk dikirim sendiri oleh dosen. */
function tautan_wa(array $m, string $teks): string {
    $hp = hp_rapi((string) ($m['hp'] ?? ''));
    return $hp === '' ? '' : 'https://wa.me/62' . substr($hp, 1) . '?text=' . rawurlencode($teks . ' ' . ALAMAT_PORTAL . '/masuk.php');
}

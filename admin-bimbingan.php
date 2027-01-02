<?php
/* ------------------------------------------------------------------
   Manajemen bimbingan. Hanya admin (Dr. Dara).

   1. Data dari rekap lama disatukan otomatis ke struktur baru saat
      halaman dibuka. Sesudah itu semua mahasiswa diperlakukan sama.
   2. Pendaftar: mahasiswa membuat akun sendiri (NIM + sandi), di sini
      disetujui dan ditautkan ke data bimbingannya.
   3. Tambah mahasiswa S1, S2, S3: satu per satu atau massal (tempel
      dari Excel).
   4. Daftar mahasiswa: ubah status per orang atau sekaligus, ubah
      data, lihat riwayat, hapus.
   ------------------------------------------------------------------ */
require __DIR__ . '/panel-rangka.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] !== 'admin') {
    header('Location: /bimbingan/rekap.php');
    exit;
}

terapkan_migrasi();
function e($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
function pesan(string $t): void { $_SESSION['pesan_bim'] = $t; }
$HARI = date('Y-m-d');

/* Baca satu baris tempelan massal: Nama | NIM | Jenjang | Angkatan | Judul.
   Pemisah boleh tab (tempel dari Excel), garis tegak, atau titik koma. */
function baca_baris_massal(string $baris): ?array {
    $kol = array_map('trim', preg_split('/\t|\||;/', $baris));
    if (count($kol) < 3 || $kol[0] === '' || mb_stripos($kol[0], 'nama') === 0) return null;
    $jt = strtoupper(str_replace(' ', '', $kol[2]));
    $peta = ['S1' => 'S1', 'SKRIPSI' => 'S1', 'S2' => 'S2', 'TESIS' => 'S2', 'THESIS' => 'S2', 'S3' => 'S3', 'DISERTASI' => 'S3'];
    if (!isset($peta[$jt])) return null;
    $b = ['nama' => $kol[0], 'nim' => $kol[1] ?? '', 'jenjang' => $peta[$jt],
          'angkatan' => $kol[3] ?? '', 'judul' => $kol[4] ?? ''];
    /* Kolom tambahan opsional: Peran | Kelompok | Prodi. Hanya diisi bila ada,
       supaya format lima kolom yang lama tetap berlaku. */
    $peran = trim($kol[5] ?? '');
    if ($peran !== '') {
        $pp = ['DP1' => 'Pembimbing 1', 'DP2' => 'Pembimbing 2', 'PEMBIMBING1' => 'Pembimbing 1', 'PEMBIMBING2' => 'Pembimbing 2',
               'PROMOTOR' => 'Promotor', 'KO-PROMOTOR' => 'Ko-promotor', 'KOPROMOTOR' => 'Ko-promotor', 'CO-PROMOTOR' => 'Ko-promotor'];
        $b['peran'] = $pp[strtoupper(str_replace(' ', '', $peran))] ?? $peran;
    }
    if (trim($kol[6] ?? '') !== '') $b['kelompok'] = trim($kol[6]);
    if (trim($kol[7] ?? '') !== '') $b['prodi'] = trim($kol[7]);
    return $b;
}

/* Cari mahasiswa yang sudah ada untuk satu baris massal: NIM dulu, lalu
   nama yang sama persis, lalu nama yang hampir sama (salah ketik satu dua
   huruf) di jenjang yang sama. Mengembalikan baris yang cocok atau null. */
function _nama_kunci(string $s): string { return preg_replace('/[^a-z]/', '', mb_strtolower($s)); }
function cari_mhs_cocok(array $b): ?array {
    $nim = preg_replace('/[^0-9A-Za-z]/', '', (string) $b['nim']);
    $semua = muat_mhs();
    if ($nim !== '') foreach ($semua as $m) if (($m['nim'] ?? '') === $nim) return $m;
    $k = _nama_kunci($b['nama']);
    foreach ($semua as $m) if ($m['jenjang'] === $b['jenjang'] && _nama_kunci($m['nama']) === $k) return $m;
    if (strlen($k) >= 10) {
        foreach ($semua as $m) {
            if ($m['jenjang'] !== $b['jenjang']) continue;
            similar_text($k, _nama_kunci($m['nama']), $persen);
            if ($persen >= 92) return $m;
        }
    }
    return null;
}

/* Rekap seluruh mahasiswa sebagai berkas Excel. Semua sel ditulis sebagai teks
   supaya NIM tidak berubah dan isian mahasiswa tidak dibaca sebagai rumus. */
function unduh_excel(array $mhs): void {
    $x = fn($s) => htmlspecialchars(preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $s), ENT_QUOTES | ENT_XML1);
    $ronde = []; foreach (muat_ronde() as $r) if (!isset($ronde[$r['mhs']]) || $r['no'] > $ronde[$r['mhs']]['no']) $ronde[$r['mhs']] = $r;
    $baris = [['Nama', 'NIM', 'Jenjang', 'Angkatan', 'Jurusan', 'Kelompok', 'Peran Dr. Dara', 'Judul penelitian', 'Status', 'Tanggal status', 'Hari di tahap ini', 'Naskah terakhir', 'Hasil naskah', 'Akun']];
    foreach ($mhs as $m) {
        $r = $ronde[$m['id']] ?? null;
        $baris[] = [$m['nama'], $m['nim'], $m['jenjang'], $m['angkatan'], $m['prodi'] ?? '', $m['kelompok'], $m['peran'], $m['judul'], label_status($m['jenjang'], $m['status']),
            $m['tgl_status'], sudah_lulus($m) ? '' : hari_di_tahap($m), $r ? 'R' . $r['no'] . ', ' . $r['bagian'] : '', $r ? label_ronde($r) : '', $m['akun'] !== '' ? 'Ada' : 'Belum'];
    }
    $isi = '';
    foreach ($baris as $i => $b) {
        $isi .= '<row r="' . ($i + 1) . '">';
        foreach ($b as $k => $s) $isi .= is_int($s) ? '<c r="' . chr(65 + $k) . ($i + 1) . '"><v>' . $s . '</v></c>'
            : '<c r="' . chr(65 + $k) . ($i + 1) . '" t="inlineStr"' . ($i ? '' : ' s="1"') . '><is><t xml:space="preserve">' . $x($s) . '</t></is></c>';
        $isi .= '</row>';
    }
    $lebar = ''; foreach ([30, 16, 9, 10, 24, 28, 16, 60, 22, 15, 15, 24, 22, 9] as $k => $w) $lebar .= '<col min="' . ($k + 1) . '" max="' . ($k + 1) . '" width="' . $w . '" customWidth="1"/>';
    $ns = 'http://schemas.openxmlformats.org/'; $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'; $ct = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    $tmp = tempnam(sys_get_temp_dir(), 'rekap');
    $z = new ZipArchive();
    if ($z->open($tmp, ZipArchive::OVERWRITE) !== true) { pesan('Berkas Excel gagal dibuat. Coba lagi.'); header('Location: /admin-bimbingan.php'); exit; }
    $z->addFromString('[Content_Types].xml', $xml . '<Types xmlns="' . $ns . 'package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="' . $ct . 'sheet.main+xml"/><Override PartName="/xl/worksheets/sheet1.xml" ContentType="' . $ct . 'worksheet+xml"/><Override PartName="/xl/styles.xml" ContentType="' . $ct . 'styles+xml"/></Types>');
    $z->addFromString('_rels/.rels', $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
    $z->addFromString('xl/workbook.xml', $xml . '<workbook xmlns="' . $ns . 'spreadsheetml/2006/main" xmlns:r="' . $ns . 'officeDocument/2006/relationships"><sheets><sheet name="Rekap bimbingan" sheetId="1" r:id="rId1"/></sheets></workbook>');
    $z->addFromString('xl/_rels/workbook.xml.rels', $xml . '<Relationships xmlns="' . $ns . 'package/2006/relationships"><Relationship Id="rId1" Type="' . $ns . 'officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/><Relationship Id="rId2" Type="' . $ns . 'officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
    $z->addFromString('xl/styles.xml', $xml . '<styleSheet xmlns="' . $ns . 'spreadsheetml/2006/main"><fonts count="2"><font><sz val="11"/><name val="Aptos"/></font><font><b/><sz val="11"/><name val="Aptos"/></font></fonts><fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills><borders count="1"><border/></borders><cellStyleXfs count="1"><xf/></cellStyleXfs><cellXfs count="2"><xf/><xf fontId="1" applyFont="1"/></cellXfs></styleSheet>');
    $z->addFromString('xl/worksheets/sheet1.xml', $xml . '<worksheet xmlns="' . $ns . 'spreadsheetml/2006/main"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>' . $lebar . '</cols><sheetData>' . $isi . '</sheetData><autoFilter ref="A1:N' . count($baris) . '"/></worksheet>');
    $z->close();
    header('Content-Type: ' . $ct . 'sheet');
    header('Content-Disposition: attachment; filename="rekap-bimbingan-' . date('Y-m-d') . '.xlsx"');
    header('Content-Length: ' . filesize($tmp));
    header('Cache-Control: no-store');
    readfile($tmp); unlink($tmp);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_sah()) {
        pesan('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        header('Location: /admin-bimbingan.php'); exit;
    }
    $aksi = (string) ($_POST['aksi'] ?? '');
    $id = (int) ($_POST['id'] ?? 0);

    if ($aksi === 'tambah') {
        $in = $_POST;
        if (nim_dipakai(preg_replace('/[^0-9A-Za-z]/', '', (string) ($in['nim'] ?? '')))) {
            pesan('NIM itu sudah terdaftar.');
        } else {
            $baru = tambah_mhs($in);
            pesan($baru ? 'Ditambahkan: ' . _teks_bersih($in['nama'] ?? '', 100) : 'Nama (minimal 3 huruf) dan jenjang wajib diisi.');
        }
    } elseif ($aksi === 'massal') {
        $ok = 0; $lewat = []; $baru_lagi = [];
        $perbarui = !empty($_POST['perbarui']);
        foreach (preg_split('/\r\n|\n|\r/', (string) ($_POST['daftar'] ?? '')) as $no => $baris) {
            if (trim($baris) === '') continue;
            $b = baca_baris_massal($baris);
            if ($b === null) { $lewat[] = 'baris ' . ($no + 1); continue; }
            $nim = preg_replace('/[^0-9A-Za-z]/', '', $b['nim']);
            $ada = $perbarui ? cari_mhs_cocok($b) : null;
            if ($ada) {
                /* Mahasiswa lama: perbarui data diri dan penempatan saja. Status
                   dan riwayatnya tidak disentuh; judul hanya diisi bila masih kosong. */
                if ($nim !== '' && ($ada['nim'] ?? '') !== '' && $ada['nim'] !== $nim) {
                    $lewat[] = 'baris ' . ($no + 1) . ' (NIM berbeda dengan data ' . $ada['nama'] . ')'; continue;
                }
                $in = ['nama' => $b['nama']];
                if ($nim !== '') $in['nim'] = $nim;
                foreach (['peran', 'kelompok', 'prodi'] as $k) if (isset($b[$k])) $in[$k] = $b[$k];
                if (($ada['angkatan'] ?? '') === '' && $b['angkatan'] !== '') $in['angkatan'] = $b['angkatan'];
                if (($ada['judul'] ?? '') === '' && $b['judul'] !== '') $in['judul'] = $b['judul'];
                if (ubah_mhs((int) $ada['id'], $in)) $baru_lagi[] = $b['nama']; else $lewat[] = 'baris ' . ($no + 1);
                continue;
            }
            if (nim_dipakai($nim)) { $lewat[] = 'baris ' . ($no + 1) . ' (NIM sudah ada)'; continue; }
            if (tambah_mhs($b, 'Ditambahkan massal')) $ok++; else $lewat[] = 'baris ' . ($no + 1);
        }
        pesan("$ok mahasiswa ditambahkan." . ($baru_lagi ? ' ' . count($baru_lagi) . ' diperbarui: ' . implode(', ', array_slice($baru_lagi, 0, 20)) . '.' : '')
              . ($lewat ? ' Dilewati: ' . implode(', ', array_slice($lewat, 0, 12)) . '.' : ''));
    } elseif ($aksi === 'status' && ($_POST['maju'] ?? '') !== '') {
        $h = majukan_tahap($id, (string) $_POST['maju'], (string) ($_POST['tgl'] ?? ''), _teks_bersih($_POST['catatan'] ?? '', 300));
        pesan($h['galat'] ?? $h['mhs']['nama'] . ' tercatat ' . label_status($h['mhs']['jenjang'], $h['mhs']['status']) . '.');
    } elseif ($aksi === 'status') {
        $n = ubah_status([$id], (string) ($_POST['status'] ?? ''), (string) ($_POST['tgl'] ?? ''), (string) ($_POST['catatan'] ?? ''));
        $m = ambil_mhs($id);
        pesan($n ? $m['nama'] . ' tercatat ' . label_status($m['jenjang'], $m['status']) . '.' : 'Tidak ada perubahan.');
    } elseif ($aksi === 'status_massal') {
        [$j, $st] = array_pad(explode(':', (string) ($_POST['status'] ?? ''), 2), 2, '');
        $ids = array_map('intval', (array) ($_POST['pilih'] ?? []));
        if (!$ids || !isset(status_jenjang($j)[$st])) {
            pesan('Centang mahasiswa dan pilih statusnya dulu.');
        } else {
            $n = ubah_status($ids, $st, (string) ($_POST['tgl'] ?? ''), (string) ($_POST['catatan'] ?? ''), $j);
            $sisa = count($ids) - $n;
            pesan("$n mahasiswa diperbarui ke " . label_status($j, $st) . '.'
                . ($sisa ? " $sisa dilewati karena jenjangnya bukan $j atau statusnya sudah sama." : ''));
        }
    } elseif ($aksi === 'ubah') {
        $nim = preg_replace('/[^0-9A-Za-z]/', '', (string) ($_POST['nim'] ?? ''));
        if (nim_dipakai($nim, $id)) pesan('NIM itu sudah dipakai mahasiswa lain.');
        elseif (trim((string) ($_POST['hp'] ?? '')) !== '' && hp_rapi((string) $_POST['hp']) === '') pesan('Nomor HP ditulis dengan awalan 08, 10 sampai 13 angka.');
        else pesan(ubah_mhs($id, $_POST) ? 'Data diperbarui.' : 'Nama dan jenjang wajib diisi.');
    } elseif ($aksi === 'hapus') {
        $m = hapus_mhs($id);
        if ($m) hapus_ronde_mhs($id);
        pesan($m ? 'Dihapus dari daftar bimbingan: ' . $m['nama'] . '. Akunnya (bila ada) tetap ada di menu Akun.' : 'Data tidak ditemukan.');
    } elseif ($aksi === 'setujui_akun') {
        $semua_daftar = muat_daftar_akun(); $calon = null;
        foreach ($semua_daftar as $a) if ((int) $a['id'] === $id) $calon = $a;
        $tujuan = (string) ($_POST['tujuan'] ?? 'baru');
        if (!$calon) {
            pesan('Pendaftaran tidak ditemukan.');
        } elseif (nama_pengguna_ada($calon['nim'])) {
            pesan('Akun dengan NIM ' . $calon['nim'] . ' sudah ada. Tolak pendaftaran ini atau hapus akun lama di menu Akun.');
        } elseif ($tujuan === 'baru' && nim_dipakai($calon['nim'], 0)) {
            pesan('NIM ' . $calon['nim'] . ' sudah tercatat. Pilih nama mahasiswanya di kolom Tautkan ke, lalu setujui lagi.');
        } elseif ($tujuan !== 'baru' && (!($t = ambil_mhs((int) $tujuan)) || !boleh_ditaut($t, $calon, nama_pengguna_ada($t['akun'])))) {
            pesan('Data mahasiswa yang dipilih sudah punya akun dengan NIM lain, sudah lulus, atau sudah dihapus. Pilih lagi.');
        } elseif ($tujuan !== 'baru' && $t['jenjang'] !== $calon['jenjang']) {
            pesan($t['nama'] . ' tercatat ' . $t['jenjang'] . ', sedangkan pendaftar memilih ' . $calon['jenjang'] . '. Samakan jenjangnya lewat tombol Ubah di daftar mahasiswa, lalu setujui lagi.');
        } elseif (!ambil_daftar_akun($id)) {
            pesan('Pendaftaran ini sudah diproses.');
        } else {
            tambah_pengguna(['email' => $calon['nim'], 'nama' => $calon['nama'], 'peran' => 'mahasiswa',
                'sandi' => $calon['sandi'], 'wajib_ganti' => false, 'dibuat' => $HARI]);
            if ($tujuan === 'baru') {
                tambah_mhs(['nama' => $calon['nama'], 'nim' => $calon['nim'], 'jenjang' => $calon['jenjang'],
                    'angkatan' => $calon['angkatan'], 'judul' => $calon['judul'], 'kontak' => $calon['kontak'],
                    'prodi' => $calon['prodi'] ?? '', 'hp' => $calon['hp'] ?? '',
                    'akun' => $calon['nim']], 'Akun disetujui');
            } else {
                if ($t['akun'] !== '' && nama_pengguna_ada($t['akun'])) $akun_lama = $t['akun'];
                $m = ambil_mhs((int) $tujuan);
                if ($m) {
                    ubah_mhs((int) $tujuan, [
                        'akun' => $calon['nim'],
                        'nim' => $m['nim'] !== '' ? $m['nim'] : $calon['nim'],
                        'kontak' => $calon['kontak'] !== '' ? $calon['kontak'] : $m['kontak'],
                        'judul' => $m['judul'] !== '' ? $m['judul'] : $calon['judul'],
                        'angkatan' => $m['angkatan'] !== '' ? $m['angkatan'] : $calon['angkatan'],
                        'prodi' => ($m['prodi'] ?? '') !== '' ? $m['prodi'] : ($calon['prodi'] ?? ''),
                        'hp' => ($calon['hp'] ?? '') !== '' ? $calon['hp'] : ($m['hp'] ?? ''),
                    ]);
                }
            }
            kabar_mhs($calon, 'Akun bimbingan disetujui', 'Pendaftaran Anda sudah disetujui Dr. Dara. Masuk dengan NIM dan kata sandi yang Anda buat, lalu kirim judul dan tautan naskah pertama.');
            pesan('Disetujui: ' . $calon['nama'] . '. Mahasiswa sudah bisa masuk dengan NIM ' . $calon['nim'] . ' dan sandi yang ia buat.'
                . (isset($akun_lama) ? ' Akun lamanya (' . $akun_lama . ') tidak tertaut lagi dan bisa dihapus di menu Akun.' : ''));
        }
    } elseif ($aksi === 'tolak_akun') {
        $a = ambil_daftar_akun($id);
        $alasan = _teks_bersih($_POST['alasan'] ?? '', 300);
        if ($a) kabar_mhs($a, 'Pendaftaran akun bimbingan', 'Pendaftaran akun Anda belum dapat disetujui.' . ($alasan !== '' ? ' Alasan: ' . $alasan : '') . ' Perbaiki datanya, lalu daftar kembali.');
        pesan($a ? 'Pendaftaran ditolak: ' . $a['nama'] : 'Pendaftaran tidak ditemukan.');
    } elseif ($aksi === 'setujui_lama' || $aksi === 'tolak_lama') {
        /* antrean dari formulir lama (tanpa sandi): akun dibuat dengan kode sekali pakai */
        $calon = ambil_antrean($id);
        if ($calon && $aksi === 'setujui_lama') {
            $k = (string) $calon['kelompok'];
            $j = mb_stripos($k, 'Disertasi') !== false ? 'S3' : (mb_stripos($k, 'Tesis') !== false ? 'S2' : 'S1');
            $u = preg_replace('/[^a-z0-9]+/', '-', strtolower($calon['nama']));
            $u = trim($u, '-'); if (nama_pengguna_ada($u)) $u .= '2';
            tambah_mhs(['nama' => $calon['nama'], 'jenjang' => $j, 'kelompok' => $k,
                        'kontak' => $calon['kontak'], 'akun' => $u], 'Pendaftaran lama disetujui');
            $kode = kode_akses();
            tambah_pengguna(['email' => $u, 'nama' => $calon['nama'], 'peran' => 'mahasiswa',
                'sandi' => password_hash($kode, PASSWORD_DEFAULT), 'wajib_ganti' => true, 'dibuat' => $HARI]);
            pesan('DISETUJUI: ' . $calon['nama'] . ' | pengguna: ' . $u . ' | kode akses: ' . $kode . ' | kirim ke: ' . $calon['kontak']);
        } else {
            pesan($calon ? 'Ditolak: ' . $calon['nama'] : 'Pendaftaran tidak ditemukan.');
        }
    }
    header('Location: /admin-bimbingan.php' . ($id && in_array($aksi, ['status', 'ubah'], true) ? '#m' . $id : ''));
    exit;
}

$pesan = $_SESSION['pesan_bim'] ?? '';
unset($_SESSION['pesan_bim']);
$csrf = e(token_csrf());
$mhs = muat_mhs();
$daftar_akun = muat_daftar_akun();
$antre_lama = muat_antrean();
$akun_ada = array_flip(array_map('strtolower', array_column(muat_pengguna(), 'email')));

$n_lulus = count(array_filter($mhs, 'sudah_lulus'));
$n_kurang = count(array_filter($mhs, fn($m) => $m['nim'] === '' || $m['judul'] === ''));
$per_j = [];
foreach (JENJANG as $j => $_) $per_j[$j] = count(array_filter($mhs, fn($m) => $m['jenjang'] === $j));
usort($mhs, fn($a, $b) => [$a['jenjang'], $a['kelompok'], $a['nama']] <=> [$b['jenjang'], $b['kelompok'], $b['nama']]);
if (isset($_GET['excel']) && class_exists('ZipArchive')) unduh_excel($mhs);
$berakun = fn($m) => $m['akun'] !== '' && isset($akun_ada[strtolower($m['akun'])]);
$n_tanpa = count(array_filter($mhs, fn($m) => !sudah_lulus($m) && !$berakun($m)));
$undangan = 'Mahasiswa bimbingan Dr. Despinur Dara, silakan daftar akun bimbingan dengan NIM masing-masing di:' . "\n" . ALAMAT_PORTAL . "/bimbingan/daftar.php\n" . 'Setelah akun disetujui, kirim naskah dan baca hasil bimbingan lewat akun tersebut.';

function opsi_status(string $j, string $pilih): string {
    $h = '';
    foreach (status_jenjang($j) as $k => $t) {
        $h .= '<option value="' . e($k) . '"' . ($k === $pilih ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return $h;
}
/* Data mahasiswa yang boleh ditautkan ke pendaftar. Yang belum punya akun
   selalu boleh. Yang sudah punya akun lama boleh diganti akunnya selama belum
   lulus dan NIM-nya kosong atau sama, supaya data orang lain tidak terambil.
   Yang sudah lulus hanya untuk jenjang yang sama. */
function boleh_ditaut(array $m, array $calon, bool $berakun): bool {
    if (sudah_lulus($m)) return !$berakun && $m['jenjang'] === $calon['jenjang'];
    return !$berakun || $m['nim'] === '' || $m['nim'] === $calon['nim'];
}
function tebak_tujuan(array $calon, array $kandidat): int {
    foreach ($kandidat as $m) if ($calon['nim'] !== '' && $m['nim'] === $calon['nim']) return (int) $m['id'];
    foreach ($kandidat as $m) if (_nama_kunci($m['nama']) === _nama_kunci($calon['nama'])) return (int) $m['id'];
    return 0;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Manajemen Bimbingan, Portal Dr. Despinur Dara</title>
<link rel="icon" href="assets/favicon.svg?v=tb2" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png?v=tb2">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="/assets/panel.css?v=<?= filemtime(__DIR__ . '/assets/panel.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<?php rangka_buka('Mahasiswa bimbingan', 'bimbingan', $pengguna); ?>
  <p class="pn-lead">Tambah mahasiswa S1, S2, S3, perbarui status, dan setujui pendaftaran akun.</p>
  <div class="pn-angka">
      <div class="<?= ($daftar_akun || $antre_lama) ? 'admin-menyala' : '' ?>"><b><?= count($daftar_akun) + count($antre_lama) ?></b><span>menunggu persetujuan</span></div>
      <div><b><?= count($mhs) ?></b><span>mahasiswa</span></div>
      <div><b><?= $n_lulus ?></b><span>lulus</span></div>
      <div><b><?= $per_j['S1'] ?> / <?= $per_j['S2'] ?> / <?= $per_j['S3'] ?></b><span>S1 / S2 / S3</span></div>
  </div>
<?php if ($pesan): ?>
    <p class="akun-pesan" role="status"><?= e($pesan) ?></p>
<?php endif; ?>

    <h2>Menunggu persetujuan <span class="rekap-jumlah"><?= count($daftar_akun) + count($antre_lama) ?></span></h2>
<?php if (!$daftar_akun && !$antre_lama): ?>
    <p>Tidak ada pendaftar baru. Mahasiswa mendaftar lewat <a href="bimbingan/daftar.php">halaman pendaftaran</a>.</p>
<?php else: ?>
    <div class="rekap-gulir"><table class="rekap-tabel bim-pendaftar">
      <thead><tr><th>Pendaftar</th><th>Jenjang</th><th>Jurusan</th><th>Tautkan ke</th><th>Tindakan</th></tr></thead>
      <tbody>
<?php foreach ($daftar_akun as $a): $punya = $berakun; $calon_data = array_filter($mhs, fn($m) => boleh_ditaut($m, $a, $punya($m))); $tebak = tebak_tujuan($a, $calon_data); $fid = 'setuju-' . (int) $a['id']; ?>
        <tr>
          <td><b><?= e($a['nama']) ?></b><small class="bim-kecil">NIM <?= e($a['nim']) ?> &middot; <?= e(tanggal_singkat($a['waktu'])) ?></small><small class="bim-kecil"><?= e($a['kontak']) ?><?= ($a['hp'] ?? '') !== '' ? ' &middot; ' . e($a['hp']) : '' ?></small></td>
          <td><?= e($a['jenjang']) ?><?= $a['angkatan'] !== '' ? ' &middot; ' . e($a['angkatan']) : '' ?></td>
          <td class="rekap-ket"><?= e(($a['prodi'] ?? '') ?: '-') ?></td>
          <td>
            <select aria-label="Tautkan ke data mahasiswa" class="masuk-input bim-pilih" name="tujuan" form="<?= $fid ?>">
              <option value="baru">Data bimbingan baru</option>
<?php foreach ($calon_data as $m): ?>
              <option value="<?= (int) $m['id'] ?>"<?= $tebak === (int) $m['id'] ? ' selected' : '' ?>><?= e($m['nama']) ?> (<?= e($m['jenjang']) ?><?= $punya($m) ? ', ganti akun lama' : '' ?>)</option>
<?php endforeach; ?>
            </select>
          </td>
          <td class="akun-aksi">
            <form method="post" id="<?= $fid ?>"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="setujui_akun"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="akun-tombol setuju">Setujui</button></form>
            <form method="post" onsubmit="var a=prompt('Alasan penolakan, dikirim ke email pendaftar:');if(!a||!a.trim())return false;this.alasan.value=a"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="alasan"><input type="hidden" name="aksi" value="tolak_akun"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="akun-tombol bahaya">Tolak</button></form>
          </td>
        </tr>
<?php endforeach; ?>
<?php foreach ($antre_lama as $a): ?>
        <tr>
          <td><b><?= e($a['nama']) ?></b><small class="bim-kecil"><?= e($a['kontak']) ?> &middot; formulir lama, akun dibuat dengan kode akses</small></td>
          <td colspan="3"><?= e($a['kelompok']) ?></td>
          <td class="akun-aksi">
            <form method="post"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="setujui_lama"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="akun-tombol setuju">Setujui</button></form>
            <form method="post" onsubmit="return confirm('Tolak pendaftaran ini?')"><input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="tolak_lama"><input type="hidden" name="id" value="<?= (int) $a['id'] ?>"><button class="akun-tombol bahaya">Tolak</button></form>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
<?php endif; ?>

<?php if ($n_tanpa): ?>
    <section class="pn-kartu" style="margin-top:22px">
      <h2>Undang mahasiswa membuat akun</h2>
      <p class="pn-meta"><?= $n_tanpa ?> mahasiswa yang belum lulus belum punya akun. Kirim pesan ini ke grup bimbingan. Saat mereka mendaftar, datanya dicocokkan dengan daftar di bawah.</p>
      <div class="pn-form"><textarea class="masuk-input" id="undangan" rows="3" readonly aria-label="Pesan undangan"><?= e($undangan) ?></textarea>
      <div class="pn-aksi"><button type="button" class="pn-btn kecil" id="salin-undangan">Salin pesan</button><a class="pn-btn garis kecil" href="https://wa.me/?text=<?= e(rawurlencode($undangan)) ?>" target="_blank" rel="noopener noreferrer">Kirim lewat WhatsApp</a></div></div>
    </section>
<?php endif; ?>
    <h2>Tambah mahasiswa</h2>
    <div class="bim-dua">
      <form method="post" class="bim-form">
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="tambah">
        <label class="masuk-label">Nama lengkap<input class="masuk-input" name="nama" required minlength="3" maxlength="100"></label>
        <div class="bim-baris">
          <label class="masuk-label">NIM<input class="masuk-input" name="nim" maxlength="20" inputmode="numeric"></label>
          <label class="masuk-label">Jenjang
            <select class="masuk-input" name="jenjang" required data-jenjang>
<?php foreach (JENJANG as $j => $t): ?>
              <option value="<?= $j ?>"><?= $j ?> &middot; <?= $t ?></option>
<?php endforeach; ?>
            </select></label>
          <label class="masuk-label">Angkatan<input class="masuk-input" name="angkatan" maxlength="4" inputmode="numeric" placeholder="2025"></label>
        </div>
        <div class="bim-baris">
          <label class="masuk-label">Peran Dr. Dara
            <select class="masuk-input" name="peran">
<?php foreach (PERAN_PEMBIMBING as $p): ?>
              <option><?= e($p) ?></option>
<?php endforeach; ?>
            </select></label>
          <label class="masuk-label">Status awal
            <select class="masuk-input" name="status" data-status-untuk></select></label>
        </div>
        <label class="masuk-label">Judul penelitian<input class="masuk-input" name="judul" maxlength="300"></label>
        <label class="masuk-label">Email<input class="masuk-input" name="kontak" type="email" maxlength="120"></label>
        <button class="masuk-tombol bim-tombol" type="submit">Tambah mahasiswa</button>
      </form>
      <form method="post" class="bim-form">
        <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="massal">
        <label class="masuk-label">Tambah banyak sekaligus
          <textarea class="masuk-input bim-massal" name="daftar" rows="9" required
            placeholder="Nama | NIM | Jenjang | Angkatan | Judul&#10;Siti Aminah | 1706123456 | S1 | 2023 | Pengaruh ...&#10;Budi Santoso | 9906111222 | S2 | 2024 |"></textarea></label>
        <p class="bim-bantu">Satu mahasiswa per baris. Bisa ditempel langsung dari Excel (kolom:
          Nama, NIM, Jenjang, Angkatan, Judul, lalu opsional Peran, Kelompok, Prodi). Jenjang ditulis S1, S2, S3, atau Skripsi, Tesis,
          Disertasi. Peran boleh ditulis DP1, DP2, Promotor, atau Ko-promotor. Mahasiswa baru mulai di status Pengajuan Topik.</p>
        <label class="bim-bantu"><input type="checkbox" name="perbarui" value="1" checked>
          Perbarui mahasiswa yang sudah ada (dicocokkan lewat NIM atau nama). Statusnya tidak berubah.</label>
        <button class="masuk-tombol bim-tombol" type="submit">Tambah semua</button>
      </form>
    </div>

    <h2 id="daftar">Daftar mahasiswa <span class="rekap-jumlah"><?= count($mhs) ?></span></h2>
<?php if ($n_kurang): ?>
    <p class="bim-bantu"><?= $n_kurang ?> mahasiswa belum punya NIM atau judul. Pilih saringan <b>Belum lengkap</b>, lalu tekan <b>Ubah</b> di tiap baris.</p>
<?php endif; ?>
    <div class="bim-saring">
      <input aria-label="Cari mahasiswa bimbingan" class="masuk-input" type="search" id="bim-cari" placeholder="Cari nama, NIM, atau judul">
      <select aria-label="Saring jenjang" class="masuk-input" id="bim-jenjang">
        <option value="">Semua jenjang</option>
<?php foreach (JENJANG as $j => $t): ?>
        <option value="<?= $j ?>"><?= $j ?> &middot; <?= $t ?></option>
<?php endforeach; ?>
      </select>
      <select aria-label="Saring tahap" class="masuk-input" id="bim-tahap">
        <option value="">Semua status</option>
        <option value="aktif">Belum lulus</option>
        <option value="lulus">Sudah lulus</option>
        <option value="kurang">Belum lengkap (tanpa NIM atau judul)</option>
        <option value="tanpa">Belum lulus, belum punya akun</option>
        <option value="tahan">Tertahan 3 bulan atau lebih</option>
      </select>
      <span class="bim-hitung" id="bim-hitung"></span>
<?php if ($mhs && class_exists('ZipArchive')): ?>
      <a class="pn-btn garis kecil" href="admin-bimbingan.php?excel=1">Unduh Excel</a>
<?php endif; ?>
    </div>

    <form method="post" id="form-massal" class="bim-massal-bar">
      <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="status_massal">
      <b id="bim-terpilih">0 dicentang</b>
      <select aria-label="Status" class="masuk-input" name="status" required>
        <option value="">Ubah status ke&hellip;</option>
<?php foreach (JENJANG as $j => $t): ?>
        <optgroup label="<?= $j ?> &middot; <?= $t ?>">
<?php foreach (status_jenjang($j) as $k => $lbl): ?>
          <option value="<?= $j ?>:<?= $k ?>"><?= e($lbl) ?></option>
<?php endforeach; ?>
        </optgroup>
<?php endforeach; ?>
      </select>
      <input aria-label="Tanggal" class="masuk-input" type="date" name="tgl" value="<?= $HARI ?>" max="<?= $HARI ?>">
      <input aria-label="Catatan" class="masuk-input" name="catatan" maxlength="300" placeholder="Catatan (opsional)">
      <button class="akun-tombol setuju" type="submit">Terapkan ke yang dicentang</button>
    </form>

    <div class="rekap-gulir"><table class="rekap-tabel bim-tabel">
      <thead><tr><th><input type="checkbox" id="bim-semua" aria-label="Centang semua yang tampil"></th><th>Mahasiswa</th><th>Judul</th><th>Status</th><th></th></tr></thead>
      <tbody>
<?php foreach ($mhs as $m): $mid = (int) $m['id']; $lulus = sudah_lulus($m); $kurang = $m['nim'] === '' || $m['judul'] === '';
      $hari = $lulus ? 0 : hari_di_tahap($m); $tahan = tertahan($m);
      $cari = mb_strtolower($m['nama'] . ' ' . $m['nim'] . ' ' . $m['judul']); ?>
        <tr class="bim-baris-m" id="m<?= $mid ?>" data-jenjang="<?= e($m['jenjang']) ?>" data-lulus="<?= $lulus ? '1' : '0' ?>" data-kurang="<?= $kurang ? '1' : '0' ?>" data-tahan="<?= $tahan ? '1' : '0' ?>" data-tanpa="<?= !$lulus && !$berakun($m) ? '1' : '0' ?>" data-cari="<?= e($cari) ?>">
          <td><input type="checkbox" name="pilih[]" value="<?= $mid ?>" form="form-massal" aria-label="Pilih <?= e($m['nama']) ?>"></td>
          <td><b><?= e($m['nama']) ?></b>
            <small class="bim-kecil"><?= e($m['jenjang']) ?> &middot; <?= e($m['kelompok']) ?><?= $m['nim'] !== '' ? ' &middot; NIM ' . e($m['nim']) : '' ?><?= $m['akun'] !== '' ? ' &middot; akun &#10003;' : '' ?></small><?php if ($kurang): ?><span class="bim-kurang">data belum lengkap</span><?php endif; ?></td>
          <td class="rekap-ket"><?= e($m['judul'] ?: '-') ?></td>
          <td>
            <form method="post" class="bim-status-form">
              <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="status"><input type="hidden" name="id" value="<?= $mid ?>">
              <select class="masuk-input" name="status" aria-label="Status <?= e($m['nama']) ?>"><?= opsi_status($m['jenjang'], $m['status']) ?></select>
              <input class="masuk-input" type="date" name="tgl" value="<?= $HARI ?>" max="<?= $HARI ?>" aria-label="Tanggal">
              <input class="masuk-input" name="catatan" maxlength="300" placeholder="Catatan" aria-label="Catatan">
              <button class="akun-tombol" type="submit">Simpan</button>
<?php if (($b = tahap_berikut($m)) !== ''): $t = (strncmp($b, 'acc-', 4) === 0 ? 'Setujui ' : 'Catat ') . label_status($m['jenjang'], $b); ?>
              <button class="akun-tombol setuju" type="submit" name="maju" value="<?= e($b) ?>" data-tanya="<?= e($t . ' untuk ' . $m['nama'] . '?') ?>"><?= e($t) ?></button>
<?php endif; ?>
            </form>
            <small class="bim-kecil"><?= $lulus ? '&#127891; ' : '' ?><?= e(label_status($m['jenjang'], $m['status'])) ?><?= $m['tgl_status'] !== '' ? ' sejak ' . e($m['tgl_status']) : '' ?></small><?php if ($tahan): ?>
            <span class="bim-tahan<?= $hari >= 180 ? ' lama' : '' ?>" title="Belum ada perubahan status selama <?= $hari ?> hari">tertahan <?= (int) floor($hari / 30) ?> bulan</span><?php endif; ?>
          </td>
          <td class="akun-aksi"><a class="akun-tombol" style="text-decoration:none" href="admin-antrean.php?m=<?= $mid ?>">Naskah</a><button type="button" class="akun-tombol" data-buka="d<?= $mid ?>">Ubah</button></td>
        </tr>
        <tr class="bim-detail" id="d<?= $mid ?>" hidden>
          <td colspan="5">
            <div class="bim-dua">
              <form method="post" class="bim-form">
                <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="ubah"><input type="hidden" name="id" value="<?= $mid ?>">
                <label class="masuk-label">Nama<input class="masuk-input" name="nama" value="<?= e($m['nama']) ?>" required maxlength="100"></label>
                <div class="bim-baris">
                  <label class="masuk-label">NIM<input class="masuk-input" name="nim" value="<?= e($m['nim']) ?>" maxlength="20"></label>
                  <label class="masuk-label">Jenjang<select class="masuk-input" name="jenjang">
<?php foreach (JENJANG as $j => $t): ?>
                    <option value="<?= $j ?>"<?= $j === $m['jenjang'] ? ' selected' : '' ?>><?= $j ?></option>
<?php endforeach; ?>
                  </select></label>
                  <label class="masuk-label">Angkatan<input class="masuk-input" name="angkatan" value="<?= e($m['angkatan']) ?>" maxlength="4"></label>
                </div>
                <div class="bim-baris">
                  <label class="masuk-label">Kelompok<input class="masuk-input" name="kelompok" value="<?= e($m['kelompok']) ?>" maxlength="80"></label>
                  <label class="masuk-label">Peran Dr. Dara<select class="masuk-input" name="peran">
<?php foreach (PERAN_PEMBIMBING as $p): ?>
                    <option<?= $p === $m['peran'] ? ' selected' : '' ?>><?= e($p) ?></option>
<?php endforeach; ?>
                  </select></label>
                </div>
                <label class="masuk-label">Judul penelitian<input class="masuk-input" name="judul" value="<?= e($m['judul']) ?>" maxlength="300"></label>
                <div class="bim-baris">
                  <label class="masuk-label">Email<input class="masuk-input" name="kontak" type="email" value="<?= e($m['kontak']) ?>" maxlength="120"></label>
                  <label class="masuk-label">No HP<input class="masuk-input" name="hp" type="tel" value="<?= e($m['hp'] ?? '') ?>" maxlength="20"></label>
                </div>
                <div class="bim-baris">
                  <label class="masuk-label">Jurusan<input class="masuk-input" name="prodi" value="<?= e($m['prodi'] ?? '') ?>" maxlength="80"></label>
                  <label class="masuk-label">Akun (nama pengguna)<input class="masuk-input" name="akun" value="<?= e($m['akun']) ?>" maxlength="60"></label>
                </div>
                <label class="masuk-label">Catatan internal<textarea class="masuk-input" name="catatan" rows="2" maxlength="1000"><?= e($m['catatan']) ?></textarea></label>
                <button class="akun-tombol setuju" type="submit">Simpan data</button>
              </form>
              <div>
                <p class="masuk-label">Riwayat status</p>
                <ol class="bim-riwayat">
<?php foreach (array_reverse($m['riwayat'] ?? []) as $r): ?>
                  <li><b><?= e(label_status($m['jenjang'], $r['ke'])) ?></b> <span><?= e($r['tgl']) ?><?= $r['catatan'] !== '' ? ' &middot; ' . e($r['catatan']) : '' ?></span></li>
<?php endforeach; ?>
<?php if (empty($m['riwayat'])): ?>
                  <li><span>Belum ada riwayat.</span></li>
<?php endif; ?>
                </ol>
                <form method="post" onsubmit="return confirm('Hapus mahasiswa ini dari daftar bimbingan? Riwayat tahap dan naskahnya ikut terhapus.')">
                  <input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $mid ?>">
                  <button class="akun-tombol bahaya" type="submit">Hapus dari daftar</button>
                </form>
              </div>
            </div>
          </td>
        </tr>
<?php endforeach; ?>
      </tbody>
    </table></div>
<?php rangka_tutup(); ?>
<script>
(function () {
  var STATUS = <?= json_encode(STATUS_BIMBINGAN, JSON_UNESCAPED_UNICODE) ?>;
  /* status awal di formulir tambah ikut jenjang yang dipilih */
  document.querySelectorAll('[data-jenjang]').forEach(function (sel) {
    var tujuan = sel.form && sel.form.querySelector('[data-status-untuk]');
    if (!tujuan) return;
    function isi() {
      tujuan.innerHTML = '';
      Object.keys(STATUS[sel.value] || {}).forEach(function (k) {
        var o = document.createElement('option'); o.value = k; o.textContent = STATUS[sel.value][k]; tujuan.appendChild(o);
      });
    }
    sel.addEventListener('change', isi); isi();
  });
  /* buka-tutup baris ubah data */
  document.querySelectorAll('[data-buka]').forEach(function (b) {
    b.addEventListener('click', function () {
      var d = document.getElementById(b.getAttribute('data-buka'));
      d.hidden = !d.hidden; b.textContent = d.hidden ? 'Ubah' : 'Tutup';
    });
  });
  document.querySelectorAll('button[data-tanya]').forEach(function (b) {
    b.addEventListener('click', function (ev) { if (!confirm(b.getAttribute('data-tanya'))) ev.preventDefault(); });
  });
  var salin = document.getElementById('salin-undangan');
  if (salin) salin.addEventListener('click', function () {
    var t = document.getElementById('undangan'); t.select();
    function selesai() { salin.textContent = 'Tersalin'; setTimeout(function () { salin.textContent = 'Salin pesan'; }, 2000); }
    if (navigator.clipboard) navigator.clipboard.writeText(t.value).then(selesai, function () { if (document.execCommand('copy')) selesai(); });
    else if (document.execCommand('copy')) selesai();
  });
  /* saring daftar */
  var baris = [].slice.call(document.querySelectorAll('.bim-baris-m'));
  var cari = document.getElementById('bim-cari'), fj = document.getElementById('bim-jenjang'), ft = document.getElementById('bim-tahap');
  var hitung = document.getElementById('bim-hitung');
  function saring() {
    if (!cari) return;
    var q = cari.value.toLowerCase().trim(), n = 0;
    baris.forEach(function (b) {
      var ok = (!q || b.dataset.cari.indexOf(q) !== -1) && (!fj.value || b.dataset.jenjang === fj.value)
            && (!ft.value || (ft.value === 'kurang' ? b.dataset.kurang === '1' : ft.value === 'tahan' ? b.dataset.tahan === '1' : ft.value === 'tanpa' ? b.dataset.tanpa === '1' : (ft.value === 'lulus') === (b.dataset.lulus === '1')));
      b.hidden = !ok; if (!ok) { var d = b.nextElementSibling; if (d) d.hidden = true; }
      if (ok) n++;
    });
    hitung.textContent = n + ' tampil';
  }
  [cari, fj, ft].forEach(function (x) { if (x) x.addEventListener('input', saring); });
  saring();
  /* centang massal */
  var semua = document.getElementById('bim-semua'), terpilih = document.getElementById('bim-terpilih');
  function perbarui() {
    if (!terpilih) return;
    terpilih.textContent = document.querySelectorAll('input[name="pilih[]"]:checked').length + ' dicentang';
  }
  if (semua) semua.addEventListener('change', function () {
    baris.forEach(function (b) { if (!b.hidden) b.querySelector('input[type=checkbox]').checked = semua.checked; });
    perbarui();
  });
  document.querySelectorAll('input[name="pilih[]"]').forEach(function (c) { c.addEventListener('change', perbarui); });
})();
</script>
</body>
</html>

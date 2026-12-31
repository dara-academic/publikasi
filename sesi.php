<?php
/* ------------------------------------------------------------------
   Mesin sesi dan lapisan data area bimbingan.

   Lapisan data punya dua moda. Selama berkas data/konfig.php belum
   ada, semuanya dibaca-tulis ke berkas JSON di folder data yang
   diblokir dari web. Begitu konfig.php berisi kredensial MySQL
   terpasang dan migrasi dijalankan, seluruh baca-tulis pindah ke
   MySQL lewat PDO tanpa satu pun halaman perlu diubah, karena semua
   halaman hanya bicara lewat fungsi-fungsi di berkas ini.

   PostgreSQL tidak tersedia di shared hosting Hostinger; MySQL yang
   disediakan, maka MySQL yang digunakan. Kata sandi selalu disimpan
   sebagai hash bcrypt di kedua moda.
   ------------------------------------------------------------------ */

const BERKAS_PENGGUNA = __DIR__ . '/data/pengguna.json';
const BERKAS_GAGAL    = __DIR__ . '/data/gagal-masuk.json';
const BERKAS_SETUP    = __DIR__ . '/data/kode-setup.txt';
const BERKAS_KONFIG   = __DIR__ . '/data/konfig.php';
const BERKAS_BIMBINGAN = __DIR__ . '/data/bimbingan.json';
const BERKAS_ANTREAN   = __DIR__ . '/data/pendaftaran.json';
const BERKAS_MATERI    = __DIR__ . '/data/materi.json';
const BERKAS_PAPER     = __DIR__ . '/data/paper.json';
const BERKAS_BUKU      = __DIR__ . '/data/buku.json';
const BERKAS_STATISTIK = __DIR__ . '/data/statistik.json';
const BERKAS_KOMENTAR  = __DIR__ . '/data/komentar.json';
const BERKAS_MATKUL    = __DIR__ . '/data/matkul.json';
const BERKAS_TANYA     = __DIR__ . '/data/tanya.json';
const BERKAS_GALERI    = __DIR__ . '/data/galeri.json';
const DIR_GALERI       = __DIR__ . '/unggahan/galeri';

/* Semua tanggal di situs memakai waktu Jakarta, bukan waktu server. */
date_default_timezone_set('Asia/Jakarta');
header_remove('X-Powered-By');

/* ================= baca-tulis berkas JSON ================= */

/* Aturan simpan: (1) baca-ubah-tulis selalu di dalam dengan_kunci(), jadi dua
   permintaan bersamaan antre dan tidak saling menimpa; (2) tulis ke berkas
   sementara lalu rename, jadi pembaca tidak pernah menemukan berkas separuh
   jadi; (3) bila isi gagal diubah ke JSON, berkas lama dibiarkan utuh. */
function baca_json(string $berkas): array {
    if (!is_file($berkas)) return [];
    $d = json_decode((string) @file_get_contents($berkas), true);
    return is_array($d) ? $d : [];
}
function dengan_kunci(string $berkas, callable $kerja) {
    static $dipegang = [];
    if (isset($dipegang[$berkas])) return $kerja();
    $h = @fopen($berkas . '.kunci', 'c');
    if ($h) flock($h, LOCK_EX);
    $dipegang[$berkas] = true;
    try {
        return $kerja();
    } finally {
        unset($dipegang[$berkas]);
        if ($h) { flock($h, LOCK_UN); fclose($h); }
    }
}
function tulis_json(string $berkas, array $isi, int $opsi = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE): bool {
    $teks = json_encode($isi, $opsi | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($teks === false) return false;
    $dir = dirname($berkas);
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    salinan_harian($berkas);
    $tmp = $berkas . '.' . bin2hex(random_bytes(4)) . '.tmp';
    if (@file_put_contents($tmp, $teks) !== strlen($teks) || !@rename($tmp, $berkas)) {
        @unlink($tmp);
        return false;
    }
    return true;
}
/* Sebelum perubahan pertama tiap hari, versi lama disalin ke data/salinan/.
   Empat belas salinan terakhir per berkas disimpan, untuk memulihkan data
   yang terhapus tidak sengaja. Penghitung dan catatan sementara tidak ikut. */
function salinan_harian(string $berkas): void {
    $nama = basename($berkas, '.json');
    if (in_array($nama, ['statistik', 'gagal-masuk', 'tanya', 'surel', 'surel-log'], true) || !is_file($berkas)) return;
    $dir = dirname($berkas) . '/salinan';
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) return;
    $tujuan = $dir . '/' . $nama . '-' . date('Y-m-d') . '.json';
    if (is_file($tujuan)) return;
    @copy($berkas, $tujuan);
    $lama = glob($dir . '/' . $nama . '-[0-9][0-9][0-9][0-9]-*.json') ?: [];
    sort($lama);
    foreach (array_slice($lama, 0, -14) as $p) @unlink($p);
}

/* Daftar sederhana (materi, paper, buku). id adalah indeks larik, jadi bisa
   bergeser bila daftar berubah di tab lain. Karena itu ubah dan hapus juga
   membawa sidik isi barisnya; bila tidak cocok, tidak ada yang disentuh. */
function sidik_baris(array $x): string {
    unset($x['id']);
    return substr(sha1((string) json_encode($x)), 0, 12);
}
function _daftar_muat(string $berkas): array {
    $a = array_values(baca_json($berkas));
    foreach ($a as $i => $x) $a[$i]['id'] = $i;
    return $a;
}
function _daftar_tambah(string $berkas, array $baris): void {
    dengan_kunci($berkas, function () use ($berkas, $baris) {
        $a = array_values(baca_json($berkas));
        $a[] = $baris;
        tulis_json($berkas, $a);
    });
}
function _daftar_hapus(string $berkas, int $id, string $sidik): ?array {
    return dengan_kunci($berkas, function () use ($berkas, $id, $sidik) {
        $a = array_values(baca_json($berkas));
        if (!isset($a[$id]) || sidik_baris($a[$id]) !== $sidik) return null;
        $baris = $a[$id];
        array_splice($a, $id, 1);
        return tulis_json($berkas, $a) ? $baris : null;
    });
}

/* ------------------------------------------------------------------
   Semester berjalan. SATU tempat acuan untuk seluruh situs: pilihan di
   form unggah, tab di halaman mata kuliah, dan labelnya. Tiap ganti
   semester cukup ubah dua nilai ini; sisanya ikut sendiri.
   SEM_INI  = semester berjalan (materi diunggah bertahap).
   SEM_LALU = semester sebelumnya (materinya sudah lengkap/statis).
   ------------------------------------------------------------------ */
const SEM_INI  = '125';
const SEM_LALU = '124';

function semester_pilihan(): array { return [SEM_INI, SEM_LALU]; }
function label_semester(string $kode): string {
    if ($kode === SEM_INI)  return 'Semester ini';
    if ($kode === SEM_LALU) return 'Semester lalu';
    return 'Semester ' . $kode;
}

/* Mata kuliah dasar: sembilan mata kuliah yang punya halaman statis lengkap. */
function mk_dasar(): array {
    return [
        'pengantar-manajemen'           => 'Pengantar Manajemen',
        'pengadaan-sdm-aparatur'        => 'Pengadaan SDM Aparatur',
        'kompensasi-perlindungan-sdm'   => 'Kompensasi dan Perlindungan SDM Aparatur',
        'pelatihan-dan-pengembangan'    => 'Pelatihan dan Pengembangan',
        'manajemen-kinerja'             => 'Manajemen Kinerja',
        'simulasi-bisnis'               => 'Simulasi Bisnis',
        'management-information-system' => 'Management Information System',
        'manajemen-kinerja-magister'    => 'Manajemen Kinerja (Magister)',
        'seminar-msdm-aparatur'         => 'Seminar MSDM Aparatur',
    ];
}

/* Mata kuliah tambahan yang dibuat admin (halamannya dinamis). */
function muat_matkul(): array { return baca_json(BERKAS_MATKUL); }

/* Nama tampil tiap mata kuliah: dasar + tambahan. Satu acuan seluruh situs. */
function mk_nama(): array {
    $out = mk_dasar();
    foreach (muat_matkul() as $m) {
        $slug = (string) ($m['slug'] ?? '');
        $nama = (string) ($m['nama'] ?? '');
        if ($slug !== '' && $nama !== '') $out[$slug] = $nama;
    }
    return $out;
}

/* Mata kuliah dasar punya halaman statis; tambahan dilayani mata-kuliah.php. */
function mk_statis(string $slug): bool { return array_key_exists($slug, mk_dasar()); }
function mk_url(string $slug): string {
    return mk_statis($slug) ? 'mata-kuliah/' . $slug . '.html' : 'mata-kuliah.php?mk=' . rawurlencode($slug);
}

function slug_mk(string $s): string {
    $t = strtolower(trim($s));
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return trim((string) $t, '-');
}
function tambah_matkul(string $nama): string {
    $slug = slug_mk($nama);
    return dengan_kunci(BERKAS_MATKUL, function () use ($slug, $nama) {
        if ($slug === '' || array_key_exists($slug, mk_nama())) return $slug;
        $d = muat_matkul();
        $d[] = ['slug' => $slug, 'nama' => $nama, 'dibuat' => date('Y-m-d')];
        tulis_json(BERKAS_MATKUL, array_values($d));
        return $slug;
    });
}
function hapus_matkul(string $slug): void {
    dengan_kunci(BERKAS_MATKUL, function () use ($slug) {
        tulis_json(BERKAS_MATKUL, array_values(array_filter(muat_matkul(), fn($m) => ($m['slug'] ?? '') !== $slug)));
    });
}

/* Buang tag HTML dari isian. strip_tags bawaan PHP memotong sisa kalimat
   sesudah tanda kurang, sehingga "signifikan (p<0,05)" hilang separuh. Di sini
   hanya tag yang utuh yang dibuang; sisanya tetap teks dan selalu ditulis
   lewat e() saat ditampilkan. */
function buang_tag(string $s): string {
    return (string) preg_replace('~<!--.*?-->|</?[a-z][a-z0-9]*(?:\s+[a-z-]+\s*=[^<>]*)?\s*/?>~is', '', $s);
}

/* ================= sesi ================= */

/* Sesi bertahan 8 jam tanpa kegiatan. Bawaan PHP hanya 24 menit, padahal
   dosen bisa membaca satu naskah lebih lama dari itu sebelum menyimpan
   keputusan. Berkas sesi disimpan sendiri supaya tidak ikut disapu oleh
   aturan server, di data/ yang tidak bisa dibuka lewat web. */
const UMUR_SESI = 28800;
const DIR_SESI  = __DIR__ . '/data/sesi';

function mulai_sesi(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('dara_sesi');
    ini_set('session.gc_maxlifetime', (string) UMUR_SESI);
    if ((is_dir(DIR_SESI) || @mkdir(DIR_SESI, 0700, true) || is_dir(DIR_SESI)) && is_writable(DIR_SESI)) {
        session_save_path(DIR_SESI);
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
    }
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* Sesi dicocokkan dengan data akun sekali per permintaan. Akun yang dihapus
   atau sandinya diganti langsung keluar dari semua perangkat, dan perubahan
   peran langsung berlaku tanpa menunggu masuk ulang. */
function cap_sandi(string $hash): string { return substr(hash('sha256', $hash), 0, 16); }
function pengguna_sekarang(): ?array {
    static $dicek = false;
    mulai_sesi();
    $s = $_SESSION['pengguna'] ?? null;
    if ($s === null || $dicek) return $s;
    $semua = muat_pengguna();
    if (!$semua) return null;              /* data akun tidak terbaca: jangan anggap masuk */
    foreach ($semua as $p) {
        if ($p['email'] !== ($s['email'] ?? '')) continue;
        $cap = cap_sandi((string) $p['sandi']);
        if (isset($s['cap']) && !hash_equals($cap, (string) $s['cap'])) break;
        $dicek = true;
        return $_SESSION['pengguna'] = ['email' => $p['email'], 'nama' => $p['nama'], 'peran' => $p['peran'],
            'wajib_ganti' => !empty($p['wajib_ganti']), 'cap' => $cap];
    }
    unset($_SESSION['pengguna']);
    return null;
}

function wajib_masuk(): array {
    $p = pengguna_sekarang();
    if ($p === null) {
        header('Location: /masuk.php');
        exit;
    }
    return $p;
}

function wajib_masuk_segar(): array {
    $p = wajib_masuk();
    if (!empty($p['wajib_ganti'])) {
        header('Location: /ganti-sandi.php');
        exit;
    }
    return $p;
}

function token_csrf(): string {
    mulai_sesi();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['csrf'];
}

function csrf_sah(): bool {
    mulai_sesi();
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
}

/* ================= sambungan database ================= */

/* PDO ke MySQL, atau null bila masih moda JSON. Migrasi ditandai lewat
   tabel meta, sehingga konfig yang sudah terpasang tetapi belum
   dimigrasi tidak membuat situs membaca database kosong. */
function db(): ?PDO {
    static $pdo = null, $dicoba = false;
    if ($dicoba) return $pdo;
    $dicoba = true;
    if (!is_file(BERKAS_KONFIG)) return null;
    $k = require BERKAS_KONFIG;
    try {
        $pdo = new PDO(
            'mysql:host=' . $k['host'] . ';dbname=' . $k['nama_db'] . ';charset=utf8mb4',
            $k['pengguna_db'], $k['sandi_db'],
            [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
             PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $ada = $pdo->query("SHOW TABLES LIKE 'meta'")->fetch();
        if (!$ada) { $pdo = null; return null; }
        $m = $pdo->query("SELECT nilai FROM meta WHERE kunci = 'migrasi'")->fetch();
        if (!$m || $m['nilai'] !== 'selesai') { $pdo = null; }
    } catch (Throwable $e) {
        $pdo = null;                       /* database bermasalah: moda JSON */
    }
    return $pdo;
}

/* ================= pengguna ================= */

function muat_pengguna(): array {
    if ($d = db()) {
        return $d->query('SELECT email, nama, peran, sandi, wajib_ganti, dibuat FROM pengguna ORDER BY id')->fetchAll();
    }
    return baca_json(BERKAS_PENGGUNA)['pengguna'] ?? [];
}

function tambah_pengguna(array $p): void {
    if ($d = db()) {
        $d->prepare('INSERT INTO pengguna (email, nama, peran, sandi, wajib_ganti, dibuat) VALUES (?,?,?,?,?,?)')
          ->execute([$p['email'], $p['nama'], $p['peran'], $p['sandi'],
                     (int) !empty($p['wajib_ganti']), $p['dibuat'] ?? date('Y-m-d')]);
        return;
    }
    dengan_kunci(BERKAS_PENGGUNA, function () use ($p) {
        $semua = muat_pengguna();
        $semua[] = $p;
        simpan_pengguna_json($semua);
    });
}

function perbarui_pengguna(string $email, array $ubah): void {
    if ($d = db()) {
        $set = []; $nilai = [];
        foreach (['sandi', 'peran', 'nama'] as $k) {
            if (array_key_exists($k, $ubah)) { $set[] = "$k = ?"; $nilai[] = $ubah[$k]; }
        }
        if (array_key_exists('wajib_ganti', $ubah)) {
            $set[] = 'wajib_ganti = ?'; $nilai[] = (int) $ubah['wajib_ganti'];
        }
        if (!$set) return;
        $nilai[] = $email;
        $d->prepare('UPDATE pengguna SET ' . implode(', ', $set) . ' WHERE email = ?')->execute($nilai);
        return;
    }
    dengan_kunci(BERKAS_PENGGUNA, function () use ($email, $ubah) {
        $semua = muat_pengguna();
        foreach ($semua as $i => $p) {
            if ($p['email'] === $email) { $semua[$i] = array_merge($p, $ubah); break; }
        }
        simpan_pengguna_json($semua);
    });
}

function hapus_pengguna(string $email): void {
    if ($d = db()) {
        $d->prepare('DELETE FROM pengguna WHERE email = ?')->execute([$email]);
        return;
    }
    dengan_kunci(BERKAS_PENGGUNA, function () use ($email) {
        simpan_pengguna_json(array_values(array_filter(muat_pengguna(),
            fn($p) => $p['email'] !== $email)));
    });
}

function simpan_pengguna_json(array $daftar): void {
    tulis_json(BERKAS_PENGGUNA, ['pengguna' => $daftar]);
}

/* Dipakai halaman setup pertama, saat belum ada satu pun akun. */
function ada_pengguna(): bool {
    if ($d = db()) {
        return (bool) $d->query('SELECT 1 FROM pengguna LIMIT 1')->fetch();
    }
    return is_file(BERKAS_PENGGUNA);
}

/* ================= rekap bimbingan ================= */

function muat_bimbingan(): ?array {
    if ($d = db()) {
        $m = $d->query('SELECT nama, kelompok, peran, tahap, keterangan FROM bimbingan ORDER BY id')->fetchAll();
        $t = $d->query("SELECT nilai FROM meta WHERE kunci = 'diperbarui'")->fetch();
        return ['diperbarui' => $t['nilai'] ?? '-', 'mahasiswa' => $m];
    }
    if (!is_file(BERKAS_BIMBINGAN)) return null;
    return json_decode((string) file_get_contents(BERKAS_BIMBINGAN), true);
}

function tambah_mahasiswa_bimbingan(array $m): void {
    if ($d = db()) {
        $d->prepare('INSERT INTO bimbingan (nama, kelompok, peran, tahap, keterangan) VALUES (?,?,?,?,?)')
          ->execute([$m['nama'], $m['kelompok'], $m['peran'], $m['tahap'], $m['keterangan']]);
        return;
    }
    $data = muat_bimbingan() ?? ['diperbarui' => date('Y-m-d'), 'mahasiswa' => []];
    $data['mahasiswa'][] = $m;
    tulis_json(BERKAS_BIMBINGAN, $data);
}

/* ================= antrean pendaftaran ================= */

/* Tiap baris pulang membawa id: nomor baris di database, atau indeks
   larik di moda JSON, supaya halaman tidak perlu tahu bedanya. */
function muat_antrean(): array {
    if ($d = db()) {
        return $d->query('SELECT id, nama, kelompok, kontak, waktu FROM pendaftaran ORDER BY id')->fetchAll();
    }
    if (!is_file(BERKAS_ANTREAN)) return [];
    $a = json_decode((string) file_get_contents(BERKAS_ANTREAN), true) ?: [];
    foreach ($a as $i => $x) $a[$i]['id'] = $i;
    return $a;
}

function tambah_antrean(array $a): void {
    if ($d = db()) {
        $d->prepare('INSERT INTO pendaftaran (nama, kelompok, kontak, waktu) VALUES (?,?,?,?)')
          ->execute([$a['nama'], $a['kelompok'], $a['kontak'], $a['waktu']]);
        return;
    }
    _daftar_tambah(BERKAS_ANTREAN, $a);
}

function ambil_antrean(int $id): ?array {
    if ($d = db()) {
        $s = $d->prepare('SELECT id, nama, kelompok, kontak, waktu FROM pendaftaran WHERE id = ?');
        $s->execute([$id]);
        $baris = $s->fetch() ?: null;
        if ($baris) $d->prepare('DELETE FROM pendaftaran WHERE id = ?')->execute([$id]);
        return $baris;
    }
    $antre = muat_antrean();
    return isset($antre[$id]) ? _daftar_hapus(BERKAS_ANTREAN, $id, sidik_baris($antre[$id])) : null;
}

/* ================= materi unggahan ================= */

/* Manifes materi kuliah yang diunggah dosen lewat panel admin. Selalu
   berkas JSON: ini hanya daftar rujukan, sedangkan PDF-nya tersimpan di
   folder unggahan yang bisa diakses web. Tiap baris pulang membawa id
   berupa indeks larik, supaya penghapusan bisa menunjuk baris tertentu. */
function muat_materi(): array { return _daftar_muat(BERKAS_MATERI); }

function tambah_materi(array $m): void { _daftar_tambah(BERKAS_MATERI, $m); }

/* Sunting keterangan materi tanpa menyentuh berkasnya. Hanya field yang
   memang boleh diubah yang diterima, supaya nama berkas dan ukurannya
   tidak bisa ikut tergeser lewat formulir. */
function ubah_materi(int $id, string $sidik, array $ubah): bool {
    return dengan_kunci(BERKAS_MATERI, function () use ($id, $sidik, $ubah) {
        $a = array_values(baca_json(BERKAS_MATERI));
        if (!isset($a[$id]) || sidik_baris($a[$id]) !== $sidik) return false;
        foreach (['judul', 'deskripsi', 'semester', 'pertemuan'] as $k) {
            if (array_key_exists($k, $ubah)) $a[$id][$k] = $ubah[$k];
        }
        return tulis_json(BERKAS_MATERI, $a);
    });
}

function hapus_materi(int $id, string $sidik): ?array { return _daftar_hapus(BERKAS_MATERI, $id, $sidik); }

/* ================= bedah paper terbit ================= */

/* Manifes paper Dara yang sudah terbit, ditambah lewat panel admin
   setiap ada publikasi baru. Sama seperti materi: berkas JSON sebagai
   daftar, sampul (opsional) tersimpan di folder unggahan. Tiap baris
   pulang membawa id berupa indeks larik. */
function muat_paper(): array { return _daftar_muat(BERKAS_PAPER); }

function tambah_paper(array $p): void { _daftar_tambah(BERKAS_PAPER, $p); }

function hapus_paper(int $id, string $sidik): ?array { return _daftar_hapus(BERKAS_PAPER, $id, $sidik); }

/* ================= buku terbit ================= */

/* Manifes buku Dara yang sudah terbit, ditambah lewat panel admin.
   Sama pola dengan paper: berkas JSON, sampul opsional di folder unggahan. */
function muat_buku(): array { return _daftar_muat(BERKAS_BUKU); }

function tambah_buku(array $b): void { _daftar_tambah(BERKAS_BUKU, $b); }

function hapus_buku(int $id, string $sidik): ?array { return _daftar_hapus(BERKAS_BUKU, $id, $sidik); }

/* ================= galeri kegiatan ================= */

/* Manifes kegiatan: judul, tanggal, tempat, narasi, dan daftar foto.
   Foto disimpan di unggahan/galeri/<slug>/ (di luar Git, ikut cadangan).
   Urutan tampil: tanggal kegiatan terbaru lebih dulu. */
function muat_galeri(): array {
    if (!is_file(BERKAS_GALERI)) return [];
    $a = json_decode((string) file_get_contents(BERKAS_GALERI), true);
    if (!is_array($a)) return [];
    usort($a, fn($x, $y) => strcmp((string) ($y['tanggal'] ?? ''), (string) ($x['tanggal'] ?? '')));
    return $a;
}

function galeri_satu(string $slug): ?array {
    foreach (muat_galeri() as $k) if (($k['slug'] ?? '') === $slug) return $k;
    return null;
}

/* Ubah manifes dengan kunci berkas, supaya unggahan foto beruntun
   (satu permintaan per foto) tidak saling menimpa. $fn menerima daftar
   dan mengembalikan daftar baru. */
function ubah_galeri(callable $fn): array {
    return dengan_kunci(BERKAS_GALERI, function () use ($fn) {
        $a = array_values($fn(baca_json(BERKAS_GALERI)));
        tulis_json(BERKAS_GALERI, $a, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $a;
    });
}

/* Foto unggahan diubah ke WebP dalam dua ukuran: besar (sisi panjang
   maks. 1600 px) untuk tampilan penuh dan kecil (maks. 560 px) untuk
   kisi. Orientasi EXIF dari kamera HP diluruskan bila fungsinya ada.
   Mengembalikan [besar, kecil] atau null bila gagal. */
function galeri_olah_foto(string $src, string $mime, string $dir): ?array {
    if (!function_exists('imagewebp')) return null;
    $img = null;
    if ($mime === 'image/jpeg' && function_exists('imagecreatefromjpeg')) $img = @imagecreatefromjpeg($src);
    elseif ($mime === 'image/png' && function_exists('imagecreatefrompng')) $img = @imagecreatefrompng($src);
    elseif ($mime === 'image/webp' && function_exists('imagecreatefromwebp')) $img = @imagecreatefromwebp($src);
    if (!$img) return null;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $ex = @exif_read_data($src);
        $o = (int) ($ex['Orientation'] ?? 1);
        $putar = [3 => 180, 6 => -90, 8 => 90][$o] ?? 0;
        if ($putar) { $r = imagerotate($img, $putar, 0); if ($r) { imagedestroy($img); $img = $r; } }
    }
    $dasar = bin2hex(random_bytes(6));
    $hasil = [];
    foreach (['' => 1600, 'k-' => 560] as $awal => $maks) {
        $w = imagesx($img); $h = imagesy($img);
        $skala = min(1, $maks / max($w, $h));
        $nw = max(1, (int) round($w * $skala)); $nh = max(1, (int) round($h * $skala));
        $kanvas = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($kanvas, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        $nama = $awal . $dasar . '.webp';
        $ok = @imagewebp($kanvas, $dir . '/' . $nama, $awal ? 74 : 80);
        imagedestroy($kanvas);
        if (!$ok) { imagedestroy($img); return null; }
        @chmod($dir . '/' . $nama, 0644);
        $hasil[] = $nama;
        if (!$awal) { $hasil[] = $nw; $hasil[] = $nh; }
    }
    imagedestroy($img);
    return ['f' => $hasil[0], 'w' => $hasil[1], 'h' => $hasil[2], 'k' => $hasil[3]];
}

/* ================= statistik (baca, unduh, kunjungan) ================= */

/* Penghitung sederhana berbasis JSON. Kunci berupa string, misalnya
   "unduh:pengantar-manajemen/berkas.pdf", "buka:paper:3", atau
   "lihat:/panduan-jurnal.html". Baca-tulis-ulang seluruh berkas; pada
   skala portal ini itu cukup. Kunci baru dibatasi 5000 supaya berkasnya tidak bisa
   dibuat membengkak lewat kiriman alamat karangan. */
function baca_statistik(): array { return baca_json(BERKAS_STATISTIK); }

function catat_statistik(string $kunci): int {
    $kunci = substr($kunci, 0, 200);
    return dengan_kunci(BERKAS_STATISTIK, function () use ($kunci) {
        $s = baca_statistik();
        if (!isset($s[$kunci]) && count($s) >= 5000) return 0;
        $s[$kunci] = (int) ($s[$kunci] ?? 0) + 1;
        tulis_json(BERKAS_STATISTIK, $s, JSON_UNESCAPED_UNICODE);
        return $s[$kunci];
    });
}

/* Catatan pertanyaan fitur Tanya situs, digabung per teks pertanyaan.
   Tanpa IP, tanpa cookie, tanpa jam: hanya teks, jumlah, hasil pencocokan
   terakhir (niat, halaman, kosong), dan tanggal pertama/terakhir ditanya.
   Paling banyak 1500 entri; yang paling lama tidak ditanya dibuang. */
function muat_tanya(): array { return baca_json(BERKAS_TANYA); }
function catat_tanya(string $q, string $h): void {
    $q = trim(preg_replace('/\s+/u', ' ', buang_tag($q)));
    if (mb_strlen($q) < 3 || mb_strlen($q) > 200 || preg_match('#https?://|www\.#i', $q)) return;
    if (!in_array($h, ['niat', 'halaman', 'kosong'], true)) return;
    $kunci = mb_strtolower($q);
    dengan_kunci(BERKAS_TANYA, function () use ($kunci, $q, $h) {
        $d = muat_tanya();
        $hari = date('Y-m-d');
        $e = $d[$kunci] ?? ['t' => $q, 'n' => 0, 'a' => $hari];
        $e['n'] = (int) $e['n'] + 1; $e['h'] = $h; $e['z'] = $hari;
        $d[$kunci] = $e;
        if (count($d) > 1500) { uasort($d, fn($x, $y) => strcmp((string) $y['z'], (string) $x['z'])); $d = array_slice($d, 0, 1500, true); }
        tulis_json(BERKAS_TANYA, $d, JSON_UNESCAPED_UNICODE);
    });
}
function hapus_catatan_tanya(): void { if (is_file(BERKAS_TANYA)) @unlink(BERKAS_TANYA); }

function nilai_statistik(string $kunci): int {
    return (int) (baca_statistik()[$kunci] ?? 0);
}

/* Ubah angka jadi bentuk ringkas: 1200 -> "1,2rb". */
function angka_ringkas(int $n): string {
    if ($n >= 1000000) return rtrim(rtrim(number_format($n / 1000000, 1, ',', ''), '0'), ',') . 'jt';
    if ($n >= 1000)    return rtrim(rtrim(number_format($n / 1000, 1, ',', ''), '0'), ',') . 'rb';
    return (string) $n;
}

/* ================= tanya jawab (komentar) ================= */

/* Komentar disimpan di satu berkas JSON dengan nomor naik yang stabil,
   supaya setujui/hapus/balas menunjuk komentar yang tepat meski daftar
   berubah. Semua komentar berstatus pending sampai admin menyetujui, jadi
   tidak ada yang tampil ke publik tanpa ditinjau. */
function _komentar_raw(): array {
    $d = baca_json(BERKAS_KOMENTAR);
    return ['berikutnya' => (int) ($d['berikutnya'] ?? 1), 'daftar' => $d['daftar'] ?? []];
}
/* Ubah dokumen komentar di dalam kunci: $fn menerima dan mengembalikan dokumen. */
function _komentar_ubah(callable $fn): void {
    dengan_kunci(BERKAS_KOMENTAR, function () use ($fn) { tulis_json(BERKAS_KOMENTAR, $fn(_komentar_raw())); });
}
function tambah_komentar(string $hal, string $nama, string $isi): void {
    _komentar_ubah(function ($d) use ($hal, $nama, $isi) {
        $no = (int) $d['berikutnya'];
        $d['berikutnya'] = $no + 1;
        $d['daftar'][] = [
            'no' => $no, 'hal' => $hal, 'nama' => $nama, 'isi' => $isi,
            'waktu' => date('Y-m-d H:i'), 'status' => 'pending', 'balasan' => '',
        ];
        return $d;
    });
}
function komentar_disetujui(string $hal): array {
    return array_values(array_filter(_komentar_raw()['daftar'],
        fn($k) => ($k['hal'] ?? '') === $hal && ($k['status'] ?? '') === 'setuju'));
}
function komentar_semua(): array { return _komentar_raw()['daftar']; }
function _komentar_set(int $no, array $isi): void {
    _komentar_ubah(function ($d) use ($no, $isi) {
        foreach ($d['daftar'] as $i => $k) if ((int) $k['no'] === $no) $d['daftar'][$i] = array_merge($k, $isi);
        return $d;
    });
}
function setujui_komentar(int $no): void { _komentar_set($no, ['status' => 'setuju']); }
function balas_komentar(int $no, string $teks): void { _komentar_set($no, ['balasan' => $teks, 'status' => 'setuju']); }
function hapus_komentar(int $no): void {
    _komentar_ubah(function ($d) use ($no) {
        $d['daftar'] = array_values(array_filter($d['daftar'], fn($k) => (int) $k['no'] !== $no));
        return $d;
    });
}

/* ================= pembatas percobaan ================= */

/* Tetap berkas: umurnya 15 menit dan hilang pun tidak ada ruginya. */
function boleh_mencoba(string $kunci, int $maks = 5): bool {
    $riwayat = array_filter(baca_json(BERKAS_GAGAL)[$kunci] ?? [], fn($t) => $t > time() - 900);
    return count($riwayat) < $maks;
}

function catat_gagal(string $kunci): void {
    dengan_kunci(BERKAS_GAGAL, function () use ($kunci) {
        $data = baca_json(BERKAS_GAGAL);
        foreach ($data as $k => $riwayat) {
            $data[$k] = array_values(array_filter($riwayat, fn($t) => $t > time() - 900));
            if (!$data[$k]) unset($data[$k]);
        }
        $data[$kunci][] = time();
        tulis_json(BERKAS_GAGAL, $data);
    });
}

/* Kode akses acak untuk akun baru dan reset sandi. Huruf yang mudah
   tertukar (l, 1, o, 0, i) sengaja tidak digunakan karena kode ini akan
   dibacakan dan diketik ulang orang. */
function kode_akses(int $n = 10): string {
    $a = 'abcdefghjkmnpqrstuvwxyz23456789';
    $s = '';
    for ($i = 0; $i < $n; $i++) $s .= $a[random_int(0, strlen($a) - 1)];
    return $s;
}

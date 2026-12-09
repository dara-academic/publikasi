<?php
/* ------------------------------------------------------------------
   Panel galeri kegiatan. Hanya admin.

   Satu kegiatan = judul, tanggal, tempat (opsional), narasi, dan
   sejumlah foto. Alurnya dua langkah: buat kegiatan dulu (teks), lalu
   unggah fotonya di halaman ubah. Foto dikecilkan di peramban sebelum
   dikirim dan dikirim satu per satu, supaya batas unggah hosting
   (maks. 5 berkas per kiriman) tidak jadi kendala; tanpa JavaScript,
   formulir biasa tetap bekerja untuk 5 foto sekali kirim.

   Keamanan: hanya admin, CSRF wajib, foto dicek MIME, diubah ulang ke
   WebP (berkas asli tidak disimpan), nama berkas acak.
   ------------------------------------------------------------------ */
require __DIR__ . '/sesi.php';
$pengguna = wajib_masuk_segar();
if ($pengguna['peran'] !== 'admin') {
    header('Location: /bimbingan/rekap.php');
    exit;
}

const MAKS_FOTO_BERKAS = 15728640; /* 15 MB per foto */
const MAKS_FOTO_KEGIATAN = 40;
const MIME_FOTO = ['image/jpeg', 'image/png', 'image/webp'];

function ee($s): string { return htmlspecialchars((string) $s, ENT_QUOTES); }
function rapikan(string $s, int $maks): string {
    $s = trim(preg_replace('/[ \t]+/', ' ', strip_tags($s)));
    return mb_substr($s, 0, $maks);
}
function slugkan(string $s): string {
    $t = strtolower(trim($s));
    $t = preg_replace('/[^a-z0-9]+/', '-', $t);
    return substr(trim((string) $t, '-'), 0, 60);
}
function slug_sah(string $s): bool { return (bool) preg_match('/^[a-z0-9-]{1,80}$/', $s); }
function narasi_bersih(string $s): string {
    $s = str_replace(["\r\n", "\r"], "\n", strip_tags($s));
    $s = preg_replace("/\n{3,}/", "\n\n", $s);
    return mb_substr(trim($s), 0, 4000);
}
function kembali(string $pesan, string $slug = ''): void {
    $_SESSION['pesan_galeri'] = $pesan;
    header('Location: /admin-galeri.php' . ($slug !== '' ? '?ubah=' . rawurlencode($slug) . '#foto' : ''));
    exit;
}

/* Simpan satu berkas foto dari $_FILES ke folder kegiatan. Mengembalikan
   pesan galat, atau '' bila berhasil. */
function simpan_foto(array $f, string $slug): string {
    if (($f['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) return '';
    if (($f['error'] ?? 0) !== UPLOAD_ERR_OK) return 'Satu foto gagal terunggah.';
    if (($f['size'] ?? 0) > MAKS_FOTO_BERKAS) return 'Ukuran foto maksimal 15 MB.';
    if (!is_uploaded_file($f['tmp_name'])) return 'Berkas tidak sah.';
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
    if (!in_array($mime, MIME_FOTO, true)) return 'Foto harus JPG, PNG, atau WEBP.';
    $k = galeri_satu($slug);
    if (!$k) return 'Kegiatan tidak ditemukan.';
    if (count($k['foto'] ?? []) >= MAKS_FOTO_KEGIATAN) return 'Satu kegiatan maksimal ' . MAKS_FOTO_KEGIATAN . ' foto.';
    $dir = DIR_GALERI . '/' . $slug;
    if (!is_dir($dir)) @mkdir($dir, 0755, true);
    if (!is_dir($dir) || !is_writable($dir)) return 'Folder unggahan belum bisa ditulis.';
    $hasil = galeri_olah_foto($f['tmp_name'], $mime, $dir);
    if (!$hasil) return 'Foto tidak bisa diolah di server (GD/WebP tidak tersedia atau berkas rusak).';
    $hasil['ket'] = '';
    ubah_galeri(function ($a) use ($slug, $hasil) {
        foreach ($a as $i => $x) if (($x['slug'] ?? '') === $slug) $a[$i]['foto'][] = $hasil;
        return $a;
    });
    return '';
}

$pesan = $_SESSION['pesan_galeri'] ?? '';
unset($_SESSION['pesan_galeri']);
$galat = '';
$ajax  = ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = (string) ($_POST['aksi'] ?? '');
    $slug = (string) ($_POST['slug'] ?? '');
    if (!csrf_sah()) {
        if ($ajax) { header('Content-Type: application/json'); echo json_encode(['ok' => false, 'galat' => 'Sesi kedaluwarsa, muat ulang halaman.']); exit; }
        $galat = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } elseif ($aksi === 'tambah') {
        $judul   = rapikan((string) ($_POST['judul'] ?? ''), 160);
        $tanggal = (string) ($_POST['tanggal'] ?? '');
        $tempat  = rapikan((string) ($_POST['tempat'] ?? ''), 160);
        $narasi  = narasi_bersih((string) ($_POST['narasi'] ?? ''));
        if ($judul === '') {
            $galat = 'Judul kegiatan wajib diisi.';
        } elseif (!preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/', $tanggal)) {
            $galat = 'Tanggal kegiatan tidak sah.';
        } else {
            $dasar = (slugkan($judul) ?: 'kegiatan') . '-' . str_replace('-', '', substr($tanggal, 0, 7));
            $slug = $dasar;
            $ada = array_column(muat_galeri(), 'slug');
            for ($n = 2; in_array($slug, $ada, true); $n++) $slug = $dasar . '-' . $n;
            ubah_galeri(function ($a) use ($slug, $judul, $tanggal, $tempat, $narasi, $pengguna) {
                $a[] = ['slug' => $slug, 'judul' => $judul, 'tanggal' => $tanggal, 'tempat' => $tempat,
                        'narasi' => $narasi, 'foto' => [], 'sampul' => 0,
                        'dibuat' => date('Y-m-d H:i'), 'oleh' => $pengguna['nama']];
                return $a;
            });
            kembali('Kegiatan "' . $judul . '" dibuat. Sekarang unggah fotonya.', $slug);
        }
    } elseif (!slug_sah($slug) || !galeri_satu($slug)) {
        $galat = 'Kegiatan tidak ditemukan.';
    } elseif ($aksi === 'ubah') {
        $judul   = rapikan((string) ($_POST['judul'] ?? ''), 160);
        $tanggal = (string) ($_POST['tanggal'] ?? '');
        if ($judul === '' || !preg_match('/^(19|20)\d{2}-\d{2}-\d{2}$/', $tanggal)) {
            $galat = 'Judul dan tanggal wajib diisi dengan benar.';
        } else {
            $tempat = rapikan((string) ($_POST['tempat'] ?? ''), 160);
            $narasi = narasi_bersih((string) ($_POST['narasi'] ?? ''));
            ubah_galeri(function ($a) use ($slug, $judul, $tanggal, $tempat, $narasi) {
                foreach ($a as $i => $x) if (($x['slug'] ?? '') === $slug) {
                    $a[$i] = array_merge($x, ['judul' => $judul, 'tanggal' => $tanggal, 'tempat' => $tempat, 'narasi' => $narasi]);
                }
                return $a;
            });
            kembali('Teks kegiatan disimpan.', $slug);
        }
    } elseif ($aksi === 'foto') {
        $f = $_FILES['foto'] ?? null;
        $pesan_galat = [];
        $jml = 0;
        if ($f && is_array($f['name'] ?? null)) {
            foreach ($f['name'] as $i => $_) {
                $satu = ['name' => $f['name'][$i], 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
                if ($satu['error'] === UPLOAD_ERR_NO_FILE) continue;
                $g = simpan_foto($satu, $slug);
                if ($g === '') $jml++; else $pesan_galat[] = $g;
            }
        } elseif ($f) {
            $g = simpan_foto($f, $slug);
            if ($g === '') $jml++; else $pesan_galat[] = $g;
        }
        if ($ajax) {
            header('Content-Type: application/json');
            echo json_encode(['ok' => $jml > 0, 'galat' => implode(' ', array_unique($pesan_galat))]);
            exit;
        }
        kembali($jml . ' foto ditambahkan.' . ($pesan_galat ? ' ' . implode(' ', array_unique($pesan_galat)) : ''), $slug);
    } elseif ($aksi === 'atur-foto') {
        $ket    = (array) ($_POST['ket'] ?? []);
        $hapus  = array_map('strval', (array) ($_POST['hapus'] ?? []));
        $sampul = (string) ($_POST['sampul'] ?? '');
        $dibuang = [];
        ubah_galeri(function ($a) use ($slug, $ket, $hapus, $sampul, &$dibuang) {
            foreach ($a as $i => $x) {
                if (($x['slug'] ?? '') !== $slug) continue;
                $baru = [];
                $idx_sampul = 0;
                foreach ($x['foto'] ?? [] as $foto) {
                    $kunci = (string) $foto['f'];
                    if (in_array($kunci, $hapus, true)) { $dibuang[] = $foto; continue; }
                    $foto['ket'] = rapikan((string) ($ket[$kunci] ?? $foto['ket'] ?? ''), 200);
                    if ($kunci === $sampul) $idx_sampul = count($baru);
                    $baru[] = $foto;
                }
                $a[$i]['foto'] = $baru;
                $a[$i]['sampul'] = $idx_sampul;
            }
            return $a;
        });
        foreach ($dibuang as $foto) {
            foreach ([$foto['f'] ?? '', $foto['k'] ?? ''] as $b) {
                $p = DIR_GALERI . '/' . $slug . '/' . basename((string) $b);
                if ($b !== '' && is_file($p)) @unlink($p);
            }
        }
        kembali('Foto diperbarui' . ($dibuang ? ', ' . count($dibuang) . ' foto dihapus.' : '.'), $slug);
    } elseif ($aksi === 'hapus') {
        ubah_galeri(fn($a) => array_filter($a, fn($x) => ($x['slug'] ?? '') !== $slug));
        $dir = DIR_GALERI . '/' . $slug;
        if (is_dir($dir)) {
            foreach (glob($dir . '/*') ?: [] as $p) if (is_file($p)) @unlink($p);
            @rmdir($dir);
        }
        kembali('Kegiatan dihapus beserta fotonya.');
    }
}

$csrf   = ee(token_csrf());
$semua  = muat_galeri();
$ubah   = isset($_GET['ubah']) && slug_sah((string) $_GET['ubah']) ? galeri_satu((string) $_GET['ubah']) : null;
$jml    = count($semua);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<script>(function(){try{if(localStorage.getItem('tema')==='dark')document.documentElement.setAttribute('data-theme','dark');}catch(e){}})();</script>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="robots" content="noindex, nofollow">
<title>Kelola Galeri Kegiatan, Portal Dr. Despinur Dara</title>
<link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
<link rel="apple-touch-icon" href="/assets/apple-touch-icon.png">
<link rel="manifest" href="/site.webmanifest">
<link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
<link rel="stylesheet" href="assets/galeri.css?v=<?= filemtime(__DIR__ . '/assets/galeri.css') ?>">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@600;700;800&family=Figtree:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body class="ak" data-grup="profil">
<header class="ak-bar">
  <div class="ak-bar-isi">
    <a class="ak-nama" href="index.html"><svg class="ak-logo" viewBox="0 0 100 100" aria-hidden="true"><g transform="translate(0 6)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g><g transform="translate(100 0) scale(-1 1)"><g transform="translate(10 8) scale(.8)"><path d="M47 50 C33 46 17 36 3 16 C22 17 38 26 47 38 Z" fill="#FFFFFF"/><path d="M47 62 C34 58 20 50 8 34 C25 33 39 40 47 50 Z" fill="#3FB5BC"/><path d="M47 74 C36 71 25 65 15 52 C29 49 40 55 47 62 Z" fill="#9ADAD7"/></g></g><path d="M50 28 C55 38 54 54 50 74 C46 54 45 38 50 28 Z" fill="#FFFFFF"/><circle cx="50" cy="25" r="5.2" fill="#FFFFFF"/><path d="M54.6 24 L61 26 L54.8 28.2 Z" fill="#E08A6B"/></g></svg><span>Belajar Bersama Dara</span></a>
    <span class="rekap-siapa"><b><?= ee($pengguna['nama']) ?></b>
      &middot; <a href="admin.php">Panel admin</a>
      &middot; <a href="galeri.php">Lihat publik</a>
      &middot; <a href="keluar.php">Keluar</a></span>
  </div>
</header>

<div class="admin-band">
  <div class="admin-band-isi">
    <p class="admin-lencana">Panel admin</p>
    <h1><?= $ubah ? 'Ubah kegiatan' : 'Galeri kegiatan' ?></h1>
    <p class="admin-band-lead"><?php if ($ubah): ?>Atur teks dan foto untuk <b><?= ee($ubah['judul']) ?></b>.
      Perubahan langsung tampil di <a href="galeri.php?k=<?= ee($ubah['slug']) ?>">halaman kegiatan</a>.
    <?php else: ?>Dokumentasi mengajar, seminar, workshop, dan sidang. Saat ini ada <?= $jml ?> kegiatan.<?php endif; ?></p>
  </div>
</div>

<nav class="admin-menu" aria-label="Menu panel admin">
  <a href="admin.php">&larr; Panel admin</a>
  <a href="admin-bimbingan.php">Bimbingan</a>
  <a href="akun.php">Akun</a>
  <a href="admin-materi.php">Materi kuliah</a>
  <a href="admin-bedah.php">Bedah paper</a>
  <a href="admin-buku.php">Buku</a>
  <a href="admin-galeri.php" class="active">Galeri</a>
  <a href="admin-statistik.php">Statistik</a>
  <a href="admin-komentar.php">Tanya jawab</a>
  <a href="admin-cadangan.php">Cadangan</a>
</nav>

<main class="ak-utama admin-utama" id="konten">

  <?php if ($pesan): ?>
    <p class="admin-pesan" role="status"><?= ee($pesan) ?></p>
  <?php endif; ?>
  <?php if ($galat): ?>
    <p class="masuk-galat" role="alert"><?= ee($galat) ?></p>
  <?php endif; ?>

<?php if ($ubah): $foto = $ubah['foto'] ?? []; $sampul = (int) ($ubah['sampul'] ?? 0); ?>

  <section class="admin-kartu" id="foto">
    <h2>Foto kegiatan <span class="gl-hitung"><?= count($foto) ?>/<?= MAKS_FOTO_KEGIATAN ?></span></h2>
    <form method="post" action="admin-galeri.php" enctype="multipart/form-data" class="gl-unggah" data-gl-unggah>
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="aksi" value="foto">
      <input type="hidden" name="slug" value="<?= ee($ubah['slug']) ?>">
      <label class="gl-jatuh" for="foto-baru">
        <b>Pilih foto</b>
        <span>JPG, PNG, atau WEBP. Boleh banyak sekaligus; foto dikecilkan otomatis sebelum dikirim.</span>
        <input id="foto-baru" name="foto[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
      </label>
      <button class="masuk-tombol" type="submit" data-gl-kirim>Unggah foto</button>
      <ol class="gl-antre" data-gl-antre aria-live="polite"></ol>
    </form>

    <?php if (!$foto): ?>
      <p class="admin-kosong">Belum ada foto. Kegiatan tanpa foto tidak tampil di halaman publik.</p>
    <?php else: ?>
      <form method="post" action="admin-galeri.php" class="gl-atur">
        <input type="hidden" name="csrf" value="<?= $csrf ?>">
        <input type="hidden" name="aksi" value="atur-foto">
        <input type="hidden" name="slug" value="<?= ee($ubah['slug']) ?>">
        <ul class="gl-kelola">
          <?php foreach ($foto as $i => $ft): $k = ee($ft['f']); ?>
            <li>
              <img src="unggahan/galeri/<?= ee($ubah['slug']) ?>/<?= ee($ft['k']) ?>" alt="" loading="lazy" decoding="async">
              <input class="masuk-input" name="ket[<?= $k ?>]" type="text" maxlength="200" value="<?= ee($ft['ket'] ?? '') ?>" placeholder="Keterangan foto (opsional)" aria-label="Keterangan foto <?= $i + 1 ?>">
              <span class="gl-pilih">
                <label><input type="radio" name="sampul" value="<?= $k ?>"<?= $i === $sampul ? ' checked' : '' ?>> Sampul</label>
                <label class="gl-buang"><input type="checkbox" name="hapus[]" value="<?= $k ?>"> Hapus</label>
              </span>
            </li>
          <?php endforeach; ?>
        </ul>
        <button class="masuk-tombol" type="submit">Simpan perubahan foto</button>
      </form>
    <?php endif; ?>
  </section>

  <section class="admin-kartu">
    <h2>Teks kegiatan</h2>
    <form method="post" action="admin-galeri.php" class="materi-form">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="aksi" value="ubah">
      <input type="hidden" name="slug" value="<?= ee($ubah['slug']) ?>">
      <label class="masuk-label" for="judul">Judul kegiatan</label>
      <input class="masuk-input" id="judul" name="judul" type="text" maxlength="160" value="<?= ee($ubah['judul']) ?>" required>
      <div class="materi-form-baris gl-baris">
        <div>
          <label class="masuk-label" for="tanggal">Tanggal</label>
          <input class="masuk-input" id="tanggal" name="tanggal" type="date" value="<?= ee($ubah['tanggal']) ?>" required>
        </div>
        <div>
          <label class="masuk-label" for="tempat">Tempat (opsional)</label>
          <input class="masuk-input" id="tempat" name="tempat" type="text" maxlength="160" value="<?= ee($ubah['tempat']) ?>">
        </div>
      </div>
      <label class="masuk-label" for="narasi">Narasi kegiatan</label>
      <textarea class="masuk-input" id="narasi" name="narasi" rows="8" maxlength="4000"><?= ee($ubah['narasi']) ?></textarea>
      <button class="masuk-tombol" type="submit">Simpan teks</button>
    </form>
  </section>

  <section class="admin-kartu gl-bahaya">
    <h2>Hapus kegiatan</h2>
    <form method="post" action="admin-galeri.php" onsubmit="return confirm('Hapus kegiatan ini beserta semua fotonya? Tidak bisa dibatalkan.');">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="aksi" value="hapus">
      <input type="hidden" name="slug" value="<?= ee($ubah['slug']) ?>">
      <p class="admin-kosong">Kegiatan dan <?= count($foto) ?> fotonya dihapus permanen dari server.</p>
      <button class="materi-hapus" type="submit">Hapus kegiatan</button>
    </form>
  </section>

  <p class="admin-pulang"><a href="admin-galeri.php">&larr; Semua kegiatan</a></p>

<?php else: ?>

  <section class="admin-kartu">
    <h2>Tambah kegiatan</h2>
    <form method="post" action="admin-galeri.php" class="materi-form">
      <input type="hidden" name="csrf" value="<?= $csrf ?>">
      <input type="hidden" name="aksi" value="tambah">
      <label class="masuk-label" for="judul">Judul kegiatan</label>
      <input class="masuk-input" id="judul" name="judul" type="text" maxlength="160" required
             placeholder="Misalnya: Workshop penulisan artikel Scopus di FEB UNJ">
      <div class="materi-form-baris gl-baris">
        <div>
          <label class="masuk-label" for="tanggal">Tanggal</label>
          <input class="masuk-input" id="tanggal" name="tanggal" type="date" value="<?= date('Y-m-d') ?>" required>
        </div>
        <div>
          <label class="masuk-label" for="tempat">Tempat (opsional)</label>
          <input class="masuk-input" id="tempat" name="tempat" type="text" maxlength="160" placeholder="Misalnya: Aula FEB UNJ, Jakarta">
        </div>
      </div>
      <label class="masuk-label" for="narasi">Narasi kegiatan</label>
      <textarea class="masuk-input" id="narasi" name="narasi" rows="6" maxlength="4000"
                placeholder="Apa kegiatannya, siapa pesertanya, apa hasilnya. Pisahkan paragraf dengan baris kosong."></textarea>
      <button class="masuk-tombol" type="submit">Buat kegiatan, lalu unggah foto</button>
    </form>
  </section>

  <section class="admin-kartu">
    <h2>Kegiatan terdaftar</h2>
    <?php if ($jml === 0): ?>
      <p class="admin-kosong">Belum ada kegiatan.</p>
    <?php else: ?>
      <ul class="materi-kelola">
        <?php foreach ($semua as $g): $nf = count($g['foto'] ?? []); ?>
          <li>
            <div class="materi-kelola-teks">
              <b><?= ee($g['judul']) ?></b>
              <span class="materi-kelola-meta"><?= ee($g['tanggal']) ?><?= $g['tempat'] ? ' &middot; ' . ee($g['tempat']) : '' ?>
                &middot; <?= $nf ?> foto<?= $nf === 0 ? ' (belum tampil publik)' : '' ?></span>
            </div>
            <a class="gl-ubah" href="admin-galeri.php?ubah=<?= ee($g['slug']) ?>">Ubah</a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <p class="admin-pulang"><a href="admin.php">&larr; Kembali ke panel admin</a></p>

<?php endif; ?>
</main>
<script src="assets/galeri-admin.js?v=<?= filemtime(__DIR__ . '/assets/galeri-admin.js') ?>" defer></script>
</body>
</html>

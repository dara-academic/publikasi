<?php
/* ------------------------------------------------------------------
   Pengirim surel pemberitahuan lewat SMTP.

   Pengaturannya diisi admin di admin-surel.php dan disimpan di
   data/surel.json, tertutup dari web, di luar Git, dan tidak ikut berkas
   cadangan. Selama belum diaktifkan, tidak ada surel yang dikirim dan alur
   bimbingan tetap berjalan. Gagal kirim hanya dicatat, tidak pernah
   menggagalkan penyimpanan data.
   ------------------------------------------------------------------ */
require_once __DIR__ . '/sesi.php';

const BERKAS_SUREL     = __DIR__ . '/data/surel.json';
const BERKAS_SUREL_LOG = __DIR__ . '/data/surel-log.json';
const SUREL_MAKS_HARI  = 90;      /* di bawah batas 100 per hari */
const SUREL_MAKS_DAFTAR = 20;     /* jatah surel pendaftar baru, supaya formulir publik tidak menghabiskan kuota */

function konfig_surel(): array { return baca_json(BERKAS_SUREL); }
function surel_aktif(): bool {
    $k = konfig_surel();
    return !empty($k['aktif']) && ($k['host'] ?? '') !== '' && ($k['pengguna'] ?? '') !== '' && ($k['sandi'] ?? '') !== '';
}
function simpan_konfig_surel(array $k): bool {
    $ok = tulis_json(BERKAS_SUREL, $k);
    @chmod(BERKAS_SUREL, 0600);
    return $ok;
}
function muat_log_surel(): array { return baca_json(BERKAS_SUREL_LOG); }
function _catat_surel(string $jenis, string $ke, string $perihal, string $hasil): void {
    dengan_kunci(BERKAS_SUREL_LOG, function () use ($jenis, $ke, $perihal, $hasil) {
        $a = baca_json(BERKAS_SUREL_LOG);
        $a[] = ['waktu' => date('Y-m-d H:i'), 'jenis' => $jenis, 'ke' => $ke, 'perihal' => $perihal, 'hasil' => $hasil];
        tulis_json(BERKAS_SUREL_LOG, array_slice($a, -300));
    });
}

/* Surel dikirim sesudah halaman selesai dilayani, supaya pengguna tidak
   menunggu server surel. */
function antre_surel(string $ke, string $perihal, string $isi, string $jenis = 'bimbingan'): void {
    static $antre = [], $pasang = false;
    if (!surel_aktif()) return;
    $antre[] = [$ke, $perihal, $isi, $jenis];
    if ($pasang) return;
    $pasang = true;
    register_shutdown_function(function () use (&$antre) {
        if (session_status() === PHP_SESSION_ACTIVE) session_write_close();
        if (function_exists('fastcgi_finish_request')) fastcgi_finish_request();
        elseif (function_exists('litespeed_finish_request')) litespeed_finish_request();
        foreach ($antre as [$ke, $perihal, $isi, $jenis]) kirim_surel($ke, $perihal, $isi, $jenis);
    });
}

/* Kirim satu surel dan catat hasilnya. Mengembalikan kosong bila berhasil. */
function kirim_surel(string $ke, string $perihal, string $isi, string $jenis = 'bimbingan'): string {
    $hari = array_filter(muat_log_surel(), fn($x) => strncmp($x['waktu'], date('Y-m-d'), 10) === 0 && $x['hasil'] === 'terkirim');
    $daftar = array_filter($hari, fn($x) => $x['jenis'] === 'pendaftar');
    if (!filter_var($ke, FILTER_VALIDATE_EMAIL)) $galat = 'alamat tujuan tidak sah';
    elseif (count($hari) >= SUREL_MAKS_HARI || ($jenis === 'pendaftar' && count($daftar) >= SUREL_MAKS_DAFTAR)) $galat = 'jatah kirim hari ini habis';
    else {
        try { _smtp_kirim(konfig_surel(), $ke, $perihal, $isi); $galat = ''; }
        catch (Throwable $e) { $galat = $e->getMessage(); }
    }
    _catat_surel($jenis, $ke, $perihal, $galat === '' ? 'terkirim' : 'gagal: ' . $galat);
    return $galat;
}

function _smtp_kirim(array $k, string $ke, string $perihal, string $isi): void {
    $host = (string) $k['host']; $port = (int) ($k['port'] ?? 465);
    $opsi = stream_context_create(['ssl' => ['verify_peer' => true, 'verify_peer_name' => true, 'peer_name' => $host]]);
    $s = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . $host . ':' . $port, $no, $teks, 10, STREAM_CLIENT_CONNECT, $opsi);
    if (!$s) throw new RuntimeException('tidak tersambung ke ' . $host);
    stream_set_timeout($s, 12);
    $jawab = function (int $harap, string $langkah) use ($s): string {
        $semua = '';
        do {
            $b = fgets($s, 1024);
            if ($b === false) throw new RuntimeException('sambungan terputus saat ' . $langkah);
            $semua .= $b;
        } while (isset($b[3]) && $b[3] === '-');
        if ((int) substr($b, 0, 3) !== $harap) throw new RuntimeException($langkah . ' ditolak, kode ' . (int) substr($b, 0, 3));
        return $semua;
    };
    $kirim = function (string $b, int $harap, string $langkah) use ($s, $jawab): string { fwrite($s, $b . "\r\n"); return $jawab($harap, $langkah); };
    try {
        $jawab(220, 'salam');
        $kirim('EHLO despinurdara.id', 250, 'EHLO');
        if ($port !== 465) {
            $kirim('STARTTLS', 220, 'STARTTLS');
            if (!@stream_socket_enable_crypto($s, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('enkripsi gagal');
            $kirim('EHLO despinurdara.id', 250, 'EHLO');
        }
        $kirim('AUTH LOGIN', 334, 'masuk');
        $kirim(base64_encode((string) $k['pengguna']), 334, 'nama pengguna');
        $kirim(base64_encode((string) $k['sandi']), 235, 'kata sandi');
        $dari = (string) $k['pengguna'];
        $kirim('MAIL FROM:<' . $dari . '>', 250, 'pengirim');
        $kirim('RCPT TO:<' . $ke . '>', 250, 'penerima');
        $kirim('DATA', 354, 'isi');
        $b64 = fn(string $t) => '=?UTF-8?B?' . base64_encode($t) . '?=';
        /* perihal dipotong per huruf supaya baris kepala tidak melebihi batas */
        $perihal = implode("\r\n ", array_map($b64, mb_str_split(trim(preg_replace('/[\r\n]+/', ' ', $perihal)), 20)));
        $kepala = ['Date: ' . date('r'), 'From: ' . $b64('Portal Bimbingan Dr. Dara') . ' <' . $dari . '>', 'To: <' . $ke . '>',
            'Subject: ' . $perihal, 'Message-ID: <' . bin2hex(random_bytes(12)) . '@despinurdara.id>', 'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8', 'Content-Transfer-Encoding: base64', 'Auto-Submitted: auto-generated'];
        $isi .= "\n\nSurel ini dikirim otomatis oleh portal despinurdara.id.";
        $kirim(implode("\r\n", $kepala) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($isi))) . "\r\n.", 250, 'pengiriman');
        @fwrite($s, "QUIT\r\n");
    } finally {
        fclose($s);
    }
}

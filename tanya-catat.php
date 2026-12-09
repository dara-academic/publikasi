<?php
/* ------------------------------------------------------------------
   Penerima catatan fitur Tanya situs (assets/tanya.js, lewat sendBeacon).
   Hanya teks pertanyaan dan hasil pencocokan; tanpa IP, tanpa cookie.
   Dibaca admin di admin-statistik.php.
   ------------------------------------------------------------------ */
require __DIR__ . '/sesi.php';
http_response_code(204);
header('Content-Type: text/plain');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') exit;
catat_tanya((string) ($_POST['q'] ?? ''), (string) ($_POST['h'] ?? ''));

<?php
// ===== Konfigurasi aplikasi (ubah sesuai kebutuhan) =====
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_administrasi_desa');

define('DESA_NAMA', 'Karangpatri');
define('DESA_KECAMATAN', 'Pebayuran');
define('DESA_KABUPATEN', 'Bekasi');
define('DESA_ALAMAT', 'Jl. Raya Karangpatri No.1 Kecamatan Pebayuran Bekasi Kode Pos 17710');
define('KADES_NAMA', 'ANDI MAHESA, S.H');

date_default_timezone_set('Asia/Jakarta');
session_start();

// BASE_URL otomatis, mis. /administrasi_desa
$root = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$doc  = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
define('BASE_URL', rtrim(substr($root, strlen($doc)), '/'));
define('UPLOAD_DIR', $root . '/uploads/dokumen/');

spl_autoload_register(function ($c) {
    $f = __DIR__ . '/../classes/' . $c . '.php';
    if (is_file($f)) require_once $f;
});
require_once __DIR__ . '/Database.php';

// ===== Fungsi bantu =====
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function url($p = '') { return BASE_URL . '/' . ltrim($p, '/'); }
function redirect($p) { header('Location: ' . url($p)); exit; }
function flash($msg = null, $type = 'success') {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
            http_response_code(419); die('Sesi formulir tidak valid. Muat ulang halaman.');
        }
    }
}
function tgl($d) {
    if (!$d) return '-';
    $b = ['', 'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    $t = strtotime($d);
    return date('j', $t) . ' ' . $b[(int)date('n', $t)] . ' ' . date('Y', $t);
}
csrf_check();

// Logo: unggahan admin (png/jpg) lebih diutamakan daripada logo bawaan (svg)
function logo_url() {
    foreach (['png', 'jpg', 'svg'] as $x) {
        $f = __DIR__ . '/../assets/images/logo.' . $x;
        if (is_file($f)) return url('assets/images/logo.' . $x) . '?v=' . filemtime($f);
    }
    return '';
}

// Panjang teks; tetap berfungsi walau ekstensi mbstring tidak aktif
function panjang($s) { return function_exists('mb_strlen') ? mb_strlen($s) : strlen($s); }

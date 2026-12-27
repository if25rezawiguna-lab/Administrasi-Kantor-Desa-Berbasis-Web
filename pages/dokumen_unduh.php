<?php
// Unduhan berkas lewat PHP agar folder uploads tidak terbuka langsung
require '../config/App.php';
$u = Auth::wajib();
$d = Database::getInstance()->row("SELECT d.*, s.user_id FROM dokumen d JOIN pengajuan_surat s ON s.id=d.pengajuan_id WHERE d.id=?", [(int)($_GET['id'] ?? 0)]);
if (!$d || ($u['role'] === 'masyarakat' && $d['user_id'] != $u['id'])) { http_response_code(404); die('Berkas tidak ditemukan.'); }
$path = UPLOAD_DIR . basename($d['file_name']);
if (!is_file($path)) { http_response_code(404); die('Berkas hilang dari server.'); }
header('Content-Type: ' . (new finfo(FILEINFO_MIME_TYPE))->file($path));
header('Content-Disposition: inline; filename="' . rawurlencode($d['original_name']) . '"');
header('X-Content-Type-Options: nosniff');
readfile($path);

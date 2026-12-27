<?php
class Dokumen extends Model {
    protected $table = 'dokumen';
    const EXT = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
    const MAX = 2097152; // 2 MB
    public function validasi(array $d): array { return []; }
    // Validasi berkas: ukuran, ekstensi, dan MIME asli. Nama file diacak.
    // Pemeriksaan berkas: ukuran, ekstensi, dan MIME asli. Mengembalikan pesan galat atau null.
    public static function cek(array $f, $label) {
        if ($f['error'] === UPLOAD_ERR_NO_FILE) return "Berkas $label belum dipilih.";
        if ($f['error'] !== UPLOAD_ERR_OK) return "Gagal mengunggah $label.";
        if ($f['size'] > self::MAX) return "$label melebihi 2 MB.";
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if (!isset(self::EXT[$ext]) || self::EXT[$ext] !== $mime) return "$label harus berupa PDF, JPG, atau PNG yang valid.";
        return null;
    }
    public function unggah($pengajuanId, $namaDokumen, array $f) {
        if ($e = self::cek($f, $namaDokumen)) return $e;
        $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
        $nama = bin2hex(random_bytes(16)) . '.' . $ext;
        if (!move_uploaded_file($f['tmp_name'], UPLOAD_DIR . $nama)) return 'Berkas tidak dapat disimpan.';
        $this->db->exec("INSERT INTO dokumen (pengajuan_id,nama_dokumen,file_name,original_name) VALUES (?,?,?,?)", [$pengajuanId, $namaDokumen, $nama, basename($f['name'])]);
        return true;
    }
    public function daftar($pengajuanId) { return $this->db->rows("SELECT * FROM dokumen WHERE pengajuan_id=? ORDER BY id", [$pengajuanId]); }
}

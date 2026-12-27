<?php
class Laporan extends Model {
    protected $table = 'pengajuan_surat';
    public function validasi(array $d): array { return []; }
    public function ringkas() {
        return [
            'penduduk' => $this->db->val("SELECT COUNT(*) FROM penduduk"),
            'keluarga' => $this->db->val("SELECT COUNT(*) FROM keluarga"),
            'pengajuan' => $this->db->val("SELECT COUNT(*) FROM pengajuan_surat"),
            'terbit' => $this->db->val("SELECT COUNT(*) FROM surat"),
        ];
    }
    public function perStatus() { return $this->db->rows("SELECT status, COUNT(*) jml FROM pengajuan_surat GROUP BY status"); }
    public function perJenis() { return $this->db->rows("SELECT j.nama, COUNT(s.id) jml FROM jenis_surat j LEFT JOIN pengajuan_surat s ON s.jenis_surat_id=j.id GROUP BY j.id ORDER BY jml DESC"); }
    public function perGender() { return $this->db->rows("SELECT jenis_kelamin, COUNT(*) jml FROM penduduk GROUP BY jenis_kelamin"); }
    public function rekap($dari, $sampai) {
        return $this->db->rows("SELECT s.id, s.created_at, s.pemohon_nama nama, j.nama jenis, s.status FROM pengajuan_surat s
            JOIN jenis_surat j ON j.id=s.jenis_surat_id
            WHERE DATE(s.created_at) BETWEEN ? AND ? ORDER BY s.created_at", [$dari, $sampai]);
    }
    public function aktivitas() { return $this->db->rows("SELECT a.*, u.username FROM aktivitas_user a LEFT JOIN users u ON u.id=a.user_id ORDER BY a.id DESC LIMIT 200"); }
}

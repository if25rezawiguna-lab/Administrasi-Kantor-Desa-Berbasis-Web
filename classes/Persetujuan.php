<?php
class Persetujuan extends Model {
    protected $table = 'persetujuan';
    public function validasi(array $d): array {
        $err = [];
        if (!in_array($d['keputusan'] ?? '', ['setuju', 'tolak'])) $err[] = 'Keputusan tidak valid.';
        if (($d['keputusan'] ?? '') === 'tolak' && $this->kosong($d['catatan'] ?? '')) $err[] = 'Penolakan wajib disertai keterangan.';
        return $err;
    }
    public function putuskan($pengajuanId, $kadesId, $keputusan, $catatan) {
        $this->db->exec("INSERT INTO persetujuan (pengajuan_id,kades_id,keputusan,catatan) VALUES (?,?,?,?)", [$pengajuanId, $kadesId, $keputusan, $catatan]);
        (new Pengajuan)->ubahStatus($pengajuanId, $keputusan === 'setuju' ? 'disetujui' : 'ditolak', $catatan, $kadesId);
    }
}

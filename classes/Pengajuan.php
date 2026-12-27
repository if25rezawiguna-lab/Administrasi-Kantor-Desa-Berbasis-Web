<?php
class Pengajuan extends Model {
    protected $table = 'pengajuan_surat';
    const STATUS = [
        'menunggu_verifikasi'  => ['Menunggu verifikasi', 'warning'],
        'perlu_perbaikan'      => ['Perlu perbaikan', 'danger'],
        'menunggu_persetujuan' => ['Menunggu persetujuan', 'info'],
        'disetujui'            => ['Disetujui', 'primary'],
        'ditolak'              => ['Ditolak', 'dark'],
        'terbit'               => ['Surat terbit', 'success'],
    ];
    public static function badge($s) { [$l, $c] = self::STATUS[$s]; return '<span class="badge text-bg-' . $c . '">' . $l . '</span>'; }
    // Penelusuran status berbentuk alur 4 tahap
    public static function alur($s) {
        $langkah = ['Diajukan', 'Verifikasi', 'Persetujuan', 'Penerbitan'];
        $cur = ['menunggu_verifikasi' => 1, 'perlu_perbaikan' => 1, 'menunggu_persetujuan' => 2, 'disetujui' => 3, 'ditolak' => 2, 'terbit' => 4][$s];
        $h = '<ol class="alur">';
        foreach ($langkah as $i => $l) {
            $c = $i < $cur ? 'done' : ($i == $cur ? 'current' : '');
            if ($i == $cur && $s === 'ditolak') $c = 'bad';
            if ($i == $cur && $s === 'perlu_perbaikan') $c = 'warn';
            $ic = ['done' => 'check-lg', 'bad' => 'x-lg', 'warn' => 'exclamation-lg'][$c] ?? '';
            $h .= '<li class="' . $c . '"><div class="t">' . ($ic ? '<i class="bi bi-' . $ic . '"></i>' : '') . '</div>' . $l . '</li>';
        }
        return $h . '</ol>';
    }
    public function validasi(array $d): array {
        $err = [];
        if (empty($d['jenis_surat_id'])) $err[] = 'Pilih jenis surat.';
        if ($this->kosong($d['keperluan'] ?? '')) $err[] = 'Keperluan wajib diisi.';
        return $err;
    }
    const KOLOM_PEMOHON = ['nama', 'nik', 'tempat_lahir', 'tanggal_lahir', 'jenis_kelamin', 'alamat', 'rt', 'rw', 'agama', 'status_kawin', 'pekerjaan'];
    const AGAMA = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
    const KAWIN = ['Belum Kawin', 'Kawin', 'Cerai Hidup', 'Cerai Mati'];
    public static function bersihPemohon(array $in): array {
        $o = [];
        foreach (self::KOLOM_PEMOHON as $k) { $v = $in[$k] ?? ''; $o[$k] = is_scalar($v) ? trim((string)$v) : ''; }
        return $o;
    }
    // Data pemohon diisi warga sendiri, jadi wajib diperiksa ketat; petugas tetap mencocokkan dengan KTP/KK saat verifikasi
    public static function cekPemohon(array $p): array {
        $e = [];
        if ($p['nama'] === '' || panjang($p['nama']) > 100) $e[] = 'Nama pemohon wajib diisi (maks. 100 karakter).';
        if (!preg_match('/^\d{16}$/', $p['nik'])) $e[] = 'NIK pemohon harus 16 digit angka.';
        if ($p['tempat_lahir'] === '') $e[] = 'Tempat lahir wajib diisi.';
        $t = DateTime::createFromFormat('!Y-m-d', $p['tanggal_lahir']);
        if (!$t || $t > new DateTime()) $e[] = 'Tanggal lahir tidak valid.';
        if (!in_array($p['jenis_kelamin'], ['L', 'P'])) $e[] = 'Pilih jenis kelamin.';
        if ($p['alamat'] === '') $e[] = 'Alamat wajib diisi.';
        if ($p['pekerjaan'] === '') $e[] = 'Pekerjaan wajib diisi.';
        if ($p['rt'] !== '' && !preg_match('/^\d{1,3}$/', $p['rt'])) $e[] = 'RT harus berupa angka.';
        if ($p['rw'] !== '' && !preg_match('/^\d{1,3}$/', $p['rw'])) $e[] = 'RW harus berupa angka.';
        if ($p['agama'] !== '' && !in_array($p['agama'], self::AGAMA)) $e[] = 'Agama tidak valid.';
        if ($p['status_kawin'] !== '' && !in_array($p['status_kawin'], self::KAWIN)) $e[] = 'Status perkawinan tidak valid.';
        return $e;
    }
    public function buat($userId, array $pemohon, $jenisId, $keperluan, array $isian = []) {
        $pid = $this->db->val("SELECT id FROM penduduk WHERE nik=?", [$pemohon['nik']]);
        $id = $this->db->exec("INSERT INTO pengajuan_surat (user_id,penduduk_id,jenis_surat_id,keperluan,pemohon_nama,pemohon_nik,data_pemohon,data_isian,status) VALUES (?,?,?,?,?,?,?,?,'menunggu_verifikasi')",
            [$userId, $pid, $jenisId, $keperluan, $pemohon['nama'], $pemohon['nik'], json_encode($pemohon, JSON_UNESCAPED_UNICODE), json_encode($isian, JSON_UNESCAPED_UNICODE)]);
        $this->riwayat($id, 'menunggu_verifikasi', 'Pengajuan dikirim', $userId);
        Log::catat('Mengajukan surat #' . $id);
        return $id;
    }
    public function ubahStatus($id, $status, $catatan, $userId) {
        $this->db->exec("UPDATE pengajuan_surat SET status=?, catatan=? WHERE id=?", [$status, $catatan, $id]);
        $this->riwayat($id, $status, $catatan, $userId);
        Log::catat("Status pengajuan #$id menjadi $status");
    }
    public function riwayat($id, $status, $catatan, $userId) {
        $this->db->exec("INSERT INTO riwayat_status (pengajuan_id,status,catatan,user_id) VALUES (?,?,?,?)", [$id, $status, $catatan, $userId]);
    }
    public function daftar(array $status = [], $userId = null) {
        $sql = "SELECT s.*, s.pemohon_nama nama, s.pemohon_nik nik, j.nama jenis FROM pengajuan_surat s JOIN jenis_surat j ON j.id=s.jenis_surat_id WHERE 1=1";
        $par = [];
        if ($status) { $sql .= " AND s.status IN (" . implode(',', array_fill(0, count($status), '?')) . ")"; $par = array_merge($par, $status); }
        if ($userId) { $sql .= " AND s.user_id=?"; $par[] = $userId; }
        return $this->db->rows($sql . " ORDER BY s.created_at DESC", $par);
    }
    // Detail: data pemohon (isian warga) digabung ke baris pengajuan
    public function detail($id) {
        $r = $this->db->row("SELECT s.*, j.nama jenis, j.kode, j.persyaratan, j.isian, j.isi_template, ua.nama pengaju FROM pengajuan_surat s
                JOIN users ua ON ua.id=s.user_id JOIN jenis_surat j ON j.id=s.jenis_surat_id WHERE s.id=?", [$id]);
        if (!$r) return null;
        return array_merge($r, self::bersihPemohon(json_decode($r['data_pemohon'] ?? '', true) ?: []));
    }
    public function daftarRiwayat($id) {
        return $this->db->rows("SELECT r.*, u.nama pelaku FROM riwayat_status r LEFT JOIN users u ON u.id=r.user_id WHERE pengajuan_id=? ORDER BY r.id", [$id]);
    }
}

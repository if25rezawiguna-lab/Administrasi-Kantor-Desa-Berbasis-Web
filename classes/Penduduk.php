<?php
class Penduduk extends Model {
    protected $table = 'penduduk';
    public function validasi(array $d): array {
        $err = [];
        if (!preg_match('/^\d{16}$/', $d['nik'] ?? '')) $err[] = 'NIK harus 16 digit angka.';
        if ($this->kosong($d['nama'] ?? '')) $err[] = 'Nama wajib diisi.';
        if ($this->kosong($d['tanggal_lahir'] ?? '')) $err[] = 'Tanggal lahir wajib diisi.';
        if (!in_array($d['jenis_kelamin'] ?? '', ['L', 'P'])) $err[] = 'Jenis kelamin tidak valid.';
        if ($this->kosong($d['alamat'] ?? '')) $err[] = 'Alamat wajib diisi.';
        $dup = $this->db->row("SELECT id FROM penduduk WHERE nik=? AND id<>?", [$d['nik'] ?? '', $d['id'] ?? 0]);
        if ($dup) $err[] = 'NIK sudah terdaftar.';
        return $err;
    }
    public function daftar() {
        return $this->db->rows("SELECT p.*, k.no_kk FROM penduduk p LEFT JOIN keluarga k ON k.id=p.keluarga_id");
    }
    public function simpan(array $d) {
        $kel = $d['keluarga_id'] !== '' ? $d['keluarga_id'] : null;
        $v = [$d['nik'], $d['nama'], $d['tempat_lahir'], $d['tanggal_lahir'], $d['jenis_kelamin'], $d['alamat'],
              $d['rt'], $d['rw'], $d['agama'], $d['status_kawin'], $d['pekerjaan'], $kel, $d['hubungan']];
        if (!empty($d['id'])) {
            $v[] = $d['id'];
            $this->db->exec("UPDATE penduduk SET nik=?,nama=?,tempat_lahir=?,tanggal_lahir=?,jenis_kelamin=?,alamat=?,rt=?,rw=?,agama=?,status_kawin=?,pekerjaan=?,keluarga_id=?,hubungan=? WHERE id=?", $v);
            Log::catat('Ubah penduduk ' . $d['nama']);
        } else {
            $this->db->exec("INSERT INTO penduduk (nik,nama,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat,rt,rw,agama,status_kawin,pekerjaan,keluarga_id,hubungan) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)", $v);
            Log::catat('Tambah penduduk ' . $d['nama']);
        }
    }
    public function pakaiAkun($id) { return $this->db->val("SELECT COUNT(*) FROM users WHERE penduduk_id=?", [$id]) + $this->db->val("SELECT COUNT(*) FROM pengajuan_surat WHERE penduduk_id=?", [$id]); }
}

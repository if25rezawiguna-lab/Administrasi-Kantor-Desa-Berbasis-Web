<?php
class Keluarga extends Model {
    protected $table = 'keluarga';
    public function validasi(array $d): array {
        $err = [];
        if (!preg_match('/^\d{16}$/', $d['no_kk'] ?? '')) $err[] = 'No. KK harus 16 digit angka.';
        if ($this->kosong($d['kepala_keluarga'] ?? '')) $err[] = 'Kepala keluarga wajib diisi.';
        if ($this->kosong($d['alamat'] ?? '')) $err[] = 'Alamat wajib diisi.';
        if ($this->db->row("SELECT id FROM keluarga WHERE no_kk=? AND id<>?", [$d['no_kk'] ?? '', $d['id'] ?? 0])) $err[] = 'No. KK sudah terdaftar.';
        return $err;
    }
    public function daftar() {
        return $this->db->rows("SELECT k.*, (SELECT COUNT(*) FROM penduduk p WHERE p.keluarga_id=k.id) jml FROM keluarga k ORDER BY k.id DESC");
    }
    public function anggota($id) { return $this->db->rows("SELECT * FROM penduduk WHERE keluarga_id=? ORDER BY id", [$id]); }
    public function simpan(array $d) {
        $v = [$d['no_kk'], $d['kepala_keluarga'], $d['alamat'], $d['rt'], $d['rw']];
        if (!empty($d['id'])) { $v[] = $d['id']; $this->db->exec("UPDATE keluarga SET no_kk=?,kepala_keluarga=?,alamat=?,rt=?,rw=? WHERE id=?", $v); }
        else $this->db->exec("INSERT INTO keluarga (no_kk,kepala_keluarga,alamat,rt,rw) VALUES (?,?,?,?,?)", $v);
        Log::catat('Simpan keluarga ' . $d['no_kk']);
    }
}

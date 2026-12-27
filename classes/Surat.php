<?php
class Surat extends Model {
    protected $table = 'surat';
    public function validasi(array $d): array { return []; }
    private function romawi($n) { return ['', 'I','II','III','IV','V','VI','VII','VIII','IX','X','XI','XII'][$n]; }
    // Nomor otomatis: 001/KODE/BULAN-ROMAWI/TAHUN (urut per tahun)
    public function terbitkan($pengajuanId, $adminId) {
        $p = (new Pengajuan)->detail($pengajuanId);
        // nomor terbesar tahun ini + 1, agar tidak dobel setelah ada surat yang dihapus
        $urut = (int)$this->db->val("SELECT MAX(CAST(SUBSTRING_INDEX(nomor_surat,'/',1) AS UNSIGNED)) FROM surat WHERE YEAR(tanggal_terbit)=YEAR(CURDATE())") + 1;
        $nomor = sprintf('%03d/%s/%s/%s', $urut, $p['kode'], $this->romawi((int)date('n')), date('Y'));
        $this->db->exec("INSERT INTO surat (pengajuan_id,nomor_surat,tanggal_terbit,diterbitkan_oleh) VALUES (?,?,CURDATE(),?)", [$pengajuanId, $nomor, $adminId]);
        (new Pengajuan)->ubahStatus($pengajuanId, 'terbit', 'Surat diterbitkan dengan nomor ' . $nomor, $adminId);
        return $nomor;
    }
    public function daftar($userId = null) {
        $sql = "SELECT su.*, s.id pid, s.pemohon_nama nama, j.nama jenis FROM surat su JOIN pengajuan_surat s ON s.id=su.pengajuan_id
                JOIN jenis_surat j ON j.id=s.jenis_surat_id";
        if ($userId) return $this->db->rows($sql . " WHERE s.user_id=? ORDER BY su.id DESC", [$userId]);
        return $this->db->rows($sql . " ORDER BY su.id DESC");
    }
    public function isi(array $p) {
        $ttl = $p['tempat_lahir'] . ', ' . tgl($p['tanggal_lahir']);
        $map = ['{{nama}}' => $p['nama'], '{{nik}}' => $p['nik'], '{{ttl}}' => $ttl,
                '{{jk}}' => $p['jenis_kelamin'] === 'L' ? 'Laki-laki' : 'Perempuan',
                '{{alamat}}' => $p['alamat'] . ' RT ' . $p['rt'] . '/RW ' . $p['rw'],
                '{{pekerjaan}}' => $p['pekerjaan'], '{{agama}}' => $p['agama'], '{{keperluan}}' => $p['keperluan']];
        $nilai = json_decode($p['data_isian'] ?? '', true) ?: [];
        foreach (JenisSurat::fields($p['isian'] ?? '') as $f) {
            if (isset($nilai[$f['key']])) $map['{{' . $f['key'] . '}}'] = JenisSurat::tampil($f, $nilai[$f['key']]);
        }
        // penanda yang tidak terisi diganti tanda strip agar surat tidak menampilkan {{...}}
        return preg_replace('/\{\{\w+\}\}/', '-', strtr(e($p['isi_template']), array_map('e', $map)));
    }
    public function bySurat($id) { return $this->db->row("SELECT * FROM surat WHERE pengajuan_id=?", [$id]); }
}

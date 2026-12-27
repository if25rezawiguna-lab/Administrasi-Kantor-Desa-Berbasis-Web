<?php
class JenisSurat extends Model {
    protected $table = 'jenis_surat';
    const TIPE = ['text', 'textarea', 'number', 'uang', 'date'];
    const RESERVED = ['nama', 'nik', 'ttl', 'jk', 'alamat', 'pekerjaan', 'agama', 'keperluan'];
    // Isian tambahan per jenis surat: satu baris = kunci|Label|tipe
    public static function fields($teks): array {
        $out = [];
        foreach (preg_split('/\R/', trim((string)$teks)) as $baris) {
            $b = array_map('trim', explode('|', $baris));
            if (count($b) === 3 && $b[0] !== '') $out[] = ['key' => $b[0], 'label' => $b[1], 'tipe' => $b[2]];
        }
        return $out;
    }
    // Validasi + pembersihan nilai isian dari warga
    public static function proses(array $f, $v): array {
        $v = trim((string)$v);
        if ($v === '') return ['err' => $f['label'] . ' wajib diisi.', 'val' => ''];
        if (panjang($v) > 255) return ['err' => $f['label'] . ' terlalu panjang (maks. 255 karakter).', 'val' => ''];
        if (in_array($f['tipe'], ['number', 'uang'])) {
            $v = str_replace('.', '', $v);
            if (!ctype_digit($v)) return ['err' => $f['label'] . ' harus berupa angka.', 'val' => ''];
        }
        if ($f['tipe'] === 'date' && !DateTime::createFromFormat('!Y-m-d', $v)) return ['err' => $f['label'] . ' bukan tanggal yang valid.', 'val' => ''];
        return ['err' => null, 'val' => $v];
    }
    public static function tampil(array $f, $v) {
        if ($f['tipe'] === 'uang') return number_format((int)$v, 0, ',', '.');
        if ($f['tipe'] === 'date') return tgl($v);
        return $v;
    }
    public function validasi(array $d): array {
        $err = [];
        if ($this->kosong($d['kode'] ?? '')) $err[] = 'Kode wajib diisi.';
        if ($this->kosong($d['nama'] ?? '')) $err[] = 'Nama surat wajib diisi.';
        if ($this->kosong($d['isi_template'] ?? '')) $err[] = 'Isi template wajib diisi.';
        foreach (preg_split('/\R/', trim($d['isian'] ?? '')) as $i => $baris) {
            if (trim($baris) === '') continue;
            $b = array_map('trim', explode('|', $baris));
            if (count($b) !== 3 || !preg_match('/^[a-z][a-z0-9_]{1,29}$/', $b[0]) || $b[1] === '' || !in_array($b[2], self::TIPE))
                $err[] = 'Isian baris ' . ($i + 1) . ' tidak sesuai format kunci|Label|tipe.';
            elseif (in_array($b[0], self::RESERVED)) $err[] = "Kunci '{$b[0]}' sudah dipakai sistem, pilih nama lain.";
        }
        if ($this->db->row("SELECT id FROM jenis_surat WHERE kode=? AND id<>?", [$d['kode'] ?? '', $d['id'] ?? 0])) $err[] = 'Kode sudah dipakai.';
        return $err;
    }
    public function simpan(array $d) {
        $isian = implode("\n", array_map(fn($f) => $f['key'] . '|' . $f['label'] . '|' . $f['tipe'], self::fields($d['isian'] ?? '')));
        $templateFile = $d['template_file'] ?? null;
        $v = [strtoupper($d['kode']), $d['nama'], $d['persyaratan'], $isian, $d['isi_template'] ?? ''];
        if (!empty($d['id'])) {
            if ($templateFile) { $v[] = $templateFile; $v[] = $d['id']; $this->db->exec("UPDATE jenis_surat SET kode=?,nama=?,persyaratan=?,isian=?,isi_template=?,template_file=? WHERE id=?", $v); }
            else { $v[] = $d['id']; $this->db->exec("UPDATE jenis_surat SET kode=?,nama=?,persyaratan=?,isian=?,isi_template=? WHERE id=?", $v); }
        } else $this->db->exec("INSERT INTO jenis_surat (kode,nama,persyaratan,isian,isi_template,template_file) VALUES (?,?,?,?,?,?)", array_merge($v, [$templateFile]));
        Log::catat('Simpan jenis surat ' . $d['nama']);
    }
    public function dipakai($id) { return $this->db->val("SELECT COUNT(*) FROM pengajuan_surat WHERE jenis_surat_id=?", [$id]); }
}

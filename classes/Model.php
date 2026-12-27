<?php
// Kelas induk (Inheritance): semua model turunan memakai koneksi dan method dasar ini
abstract class Model {
    protected $db;
    protected $table;
    public function __construct() { $this->db = Database::getInstance(); }
    public function semua($order = 'id DESC') { return $this->db->rows("SELECT * FROM {$this->table} ORDER BY $order"); }
    public function cari_id($id) { return $this->db->row("SELECT * FROM {$this->table} WHERE id=?", [$id]); }
    public function hapus($id) { return $this->db->exec("DELETE FROM {$this->table} WHERE id=?", [$id]); }
    // Polymorphism: tiap turunan menimpa aturan validasinya sendiri
    abstract public function validasi(array $d): array;
    protected function kosong($v) { return trim((string)$v) === ''; }
}

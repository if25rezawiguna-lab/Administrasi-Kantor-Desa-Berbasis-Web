<?php
// Singleton koneksi database + helper query prepared statement
class Database {
    private static $inst;
    private $conn;
    private function __construct() {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $this->conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $this->conn->set_charset('utf8mb4');
    }
    public static function getInstance() { return self::$inst ??= new self(); }
    private function stmt($sql, $p) {
        $s = $this->conn->prepare($sql);
        if ($p) $s->bind_param(str_repeat('s', count($p)), ...$p);
        $s->execute();
        return $s;
    }
    public function rows($sql, $p = []) { return $this->stmt($sql, $p)->get_result()->fetch_all(MYSQLI_ASSOC); }
    public function row($sql, $p = [])  { return $this->rows($sql, $p)[0] ?? null; }
    public function val($sql, $p = [])  { $r = $this->row($sql, $p); return $r ? reset($r) : null; }
    public function exec($sql, $p = []) { $s = $this->stmt($sql, $p); return $s->insert_id ?: $s->affected_rows; }
}

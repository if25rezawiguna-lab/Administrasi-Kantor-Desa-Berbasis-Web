<?php
class Auth {
    public static function login($username, $password) {
        if (($_SESSION['gagal'] ?? 0) >= 5 && time() < ($_SESSION['kunci'] ?? 0)) {
            return 'Terlalu banyak percobaan. Coba lagi dalam 1 menit.';
        }
        $db = Database::getInstance();
        $u = $db->row("SELECT * FROM users WHERE username=?", [$username]);
        if (!$u || !password_verify($password, $u['password'])) {
            $_SESSION['gagal'] = ($_SESSION['gagal'] ?? 0) + 1;
            $_SESSION['kunci'] = time() + 60;
            return 'Username atau password salah.';
        }
        if (!$u['aktif']) return 'Akun tidak aktif. Hubungi admin desa.';
        session_regenerate_id(true);
        $_SESSION['gagal'] = 0;
        $_SESSION['user'] = ['id' => $u['id'], 'username' => $u['username'], 'nama' => $u['nama'],
                             'role' => $u['role'], 'penduduk_id' => $u['penduduk_id']];
        Log::catat('Login', $u['id']);
        return true;
    }
    // Pendaftaran warga: NIK + tanggal lahir harus cocok dengan data penduduk yang sudah dimasukkan admin
    public static function daftar($nik, $tglLahir, $username, $password, $ulang) {
        if (($_SESSION['gagal_daftar'] ?? 0) >= 5 && time() < ($_SESSION['kunci_daftar'] ?? 0)) return ['Terlalu banyak percobaan. Coba lagi dalam 1 menit.'];
        $err = [];
        if (!preg_match('/^\d{16}$/', $nik)) $err[] = 'NIK harus 16 digit angka.';
        if (!preg_match('/^[A-Za-z0-9_]{4,30}$/', $username)) $err[] = 'Username 4-30 karakter: huruf, angka, atau garis bawah.';
        if (strlen($password) < 6) $err[] = 'Password minimal 6 karakter.';
        if ($password !== $ulang) $err[] = 'Konfirmasi password tidak sama.';
        if ($err) return $err;
        $db = Database::getInstance();
        $p = $db->row("SELECT id, nama FROM penduduk WHERE nik=? AND tanggal_lahir=?", [$nik, $tglLahir]);
        if (!$p) {
            $_SESSION['gagal_daftar'] = ($_SESSION['gagal_daftar'] ?? 0) + 1; $_SESSION['kunci_daftar'] = time() + 60;
            return ['NIK dan tanggal lahir tidak cocok dengan data penduduk desa. Hubungi petugas desa untuk memastikan data Anda sudah terdaftar.'];
        }
        if ($db->val("SELECT COUNT(*) FROM users WHERE penduduk_id=?", [$p['id']])) return ['Data penduduk ini sudah memiliki akun. Silakan masuk, atau hubungi petugas desa jika lupa password.'];
        if ($db->val("SELECT COUNT(*) FROM users WHERE username=?", [$username])) return ['Username sudah dipakai. Pilih username lain.'];
        $id = $db->exec("INSERT INTO users (username,password,nama,role,penduduk_id) VALUES (?,?,?,'masyarakat',?)", [$username, password_hash($password, PASSWORD_DEFAULT), $p['nama'], $p['id']]);
        Log::catat('Pendaftaran akun warga ' . $username, $id);
        return [];
    }
    public static function user() { return $_SESSION['user'] ?? null; }
    public static function wajib(array $roles = []) {
        $u = self::user();
        if (!$u) redirect('login.php');
        if ($roles && !in_array($u['role'], $roles)) { http_response_code(403); die('Akses ditolak untuk peran Anda.'); }
        return $u;
    }
    public static function logout() { Log::catat('Logout'); $_SESSION = []; session_destroy(); }
    public static function ubahPassword($id, $lama, $baru) {
        $db = Database::getInstance();
        $u = $db->row("SELECT password FROM users WHERE id=?", [$id]);
        if (!password_verify($lama, $u['password'])) return 'Password lama salah.';
        if (strlen($baru) < 6) return 'Password baru minimal 6 karakter.';
        $db->exec("UPDATE users SET password=? WHERE id=?", [password_hash($baru, PASSWORD_DEFAULT), $id]);
        Log::catat('Ubah password');
        return true;
    }
}

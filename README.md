# Sistem Administrasi Kantor Desa Berbasis Web (Versi 2)
PHP OOP + MySQL + Bootstrap 5. Data contoh: Desa Sukamaju (ubah di `config/App.php`).

## Menjalankan (XAMPP + VS Code)
1. Salin folder `administrasi_desa` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL di XAMPP.
3. Buka http://localhost/phpmyadmin, tab Import, pilih `database/administrasi_desa.sql` (database dibuat otomatis).
4. Buka http://localhost/administrasi_desa/ . Perlu internet (Bootstrap dan Chart.js dari CDN).
5. Buka folder di VS Code: File > Open Folder.
Jika password MySQL root Anda tidak kosong, ubah `DB_PASS` di `config/App.php`.

## Akun demo (password: password)
| Username | Peran |
|---|---|
| admin | Petugas desa |
| warga | Masyarakat (terhubung ke Budi Santoso) |
| warga2 | Masyarakat (terhubung ke Siti Rahayu) |
| kades | Kepala desa |

## Alur uji
warga: ajukan surat + unggah KTP/KK > admin: verifikasi (teruskan atau minta perbaikan) > kades: setujui/tolak > admin: terbitkan > cetak/simpan PDF.

## Peta mata kuliah
- Pemrograman Web: halaman PHP, Bootstrap, JavaScript (konfirmasi hapus, grafik).
- PBO: kelas induk `Model` (inheritance), properti `private/protected` (encapsulation), `validasi()` abstrak yang ditimpa tiap kelas (polymorphism), singleton `Database`.
- Desain & Analisis Algoritma: `classes/Algoritma.php` (Linear Search O(n), Bubble Sort O(n^2)) dipakai di halaman Penduduk.
- Basis Data: 10 tabel ber-relasi (foreign key), prepared statement, query JOIN dan agregasi di `Laporan.php`.
- ADBO: gunakan alur di atas sebagai dasar Use Case, Activity, dan Class Diagram.

## Keamanan yang diterapkan
Password di-hash (`password_hash`), prepared statement, token CSRF di semua formulir POST, pembatasan akses per peran, pembatasan percobaan login, validasi unggahan (ukuran, ekstensi, MIME), nama file diacak, folder `uploads` tidak bisa diakses langsung (unduh lewat PHP), output di-escape.

## Batasan
- PDF dibuat lewat Ctrl+P > "Save as PDF" pada halaman surat (tanpa pustaka tambahan).
- Pendaftaran warga tersedia di `register.php` (NIK + tanggal lahir harus cocok dengan data penduduk). Akun admin dan kades tetap ditambah lewat phpMyAdmin (tabel `users`, password di-hash). Akun juga bisa dikelola admin lewat menu **Kelola Akun** (tambah, ubah, reset password, hapus). Pengajuan surat bisa dikoreksi atau dihapus admin lewat tombol **Ubah / hapus pengajuan** di halaman detail.
- Ini aplikasi tugas akhir kuliah, belum diaudit keamanan untuk produksi.

## Tampilan dan logo
Tema merah-emas. Logo bawaan (`assets/images/logo.svg`) hanya contoh. Ganti dengan logo atau foto desa lewat menu **Pengaturan** (login admin): unggah PNG/JPG maksimal 1 MB. Logo tampil di menu, halaman masuk, dan kop surat. Tombol "Kembalikan logo bawaan" tersedia.

## Pengajuan surat
Warga mengisi sendiri data pemohon (boleh untuk anggota keluarga atau orang lain) dan isian khusus tiap jenis surat. Tetap melewati verifikasi admin dan persetujuan kepala desa. Admin bisa menambah jenis surat baru beserta isiannya di menu Jenis Surat (format `kunci|Label|tipe`).

## Memperbarui dari versi sebelumnya
Jika database sudah berisi data, jalankan `database/upgrade_isian.sql` (bukan import ulang) agar data tidak hilang.


## Pembaruan format surat Karangpatri
- Template SKU diselaraskan dengan dokumen Surat Keterangan Usaha yang diberikan.
- Template SKDU ditambahkan berdasarkan dokumen SKDU yang diberikan.
- Template Surat Numpang Nikah ditambahkan berdasarkan dokumen contoh yang diberikan.
- Tanggal pada hasil cetak mengambil tanggal terbit di database dan ditampilkan otomatis dalam Bahasa Indonesia, misalnya `Karangpatri, 22 Desember 2026`.
- Nomor surat dibuat otomatis dengan urutan, kode surat, bulan Romawi, dan tahun.

Jika database sudah pernah dibuat, buka phpMyAdmin, pilih `db_administrasi_desa`, lalu Import file `database/pasang_template_surat_karangpatri.sql`. Jangan import ulang `administrasi_desa.sql` pada database yang sudah berisi data karena file tersebut menghapus dan membuat ulang tabel.

Untuk instalasi baru, gunakan `database/administrasi_desa.sql` seperti petunjuk awal.

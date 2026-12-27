-- Contoh perintah UBAH dan HAPUS untuk phpMyAdmin.
-- Cara pakai: klik database db_administrasi_desa, buka tab SQL,
-- salin SATU perintah (tanpa tanda "-- " di depannya), ganti nilainya, lalu klik Go.
-- Semua baris sengaja diberi "-- " supaya tidak jalan sekaligus.
-- Selalu pakai WHERE. Tanpa WHERE, seluruh isi tabel ikut berubah atau terhapus.

-- ===== LIHAT DATA =====
-- SELECT * FROM penduduk;
-- SELECT * FROM keluarga;
-- SELECT id, username, nama, role, aktif FROM users;
-- SELECT id, pemohon_nama, pemohon_nik, keperluan, status FROM pengajuan_surat;
-- SELECT * FROM surat;

-- ===== UBAH =====
-- UPDATE penduduk SET nama='Nama Benar', alamat='Alamat Benar' WHERE nik='3276010101900001';
-- UPDATE keluarga SET kepala_keluarga='Nama Benar' WHERE no_kk='3276010101010001';
-- UPDATE users SET username='username_baru', aktif=1 WHERE id=2;
-- UPDATE surat SET nomor_surat='001/SKD/XII/2026' WHERE id=1;
-- Nama/NIK di surat disimpan juga di data_pemohon (JSON),
-- jadi untuk mengoreksi pengajuan pakai tombol "Ubah / hapus pengajuan" di aplikasi.

-- ===== HAPUS =====
-- Pengajuan (dokumen, persetujuan, surat, riwayat ikut terhapus):
-- DELETE FROM pengajuan_surat WHERE id=1;

-- Keluarga (anggotanya tetap ada, hanya lepas dari KK):
-- DELETE FROM keluarga WHERE id=1;

-- Penduduk (gagal jika masih dipakai pengajuan; hapus pengajuannya dulu):
-- DELETE FROM penduduk WHERE id=5;

-- Akun (gagal jika sudah punya pengajuan/surat; nonaktifkan saja):
-- UPDATE users SET aktif=0 WHERE id=3;
-- DELETE FROM users WHERE id=3;

CREATE DATABASE IF NOT EXISTS db_administrasi_desa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_administrasi_desa;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS aktivitas_user, riwayat_status, surat, persetujuan, dokumen, pengajuan_surat, jenis_surat, users, penduduk, keluarga;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE keluarga (
  id INT AUTO_INCREMENT PRIMARY KEY,
  no_kk CHAR(16) NOT NULL UNIQUE,
  kepala_keluarga VARCHAR(100) NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  rt VARCHAR(3) DEFAULT '', rw VARCHAR(3) DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE penduduk (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nik CHAR(16) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  tempat_lahir VARCHAR(60), tanggal_lahir DATE NOT NULL,
  jenis_kelamin ENUM('L','P') NOT NULL,
  alamat VARCHAR(255) NOT NULL,
  rt VARCHAR(3) DEFAULT '', rw VARCHAR(3) DEFAULT '',
  agama VARCHAR(30), status_kawin VARCHAR(30), pekerjaan VARCHAR(60),
  keluarga_id INT NULL, hubungan VARCHAR(40) DEFAULT '',
  FOREIGN KEY (keluarga_id) REFERENCES keluarga(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  nama VARCHAR(100) NOT NULL,
  role ENUM('masyarakat','admin','kades') NOT NULL,
  penduduk_id INT NULL,
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (penduduk_id) REFERENCES penduduk(id) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE jenis_surat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(10) NOT NULL UNIQUE,
  nama VARCHAR(100) NOT NULL,
  persyaratan TEXT,
  isian TEXT NULL,
  isi_template TEXT NOT NULL,
  template_file VARCHAR(255) NULL
) ENGINE=InnoDB;

CREATE TABLE pengajuan_surat (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL, penduduk_id INT NULL, jenis_surat_id INT NOT NULL,
  keperluan VARCHAR(255) NOT NULL,
  pemohon_nama VARCHAR(100) NOT NULL DEFAULT '', pemohon_nik CHAR(16) NOT NULL DEFAULT '', data_pemohon TEXT NULL,
  status ENUM('menunggu_verifikasi','perlu_perbaikan','menunggu_persetujuan','disetujui','ditolak','terbit') NOT NULL DEFAULT 'menunggu_verifikasi',
  catatan TEXT NULL,
  data_isian TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (penduduk_id) REFERENCES penduduk(id),
  FOREIGN KEY (jenis_surat_id) REFERENCES jenis_surat(id)
) ENGINE=InnoDB;

CREATE TABLE dokumen (
  id INT AUTO_INCREMENT PRIMARY KEY, pengajuan_id INT NOT NULL,
  nama_dokumen VARCHAR(60) NOT NULL, file_name VARCHAR(80) NOT NULL, original_name VARCHAR(150),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE persetujuan (
  id INT AUTO_INCREMENT PRIMARY KEY, pengajuan_id INT NOT NULL, kades_id INT NOT NULL,
  keputusan ENUM('setuju','tolak') NOT NULL, catatan TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE,
  FOREIGN KEY (kades_id) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE surat (
  id INT AUTO_INCREMENT PRIMARY KEY, pengajuan_id INT NOT NULL UNIQUE,
  nomor_surat VARCHAR(60) NOT NULL, tanggal_terbit DATE NOT NULL, diterbitkan_oleh INT NOT NULL,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE,
  FOREIGN KEY (diterbitkan_oleh) REFERENCES users(id)
) ENGINE=InnoDB;

CREATE TABLE riwayat_status (
  id INT AUTO_INCREMENT PRIMARY KEY, pengajuan_id INT NOT NULL, status VARCHAR(30) NOT NULL,
  catatan TEXT NULL, user_id INT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (pengajuan_id) REFERENCES pengajuan_surat(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE aktivitas_user (
  id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, aktivitas VARCHAR(255) NOT NULL,
  ip VARCHAR(45), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ===== DATA CONTOH (dummy) =====
INSERT INTO keluarga (no_kk,kepala_keluarga,alamat,rt,rw) VALUES
('3276010101010001','Budi Santoso','Jl. Melati No. 5','01','02'),
('3276010101010002','Siti Rahayu','Jl. Mawar No. 12','03','02');

INSERT INTO penduduk (nik,nama,tempat_lahir,tanggal_lahir,jenis_kelamin,alamat,rt,rw,agama,status_kawin,pekerjaan,keluarga_id,hubungan) VALUES
('3276010101900001','Budi Santoso','Depok','1990-01-01','L','Jl. Melati No. 5','01','02','Islam','Kawin','Wiraswasta',1,'Kepala Keluarga'),
('3276014502920002','Ani Lestari','Bogor','1992-02-05','P','Jl. Melati No. 5','01','02','Islam','Kawin','Ibu Rumah Tangga',1,'Istri'),
('3276011003150003','Rafi Santoso','Depok','2015-03-10','L','Jl. Melati No. 5','01','02','Islam','Belum Kawin','Pelajar',1,'Anak'),
('3276016505850004','Siti Rahayu','Jakarta','1985-05-25','P','Jl. Mawar No. 12','03','02','Islam','Cerai Hidup','Guru',2,'Kepala Keluarga'),
('3276012008950005','Dedi Kurniawan','Bandung','1995-08-20','L','Jl. Kenanga No. 3','02','01','Islam','Belum Kawin','Karyawan Swasta',NULL,'');

-- Semua akun demo memakai password: password
INSERT INTO users (username,password,nama,role,penduduk_id) VALUES
('admin','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Petugas Desa','admin',NULL),
('warga','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Budi Santoso','masyarakat',1),
('warga2','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','Siti Rahayu','masyarakat',4),
('kades','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','H. Ahmad Fauzi','kades',NULL);

INSERT INTO jenis_surat (kode,nama,persyaratan,isian,isi_template) VALUES
('SKD','Surat Keterangan Domisili','KTP, Kartu Keluarga','lama_tinggal|Lama tinggal di alamat ini (contoh: 5 tahun)|text','Yang bertanda tangan di bawah ini, Kepala Desa, menerangkan bahwa:\n\nNama            : {{nama}}\nNIK             : {{nik}}\nTempat/Tgl Lahir: {{ttl}}\nJenis Kelamin   : {{jk}}\nPekerjaan       : {{pekerjaan}}\nAlamat          : {{alamat}}\nLama tinggal    : {{lama_tinggal}}\n\nBenar yang bersangkutan berdomisili di alamat tersebut. Surat ini dibuat untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.'),
('SKTM','Surat Keterangan Tidak Mampu','KTP, Kartu Keluarga, Surat pengantar RT/RW','penghasilan|Perkiraan penghasilan keluarga per bulan|uang\ntanggungan|Jumlah tanggungan keluarga (orang)|number','Yang bertanda tangan di bawah ini, Kepala Desa, menerangkan bahwa:\n\nNama            : {{nama}}\nNIK             : {{nik}}\nTempat/Tgl Lahir: {{ttl}}\nPekerjaan       : {{pekerjaan}}\nAlamat          : {{alamat}}\n\nBenar yang bersangkutan tergolong keluarga kurang mampu di wilayah kami, dengan penghasilan keluarga sekitar Rp {{penghasilan}} per bulan dan {{tanggungan}} orang tanggungan. Surat ini dibuat untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.'),
('SKU','Surat Keterangan Usaha','KTP, Kartu Keluarga, Foto tempat usaha','nama_usaha|Nama usaha|text\njenis_usaha|Jenis usaha (contoh: warung makan, bengkel)|text\nalamat_usaha|Alamat tempat usaha|text\nlama_usaha|Lama usaha berjalan (contoh: 2 tahun)|text','Yang bertanda tangan di bawah ini, Kepala Desa, menerangkan bahwa:\n\nNama            : {{nama}}\nNIK             : {{nik}}\nAlamat          : {{alamat}}\n\nBenar yang bersangkutan memiliki usaha:\nNama usaha      : {{nama_usaha}}\nJenis usaha     : {{jenis_usaha}}\nAlamat usaha    : {{alamat_usaha}}\nLama usaha      : {{lama_usaha}}\n\nSurat ini dibuat untuk keperluan: {{keperluan}}.\n\nDemikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.'),
('SP','Surat Pengantar','KTP, Kartu Keluarga','tujuan_instansi|Instansi atau pihak yang dituju|text','Yang bertanda tangan di bawah ini, Kepala Desa, menerangkan bahwa:\n\nNama            : {{nama}}\nNIK             : {{nik}}\nAlamat          : {{alamat}}\n\nAdalah benar warga desa kami dan memerlukan surat pengantar kepada {{tujuan_instansi}} untuk: {{keperluan}}.\n\nDemikian surat pengantar ini dibuat untuk dipergunakan sebagaimana mestinya.');


-- ===== TEMPLATE SURAT DESA KARANGPATRI (ditambahkan dari dokumen desa) =====
INSERT INTO jenis_surat (kode,nama,persyaratan,isian,isi_template) VALUES
('SKU','Surat Keterangan Usaha','KTP dan Kartu Keluarga','jenis_usaha|Jenis/Bidang Usaha|text','Yang bertanda tangan di bawah ini Kepala Desa Karangpatri Kecamatan Pebayuran Kabupaten Bekasi, menerangkan berdasarkan E-KTP dan Kartu Keluarga bahwa:\n\nNama                  : {{nama}}\nNIK                   : {{nik}}\nTempat/Tgl. Lahir     : {{ttl}}\nAlamat                : {{alamat}}\n\nDengan keterangan bahwa yang bersangkutan benar berdomisili/bertempat tinggal di {{alamat}} Desa Karangpatri, Kecamatan Pebayuran, Kabupaten Bekasi dan memiliki usaha:\n\nJenis/Bidang Usaha    : {{jenis_usaha}}\n\nDemikian Surat Keterangan Usaha ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.'),
('SKDU','Surat Keterangan Domisili Usaha','KTP dan Kartu Keluarga','nama_usaha|Nama usaha|text\njenis_usaha|Jenis/Bidang Usaha|text\nluas_usaha|Luas tempat usaha (contoh: 3.609 m2)|text\nalamat_usaha|Alamat usaha|textarea','Yang bertanda tangan di bawah ini Kepala Desa Karangpatri Kecamatan Pebayuran Kabupaten Bekasi, menerangkan bahwa:\n\nNama Usaha             : {{nama_usaha}}\nJenis/Bidang Usaha     : {{jenis_usaha}}\nLuas                   : {{luas_usaha}}\nAlamat Usaha           : {{alamat_usaha}}\n\nAdalah benar tempat usaha tersebut milik:\nNama                   : {{nama}}\nNIK                    : {{nik}}\nTempat/Tgl. Lahir      : {{ttl}}\nAlamat                 : {{alamat}}\n\nDemikian Surat Keterangan Domisili Usaha ini dibuat dengan sebenarnya agar dapat dipergunakan sebagaimana mestinya.'),
('NIKAH','Surat Numpang Nikah','KTP, Kartu Keluarga, dan dokumen persyaratan nikah','nama_pasangan|Nama calon pasangan perempuan|text\nortu_pasangan|Nama orang tua calon pasangan|text\nalamat_pasangan|Alamat calon pasangan|textarea','Yang bertanda tangan di bawah ini Kepala Desa Karangpatri menerangkan bahwa:\n\nNama Lengkap                 : {{nama}}\nNomor Induk Kependudukan     : {{nik}}\nJenis Kelamin                : {{jk}}\nTempat dan Tanggal Lahir     : {{ttl}}\nKewarganegaraan              : INDONESIA\nAgama                        : {{agama}}\nStatus                       : {{status_kawin}}\nPekerjaan                    : {{pekerjaan}}\nAlamat                       : {{alamat}}\n\nBahwa nama tersebut benar warga/penduduk Desa Karangpatri yang datang memohon rekomendasi NUMPANG NIKAH.\n\nDengan seorang perempuan:\nNama                         : {{nama_pasangan}}\nAnak dari                    : {{ortu_pasangan}}\nAlamat                       : {{alamat_pasangan}}\n\nDemikian surat keterangan ini dibuat dengan sebenar-benarnya agar dapat dipergunakan sebagaimana mestinya.')
ON DUPLICATE KEY UPDATE nama=VALUES(nama), persyaratan=VALUES(persyaratan), isian=VALUES(isian), isi_template=VALUES(isi_template);

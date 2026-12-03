-- ==========================================================================
-- DATABASE LENGKAP · Laboratorium Perilaku BRIN (install + revisi tambahan)
-- Aman diimpor ke database yang masih berisi tabel lama: semua tabel dihapus lalu dibuat ulang.
-- Cara: phpMyAdmin → pilih database → tab Import → pilih file ini → Go. Cukup SATU kali.
-- Login awal: username superadmin | password Admin12345 | kode rahasia 123456 (segera ganti)
-- ==========================================================================
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS users;
DROP TABLE IF EXISTS rooms;
DROP TABLE IF EXISTS equipment;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS booking_items;
DROP TABLE IF EXISTS notifications;
DROP TABLE IF EXISTS activity_log;
DROP TABLE IF EXISTS equipment_loans;
DROP TABLE IF EXISTS equipment_loan_items;
DROP TABLE IF EXISTS news;
DROP TABLE IF EXISTS site_content;
DROP TABLE IF EXISTS researchers;
DROP TABLE IF EXISTS documents;
DROP TABLE IF EXISTS reports;
DROP TABLE IF EXISTS models;
DROP TABLE IF EXISTS stat_datasets;
DROP TABLE IF EXISTS studies;
DROP TABLE IF EXISTS study_participants;
DROP TABLE IF EXISTS trainings;
DROP TABLE IF EXISTS training_registrations;
DROP TABLE IF EXISTS homepage_slides;
DROP TABLE IF EXISTS popup_posters;
SET FOREIGN_KEY_CHECKS=1;

-- ================================================================
-- INSTALASI LENGKAP DATABASE brin_lab (dari nol)
-- Versi InfinityFree: tanpa DROP/CREATE DATABASE/USE. Import ke database yang sudah dibuat di panel.

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  role ENUM('external','admin','superadmin') NOT NULL DEFAULT 'external',
  username VARCHAR(50) NOT NULL UNIQUE,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  secret_hash VARCHAR(255) NULL,            -- kode rahasia (khusus internal)
  name VARCHAR(120) NOT NULL,
  phone VARCHAR(20) NULL,
  address TEXT NULL,
  nik_enc TEXT NULL,                        -- NIK terenkripsi AES-256
  nik_hash CHAR(64) NULL UNIQUE,            -- untuk cek duplikat
  is_blocked TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE rooms (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  type VARCHAR(50) NOT NULL,
  description TEXT,
  includes TEXT,                            -- perlengkapan bawaan ruangan
  capacity INT NOT NULL DEFAULT 10,
  open_time TIME NOT NULL DEFAULT '08:00:00',
  close_time TIME NOT NULL DEFAULT '16:00:00',
  status ENUM('tersedia','maintenance') NOT NULL DEFAULT 'tersedia'
);

CREATE TABLE equipment (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  stock INT NOT NULL DEFAULT 1,
  status ENUM('tersedia','maintenance','rusak') NOT NULL DEFAULT 'tersedia'
);

CREATE TABLE bookings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code CHAR(12) NOT NULL UNIQUE,            -- isi QR (token acak)
  user_id INT NOT NULL,
  room_id INT NOT NULL,
  date DATE NOT NULL,                       -- tanggal mulai
  date_end DATE NOT NULL,                   -- tanggal selesai (sama dengan date untuk booking 1 hari)
  start_time TIME NOT NULL,
  end_time TIME NOT NULL,
  purpose VARCHAR(255) NOT NULL,
  people INT NOT NULL DEFAULT 1,
  letter_file VARCHAR(255) NULL,
  proposal_file VARCHAR(255) NULL,          -- wajib untuk booking lebih dari 1 hari
  status ENUM('menunggu','disetujui','disetujui_sebagian','ditolak','berlangsung','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu',
  auto_approved TINYINT(1) NOT NULL DEFAULT 0,
  reject_reason VARCHAR(255) NULL,
  decided_by INT NULL,
  checkin_at DATETIME NULL,
  checkout_at DATETIME NULL,
  condition_note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id),
  FOREIGN KEY (room_id) REFERENCES rooms(id),
  INDEX (room_id, date)
);

CREATE TABLE booking_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  booking_id INT NOT NULL,
  equipment_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  approved TINYINT(1) NULL,                 -- NULL=menunggu, 1=disetujui, 0=ditolak
  FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
  FOREIGN KEY (equipment_id) REFERENCES equipment(id)
);

CREATE TABLE notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  message VARCHAR(255) NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE activity_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  detail VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);



-- ===== migrasi BCD digabung (Tahap B, C, D) =====
-- Migrasi Tahap B, C, D. Jalankan SEKALI di MySQL Workbench (setelah migrate_A.sql).
-- Untuk instalasi baru, cukup import schema.sql (sudah memuat semua ini).

-- ===== B. Alat: kategori, foto, detail =====
ALTER TABLE equipment
  ADD COLUMN category ENUM('tambahan','lapangan','software') NOT NULL DEFAULT 'tambahan' AFTER name,
  ADD COLUMN description TEXT NULL,
  ADD COLUMN photo VARCHAR(255) NULL;
ALTER TABLE rooms ADD COLUMN photo VARCHAR(255) NULL;

-- ===== B. Peminjaman alat lapangan (alur sendiri) =====
CREATE TABLE equipment_loans (
  id INT AUTO_INCREMENT PRIMARY KEY,
  code CHAR(12) NOT NULL UNIQUE,
  user_id INT NOT NULL,
  date_from DATE NOT NULL,
  date_to DATE NOT NULL,
  purpose VARCHAR(255) NOT NULL,
  letter_file VARCHAR(255) NOT NULL,
  status ENUM('menunggu','disetujui','ditolak','diserahkan','dikembalikan','dibatalkan') NOT NULL DEFAULT 'menunggu',
  reject_reason VARCHAR(255) NULL,
  decided_by INT NULL,
  given_at DATETIME NULL,
  returned_at DATETIME NULL,
  condition_note VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);
CREATE TABLE equipment_loan_items (
  id INT AUTO_INCREMENT PRIMARY KEY,
  loan_id INT NOT NULL,
  equipment_id INT NOT NULL,
  qty INT NOT NULL DEFAULT 1,
  FOREIGN KEY (loan_id) REFERENCES equipment_loans(id) ON DELETE CASCADE,
  FOREIGN KEY (equipment_id) REFERENCES equipment(id)
);

-- ===== C. Konten yang dikelola admin =====
CREATE TABLE news (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  category VARCHAR(40) NOT NULL DEFAULT 'Pengumuman',
  summary VARCHAR(300) NULL,
  body TEXT NULL,
  image VARCHAR(255) NULL,
  published_at DATETIME NOT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1
);
CREATE TABLE site_content (
  k VARCHAR(60) PRIMARY KEY,
  label VARCHAR(120) NOT NULL,
  v TEXT NULL
);
CREATE TABLE researchers (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  position VARCHAR(120) NULL,
  center VARCHAR(150) NULL,
  photo VARCHAR(255) NULL,
  bio TEXT NULL,
  sort_order INT NOT NULL DEFAULT 0
);
CREATE TABLE documents (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description VARCHAR(300) NULL,
  file VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE reports (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  message TEXT NOT NULL,
  status ENUM('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ===== D. Halaman riset dan pelatihan =====
CREATE TABLE models (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  domain VARCHAR(100) NULL,
  description TEXT NULL,
  method TEXT NULL,
  reference VARCHAR(255) NULL,
  file VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE stat_datasets (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  year INT NULL,
  source VARCHAR(200) NULL,
  file VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE studies (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  requirements TEXT NULL,
  mode VARCHAR(80) NULL,
  location VARCHAR(150) NULL,
  reward VARCHAR(150) NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  quota INT NOT NULL DEFAULT 0,
  status ENUM('buka','tutup') NOT NULL DEFAULT 'buka',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE study_participants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  study_id INT NOT NULL,
  user_id INT NOT NULL,
  consent TINYINT(1) NOT NULL DEFAULT 0,
  status ENUM('menunggu','diterima','ditolak') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_study_user (study_id, user_id),
  FOREIGN KEY (study_id) REFERENCES studies(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)
);
CREATE TABLE trainings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(200) NOT NULL,
  description TEXT NULL,
  syllabus TEXT NULL,
  start_date DATE NULL,
  end_date DATE NULL,
  location VARCHAR(150) NULL,
  quota INT NOT NULL DEFAULT 0,
  status ENUM('buka','tutup') NOT NULL DEFAULT 'buka',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE training_registrations (
  id INT AUTO_INCREMENT PRIMARY KEY,
  training_id INT NOT NULL,
  user_id INT NOT NULL,
  status ENUM('menunggu','diterima','ditolak') NOT NULL DEFAULT 'menunggu',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_training_user (training_id, user_id),
  FOREIGN KEY (training_id) REFERENCES trainings(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

-- ===== Isi awal (placeholder; admin mengubahnya lewat dashboard) =====
INSERT INTO site_content (k, label, v) VALUES
('sejarah_brin',  'Sejarah BRIN',                 '(sejarah BRIN akan diisi oleh pihak BRIN)'),
('sejarah_lab',   'Sejarah Laboratorium OR TKPEKM', '(sejarah laboratorium akan diisi oleh pihak BRIN)'),
('visi',          'Visi',                         '(visi akan diisi oleh pihak BRIN)'),
('misi',          'Misi (satu poin per baris)',   '(misi akan diisi oleh pihak BRIN)'),
('kontak_alamat', 'Kontak: alamat',               '(alamat laboratorium akan diisi oleh pihak BRIN)'),
('kontak_email',  'Kontak: email',                '(email resmi akan diisi oleh pihak BRIN)'),
('kontak_telepon','Kontak: telepon',              '(nomor kontak akan diisi oleh pihak BRIN)'),
('kontak_jam',    'Kontak: jam layanan',          '(jam operasional akan diisi oleh pihak BRIN)');

INSERT INTO news (title, category, summary, published_at) VALUES
('Layanan laboratorium perilaku dibuka untuk pengguna riset', 'Pengumuman', 'Ruang riset kini dapat dipinjam oleh peneliti, mahasiswa, dosen, dan masyarakat.', '2026-11-03 09:00:00'),
('Jadwal peminjaman ruang riset diperbarui untuk periode berikutnya', 'Jadwal', 'Cek kalender ketersediaan sebelum mengajukan peminjaman.', '2026-10-28 09:00:00'),
('Panduan pemanfaatan ruang riset perilaku dan sosial-ekonomi', 'Panduan', 'Ringkasan tata cara peminjaman ruang dan alat.', '2026-10-15 09:00:00');

-- ===== Data contoh (ubah/hapus lewat Dashboard Admin; tidak perlu membuka SQL) =====
INSERT INTO rooms (name,type,description,includes,capacity,open_time,close_time) VALUES
('Ruang Eksperimen Perilaku','Eksperimen','Ruang untuk eksperimen perilaku, observasi, dan pengumpulan data.','Meja dan kursi eksperimen (sesuaikan dengan kondisi ruangan sebenarnya)',12,'08:00:00','16:00:00'),
('Ruang Diskusi dan FGD','Diskusi','Ruang untuk focus group discussion dan wawancara kelompok.','Meja diskusi, papan tulis (sesuaikan dengan kondisi ruangan sebenarnya)',15,'08:00:00','16:00:00'),
('Ruang Komputer','Komputer','Ruang komputer untuk analisis dan pengolahan data riset.','Komputer dan software analisis data (sesuaikan dengan kondisi ruangan sebenarnya)',20,'08:00:00','16:00:00');
INSERT INTO equipment (name,category,stock,description) VALUES
('Laptop','tambahan',5,'Data contoh. Ubah lewat dashboard admin.'),
('Perekam Audio','tambahan',4,'Data contoh. Ubah lewat dashboard admin.'),
('Kamera','tambahan',3,'Data contoh. Ubah lewat dashboard admin.'),
('Proyektor','tambahan',2,'Data contoh. Ubah lewat dashboard admin.'),
('Tablet Survei','lapangan',6,'Data contoh. Ubah lewat dashboard admin.'),
('Perekam Suara Lapangan','lapangan',4,'Data contoh. Ubah lewat dashboard admin.'),
('SPSS','software',10,'Data contoh. Ubah lewat dashboard admin.'),
('R dan RStudio','software',20,'Data contoh. Ubah lewat dashboard admin.');

-- ===== Akun super admin awal =====
-- username: superadmin | password: Admin12345 | kode rahasia: 123456   (SEGERA diganti setelah login pertama)
INSERT INTO users (role,username,email,password_hash,secret_hash,name) VALUES
('superadmin','superadmin','admin@lab.local',
 '$2y$10$/0pNskORsMKgURmfwIzVrej8vp8hQAzSz0N/rXrteUNnkSnmcOp8a',
 '$2y$10$HR/3lACydQOfnYdUJtz3N.MfxIM7Oe4ckyJYi8y.4Z3roP69wZSua',
 'Super Admin');

-- ===== Tambahan revisi UI: galeri homepage dan poster popup =====
CREATE TABLE IF NOT EXISTS homepage_slides (
 id INT AUTO_INCREMENT PRIMARY KEY, image VARCHAR(255) NOT NULL, caption VARCHAR(200) NULL,
 sort_order INT NOT NULL DEFAULT 0, is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
CREATE TABLE IF NOT EXISTS popup_posters (
 id INT AUTO_INCREMENT PRIMARY KEY, image VARCHAR(255) NOT NULL, title VARCHAR(200) NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1, start_at DATETIME NULL, end_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);


-- ===== Revisi tambahan: galeri dan popup =====
-- Jalankan setelah database utama project BRIN diimpor.
-- Menyiapkan tabel galeri dan popup, lalu memasukkan foto contoh yang sudah disertakan.
CREATE TABLE IF NOT EXISTS homepage_slides (
 id INT AUTO_INCREMENT PRIMARY KEY,
 image VARCHAR(255) NOT NULL,
 caption VARCHAR(200) NULL,
 sort_order INT NOT NULL DEFAULT 0,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS popup_posters (
 id INT AUTO_INCREMENT PRIMARY KEY,
 image VARCHAR(255) NOT NULL,
 title VARCHAR(200) NOT NULL,
 is_active TINYINT(1) NOT NULL DEFAULT 1,
 start_at DATETIME NULL,
 end_at DATETIME NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed galeri hanya jika tabel masih kosong, agar tidak menggandakan data saat diimpor ulang.
INSERT INTO homepage_slides (image, caption, sort_order, is_active)
SELECT 'brin_kegiatan_auditorium.webp', 'Kegiatan dan forum ilmiah BRIN', 1, 1
WHERE NOT EXISTS (SELECT 1 FROM homepage_slides);
INSERT INTO homepage_slides (image, caption, sort_order, is_active)
SELECT 'brin_gedung_logo.webp', 'Gedung Badan Riset dan Inovasi Nasional', 2, 1
WHERE (SELECT COUNT(*) FROM homepage_slides) = 1
 AND NOT EXISTS (SELECT 1 FROM homepage_slides WHERE image='brin_gedung_logo.webp');
INSERT INTO homepage_slides (image, caption, sort_order, is_active)
SELECT 'brin_gedung_utama.webp', 'Fasilitas dan lingkungan BRIN', 3, 1
WHERE NOT EXISTS (SELECT 1 FROM homepage_slides WHERE image='brin_gedung_utama.webp');

-- Poster pemagangan menjadi contoh popup aktif pertama.
INSERT INTO popup_posters (image, title, is_active, start_at, end_at)
SELECT 'poster_magang_batch3_2026.webp', 'Pengumuman Pemagangan Lulusan Perguruan Tinggi Batch 3 Tahun Anggaran 2026', 1, NULL, NULL
WHERE NOT EXISTS (SELECT 1 FROM popup_posters);

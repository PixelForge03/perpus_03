-- =====================================================
-- DATABASE: db_perpustakaan
-- Sistem Informasi Perpustakaan Kampus
-- Tema: Black & Gold
-- =====================================================

CREATE DATABASE IF NOT EXISTS db_perpustakaan CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_perpustakaan;

-- ─── TABEL USERS (Admin & Petugas) ───
CREATE TABLE users (
    id_user INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin','petugas') NOT NULL DEFAULT 'petugas',
    foto VARCHAR(255) DEFAULT 'default.png',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── TABEL MAHASISWA ───
CREATE TABLE mahasiswa (
    id_mahasiswa INT AUTO_INCREMENT PRIMARY KEY,
    nim VARCHAR(20) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    no_hp VARCHAR(20),
    fakultas VARCHAR(100),
    prodi VARCHAR(100),
    foto VARCHAR(255) DEFAULT 'default.png',
    status ENUM('aktif','nonaktif') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── TABEL KATEGORI ───
CREATE TABLE kategori (
    id_kategori INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori VARCHAR(100) NOT NULL,
    deskripsi TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── TABEL BUKU ───
CREATE TABLE buku (
    id_buku INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(200) NOT NULL,
    penulis VARCHAR(100) NOT NULL,
    penerbit VARCHAR(100),
    tahun_terbit YEAR,
    isbn VARCHAR(20) UNIQUE,
    stok INT NOT NULL DEFAULT 0,
    stok_tersedia INT NOT NULL DEFAULT 0,
    cover VARCHAR(255) DEFAULT 'default.jpg',
    deskripsi TEXT,
    id_kategori INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_kategori) REFERENCES kategori(id_kategori) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ─── TABEL PEMINJAMAN ───
CREATE TABLE peminjaman (
    id_peminjaman INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa INT NOT NULL,
    tanggal_pengajuan DATE NOT NULL,
    tanggal_pinjam DATE,
    tanggal_jatuh_tempo DATE,
    status ENUM('menunggu','disetujui','ditolak','dikembalikan') DEFAULT 'menunggu',
    catatan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── TABEL DETAIL PEMINJAMAN ───
CREATE TABLE detail_peminjaman (
    id_detail INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL,
    id_buku INT NOT NULL,
    jumlah INT NOT NULL DEFAULT 1,
    FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES buku(id_buku) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── TABEL PENGEMBALIAN ───
CREATE TABLE pengembalian (
    id_pengembalian INT AUTO_INCREMENT PRIMARY KEY,
    id_peminjaman INT NOT NULL UNIQUE,
    tanggal_kembali DATE NOT NULL,
    terlambat INT DEFAULT 0,
    denda DECIMAL(10,2) DEFAULT 0,
    keterangan TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_peminjaman) REFERENCES peminjaman(id_peminjaman) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── TABEL WISHLIST ───
CREATE TABLE wishlist (
    id_wishlist INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa INT NOT NULL,
    id_buku INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_wishlist (id_mahasiswa, id_buku),
    FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa) ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES buku(id_buku) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── TABEL RESERVASI ───
CREATE TABLE reservasi (
    id_reservasi INT AUTO_INCREMENT PRIMARY KEY,
    id_mahasiswa INT NOT NULL,
    id_buku INT NOT NULL,
    tanggal_reservasi DATE NOT NULL,
    status ENUM('menunggu','aktif','selesai','dibatalkan') DEFAULT 'menunggu',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_mahasiswa) REFERENCES mahasiswa(id_mahasiswa) ON DELETE CASCADE,
    FOREIGN KEY (id_buku) REFERENCES buku(id_buku) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─────────────────────────────────────────
-- DATA AWAL
-- ─────────────────────────────────────────

-- Admin default (password: admin123)
INSERT INTO users (nama, username, password, role) VALUES
('Administrator', 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Petugas Satu', 'petugas1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'petugas');

-- Kategori buku
INSERT INTO kategori (nama_kategori, deskripsi) VALUES
('Teknologi Informasi', 'Buku seputar pemrograman, jaringan, dan TI'),
('Matematika', 'Buku matematika dasar hingga lanjut'),
('Bahasa & Sastra', 'Buku bahasa Indonesia, Inggris, dan sastra'),
('Ekonomi & Bisnis', 'Buku manajemen, akuntansi, dan ekonomi'),
('Ilmu Sosial', 'Buku sosiologi, psikologi, dan ilmu sosial'),
('Teknik', 'Buku teknik sipil, elektro, dan mesin'),
('Kedokteran', 'Buku ilmu kesehatan dan kedokteran'),
('Hukum', 'Buku hukum dan perundang-undangan');

-- Buku contoh
INSERT INTO buku (judul, penulis, penerbit, tahun_terbit, isbn, stok, stok_tersedia, id_kategori) VALUES
('Pemrograman PHP Modern', 'Budi Raharjo', 'Informatika', 2022, '978-602-1234-01-1', 5, 5, 1),
('Basis Data MySQL Lengkap', 'Fathansyah', 'Informatika', 2021, '978-602-1234-02-2', 3, 3, 1),
('Algoritma & Pemrograman', 'Thomas Cormen', 'MIT Press', 2020, '978-602-1234-03-3', 4, 4, 1),
('Kalkulus Dasar', 'James Stewart', 'Erlangga', 2019, '978-602-1234-04-4', 6, 6, 2),
('Manajemen Keuangan', 'Eugene Brigham', 'Salemba', 2021, '978-602-1234-05-5', 3, 3, 4),
('Hukum Perdata Indonesia', 'Subekti', 'Pradnya Paramita', 2018, '978-602-1234-06-6', 2, 2, 8);

-- Mahasiswa contoh (password: mhs123)
INSERT INTO mahasiswa (nim, nama, email, password, no_hp, fakultas, prodi) VALUES
('2021001', 'Ahmad Fauzi', 'ahmad@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567890', 'Teknik', 'Informatika'),
('2021002', 'Siti Rahayu', 'siti@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '081234567891', 'Ekonomi', 'Manajemen');

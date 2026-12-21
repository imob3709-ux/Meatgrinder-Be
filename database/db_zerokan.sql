CREATE DATABASE IF NOT EXISTS db_zerokan CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_zerokan;

DROP TABLE IF EXISTS tb_donasi;
DROP TABLE IF EXISTS tb_game_gambar;
DROP TABLE IF EXISTS tb_game;
DROP TABLE IF EXISTS tb_studio;
DROP TABLE IF EXISTS tb_users;

CREATE TABLE tb_users (
  id_user INT NOT NULL AUTO_INCREMENT,
  nama VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  api_token VARCHAR(64) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_user),
  UNIQUE KEY uk_email (email),
  UNIQUE KEY uk_token (api_token)
) ENGINE=InnoDB;

CREATE TABLE tb_studio (
  id_studio INT NOT NULL AUTO_INCREMENT,
  id_user INT NULL,
  nama_studio VARCHAR(60) NOT NULL,
  deskripsi VARCHAR(500) NOT NULL DEFAULT '',
  logo_path VARCHAR(255) NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_studio),
  UNIQUE KEY uk_studio_user (id_user),
  UNIQUE KEY uk_nama_studio (nama_studio),
  CONSTRAINT fk_studio_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE tb_game (
  id_game INT NOT NULL AUTO_INCREMENT,
  id_studio INT NOT NULL,
  judul_game VARCHAR(50) NOT NULL,
  genre VARCHAR(20) NOT NULL,
  harga_game INT NOT NULL DEFAULT 0,
  deskripsi TEXT NOT NULL,
  rating DECIMAL(2,1) NOT NULL DEFAULT 0.0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_game),
  KEY idx_game_studio (id_studio),
  CONSTRAINT fk_game_studio FOREIGN KEY (id_studio) REFERENCES tb_studio (id_studio) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_game_gambar (
  id_gambar INT NOT NULL AUTO_INCREMENT,
  id_game INT NOT NULL,
  path VARCHAR(255) NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_gambar),
  KEY idx_gambar_game (id_game),
  CONSTRAINT fk_gambar_game FOREIGN KEY (id_game) REFERENCES tb_game (id_game) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tb_donasi (
  id_donasi INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  nominal INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_donasi),
  KEY idx_donasi_user (id_user),
  CONSTRAINT fk_donasi_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO tb_studio (nama_studio, deskripsi) VALUES
('Studio Garuda Kecil', 'Studio contoh untuk data awal.'),
('Dapur Piksel', 'Studio contoh untuk data awal.'),
('Warung Kode', 'Studio contoh untuk data awal.');

INSERT INTO tb_game (id_studio, judul_game, genre, harga_game, deskripsi, rating) VALUES
(1, 'Lorong Senyap', 'Horor', 15000, 'Jelajahi sekolah tua di tengah malam. Tidak ada senjata, hanya senter dan keberanianmu.', 4.6),
(2, 'Kucing Pelompat', 'Platformer', 0, 'Bantu si kucing oren melompati atap-atap kota untuk mengejar ikan terakhir.', 4.3),
(3, 'Teka-Teki Kopi', 'Puzzle', 12000, 'Susun biji kopi, gula, dan susu menjadi pesanan yang tepat sebelum pelanggan pergi.', 4.1),
(1, 'Legenda Nusa', 'RPG', 40000, 'RPG petualangan bertema cerita rakyat Nusantara dengan pertarungan giliran.', 4.8);

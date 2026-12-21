USE db_zerokan;

CREATE TABLE IF NOT EXISTS tb_fcm_token (
  id_fcm INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  fcm_token VARCHAR(512) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_fcm),
  UNIQUE KEY uk_fcm_token (fcm_token),
  KEY idx_fcm_user (id_user),
  CONSTRAINT fk_fcm_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_notifikasi (
  id_notifikasi INT NOT NULL AUTO_INCREMENT,
  id_user INT NULL,
  jenis VARCHAR(20) NOT NULL,
  judul VARCHAR(100) NOT NULL,
  isi VARCHAR(255) NOT NULL,
  id_game INT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_notifikasi),
  KEY idx_notifikasi_user (id_user),
  CONSTRAINT fk_notifikasi_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS tb_unduhan (
  id_unduhan INT NOT NULL AUTO_INCREMENT,
  id_user INT NOT NULL,
  id_game INT NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_unduhan),
  UNIQUE KEY uk_unduhan (id_user, id_game),
  CONSTRAINT fk_unduhan_user FOREIGN KEY (id_user) REFERENCES tb_users (id_user) ON DELETE CASCADE,
  CONSTRAINT fk_unduhan_game FOREIGN KEY (id_game) REFERENCES tb_game (id_game) ON DELETE CASCADE
) ENGINE=InnoDB;

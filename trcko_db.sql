-- ============================================================
--  Trčko dostava — MySQL šema
--  Uvezi u phpMyAdmin (ili pokreni iz konzole)
-- ============================================================

CREATE DATABASE IF NOT EXISTS trcko_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE trcko_db;

-- ---------- KORISNICI ----------
CREATE TABLE IF NOT EXISTS users (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  ime             VARCHAR(120)  NOT NULL,
  email           VARCHAR(190)  NOT NULL UNIQUE,
  password        VARCHAR(255)  NOT NULL,             -- hash (password_hash)
  telefon         VARCHAR(40)   DEFAULT NULL,
  tip_korisnika   ENUM('kupac','dostavljac') NOT NULL DEFAULT 'kupac',
  created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- PORUDŽBINE ----------
CREATE TABLE IF NOT EXISTS orders (
  id              INT AUTO_INCREMENT PRIMARY KEY,
  kupac_id        INT           NOT NULL,
  dostavljac_id   INT           DEFAULT NULL,
  adresa          VARCHAR(255)  NOT NULL,
  napomena        VARCHAR(255)  DEFAULT NULL,
  ukupno          DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  status          ENUM('primljeno','priprema','u_dostavi','dostavljeno','otkazano')
                                NOT NULL DEFAULT 'primljeno',
  created_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_orders_status (status),
  CONSTRAINT fk_orders_kupac
      FOREIGN KEY (kupac_id)      REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_orders_dostavljac
      FOREIGN KEY (dostavljac_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------- STAVKE PORUDŽBINE ----------
CREATE TABLE IF NOT EXISTS order_items (
  id          INT AUTO_INCREMENT PRIMARY KEY,
  order_id    INT           NOT NULL,
  naziv       VARCHAR(150)  NOT NULL,
  cena        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  kolicina    INT           NOT NULL DEFAULT 1,
  CONSTRAINT fk_items_order
      FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

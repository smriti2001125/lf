-- ============================================================
-- Copenhagen Central Mall — Lost & Found System
-- Full Database Setup
-- Run this in phpMyAdmin > SQL tab
-- ============================================================

CREATE DATABASE IF NOT EXISTS lost_found_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lost_found_db;

CREATE TABLE IF NOT EXISTS users (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100) NOT NULL,
    email            VARCHAR(100) UNIQUE NOT NULL,
    password         VARCHAR(255) NOT NULL,
    role             ENUM('user','admin') DEFAULT 'user',
    reset_token      VARCHAR(64)  DEFAULT NULL,
    reset_token_exp  DATETIME     DEFAULT NULL,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS items (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    user_id          INT,
    type             ENUM('lost','found') NOT NULL,
    title            VARCHAR(150) NOT NULL,
    category         VARCHAR(100),
    description      TEXT,
    location         VARCHAR(150),
    date_occurred    DATE,
    image            VARCHAR(255),
    status           ENUM('open','matched','closed') DEFAULT 'open',
    hidden_color     VARCHAR(120),
    hidden_brand     VARCHAR(120),
    hidden_marks     TEXT,
    hidden_location  VARCHAR(200),
    latitude         DECIMAL(10,8),
    longitude        DECIMAL(11,8),
    returned_at      DATETIME,
    created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
);

CREATE TABLE IF NOT EXISTS matches (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    lost_id    INT,
    found_id   INT,
    score      INT DEFAULT 0,
    status     ENUM('pending','confirmed','rejected') DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (lost_id)  REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (found_id) REFERENCES items(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS claims (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    item_id      INT NOT NULL,
    claimant_id  INT NOT NULL,
    ans_color    VARCHAR(120),
    ans_brand    VARCHAR(120),
    ans_marks    TEXT,
    ans_location VARCHAR(200),
    statement    TEXT,
    proof_file   VARCHAR(255),
    status       ENUM('pending','approved','rejected') DEFAULT 'pending',
    admin_note   TEXT,
    reviewed_at  DATETIME,
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id)     REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (claimant_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT NOT NULL,
    message    TEXT NOT NULL,
    is_read    TINYINT(1) DEFAULT 0,
    link       VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS stories (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT,
    item_id    INT,
    story      TEXT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE SET NULL
);

-- Default accounts (password for all: password)
INSERT IGNORE INTO users (name, email, password, role) VALUES
('Admin', 'admin@lostandfound.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Alice Smith', 'alice@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user'),
('Bob Jones', 'bob@example.com',
 '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

-- Sample items
INSERT IGNORE INTO items (user_id,type,title,category,description,location,date_occurred,hidden_color,hidden_brand,hidden_marks,hidden_location,latitude,longitude) VALUES
(2,'lost','Black Leather Wallet','Wallet/Purse','A black wallet last seen near the food court.','Food Court, Level 1','2026-04-20','Matte black with scuff on corner','Fossil','Initials J.K. scratched inside','Under table 4, near the window',55.6761,12.5683),
(3,'found','Black Wallet','Wallet/Purse','Found a black wallet near the main entrance.','Main Entrance, Ground Floor','2026-04-21','Dark black leather','Fossil brand','Small scratch on front corner','Near the entrance door on the floor',55.6762,12.5685),
(2,'lost','Blue Nokia Phone','Phone','Blue Nokia phone with cracked screen protector.','Parking Level B1','2026-04-22','Dark blue with silver trim','Nokia 3310','Crack in screen protector, red sticker','Left on table near the lift',55.6755,12.5670);

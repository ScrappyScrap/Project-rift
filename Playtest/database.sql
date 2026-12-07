-- MySQL / MariaDB — εισαγωγή μέσω HeidiSQL ή phpMyAdmin.
CREATE DATABASE IF NOT EXISTS playtest_db
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE playtest_db;

CREATE TABLE IF NOT EXISTS playtests (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    game_name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    capacity INT UNSIGNED NOT NULL CHECK (capacity > 0)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS registrations (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    playtest_id INT UNSIGNED NOT NULL,
    nickname VARCHAR(24) NOT NULL,
    email VARCHAR(254) NOT NULL,
    platform ENUM('PC', 'PlayStation', 'Xbox') NOT NULL,
    experience ENUM('beginner', 'casual', 'experienced') NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_playtest FOREIGN KEY (playtest_id) REFERENCES playtests(id),
    CONSTRAINT uq_playtest_email UNIQUE (playtest_id, email)
) ENGINE=InnoDB;

-- Αρχικό playtest. Δεν διαγράφει υπάρχουσες εγγραφές.
INSERT INTO playtests (id, game_name, description, capacity)
VALUES (1, 'PROJECT RIFT', 'Ένα sci-fi action adventure σε έναν κόσμο που καταρρέει.', 50)
ON DUPLICATE KEY UPDATE id = 1;

-- Ενδεικτικά ερωτήματα για την παρουσίαση:
-- SELECT * FROM playtests;
-- SELECT nickname, platform, created_at FROM registrations ORDER BY id DESC;
-- SELECT COUNT(*) AS registered FROM registrations WHERE playtest_id = 1;

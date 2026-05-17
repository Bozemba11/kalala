-- ============================================================
-- ARDHI UNIVERSITY LOST AND FOUND SYSTEM
-- Database Schema — MySQL 8.x
-- ============================================================

CREATE DATABASE IF NOT EXISTS aru_lost_found CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE aru_lost_found;

-- ─── USERS ──────────────────────────────────────────────────
CREATE TABLE users (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    full_name   VARCHAR(100) NOT NULL,
    email       VARCHAR(150) NOT NULL UNIQUE,
    password    VARCHAR(255) NOT NULL,             -- bcrypt hash
    student_id  VARCHAR(30)  DEFAULT NULL,
    phone       VARCHAR(20)  DEFAULT NULL,
    role        ENUM('student','staff','security','admin') NOT NULL DEFAULT 'student',
    is_active   TINYINT(1)   NOT NULL DEFAULT 1,
    created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ─── CATEGORIES ─────────────────────────────────────────────
CREATE TABLE categories (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(60) NOT NULL,
    icon  VARCHAR(40) NOT NULL DEFAULT 'ti-tag'  -- Tabler icon class
) ENGINE=InnoDB;

INSERT INTO categories (name, icon) VALUES
('Electronics',        'ti-device-mobile'),
('Documents & ID',     'ti-id'),
('Clothing',           'ti-shirt'),
('Keys',               'ti-key'),
('Bags & Luggage',     'ti-backpack'),
('Books & Stationery', 'ti-book'),
('Money & Wallet',     'ti-wallet'),
('Accessories',        'ti-sunglasses'),
('Other',              'ti-package');

-- ─── CAMPUS LOCATIONS ───────────────────────────────────────
CREATE TABLE locations (
    id    INT AUTO_INCREMENT PRIMARY KEY,
    name  VARCHAR(80) NOT NULL
) ENGINE=InnoDB;

INSERT INTO locations (name) VALUES
('Main Library'),
('Canteen / Cafeteria'),
('Lecture Hall A'),
('Lecture Hall B'),
('Lecture Hall C'),
('Engineering Block'),
('Administration Block'),
('Computer Labs'),
('Sports Ground'),
('Student Hostels'),
('Main Gate / Security Post'),
('Parking Area'),
('Open Grounds'),
('Other');

-- ─── ITEMS ──────────────────────────────────────────────────
CREATE TABLE items (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    user_id      INT          NOT NULL,
    type         ENUM('lost','found') NOT NULL,
    category_id  INT          NOT NULL,
    location_id  INT          NOT NULL,
    title        VARCHAR(120) NOT NULL,
    description  TEXT         NOT NULL,
    date_occurred DATE        NOT NULL,
    image_path   VARCHAR(255) DEFAULT NULL,
    status       ENUM('open','claimed','resolved','archived') NOT NULL DEFAULT 'open',
    created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(id)     ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id),
    FOREIGN KEY (location_id) REFERENCES locations(id)
) ENGINE=InnoDB;

-- ─── CLAIMS ─────────────────────────────────────────────────
CREATE TABLE claims (
    id                 INT AUTO_INCREMENT PRIMARY KEY,
    item_id            INT          NOT NULL,
    claimant_id        INT          NOT NULL,
    proof_description  TEXT         NOT NULL,
    proof_image        VARCHAR(255) DEFAULT NULL,
    status             ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reference_code     VARCHAR(20)  DEFAULT NULL,        -- generated on approval
    admin_note         TEXT         DEFAULT NULL,
    created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (item_id)       REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (claimant_id)   REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── NOTIFICATIONS ──────────────────────────────────────────
CREATE TABLE notifications (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    user_id    INT          NOT NULL,
    message    TEXT         NOT NULL,
    link       VARCHAR(255) DEFAULT NULL,
    is_read    TINYINT(1)   NOT NULL DEFAULT 0,
    created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── MATCH LOG (for notification deduplication) ─────────────
CREATE TABLE match_log (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    lost_item_id  INT NOT NULL,
    found_item_id INT NOT NULL,
    notified_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_match (lost_item_id, found_item_id),
    FOREIGN KEY (lost_item_id)  REFERENCES items(id) ON DELETE CASCADE,
    FOREIGN KEY (found_item_id) REFERENCES items(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ─── DEFAULT ADMIN ACCOUNT ──────────────────────────────────
-- Password: Admin@ARU2025  (change immediately after first login)
INSERT INTO users (full_name, email, password, role) VALUES
('System Administrator', 'admin@aru.ac.tz',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uSc/oiOeO', 'admin');

-- ============================================================
-- Dormitory Room Allocation System - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS dorm_system CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE dorm_system;

-- ============================================================
-- TABLE: dormitories
-- ============================================================
CREATE TABLE IF NOT EXISTS dormitories (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)  NOT NULL,
    address     VARCHAR(255)  NOT NULL,
    gender_type ENUM('male','female','co-ed') NOT NULL DEFAULT 'co-ed',
    description TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: rooms
-- ============================================================
CREATE TABLE IF NOT EXISTS rooms (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dormitory_id  INT UNSIGNED NOT NULL,
    room_number   VARCHAR(20)  NOT NULL,
    floor         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    capacity      TINYINT UNSIGNED NOT NULL DEFAULT 2,
    room_type     ENUM('single','double','triple','quad') NOT NULL DEFAULT 'double',
    monthly_rate  DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    status        ENUM('available','full','maintenance') NOT NULL DEFAULT 'available',
    created_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (dormitory_id) REFERENCES dormitories(id) ON DELETE CASCADE,
    UNIQUE KEY uq_room (dormitory_id, room_number)
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: tenants
-- ============================================================
CREATE TABLE IF NOT EXISTS tenants (
    id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id   VARCHAR(30)  NOT NULL UNIQUE,
    first_name   VARCHAR(80)  NOT NULL,
    last_name    VARCHAR(80)  NOT NULL,
    email        VARCHAR(150) NOT NULL UNIQUE,
    phone        VARCHAR(20),
    gender       ENUM('male','female','other') NOT NULL,
    course       VARCHAR(100),
    year_level   TINYINT UNSIGNED,
    emergency_contact_name  VARCHAR(160),
    emergency_contact_phone VARCHAR(20),
    created_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABLE: allocations
-- ============================================================
CREATE TABLE IF NOT EXISTS allocations (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tenant_id   INT UNSIGNED NOT NULL,
    room_id     INT UNSIGNED NOT NULL,
    check_in    DATE NOT NULL,
    check_out   DATE,
    status      ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
    notes       TEXT,
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tenant_id) REFERENCES tenants(id) ON DELETE CASCADE,
    FOREIGN KEY (room_id)   REFERENCES rooms(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- INDEXES for performance
-- ============================================================
CREATE INDEX idx_room_status      ON rooms(status);
CREATE INDEX idx_alloc_status     ON allocations(status);
CREATE INDEX idx_alloc_tenant     ON allocations(tenant_id);
CREATE INDEX idx_alloc_room       ON allocations(room_id);

-- ============================================================
-- SEED DATA
-- ============================================================
INSERT INTO dormitories (name, address, gender_type, description) VALUES
('Sampaguita Hall',  '123 University Ave, Quezon City', 'female', 'All-female dormitory with 24/7 security.'),
('Narra Hall',       '125 University Ave, Quezon City', 'male',   'All-male dormitory near the main campus.'),
('Ilang-Ilang Hall', '127 University Ave, Quezon City', 'co-ed',  'Co-ed dormitory with shared common areas.');

INSERT INTO rooms (dormitory_id, room_number, floor, capacity, room_type, monthly_rate, status) VALUES
(1, '101', 1, 1, 'single', 4500.00, 'available'),
(1, '102', 1, 2, 'double', 3500.00, 'available'),
(1, '103', 1, 2, 'double', 3500.00, 'full'),
(1, '201', 2, 3, 'triple', 3000.00, 'available'),
(2, '101', 1, 2, 'double', 3200.00, 'available'),
(2, '102', 1, 4, 'quad',   2500.00, 'available'),
(2, '201', 2, 1, 'single', 4800.00, 'maintenance'),
(3, '101', 1, 2, 'double', 3800.00, 'available'),
(3, '102', 1, 2, 'double', 3800.00, 'available'),
(3, '201', 2, 3, 'triple', 3200.00, 'full');

INSERT INTO tenants (student_id, first_name, last_name, email, phone, gender, course, year_level, emergency_contact_name, emergency_contact_phone) VALUES
('2024-00001', 'Maria',   'Santos',    'maria.santos@university.edu',   '09171234567', 'female', 'BS Nursing',             2, 'Jose Santos',    '09181234567'),
('2024-00002', 'Juan',    'Dela Cruz', 'juan.delacruz@university.edu',  '09281234567', 'male',   'BS Computer Science',    3, 'Ana Dela Cruz',  '09291234567'),
('2024-00003', 'Ana',     'Reyes',     'ana.reyes@university.edu',      '09171234568', 'female', 'BS Education',           1, 'Pedro Reyes',    '09181234568'),
('2024-00004', 'Pedro',   'Garcia',    'pedro.garcia@university.edu',   '09281234568', 'male',   'BS Engineering',         4, 'Linda Garcia',   '09291234568'),
('2024-00005', 'Liza',    'Mendoza',   'liza.mendoza@university.edu',   '09171234569', 'female', 'BS Accountancy',         2, 'Carlos Mendoza', '09181234569');

INSERT INTO allocations (tenant_id, room_id, check_in, check_out, status, notes) VALUES
(1, 2, '2024-06-01', NULL,         'active',    'Paid 3 months advance.'),
(2, 5, '2024-06-01', NULL,         'active',    'Scholar discount applied.'),
(3, 3, '2024-01-10', '2024-05-31', 'completed', 'Graduated early.'),
(4, 6, '2024-06-15', NULL,         'active',    NULL),
(5, 2, '2024-06-01', NULL,         'active',    'Roommate with tenant #1.');

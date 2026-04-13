-- ============================================================
-- DormTrack – Dormitory Room Allocation System
-- Database Schema v2.0
-- ============================================================

CREATE DATABASE IF NOT EXISTS dorm_system
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE dorm_system;

-- ============================================================
-- TABLE: dormitories
-- Stores each dormitory building.
-- ============================================================
CREATE TABLE IF NOT EXISTS dormitories (
    id          INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    name        VARCHAR(100)     NOT NULL,
    address     VARCHAR(255)     NOT NULL,
    gender_type ENUM('male','female','co-ed') NOT NULL DEFAULT 'co-ed',
    description TEXT,
    created_at  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_dorm_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: rooms
-- Each room belongs to one dormitory (1:N).
-- ============================================================
CREATE TABLE IF NOT EXISTS rooms (
    id            INT UNSIGNED     NOT NULL AUTO_INCREMENT,
    dormitory_id  INT UNSIGNED     NOT NULL,
    room_number   VARCHAR(20)      NOT NULL,
    floor         TINYINT UNSIGNED NOT NULL DEFAULT 1,
    capacity      TINYINT UNSIGNED NOT NULL DEFAULT 2,
    room_type     ENUM('single','double','triple','quad') NOT NULL DEFAULT 'double',
    monthly_rate  DECIMAL(10,2)    NOT NULL DEFAULT 0.00,
    status        ENUM('available','full','maintenance') NOT NULL DEFAULT 'available',
    created_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_room (dormitory_id, room_number),
    CONSTRAINT fk_room_dormitory
        FOREIGN KEY (dormitory_id) REFERENCES dormitories(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: tenants
-- Stores student residents. student_id and email are unique.
-- ============================================================
CREATE TABLE IF NOT EXISTS tenants (
    id                      INT UNSIGNED NOT NULL AUTO_INCREMENT,
    student_id              VARCHAR(30)  NOT NULL,
    first_name              VARCHAR(80)  NOT NULL,
    last_name               VARCHAR(80)  NOT NULL,
    email                   VARCHAR(150) NOT NULL,
    phone                   VARCHAR(20),
    gender                  ENUM('male','female','other') NOT NULL,
    course                  VARCHAR(100),
    year_level              TINYINT UNSIGNED,
    emergency_contact_name  VARCHAR(160),
    emergency_contact_phone VARCHAR(20),
    created_at              TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at              TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_student_id (student_id),
    UNIQUE KEY uq_tenant_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: allocations
-- Junction table linking tenants to rooms with date ranges.
-- One tenant can have multiple allocations over time (history).
-- ============================================================
CREATE TABLE IF NOT EXISTS allocations (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    tenant_id   INT UNSIGNED NOT NULL,
    room_id     INT UNSIGNED NOT NULL,
    check_in    DATE         NOT NULL,
    check_out   DATE,
    status      ENUM('active','completed','cancelled') NOT NULL DEFAULT 'active',
    notes       TEXT,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_alloc_tenant
        FOREIGN KEY (tenant_id) REFERENCES tenants(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_alloc_room
        FOREIGN KEY (room_id) REFERENCES rooms(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT chk_dates CHECK (check_out IS NULL OR check_out > check_in)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- INDEXES — optimise frequent WHERE / JOIN columns
-- ============================================================
CREATE INDEX idx_room_status      ON rooms(status);
CREATE INDEX idx_room_dormitory   ON rooms(dormitory_id);
CREATE INDEX idx_alloc_status     ON allocations(status);
CREATE INDEX idx_alloc_tenant     ON allocations(tenant_id);
CREATE INDEX idx_alloc_room       ON allocations(room_id);
CREATE INDEX idx_alloc_checkin    ON allocations(check_in);
CREATE INDEX idx_tenant_gender    ON tenants(gender);

-- ============================================================
-- VIEW: v_active_allocations
-- Denormalised view for dashboard / reports — joins all tables.
-- ============================================================
CREATE OR REPLACE VIEW v_active_allocations AS
    SELECT
        a.id              AS allocation_id,
        a.check_in,
        a.check_out,
        a.status          AS allocation_status,
        a.notes,
        t.id              AS tenant_id,
        t.student_id,
        CONCAT(t.first_name, ' ', t.last_name) AS tenant_name,
        t.gender,
        t.course,
        t.year_level,
        r.id              AS room_id,
        r.room_number,
        r.floor,
        r.room_type,
        r.monthly_rate,
        r.status          AS room_status,
        d.id              AS dormitory_id,
        d.name            AS dormitory_name,
        d.gender_type
    FROM allocations a
    JOIN tenants     t ON t.id = a.tenant_id
    JOIN rooms       r ON r.id = a.room_id
    JOIN dormitories d ON d.id = r.dormitory_id;

-- ============================================================
-- TRIGGER: trg_after_alloc_insert
-- Auto-update room status to 'full' when capacity is reached.
-- ============================================================
DELIMITER $$
CREATE TRIGGER trg_after_alloc_insert
AFTER INSERT ON allocations
FOR EACH ROW
BEGIN
    DECLARE occupied INT;
    DECLARE cap INT;

    SELECT COUNT(*) INTO occupied
    FROM allocations
    WHERE room_id = NEW.room_id AND status = 'active';

    SELECT capacity INTO cap
    FROM rooms WHERE id = NEW.room_id;

    IF occupied >= cap THEN
        UPDATE rooms SET status = 'full' WHERE id = NEW.room_id;
    ELSE
        UPDATE rooms
        SET status = IF(status = 'maintenance', 'maintenance', 'available')
        WHERE id = NEW.room_id;
    END IF;
END$$
DELIMITER ;

-- ============================================================
-- TRIGGER: trg_after_alloc_update
-- Recalculate room status whenever an allocation is changed.
-- ============================================================
DELIMITER $$
CREATE TRIGGER trg_after_alloc_update
AFTER UPDATE ON allocations
FOR EACH ROW
BEGIN
    DECLARE occupied INT;
    DECLARE cap INT;

    -- Recalculate NEW room
    SELECT COUNT(*) INTO occupied
    FROM allocations
    WHERE room_id = NEW.room_id AND status = 'active';

    SELECT capacity INTO cap FROM rooms WHERE id = NEW.room_id;

    IF occupied >= cap THEN
        UPDATE rooms SET status = 'full' WHERE id = NEW.room_id;
    ELSE
        UPDATE rooms
        SET status = IF(status = 'maintenance', 'maintenance', 'available')
        WHERE id = NEW.room_id;
    END IF;

    -- If room changed, recalculate OLD room too
    IF OLD.room_id <> NEW.room_id THEN
        SELECT COUNT(*) INTO occupied
        FROM allocations
        WHERE room_id = OLD.room_id AND status = 'active';

        SELECT capacity INTO cap FROM rooms WHERE id = OLD.room_id;

        IF occupied >= cap THEN
            UPDATE rooms SET status = 'full' WHERE id = OLD.room_id;
        ELSE
            UPDATE rooms
            SET status = IF(status = 'maintenance', 'maintenance', 'available')
            WHERE id = OLD.room_id;
        END IF;
    END IF;
END$$
DELIMITER ;

-- ============================================================
-- TRIGGER: trg_after_alloc_delete
-- Free up room status when an allocation is removed.
-- ============================================================
DELIMITER $$
CREATE TRIGGER trg_after_alloc_delete
AFTER DELETE ON allocations
FOR EACH ROW
BEGIN
    DECLARE occupied INT;
    DECLARE cap INT;

    SELECT COUNT(*) INTO occupied
    FROM allocations
    WHERE room_id = OLD.room_id AND status = 'active';

    SELECT capacity INTO cap FROM rooms WHERE id = OLD.room_id;

    IF occupied >= cap THEN
        UPDATE rooms SET status = 'full' WHERE id = OLD.room_id;
    ELSE
        UPDATE rooms
        SET status = IF(status = 'maintenance', 'maintenance', 'available')
        WHERE id = OLD.room_id;
    END IF;
END$$
DELIMITER ;

-- ============================================================
-- SEED DATA
-- ============================================================
INSERT INTO dormitories (name, address, gender_type, description) VALUES
('Sampaguita Hall',  '123 University Ave, Quezon City', 'female', 'All-female dormitory with 24/7 security and CCTV.'),
('Narra Hall',       '125 University Ave, Quezon City', 'male',   'All-male dormitory near the main campus gate.'),
('Ilang-Ilang Hall', '127 University Ave, Quezon City', 'co-ed',  'Co-educational dormitory with shared common areas and study rooms.');

INSERT INTO rooms (dormitory_id, room_number, floor, capacity, room_type, monthly_rate, status) VALUES
(1, '101', 1, 1, 'single', 4500.00, 'available'),
(1, '102', 1, 2, 'double', 3500.00, 'full'),
(1, '103', 1, 2, 'double', 3500.00, 'available'),
(1, '201', 2, 3, 'triple', 3000.00, 'available'),
(2, '101', 1, 2, 'double', 3200.00, 'available'),
(2, '102', 1, 4, 'quad',   2500.00, 'available'),
(2, '201', 2, 1, 'single', 4800.00, 'maintenance'),
(3, '101', 1, 2, 'double', 3800.00, 'available'),
(3, '102', 1, 2, 'double', 3800.00, 'available'),
(3, '201', 2, 3, 'triple', 3200.00, 'full');

INSERT INTO tenants (student_id, first_name, last_name, email, phone, gender, course, year_level, emergency_contact_name, emergency_contact_phone) VALUES
('2024-00001', 'Maria',   'Santos',    'maria.santos@university.edu',   '09171234567', 'female', 'BS Nursing',          2, 'Jose Santos',    '09181234567'),
('2024-00002', 'Juan',    'Dela Cruz', 'juan.delacruz@university.edu',  '09281234567', 'male',   'BS Computer Science', 3, 'Ana Dela Cruz',  '09291234567'),
('2024-00003', 'Ana',     'Reyes',     'ana.reyes@university.edu',      '09171234568', 'female', 'BS Education',        1, 'Pedro Reyes',    '09181234568'),
('2024-00004', 'Pedro',   'Garcia',    'pedro.garcia@university.edu',   '09281234568', 'male',   'BS Engineering',      4, 'Linda Garcia',   '09291234568'),
('2024-00005', 'Liza',    'Mendoza',   'liza.mendoza@university.edu',   '09171234569', 'female', 'BS Accountancy',      2, 'Carlos Mendoza', '09181234569');

INSERT INTO allocations (tenant_id, room_id, check_in, check_out, status, notes) VALUES
(1, 2, '2024-06-01', NULL,         'active',    'Paid 3 months advance.'),
(2, 5, '2024-06-01', NULL,         'active',    'Scholar discount applied.'),
(3, 3, '2024-01-10', '2024-05-31', 'completed', 'Graduated early, checked out.'),
(4, 6, '2024-06-15', NULL,         'active',    NULL),
(5, 2, '2024-06-01', NULL,         'active',    'Roommate of tenant #1.');

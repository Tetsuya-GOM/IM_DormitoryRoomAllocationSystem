<?php
// includes/helpers.php – Shared utility functions

require_once __DIR__ . '/db.php';

/**
 * Sanitize a string input (strip tags + trim).
 * NOTE: SQL injection is prevented via PDO prepared statements,
 *       not via escaping — this is for XSS / whitespace only.
 */
function clean(string $value): string {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/**
 * Return a JSON response and exit.
 */
function jsonResponse(bool $success, string $message, array $data = []): void {
    header('Content-Type: application/json');
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit;
}

/**
 * Validate that required POST fields are present and non-empty.
 */
function requireFields(array $fields): void {
    foreach ($fields as $field) {
        if (!isset($_POST[$field]) || trim($_POST[$field]) === '') {
            jsonResponse(false, "Field '{$field}' is required.");
        }
    }
}

// ============================================================
// DASHBOARD STATISTICS
// ============================================================
function getDashboardStats(): array {
    $pdo = Database::getConnection();

    $stats = [];

    // Total rooms
    $stmt = $pdo->query('SELECT COUNT(*) FROM rooms');
    $stats['total_rooms'] = (int) $stmt->fetchColumn();

    // Available rooms
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM rooms WHERE status = ?');
    $stmt->execute(['available']);
    $stats['available_rooms'] = (int) $stmt->fetchColumn();

    // Total tenants
    $stmt = $pdo->query('SELECT COUNT(*) FROM tenants');
    $stats['total_tenants'] = (int) $stmt->fetchColumn();

    // Active allocations
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM allocations WHERE status = ?');
    $stmt->execute(['active']);
    $stats['active_allocations'] = (int) $stmt->fetchColumn();

    return $stats;
}

// ============================================================
// DORMITORIES — CRUD
// ============================================================
function getAllDormitories(): array {
    $pdo = Database::getConnection();
    $stmt = $pdo->query('SELECT * FROM dormitories ORDER BY name ASC');
    return $stmt->fetchAll();
}

function getDormitoryById(int $id): array|false {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('SELECT * FROM dormitories WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createDormitory(string $name, string $address, string $genderType, string $description): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO dormitories (name, address, gender_type, description) VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $address, $genderType, $description]);
    jsonResponse(true, 'Dormitory created successfully.', ['id' => (int) $pdo->lastInsertId()]);
}

function updateDormitory(int $id, string $name, string $address, string $genderType, string $description): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE dormitories SET name=?, address=?, gender_type=?, description=? WHERE id=?'
    );
    $stmt->execute([$name, $address, $genderType, $description, $id]);
    jsonResponse(true, 'Dormitory updated successfully.');
}

function deleteDormitory(int $id): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM dormitories WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(true, 'Dormitory deleted successfully.');
}

// ============================================================
// ROOMS — CRUD
// ============================================================
function getAllRooms(): array {
    $pdo = Database::getConnection();
    $stmt = $pdo->query(
        'SELECT r.*, d.name AS dormitory_name
         FROM rooms r
         JOIN dormitories d ON d.id = r.dormitory_id
         ORDER BY d.name, r.floor, r.room_number'
    );
    return $stmt->fetchAll();
}

function getRoomById(int $id): array|false {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'SELECT r.*, d.name AS dormitory_name
         FROM rooms r
         JOIN dormitories d ON d.id = r.dormitory_id
         WHERE r.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createRoom(int $dormId, string $roomNumber, int $floor, int $capacity, string $type, float $rate, string $status): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO rooms (dormitory_id, room_number, floor, capacity, room_type, monthly_rate, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$dormId, $roomNumber, $floor, $capacity, $type, $rate, $status]);
    jsonResponse(true, 'Room created successfully.', ['id' => (int) $pdo->lastInsertId()]);
}

function updateRoom(int $id, int $dormId, string $roomNumber, int $floor, int $capacity, string $type, float $rate, string $status): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE rooms SET dormitory_id=?, room_number=?, floor=?, capacity=?, room_type=?, monthly_rate=?, status=? WHERE id=?'
    );
    $stmt->execute([$dormId, $roomNumber, $floor, $capacity, $type, $rate, $status, $id]);
    jsonResponse(true, 'Room updated successfully.');
}

function deleteRoom(int $id): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM rooms WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(true, 'Room deleted successfully.');
}

// ============================================================
// TENANTS — CRUD
// ============================================================
function getAllTenants(): array {
    $pdo = Database::getConnection();
    $stmt = $pdo->query('SELECT * FROM tenants ORDER BY last_name, first_name');
    return $stmt->fetchAll();
}

function getTenantById(int $id): array|false {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('SELECT * FROM tenants WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createTenant(array $data): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO tenants (student_id, first_name, last_name, email, phone, gender, course, year_level, emergency_contact_name, emergency_contact_phone)
         VALUES (:sid, :fn, :ln, :email, :phone, :gender, :course, :year, :ec_name, :ec_phone)'
    );
    $stmt->execute([
        ':sid'      => $data['student_id'],
        ':fn'       => $data['first_name'],
        ':ln'       => $data['last_name'],
        ':email'    => $data['email'],
        ':phone'    => $data['phone'],
        ':gender'   => $data['gender'],
        ':course'   => $data['course'],
        ':year'     => $data['year_level'],
        ':ec_name'  => $data['emergency_contact_name'],
        ':ec_phone' => $data['emergency_contact_phone'],
    ]);
    jsonResponse(true, 'Tenant added successfully.', ['id' => (int) $pdo->lastInsertId()]);
}

function updateTenant(int $id, array $data): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE tenants SET student_id=:sid, first_name=:fn, last_name=:ln, email=:email,
         phone=:phone, gender=:gender, course=:course, year_level=:year,
         emergency_contact_name=:ec_name, emergency_contact_phone=:ec_phone WHERE id=:id'
    );
    $stmt->execute([
        ':sid'      => $data['student_id'],
        ':fn'       => $data['first_name'],
        ':ln'       => $data['last_name'],
        ':email'    => $data['email'],
        ':phone'    => $data['phone'],
        ':gender'   => $data['gender'],
        ':course'   => $data['course'],
        ':year'     => $data['year_level'],
        ':ec_name'  => $data['emergency_contact_name'],
        ':ec_phone' => $data['emergency_contact_phone'],
        ':id'       => $id,
    ]);
    jsonResponse(true, 'Tenant updated successfully.');
}

function deleteTenant(int $id): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM tenants WHERE id = ?');
    $stmt->execute([$id]);
    jsonResponse(true, 'Tenant deleted successfully.');
}

// ============================================================
// ALLOCATIONS — CRUD
// ============================================================
function getAllAllocations(): array {
    $pdo = Database::getConnection();
    $stmt = $pdo->query(
        'SELECT a.*,
                CONCAT(t.first_name, " ", t.last_name) AS tenant_name,
                t.student_id,
                r.room_number,
                d.name AS dormitory_name
         FROM allocations a
         JOIN tenants t     ON t.id = a.tenant_id
         JOIN rooms r       ON r.id = a.room_id
         JOIN dormitories d ON d.id = r.dormitory_id
         ORDER BY a.created_at DESC'
    );
    return $stmt->fetchAll();
}

function getAllocationById(int $id): array|false {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'SELECT a.*,
                CONCAT(t.first_name, " ", t.last_name) AS tenant_name,
                r.room_number,
                d.name AS dormitory_name
         FROM allocations a
         JOIN tenants t     ON t.id = a.tenant_id
         JOIN rooms r       ON r.id = a.room_id
         JOIN dormitories d ON d.id = r.dormitory_id
         WHERE a.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

function createAllocation(int $tenantId, int $roomId, string $checkIn, ?string $checkOut, string $status, string $notes): void {
    $pdo = Database::getConnection();

    // Check capacity before inserting
    $cap = $pdo->prepare(
        'SELECT r.capacity,
                COUNT(a.id) AS occupied
         FROM rooms r
         LEFT JOIN allocations a ON a.room_id = r.id AND a.status = "active"
         WHERE r.id = ?
         GROUP BY r.id, r.capacity'
    );
    $cap->execute([$roomId]);
    $row = $cap->fetch();

    if ($row && (int)$row['occupied'] >= (int)$row['capacity']) {
        jsonResponse(false, 'Room is already at full capacity.');
    }

    $stmt = $pdo->prepare(
        'INSERT INTO allocations (tenant_id, room_id, check_in, check_out, status, notes)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$tenantId, $roomId, $checkIn, $checkOut ?: null, $status, $notes ?: null]);

    // Auto-update room status if full
    $upd = $pdo->prepare(
        'UPDATE rooms r
         SET r.status = IF(
             (SELECT COUNT(*) FROM allocations a WHERE a.room_id = r.id AND a.status = "active") >= r.capacity,
             "full", "available"
         )
         WHERE r.id = ?'
    );
    $upd->execute([$roomId]);

    jsonResponse(true, 'Allocation created successfully.', ['id' => (int) $pdo->lastInsertId()]);
}

function updateAllocation(int $id, int $tenantId, int $roomId, string $checkIn, ?string $checkOut, string $status, string $notes): void {
    $pdo = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE allocations SET tenant_id=?, room_id=?, check_in=?, check_out=?, status=?, notes=? WHERE id=?'
    );
    $stmt->execute([$tenantId, $roomId, $checkIn, $checkOut ?: null, $status, $notes ?: null, $id]);

    // Recalculate room status
    foreach ([$roomId] as $rid) {
        $upd = $pdo->prepare(
            'UPDATE rooms r
             SET r.status = IF(
                 (SELECT COUNT(*) FROM allocations a WHERE a.room_id = r.id AND a.status = "active") >= r.capacity,
                 "full", IF(r.status = "maintenance", "maintenance", "available")
             )
             WHERE r.id = ?'
        );
        $upd->execute([$rid]);
    }

    jsonResponse(true, 'Allocation updated successfully.');
}

function deleteAllocation(int $id): void {
    $pdo = Database::getConnection();
    // Get room id first to recalculate
    $stmt = $pdo->prepare('SELECT room_id FROM allocations WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();

    $del = $pdo->prepare('DELETE FROM allocations WHERE id = ?');
    $del->execute([$id]);

    if ($row) {
        $upd = $pdo->prepare(
            'UPDATE rooms SET status = IF(status != "maintenance", "available", "maintenance") WHERE id = ?'
        );
        $upd->execute([$row['room_id']]);
    }

    jsonResponse(true, 'Allocation deleted successfully.');
}

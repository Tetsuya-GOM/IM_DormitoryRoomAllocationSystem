<?php
/**
 * includes/helpers.php
 * All shared utility functions and CRUD database operations.
 *
 * SQL Injection Prevention:
 *   Every query uses PDO prepared statements with bound parameters.
 *   No user input is ever interpolated directly into a SQL string.
 *
 * XSS Prevention:
 *   The clean() function strips tags and encodes HTML entities before
 *   storing or outputting user-supplied strings.
 */

declare(strict_types=1);

// db.php lives in the same directory (includes/)
require_once __DIR__ . '/db.php';

// ============================================================
// UTILITY HELPERS
// ============================================================

/**
 * Sanitize a string value received from user input.
 *
 * - strip_tags()         removes any HTML/PHP tags
 * - trim()               removes leading/trailing whitespace
 * - htmlspecialchars()   encodes remaining special characters (XSS prevention)
 *
 * NOTE: SQL injection is prevented by PDO prepared statements, not by escaping.
 *       This function is for output safety and whitespace only.
 */
function clean(string $value): string
{
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

/**
 * Emit a JSON response and halt execution.
 *
 * @param bool   $success Whether the operation succeeded
 * @param string $message Human-readable status message
 * @param array  $extra   Additional key-value pairs merged into the response
 */
function jsonResponse(bool $success, string $message, array $extra = []): never
{
    header('Content-Type: application/json');
    echo json_encode(array_merge(
        ['success' => $success, 'message' => $message],
        $extra
    ));
    exit;
}

/**
 * Abort with a 400-style error if any required POST fields are missing or blank.
 *
 * @param string[] $fields List of required $_POST keys
 */
function requireFields(array $fields): void
{
    foreach ($fields as $field) {
        if (!isset($_POST[$field]) || trim((string) $_POST[$field]) === '') {
            jsonResponse(false, "Field '{$field}' is required.");
        }
    }
}

// ============================================================
// DASHBOARD STATISTICS
// ============================================================

/**
 * Aggregate counts for the dashboard stat cards.
 * Uses COUNT(*) with prepared WHERE clauses — no raw user input.
 */
function getDashboardStats(): array
{
    $pdo = Database::getConnection();

    // Total rooms across all dormitories
    $stats['total_rooms'] = (int) $pdo
        ->query('SELECT COUNT(*) FROM rooms')
        ->fetchColumn();

    // Rooms currently available
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM rooms WHERE status = ?');
    $stmt->execute(['available']);
    $stats['available_rooms'] = (int) $stmt->fetchColumn();

    // Total registered tenants
    $stats['total_tenants'] = (int) $pdo
        ->query('SELECT COUNT(*) FROM tenants')
        ->fetchColumn();

    // Active (current) allocations
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM allocations WHERE status = ?');
    $stmt->execute(['active']);
    $stats['active_allocations'] = (int) $stmt->fetchColumn();

    // Occupancy rate (percentage)
    $total     = $stats['total_rooms'] ?: 1; // avoid division by zero
    $occupied  = $total - $stats['available_rooms'];
    $stats['occupancy_rate'] = round(($occupied / $total) * 100, 1);

    return $stats;
}

// ============================================================
// DORMITORIES — CRUD
// ============================================================

/**
 * Retrieve all dormitories ordered alphabetically by name.
 * Uses a simple SELECT — no user input, no parameters needed.
 */
function getAllDormitories(): array
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->query('SELECT * FROM dormitories ORDER BY name ASC');
    return $stmt->fetchAll();
}

/**
 * Retrieve a single dormitory by its primary key.
 * Uses a positional prepared statement (?) to prevent SQL injection.
 */
function getDormitoryById(int $id): array|false
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare('SELECT * FROM dormitories WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Insert a new dormitory record.
 * All four parameters come from clean() — and are also bound via prepared statement.
 */
function createDormitory(string $name, string $address, string $genderType, string $description): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO dormitories (name, address, gender_type, description)
         VALUES (?, ?, ?, ?)'
    );
    $stmt->execute([$name, $address, $genderType, $description]);

    jsonResponse(true, 'Dormitory created successfully.', [
        'id' => (int) $pdo->lastInsertId(),
    ]);
}

/**
 * Update an existing dormitory by ID.
 * Named parameters used here to demonstrate both positional and named PDO styles.
 */
function updateDormitory(int $id, string $name, string $address, string $genderType, string $description): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE dormitories
         SET name = :name, address = :address, gender_type = :gender, description = :desc
         WHERE id = :id'
    );
    $stmt->execute([
        ':name'   => $name,
        ':address'=> $address,
        ':gender' => $genderType,
        ':desc'   => $description,
        ':id'     => $id,
    ]);

    jsonResponse(true, 'Dormitory updated successfully.');
}

/**
 * Delete a dormitory by ID.
 * CASCADE in the schema automatically removes related rooms and allocations.
 */
function deleteDormitory(int $id): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM dormitories WHERE id = ?');
    $stmt->execute([$id]);

    jsonResponse(true, 'Dormitory deleted successfully.');
}

// ============================================================
// ROOMS — CRUD
// ============================================================

/**
 * Retrieve all rooms joined with their dormitory name.
 * JOIN ensures we always display the dormitory label alongside each room.
 */
function getAllRooms(): array
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->query(
        'SELECT r.*, d.name AS dormitory_name
         FROM   rooms r
         JOIN   dormitories d ON d.id = r.dormitory_id
         ORDER BY d.name ASC, r.floor ASC, r.room_number ASC'
    );
    return $stmt->fetchAll();
}

/**
 * Retrieve a single room by primary key, including dormitory name.
 */
function getRoomById(int $id): array|false
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'SELECT r.*, d.name AS dormitory_name
         FROM   rooms r
         JOIN   dormitories d ON d.id = r.dormitory_id
         WHERE  r.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Insert a new room.
 * All seven parameters are bound — zero raw interpolation.
 */
function createRoom(
    int    $dormId,
    string $roomNumber,
    int    $floor,
    int    $capacity,
    string $type,
    float  $rate,
    string $status
): void {
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO rooms (dormitory_id, room_number, floor, capacity, room_type, monthly_rate, status)
         VALUES (?, ?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([$dormId, $roomNumber, $floor, $capacity, $type, $rate, $status]);

    jsonResponse(true, 'Room created successfully.', [
        'id' => (int) $pdo->lastInsertId(),
    ]);
}

/**
 * Update an existing room record by ID.
 */
function updateRoom(
    int    $id,
    int    $dormId,
    string $roomNumber,
    int    $floor,
    int    $capacity,
    string $type,
    float  $rate,
    string $status
): void {
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE rooms
         SET dormitory_id = ?, room_number = ?, floor = ?,
             capacity = ?, room_type = ?, monthly_rate = ?, status = ?
         WHERE id = ?'
    );
    $stmt->execute([$dormId, $roomNumber, $floor, $capacity, $type, $rate, $status, $id]);

    jsonResponse(true, 'Room updated successfully.');
}

/**
 * Delete a room by ID.
 * Related allocations are removed automatically via ON DELETE CASCADE.
 */
function deleteRoom(int $id): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM rooms WHERE id = ?');
    $stmt->execute([$id]);

    jsonResponse(true, 'Room deleted successfully.');
}

// ============================================================
// TENANTS — CRUD
// ============================================================

/**
 * Retrieve all tenants ordered by last name then first name.
 */
function getAllTenants(): array
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->query('SELECT * FROM tenants ORDER BY last_name ASC, first_name ASC');
    return $stmt->fetchAll();
}

/**
 * Retrieve a single tenant by primary key.
 */
function getTenantById(int $id): array|false
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare('SELECT * FROM tenants WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Insert a new tenant using named PDO parameters.
 * Named parameters (:key) make the mapping explicit and readable.
 */
function createTenant(array $data): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'INSERT INTO tenants
             (student_id, first_name, last_name, email, phone, gender,
              course, year_level, emergency_contact_name, emergency_contact_phone)
         VALUES
             (:student_id, :first_name, :last_name, :email, :phone, :gender,
              :course, :year_level, :ec_name, :ec_phone)'
    );
    $stmt->execute([
        ':student_id' => $data['student_id'],
        ':first_name' => $data['first_name'],
        ':last_name'  => $data['last_name'],
        ':email'      => $data['email'],
        ':phone'      => $data['phone'],
        ':gender'     => $data['gender'],
        ':course'     => $data['course'],
        ':year_level' => $data['year_level'],
        ':ec_name'    => $data['emergency_contact_name'],
        ':ec_phone'   => $data['emergency_contact_phone'],
    ]);

    jsonResponse(true, 'Tenant added successfully.', [
        'id' => (int) $pdo->lastInsertId(),
    ]);
}

/**
 * Update an existing tenant record by ID.
 */
function updateTenant(int $id, array $data): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'UPDATE tenants
         SET student_id = :student_id, first_name = :first_name, last_name = :last_name,
             email = :email, phone = :phone, gender = :gender, course = :course,
             year_level = :year_level, emergency_contact_name = :ec_name,
             emergency_contact_phone = :ec_phone
         WHERE id = :id'
    );
    $stmt->execute([
        ':student_id' => $data['student_id'],
        ':first_name' => $data['first_name'],
        ':last_name'  => $data['last_name'],
        ':email'      => $data['email'],
        ':phone'      => $data['phone'],
        ':gender'     => $data['gender'],
        ':course'     => $data['course'],
        ':year_level' => $data['year_level'],
        ':ec_name'    => $data['emergency_contact_name'],
        ':ec_phone'   => $data['emergency_contact_phone'],
        ':id'         => $id,
    ]);

    jsonResponse(true, 'Tenant updated successfully.');
}

/**
 * Delete a tenant by ID.
 * ON DELETE CASCADE removes their allocation records automatically.
 */
function deleteTenant(int $id): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM tenants WHERE id = ?');
    $stmt->execute([$id]);

    jsonResponse(true, 'Tenant deleted successfully.');
}

// ============================================================
// ALLOCATIONS — CRUD
// ============================================================

/**
 * Retrieve all allocations with tenant, room, and dormitory info via JOINs.
 * Results ordered newest-first for the dashboard Recent Allocations table.
 */
function getAllAllocations(): array
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->query(
        'SELECT
             a.id,
             a.check_in,
             a.check_out,
             a.status,
             a.notes,
             a.created_at,
             a.tenant_id,
             a.room_id,
             CONCAT(t.first_name, " ", t.last_name) AS tenant_name,
             t.student_id,
             t.gender     AS tenant_gender,
             r.room_number,
             r.floor,
             r.room_type,
             r.monthly_rate,
             d.name       AS dormitory_name
         FROM   allocations a
         JOIN   tenants     t ON t.id = a.tenant_id
         JOIN   rooms       r ON r.id = a.room_id
         JOIN   dormitories d ON d.id = r.dormitory_id
         ORDER BY a.created_at DESC'
    );
    return $stmt->fetchAll();
}

/**
 * Retrieve a single allocation by ID with full JOIN data.
 */
function getAllocationById(int $id): array|false
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare(
        'SELECT
             a.*,
             CONCAT(t.first_name, " ", t.last_name) AS tenant_name,
             t.student_id,
             r.room_number,
             d.name AS dormitory_name
         FROM   allocations a
         JOIN   tenants     t ON t.id = a.tenant_id
         JOIN   rooms       r ON r.id = a.room_id
         JOIN   dormitories d ON d.id = r.dormitory_id
         WHERE  a.id = ?'
    );
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Insert a new allocation after validating room capacity.
 *
 * Uses a subquery-based capacity check inside a prepared statement.
 * Room status is updated via the trg_after_alloc_insert DB trigger.
 */
function createAllocation(
    int     $tenantId,
    int     $roomId,
    string  $checkIn,
    ?string $checkOut,
    string  $status,
    string  $notes
): void {
    $pdo = Database::getConnection();

    // ── Capacity validation ───────────────────────────────────────────────────
    // Count active occupants vs. the room's maximum capacity.
    // All values are bound — no interpolation.
    $capStmt = $pdo->prepare(
        'SELECT r.capacity,
                COUNT(a.id) AS occupied
         FROM   rooms r
         LEFT JOIN allocations a
                ON a.room_id = r.id AND a.status = "active"
         WHERE  r.id = ?
         GROUP BY r.id, r.capacity'
    );
    $capStmt->execute([$roomId]);
    $capRow = $capStmt->fetch();

    if ($capRow && (int) $capRow['occupied'] >= (int) $capRow['capacity']) {
        jsonResponse(false, 'This room is already at full capacity. Please choose another room.');
    }

    // ── Insert allocation ─────────────────────────────────────────────────────
    $stmt = $pdo->prepare(
        'INSERT INTO allocations (tenant_id, room_id, check_in, check_out, status, notes)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $stmt->execute([
        $tenantId,
        $roomId,
        $checkIn,
        $checkOut ?: null,
        $status,
        $notes   ?: null,
    ]);

    $newId = (int) $pdo->lastInsertId();

    // Room status is recalculated automatically by trg_after_alloc_insert trigger.
    jsonResponse(true, 'Allocation created successfully.', ['id' => $newId]);
}

/**
 * Update an existing allocation.
 * Captures the old room_id before updating so both rooms' statuses are refreshed.
 * Room status is recalculated by trg_after_alloc_update trigger.
 */
function updateAllocation(
    int     $id,
    int     $tenantId,
    int     $roomId,
    string  $checkIn,
    ?string $checkOut,
    string  $status,
    string  $notes
): void {
    $pdo = Database::getConnection();

    $stmt = $pdo->prepare(
        'UPDATE allocations
         SET tenant_id = ?, room_id = ?, check_in = ?,
             check_out = ?, status = ?, notes = ?
         WHERE id = ?'
    );
    $stmt->execute([
        $tenantId,
        $roomId,
        $checkIn,
        $checkOut ?: null,
        $status,
        $notes   ?: null,
        $id,
    ]);

    // Room status is recalculated automatically by trg_after_alloc_update trigger.
    jsonResponse(true, 'Allocation updated successfully.');
}

/**
 * Delete an allocation by ID.
 * Room status is recalculated automatically by trg_after_alloc_delete trigger.
 */
function deleteAllocation(int $id): void
{
    $pdo  = Database::getConnection();
    $stmt = $pdo->prepare('DELETE FROM allocations WHERE id = ?');
    $stmt->execute([$id]);

    // Room status is recalculated automatically by trg_after_alloc_delete trigger.
    jsonResponse(true, 'Allocation deleted successfully.');
}

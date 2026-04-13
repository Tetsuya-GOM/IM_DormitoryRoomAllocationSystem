<?php
// api.php – Central API handler (all CRUD operations)
// Every DB operation uses PDO prepared statements to prevent SQL injection.

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

header('Content-Type: application/json');

$entity = clean($_GET['entity'] ?? '');
$action = clean($_GET['action'] ?? '');

// ─── Route Table ──────────────────────────────────────────────────────────────
try {
    match (true) {

        // ── Dormitories ──────────────────────────────────────────────────────
        $entity === 'dormitory' && $action === 'list' => (function () {
            echo json_encode(['success' => true, 'data' => getAllDormitories()]);
        })(),

        $entity === 'dormitory' && $action === 'get' => (function () {
            $id   = (int) ($_GET['id'] ?? 0);
            $dorm = getDormitoryById($id);
            $dorm ? jsonResponse(true, 'OK', ['data' => $dorm])
                  : jsonResponse(false, 'Dormitory not found.');
        })(),

        $entity === 'dormitory' && $action === 'create' => (function () {
            requireFields(['name', 'address', 'gender_type']);
            createDormitory(
                clean($_POST['name']),
                clean($_POST['address']),
                clean($_POST['gender_type']),
                clean($_POST['description'] ?? '')
            );
        })(),

        $entity === 'dormitory' && $action === 'update' => (function () {
            requireFields(['id', 'name', 'address', 'gender_type']);
            updateDormitory(
                (int) $_POST['id'],
                clean($_POST['name']),
                clean($_POST['address']),
                clean($_POST['gender_type']),
                clean($_POST['description'] ?? '')
            );
        })(),

        $entity === 'dormitory' && $action === 'delete' => (function () {
            requireFields(['id']);
            deleteDormitory((int) $_POST['id']);
        })(),

        // ── Rooms ────────────────────────────────────────────────────────────
        $entity === 'room' && $action === 'list' => (function () {
            echo json_encode(['success' => true, 'data' => getAllRooms()]);
        })(),

        $entity === 'room' && $action === 'get' => (function () {
            $id   = (int) ($_GET['id'] ?? 0);
            $room = getRoomById($id);
            $room ? jsonResponse(true, 'OK', ['data' => $room])
                  : jsonResponse(false, 'Room not found.');
        })(),

        $entity === 'room' && $action === 'create' => (function () {
            requireFields(['dormitory_id', 'room_number', 'floor', 'capacity', 'room_type', 'monthly_rate', 'status']);
            createRoom(
                (int)   $_POST['dormitory_id'],
                clean(  $_POST['room_number']),
                (int)   $_POST['floor'],
                (int)   $_POST['capacity'],
                clean(  $_POST['room_type']),
                (float) $_POST['monthly_rate'],
                clean(  $_POST['status'])
            );
        })(),

        $entity === 'room' && $action === 'update' => (function () {
            requireFields(['id', 'dormitory_id', 'room_number', 'floor', 'capacity', 'room_type', 'monthly_rate', 'status']);
            updateRoom(
                (int)   $_POST['id'],
                (int)   $_POST['dormitory_id'],
                clean(  $_POST['room_number']),
                (int)   $_POST['floor'],
                (int)   $_POST['capacity'],
                clean(  $_POST['room_type']),
                (float) $_POST['monthly_rate'],
                clean(  $_POST['status'])
            );
        })(),

        $entity === 'room' && $action === 'delete' => (function () {
            requireFields(['id']);
            deleteRoom((int) $_POST['id']);
        })(),

        // ── Tenants ──────────────────────────────────────────────────────────
        $entity === 'tenant' && $action === 'list' => (function () {
            echo json_encode(['success' => true, 'data' => getAllTenants()]);
        })(),

        $entity === 'tenant' && $action === 'get' => (function () {
            $id     = (int) ($_GET['id'] ?? 0);
            $tenant = getTenantById($id);
            $tenant ? jsonResponse(true, 'OK', ['data' => $tenant])
                    : jsonResponse(false, 'Tenant not found.');
        })(),

        $entity === 'tenant' && $action === 'create' => (function () {
            requireFields(['student_id', 'first_name', 'last_name', 'email', 'gender']);
            createTenant([
                'student_id'              => clean($_POST['student_id']),
                'first_name'              => clean($_POST['first_name']),
                'last_name'               => clean($_POST['last_name']),
                'email'                   => clean($_POST['email']),
                'phone'                   => clean($_POST['phone'] ?? ''),
                'gender'                  => clean($_POST['gender']),
                'course'                  => clean($_POST['course'] ?? ''),
                'year_level'              => (int) ($_POST['year_level'] ?? 1),
                'emergency_contact_name'  => clean($_POST['emergency_contact_name'] ?? ''),
                'emergency_contact_phone' => clean($_POST['emergency_contact_phone'] ?? ''),
            ]);
        })(),

        $entity === 'tenant' && $action === 'update' => (function () {
            requireFields(['id', 'student_id', 'first_name', 'last_name', 'email', 'gender']);
            updateTenant((int) $_POST['id'], [
                'student_id'              => clean($_POST['student_id']),
                'first_name'              => clean($_POST['first_name']),
                'last_name'               => clean($_POST['last_name']),
                'email'                   => clean($_POST['email']),
                'phone'                   => clean($_POST['phone'] ?? ''),
                'gender'                  => clean($_POST['gender']),
                'course'                  => clean($_POST['course'] ?? ''),
                'year_level'              => (int) ($_POST['year_level'] ?? 1),
                'emergency_contact_name'  => clean($_POST['emergency_contact_name'] ?? ''),
                'emergency_contact_phone' => clean($_POST['emergency_contact_phone'] ?? ''),
            ]);
        })(),

        $entity === 'tenant' && $action === 'delete' => (function () {
            requireFields(['id']);
            deleteTenant((int) $_POST['id']);
        })(),

        // ── Allocations ──────────────────────────────────────────────────────
        $entity === 'allocation' && $action === 'list' => (function () {
            echo json_encode(['success' => true, 'data' => getAllAllocations()]);
        })(),

        $entity === 'allocation' && $action === 'get' => (function () {
            $id  = (int) ($_GET['id'] ?? 0);
            $alloc = getAllocationById($id);
            $alloc ? jsonResponse(true, 'OK', ['data' => $alloc])
                   : jsonResponse(false, 'Allocation not found.');
        })(),

        $entity === 'allocation' && $action === 'create' => (function () {
            requireFields(['tenant_id', 'room_id', 'check_in', 'status']);
            createAllocation(
                (int)    $_POST['tenant_id'],
                (int)    $_POST['room_id'],
                clean(   $_POST['check_in']),
                !empty($_POST['check_out']) ? clean($_POST['check_out']) : null,
                clean(   $_POST['status']),
                clean(   $_POST['notes'] ?? '')
            );
        })(),

        $entity === 'allocation' && $action === 'update' => (function () {
            requireFields(['id', 'tenant_id', 'room_id', 'check_in', 'status']);
            updateAllocation(
                (int)    $_POST['id'],
                (int)    $_POST['tenant_id'],
                (int)    $_POST['room_id'],
                clean(   $_POST['check_in']),
                !empty($_POST['check_out']) ? clean($_POST['check_out']) : null,
                clean(   $_POST['status']),
                clean(   $_POST['notes'] ?? '')
            );
        })(),

        $entity === 'allocation' && $action === 'delete' => (function () {
            requireFields(['id']);
            deleteAllocation((int) $_POST['id']);
        })(),

        // ── Dashboard ────────────────────────────────────────────────────────
        $entity === 'dashboard' && $action === 'stats' => (function () {
            echo json_encode(['success' => true, 'data' => getDashboardStats()]);
        })(),

        // ── Fallback ─────────────────────────────────────────────────────────
        default => jsonResponse(false, "Unknown endpoint: {$entity}/{$action}")
    };

} catch (PDOException $e) {
    error_log('API PDO Error: ' . $e->getMessage());
    jsonResponse(false, 'A database error occurred. Please try again.');
} catch (Throwable $e) {
    error_log('API Error: ' . $e->getMessage());
    jsonResponse(false, 'An unexpected error occurred.');
}

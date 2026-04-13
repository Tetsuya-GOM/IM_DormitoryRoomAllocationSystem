<?php
/**
 * api.php — Central AJAX API Router
 *
 * All CRUD endpoints for: Dormitories, Rooms, Tenants, Allocations, Dashboard.
 * Located at:  dorm_system/api.php
 * Requires:    dorm_system/includes/helpers.php  (which loads db.php)
 *
 * SQL Injection Prevention:
 *   This file passes user input only to helper functions that use
 *   PDO prepared statements exclusively. No raw query interpolation exists
 *   anywhere in this codebase.
 *
 * Usage:
 *   GET  api.php?entity=dormitory&action=list
 *   POST api.php?entity=dormitory&action=create  (with POST body)
 */

declare(strict_types=1);

// Load helpers.php from the same directory
require_once __DIR__ . '/helpers.php';

header('Content-Type: application/json');
header('X-Content-Type-Options: nosniff');

// Read and sanitize routing parameters from the query string.
// clean() strips tags and encodes special characters — safe for comparison.
$entity = clean($_GET['entity'] ?? '');
$action = clean($_GET['action'] ?? '');

// ─── Route Dispatch ────────────────────────────────────────────────────────────
// PHP 8 match expression: each arm maps an (entity, action) pair to a handler.
// Any PDOException is caught below and converted to a safe JSON error.
try {
    match (true) {

        // ════════════════════════════════════════════════════════════
        // DORMITORIES
        // ════════════════════════════════════════════════════════════

        // GET  ?entity=dormitory&action=list
        $entity === 'dormitory' && $action === 'list' => (function (): void {
            $data = getAllDormitories();
            echo json_encode(['success' => true, 'data' => $data]);
        })(),

        // GET  ?entity=dormitory&action=get&id=1
        $entity === 'dormitory' && $action === 'get' => (function (): void {
            $id   = (int) ($_GET['id'] ?? 0);
            $row  = getDormitoryById($id);
            $row
                ? jsonResponse(true,  'OK', ['data' => $row])
                : jsonResponse(false, 'Dormitory not found.');
        })(),

        // POST ?entity=dormitory&action=create
        $entity === 'dormitory' && $action === 'create' => (function (): void {
            requireFields(['name', 'address', 'gender_type']);
            createDormitory(
                clean($_POST['name']),
                clean($_POST['address']),
                clean($_POST['gender_type']),
                clean($_POST['description'] ?? '')
            );
        })(),

        // POST ?entity=dormitory&action=update
        $entity === 'dormitory' && $action === 'update' => (function (): void {
            requireFields(['id', 'name', 'address', 'gender_type']);
            updateDormitory(
                (int)  $_POST['id'],
                clean( $_POST['name']),
                clean( $_POST['address']),
                clean( $_POST['gender_type']),
                clean( $_POST['description'] ?? '')
            );
        })(),

        // POST ?entity=dormitory&action=delete
        $entity === 'dormitory' && $action === 'delete' => (function (): void {
            requireFields(['id']);
            deleteDormitory((int) $_POST['id']);
        })(),

        // ════════════════════════════════════════════════════════════
        // ROOMS
        // ════════════════════════════════════════════════════════════

        $entity === 'room' && $action === 'list' => (function (): void {
            echo json_encode(['success' => true, 'data' => getAllRooms()]);
        })(),

        $entity === 'room' && $action === 'get' => (function (): void {
            $id  = (int) ($_GET['id'] ?? 0);
            $row = getRoomById($id);
            $row
                ? jsonResponse(true,  'OK', ['data' => $row])
                : jsonResponse(false, 'Room not found.');
        })(),

        $entity === 'room' && $action === 'create' => (function (): void {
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

        $entity === 'room' && $action === 'update' => (function (): void {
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

        $entity === 'room' && $action === 'delete' => (function (): void {
            requireFields(['id']);
            deleteRoom((int) $_POST['id']);
        })(),

        // ════════════════════════════════════════════════════════════
        // TENANTS
        // ════════════════════════════════════════════════════════════

        $entity === 'tenant' && $action === 'list' => (function (): void {
            echo json_encode(['success' => true, 'data' => getAllTenants()]);
        })(),

        $entity === 'tenant' && $action === 'get' => (function (): void {
            $id  = (int) ($_GET['id'] ?? 0);
            $row = getTenantById($id);
            $row
                ? jsonResponse(true,  'OK', ['data' => $row])
                : jsonResponse(false, 'Tenant not found.');
        })(),

        $entity === 'tenant' && $action === 'create' => (function (): void {
            requireFields(['student_id', 'first_name', 'last_name', 'email', 'gender']);
            createTenant([
                'student_id'              => clean($_POST['student_id']),
                'first_name'              => clean($_POST['first_name']),
                'last_name'               => clean($_POST['last_name']),
                'email'                   => clean($_POST['email']),
                'phone'                   => clean($_POST['phone']   ?? ''),
                'gender'                  => clean($_POST['gender']),
                'course'                  => clean($_POST['course']  ?? ''),
                'year_level'              => (int) ($_POST['year_level'] ?? 1),
                'emergency_contact_name'  => clean($_POST['emergency_contact_name']  ?? ''),
                'emergency_contact_phone' => clean($_POST['emergency_contact_phone'] ?? ''),
            ]);
        })(),

        $entity === 'tenant' && $action === 'update' => (function (): void {
            requireFields(['id', 'student_id', 'first_name', 'last_name', 'email', 'gender']);
            updateTenant((int) $_POST['id'], [
                'student_id'              => clean($_POST['student_id']),
                'first_name'              => clean($_POST['first_name']),
                'last_name'               => clean($_POST['last_name']),
                'email'                   => clean($_POST['email']),
                'phone'                   => clean($_POST['phone']   ?? ''),
                'gender'                  => clean($_POST['gender']),
                'course'                  => clean($_POST['course']  ?? ''),
                'year_level'              => (int) ($_POST['year_level'] ?? 1),
                'emergency_contact_name'  => clean($_POST['emergency_contact_name']  ?? ''),
                'emergency_contact_phone' => clean($_POST['emergency_contact_phone'] ?? ''),
            ]);
        })(),

        $entity === 'tenant' && $action === 'delete' => (function (): void {
            requireFields(['id']);
            deleteTenant((int) $_POST['id']);
        })(),

        // ════════════════════════════════════════════════════════════
        // ALLOCATIONS
        // ════════════════════════════════════════════════════════════

        $entity === 'allocation' && $action === 'list' => (function (): void {
            echo json_encode(['success' => true, 'data' => getAllAllocations()]);
        })(),

        $entity === 'allocation' && $action === 'get' => (function (): void {
            $id  = (int) ($_GET['id'] ?? 0);
            $row = getAllocationById($id);
            $row
                ? jsonResponse(true,  'OK', ['data' => $row])
                : jsonResponse(false, 'Allocation not found.');
        })(),

        $entity === 'allocation' && $action === 'create' => (function (): void {
            requireFields(['tenant_id', 'room_id', 'check_in', 'status']);
            createAllocation(
                (int)  $_POST['tenant_id'],
                (int)  $_POST['room_id'],
                clean( $_POST['check_in']),
                !empty($_POST['check_out']) ? clean($_POST['check_out']) : null,
                clean( $_POST['status']),
                clean( $_POST['notes'] ?? '')
            );
        })(),

        $entity === 'allocation' && $action === 'update' => (function (): void {
            requireFields(['id', 'tenant_id', 'room_id', 'check_in', 'status']);
            updateAllocation(
                (int)  $_POST['id'],
                (int)  $_POST['tenant_id'],
                (int)  $_POST['room_id'],
                clean( $_POST['check_in']),
                !empty($_POST['check_out']) ? clean($_POST['check_out']) : null,
                clean( $_POST['status']),
                clean( $_POST['notes'] ?? '')
            );
        })(),

        $entity === 'allocation' && $action === 'delete' => (function (): void {
            requireFields(['id']);
            deleteAllocation((int) $_POST['id']);
        })(),

        // ════════════════════════════════════════════════════════════
        // DASHBOARD
        // ════════════════════════════════════════════════════════════

        $entity === 'dashboard' && $action === 'stats' => (function (): void {
            echo json_encode(['success' => true, 'data' => getDashboardStats()]);
        })(),

        // ════════════════════════════════════════════════════════════
        // FALLBACK — unknown route
        // ════════════════════════════════════════════════════════════
        default => jsonResponse(false, "Unknown endpoint: entity='{$entity}', action='{$action}'.")

    }; // end match

} catch (PDOException $e) {
    // Log the full PDO error server-side only — never expose DB details to the client
    error_log('[DormTrack] PDO Error in ' . $entity . '/' . $action . ': ' . $e->getMessage());
    jsonResponse(false, 'A database error occurred. Please try again later.');

} catch (Throwable $e) {
    error_log('[DormTrack] Unexpected Error: ' . $e->getMessage());
    jsonResponse(false, 'An unexpected server error occurred. Please try again.');
}

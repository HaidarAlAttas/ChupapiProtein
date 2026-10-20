<?php
/**
 * admin_guard.php – allows a script to continue only for a logged-in admin.
 *
 * Usage: require_once 'admin_guard.php'; at the top of any admin-only endpoint.
 * Non-admins receive HTTP 403 and the script stops.
 *
 * Author : Syed Muhammad Haidar
 */
require_once __DIR__ . '/json_response.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    sendJson('error', 'Access denied. Admins only.', null, 403);
}

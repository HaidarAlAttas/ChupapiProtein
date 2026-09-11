<?php
session_start();
include 'db_connect.php';

// Check if logged in and is admin (role = 'admin' in users table)
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["isAdmin" => false]);
    exit;
}

$id = (int) $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT role FROM users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();

$isAdmin = ($user && $user['role'] === 'admin');

echo json_encode(["isAdmin" => $isAdmin]);
?>

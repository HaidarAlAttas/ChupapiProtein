<?php
session_start();
include 'db_connect.php';

// Basic admin guard
if (!isset($_SESSION['user_id'])) {
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

$stats = [];

// Total products
$r = $conn->query("SELECT COUNT(*) as cnt FROM products");
$stats['products'] = $r->fetch_assoc()['cnt'];

// Total orders
$r = $conn->query("SELECT COUNT(*) as cnt FROM orders");
$stats['orders'] = $r->fetch_assoc()['cnt'];

// Total revenue
$r = $conn->query("SELECT SUM(total) as rev FROM orders");
$stats['revenue'] = $r->fetch_assoc()['rev'] ?? 0;

// Total users
$r = $conn->query("SELECT COUNT(*) as cnt FROM users");
$stats['users'] = $r->fetch_assoc()['cnt'];

header("Content-Type: application/json");
echo json_encode($stats);
?>

<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode([]);
    exit;
}

$stmt = $conn->prepare(
    "SELECT o.id, o.order_date, o.total, o.status, u.username
     FROM orders o
     LEFT JOIN users u ON o.user_id = u.id
     ORDER BY o.order_date DESC"
);
$stmt->execute();
$result = $stmt->get_result();

$orders = [];
while ($row = $result->fetch_assoc()) {
    $orders[] = $row;
}

header("Content-Type: application/json");
echo json_encode($orders);
?>

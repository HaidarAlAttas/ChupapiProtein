<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$name        = htmlspecialchars(trim($data['name'] ?? ''));
$brand       = htmlspecialchars(trim($data['brand'] ?? ''));
$price       = floatval($data['price'] ?? 0);
$image       = htmlspecialchars(trim($data['image'] ?? ''));
$description = htmlspecialchars(trim($data['description'] ?? ''));

if (!$name || !$brand || $price <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

$stmt = $conn->prepare(
    "INSERT INTO products (name, brand, price, image, description) VALUES (?, ?, ?, ?, ?)"
);
$stmt->bind_param("ssdss", $name, $brand, $price, $image, $description);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}
?>

<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$id          = (int)($data['id'] ?? 0);
$name        = htmlspecialchars(trim($data['name'] ?? ''));
$brand       = htmlspecialchars(trim($data['brand'] ?? ''));
$price       = floatval($data['price'] ?? 0);
$image       = htmlspecialchars(trim($data['image'] ?? ''));
$description = htmlspecialchars(trim($data['description'] ?? ''));

if (!$id || !$name || !$brand || $price <= 0) {
    echo json_encode(["status" => "error", "message" => "Missing required fields"]);
    exit;
}

$stmt = $conn->prepare(
    "UPDATE products SET name=?, brand=?, price=?, image=?, description=? WHERE id=?"
);
$stmt->bind_param("ssdssi", $name, $brand, $price, $image, $description, $id);

if ($stmt->execute()) {
    echo json_encode(["status" => "success"]);
} else {
    echo json_encode(["status" => "error", "message" => $conn->error]);
}
?>

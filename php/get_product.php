<?php
include 'db_connect.php';

$sql = "SELECT id, name, brand, price, image FROM products";
$result = $conn->query($sql);

$products = [];

while ($row = $result->fetch_assoc()) {
    // Normalize array keys (force lowercase) and types
    $products[] = [
        "id" => (int) $row["id"],
        "name" => $row["name"],
        "brand" => $row["brand"],
        "price" => (float) $row["price"],
        "image" => $row["image"]
    ];
}

header("Content-Type: application/json");
echo json_encode($products);
?>
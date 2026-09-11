<?php
include 'db_connect.php';

$sql = "SELECT id, name, brand, price, image, description FROM products ORDER BY name ASC";
$result = $conn->query($sql);

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = [
        "id"          => (int) $row["id"],
        "name"        => $row["name"],
        "brand"       => $row["brand"],
        "price"       => (float) $row["price"],
        "image"       => $row["image"],
        "description" => $row["description"] ?? ""
    ];
}

header("Content-Type: application/json");
echo json_encode($products);
?>

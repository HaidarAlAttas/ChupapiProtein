<?php
session_start();
include 'db_connect.php';

// Check login
if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in to add to cart.";
    exit;
}

// Validate inputs
if (!isset($_POST['id'], $_POST['size'], $_POST['quantity'])) {
    echo "Invalid request.";
    exit;
}

$id = (int) $_POST['id'];
$size = htmlspecialchars($_POST['size']);
$quantity = (int) $_POST['quantity'];

// Get product
$stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$product = $result->fetch_assoc();

if (!$product) {
    echo "Product not found.";
    exit;
}

// Init cart
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add or update item
$found = false;
foreach ($_SESSION['cart'] as &$item) {
    if ($item['id'] == $id && $item['size'] == $size) {
        $item['quantity'] += $quantity;
        $found = true;
        break;
    }
}

if (!$found) {
    $_SESSION['cart'][] = [
        "id" => $id,
        "name" => $product['name'],
        "price" => $product['price'],
        "size" => $size,
        "quantity" => $quantity
    ];
}

echo "Added to cart!";
?>
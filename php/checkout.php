<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    echo "You must be logged in to checkout.";
    exit;
}

if (empty($_SESSION['cart'])) {
    echo "Your cart is empty.";
    exit;
}

$user_id = $_SESSION['user_id'];
$cart = $_SESSION['cart'];

// calculate total
$total = 0;
foreach ($cart as $item) {
    $total += $item['price'] * $item['quantity'];
}

$items_json = json_encode($cart);

// save order
$stmt = $conn->prepare("INSERT INTO orders (user_id, total, items, status) VALUES (?, ?, ?, 'Paid')");
$stmt->bind_param("ids", $user_id, $total, $items_json);
$stmt->execute();

// clear cart
$_SESSION['cart'] = [];

echo "Payment successful. Your order has been placed!";
?>
<?php
session_start();

if (!isset($_GET['id'])) {
    echo "Invalid request";
    exit;
}

$id = (int) $_GET['id'];

if (!isset($_SESSION['cart'])) {
    echo "Cart is empty.";
    exit;
}

// rebuild the cart without the removed item
$_SESSION['cart'] = array_filter($_SESSION['cart'], function ($item) use ($id) {
    return $item['id'] != $id;
});

echo "Item removed successfully.";
?>
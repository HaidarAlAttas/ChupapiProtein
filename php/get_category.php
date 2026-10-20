<?php
/**
 * get_category.php – returns one category by ID (used before editing or deleting).
 * Method: GET ?id=...   Access: public
 *
 * Author : Syed Muhammad Haidar
 */
require_once 'json_response.php';
require_once 'db_connect.php';
require_once 'CategoryRepository.php';

$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false || $id === null) {
    sendJson('error', 'Please provide a valid category ID.', null, 400);
}

try {
    $category = (new CategoryRepository($conn))->findById($id);
} catch (Throwable $e) {
    sendJson('error', 'Could not load the category.', null, 500);
}

if ($category === null) {
    sendJson('not_found', "Category with ID {$id} not found.", null, 404);
}
sendJson('success', 'Category found.', $category->toArray());

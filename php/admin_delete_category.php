<?php
/**
 * admin_delete_category.php – Delete function: removes a category.
 * Method: POST (JSON { id })   Access: admin only
 * A category that still has products is not deleted (products must be moved first).
 *
 * Author : Syed Muhammad Haidar
 */
require_once 'admin_guard.php';
require_once 'db_connect.php';
require_once 'CategoryRepository.php';

$input = readJsonBody();
$id    = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

if ($id === false || $id === null) {
    sendJson('error', 'Please provide a valid category ID.', null, 400);
}

$repository = new CategoryRepository($conn);
$category   = $repository->findById($id);

if ($category === null) {
    sendJson('not_found', "Category with ID {$id} not found.", null, 404);
}

if ($category->getProductCount() > 0) {
    sendJson('error', "\"{$category->getName()}\" still has {$category->getProductCount()} product(s). "
        . 'Move them to another category before deleting it.', $category->toArray(), 409);
}

try {
    $repository->delete($id);
} catch (Throwable $e) {
    sendJson('error', 'Could not delete the category. Please try again.', null, 500);
}

sendJson('success', "Category \"{$category->getName()}\" deleted.", $category->toArray());

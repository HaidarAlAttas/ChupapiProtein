<?php
/**
 * admin_add_category.php – Create function: adds a new category.
 * Method: POST (JSON { name, description })   Access: admin only
 *
 * Author : Syed Muhammad Haidar
 */
require_once 'admin_guard.php';
require_once 'db_connect.php';
require_once 'CategoryRepository.php';

$input = readJsonBody();

try {
    // The Category setters validate the name and description
    $category = new Category((string) ($input['name'] ?? ''), $input['description'] ?? null);
} catch (InvalidArgumentException $e) {
    sendJson('error', $e->getMessage(), null, 422);
}

$repository = new CategoryRepository($conn);

if ($repository->nameExists($category->getName())) {
    sendJson('error', "A category named \"{$category->getName()}\" already exists.", null, 409);
}

try {
    $saved = $repository->create($category);
} catch (Throwable $e) {
    sendJson('error', 'Could not save the category. Please try again.', null, 500);
}

sendJson('success', "Category \"{$saved->getName()}\" added.", $saved->toArray(), 201);

<?php
/**
 * admin_edit_category.php – Edit function: updates a category's name and description.
 * Method: POST (JSON { id, name, description })   Access: admin only
 * Returns both the old and the new values so the page can show what changed.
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

$before = $category->toArray();

try {
    $category->setName((string) ($input['name'] ?? ''));
    $category->setDescription($input['description'] ?? null);
} catch (InvalidArgumentException $e) {
    sendJson('error', $e->getMessage(), null, 422);
}

if ($repository->nameExists($category->getName(), $id)) {
    sendJson('error', "A category named \"{$category->getName()}\" already exists.", null, 409);
}

try {
    $updated = $repository->update($category);
} catch (Throwable $e) {
    sendJson('error', 'Could not update the category. Please try again.', null, 500);
}

sendJson('success', "Category \"{$updated->getName()}\" updated.", [
    'before' => $before,
    'after'  => $updated->toArray(),
]);

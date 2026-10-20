<?php
/**
 * get_categories.php – Data display: returns all categories with their product count.
 * Method: GET   Access: public (customers browse categories too, UC-06)
 *
 * Author : Syed Muhammad Haidar
 */
require_once 'json_response.php';
require_once 'db_connect.php';
require_once 'CategoryRepository.php';

try {
    $categories = (new CategoryRepository($conn))->findAll();
    sendJson('success', count($categories) . ' categor' . (count($categories) === 1 ? 'y' : 'ies') . ' found.',
        array_map(fn(Category $c) => $c->toArray(), $categories));
} catch (Throwable $e) {
    sendJson('error', 'Could not load categories.', null, 500);
}

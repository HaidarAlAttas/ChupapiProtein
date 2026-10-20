<?php
/**
 * search_categories.php – Search function for categories.
 * Method: GET ?keyword=...   Access: public
 * Search criteria: keyword matches the name or description (partial), or the exact ID.
 * Returns status "not_found" with a message when nothing matches.
 *
 * Author : Syed Muhammad Haidar
 */
require_once 'json_response.php';
require_once 'db_connect.php';
require_once 'CategoryRepository.php';

$keyword = trim($_GET['keyword'] ?? '');

if ($keyword === '') {
    sendJson('error', 'Please enter a keyword to search.', [], 400);
}
if (mb_strlen($keyword) > 100) {
    sendJson('error', 'Keyword must be 100 characters or fewer.', [], 400);
}

try {
    $results = (new CategoryRepository($conn))->search($keyword);
} catch (Throwable $e) {
    sendJson('error', 'Search failed. Please try again.', [], 500);
}

if (count($results) === 0) {
    sendJson('not_found', "No category found matching \"{$keyword}\".", [], 404);
}

sendJson('success', count($results) . " result(s) found for \"{$keyword}\".",
    array_map(fn(Category $c) => $c->toArray(), $results));

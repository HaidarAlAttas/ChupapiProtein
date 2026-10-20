<?php
/**
 * json_response.php – shared helper for API scripts.
 *
 * Sends a JSON body with an HTTP status code and stops the script, so every
 * endpoint answers in the same format: { "status": ..., "message": ..., "data": ... }.
 *
 * Author : Syed Muhammad Haidar
 */

/** Send a JSON response and end the request. */
function sendJson(string $status, string $message, $data = null, int $httpCode = 200): void
{
    http_response_code($httpCode);
    header('Content-Type: application/json');
    echo json_encode([
        'status'  => $status,     // "success" | "not_found" | "error"
        'message' => $message,
        'data'    => $data,
    ]);
    exit;
}

/** Read the JSON request body as an array (empty array when missing or invalid). */
function readJsonBody(): array
{
    $data = json_decode(file_get_contents('php://input'), true);
    return is_array($data) ? $data : [];
}

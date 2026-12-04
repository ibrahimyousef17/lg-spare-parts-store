<?php

require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');

function favorite_json_response(int $status, array $data): void
{
    http_response_code($status);

    echo json_encode(
        $data,
        JSON_UNESCAPED_UNICODE
    );

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    favorite_json_response(405, [
        'success' => false,
        'message' => 'Method not allowed.',
    ]);
}

if (!customer_logged_in()) {
    favorite_json_response(401, [
        'success' => false,
        'message' => 'Login required.',
    ]);
}

csrf_check();

$customer = current_customer();
$productId = (int) ($_POST['product_id'] ?? 0);

if (!$customer || $productId <= 0) {
    favorite_json_response(422, [
        'success' => false,
        'message' => 'Invalid request.',
    ]);
}

$db = db();

$productStmt = $db->prepare("
    SELECT id
    FROM products
    WHERE id = :product_id
    LIMIT 1
");

$productStmt->execute([
    'product_id' => $productId,
]);

if (!$productStmt->fetchColumn()) {
    favorite_json_response(404, [
        'success' => false,
        'message' => 'Product not found.',
    ]);
}

$deleteStmt = $db->prepare("
    DELETE FROM favorites
    WHERE user_id = :user_id
      AND product_id = :product_id
    LIMIT 1
");

$deleteStmt->execute([
    'user_id' => $customer['id'],
    'product_id' => $productId,
]);

if ($deleteStmt->rowCount() > 0) {
    favorite_json_response(200, [
        'success' => true,
        'is_favorite' => false,
        'message' => 'Removed from favorites.',
    ]);
}

$insertStmt = $db->prepare("
    INSERT IGNORE INTO favorites (user_id, product_id)
    VALUES (:user_id, :product_id)
");

$insertStmt->execute([
    'user_id' => $customer['id'],
    'product_id' => $productId,
]);

favorite_json_response(200, [
    'success' => true,
    'is_favorite' => true,
    'message' => 'Added to favorites.',
]);
<?php
declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';

require_admin();

header('X-Robots-Tag: noindex, nofollow');
header('X-Content-Type-Options: nosniff');

$paymentId = max(0, (int)($_GET['id'] ?? 0));

if ($paymentId < 1) {
    http_response_code(404);
    exit('Receipt not found.');
}

$stmt = db()->prepare("
    SELECT receipt_path
    FROM payments
    WHERE id = :id
    LIMIT 1
");

$stmt->execute([':id' => $paymentId]);
$payment = $stmt->fetch();

if (!$payment || empty($payment['receipt_path'])) {
    http_response_code(404);
    exit('Receipt not found.');
}

/*
 * receipt_path stores the filename only.
 * Files are kept outside the public uploads directory.
 */
$fileName = (string)$payment['receipt_path'];

if (
    $fileName !== basename($fileName)
    || $fileName === ''
    || str_contains($fileName, "\0")
) {
    http_response_code(404);
    exit('Receipt not found.');
}

$receiptDirectory = realpath(
    __DIR__ . '/../storage/payment-receipts'
);

if ($receiptDirectory === false) {
    http_response_code(404);
    exit('Receipt not found.');
}

$filePath = realpath(
    $receiptDirectory . DIRECTORY_SEPARATOR . $fileName
);

if (
    $filePath === false
    || !is_file($filePath)
    || !str_starts_with(
        $filePath,
        $receiptDirectory . DIRECTORY_SEPARATOR
    )
) {
    http_response_code(404);
    exit('Receipt not found.');
}

if (!class_exists(finfo::class)) {
    http_response_code(500);
    exit('File inspection is unavailable.');
}

$finfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $finfo->file($filePath);

$allowedTypes = [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
    'image/webp' => 'webp',
    'application/pdf' => 'pdf',
];

if (!isset($allowedTypes[$mimeType])) {
    http_response_code(415);
    exit('Unsupported receipt file.');
}

$extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

if ($extension !== $allowedTypes[$mimeType]) {
    http_response_code(415);
    exit('Invalid receipt file.');
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string)filesize($filePath));
header('Content-Disposition: inline; filename="receipt.' . $extension . '"');
header('Cache-Control: private, no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($filePath);
exit;
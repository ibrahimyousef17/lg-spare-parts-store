<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/returns.php';

$isAdmin = admin_logged_in();
if ($isAdmin) {
    require_admin();
    $ownerCheck = true;
} else {
    require_customer();
    $customer = current_customer();
    $ownerCheck = false;
}
$returnId = (int)($_GET['id'] ?? 0);
$type = (string)($_GET['type'] ?? 'proof');
$attachmentId = (int)($_GET['attachment'] ?? 0);

if ($attachmentId > 0) {
    $sql = 'SELECT ra.file_path FROM return_attachments ra INNER JOIN return_requests rr ON rr.id=ra.return_request_id WHERE ra.id=:attachment AND rr.id=:id';
    $st=db()->prepare($sql);
    $st->execute([':attachment'=>$attachmentId,':id'=>$returnId]);
    $relative=(string)$st->fetchColumn();
} else {
    $st=db()->prepare('SELECT rf.proof_path FROM refunds rf INNER JOIN return_requests rr ON rr.id=rf.return_request_id WHERE rr.id=:id');
    $st->execute([':id'=>$returnId]);
    $relative=(string)$st->fetchColumn();
}
if ($relative === '') { http_response_code(404); exit; }
$owner=db()->prepare('SELECT user_id FROM return_requests WHERE id=:id');
$owner->execute([':id'=>$returnId]);
$userId=(int)$owner->fetchColumn();
if (!$ownerCheck && $userId !== (int)$customer['id']) { http_response_code(404); exit; }

$base=realpath(ROOT_PATH.'/storage');
$file=realpath(ROOT_PATH.'/storage/'.$relative);
if (!$base || !$file || strpos($file,$base.DIRECTORY_SEPARATOR)!==0 || !is_file($file)) { http_response_code(404); exit; }
$mime=(new finfo(FILEINFO_MIME_TYPE))->file($file);
$allowed=['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
if (!isset($allowed[$mime])) { http_response_code(404); exit; }
header('Content-Type: '.$mime);
header('Content-Length: '.filesize($file));
header('Content-Disposition: inline; filename="return-proof.'.$allowed[$mime].'"');
header('Cache-Control: private, no-store, max-age=0');
readfile($file);

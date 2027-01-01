<?php
require_once __DIR__ . '/../includes/init.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/donation-functions.php';

require_admin();

$id = (int)($_GET['id'] ?? 0);
$donation = $id > 0 && donations_table_ready() ? get_donation_by_id($id) : null;

if (!$donation || empty($donation['slip_path'])) {
    http_response_code(404);
    exit;
}

$filePath = UPLOAD_BASE_PATH . '/payment-proofs/' . basename($donation['slip_path']);

if (!is_file($filePath)) {
    http_response_code(404);
    exit;
}

$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$mime = match ($ext) {
    'png'  => 'image/png',
    'webp' => 'image/webp',
    default => 'image/jpeg',
};

header('Content-Type: ' . $mime);
header('X-Content-Type-Options: nosniff');
header('Content-Length: ' . filesize($filePath));
header('Cache-Control: private, max-age=3600');

readfile($filePath);
exit;

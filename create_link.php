<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);

$name = isset($input['name']) ? trim($input['name']) : '';
$redirect_url = isset($input['redirect_url']) ? trim($input['redirect_url']) : 'https://www.google.com';

if (empty($name)) {
    http_response_code(400);
    echo json_encode(['error' => 'Link name is required']);
    exit;
}

if (!filter_var($redirect_url, FILTER_VALIDATE_URL)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid redirect URL']);
    exit;
}

$link_id = bin2hex(random_bytes(8));

$links_dir = __DIR__ . '/data/tracking/links/';
if (!is_dir($links_dir)) {
    mkdir($links_dir, 0755, true);
}

$link_data = [
    'id' => $link_id,
    'name' => $name,
    'redirect_url' => $redirect_url,
    'created_at' => date('Y-m-d H:i:s'),
    'visits' => 0,
    'last_visit' => null
];

$link_file = $links_dir . $link_id . '.json';
file_put_contents($link_file, json_encode($link_data, JSON_PRETTY_PRINT));

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'];
$tracking_url = "{$protocol}://{$host}/track.php?id={$link_id}";

echo json_encode([
    'success' => true,
    'link_id' => $link_id,
    'tracking_url' => $tracking_url,
    'name' => $name,
    'redirect_url' => $redirect_url,
    'created_at' => $link_data['created_at']
]);
?>

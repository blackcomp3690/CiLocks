<?php

header('Content-Type: text/html; charset=utf-8');

$link_id = isset($_GET['id']) ? $_GET['id'] : '';

if (empty($link_id)) {
    http_response_code(404);
    die('Invalid tracking link');
}

$links_dir = __DIR__ . '/data/tracking/links/';
$visitors_dir = __DIR__ . '/data/tracking/visitors/';
$link_file = $links_dir . $link_id . '.json';

if (!file_exists($link_file)) {
    http_response_code(404);
    die('Tracking link not found');
}

$link_data = json_decode(file_get_contents($link_file), true);

$ip_address = '';
if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
    $ip_address = $_SERVER['HTTP_CLIENT_IP'];
} elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
    $ip_address = $_SERVER['HTTP_X_FORWARDED_FOR'];
} else {
    $ip_address = $_SERVER['REMOTE_ADDR'];
}

$user_agent = isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : 'Unknown';
$referer = isset($_SERVER['HTTP_REFERER']) ? $_SERVER['HTTP_REFERER'] : 'Direct';

$location_data = @file_get_contents("https://ipapi.co/{$ip_address}/json/");
$location = $location_data ? json_decode($location_data, true) : [];

$visitor_data = [
    'timestamp' => date('Y-m-d H:i:s'),
    'ip' => $ip_address,
    'user_agent' => $user_agent,
    'referer' => $referer,
    'location' => [
        'city' => isset($location['city']) ? $location['city'] : 'Unknown',
        'region' => isset($location['region']) ? $location['region'] : 'Unknown',
        'country' => isset($location['country_name']) ? $location['country_name'] : 'Unknown',
        'country_code' => isset($location['country_code']) ? $location['country_code'] : 'Unknown',
        'latitude' => isset($location['latitude']) ? $location['latitude'] : null,
        'longitude' => isset($location['longitude']) ? $location['longitude'] : null,
        'timezone' => isset($location['timezone']) ? $location['timezone'] : 'Unknown',
        'isp' => isset($location['org']) ? $location['org'] : 'Unknown'
    ]
];

$visitor_id = uniqid('visitor_', true);
$visitor_file = $visitors_dir . $link_id . '_' . $visitor_id . '.json';
file_put_contents($visitor_file, json_encode($visitor_data, JSON_PRETTY_PRINT));

$link_data['visits'] = isset($link_data['visits']) ? $link_data['visits'] + 1 : 1;
$link_data['last_visit'] = date('Y-m-d H:i:s');
file_put_contents($link_file, json_encode($link_data, JSON_PRETTY_PRINT));

$redirect_url = isset($link_data['redirect_url']) ? $link_data['redirect_url'] : 'https://www.google.com';

header("Location: {$redirect_url}");
exit;
?>

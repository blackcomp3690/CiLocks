<?php

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

$links_dir = __DIR__ . '/data/tracking/links/';
$visitors_dir = __DIR__ . '/data/tracking/visitors/';

$action = isset($_GET['action']) ? $_GET['action'] : 'list';

if ($action === 'list') {
    $links = [];
    
    if (is_dir($links_dir)) {
        $files = glob($links_dir . '*.json');
        
        foreach ($files as $file) {
            $link_data = json_decode(file_get_contents($file), true);
            if ($link_data) {
                $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
                $host = $_SERVER['HTTP_HOST'];
                $link_data['tracking_url'] = "{$protocol}://{$host}/track.php?id={$link_data['id']}";
                $links[] = $link_data;
            }
        }
        
        usort($links, function($a, $b) {
            return strtotime($b['created_at']) - strtotime($a['created_at']);
        });
    }
    
    echo json_encode(['success' => true, 'links' => $links]);
    
} elseif ($action === 'details') {
    
    $link_id = isset($_GET['id']) ? $_GET['id'] : '';
    
    if (empty($link_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Link ID is required']);
        exit;
    }
    
    $link_file = $links_dir . $link_id . '.json';
    
    if (!file_exists($link_file)) {
        http_response_code(404);
        echo json_encode(['error' => 'Link not found']);
        exit;
    }
    
    $link_data = json_decode(file_get_contents($link_file), true);
    
    $visitors = [];
    if (is_dir($visitors_dir)) {
        $visitor_files = glob($visitors_dir . $link_id . '_*.json');
        
        foreach ($visitor_files as $file) {
            $visitor_data = json_decode(file_get_contents($file), true);
            if ($visitor_data) {
                $visitors[] = $visitor_data;
            }
        }
        
        usort($visitors, function($a, $b) {
            return strtotime($b['timestamp']) - strtotime($a['timestamp']);
        });
    }
    
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'];
    $link_data['tracking_url'] = "{$protocol}://{$host}/track.php?id={$link_data['id']}";
    
    echo json_encode([
        'success' => true,
        'link' => $link_data,
        'visitors' => $visitors
    ]);
    
} elseif ($action === 'delete') {
    
    $link_id = isset($_GET['id']) ? $_GET['id'] : '';
    
    if (empty($link_id)) {
        http_response_code(400);
        echo json_encode(['error' => 'Link ID is required']);
        exit;
    }
    
    $link_file = $links_dir . $link_id . '.json';
    
    if (!file_exists($link_file)) {
        http_response_code(404);
        echo json_encode(['error' => 'Link not found']);
        exit;
    }
    
    unlink($link_file);
    
    $visitor_files = glob($visitors_dir . $link_id . '_*.json');
    foreach ($visitor_files as $file) {
        unlink($file);
    }
    
    echo json_encode(['success' => true, 'message' => 'Link deleted successfully']);
    
} else {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid action']);
}
?>

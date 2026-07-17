<?php

/**
 * Router for PHP built-in server.
 * Serves static files first, then routes API requests to index.php.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

// Map root to index.html
if ($uri === '/') {
    $uri = '/index.html';
}

// Serve static files
$filePath = __DIR__ . '/public' . $uri;

if (file_exists($filePath) && is_file($filePath)) {
    $ext = pathinfo($filePath, PATHINFO_EXTENSION);
    
    $mimeTypes = [
        'html' => 'text/html; charset=utf-8',
        'css'  => 'text/css; charset=utf-8',
        'js'   => 'application/javascript; charset=utf-8',
        'json' => 'application/json',
        'png'  => 'image/png',
        'jpg'  => 'image/jpeg',
        'svg'  => 'image/svg+xml',
        'ico'  => 'image/x-icon',
    ];
    
    $mimeType = $mimeTypes[$ext] ?? 'application/octet-stream';
    
    header("Content-Type: {$mimeType}");
    header("Cache-Control: no-cache");
    readfile($filePath);
    return true;
}

// Route API requests to index.php
if (strpos($uri, '/api/') === 0) {
    require __DIR__ . '/public/index.php';
    return true;
}

// 404 for anything else
http_response_code(404);
echo json_encode(['error' => 'Not found']);

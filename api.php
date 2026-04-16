<?php
/**
 * Visitor Logger — appends IP + User-Agent to visitors.json
 * Called via POST from the frontend on every page load.
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

$file = __DIR__ . '/visitors.json';

// Read existing entries
$visitors = [];
if (file_exists($file)) {
    $raw = file_get_contents($file);
    $visitors = json_decode($raw, true) ?: [];
}

// Gather visitor info
$ip = $_SERVER['HTTP_X_FORWARDED_FOR']
    ?? $_SERVER['HTTP_CLIENT_IP']
    ?? $_SERVER['REMOTE_ADDR']
    ?? 'unknown';

// Take only the first IP if comma-separated
$ip = trim(explode(',', $ip)[0]);

$entry = [
    'ip'         => $ip,
    'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
    'timestamp'  => date('c'),               // ISO 8601
    'page'       => $_SERVER['HTTP_REFERER'] ?? '/',
];

// Skip duplicate if same IP visited within last 5 min
$dominated = false;
foreach (array_reverse($visitors) as $v) {
    if ($v['ip'] === $ip) {
        $last = strtotime($v['timestamp']);
        if (time() - $last < 300) {
            $dominated = true;
        }
        break;
    }
}

if (!$dominated) {
    $visitors[] = $entry;
    file_put_contents($file, json_encode($visitors, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

echo json_encode(['status' => 'ok', 'logged' => !$dominated]);

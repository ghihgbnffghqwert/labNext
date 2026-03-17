<?php
// Видає останні N записів performance-логу у JSON (для dashboard).

define('DIR', dirname(__DIR__));
$file = DIR . '/var/log/perf.log';
$limit = (int)($_GET['limit'] ?? 200);
if ($limit <= 0 || $limit > 2000) {
    $limit = 200;
}

header('Content-Type: application/json; charset=utf-8');

if (!is_file($file)) {
    echo "[]";
    exit;
}

$lines = @file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if (!$lines) {
    echo "[]";
    exit;
}

$lines = array_slice($lines, -$limit);
$out = [];
foreach ($lines as $ln) {
    $row = json_decode($ln, true);
    if (is_array($row)) {
        $out[] = $row;
    }
}

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

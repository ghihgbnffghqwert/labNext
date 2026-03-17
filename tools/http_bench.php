<?php
// HTTP benchmark для index.php.
// Запуск (в контейнері): php tools/http_bench.php "http://127.0.0.1:8765/?perf=1&cache=0"

$url = $argv[1] ?? 'http://127.0.0.1:8765/?perf=1&cache=1';
$iters = (int)($argv[2] ?? 50);
$warm = (int)($argv[3] ?? 5);

function ms(callable $fn): float {
    $t0 = hrtime(true);
    $fn();
    return (hrtime(true) - $t0) / 1e6;
}

// warmup
for ($i=0;$i<$warm;$i++) {
    @file_get_contents($url);
}

$times = [];
for ($i=0;$i<$iters;$i++) {
    $times[] = ms(function() use ($url) {
        $r = @file_get_contents($url);
        if ($r === false) {
            throw new RuntimeException('Request failed: ' . $url);
        }
    });
}

sort($times);
$avg = array_sum($times)/count($times);
$p95 = $times[(int)floor(0.95*(count($times)-1))];
$out = [
    'url' => $url,
    'iters' => $iters,
    'avg_ms' => round($avg, 3),
    'p95_ms' => round($p95, 3),
    'min_ms' => round($times[0], 3),
    'max_ms' => round($times[count($times)-1], 3),
];

echo json_encode($out, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";

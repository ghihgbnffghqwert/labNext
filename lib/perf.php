<?php
/**
 * Мінімальний збір метрик продуктивності (час/пам'ять/запити до БД).
 *
 * @package Lab
 */

/**
 * Ініціалізує збір метрик для поточного запиту.
 *
 * @return void
 */
function perf_start()
{
    $GLOBALS['__perf'] = [
        't0' => hrtime(true),
        'mem0' => memory_get_usage(true),
        'queries' => [],
    ];
}

/**
 * Реєструє виконаний запит до БД.
 *
 * @param string $sql SQL-запит
 * @param float $ms Час виконання в мс
 * @return void
 */
function perf_add_query(string $sql, float $ms)
{
    if (!isset($GLOBALS['__perf'])) {
        return;
    }
    $GLOBALS['__perf']['queries'][] = ['sql' => $sql, 'ms' => $ms];
}

/**
 * Повертає зведення метрик для поточного запиту.
 *
 * @return array{ms_total:float,mem_mb:float,mem_peak_mb:float,query_count:int,query_ms_total:float}
 */
function perf_summary(): array
{
    $p = $GLOBALS['__perf'] ?? null;
    $msTotal = $p ? (hrtime(true) - $p['t0']) / 1e6 : 0.0;
    $mem = (memory_get_usage(true)) / 1024 / 1024;
    $memPeak = (memory_get_peak_usage(true)) / 1024 / 1024;

    $q = $p['queries'] ?? [];
    $qCount = count($q);
    $qMs = 0.0;
    foreach ($q as $row) {
        $qMs += (float)($row['ms'] ?? 0);
    }

    return [
        'ms_total' => round($msTotal, 3),
        'mem_mb' => round($mem, 3),
        'mem_peak_mb' => round($memPeak, 3),
        'query_count' => $qCount,
        'query_ms_total' => round($qMs, 3),
    ];
}

/**
 * Рендерить компактний блок метрик у HTML (для ?perf=1).
 *
 * @return string
 */
function perf_render_badge(): string
{
    $s = perf_summary();
    return '<div class="small text-muted">'
        . 'perf: ' . htmlspecialchars((string)$s['ms_total']) . ' ms; '
        . 'mem: ' . htmlspecialchars((string)$s['mem_mb']) . ' MB (peak ' . htmlspecialchars((string)$s['mem_peak_mb']) . ' MB); '
        . 'db: ' . htmlspecialchars((string)$s['query_count']) . ' q / ' . htmlspecialchars((string)$s['query_ms_total']) . ' ms'
        . '</div>';
}

/**
 * Записує метрики в лог (jsonl) для подальшого аналізу/графіків.
 *
 * @param string $label Мітка операції (наприклад, 'index')
 * @return void
 */
function perf_log(string $label): void
{
    if (!defined('DIR')) {
        return;
    }
    $s = perf_summary();
    $row = array_merge(
        [
            'ts' => date('c'),
            'label' => $label,
            'cache' => isset($_GET['cache']) ? (string)$_GET['cache'] : null,
        ],
        $s
    );
    $file = DIR . '/var/log/perf.log';
    @file_put_contents($file, json_encode($row, JSON_UNESCAPED_SLASHES) . \"\\n\", FILE_APPEND);
}

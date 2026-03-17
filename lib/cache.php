<?php
/**
 * Простий файловий кеш для зменшення кількості запитів та часу відповіді.
 *
 * @package Lab
 */

/**
 * Чи ввімкнений кеш.
 *
 * @return bool
 */
function cache_enabled(): bool
{
    if (isset($_GET['cache'])) {
        $v = strtolower((string)$_GET['cache']);
        return !in_array($v, ['0', 'false', 'off', 'no'], true);
    }
    $v = getenv('APP_CACHE');
    if ($v === false || $v === '') {
        return true;
    }
    return !in_array(strtolower($v), ['0', 'false', 'off', 'no'], true);
}

/**
 * Повертає шлях до файлу кешу.
 *
 * @param string $key
 * @return string
 */
function cache_file(string $key): string
{
    $safe = preg_replace('/[^a-zA-Z0-9._-]+/', '_', $key);
    return DIR . '/var/cache/' . $safe . '.json';
}

/**
 * Отримати значення з кешу.
 *
 * @param string $key
 * @param int $ttlSeconds
 * @return mixed|null
 */
function cache_get(string $key, int $ttlSeconds)
{
    if (!cache_enabled()) {
        return null;
    }
    $file = cache_file($key);
    if (!is_file($file)) {
        return null;
    }
    $age = time() - filemtime($file);
    if ($age > $ttlSeconds) {
        return null;
    }
    $raw = file_get_contents($file);
    if ($raw === false || $raw === '') {
        return null;
    }
    $decoded = json_decode($raw, true);
    return $decoded;
}

/**
 * Зберегти значення в кеш.
 *
 * @param string $key
 * @param mixed $value
 * @return void
 */
function cache_set(string $key, $value): void
{
    if (!cache_enabled()) {
        return;
    }
    $file = cache_file($key);
    @file_put_contents($file, json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
}

/**
 * Отримати з кешу або обчислити й закешувати.
 *
 * @param string $key
 * @param int $ttlSeconds
 * @param callable $fn
 * @return mixed
 */
function cache_remember(string $key, int $ttlSeconds, callable $fn)
{
    $v = cache_get($key, $ttlSeconds);
    if ($v !== null) {
        return $v;
    }
    $v = $fn();
    cache_set($key, $v);
    return $v;
}

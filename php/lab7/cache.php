<?php
// Файловий кеш із TTL (Крок 6)
function cacheFile(string $key): string
{
    return sys_get_temp_dir() . '/league_cache_' . md5($key) . '.json';
}

function cached(string $key, int $ttl, callable $producer): mixed
{
    $file = cacheFile($key);
    if (is_file($file) && (time() - filemtime($file)) < $ttl) {
        return json_decode(file_get_contents($file), true);
    }
    $result = $producer();
    file_put_contents($file, json_encode($result, JSON_UNESCAPED_UNICODE), LOCK_EX);
    return $result;
}

// Явна інвалідація після зміни даних
function clearCache(): void
{
    foreach (glob(sys_get_temp_dir() . '/league_cache_*.json') ?: [] as $f) {
        @unlink($f);
    }
}

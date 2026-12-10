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
        $raw = file_get_contents($file);
        $val = $raw === false ? null : json_decode($raw, true);
        if ($val !== null) {
            return $val;                       // пошкоджений/порожній файл = промах
        }
    }
    $result = $producer();
    // атомарний запис: тимчасовий файл + rename, читач ніколи не бачить половини
    $tmp = $file . '.' . getmypid();
    file_put_contents($tmp, json_encode($result, JSON_UNESCAPED_UNICODE));
    rename($tmp, $file);
    return $result;
}

// Явна інвалідація після зміни даних
function clearCache(): void
{
    foreach (glob(sys_get_temp_dir() . '/league_cache_*.json') ?: [] as $f) {
        @unlink($f);
    }
}
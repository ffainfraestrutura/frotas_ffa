<?php
/** Configuração compartilhada e leitura de variáveis de ambiente. */
if (!function_exists('app_root')) {
    function app_root(): string
    {
        return dirname(__DIR__);
    }
}

if (!function_exists('app_env')) {
    function app_env(string $key, ?string $default = null): ?string
    {
        static $loaded = false;
        if (!$loaded) {
            $loaded = true;
            $envFile = app_root() . DIRECTORY_SEPARATOR . '.env';
            if (is_readable($envFile)) {
                foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
                    $line = trim($line);
                    if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                        continue;
                    }
                    [$name, $value] = explode('=', $line, 2);
                    $name = trim($name);
                    $value = trim(trim($value), "\\\"'");
                    if ($name !== '' && getenv($name) === false) {
                        putenv($name . '=' . $value);
                        $_ENV[$name] = $value;
                    }
                }
            }
        }
        $value = getenv($key);
        return $value === false ? $default : (string) $value;
    }
}

if (!function_exists('app_url')) {
    function app_url(string $path = ''): string
    {
        $base = trim((string) app_env('APP_BASE_URL', ''));

        if ($base === '') {
            $https = (
                (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
                || (($_SERVER['HTTP_CF_VISITOR'] ?? '') !== '' &&
                    strpos($_SERVER['HTTP_CF_VISITOR'], 'https') !== false)
            );

            $scheme = $https ? 'https' : 'http';

            $base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost');
        }

        $appPath = trim((string) app_env('APP_PATH', ''), '/');

        $url = rtrim($base, '/') . ($appPath === '' ? '' : '/' . $appPath);

        return $url . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }
}

if (!function_exists('app_required_url')) {
    function app_required_url(string $key): string
    {
        $url = trim((string) app_env($key, ''));
        if ($url === '') {
            throw new RuntimeException("Configure {$key} no arquivo .env.");
        }
        return rtrim($url, '/');
    }
}

if (!function_exists('app_asset_url')) {
    function app_asset_url(string $path = ''): string
    {
        $base = trim((string) app_env('ASSETS_BASE_URL', ''));
        if ($base === '') {
            $base = app_url((string) app_env('ASSETS_PATH', ''));
        }
        return rtrim($base, '/') . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }
}

if (!function_exists('app_document_url')) {
    function app_document_url(string $path = ''): string
    {
        $base = trim((string) app_env('DOCUMENTS_BASE_URL', ''));
        if ($base === '') {
            $base = app_url((string) app_env('DOCUMENTS_PATH', ''));
        }
        return rtrim($base, '/') . ($path === '' ? '' : '/' . ltrim($path, '/'));
    }
}

if (!function_exists('app_latin1_to_utf8')) {
    function app_latin1_to_utf8($value): string
    {
        $converted = iconv('ISO-8859-1', 'UTF-8', (string) $value);
        return $converted === false ? (string) $value : $converted;
    }
}

if (!function_exists('app_utf8_to_latin1')) {
    function app_utf8_to_latin1($value): string
    {
        $converted = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', (string) $value);
        return $converted === false ? (string) $value : $converted;
    }
}

if (!function_exists('app_strftime')) {
    function app_strftime(string $format, ?int $timestamp = null, bool $utc = false): string
    {
        $timezone = $utc ? new DateTimeZone('UTC') : new DateTimeZone(date_default_timezone_get());
        $date = $timestamp === null
            ? new DateTimeImmutable('now', $timezone)
            : (new DateTimeImmutable('@' . $timestamp))->setTimezone($timezone);
        $weekdays = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
        $weekdaysShort = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
        $months = [1 => 'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
        $monthsShort = [1 => 'jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
        $weekday = (int) $date->format('w');
        $month = (int) $date->format('n');
        $tokens = [
            '%%' => '%', '%a' => $weekdaysShort[$weekday], '%A' => $weekdays[$weekday],
            '%b' => $monthsShort[$month], '%h' => $monthsShort[$month], '%B' => $months[$month],
            '%c' => $weekdaysShort[$weekday] . ' ' . $monthsShort[$month] . ' ' . $date->format('j H:i:s Y'),
            '%x' => $date->format('d/m/y'), '%X' => $date->format('H:i:s'),
            '%D' => $date->format('m/d/y'), '%F' => $date->format('Y-m-d'),
            '%R' => $date->format('H:i'), '%T' => $date->format('H:i:s'),
            '%r' => $date->format('h:i:s A'), '%P' => strtolower($date->format('A')),
            '%C' => substr($date->format('Y'), 0, 2), '%d' => $date->format('d'),
            '%e' => str_pad($date->format('j'), 2, ' ', STR_PAD_LEFT), '%H' => $date->format('H'),
            '%I' => $date->format('h'), '%k' => str_pad($date->format('G'), 2, ' ', STR_PAD_LEFT),
            '%l' => str_pad($date->format('g'), 2, ' ', STR_PAD_LEFT), '%j' => $date->format('z') + 1,
            '%m' => $date->format('m'), '%M' => $date->format('i'), '%n' => "\n", '%t' => "\t",
            '%p' => $date->format('A'), '%S' => $date->format('s'), '%u' => $date->format('N'),
            '%U' => sprintf('%02d', (int) floor(((int) $date->format('z') + 7 - (int) $date->format('w')) / 7)),
            '%V' => $date->format('W'), '%w' => $date->format('w'), '%W' => $date->format('W'),
            '%y' => $date->format('y'), '%Y' => $date->format('Y'), '%z' => $date->format('O'),
            '%Z' => $date->format('T'), '%s' => $date->format('U'),
        ];
        return strtr($format, $tokens);
    }
}

if (!function_exists('app_gmstrftime')) {
    function app_gmstrftime(string $format, ?int $timestamp = null): string
    {
        return app_strftime($format, $timestamp, true);
    }
}

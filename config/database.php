<?php
require_once __DIR__ . '/bootstrap.php';

function app_db_config(string $profile = 'FROTAS'): array
{
    $prefixes = [
        'FROTAS' => 'DB_',
        'PONTO' => 'DB_',
        'INDICADOR' => 'DB_',
        'INDICADOR_LOCAL' => 'DB_',
        'FROTAS_ALT' => 'DB_',
        'COMBUSTIVEL' => 'DB_',
    ];
    $profile = strtoupper($profile);
    if (!isset($prefixes[$profile])) {
        throw new InvalidArgumentException("Perfil de banco desconhecido: {$profile}");
    }
    $prefix = $prefixes[$profile];
    $config = [
        'host' => app_env($prefix . 'HOST'),
        'name' => app_env($prefix . 'NAME'),
        'user' => app_env($prefix . 'USER'),
        'password' => app_env($prefix . 'PASSWORD'),
        'port' => app_env($prefix . 'PORT'),
    ];
    if (!$config['host'] || !$config['name'] || $config['user'] === null || $config['password'] === null) {
        throw new RuntimeException("Configuração incompleta para o banco {$profile}; confira o arquivo .env.");
    }
    return $config;
}

function app_db_connect(string $dsn, string $username, string $password, array $options = []): PDO
{
    $defaults = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    return new PDO($dsn, $username, $password, $options + $defaults);
}

function app_db(string $profile = 'FROTAS'): PDO
{
    static $connections = [];
    $profile = strtoupper($profile);
    if (isset($connections[$profile])) {
        return $connections[$profile];
    }
    $config = app_db_config($profile);
    $charset = app_env('DB_CHARSET', 'utf8mb4');
    $dsn = "mysql:host={$config['host']};dbname={$config['name']};charset={$charset}";
    if ($config['port'] !== null && $config['port'] !== '') {
        $dsn .= ';port=' . (int) $config['port'];
    }
    $connections[$profile] = app_db_connect($dsn, $config['user'], $config['password']);
    return $connections[$profile];
}

function app_db_for_name(string $databaseName): PDO
{
    foreach (['FROTAS', 'PONTO', 'INDICADOR', 'INDICADOR_LOCAL', 'FROTAS_ALT', 'COMBUSTIVEL'] as $profile) {
        try {
            $config = app_db_config($profile);
        } catch (RuntimeException $exception) {
            continue;
        }
        if (strcasecmp((string) $config['name'], $databaseName) === 0) {
            return app_db($profile);
        }
    }
    throw new RuntimeException('Nenhum perfil PDO está configurado para o banco solicitado.');
}
// Carrega a camada comum de execução e acesso às consultas PDO.
require_once __DIR__ . '/queries.php';

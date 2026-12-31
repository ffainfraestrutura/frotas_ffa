<?php
require_once __DIR__ . '/config/database.php';
$dbConfig = app_db_config('INDICADOR');
$servidor = $dbConfig['host'];
$usuario = $dbConfig['user'];
$senha = $dbConfig['password'];
$db = $dbConfig['name'];
$conexao = app_db('INDICADOR');

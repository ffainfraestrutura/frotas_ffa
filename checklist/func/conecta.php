<?php
require_once __DIR__ . '/../config/database.php';
$dbConfig = app_db_config('INDICADOR_LOCAL');
$servidor = $dbConfig['host'];
$usuario = $dbConfig['user'];
$senha = $dbConfig['password'];
$conexao = app_db('INDICADOR_LOCAL');
?>

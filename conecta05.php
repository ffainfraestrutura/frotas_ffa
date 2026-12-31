<?php
require_once __DIR__ . '/config/database.php';
$dbConfig = app_db_config('FROTAS');
$servidor05 = $dbConfig['host'];
$usuario05 = $dbConfig['user'];
$senha05 = $dbConfig['password'];
$db05 = $dbConfig['name'];
$conexao05 = app_db('FROTAS');

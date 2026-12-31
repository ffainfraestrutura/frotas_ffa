<?php
require_once __DIR__ . '/config/database.php';
$dbConfig = app_db_config('PONTO');
$host = $dbConfig['host'];
$dbname = $dbConfig['name'];
$username = $dbConfig['user'];
$password = $dbConfig['password'];
$conexao = app_db('PONTO');

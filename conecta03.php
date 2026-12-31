<?php
require_once __DIR__ . '/config/database.php';
$dbConfig = app_db_config('FROTAS');
$servidor = $dbConfig['host'];
$usuario = $dbConfig['user'];
$senha = $dbConfig['password'];
$db = $dbConfig['name'];
$con = app_db('FROTAS');

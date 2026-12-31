<?php
require_once __DIR__ . '/config/database.php';
$dbConfig = app_db_config('FROTAS_ALT');
$host = $dbConfig['host'];
$dbname = $dbConfig['name'];
$username = $dbConfig['user'];
$password = $dbConfig['password'];
$conn = app_db('FROTAS_ALT');

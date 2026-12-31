<?php
require_once __DIR__ . '/config/database.php';
$dbConfig = app_db_config('PONTO');
$servidorBdPonto = $dbConfig['host'];
$usuarioDbBdPonto = $dbConfig['user'];
$senhaDbBdPonto = $dbConfig['password'];
$bancoBdPonto = $dbConfig['name'];
$databaseNameBdPonto = $bancoBdPonto;
$connBdPonto = app_db('PONTO');

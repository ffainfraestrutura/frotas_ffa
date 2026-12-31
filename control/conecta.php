<?php
require_once __DIR__ . '/../config/database.php';

$servidor = app_db_config('FROTAS')['host'];
$usuario = app_db_config('FROTAS')['user'];
$senha = app_db_config('FROTAS')['password'];
$banco = app_db_config('FROTAS')['name'];
$conexao = app_db('FROTAS');
$conn = $conexao;
$con = $conexao;
$db = $conexao;

$pontoConfig = app_db_config('PONTO');
$servidorBdPonto = $pontoConfig['host'];
$usuarioDbBdPonto = $pontoConfig['user'];
$senhaDbBdPonto = $pontoConfig['password'];
$bancoBdPonto = $pontoConfig['name'];
$databaseNameBdPonto = $bancoBdPonto;
$connBdPonto = app_db('PONTO');

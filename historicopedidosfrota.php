<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$perfil = isset($_SESSION['perfil']) ? (string) $_SESSION['perfil'] : '';
if ($perfil !== '4') {
    echo "<script>alert('Acesso permitido apenas para o perfil Frota');window.location='index.php'</script>";
    exit;
}

include 'conecta.php';
require_once __DIR__ . '/config/queries.php';
header('Content-type: text/html; charset=utf-8');

$historicoPedidos = app_query_historico_pedidos_frota(app_db('FROTAS'));
$historicoTitulo = 'Histórico de Pedidos - Frota';
$historicoBaseUrl = '';
$historicoBaseDir = __DIR__ . '/';
include './func/historico_pedidos_view.php';
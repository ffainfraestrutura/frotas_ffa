<?php
include "conecta.php";
require_once __DIR__ . '/config/queries.php';

$matricula = (string) ($_GET['matricula'] ?? '');
$response = [];
$rows = app_query_detalhes_toaqui_pendentes(app_db('FROTAS'), $matricula);
foreach ($rows as $row) {
    $response[] = [
        'motivo' => $row['motivo'],
        'obs' => $row['obs'],
        'hora' => $row['hora'],
        'endereco' => $row['endereco'],
        'idtbtoaqui' => $row['idtbtoaqui'],
        'latitude' => $row['latitude'],
        'longitude' => $row['longitude'],
    ];
}

echo json_encode($response);
?>
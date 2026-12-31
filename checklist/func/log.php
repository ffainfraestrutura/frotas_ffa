<?php

require_once __DIR__ . '/../../config/queries.php';

function enviarlog($datahora, $acao, $flag, $matricula, $mat_autor, $valor_ant, $valor_novo) {
    return app_query_insert_log(app_db('FROTAS'), [
        'datahora' => $datahora,
        'acao' => $acao,
        'flag' => $flag,
        'matricula' => $matricula,
        'mat_autor' => $mat_autor,
        'valor_ant' => $valor_ant,
        'valor_novo' => $valor_novo,
    ]);
}

function enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa) {
    return app_query_insert_log_new(app_db('FROTAS'), [
        'datahora' => $datahora,
        'acao' => $acao,
        'matricula' => $matricula,
        'mat_autor' => $mat_autor,
        'tipo' => $tipo,
        'placa' => $placa,
    ]);
}

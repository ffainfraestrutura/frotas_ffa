<?php

require_once __DIR__ . '/../../config/queries.php';

function montarConsultaRelatorioLog(PDO $pdo, array $filtros): PDOStatement
{
    return app_query_log_report($pdo, $filtros);
}

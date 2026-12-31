<?php
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/conecta.php';

if (!isset($conn) || !$conn instanceof mysqli) {
    echo json_encode(['ok' => false, 'error' => 'Conexão indisponível.']);
    exit;
}

mysqli_set_charset($conn, 'utf8mb4');

$placa = trim((string) ($_POST['placa'] ?? $_GET['placa'] ?? ''));
$data  = trim((string) ($_POST['data']  ?? $_GET['data']  ?? ''));
$hora  = trim((string) ($_POST['hora']  ?? $_GET['hora']  ?? '00:00'));

if ($placa === '' || $data === '') {
    echo json_encode(['ok' => false, 'error' => 'Informe placa e data.']);
    exit;
}

// Busca a vistoria mais recente ATÉ o dia da infração (inclusive).
$sql = "
    SELECT idtbvistoria, nome, matricula, datavistoria, statusreg,
           CASE WHEN DATE(datavistoria) = ? THEN 'DIA' ELSE 'ANTERIOR' END AS origem
    FROM tbvistoria
    WHERE placa = ?
      AND DATE(datavistoria) <= ?
      AND (statusreg = '1' OR statusreg IS NULL)
    ORDER BY datavistoria DESC
    LIMIT 1
";

$stmt = mysqli_prepare($conn, $sql);
if (!$stmt) {
    echo json_encode([
        'ok'    => false,
        'error' => 'Erro ao preparar consulta: ' . mysqli_error($conn),
    ]);
    exit;
}

mysqli_stmt_bind_param($stmt, 'sss', $data, $placa, $data);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$row = $res ? mysqli_fetch_assoc($res) : null;
mysqli_stmt_close($stmt);

if (!$row) {
    echo json_encode([
        'ok'    => false,
        'error' => 'Nenhuma vistoria encontrada para esta placa até a data da infração.',
    ]);
    exit;
}

echo json_encode([
    'ok'           => true,
    'matricula'    => (string) $row['matricula'],
    'nome'         => (string) $row['nome'],
    'datavistoria' => (string) $row['datavistoria'],
    'idtbvistoria' => (int) $row['idtbvistoria'],
    'origem'       => (string) $row['origem'],
]);
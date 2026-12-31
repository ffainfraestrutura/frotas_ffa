
<?php

require_once __DIR__ . '/../../control/conecta.php';

try {

    // Verifica a conexão PDO
    if (!isset($conn) || !($conn instanceof PDO)) {
        throw new RuntimeException('Conexão PDO indisponível.');
    }

    // Recebe os parâmetros
    $placa = strtoupper(trim((string) ($_GET['placa'] ?? '')));
    $data = trim((string) ($_GET['data'] ?? ''));

    // Valida os campos
    if ($placa === '' || $data === '') {
        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'error' => 'Placa e data são obrigatórias.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Valida o formato da data
    $dataObj = DateTime::createFromFormat('!Y-m-d', $data);

    if (!$dataObj || $dataObj->format('Y-m-d') !== $data) {
        http_response_code(400);

        echo json_encode([
            'ok' => false,
            'error' => 'Data inválida.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Busca a vistoria mais recente até a data da infração
    $sql = "
        SELECT
            idtbvistoria,
            nome,
            matricula,
            datavistoria,
            statusreg
        FROM tbvistoria
        WHERE placa = :placa
          AND DATE(datavistoria) <= :data
          AND (statusreg = '1' OR statusreg IS NULL)
        ORDER BY datavistoria DESC, idtbvistoria DESC
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    $stmt->execute([
        ':placa' => $placa,
        ':data' => $data
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Nenhuma vistoria encontrada
    if (!$row) {
        echo json_encode([
            'ok' => false,
            'error' => 'Nenhuma vistoria encontrada para esta placa até a data informada.'
        ], JSON_UNESCAPED_UNICODE);

        exit;
    }

    // Retorna os dados do condutor
    echo json_encode([
        'ok' => true,
        'nome' => (string) $row['nome'],
        'matricula' => (string) $row['matricula'],
        'datavistoria' => (string) $row['datavistoria'],
        'idtbvistoria' => (int) $row['idtbvistoria'],
        'origem' => substr((string) $row['datavistoria'], 0, 10) === $data
            ? 'DIA'
            : 'ANTERIOR'
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);

}

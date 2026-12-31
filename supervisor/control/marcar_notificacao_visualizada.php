<?php
/**
 * Marca uma notificação de manutenção como visualizada
 * para que não seja exibida novamente ao usuário
 */

date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/queries.php';

include_once "../../conecta.php";

// Configurar resposta como JSON
header('Content-Type: application/json; charset=utf-8');

// Validar sessão
if (empty($_SESSION['matricula'])) {
    echo json_encode([
        'success' => false, 
        'message' => 'Sessão inválida ou expirada'
    ]);
    exit;
}

$matricula = $_SESSION['matricula'];
$idtbmanprev = isset($_POST['idtbmanprev']) ? intval($_POST['idtbmanprev']) : 0;

// Validar dados
if (empty($idtbmanprev)) {
    echo json_encode([
        'success' => false, 
        'message' => 'ID da manutenção não informado'
    ]);
    exit;
}

// Inserir ou atualizar registro de visualização
try {
    $resultado = app_query_mark_notification_viewed($conexao, $matricula, $idtbmanprev);
} catch (PDOException $exception) {
    $resultado = false;
}

if ($resultado) {
    echo json_encode([
        'success' => true,
        'message' => 'Notificação marcada como visualizada',
        'data' => [
            'matricula' => $matricula,
            'idtbmanprev' => $idtbmanprev,
            'timestamp' => date('Y-m-d H:i:s')
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erro ao registrar visualização'
    ]);
}
?>

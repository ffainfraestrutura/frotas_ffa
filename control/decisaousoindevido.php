<?php
date_default_timezone_set('America/Sao_Paulo');
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/session.php';

function responderDecisaoUsoIndevido(int $status, string $mensagem): void
{
    http_response_code($status);
    echo json_encode(['status' => $status, 'message' => $mensagem], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    responderDecisaoUsoIndevido(405, 'Método não permitido.');
}
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
if ($matricula === '' || $perfil === null || $perfil === '') {
    responderDecisaoUsoIndevido(401, 'Sessão expirada. Entre novamente no sistema.');
}
if ((string)$perfil === '0') {
    responderDecisaoUsoIndevido(403, 'Você não tem permissão para avaliar o desconto.');
}
$data = json_decode(file_get_contents('php://input'), true);
if (!is_array($data)) responderDecisaoUsoIndevido(400, 'Dados inválidos. Atualize a página e tente novamente.');
$id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
$aval = filter_var($data['aval'] ?? null, FILTER_VALIDATE_INT);
$justificativa = is_string($data['justificativa'] ?? null) ? trim($data['justificativa']) : '';
$valor = $data['valor'] ?? null;
if (!$id || $id < 1 || !in_array($aval, [0, 1], true) || $justificativa === ''
    || !is_numeric($valor) || !is_finite((float)$valor) || (float)$valor < 0) {
    responderDecisaoUsoIndevido(400, 'Confira a decisão, o valor e a justificativa.');
}
$situacao = $aval === 1 ? 'Aguardando assinatura do colaborador' : 'Gestor negou o desconto';
$conexao = null;
try {
    require __DIR__ . '/../conecta.php';
    require_once __DIR__ . '/../func/log.php';
    $conexao->beginTransaction();
    $sql = 'UPDATE bdfrota.tbdescontousoindevido SET matricula_coordenador = ?, aval_coordenador = ?, valor_desconto = ?, justificativa_coordenador = ?, situacao = ?, bloqueio = 0 WHERE id = ?';
    $resultado = app_query($conexao, $sql, [$matricula, $aval, $valor, $justificativa, $situacao, $id]);
    if (!$resultado) throw new RuntimeException(app_db_error($conexao));
    $alterou = app_affected_rows($resultado) > 0;
    if ($alterou) {
        // Ação curta para respeitar o limite de 45 caracteres de tblog.acao.
        $log = enviarlog(date('Y-m-d H:i:s'), 'Avaliou uso indevido #' . $id, $aval, '', $matricula, '', '');
        if (!$log) throw new RuntimeException('Falha ao registrar o log da decisão.');
    }
    $conexao->commit();
} catch (Throwable $erro) {
    if ($conexao instanceof PDO && $conexao->inTransaction()) $conexao->rollBack();
    error_log('Decisão de uso indevido #' . $id . ': ' . $erro->getMessage());
    responderDecisaoUsoIndevido(500, 'Não foi possível registrar a justificativa. Tente novamente; se persistir, contate a Frota.');
}
// HTTP 204 não possui corpo; a tela precisa receber JSON também no reenvio.
responderDecisaoUsoIndevido(200, $alterou ? 'Justificativa registrada com sucesso.' : 'Nenhuma alteração realizada. Confira se a decisão já foi registrada.');
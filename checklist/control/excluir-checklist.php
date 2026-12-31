<?php
require_once __DIR__ . '/../../config/session.php';
include __DIR__ . '/../conecta.php';

$id = (int) ($_POST['idinserido'] ?? 0);
$tokenRecebido = (string) ($_POST['csrf_token'] ?? '');
$tokenSessao = (string) ($_SESSION['checklist_csrf_token'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || $id < 1
    || $tokenSessao === ''
    || !hash_equals($tokenSessao, $tokenRecebido)) {
    http_response_code(400);
    exit('Não foi possível excluir o checklist.');
}

app_transaction_begin($con);

try {
    $stmtPendente = app_query_strict($con,
        'SELECT placa, matricula, tipo FROM bdfrota.tbvistoria WHERE idtbvistoria = ? AND statusreg = 0 FOR UPDATE', [$id]);
    $pendente = app_fetch_array($stmtPendente, PDO::FETCH_ASSOC);
    if (!$pendente) {
        throw new RuntimeException('Vistoria pendente nao encontrada.');
    }
    if (($_POST['remover_vinculo'] ?? '0') === '1' && (string) $pendente['tipo'] === '2'
        && trim((string) $pendente['matricula']) !== '') {
        // Preserva um eventual vinculo atual com outro condutor.
        app_query_strict($con, 'UPDATE bdfrota.tbveiculo SET matcond = ? WHERE placa = ? AND matcond = ?',
            ['', $pendente['placa'], $pendente['matricula']]);
    }
    $stmtFotos = app_prepare($con, 'DELETE FROM bdfrota.tbvistoriafotos WHERE idtbvistoria = ?');
    app_stmt_bind_param($stmtFotos, 'i', $id);
    app_stmt_execute($stmtFotos);

    $stmtVistoria = app_prepare($con, 'DELETE FROM bdfrota.tbvistoria WHERE idtbvistoria = ? AND statusreg = 0');
    app_stmt_bind_param($stmtVistoria, 'i', $id);
    app_stmt_execute($stmtVistoria);

    if (app_stmt_affected_rows($stmtVistoria) !== 1) {
        throw new RuntimeException('Vistoria pendente não encontrada.');
    }

    app_transaction_commit($con);
    unset($_SESSION['checklist_csrf_token']);
    header('Location: ../checklistinicio.php?excluido=1');
    exit;
} catch (Throwable $erro) {
    app_transaction_rollback($con);
    error_log('[excluir-checklist] ID ' . $id . ': ' . $erro->getMessage());
    http_response_code(500);
    echo 'Não foi possível excluir o checklist pendente.';
}
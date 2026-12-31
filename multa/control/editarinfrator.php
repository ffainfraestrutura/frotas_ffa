<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . "/../../conecta.php";
include_once __DIR__ . "/../../func/log.php";
session_start();

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$hoje      = date('Y-m-d H:i:s');
$id        = trim((string) ($_POST['id']               ?? ''));
$matricula = trim((string) ($_POST['matricula']        ?? ''));
$nome      = trim((string) ($_POST['nome_colaborador'] ?? ''));
$cpf       = trim((string) ($_POST['cpf']              ?? ''));
$placa     = trim((string) ($_POST['placa']            ?? ''));
$mat_autor = trim((string) ($_SESSION['matricula']     ?? ''));

// Retorno independente de bibliotecas externas, com alternativa sem JavaScript.
function retornarEdicaoInfrator(string $mensagem, string $destino): void
{
    $mensagemJson = json_encode($mensagem, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    $destinoJson = json_encode($destino, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
    echo '<!DOCTYPE html><html lang="pt-br"><head><meta charset="utf-8"><title>Editar infrator</title></head><body>';
    echo '<p>' . htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<a href="' . htmlspecialchars($destino, ENT_QUOTES, 'UTF-8') . '">Continuar</a>';
    echo "<script>alert($mensagemJson); window.location.replace($destinoJson);</script></body></html>";
    exit;
}

// ---------------------------------------------------------------
// Validações
// ---------------------------------------------------------------
if ($id === '' || $matricula === '' || $nome === '' || $cpf === '') {
    retornarEdicaoInfrator('Dados incompletos. Verifique todos os campos.', '../editar_infrator.php?id=' . rawurlencode($id));
}

// Limpa o CPF
$cpf = str_replace([".", "-"], "", $cpf);

// ---------------------------------------------------------------
// UPDATE com prepared statement (PDO cuida do escape)
// ---------------------------------------------------------------
$sucesso = false;
$erroMsg = '';

try {
    $sql = "
        UPDATE bdfrota.tbmovidatramite
        SET nome = :nome,
            cpf = :cpf,
            matricula = :matricula,
            tramite = 'Imprimir Recibo DP'
        WHERE idtbmovidatramite = :id
    ";
    $stmt = $conn->prepare($sql);
    $stmt->execute([
        ':nome'      => $nome,
        ':cpf'       => $cpf,
        ':matricula' => $matricula,
        ':id'        => $id,
    ]);
    $sucesso = true;
} catch (PDOException $e) {
    error_log('editarinfrator UPDATE: ' . $e->getMessage());
    $erroMsg = $e->getMessage();
}

// ---------------------------------------------------------------
// Log (fora da transação principal, sem afetar o UPDATE)
// ---------------------------------------------------------------
if ($sucesso) {
    try {
        $acao = "editou infrator - idtbmovidatramite: $id";
        $tipo = 'multa';
        enviarlognovo($hoje, $acao, $matricula, $mat_autor, $tipo, $placa);
    } catch (Throwable $e) {
        error_log('editarinfrator log: ' . $e->getMessage());
    }

    retornarEdicaoInfrator('Dados do infrator editados com sucesso!', '../multasfrota.php');
} else {
    retornarEdicaoInfrator('Erro ao atualizar: ' . $erroMsg, '../editar_infrator.php?id=' . rawurlencode($id));
}
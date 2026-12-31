<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

$hoje = date('Y-m-d H:i:s');

include_once "../../func/log.php";
include "../../conecta.php";

if (!($conn instanceof PDO)) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'Conexão não é PDO. Verifique o conecta.php.']));
}
$conn->exec("SET NAMES utf8mb4");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// ---------------------------------------------------------------
// Recebe os dados POST
// ---------------------------------------------------------------
$id              = isset($_POST['id'])              ? (int) $_POST['id']        : 0;
$placa           = isset($_POST['placa'])           ? trim($_POST['placa'])     : '';
$autoinfra       = isset($_POST['autoinfra'])       ? trim($_POST['autoinfra']) : '';
$mat_autor       = isset($_POST['mat_autor'])       ? trim($_POST['mat_autor']) : '';
$is_substituicao = isset($_POST['is_substituicao']); // flag opcional

if (!$id) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'ID inválido']));
}

// ---------------------------------------------------------------
// Verifica arquivo
// ---------------------------------------------------------------
if (!isset($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
    $errorMsg = 'Erro no upload do arquivo. ';
    switch ($_FILES['arquivo']['error'] ?? 'N/D') {
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            $errorMsg .= 'Arquivo muito grande.';
            break;
        case UPLOAD_ERR_PARTIAL:
            $errorMsg .= 'Upload incompleto.';
            break;
        case UPLOAD_ERR_NO_FILE:
            $errorMsg .= 'Nenhum arquivo enviado.';
            break;
        default:
            $errorMsg .= 'Código: ' . ($_FILES['arquivo']['error'] ?? 'N/D');
    }
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => $errorMsg]));
}

// ---------------------------------------------------------------
// Busca o recibo antigo
// ---------------------------------------------------------------
try {
    $stmtOld = $conn->prepare("SELECT recibo, reciboass, status FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1");
    $stmtOld->execute([':id' => $id]);
    $oldData = $stmtOld->fetch(PDO::FETCH_ASSOC) ?: [];
} catch (PDOException $e) {
    error_log('reciboUpload oldData: ' . $e->getMessage());
    $oldData = [];
}

$oldRecibo    = $oldData['recibo']    ?? '';
$oldReciboass = $oldData['reciboass'] ?? '';
$oldStatus    = $oldData['status']    ?? '';

// ---------------------------------------------------------------
// Pasta e validações do arquivo
// ---------------------------------------------------------------
$pastaUpload = '../../docs/multas/';   
if (!is_dir($pastaUpload)) {
    mkdir($pastaUpload, 0777, true);
}

$extensao = strtolower(pathinfo($_FILES['arquivo']['name'], PATHINFO_EXTENSION));
$extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

if (!in_array($extensao, $extensoesPermitidas)) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'Extensão não permitida. Use: jpg, jpeg, png, gif ou pdf.']));
}

$maxFileSize = 32 * 1024 * 1024; // 32MB (ajuste se quiser 5MB)
if ($_FILES['arquivo']['size'] > $maxFileSize) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'Arquivo muito grande. Máximo 32MB.']));
}

// ---------------------------------------------------------------
// Busca dados do banco
// ---------------------------------------------------------------
try {
    $stmtA = $conn->prepare("SELECT matricula, nome, autoinfra FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1");
    $stmtA->execute([':id' => $id]);
    $dados = $stmtA->fetch(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    error_log('reciboUpload dados: ' . $e->getMessage());
    $dados = false;
}

if (!$dados) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'Registro não encontrado']));
}

$matricula   = $dados['matricula']  ?? '';
$autoinfraDb = $dados['autoinfra']  ?? '';
$nome        = $dados['nome']       ?? '';

// ---------------------------------------------------------------
// Gera nome do arquivo
// ---------------------------------------------------------------
$nomeLimpo = preg_replace('/[^a-zA-Z0-9\-_]/', '', str_replace(' ', '-', $nome));
$nomeFinal = $autoinfraDb . '-' . $nomeLimpo . '-' . $matricula . '.' . $extensao;
$destinoCompleto = $pastaUpload . $nomeFinal;
$caminhoBanco    = '/docs/multas/' . $nomeFinal;

// Remove arquivo antigo se existir (substituição)
$isSubstituicao = false;
if (!empty($oldRecibo)) {
    $oldFilePath = __DIR__ . $oldRecibo;
    if (file_exists($oldFilePath) && $oldRecibo != $caminhoBanco) {
        @unlink($oldFilePath);
        $isSubstituicao = true;
    }
}

// Move o novo arquivo
if (!move_uploaded_file($_FILES['arquivo']['tmp_name'], $destinoCompleto)) {
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'Erro ao salvar o arquivo no servidor']));
}

// ---------------------------------------------------------------
// Busca idmulta
// ---------------------------------------------------------------
try {
    $stmt1 = $conn->prepare("SELECT idmulta FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1");
    $stmt1->execute([':id' => $id]);
    $row1 = $stmt1->fetch(PDO::FETCH_ASSOC);
    $idmulta = $row1['idmulta'] ?? '';
} catch (PDOException $e) {
    error_log('reciboUpload idmulta: ' . $e->getMessage());
    $idmulta = '';
}

// ---------------------------------------------------------------
// Prepara UPDATE
// ---------------------------------------------------------------
$camposUpdate = "recibo = :recibo, dt_envio_dp = NOW(), reciboass = 'sim'";

if (empty($oldRecibo)) {
    // Primeiro upload
    $camposUpdate .= ", tramite = 'Finalizado Frota', tdp = 'Validar Recibo', tfin = 'Fazer Pagamento', status = 2";
} else {
    // Substituição — mantém valores, só atualiza data
    $camposUpdate .= ", tramite = 'Finalizado Frota', tdp = 'Validar Recibo', tfin = 'Fazer Pagamento', status = 2";
}

$sqlUpd = "UPDATE bdfrota.tbmovidatramite SET $camposUpdate WHERE idtbmovidatramite = :id";

try {
    $stmtUpd = $conn->prepare($sqlUpd);
    $stmtUpd->execute([
        ':recibo' => $caminhoBanco,
        ':id'     => $id,
    ]);
    $updateSuccess = true;
} catch (PDOException $e) {
    error_log('reciboUpload UPDATE: ' . $e->getMessage());
    $updateSuccess = false;
}

if (!$updateSuccess) {
    // Remove o arquivo enviado se o UPDATE falhou
    if (file_exists($destinoCompleto)) {
        @unlink($destinoCompleto);
    }
    if (!headers_sent()) {
        header('Content-Type: application/json');
    }
    die(json_encode(['success' => false, 'message' => 'Erro ao atualizar o banco de dados']));
}

// ---------------------------------------------------------------
// Atualiza tbmulta apenas no primeiro envio
// ---------------------------------------------------------------
if (empty($oldRecibo)) {
    try {
        if ($idmulta) {
            $stmtMulta = $conn->prepare("UPDATE bdfrota.tbmulta SET etapa = 'ENVIADO PARA DESCONTO' WHERE idtbmulta = :id");
            $stmtMulta->execute([':id' => $idmulta]);
        } else {
            $stmtMulta = $conn->prepare("UPDATE bdfrota.tbmulta SET etapa = 'ENVIADO PARA DESCONTO' WHERE placa = :placa AND autoinfracao = :autoinfra");
            $stmtMulta->execute([
                ':placa'      => $placa,
                ':autoinfra'  => $autoinfraDb,
            ]);
        }
    } catch (PDOException $e) {
        error_log('reciboUpload tbmulta: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------
// Log
// ---------------------------------------------------------------
if ($isSubstituicao) {
    $acao     = "SUBSTITUIU recibo da multa {$autoinfraDb} - Veiculo {$placa}";
    $mensagem = "Recibo substituído com sucesso!";
} else {
    $acao     = "Adicionou recibo da multa {$autoinfraDb} - Veiculo {$placa}";
    $mensagem = "Recibo enviado com sucesso!";
}

if (function_exists('enviarlognovo')) {
    try {
        enviarlognovo($hoje, $acao, $matricula, $mat_autor, 'multa', $placa);
    } catch (Throwable $e) {
        error_log('reciboUpload log: ' . $e->getMessage());
    }
}

$tituloAlerta = $isSubstituicao ? 'Recibo Substituído!' : 'Sucesso!';
$mensagemJson = json_encode($mensagem, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
$tituloJson   = json_encode($tituloAlerta, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Processando...</title>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Oxygen, Ubuntu, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
            background: #f0f2f5;
        }
    </style>
</head>
<body>
<script>
    Swal.fire({
        title: <?= $tituloJson ?>,
        text: <?= $mensagemJson ?>,
        icon: 'success',
        confirmButtonText: 'OK',
        allowOutsideClick: false,
        allowEscapeKey: false
    }).then((result) => {
        if (result.isConfirmed) {
            if (document.referrer && document.referrer.includes('historico_completo')) {
                window.location.href = document.referrer;
            } else {
                window.location.href = '../multasfrota.php';
            }
        }
    });
</script>
</body>
</html>
<?php
exit;
// 
<?php
require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['matricula'])) {
    http_response_code(401);
    exit('Sessao encerrada. Entre novamente para enviar as fotos.');
}
header('Content-Type: text/plain; charset=utf-8');
include_once __DIR__ . '/../../conecta.php';
$arquivo = $_FILES['file'] ?? null;
if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    exit('Erro ao receber o arquivo. Verifique o tamanho e tente novamente.');
}
$localcarro = str_replace('-foto', '', (string) ($_POST['localcarro'] ?? ''));
$campos = ['frontal', 'traseira', 'painel', 'direita', 'esquerda', 'selfie', 'cnh', 'extra1', 'extra2', 'extra3'];
$id = filter_var($_POST['idinserido'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1 || !in_array($localcarro, $campos, true)) {
    http_response_code(400);
    exit('Vistoria ou tipo de foto invalido.');
}
$uploadDir = __DIR__ . '/../../docs/checklist/';
if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
    http_response_code(500);
    exit('A pasta docs/checklist precisa existir e permitir escrita pelo PHP.');
}
if ($arquivo['size'] > 32 * 1024 * 1024) {
    http_response_code(400);
    exit('O arquivo deve ter no maximo 32 MB.');
}
$mime = (new finfo(FILEINFO_MIME_TYPE))->file($arquivo['tmp_name']);
$formatos = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
if (in_array($localcarro, ['extra1', 'extra2', 'extra3'], true)) $formatos['application/pdf'] = 'pdf';
if (!isset($formatos[$mime])) {
    http_response_code(400);
    exit('Formato de arquivo invalido para este campo.');
}
try {
    // Serializa a criação do vínculo quando várias fotos são enviadas ao mesmo tempo.
    $con->beginTransaction();
    $stmt = app_query($con, 'SELECT idtbvistoria FROM bdfrota.tbvistoria WHERE idtbvistoria = ? FOR UPDATE', [$id]);
    if (!app_fetch_array($stmt, PDO::FETCH_ASSOC)) {
        $con->rollBack();
        http_response_code(404);
        exit('Vistoria nao encontrada para receber as fotos.');
    }
    app_query($con, "INSERT INTO bdfrota.tbvistoriafotos (placa, datavistoriaf, idtbvistoria, frontal, traseira, direita, esquerda, bateria, selfie, cnh, extra1, extra2, extra3, extra4, extra5, painel)
        SELECT v.placa, v.datavistoria, v.idtbvistoria, '', '', '', '', '', '', '', '', '', '', '', '', '' FROM bdfrota.tbvistoria v
        WHERE v.idtbvistoria = ? AND NOT EXISTS (
            SELECT 1 FROM bdfrota.tbvistoriafotos f WHERE f.idtbvistoria = v.idtbvistoria
        )", [$id]);
    $con->commit();
} catch (Throwable $e) {
    if ($con->inTransaction()) $con->rollBack();
    error_log('Falha ao preparar registro de fotos da vistoria: ' . $e->getMessage());
    http_response_code(500);
    exit('Nao foi possivel criar o registro de fotos. Confira a estrutura de bdfrota.tbvistoriafotos.');
}
$nome = $id . '-' . $localcarro . '-' . bin2hex(random_bytes(8)) . '.' . $formatos[$mime];
if (!move_uploaded_file($arquivo['tmp_name'], $uploadDir . $nome)) {
    http_response_code(500);
    exit('Falha ao salvar o arquivo.');
}
$caminho = '/docs/checklist/' . $nome;
try {
    app_query($con, "UPDATE bdfrota.tbvistoriafotos SET {$localcarro} = ? WHERE idtbvistoria = ?", [$caminho, $id]);
} catch (Throwable $e) {
    unlink($uploadDir . $nome);
    error_log('Falha ao vincular foto da vistoria: ' . $e->getMessage());
    http_response_code(500);
    exit('Falha ao registrar a foto no banco.');
}
echo 'OK';
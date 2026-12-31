<?php

date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../../config/session.php';
$perfilEdicao = (string)($_SESSION['perfil'] ?? '');
$matriculaAutor = (string)($_SESSION['matricula'] ?? '');
if ($matriculaAutor === '' || $perfilEdicao === '' || in_array($perfilEdicao, ['0', '1', '2', '3'], true) || in_array($matriculaAutor, ['160030', '410109', '500422', '501285', '410039', '501640', '500459', '411425', '003931'], true)) {
    http_response_code(403);
    exit('Você não tem permissão.');
}

include_once "../../func/log.php";
include "../../conecta2.php";

$hoje = date('Y-m-d H:i:s');

$nome       = app_utf8_to_latin1($_POST['nome'] ?? '');
$matricula  = $_POST['matricula'] ?? '';
$cnh        = $_POST['cnh'] ?? '';
$validade   = $_POST['validade'] ?? '';
$uf         = $_POST['uf'] ?? '';
$categoria  = $_POST['categoria'] ?? '';
$pontos     = $_POST['pontos'] ?? '';
$consulta   = $_POST['consulta'] ?? '';
$suspensa   = $_POST['suspensa'] ?? '';
$matr_autor = $_POST['matr_autor'] ?? '';
$numero_documento = trim($_POST['documento'] ?? '');
$codempresa = isset($_POST['codempresa']) ? trim((string)$_POST['codempresa']) : null;
if ($codempresa !== null && !in_array($codempresa, ['1', '2'], true)) {
    exit("<script>alert('Selecione Ticket Log ou Valecard como emissora do cartão.'); window.history.back();</script>");
}

try {

    // Busca os documentos existentes
    $sql = "SELECT doc1, doc2 FROM bdfrota.tbcnh WHERE matricula = ?";
    $stmt = $conexao->prepare($sql);
    $stmt->execute([$matricula]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) {
        die("Cadastro de CNH não encontrado.");
    }

    $doc1 = $row['doc1'] ?? '';
    $doc2 = $row['doc2'] ?? '';

    // Mantém os documentos atuais
    $campoDocumento = null;
    $nome_final = null;

    // Verifica se foi enviado um arquivo
    if (isset($_FILES['arquivo']) && $_FILES['arquivo']['name'] != '') {

        $arquivo = $_FILES['arquivo']['name'];

        $pasta = '../../docs/cnh/';
        $limite = 2 * 1024 * 1024; // 2 MB

        $extensoesPermitidas = ['jpg', 'jpeg', 'png', 'gif', 'pdf'];

        $extensao = strtolower(pathinfo($arquivo, PATHINFO_EXTENSION));

        if ($_FILES['arquivo']['error'] != UPLOAD_ERR_OK) {
            die("Erro no upload do arquivo. Código: " . $_FILES['arquivo']['error']);
        }

        if (!in_array($extensao, $extensoesPermitidas)) {
            die("Extensão não permitida. Envie JPG, JPEG, PNG, GIF ou PDF.");
        }

        if ($_FILES['arquivo']['size'] > $limite) {
            die("O arquivo enviado ultrapassa o limite de 2MB.");
        }

        // Define qual documento será atualizado
        if (!empty($doc1)) {
            $campoDocumento = 'doc2';
            $nome_final = "cnh-" . $matricula . "(2)." . $extensao;
        } else {
            $campoDocumento = 'doc1';
            $nome_final = "cnh-" . $matricula . "." . $extensao;
        }

        // Cria a pasta se ela não existir
        if (!is_dir($pasta)) {
            mkdir($pasta, 0775, true);
        }

        // Move o arquivo para a pasta
        if (!move_uploaded_file(
            $_FILES['arquivo']['tmp_name'],
            $pasta . $nome_final
        )) {
            die("Não foi possível salvar o arquivo enviado.");
        }

        // Guarda o caminho do documento
        $documento = $pasta . $nome_final;

    }

    // Monta o UPDATE conforme o upload
    if ($campoDocumento !== null) {

        $sql1 = "UPDATE bdfrota.tbcnh SET
                    numcnh = ?,
                    validade = ?,
                    uf = ?,
                    categoria = ?,
                    matricula = ?,
                    pontos = ?,
                    consulta = ?,
                    suspensa = ?,
                    documento = ?,
                    $campoDocumento = ?
                  WHERE matricula = ?";

        $params = [
            $cnh,
            $validade,
            $uf,
            $categoria,
            $matricula,
            $pontos,
            $consulta,
            $suspensa,
            $documento,
            $documento,
            $matricula
        ];

    } else {

        // Atualiza os dados sem alterar os documentos
        $sql1 = "UPDATE bdfrota.tbcnh SET
                    numcnh = ?,
                    validade = ?,
                    uf = ?,
                    categoria = ?,
                    matricula = ?,
                    pontos = ?,
                    consulta = ?,
                    suspensa = ?
                  WHERE matricula = ?";

        $params = [
            $cnh,
            $validade,
            $uf,
            $categoria,
            $matricula,
            $pontos,
            $consulta,
            $suspensa,
            $matricula
        ];
    }

    // Atualiza CNH e empresa na mesma transação.
    $conexao->beginTransaction();
    $stmt = $conexao->prepare($sql1);
    $stmt->execute($params);
    if ($codempresa !== null) {
        $stmtEmpresa = $conexao->prepare('UPDATE bdcorp.tbfuncionario SET codempresa = ? WHERE matricula = ?');
        $stmtEmpresa->execute([$codempresa, $matricula]);
    }
    $conexao->commit();

    echo '<script>
        alert("Cadastro de CNH editado com sucesso.");
        window.location="../listagemcnh.php";
    </script>';

} catch (PDOException $e) {
    if ($conexao->inTransaction()) $conexao->rollBack();
    die("Erro ao editar CNH: " . $e->getMessage());

}
?>
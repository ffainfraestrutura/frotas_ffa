<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje= date('Y-m-d H:i:s');
//header('Content-type: text/html; charset=ISO-8859-1');
//include("../../conecta.php");

require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['matricula']) || !isset($_SESSION['perfil']) || $_SESSION['perfil'] === '') {
    $_SESSION = [];
    session_destroy();
    header('Location: ../../index.php');
    exit;
}
if (!in_array((string) $_SESSION['perfil'], ['4', '5', '6'], true)) {
    http_response_code(403);
    exit('Sem permissão para editar chamados.');
}
$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$tipo = $_SESSION['tipo'] ?? '';

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo']=$tipo;

include_once __DIR__ . '/../../func/log.php';
include __DIR__ . '/../../conecta.php';

$idtbchamados=$_POST['idtbchamados'];
$resposta= $_POST['resposta'];
$status = $_POST['status'];
$placa = $_POST['placa'];

//print $idtbchamados."<br>".$resposta."<br>".$status."<br>".$hoje;

$pdo = app_db('FROTAS');
if ((int) $status === 2) {
    $sql = 'UPDATE bdfrota.tbchamados SET status = :status, data_fech = :data_fech, resposta = :resposta WHERE idtbchamados = :id';
} else {
    $sql = 'UPDATE bdfrota.tbchamados SET status = :status, resposta = :resposta WHERE idtbchamados = :id';
}
$stmt = app_prepare_strict($pdo, $sql);
$stmt->bindValue(':status', (int) $status, PDO::PARAM_INT);
$stmt->bindValue(':resposta', (string) $resposta, PDO::PARAM_STR);
$stmt->bindValue(':id', (int) $idtbchamados, PDO::PARAM_INT);
if ((int) $status === 2) {
    $stmt->bindValue(':data_fech', $hoje, PDO::PARAM_STR);
}
app_stmt_execute($stmt);
//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
$acao='Editou chamado';
$tipo = 'chamado';
$logresult = enviarlognovo($hoje, $acao,$matricula, '', $tipo, $placa);

echo "<script language='javascript' type='text/javascript'> alert ('Chamado editado com sucesso.');window.location=\"../listagemchamados.php\"	</script>";

app_db_close($con);

?>
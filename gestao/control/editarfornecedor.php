<?php
require_once __DIR__ . '/../../config/bootstrap.php';

date_default_timezone_set('America/Sao_Paulo');
//header('Content-type: text/html; charset=ISO-8859-1');
include_once"../../func/log.php";
include("../../conecta2.php");


$hoje = date('Y-m-d H:i:s');

$idtbfornecedor = $_POST['idtbfornecedor'];

$nomefant= app_utf8_to_latin1($_POST['nomefant']);
$razsocial=app_utf8_to_latin1($_POST['razsocial']);
$cnpj = $_POST['cnpj'];
$iestadual = $_POST['iestadual'];
$imunicipal = $_POST['imunicipal'];
$tipo = $_POST['tipo'];
$telefone1 = $_POST['telefone1'];
$telefone2 = $_POST['telefone2'];
$email = $_POST['email'];
$contato = app_utf8_to_latin1($_POST['contato']);
$endereco = app_utf8_to_latin1($_POST['endereco']);
$complemento = app_utf8_to_latin1($_POST['complemento']);
$cep = $_POST['cep'];
$bairro = app_utf8_to_latin1($_POST['bairro']);
$cidade = app_utf8_to_latin1($_POST['cidade']);
$estado = $_POST['estado'];
$matr_autor = $_POST['matr_autor'];

//print $nomefant;
if(strpos($nomefant, "'") !== false){
	$nomefant = str_replace("'", "", $nomefant);
}

//print $nomefant;

$sql1 = "UPDATE bdfrota.tbfornecedor SET tipo = '".$tipo."', fantasia = '".$nomefant."', razaosocial = '".$razsocial."', telefone = '".$telefone1."', telefone2 = '".$telefone2."', email = '".$email."', contato = '".$contato."', endereco = '".$endereco."', complemento = '".$complemento."', bairro = '".$bairro."', cidade = '".$cidade."', estado = '".$estado."', CNPJ = '".$cnpj."', inscestadual = '".$iestadual."', inscmunicipal = '".$imunicipal."', cep = '".$cep."' WHERE idtbfornecedor = '".$idtbfornecedor."';";

//$sql1 = "UPDATE bdfrota.tbfornecedor SET fantasia = '$nomefant' WHERE idtbfornecedor = '$idtbfornecedor';";

$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));

//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
$acao='Editou fornecedor';
$tipo = 'cadastro';
$logresult = enviarlognovo($hoje, $acao, '', $matr_autor, $tipo, '');
//echo "$hoje, $acao, '', $matr_autor, $tipo, ''";

echo "<script language='javascript' type='text/javascript'> alert('Cadastro de fornecedor editado com sucesso.');window.location=\"../listagemfornecedores.php\"	</script>";

?>
<?php
require_once __DIR__ . '/../../config/bootstrap.php';

date_default_timezone_set('America/Sao_Paulo');
header('Content-type: text/html; charset=ISO-8859-1');


$hoje=date('Y-m-d H:i:s');

include_once"../../func/log.php";
include("../../conecta2.php");

$hoje= date('Y-m-d H:i:s');

$matricula = $_POST['matricula'];
$nome = app_utf8_to_latin1($_POST['nome']);
$placaveic = $_POST['placa'];
if(strpos($placaveic, "-") !== false){
  $placacorreta = str_replace("-", "", $placaveic);
} else {
  $placacorreta = str_replace(" ", "", $placaveic);
}
$cartao = $_POST['cartao'];
$data = $_POST['data'];
$matr_autor = $_POST['matr_autor'];


//print $matricula."<br>".$nome."<br>".$placacorreta."<br>".$hoje."<br>".$cartao."<br>".$data;

$sql3 = "SELECT placa FROM bdfrota.tbveiculo WHERE placa ='".$placacorreta."'; ";
$resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
$row3 = app_num_rows($resultado3);

if($row3 == 0){
	print "<script language='javascript' type='text/javascript'> alert ('Placa não existente no sistema.');window.location=\"../cadastrocondutor.php\"	</script>";
} else {
	$row3= app_fetch_array($resultado3, PDO::FETCH_BOTH);
	$placa= $row3[0];

	//selecionar se a matricula ja existe na tbcnh
	$sql5="SELECT matricula from bdfrota.tbcnh WHERE matricula='$matricula';";
	$resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
	$row5 = app_num_rows($resultado5);

	if($row5<=0){
		print "<script language='javascript' type='text/javascript'> alert ('Condutor com CNH ainda não cadastrada. Por favor, cadastre a CNH.');window.location=\"../listagemcondutores.php\"	</script>";
	} else {

		$sql2 = "SELECT * FROM bdfrota.tbcondutor WHERE matricula = '$matricula' AND ativo=1;";
		$resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
		$row2 = app_num_rows($resultado2);

		if($row2 <= 0){
			//se a matricula não existir, cadastrar
			$sql1 = "INSERT INTO bdfrota.tbcondutor (matricula, nome, ativo, placaassoc, cartaoassoc, dataassoc) VALUES ('".$matricula."', '".$nome."', 1, '".$placacorreta."', '".$cartao."', '".$hoje."')";
			$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));

			$sql4 = "UPDATE bdfrota.tbveiculo SET matcond= '$matricula' WHERE placa ='$placacorreta' ";
			$resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));

			//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
		  $acao='Cadastrou condutor';
		  $tipo = 'cadastro';
		  $logresult = enviarlognovo($hoje, $acao, $matricula, $matr_autor, $tipo, $placacorreta);

		  //print "$hoje, $acao, $matricula, $matr_autor, $tipo, $placa";

			print "<script language='javascript' type='text/javascript'> alert ('Condutor cadastrado com sucesso.');window.location=\"../listagemcondutores.php\"	</script>";
		} else {
			
			print "<script language='javascript' type='text/javascript'> alert('Condutor já ativo com veículo.');window.location=\"../listagemcondutores.php\"	</script>";	
		}
	}

}

app_db_close($conexao);

?>
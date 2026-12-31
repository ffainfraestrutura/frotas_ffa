<?php
require_once __DIR__ . '/../../config/bootstrap.php';

date_default_timezone_set('America/Sao_Paulo');
header('Content-type: text/html; charset=ISO-8859-1');
include_once"../../func/log.php";
include("../../conecta2.php");

$hoje= date('Y-m-d H:i:s');

$placa = strtoupper($_POST['placa']);
$uf = $_POST['uf'];
$aplicacaofrota = app_utf8_to_latin1($_POST['aplicacaofrota']);
$marca = $_POST['marca'];
$modelo = $_POST['modelo'];
$versao = app_utf8_to_latin1($_POST['versao']);
$categoria =  app_utf8_to_latin1($_POST['categoria']);
$tipoveic =  app_utf8_to_latin1($_POST['tipoveic']);
$cor =  app_utf8_to_latin1($_POST['cor']);
$zerokm = $_POST['zerokm'];
$anofabric = $_POST['anofabric'];
$anomodelo = $_POST['anomodelo'];
$statusvel = app_utf8_to_latin1($_POST['statusvel']);
$tipovel = $_POST['tipovel'];
$situacao = $_POST['situacao'];
$hodometroinicial = $_POST['hodometroinicial'];
$datamovimentacao = $_POST['datamovimentacao'];
$horamovimentacao = $_POST['horamovimentacao'];
$matcond = $_POST['matcond'];
$dtentrega = $_POST['dtentrega'];
$dtdevolucao = $_POST['dtdevolucao'];

$velmax = $_POST['velmax'];
$renavam = $_POST['renavam'];
$chassi = $_POST['chassi'];
$nummotor = $_POST['nummotor'];
$combustivel = app_utf8_to_latin1($_POST['combustivel']);
$tanque = $_POST['tanque'];
$motorizacao = $_POST['motorizacao'];
$nportas = $_POST['nportas'];
$npassageiros = $_POST['npassageiros'];
$calibragem = $_POST['calibragem'];
$aro = $_POST['aro'];
$qtdpneus = $_POST['qtdpneus'];
$qtdestepes = $_POST['qtdestepes'];
$qtdeixos = $_POST['qtdeixos'];
$gnv = $_POST['gnv'];
$gps = $_POST['gps'];
$tagpedagio = $_POST['tagpedagio'];
$airbag = $_POST['airbag'];
$rack = $_POST['rack'];
$oficina= app_utf8_to_latin1($_POST['oficina']);
$ncontloc = $_POST['ncontloc'];

$doccrlv = $_POST['doccrlv'];
$dtdisponivelloc = $_POST['dtdisponivelloc'];

$gpsemp = app_utf8_to_latin1($_POST['gpsemp']);
$status = $_POST['status'];
$hodometro = $_POST['hodometro'];
$tipoposse =  app_utf8_to_latin1($_POST['tipoposse']);
$locador = $_POST['locador'];
$matr_autor = $_POST['matr_autor'];
$dtdevolucaoloc = $_POST['dtdevolucaoloc'];

$blindagem = $_POST['blindagem'];
$valaquisicao = $_POST['valaquisicao'];
$obsveiculo = app_utf8_to_latin1($_POST['obsveiculo']);

$baseffa = $_POST['baseffa'] ?? null; //cnpj baseffa
$basegestao = $_POST['basegestao'] ?? null;
$centrocusto = $_POST['centrocusto'] ?? null;
$unidade = $_POST['unidade'] ?? '';


$dtmovimentacao = trim($datamovimentacao) === '' ? '' : trim($datamovimentacao) . ' ' . (trim($horamovimentacao) === '' ? '00:00:00' : trim($horamovimentacao));


//$dtmovimentacao = $hoje;

//tratando valores
$valaquisicao = explode(" ", $valaquisicao ?? '');
$valaquisicao = str_replace(".", " ", $valaquisicao[1] ?? '');
$valaquisicao = str_replace(",", ".", $valaquisicao ?? '');

if(strpos($placa, "-") !== false){
  $placa = str_replace("-", "", $placa);
} else {
  $placa = str_replace(" ", "", $placa);
}

if(strpos($hodometro, ".") !== false){
  $hodometro = str_replace(".", "", $hodometro);
}

if($statusvel == '5' || $statusvel== '18') {
  $matcond = '';
}

//fazer upload dos documentos
/*upload crlv*/
$_UP['pasta'] = '../../docs/';
$crvl1= $_FILES['crlv']['name'];

if(!empty($crvl1)){
	$partes = explode('.', $_FILES['crlv']['name']);
	$extensao = strtolower(end($partes));
	$crvl='CRLV-'.$placa.".".$extensao;
	 
	move_uploaded_file($_FILES['crlv']['tmp_name'], $_UP['pasta'] . $crvl);
	$crlvc = $_UP['pasta'] . $crvl;
}

//fazer upload dos documentos
//upload crv
$crv1 =  $_FILES['crv']['name'];
if(!empty($crv1)){
	$partes = explode('.', $_FILES['crv']['name']);
	$extensao = strtolower(end($partes));
	$crv='CRV-'.$placa.".".$extensao;
	$crvc = $_UP['pasta'] . $crv;
	 
	move_uploaded_file($_FILES['crv']['tmp_name'], $_UP['pasta'] . $crv);
}

//fazer upload dos documentos
//upload ipva
$ipva1 = $_FILES['ipva']['name'];
if(!empty($ipva1)){
	$partes = explode('.', $_FILES['ipva']['name']);
	$extensao = strtolower(end($partes));
	$ipva='IPVA-'.$placa.".".$extensao;
	$ipvac = $_UP['pasta'] . $ipva;
	 
	move_uploaded_file($_FILES['ipva']['tmp_name'], $_UP['pasta'] . $ipva);
}


//echo $placa, $uf , $aplicacaofrota,$marca ,$modelo,$versao ,$categoria,$tipoveic ,$cor ,$zerokm ,$anofabric ,$anomodelo ,$velmax ,$renavam ,$chassi ,$nummotor ,$combustivel ,$tanque ,$motorizacao,$nportas ,$npassageiros ,$calibragem ,$aro ,$qtdpneus ,$qtdestepes ,$qtdeixos ,$gnv,$gps,$tagpedagio."<br>". $locador, $crlv;
//echo $crlv;

/*if($baseffa == 'FFA Rio de Janeiro' || $baseffa == 'FFA Campos dos Goytacazes' || $baseffa=='FFA Petropolis' || $baseffa=='FFA Teresopolis' || $baseffa == 'FFA Tres Rios' || $baseffa=='FFA Nova Friburgo' || $baseffa == 'FFA Macae' || $baseffa=='FFA Lagos'|| $baseffa=='FFA Vassouras'){
	$unidadef='RJ';
}elseif($baseffa=='FFA Cascavel' || $baseffa=='FFA Ponta Grossa' || $baseffa=='FFA Curitiba'){
	$unidadef='PR';
}elseif($baseffa=='FFA Sao Paulo'||$baseffa=='FFA SP'){
	$unidadef = 'SP';
}*/

$sql2 = "SELECT * FROM bdfrota.tbveiculo WHERE placa = '$placa';";
$resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
$row2 = app_num_rows($resultado2);

if($row2 <= 0){
	$sql1 = "INSERT INTO bdfrota.tbveiculo (placa, uf, aplicacao, marca, modelo, versao, categoria, tipo, cor, zerokm, anofabr, anomodelo, velocmax, renavam, chassi, nummotor, combustivel, tanque, motorizacao, nportas, npassageiros, calibragem, aro, qtdpneus, qtdestepe, qtdeixos, gnv, gps,tagpedagio, status, hodometro, tipoposse, idlocador, statusvel, tipovel, situacao, hodometroinicial, datamovimentacao, matcond, dtentrega, dtdevolucao, gpsemp, doccrlv, airbag, rack, blindagem, oficina,ncontloc, dtdisponivelloc, dtdevolucaoloc, valaquisicao, obsveiculo, baseffa, unidade, basegestao, ccusto, visivel) VALUES ('$placa', '$uf', '$aplicacaofrota', '$marca', '$modelo', '$versao', '$categoria', '$tipoveic', '$cor', '$zerokm', '$anofabric', '$anomodelo', '$velmax', '$renavam', '$chassi', '$nummotor', '$combustivel', '$tanque', '$motorizacao', '$nportas', '$npassageiros', '$calibragem', '$aro', '$qtdpneus', '$qtdestepes', '$qtdeixos', '$gnv', '$gps', '$tagpedagio', '$status', '$hodometro', '$tipoposse', '$locador', '$statusvel', '$tipovel', '$situacao', '$hodometroinicial', NULLIF('$dtmovimentacao', ''), '$matcond', NULLIF('$dtentrega', ''), NULLIF('$dtdevolucao', ''), '$gpsemp', '$doccrlv', '$airbag', '$rack', '$blindagem', '$oficina', '$ncontloc', NULLIF('$dtdisponivelloc', ''), NULLIF('$dtdevolucaoloc', ''), '$valaquisicao', '$obsveiculo', '$baseffa', '$unidade', '$basegestao', '$centrocusto', 1)";
	$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));

	/*$sql3 = "INSERT INTO bdfrota.tbveicdocs(placa, crlv, crv, cert_ipva) VALUES ('".$placa."', '".$crlvc."', '".$crvc."', '".$ipvac."'); ";

		$resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));*/

	if($matcond != ''){
		$sql3="SELECT nome, codempresa, codfilial, ccusto FROM bdcorp.tbfuncionario WHERE matricula='$matcond' ";
		$resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
		$row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
			$nomecond = $row3['nome'];
			$codempresa = $row3['codempresa'];
			$codfilial = $row3['codfilial'];
			$ccustofunc = $row3['ccusto'];

		$sql3a="SELECT Estado, nome FROM bdcorp.tbfilial WHERE codempresa ='$codempresa' AND codfilial='$codfilial' ";
		$resultado3a = app_query($conexao, $sql3a) or die(app_db_error($conexao));
		$row3a = app_fetch_array($resultado3a, PDO::FETCH_BOTH);
			$estado = $row3['Estado'];
			$nomefilial = $row3['nome'];

		$sql3b = "UPDATE bdfrota.tbveiculo SET unidade='$estado', ccusto='$ccustofunc' WHERE placa='$placa' ";
		$resultado3b = app_query($conexao, $sql3b) or die(app_db_error($conexao));

		$sql4 = "INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc) VALUES ('$nomecond', '$matcond','1','$placa', '$hoje');";//$dtmovimentacao
		$resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
	}

		//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
		$acao='Cadastrou veiculo';
		$tipo = 'cadastro';
		$logresult = enviarlognovo($hoje, $acao, '', $matr_autor, $tipo, $placa);
		//print "$hoje, $acao, $matricula, $matr_autor, $tipo, $placa";

	echo app_utf8_to_latin1("<script language='javascript' type='text/javascript'> window.alert ('Veículo cadastrado com sucesso.');window.location=\"../listagemveiculos.php\"	</script>");
} else {
	echo app_utf8_to_latin1("<script language='javascript' type='text/javascript'> window.alert('Veículo já cadastrado.');window.location=\"../listagemveiculos.php\"	</script>");	
}

app_db_close($conexao);

?>
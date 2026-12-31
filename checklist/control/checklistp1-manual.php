<?php
require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['matricula'])) {
    header('Location: ../../index.php');
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    exit('Envie o formulario de vistoria manual.');
}
$matr_autor = $_SESSION['matricula'];
 
date_default_timezone_set('America/Sao_Paulo');
header('Content-type: text/html; charset=UTF-8');

include_once __DIR__ . '/../../func/log3.php';

include_once __DIR__ . '/../../conecta03.php';

$hoje = date('Y-m-d H:i:s');
$agora = date("H:i:s");

$placa = ($_POST['placa'] ?? '');

if(strpos($placa, "-") !== false){
  $placa = str_replace("-", "", $placa);
} elseif(strpos($placa, " ") !== false) {
  $placa = str_replace(" ", "", $placa);
} else{
	$placa=$placa;
}

$nome= ($_POST['nome'] ?? '');
$matricula=($_POST['matricula'] ?? '');

$cpf = ($_POST['cpf'] ?? '');

//$cpf1 = ($_POST['cpf1'] ?? '');

/*if(empty($cpf)){
	$cpf = $cpf1;
}*/


if(strpos($cpf, ".") !== false){
  $cpf= str_replace(".", "", $cpf);
  
  if(strpos($cpf, "-") !== false){
  	$cpf = str_replace("-", "", $cpf);
  }
} else {
  $cpf = $cpf;
}

$cnh = ($_POST['cnh'] ?? '');
$categoriacnh = ($_POST['categoriacnh'] ?? '');
$validadecnh = ($_POST['validadecnh'] ?? '');

$centrocusto = ($_POST['centrocusto'] ?? '');
$tipo = ($_POST['tipo'] ?? '');
$vistoriador = ($_POST['vistoriador'] ?? '');

$datavistoria = ($_POST['datavistoria'] ?? '');
$horavistoria = ($_POST['horavistoria'] ?? '').":00";
$estado = ($_POST['estado'] ?? '');
$avaria = ($_POST['avaria'] ?? '');
$hodometro = ($_POST['hodometro'] ?? '');
$niveltanque = ($_POST['niveltanque'] ?? '');
$matrvistoriador = ($_POST['matrvistoriador'] ?? '');
$statusveic = ($_POST['statusveic'] ?? '');
$observacao = ($_POST['observacao'] ?? '');

$modelo = ($_POST['modelo'] ?? '');
$anofabricacao = ($_POST['anofabricacao'] ?? '');


$datafinal = $datavistoria." ".$horavistoria;

if($statusveic=='3' || $statusveic=='23' || $statusveic=='44'){
	$status = '0';
} else {
	$status='1';
}

if($tipo==2){
	$statusveic='1';
}

$validadecnh = trim((string) $validadecnh);
$dataValidade = false;
foreach (['Y-m-d', 'd/m/Y'] as $formatoValidade) {
    $dataTeste = DateTimeImmutable::createFromFormat('!' . $formatoValidade, $validadecnh);
    if ($dataTeste && $dataTeste->format($formatoValidade) === $validadecnh) {
        $dataValidade = $dataTeste;
        break;
    }
}
if (!$dataValidade) {
    http_response_code(400);
    exit('Informe uma validade de CNH valida no formato dd/mm/aaaa ou aaaa-mm-dd.');
}
$validadecnh = $dataValidade->format('Y-m-d');

//print "$placa <br>$nome<br>$matricula<br>$cpf<br>$cnh <br>$categoriacnh <br>$validadecnh<br>$centrocusto <br>$tipo <br>$vistoriador <br>$datavistoria <br>$horavistoria <br>$estado <br>$avaria <br>$hodometro <br>$niveltanque <br>$matrvistoriador <br>$statusveic";

// Mesmo armazenamento utilizado pelos outros checklists.
$uploadDir = __DIR__ . '/../../docs/checklist/';
if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
    http_response_code(500);
    exit('A pasta docs/checklist precisa existir e permitir escrita pelo PHP.');
}
$pdfvist = $imagem1 = $imagem2 = $imagem3 = '';
foreach (['pdfvist', 'imagem1', 'imagem2', 'imagem3'] as $campoArquivo) {
    $arquivo = $_FILES[$campoArquivo] ?? null;
    if (!$arquivo || ($arquivo['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        continue;
    }
    if ($arquivo['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($arquivo['tmp_name'])) {
        http_response_code(400);
        exit('Nao foi possivel receber o arquivo ' . $campoArquivo . '.');
    }
    $extensao = strtolower(pathinfo($arquivo['name'], PATHINFO_EXTENSION));
    if (!in_array($extensao, ['jpg', 'jpeg', 'png', 'gif', 'pdf'], true)
        || $arquivo['size'] > 32 * 1024 * 1024) {
        http_response_code(400);
        exit('Envie arquivos jpg, jpeg, png, gif ou pdf de ate 32 MB.');
    }
    $nome_final = preg_replace('/[^A-Za-z0-9]/', '', $placa) . '-' . date('YmdHis') . '-' . $campoArquivo . '-' . bin2hex(random_bytes(4)) . '.' . $extensao;
    if (!move_uploaded_file($arquivo['tmp_name'], $uploadDir . $nome_final)) {
        http_response_code(500);
        exit('Nao foi possivel salvar o arquivo ' . $campoArquivo . '.');
    }
    ${$campoArquivo} = '/docs/checklist/' . $nome_final;
}

//pegar idtbcondutor
$sqla="SELECT MAX(idtbcondutor) FROM bdfrota.tbcondutor WHERE matricula='$matricula' AND placaassoc='$placa' ";
$resultadoa= app_query($con, $sqla) or die(app_db_error($con));
$rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
	$idtbcondutor = $rowa[0];
   

$sql = 'INSERT INTO bdfrota.tbvistoria (nome, matricula, cpf, cnh, categoriacnh, validadecnh, placa, centrocusto, tipo, vistoriador, matrvistoriador, datavistoria, estado, avaria, hodometro, niveltanque, observacao, statusveic, anofabricacao, modelo, assinadovist, assinadocond, statusreg) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
app_query_strict($con, $sql, [$nome, $matricula, $cpf, $cnh, $categoriacnh, $validadecnh, $placa, $centrocusto, $tipo, $vistoriador, $matrvistoriador, $datafinal, $estado, $avaria, $hodometro, $niveltanque, $observacao, $statusveic, $anofabricacao, $modelo, 0, 0, 1]);
$idtbvistoria = app_insert_id($con);

if($tipo == 2){
	//recebimento/associação do veículo

    $sql2="SELECT * FROM bdfrota.tbcondutor WHERE placaassoc='$placa' AND ativo='1'; ";
    $resultado2 = app_query($con, $sql2) or die(app_db_error($con));
    $linhas2 = app_num_rows($resultado2);
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
        $id = $row2['idtbcondutor'] ?? null;
	//print $id;
    
    if($linhas2<=0){
        $sql3 = "INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc, statuscond) VALUES ('$nome', '$matricula', 1, '$placa','$hoje', 'COM VEICULO VINCULADO'); ";
        $resultado3 = app_query($con, $sql3) or die(app_db_error($con));
       
    
    }else{
        $sql3="UPDATE bdfrota.tbcondutor SET datadissoc ='$hoje', ativo = 0, statuscond='' WHERE idtbcondutor='$id'; ";
        $resultado3 = app_query($con, $sql3) or die(app_db_error($con));
        
        $sql5="INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc, statuscond) VALUES ('$nome', '$matricula', 1, '$placa','$hoje', 'COM VEICULO VINCULADO') ";
        $resultado5 = app_query($con, $sql5) or die(app_db_error($con));
        
    }

	$sql4 = "UPDATE bdfrota.tbveiculo SET  matcond='$matricula', statusvel='$statusveic', status='$status', datamovimentacao='$datafinal', ccusto='$centrocusto' WHERE placa ='$placa' ";//datamovimentacao='$hoje',, basegestao='$unidade'
	$resultado4 = app_query($con, $sql4) or die(app_db_error($con));
    
    //print $linhas2;
	
    //print "<BR>tipo2 - $sql3 <br> $sql5";
} elseif($tipo == 3){
	//devolução/desvinculação do veículo
	
	$sql3="UPDATE bdfrota.tbcondutor SET datadissoc ='$datafinal', ativo = 0, statuscond='' WHERE idtbcondutor='$idtbcondutor'; ";
	$resultado3 = app_query($con, $sql3) or die(app_db_error($con));

	$sql4 = "UPDATE bdfrota.tbveiculo SET datamovimentacao='$datafinal', status='$status', statusvel='$statusveic', matcond='', ccusto='$centrocusto' WHERE placa ='$placa' ";
	$resultado4 = app_query($con, $sql4) or die(app_db_error($con));

	//print "<br> $sql3 <br> $sql4";
 
}

$sql7 = "INSERT INTO bdfrota.tbvistoriafotos (placa, frontal, traseira, direita, esquerda, bateria, selfie, cnh, extra1, extra2, extra3, extra4, extra5, datavistoriaf, idtbvistoria, painel) VALUES (?, '', '', '', '', '', '', '', ?, ?, ?, ?, '', ?, ?, '')";
app_query_strict($con, $sql7, [$placa, $pdfvist, $imagem1, $imagem2, $imagem3, $datafinal, $idtbvistoria]);

//print $sql7;

//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
$log = new Log($con);
$acao='Realizou vistoria/checklist-'.$tipo;
$tipo = 'checklist';
$logresult = $log->enviarlognovo($hoje, $acao, $matricula, $matr_autor, $tipo, $placa);
//$logresult = enviarlognovo($hoje, $acao, $matricula, $matrvistoriador, $tipo, $placa)

echo "
<script language='javascript' type='text/javascript'> window.alert('Vistoria finalizada com sucesso!'); window.location=\"../checklistinicio-manual.php\"	</script>";
//app_db_close($con);


?>
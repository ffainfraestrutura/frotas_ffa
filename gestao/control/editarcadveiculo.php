<?php
date_default_timezone_set('America/Sao_Paulo');
//header('Content-type: text/html; charset=ISO-8859-1');
//include("../conecta.php");
include_once"../../func/log.php";
include("../../conecta2.php");

$hoje= date('Y-m-d H:i:s');
$dir_finald1 = ''; // Sem novo anexo, mantém o BO já cadastrado.

$idtbveiculo = $_POST['idtbveiculo'];
$placa = strtoupper($_POST['placa']);
$uf = $_POST['uf'];
$aplicacaofrota = $_POST['aplicacaofrota'];
$marca = $_POST['marca'];
$modelo = $_POST['modelo'];
$versao = $_POST['versao'];
$categoria = $_POST['categoria'];
$tipoveic = $_POST['tipoveic'];
$cor = $_POST['cor'];
$zerokm = $_POST['zerokm'];
$anofabric = $_POST['anofabric'];
$anomodelo = $_POST['anomodelo'];
$velmax = $_POST['velmax'];
$renavam = $_POST['renavam'];
$chassi = $_POST['chassi'];
$nummotor = $_POST['nummotor'];
$combustivel = $_POST['combustivel'];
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
$status = $_POST['status'];
$hodometro = $_POST['hodometro'];
$tipoposse = $_POST['tipoposse'];
$locador = $_POST['locador'];
$matr_autor = $_POST['matr_autor'];
$hodometroinicial = $_POST['hodometroinicial'];
$obsveiculo = $_POST['obsveiculo'];
$statusvel = $_POST['statusvel'];
$datamovimentacao = $_POST['datamovimentacao'];
$horamovimentacao = $_POST['horamovimentacao'] ?? '';
$matcond = $_POST['matcond'];
$oficina = $_POST['oficina'];
$dtentrega = $_POST['dtentrega'];
$dtdevolucao = $_POST['dtdevolucao'];
$tipovel = $_POST['tipovel'];
$situacao = $_POST['situacao'];
$doccrlv = $_POST['doccrlv'];
$airbag = $_POST['airbag'];
$gpsemp = $_POST['gpsemp'];
$rack = $_POST['rack'];
$ncontloc = $_POST['ncontloc'];
$dtdisponivelloc = $_POST['dtdisponivelloc'];
$dtdevolucaoloc = $_POST['dtdevolucaoloc'];
$valaquisicao = $_POST['valaquisicao'];
$totkmmensal = $_POST['totkmmensal'] ?? '';
$blindagem = $_POST['blindagem'];

$baseffa = $_POST['baseffa'] ?? '';
$basegestao = $_POST['basegestao'];
$centrocusto = $_POST['centrocusto'];
$unidade = strtoupper(trim((string)($_POST['unidade'] ?? '')));
if (!in_array($unidade, ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'], true)) $unidade = '';

$dttermo = $_POST['dttermo'];
$dtdisp = $_POST['dtdisp'];

if($status==0){
  $matcond = '';
}

if($statusvel == '5' || $statusvel== '18' || $statusvel== '2' || $statusvel== '3' || $statusvel== '6' || $statusvel== '7' || $statusvel== '8' || $statusvel== '9' || $statusvel== '10' || $statusvel== '11' || $statusvel== '12' || $statusvel== '13' || $statusvel== '15' || $statusvel== '19' || $statusvel== '23' || $statusvel== '34' || $statusvel== '36' || $statusvel== '44') {
  $matcond = '';
}

if($statusvel == '32' && $matcond !=''){
  echo "<script language='javascript' type='text/javascript'> alert('Para status de Veículo INDISPONÍVEL, o campo matrícula do condutor não pode estar preenchido. Por favor, refaça o processo e se atente ao campo matrícula de condutor.');window.location=\"../listagemveiculos.php\" </script>";
}else{

  if (is_uploaded_file($_FILES['doc01']['tmp_name'] ?? '')) {

    $dir1 = '/docs/';
    
    $_UP['pasta'] = '../docs/';
    $_UP['tamanho'] = 1024 * 1024 * 32; // 32Mb
    $_UP['extensoes'] = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
    $_UP['renomeia'] = false;
    
    $_UP['erros'][0] = 'Não houve erro';
    $_UP['erros'][1] = 'O arquivo no upload é maior do que o limite do PHP';
    $_UP['erros'][2] = 'O arquivo ultrapassa o limite de tamanho especifiado no HTML';
    $_UP['erros'][3] = 'O upload do arquivo foi feito parcialmente';
    $_UP['erros'][4] = 'Não foi feito o upload do arquivo';
     
    
    if ($_FILES['doc01']['error'] != 0) {
      die("Não foi possível fazer o upload, erro:<br />" . $_UP['erros'][$_FILES['doc01']['error']]);
      exit; // Para a execução do script
    }

    $extensao = strtolower(pathinfo($_FILES['doc01']['name'], PATHINFO_EXTENSION));
    if (array_search($extensao, $_UP['extensoes']) === false) {
      echo "Por favor, envie arquivos com as seguintes extensões: jpg, png, pdf ou gif";
    }else if ($_UP['tamanho'] < $_FILES['doc01']['size']) {
      echo "O arquivo enviado é muito grande, envie arquivos de até 32Mb.";
    }else {
      
      if ($_UP['renomeia'] == true) {
      
        $nome_final = time().'.jpg';
      } else {
      
        $nomeaux = explode(".", $_FILES['doc01']['name']);

        $nome_final = $placa."docbo.".$nomeaux[1];
        $dir_finald1 = $dir1.$nome_final;
      }

      if (move_uploaded_file($_FILES['doc01']['tmp_name'], $_UP['pasta'] . $nome_final)) {

      } else {
      // Não foi possível fazer o upload, provavelmente a pasta está incorreta
      echo "<script>alert('erro no envio do documento 01');</script>";
      echo "<script>window.location=\"../listagemveiculos.php.php\"</script>";
      }  
    }
  }

  $dtmovimentacao = $datamovimentacao === '' ? '' : trim($datamovimentacao . ' ' . ($horamovimentacao ?: '00:00'));

  //tratando valores
  $valaquisicao = str_replace(['R$', ' '], '', $valaquisicao);
  if (strpos($valaquisicao, ',') !== false) $valaquisicao = str_replace('.', '', $valaquisicao);
  $valaquisicao = str_replace(',', '.', $valaquisicao);

  if(strpos($placa, "-") !== false){
    $placa = str_replace("-", "", $placa);
  } else {
    $placa = str_replace(" ", "", $placa);
  }

  if(strpos($hodometro, ".") !== false){
    $hodometro = str_replace(".", "", $hodometro);
  }

  //print "$statusvel";
  //echo "hodometroinicial = '$hodometroinicial', obsveiculo = '$obsveiculo', statusvel = '$statusvel', datamovimentacao = '$datamovimentacao', matcond = '$matcond', oficina = '$oficina', dtentrega = '$dtentrega', dtdevolucao = '$dtdevolucao', tipovel = '$tipovel', situacao = '$situacao', doccrlv = '$doccrlv', airbag = '$airbag', gpsemp = '$gpsemp', rack = '$rack', ncontloc = '$ncontloc', dtdisponivelloc = '$dtdisponivelloc', dtdevolucaoloc = '$dtdevolucaoloc', valaquisicao = '$valaquisicao', blindagem = '$blindagem'";

  $sql1 = "UPDATE bdfrota.tbveiculo SET placa = '$placa', uf = '$uf', aplicacao = '$aplicacaofrota', marca = '$marca', modelo='$modelo', versao='$versao', categoria ='$categoria', tipo='$tipoveic', cor='$cor', zerokm='$zerokm', anofabr='$anofabric', anomodelo='$anomodelo', velocmax='$velmax', renavam='$renavam', chassi='$chassi', nummotor='$nummotor', combustivel='$combustivel', tanque='$tanque', motorizacao='$motorizacao', nportas='$nportas', npassageiros='$npassageiros', calibragem= '$calibragem', aro='$aro', qtdpneus='$qtdpneus', qtdestepe='$qtdestepes', qtdeixos= '$qtdeixos', gnv='$gnv', gps='$gps',tagpedagio = '$tagpedagio', status='$status', hodometro = '$hodometro', tipoposse='$tipoposse', idlocador='$locador', hodometroinicial = '$hodometroinicial', obsveiculo = '$obsveiculo', statusvel = '$statusvel', datamovimentacao = NULLIF('$dtmovimentacao', ''), matcond = '$matcond', oficina = '$oficina', dtentrega = NULLIF('$dtentrega', ''), dtdevolucao = NULLIF('$dtdevolucao', ''), tipovel = '$tipovel', situacao = '$situacao', doccrlv = '$doccrlv', airbag = '$airbag', gpsemp = '$gpsemp', rack = '$rack', ncontloc = '$ncontloc', dtdisponivelloc = NULLIF('$dtdisponivelloc', ''), dtdevolucaoloc = NULLIF('$dtdevolucaoloc', ''), valaquisicao = NULLIF('$valaquisicao', ''), blindagem = '$blindagem', bo = COALESCE(NULLIF('$dir_finald1', ''), bo), baseffa='$baseffa', basegestao='$basegestao', ccusto='$centrocusto', unidade=COALESCE(NULLIF('$unidade', ''), unidade), dttermodisp = NULLIF('$dttermo', ''),dtdesmobilizacao = NULLIF('$dtdisp', '') where idtbveiculo = '$idtbveiculo';";
  $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));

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

    $sql2="SELECT * FROM bdfrota.tbcondutor WHERE placaassoc='$placa' AND ativo='1'; ";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($con));
    $linhas2 = app_num_rows($resultado2);
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
      $id = $row2['idtbcondutor'];
    
    if($linhas2<=0){
      $sql3="INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc, statuscond) VALUES ('$nomecond', '$matcond', 1, '$placa','$hoje', 'COM VEICULO VINCULADO') ";
      $resultado3 = app_query($conexao, $sql3) or die(app_db_error($con));
    
    }else{//$datavistoriaf
      $sql3="UPDATE bdfrota.tbcondutor SET datadissoc ='$hoje', ativo = 0, statuscond='' WHERE idtbcondutor='$id'; ";
      $resultado3 = app_query($conexao, $sql3) or die(app_db_error($con));

      $sql5="INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc, statuscond) VALUES ('$nomecond', '$matcond', 1, '$placa','$hoje', 'COM VEICULO VINCULADO') ";
      $resultado5 = app_query($conexao, $sql5) or die(app_db_error($con));
    }

    $sql3b = "UPDATE bdfrota.tbveiculo SET unidade=COALESCE(NULLIF('$unidade', ''), '$estado'), ccusto='$ccustofunc' WHERE placa='$placa' ";
    $resultado3b = app_query($conexao, $sql3b) or die(app_db_error($conexao));


    /*$sql4 = "INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc) VALUES ('$nomecond', '$matcond','1','$placa', '$hoje');";//$dtmovimentacao
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));*/
  }

  if($status==0){

    $sql2="SELECT * FROM bdfrota.tbcondutor WHERE placaassoc='$placa' AND ativo='1'; ";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($con));
    $linhas2 = app_num_rows($resultado2);
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
        $id = $row2['idtbcondutor'];

    $sql3="UPDATE bdfrota.tbcondutor SET datadissoc ='$hoje', ativo = 0, statuscond='' WHERE idtbcondutor='$id'; ";
    $resultado3 = app_query($conexao, $sql3) or die(app_db_error($con));
  }

  //enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
  $acao='Editou veiculo';
  $tipo = 'cadastro';
  $logresult = enviarlognovo($hoje, $acao, $matcond, $matr_autor, $tipo, $placa);
  //print "$hoje, $acao, $matricula, $matr_autor, $tipo, $placa";

  echo "<script language='javascript' type='text/javascript'> alert('Cadastro de veículo editado com sucesso.');window.location=\"../listagemveiculos.php\" </script>";
}
?>
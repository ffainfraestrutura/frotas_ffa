<?php
$idBruto = $_POST['idtbvistoria'] ?? $_GET['idtbvistoria'] ?? $_POST['vistoria'] ?? $_GET['vistoria'] ?? null;
$idtbvistoria = filter_var($idBruto, FILTER_VALIDATE_INT);
if (!$idtbvistoria || $idtbvistoria <= 0) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Informe uma vistoria válida para gerar o relatório.');
}
require_once dirname(__DIR__, 2) . '/config/dependencies.php';
app_load_fpdf();
//require'./rotation.php';
//require('../../conecta.php');
require __DIR__ . '/../conecta.php';
header("Content-type: text/html; charset=utf-8");

$placacorreta = $_POST['placa'] ?? $_GET['placa'] ?? '';
$datavistoria = $_POST['datavistoria'] ?? $_GET['datavistoria'] ?? '';

//print $placacorreta;
//print $datavistoria;

$sql = 'SELECT * FROM bdfrota.tbvistoria WHERE idtbvistoria = ? LIMIT 1';

$resultado = app_query($con, $sql, [$idtbvistoria]) or die(app_db_error($con));

$extra1 = '';
$extra2 = '';
$extra3 = '';
$extra4 = '';
$extra5 = '';

if($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)){
  $nome = $row['nome'];
  $matricula = $row['matricula'];
  $cpf = $row['cpf'];
  $cnh = $row['cnh'];
  $categoriacnh = $row['categoriacnh'];
  $validadecnh = $row['validadecnh'];
  $assinado = $row['assinadocond'];
  $statusveic = $row['statusveic'];
  $matrvistoriador = $row['matrvistoriador'];

  $placa = $row['placa'];
  $modelo = $row['modelo'];
  $anofabricacao = $row['anofabricacao'];
  $unidade = $row['unidade'];
  $centrocusto = $row['centrocusto'];

  $tipo = $row['tipo'];
  $vistoriador = $row['vistoriador'];
  $datavistoria = $row['datavistoria'];
  $estado = strtoupper($row['estado'] ?? '');
  $avaria = $row['avaria'];
  $hodometro = $row['hodometro'];
  $niveltanque = $row['niveltanque'];
  $observacao = $row['observacao'] ?? '';

  if(strpos($observacao,"\n") !==false){    
    $observacao = str_replace("\n", " ", $observacao);
  }

  $dataVistoria = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', (string) $datavistoria);
  $datavistoriareal = $dataVistoria ? $dataVistoria->format('d/m/Y') : '';

  $teto= strtoupper($row['teto'] ?? '');
  $tetoesp= strtoupper($row['tetoesp'] ?? '');
  $tetoesq= strtoupper($row['tetoesq'] ?? '');
  $tetodir= strtoupper($row['tetodir'] ?? '');
  $frente= strtoupper($row['frente'] ?? '');
  $capo= strtoupper($row['capo'] ?? '');
  $parabrisa= strtoupper($row['parabrisa'] ?? '');
  $farolesq= strtoupper($row['farolesq'] ?? '');
  $faroldir= strtoupper($row['faroldir'] ?? '');
  $parachoque= strtoupper($row['parachoque'] ?? '');
  $grade= strtoupper($row['grade'] ?? '');
  $latesq= strtoupper($row['latesq'] ?? '');
  $paralamaesq= strtoupper($row['paralamaesq'] ?? '');
  $retrovesq= strtoupper($row['retrovesq'] ?? '');
  $cxaresq= strtoupper($row['cxaresq'] ?? '');
  $ptdiantesq= strtoupper($row['ptdiantesq'] ?? '');
  $pttrasesq= strtoupper($row['pttrasesq'] ?? '');
  $latdir= strtoupper($row['latdir'] ?? '');
  $paralamadir= strtoupper($row['paralamadir'] ?? '');
  $retrovdir = strtoupper($row['retrovdir'] ?? '');
  $cxardir = strtoupper($row['cxardir'] ?? '');
  $ptdiantdir = strtoupper($row['ptdiantdir'] ?? '');
  $pttrasdir = strtoupper($row['pttrasdir'] ?? '');
  $traseira =  strtoupper($row['traseira'] ?? '');
  $lantesq = strtoupper($row['lantesq'] ?? '');
  $lantdir = strtoupper($row['lantdir'] ?? '');
  $tmpmala = strtoupper($row['tmpmala'] ?? '');
  $parachoquet = strtoupper($row['parachoquet'] ?? '');
  $itinterno = strtoupper($row['itinterno'] ?? '');
  $painel = strtoupper($row['painel'] ?? '');
  $som = strtoupper($row['som'] ?? '');
  $bancos = strtoupper($row['bancos'] ?? '');
  $ilumint = strtoupper($row['ilumint'] ?? '');
  $tmpbag = strtoupper($row['tmpbag'] ?? '');
  $retrovint = strtoupper($row['retrovint'] ?? '');
  $tapetes = strtoupper($row['tapetes'] ?? '');
  $pneus = strtoupper($row['pneus'] ?? '');
  $step = strtoupper($row['step'] ?? '');
  $marcapneus = strtoupper($row['marcapneus'] ?? '');
  $kitstep = strtoupper($row['kitstep'] ?? '');
  $calotas = strtoupper($row['calotas'] ?? '');
  $bateria = strtoupper($row['bateria'] ?? '');
  $safecar = strtoupper($row['safecar'] ?? '');
  $limpint = strtoupper($row['limpint'] ?? '');
  $limpext = strtoupper($row['limpext'] ?? '');

  $imgassinaturavist = $row['dirassvist'];
  $imgassinaturacond = $row['dir'];

  $assinadovist = $row['assinadovist'];

  $dataValidadeCnh = DateTimeImmutable::createFromFormat('!Y-m-d', substr((string) $validadecnh, 0, 10));
  $validadecnhreal = $dataValidadeCnh ? $dataValidadeCnh->format('d/m/Y') : '';

  //tratando status do veiculo
  $sql5="SELECT status FROM bdfrota.tbastatusvel WHERE idtbastatusvel='$statusveic';";
  $resultado5 = app_query($con, $sql5) or die(app_db_error($con));
  $row5=app_fetch_array($resultado5, PDO::FETCH_BOTH);
    $statusveic = $row5[0] ?? '';

} else {
    http_response_code(404);
    exit('Vistoria não encontrada. Não é possível gerar o relatório.');
}

//echo $nome, $matricula, $cpf, $cnh, $categoriacnh, $validadecnhreal;
if($avaria == 0){
	$avaria = 'NÃO';
} elseif($avaria == 1){
	$avaria = 'SIM';
}

//tratando NAOOK
if($frente == 'NAOOK'){
  $frente = 'NÃO OK';
} 

if($teto == 'NAOOK'){
  $teto = 'NÃO OK'; 
} 

if($latesq == 'NAOOK'){
  $latesq = 'NÃO OK';
} 

if($latdir == 'NAOOK'){
  $latdir = 'NÃO OK';
} 

if($traseira == 'NAOOK'){
  $traseira = 'NÃO OK';
} 

if($itinterno == 'NAOOK'){
  $itinterno = 'NÃO OK';
} 

if($painel == 'NAOOK'){
  $painel = 'NÃO OK';
} 

if($som == 'NAOOK'){
  $som = 'NÃO OK';
} 

if($bancos == 'NAOOK'){
  $bancos = 'NÃO OK';
} 

if($ilumint == 'NAOOK'){
  $ilumint = 'NÃO OK';
} 

if($pneus == 'NAOOK'){
  $pneus = 'NÃO OK';
} 

if($step == 'NAOOK'){
  $step = 'NÃO OK';
} 

if($kitstep == 'NAOOK'){
  $kitstep = 'NÃO OK';
} 

if($calotas == 'NAOOK'){
  $calotas = 'NÃO OK';
}

//TRATANDO TIPO
$sql6="SELECT tipo FROM bdfrota.tbatipovist WHERE idtbatipovist='$tipo' ";
$resultado6= app_query($con, $sql6) or die(app_db_error($con));
$row6 = app_fetch_array($resultado6, PDO::FETCH_BOTH);
  $tipo= $row6[0] ?? '';

// Carrega os anexos da vistoria para inclusão no PDF.
$sqlAnexos = "SELECT extra1, extra2, extra3, extra4, extra5 FROM bdfrota.tbvistoriafotos WHERE idtbvistoria = '$idtbvistoria' LIMIT 1";
$resultadoAnexos = app_query($con, $sqlAnexos);
if($resultadoAnexos && app_num_rows($resultadoAnexos) > 0){
  $rowAnexos = app_fetch_array($resultadoAnexos, PDO::FETCH_ASSOC);
  $extra1 = isset($rowAnexos['extra1']) ? trim($rowAnexos['extra1']) : '';
  $extra2 = isset($rowAnexos['extra2']) ? trim($rowAnexos['extra2']) : '';
  $extra3 = isset($rowAnexos['extra3']) ? trim($rowAnexos['extra3']) : '';
  $extra4 = isset($rowAnexos['extra4']) ? trim($rowAnexos['extra4']) : '';
  $extra5 = isset($rowAnexos['extra5']) ? trim($rowAnexos['extra5']) : '';
}


if(!empty($imgassinaturavist)){
  if($imgassinaturavist != ' '){
    if(strpos($imgassinaturavist, "_") === false){
      $imgassinaturavista = explode("/", $imgassinaturavist);
      $imgassinaturavist = $imgassinaturavista[0]."/docs_old/".$imgassinaturavista[2]."/".$imgassinaturavista[3];
    }
  }

}

if(!empty($imgassinaturacond)){
  if($imgassinaturacond != ' '){
    if(strpos($imgassinaturacond, "_") === false){
      $imgassinaturaconda = explode("/", $imgassinaturacond);
      $imgassinaturacond = $imgassinaturaconda[0]."/docs_old/".$imgassinaturaconda[2]."/".$imgassinaturaconda[3];
    }
  }

}


class PDF extends FPDF
{
	// Page header
	/*function Header()
	{
		// Logo
		//$this->Image('../../src/images/logoredonda.png',10,10,15);
    $this->Image('../../src/images/logoredonda.png',10,8,10);
		// Arial bold 15
		$this->SetFont('Arial','B',11);
		// Cor de fundo
		$this->SetFillColor(255);
		// Line break
		//$this->Ln(3);
		// Move to the right
		$this->Cell(12);
		// Title
		$this->Cell(170,6,app_utf8_to_latin1('RELATÓRIO DE VISTORIA DE VEÍCULO'),1,1,'C','true');
		// Line break
		$this->Ln(2);
	}*/
}

function adicionarAnexosNoPdf($pdf, $anexos){
  $larguraImagem = 85;
  $alturaImagem = 60;
  $xEsquerda = 20;
  $xDireita = 105;
  $yAtual = $pdf->GetY() + 2;
  $indice = 0;

  foreach($anexos as $anexo){
    if(empty($anexo)){
      continue;
    }

    $caminhoAnexo = '..' . $anexo;
    if(!file_exists($caminhoAnexo)){
      continue;
    }

    if($yAtual + $alturaImagem + 12 > 280){
      $pdf->AddPage();
      $pdf->SetFont('Arial','',8);
      $yAtual = 15;
    }

    $colunaDireita = ($indice % 2) === 1;
    $xAtual = $colunaDireita ? $xDireita : $xEsquerda;

    $pdf->SetXY($xAtual, $yAtual);
    $pdf->Cell($larguraImagem, 4, app_utf8_to_latin1('Anexo ' . ($indice + 1)), 0, 0, 'L');
    $pdf->Image($caminhoAnexo, $xAtual, $yAtual + 4, $larguraImagem, $alturaImagem);

    if($colunaDireita){
      $yAtual += $alturaImagem + 12;
    }

    $indice++;
  }

  if($indice % 2 === 1){
    $yAtual += $alturaImagem + 12;
  }

  $pdf->SetY(max($pdf->GetY(), $yAtual));
}

// Instanciation of inherited class
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();


$pdf->Image('../../src/images/logoredonda.png',10,8,10);
// Arial bold 15
$pdf->SetFont('Arial','B',8);
// Cor de fundo
$pdf->SetFillColor(255);
// Move to the right
$pdf->Cell(12);

// Title
$pdf->Cell(170,6,app_utf8_to_latin1('RELATÓRIO DE VISTORIA DE VEÍCULO'),1,1,'C','true');
// Line break
$pdf->Ln(1);

$pdf->SetFont('Arial','',8);

$pdf->Cell(12);
$pdf->MultiCell(170,4,app_utf8_to_latin1("INFORMAÇÕES DO CONDUTOR"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(20,4,app_utf8_to_latin1("Nome"),1,1);

$pdf->Ln(-4);
$pdf->Cell(32);
$pdf->MultiCell(68,4,app_utf8_to_latin1("$nome"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(100);
$pdf->MultiCell(20,4,app_utf8_to_latin1("CNH"),1,1);

$pdf->Ln(-4);
$pdf->Cell(120);
$pdf->MultiCell(62,4,app_utf8_to_latin1("$cnh"),1,1);

//esquerda
$pdf->Cell(12);
$pdf->MultiCell(20,4,app_utf8_to_latin1("Matrícula"),1,1);

$pdf->Ln(-4);
$pdf->Cell(32);
$pdf->MultiCell(68,4,app_utf8_to_latin1("$matricula"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(100);
$pdf->MultiCell(40,4,app_utf8_to_latin1("CNH categoria"),1,1);

$pdf->Ln(-4);
$pdf->Cell(140);
$pdf->MultiCell(42,4,app_utf8_to_latin1("$categoriacnh"),1,1);

//esquerda
$pdf->Cell(12);
$pdf->MultiCell(20,4,app_utf8_to_latin1("CPF"),1,1);

$pdf->Ln(-4);
$pdf->Cell(32);
$pdf->MultiCell(68,4,app_utf8_to_latin1("$cpf"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(100);
$pdf->MultiCell(40,4,app_utf8_to_latin1("CNH vencimento"),1,1);

$pdf->Ln(-4);
$pdf->Cell(140);
$pdf->MultiCell(42,4,app_utf8_to_latin1("$validadecnhreal"),1,1);

$pdf->Ln(1);
$pdf->Cell(12);
$pdf->MultiCell(170,4,app_utf8_to_latin1("INFORMAÇÕES DO VEÍCULO"),1,1);
//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(15,4,app_utf8_to_latin1("Placa"),1,1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(60,4,app_utf8_to_latin1("$placa"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(15,4,app_utf8_to_latin1("Unidade"),1,1);

$pdf->Ln(-4);
$pdf->Cell(102);
$pdf->MultiCell(80,4,app_utf8_to_latin1("$unidade"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(15,4,app_utf8_to_latin1("Modelo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(45,4,app_utf8_to_latin1("$modelo"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(72);
$pdf->MultiCell(35,4,app_utf8_to_latin1("Centro de Custo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(107);
$pdf->MultiCell(75,4,app_utf8_to_latin1("$centrocusto"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(15,4,app_utf8_to_latin1("Ano"),1,1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(45,4,app_utf8_to_latin1("$anofabricacao"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(72);
$pdf->MultiCell(30,4,app_utf8_to_latin1("Status do Veículo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(102);
$pdf->MultiCell(80,4,app_utf8_to_latin1("$statusveic"),1,1);


$pdf->Ln(1);
$pdf->Cell(12);
$pdf->MultiCell(170,4,app_utf8_to_latin1("INFORMAÇÕES DA VISTORIA"),1,1);

//linha inteira
$pdf->Cell(12);
$pdf->MultiCell(15,4,app_utf8_to_latin1("Tipo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(155,4,app_utf8_to_latin1("$tipo"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(25,4,app_utf8_to_latin1("Realizada por"),1,1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(78,4,app_utf8_to_latin1("$vistoriador"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(115);
$pdf->MultiCell(15,4,app_utf8_to_latin1("Data"),1,1);

$pdf->Ln(-4);
$pdf->Cell(130);
$pdf->MultiCell(52,4,app_utf8_to_latin1("$datavistoriareal"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(25,4,app_utf8_to_latin1("Estado geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(50,4,app_utf8_to_latin1("$estado"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(30,4,app_utf8_to_latin1("Possui avaria?"),1,1);

$pdf->Ln(-4);
$pdf->Cell(117);
$pdf->MultiCell(65,4,app_utf8_to_latin1("$avaria"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(25,4,app_utf8_to_latin1("Hodômetro"),1,1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(50,4,app_utf8_to_latin1("$hodometro"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(30,4,app_utf8_to_latin1("Nível do tanque"),1,1);

$pdf->Ln(-4);
$pdf->Cell(117);
$pdf->MultiCell(65,4,app_utf8_to_latin1("$niveltanque"),1,1);

//linha inteira
$pdf->Cell(12);
$pdf->MultiCell(25,4,app_utf8_to_latin1("Observação"),1,1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(145,4,app_utf8_to_latin1("$observacao"),1,1);

$pdf->Ln(1);
$pdf->Cell(12);
$pdf->MultiCell(170,4,app_utf8_to_latin1("ITENS PERSONALIZADOS DA VISTORIA"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Teto - Est Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$teto"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Teto Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$tetoesp"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Coluna do teto - esquerda"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$tetoesq"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Coluna do teto - lado direito"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$tetodir"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Frente Estado Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$frente"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Capô"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$capo"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Parabrisa"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$parabrisa"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Farol esquerdo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$farolesq"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Farol direito"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$faroldir"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Para-choque dianteiro"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$parachoque"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Grade frontal"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$grade"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Lateral esquerda - Estado Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$latesq"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Para-lama esquerdo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$paralamaesq"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Retrovisor Lado Esquerdo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$retrovesq"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Caixa de Ar Lado Esquerdo"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$cxaresq"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Porta Dianteira Esquerda"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$ptdiantesq"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Porta Traseira Esquerda"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$pttrasesq"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Lateral direita - Estado Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$latdir"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Para-lama direito"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$paralamadir"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Retrovisor Lado Direito"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$retrovdir"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Caixa de Ar Lado Direito"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$cxardir"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Porta Dianteira Direita"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$ptdiantdir"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Porta Traseira Direita"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$pttrasdir"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Traseira - Estado Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$traseira"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Lanterna Esquerda"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$lantesq"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Lanterna Direita"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$lantdir"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Tampa da Mala"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$tmpmala"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Para-choque Traseiro"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$parachoquet"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Itens Internos Estado Geral"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$itinterno"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Painel"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$painel"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Som"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$som"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Bancos"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$bancos"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Iluminação Interna"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$ilumint"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Tampa do Bagagito"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$tmpbag"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Retrovisor interno"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$retrovint"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Tapetes"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$tapetes"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Pneus"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$pneus"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Step"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$step"),1,1);


//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Kit Step"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$kitstep"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Calotas"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$calotas"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Marca bateria"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$bateria"),1,1);

//esquerda
//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("SafeCar"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$safecar"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Limpeza interna"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27,4,app_utf8_to_latin1("$limpint"),1,1);

//direita
$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55,4,app_utf8_to_latin1("Limpeza externa"),1,1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40,4,app_utf8_to_latin1("$limpext"),1,1);

//esquerda
//$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(48,4,app_utf8_to_latin1("Marca dos Pneus"),1,1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(122,4,app_utf8_to_latin1("$marcapneus"),1,1);

$pdf->Ln(2);
$pdf->Cell(12);
$pdf->MultiCell(170,4,app_utf8_to_latin1("ANEXOS FOTOGRÁFICOS"),1,1);

$anexosChecklist = array($extra1, $extra2, $extra3, $extra4, $extra5);
adicionarAnexosNoPdf($pdf, $anexosChecklist);

$pdf->Ln(1);
$pdf->Cell(2);
$pdf->MultiCell(181,3,app_utf8_to_latin1("CIENTE QUE:$extra1\n    No exercício da função ao qual fui contratado, estou ciente de que necessitarei de deslocamento em via pública e que, para tanto, a empresa disponibilizará veículo próprio para esse fim. Declaro-me possuidor de Carteira Nacional de Habilitação (CNH), a qual se encontra em pleno vigor, e conhecedor do atual Código Nacional de Trânsito, estando ciente que as penalidades advindas de eventuais transgressões (Multas e/ou Avarias) são de minha responsabilidade, podendo a empresa efetuar descontos.\n    Comprometo-me neste ato a zelar pelo mesmo, e responsabilizando-me por qualquer avaria ou dano causado, inclusive a terceiro, desde que devidamente comprovada a minha responsabilidade. Obrigo-me também, na hipótese de ocorrer qualquer acidente, a providenciar o Registro de Ocorrência (R.O.) junto a delegacia e prestar o auxílio necessário e pronto atendimento no caso de possível (eis) vítima (s), eximindo a empresa de problemas jurídicos que possam ocorrer, tanto criminalmente, como civilmente. Declaro estar recebendo/devolvendo (vide tipo checklist) o veículo anteriormente identificado com documento e chave nas condições descritas.\n"),0,'J');

  $ln = 30;
  $yassvist = 232;
  $yimgvist = 253;

  $yasscond = 232;
  $yimgcond = 253;


	$pdf->Ln($ln);
	$pdf->Cell(12);
	$pdf->MultiCell(80,5,app_utf8_to_latin1("\n_________________________________________________\nAssinatura do Vistoriador \n $vistoriador"),0,'L',false);

  if($matrvistoriador != $matricula){//vistoriador diferente do condutor
  	if($assinadovist==1){
        if(@file_get_contents("https://files.painel-telecom.com/assinaturas/$matrvistoriador.png") && file_exists("..$imgassinaturavist")){
  			
            $pdf->Image("https://files.painel-telecom.com/assinaturas/$matrvistoriador.png",30, $yassvist,50);
  			
        $pdf->Image("..$imgassinaturavist",25, $yimgvist,25,25);

  		}
  	}
  } else {//condutor fez a vistoria
    if(@file_get_contents("https://files.painel-telecom.com/assinaturas/$matricula.png") && file_exists("..$imgassinaturacond")){
        
      if(!empty($imgassinaturacond)){

      $pdf->Image("https://files.painel-telecom.com/assinaturas/$matricula.png",30, $yimgvist,50);
      $pdf->Image("..$imgassinaturacond",25, $yimgvist,25,25);

      }  
            
    }
}


$pdf->Ln(-20);
  $pdf->Cell(95);
  $pdf->MultiCell(95,5,app_utf8_to_latin1("\n_________________________________________________\nAssinatura do Condutor \n $nome"),0,'R',false);


if($assinado==1){
	if(@file_get_contents("https://files.painel-telecom.com/assinaturas/$matricula.png") && file_exists("..$imgassinaturacond")){
		
    $pdf->Image("https://files.painel-telecom.com/assinaturas/$matricula.png",120, $yasscond,50);

		$pdf->Image("..$imgassinaturacond",175, $yimgcond,25,25);	
	
	}
}

	//img teste 	$pdf->Image("../../../assinaturas/docs/colass/003535.png",85, 36,50);
//}
	
$pdf->Output();

?>
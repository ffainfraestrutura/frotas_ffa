<?php
require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['matricula'])) {
    header('Location: ../../index.php');
    exit;
}
if (!in_array((string)($_SESSION['perfil'] ?? ''), ['4', '5', '11'], true)) {
    http_response_code(403);
    exit('Acesso não autorizado à ordem de serviço.');
}
$id = filter_var($_POST['idtbmanprev'] ?? $_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$id || $id < 1) {
    http_response_code(400);
    exit('Informe uma manutenção válida para imprimir a ordem de serviço.');
}
require_once __DIR__ . '/../../conecta2.php';
require_once __DIR__ . '/../../multa/pdf/181/fpdf.php';
$stmt = $conexao->prepare('SELECT * FROM bdfrota.tbmanprev WHERE idtbmanprev = :id');
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) {
    http_response_code(404);
    exit('Manutenção não encontrada.');
}

// Mantém os campos apresentados na ordem de serviço do legado.
$id = ($row['idtbmanprev'] ?? '');
$protocolo = ($row['protocolo'] ?? ''); 
$placa = ($row['placa'] ?? '');
$data = ($row['data'] ?? '');
$tipo = ($row['tipo'] ?? '');
$hodometro = ($row['hodometro'] ?? '');
$statusveic = ($row['statusveic'] ?? '');
$atualizadoem = ($row['atualizadoem'] ?? '');
$solicitante = ($row['solicitante'] ?? '');
$status = ($row['status'] ?? '');
$etapa = ($row['etapa'] ?? '');
$dataocorrencia = ($row['dataocorrencia'] ?? '');
$modelo = ($row['modelo'] ?? '');
$km = ($row['Km'] ?? '');
$fornman = ($row['fornman'] ?? '');
$descricao = ($row['descricao'] ?? '');
$ccusto = ($row['ccusto'] ?? '');
$condutor = ($row['condutor'] ?? '');
$oficina = ($row['oficina'] ?? '');
$dataagendamento = ($row['dataagendamento'] ?? '');
$prevsaida = ($row['prevsaida'] ?? '');
$dataentrada = ($row['dataentrada'] ?? '');
$dataretirada = ($row['dataretirada'] ?? '');
$tipopagamento = ($row['tipopagamento'] ?? '');
$reembolsoaprov = ($row['reembolsoaprov'] ?? '');
$valorreembolso = ($row['valorreembolso'] ?? '');
$valoroficina = ($row['valoroficina'] ?? '');
$valordesconto = ($row['valordesconto'] ?? '');
$valormaoobra = ($row['valormaoobra'] ?? '');
$valormaterial = ($row['valormaterial'] ?? '');
$valortransp = ($row['valortransp'] ?? '');
$outrosvalor = ($row['outrosvalor'] ?? '');
$descontarcond = ($row['descontarcond'] ?? '');
$datavencimento = ($row['datavencimento'] ?? '');
$datapagamento = ($row['datapagamento'] ?? '');
$formapagam = ($row['formapagam'] ?? '');
$condicaopag = ($row['condicaopag'] ?? '');
$numparc = ($row['numparc'] ?? '');
$valorparcela = ($row['valorparcela'] ?? '');
$dataprimparc = ($row['dataprimparc'] ?? '');
$dataconclusao = ($row['dataconclusao'] ?? '');
$placaanterior = ($row['placaanterior'] ?? '');
$observacao = ($row['observacao'] ?? '');


$stmtVeiculo = $conexao->prepare('SELECT * FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1');
$stmtVeiculo->execute([':placa' => $placa]);
$veiculo = $stmtVeiculo->fetch(PDO::FETCH_ASSOC) ?: [];
$propriedade = (string)($veiculo['tipoposse'] ?? '');
$statusf = ['1' => 'ATIVO', '0' => 'INATIVO'][(string)($veiculo['status'] ?? '')] ?? '';
$filial = (string)($row['unidade'] ?? $veiculo['unidade'] ?? '');

$funcionario = [];
if ($condutor !== '') {
    $stmtFuncionario = $conexao->prepare('SELECT * FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1');
    $stmtFuncionario->execute([':matricula' => $condutor]);
    $funcionario = $stmtFuncionario->fetch(PDO::FETCH_ASSOC) ?: [];
}
$nome = (string)($funcionario['nome'] ?? '');
$cargo = (string)($funcionario['cargo'] ?? '');
$statusaniel = (string)($funcionario['status'] ?? '');
$telefone = (string)($funcionario['telefone'] ?? '');
$tipocolab = (string)($funcionario['tipo'] ?? '');
if (!empty($funcionario['idtbfilial'])) {
    $stmtFilial = $conexao->prepare('SELECT * FROM bdcorp.tbfilial WHERE idtbfilial = :id LIMIT 1');
    $stmtFilial->execute([':id' => $funcionario['idtbfilial']]);
    $dadosFilial = $stmtFilial->fetch(PDO::FETCH_ASSOC) ?: [];
    $filial = (string)($dadosFilial['descricao'] ?? $dadosFilial['nome'] ?? $filial);
}

$fantasia = '';
if (!empty($veiculo['idlocador'])) {
    $stmtFornecedor = $conexao->prepare('SELECT fantasia FROM bdfrota.tbfornecedor WHERE idtbfornecedor = :id');
    $stmtFornecedor->execute([':id' => $veiculo['idlocador']]);
    $fantasia = (string)($stmtFornecedor->fetchColumn() ?: '');
}
foreach (['numatend', 'numcotacao', 'numpedido', 'numservico'] as $campo) ${$campo} = (string)($row[$campo] ?? '');
foreach (['valorreembolso', 'valoroficina', 'valordesconto', 'valormaoobra', 'valortransp', 'valormaterial', 'outrosvalor'] as $campo) {
    ${$campo} = ${$campo} === '' ? '' : number_format((float)${$campo}, 2, ',', '.');
}
function dataOrdemServico($valor): string {
    $texto = substr((string)$valor, 0, 10);
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $texto);
    return $data && $data->format('Y-m-d') === $texto ? $data->format('d/m/Y') : '';
}
function textoOrdemServico($valor): string {
    return iconv('UTF-8', 'Windows-1252//TRANSLIT', (string)$valor) ?: '';
}
$data1 = array_pad(explode(' ', (string)$data, 2), 2, '');
$dataf = dataOrdemServico($data);
$dataagf = dataOrdemServico($dataagendamento);

class PDF extends FPDF
{
// Page header
function Header()
{
	// Logo
	$logo = __DIR__ . '/../../src/images/logoredonda.png';
	if (is_file($logo)) $this->Image($logo,10,6,18);
	// Arial bold 15
	$this->SetFont('Arial','B',12);
	// Cor de fundo
	$this->SetFillColor(215);
	// Line break
	$this->Ln(1);
	// Move to the right
	$this->Cell(20);
	// Title
	$this->Cell(155,10,textoOrdemServico('ORDEM DE SERVIÇO'),1,1,'C','true');
	// Line break
	//$this->Ln(1);
}

}

// Instanciation of inherited class
$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->SetFont('Times','B',11.5);
$pdf->Cell(20);
$pdf->MultiCell(155,5,textoOrdemServico("DADOS SOLICITAÇÃO"),1,'C');

$pdf->SetFont('Times','',11.5);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("ID"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$id"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("PROTOCOLO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$protocolo"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("DATA ABERTURA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$dataf $data1[1]"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("ABERTO POR"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$solicitante"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("UNIDADE"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$filial"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("CENTRO CUSTO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$ccusto"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("KM ABERTURA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$hodometro"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("STATUS"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$status"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("ETAPA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$etapa"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("FORNECEDOR"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$fornman"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,20,textoOrdemServico("DESCRIÇÃO INICIAL"),1,1);

$pdf->Ln(-20);
$pdf->Cell(60);
$pdf->MultiCell(115,20,textoOrdemServico("$descricao"),1,1);

$pdf->Ln(5);
$pdf->SetFont('Times','B',11.5);
$pdf->Cell(20);
$pdf->MultiCell(155,5,textoOrdemServico("DADOS VEÍCULO"),1,'C');

$pdf->SetFont('Times','',11.5);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("PLACA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$placa"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("MODELO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$modelo"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("PROPRIEDADE"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$propriedade"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("LOCADORA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$fantasia"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("STATUS"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$statusf"),1,1);

$pdf->Ln(5);
$pdf->SetFont('Times','B',11.5);
$pdf->Cell(20);
$pdf->MultiCell(155,5,textoOrdemServico("DADOS CONDUTOR"),1,'C');

$pdf->SetFont('Times','',11.5);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("CONDUTOR"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$nome"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("MATRÍCULA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$condutor"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("CARGO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$cargo"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("TELEFONE"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$telefone"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("TIPO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$tipocolab"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("STATUS"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$statusaniel"),1,1);

$pdf->Ln(5);
$pdf->SetFont('Times','B',11.5);
$pdf->Cell(20);
$pdf->MultiCell(155,5,textoOrdemServico("DADOS PEDIDO"),1,'C');

$pdf->SetFont('Times','',11.5);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("Nº ATENDIMENTO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$numatend"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("Nº COTAÇÃO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$numcotacao"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("Nº PEDIDO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$numpedido"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("Nº PED SERVIÇO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$numservico"),1,1);

$pdf->Ln(5);
$pdf->SetFont('Times','B',11.5);
$pdf->Cell(20);
$pdf->MultiCell(155,5,textoOrdemServico("VALORES"),1,'C');

$pdf->SetFont('Times','',11.5);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("FORNECEDOR"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$fornman"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("OFICINA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$oficina"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("AGENDAMENTO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$dataagf"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("TIPO ORÇAMENTO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$tipopagamento"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VALOR TOTAL"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$valoroficina"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VAL M.DE OBRA"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$valormaoobra"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VALOR MATERIAL"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$valormaterial"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VAL TRANSPORTE"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$valortransp"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VALOR OUTROS"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$outrosvalor"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VAL DESCONTO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$valordesconto"),1,1);

$pdf->Cell(20);
$pdf->MultiCell(40,5,textoOrdemServico("VAL REEMBOLSO"),1,1);

$pdf->Ln(-5);
$pdf->Cell(60);
$pdf->MultiCell(115,5,textoOrdemServico("$valorreembolso"),1,1);




$pdf->Output('I', 'ordem-servico-' . $id . '.pdf');

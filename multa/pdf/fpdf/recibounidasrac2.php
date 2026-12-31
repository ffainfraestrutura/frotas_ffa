<?php
require '../181/fpdf.php';
require('../../../control/conecta.php');
header("Content-type: text/html; charset=utf-8");
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('memory_limit', '256M');

// ---------------------------------------------------------------
// Helpers PDO
// ---------------------------------------------------------------
function dbQuery(PDO $conn, string $sql, array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $info = $conn->errorInfo();
        die('Erro ao preparar consulta: ' . ($info[2] ?? 'desconhecido'));
    }
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function dbQueryAll(PDO $conn, string $sql, array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $info = $conn->errorInfo();
        die('Erro ao preparar consulta: ' . ($info[2] ?? 'desconhecido'));
    }
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// ---------------------------------------------------------------
// Entrada — este arquivo recebe id via POST
// ---------------------------------------------------------------
$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

// ---------------------------------------------------------------
// 1) Dados do trâmite
// ---------------------------------------------------------------
$row = dbQuery(
    $conn,
    "SELECT * FROM bdautofrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1",
    [':id' => $id]
);

if (!$row) {
    die('Trâmite não encontrado para o ID informado.');
}

$nome      = $row['nome'] ?? '';
$cpf       = $row['cpf'] ?? '';
$matricula = $row['matricula'] ?? '';
$placa     = $row['placa'] ?? '';
$autoinfra = $row['autoinfra'] ?? '';
$dtcons    = $row['dtcons'] ?? '';
$locadora  = $row['locadora'] ?? '';
$idmulta   = $row['idmulta'] ?? '';

// ---------------------------------------------------------------
// 2) Dados da multa
// ---------------------------------------------------------------
if ($idmulta != '') {
    $row1 = dbQuery(
        $conn,
        "SELECT * FROM bdautofrota.tbmulta WHERE idtbmulta = :id LIMIT 1",
        [':id' => $idmulta]
    );
} else {
    $row1 = dbQuery(
        $conn,
        "SELECT * FROM bdautofrota.tbmulta WHERE placa = :placa AND autoinfracao = :autoinfra LIMIT 1",
        [':placa' => $placa, ':autoinfra' => $autoinfra]
    );
}

$valor1        = $row1['valor'] ?? 0;
$valdesconto1  = $row1['valdesconto'] ?? 0;
$taxaadm1      = $row1['taxaadm'] ?? 0;
$juros         = $row1['juros'] ?? 0;
$valortotal    = $row1['valtotal'] ?? 0;
$valparcelas   = $row1['valparcelas'] ?? 0;
$filial        = $row1['filial'] ?? '';
$dataInfra     = $row1['datainfracao'] ?? '';
$valorparcelas = $row1['valparcelas'] ?? 0;
$numparcelas   = $row1['numparcelas'] ?? 0;

$valorparcelas = str_replace('.', ',', (string) $valorparcelas);
if (strpos($valorparcelas, ",") === false) {
    $valorparcelas = $valorparcelas . ",00";
}

// Formata data da infração
$dataInfraf = '';
if (!empty($dataInfra)) {
    $dataInfra1 = explode(" ", $dataInfra);
    $dataInfra2 = explode("-", $dataInfra1[0] ?? '');
    if (count($dataInfra2) === 3) {
        $hora = $dataInfra1[1] ?? '';
        $dataInfraf = "{$dataInfra2[2]}/{$dataInfra2[1]}/{$dataInfra2[0]}"
            . ($hora !== '' ? " $hora" : '');
    }
}

// ---------------------------------------------------------------
// 3) Locadora (se ainda não veio)
// ---------------------------------------------------------------
if ($locadora == '') {
    $row2 = dbQuery(
        $conn,
        "SELECT idlocador FROM bdautofrota.tbveiculo WHERE placa = :placa LIMIT 1",
        [':placa' => $placa]
    );
    $locadora = $row2['idlocador'] ?? '';
}

// ---------------------------------------------------------------
// 4) CNPJ / Estado da filial (buscada pelo NOME da filial)
// ---------------------------------------------------------------
$row2 = dbQuery(
    $conn,
    "SELECT cnpj, Estado FROM bdcorp.tbfilial WHERE nome = :nome LIMIT 1",
    [':nome' => $filial]
);

$cnpj         = $row2['cnpj'] ?? '';
$estadofilial = $row2['Estado'] ?? '';

// ---------------------------------------------------------------
// 5) Se filial vazia, usa a unidade do veículo
// ---------------------------------------------------------------
if ($filial == '') {
    $row3 = dbQuery(
        $conn,
        "SELECT unidade FROM bdautofrota.tbveiculo WHERE placa = :placa LIMIT 1",
        [':placa' => $placa]
    );
    $estadofilial = $row3['unidade'] ?? '';
}

// ---------------------------------------------------------------
// 6) Cidade / CNPJ padrão por estado
// ---------------------------------------------------------------
if ($estadofilial == 'SP') {
    if (empty($cnpj)) $cnpj = '01.307.399/0001-10';
    $cidadeass = 'SÃO PAULO/SP';
} elseif ($estadofilial == 'RJ') {
    if (empty($cnpj)) $cnpj = '01.307.399/0001-10';
    $cidadeass = 'RIO DE JANEIRO/RJ';
} elseif ($estadofilial == 'PR') {
    if (empty($cnpj)) $cnpj = '01.307.399/0001-10';
    $cidadeass = 'CURITIBA/PR';
} else {
    $cidadeass = '';
}

// ---------------------------------------------------------------
// 7) Taxa administrativa
// ---------------------------------------------------------------
if ($taxaadm1 == '' || $taxaadm1 == '0') {
    if (in_array($locadora, ['2', '9', '16', '17', '19'], true)) {
        $taxaadm1 = round(0.15 * (float) $valor1, 2);
    } elseif (in_array($locadora, ['3', '4', '14', '15'], true)) {
        $taxaadm1 = '25.00';
    } elseif (in_array($locadora, ['6', '8'], true)) {
        $taxaadm1 = round(0.2 * (float) $valor1, 2);
    }
}

$valortotal = ((float) $valor1 + (float) $taxaadm1) - (float) $valdesconto1;

if ($taxaadm1 == '') {
    $taxaadm1 = '0.00';
}

// ---------------------------------------------------------------
// 8) Formatação de valores
// ---------------------------------------------------------------
$valor1       = str_replace('.', ',', (string) $valor1);
$valortotal   = str_replace('.', ',', (string) $valortotal);
$valdesconto1 = str_replace('.', ',', (string) $valdesconto1);
$taxaadm1     = str_replace('.', ',', (string) $taxaadm1);

$preco    = explode(',', $valortotal);
$centavos = $preco[1] ?? '';
$real     = $preco[0] ?? '';

if (strlen($centavos) == 1) {
    $valortotal = $valortotal . "0";
}

if (strpos($taxaadm1, ",") === false) {
    $taxaadm1 = $taxaadm1 . ",00";
}
if (strpos($valortotal, ",") === false) {
    $valortotal = $valortotal . ",00";
}

// ---------------------------------------------------------------
// 9) Data por extenso
// ---------------------------------------------------------------
$hoje  = date('Y-m-d');
$datah = explode("-", $hoje);
$ano   = $datah[0];
$mes   = $datah[1];
$dia   = $datah[2] ?? '';

$meses = [
    1 => 'janeiro', 2 => 'fevereiro', 3 => 'março',    4 => 'abril',
    5 => 'maio',    6 => 'junho',     7 => 'julho',    8 => 'agosto',
    9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
];
$mesd = $meses[(int) $mes] ?? '';

// ---------------------------------------------------------------
// 10) Funcionário — busca por NOME (MAX id) e depois dados por ID
// ---------------------------------------------------------------
$row2a = dbQuery(
    $conn,
    "SELECT MAX(idtbfuncionario) AS idtbfuncionario FROM bdcorp.tbfuncionario WHERE nome = :nome",
    [':nome' => $nome]
);
$idtbfuncionario = $row2a['idtbfuncionario'] ?? null;

$row2 = [];
if (!empty($idtbfuncionario)) {
    $row2 = dbQuery(
        $conn,
        "SELECT rg, cpf, endereco, bairro, cidade, estado, cep, matricula
         FROM bdcorp.tbfuncionario
         WHERE idtbfuncionario = :id
         LIMIT 1",
        [':id' => $idtbfuncionario]
    );
}

$rg       = $row2['rg'] ?? '';
$cpf      = $row2['cpf'] ?? $cpf;
$endereco = isset($row2['endereco']) ? mb_convert_encoding($row2['endereco'], 'UTF-8', 'ISO-8859-1') : '';
$bairro   = isset($row2['bairro'])   ? mb_convert_encoding($row2['bairro'],   'UTF-8', 'ISO-8859-1') : '';
$cidade   = isset($row2['cidade'])   ? mb_convert_encoding($row2['cidade'],   'UTF-8', 'ISO-8859-1') : '';
$estado   = $row2['estado'] ?? '';
$cep      = $row2['cep'] ?? '';
$matricula = $row2['matricula'] ?? $matricula;

// ---------------------------------------------------------------
// 11) Dados do veículo
// ---------------------------------------------------------------
$row3 = dbQuery(
    $conn,
    "SELECT renavam, chassi FROM bdautofrota.tbveiculo WHERE placa = :placa LIMIT 1",
    [':placa' => $placa]
);
$chassi  = $row3['chassi'] ?? '';
$renavam = $row3['renavam'] ?? '';

// ---------------------------------------------------------------
// 12) CNH
// ---------------------------------------------------------------
$row4 = dbQuery(
    $conn,
    "SELECT numcnh FROM bdautofrota.tbcnh WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$cnh = $row4['numcnh'] ?? '';

// ---------------------------------------------------------------
// 13) PDF
// ---------------------------------------------------------------
class PDF extends FPDF
{
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->Image('../../src/images/logoffa.png', 10, 6, 20);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(215);
$pdf->Ln(0.1);
$pdf->Cell(22);
$pdf->Cell(160, 20, 'RECIBO DE ADIANTAMENTO SALARIAL', 1, 1, 'C', 'true');
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(5);
$pdf->MultiCell(177, 5, utf8_decode("Nome do Empregador: FFA INFRAESTRUTURA E SERVICOS LTDA\nCNPJ n.º $cnpj\n"), 1, 1);

$pdf->Ln(2);
$pdf->Cell(5);
$pdf->MultiCell(177, 5, utf8_decode("Nome do Empregado: $nome\nCPF: $cpf\n"), 1, 1);

$pdf->Ln(2);
$pdf->Cell(5);
$pdf->MultiCell(177, 5, utf8_decode(
    "Adiantamento Salarial para pagamento de MULTA DO VEÍCULO $placa\n\n"
    . "Auto de infração: $autoinfra\n"
    . "Valor da multa: R$ $valor1\n"
    . "Valor Taxa Administração Locadora: R$ $taxaadm1\n\n"
    . "Valor desconto: $valdesconto1\n"
    . "Total: R$ $valortotal\n"
    . "Quantidade de Parcelas: $numparcelas\n"
    . "Valor das Parcelas: R$ $valorparcelas\n\n"
    . "Declaro, para os devidos fins, que recebi da empresa, a título de Adiantamento Salarial para pagamento de multa, a importância de R$ $valortotal, em espécie.\n"
    . "Em conformidade com o disposto no artigo 462, caput, da Consolidação das Leis do Trabalho (CLT), estou ciente de que o referido valor será integralmente descontado da minha remuneração mensal, por meio de $numparcelas parcelas de R$ $valorparcelas, a serem abatidas diretamente na folha de pagamento, até a quitação total do valor antecipado..\n\n"
    . "$cidadeass, $dia de $mesd de $ano. \n\n\n\n\n"
    . "______________________________________________________\n     Assinatura do Empregado\n\n\n\n\n\n"
), 1, 1);

// ---------------------------------------------------------------
// Segunda página — Nota de Débito Unidas
// ---------------------------------------------------------------
$pdf->AddPage();

$pdf->Ln(10);
$pdf->Cell(10);

$pdf->Image('./logo_unidasrac.PNG', 175, 10, 30, 0, 'PNG');

$pdf->Ln(10);

$pdf->SetFont('Arial', 'B', 14);
$pdf->SetFillColor(255);

$pdf->Cell(15);
$pdf->Cell(0, 15, utf8_decode('UNIDAS LOCADORA S.A.'), 0, 1, 'L', 'false');
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);

$pdf->Cell(15);
$pdf->MultiCell(0, 6, utf8_decode("Filial: AV RAJA GABAGLIA - 1781\n    30380-045 - BELO HORIZONTE - MG \n Telefone da Loje: 0800 771 5158"), 0, 'L');

$pdf->Ln(-18);
$pdf->Cell(100);
$pdf->MultiCell(0, 5, utf8_decode("Inscr. CNPJ.:  45.736.131/0001-70\nInscrição Estadual: "), 0, 'J');

$pdf->SetFont('Arial', 'B', 14);
$pdf->Ln(10);
$pdf->Cell(120);
$pdf->MultiCell(0, 5, utf8_decode("Nota de Débito Nº"), 0, 'J');

$pdf->SetFont('Arial', 'B', 13);
$pdf->Ln(0);
$pdf->Cell(120);
$pdf->MultiCell(0, 5, utf8_decode("2633785 MAT"), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\nCuritiba, _____de ___________ de_____"), 0, 'C');

$pdf->Ln(5);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\n_______________________________________________________________\nAssinatura do Condutor\n(Assinatura Idêntica a da CNH)"), 0, 'C');

$pdf->Output();
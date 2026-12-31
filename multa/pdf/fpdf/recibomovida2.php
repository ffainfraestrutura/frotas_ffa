<?php
require '../181/fpdf.php';
require('../../../control/conecta.php');
header("Content-type: text/html; charset=utf-8");
ini_set('display_errors', '0');
ini_set('display_startup_errors', '0');
error_reporting(E_ALL);
ini_set('memory_limit', '256M');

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

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

$row = dbQuery($conn, "SELECT * FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1", [':id' => $id]);
if (!$row) die('Trâmite não encontrado');

$nome      = $row['nome'] ?? '';
$cpf       = $row['cpf'] ?? '';
$matricula = $row['matricula'] ?? '';
$placa     = $row['placa'] ?? '';
$autoinfra = $row['autoinfra'] ?? '';
$locadora  = $row['locadora'] ?? '';
$idmulta   = $row['idmulta'] ?? '';

if ($idmulta != '') {
    $row1 = dbQuery($conn, "SELECT * FROM bdfrota.tbmulta WHERE idtbmulta = :id LIMIT 1", [':id' => $idmulta]);
} else {
    $row1 = dbQuery(
        $conn,
        "SELECT * FROM bdfrota.tbmulta WHERE placa = :placa AND autoinfracao = :autoinfra LIMIT 1",
        [':placa' => $placa, ':autoinfra' => $autoinfra]
    );
}

$valor1        = $row1['valor'] ?? 0;
$valdesconto1  = $row1['valdesconto'] ?? 0;
$taxaadm1      = $row1['taxaadm'] ?? 0;
$valortotal    = $row1['valtotal'] ?? 0;
$filial        = $row1['filial'] ?? '';
$dataInfra     = $row1['datainfracao'] ?? '';
$descricao     = isset($row1['descricaoinfra']) ? mb_convert_encoding($row1['descricaoinfra'], 'UTF-8', 'ISO-8859-1') : '';
$enderecoinfra = isset($row1['endereco'])       ? mb_convert_encoding($row1['endereco'],       'UTF-8', 'ISO-8859-1') : '';
$valorparcelas = $row1['valparcelas'] ?? 0;
$numparcelas   = $row1['numparcelas'] ?? 0;

$dataInfraf = '';
if (!empty($dataInfra)) {
    $d1 = explode(' ', $dataInfra);
    $d2 = explode('-', $d1[0] ?? '');
    if (count($d2) === 3) {
        $dataInfraf = "{$d2[2]}/{$d2[1]}/{$d2[0]}" . (isset($d1[1]) ? " {$d1[1]}" : '');
    }
}

if ($locadora == '') {
    $row2 = dbQuery($conn, "SELECT idlocador FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1", [':placa' => $placa]);
    $locadora = $row2['idlocador'] ?? '';
}

$row2 = dbQuery($conn, "
    SELECT fi.CNPJ, fi.estado
    FROM bdcorp.tbfuncionario f
    JOIN bdcorp.tbfilial fi ON fi.estado = f.uf_trabalho
    WHERE f.matricula = :matricula
    LIMIT 1
", [':matricula' => $matricula]);
$cnpj         = $row2['CNPJ'] ?? '';
$estadofilial = $row2['estado'] ?? '';

if ($filial == '') {
    $row3 = dbQuery($conn, "SELECT unidade FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1", [':placa' => $placa]);
    $estadofilial = $row3['unidade'] ?? '';
}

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

if ($taxaadm1 == '' || $taxaadm1 == '0') {
    if (in_array($locadora, ['2', '9', '16', '17', '19'], true)) $taxaadm1 = round(0.15 * (float) $valor1, 2);
    elseif (in_array($locadora, ['3', '4', '14', '15'], true)) $taxaadm1 = '25.00';
    elseif (in_array($locadora, ['6', '8'], true)) $taxaadm1 = round(0.2 * (float) $valor1, 2);
}

$valortotal = ((float) $valor1 + (float) $taxaadm1) - (float) $valdesconto1;
if ($taxaadm1 == '') $taxaadm1 = '0.00';

$valor1        = str_replace('.', ',', (string) $valor1);
$valortotal    = str_replace('.', ',', (string) $valortotal);
$valdesconto1  = str_replace('.', ',', (string) $valdesconto1);
$valorparcelas = str_replace('.', ',', (string) $valorparcelas);
$taxaadm1      = str_replace('.', ',', (string) $taxaadm1);

$preco    = explode(',', $valortotal);
$centavos = $preco[1] ?? '';
if (strlen($centavos) == 1) $valortotal .= '0';
if (strpos($taxaadm1, ',') === false) $taxaadm1 .= ',00';
if (strpos($valortotal, ',') === false) $valortotal .= ',00';
if (strpos($valorparcelas, ',') === false) $valorparcelas .= ',00';

$hoje  = date('Y-m-d');
$datah = explode('-', $hoje);
$ano   = $datah[0];
$mes   = (int) $datah[1];
$dia   = $datah[2] ?? '';

$meses = [
    1 => 'janeiro', 2 => 'fevereiro', 3 => 'março',    4 => 'abril',
    5 => 'maio',    6 => 'junho',     7 => 'julho',    8 => 'agosto',
    9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
];
$mesd = $meses[$mes] ?? '';

$row2 = dbQuery(
    $conn,
    "SELECT rg, cpf, endereco, bairro, cidade, estado, cep, matricula
     FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$rg       = $row2['rg'] ?? '';
$cpf      = $row2['cpf'] ?? $cpf;
$endereco = isset($row2['endereco']) ? mb_convert_encoding($row2['endereco'], 'UTF-8', 'ISO-8859-1') : '';
$bairro   = isset($row2['bairro'])   ? mb_convert_encoding($row2['bairro'],   'UTF-8', 'ISO-8859-1') : '';
$cidade   = isset($row2['cidade'])   ? mb_convert_encoding($row2['cidade'],   'UTF-8', 'ISO-8859-1') : '';
$estado   = $row2['estado'] ?? '';
$cep      = $row2['cep'] ?? '';

$row3 = dbQuery(
    $conn,
    "SELECT renavam, chassi FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1",
    [':placa' => $placa]
);
$chassi  = $row3['chassi'] ?? '';
$renavam = $row3['renavam'] ?? '';

$row4 = dbQuery(
    $conn,
    "SELECT numcnh, documento FROM bdfrota.tbcnh WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$cnh = $row4['numcnh'] ?? '';
$documento = $row4['documento'] ?? $rg;

class PDF extends FPDF
{
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$caminho = '../../../src/images/logo.png';
if (!file_exists($caminho)) die("Imagem não encontrada: " . realpath(dirname($caminho)));

$pdf->Image($caminho, 10, 6, 20);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(215);
$pdf->Ln(0.1);
$pdf->Cell(22);
$pdf->Cell(160, 20, 'RECIBO DE ADIANTAMENTO SALARIAL', 1, 1, 'C', 'true');
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(5);
$pdf->MultiCell(177, 5, utf8_decode("Nome do Empregador: FFA INFRAESTRUTURA E SERVIÇOS LTDA\nCNPJ n.º $cnpj\n"), 1, 1);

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
    . "Valor desconto: $valdesconto1\nTotal: R$ $valortotal\n"
    . "Quantidade de Parcelas: $numparcelas\nValor das Parcelas: R$ $valorparcelas\n\n"
    . "Declaro, para os devidos fins, que recebi da empresa, a título de Adiantamento Salarial para pagamento de multa, a importância de R$ $valortotal, em espécie.\n"
    . "Em conformidade com o disposto no artigo 462, caput, da Consolidação das Leis do Trabalho (CLT), estou ciente de que o referido valor será integralmente descontado da minha remuneração mensal, por meio de $numparcelas parcelas de R$ $valorparcelas, a serem abatidas diretamente na folha de pagamento, até a quitação total do valor antecipado..\n\n"
    . "$cidadeass, $dia de $mesd de $ano. \n\n\n\n\n"
    . "______________________________________________________\n     Assinatura do Empregado\n\n\n\n\n\n"
), 1, 1);

$pdf->AddPage();

$pdf->Image('../../../src/images/logo-movida.png', 10, 6, 30);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(255);
$pdf->Ln(10);
$pdf->Cell(10);
$pdf->Cell(0, 10, utf8_decode('TERMO DE DECLARAÇÃO DE RESPONSABILIDADE POR INFRAÇÃO DE TRÂNSITO E OUTRAS'), 0, 1, 'C', 'false');
$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10.5);
$pdf->Cell(10);
$pdf->MultiCell(0, 6, utf8_decode(
    "\nPelo presente instrumento, eu $nome, portador(a) da Carteira Nacional de Habilitação (CNH) nº $cnh, "
    . "da Cédula de Identidade RG n° $documento e inscrito(a) no CPF/MF sob o n° $cpf, residente e domiciliado na $endereco, "
    . "$bairro - $cidade - $estado - CEP $cep, DECLARO, para os devidos fins de direito, ser o condutor do veículo "
    . "de placa $placa - renavam $renavam - chassi $chassi, e único responsável pela infração de trânsito abaixo:\n\n"
    . "AUTO INFRAÇÃO: $autoinfra   -    DATA HORA $dataInfraf \n"
    . "DESCRIÇÃO: $descricao \n"
    . "ENDEREÇO INFRAÇÃO: $enderecoinfra - $cidadeinfra \n\n"
    . "bem como nomeio e constituo como minha bastante procuradora a empresa Movida Locacao de Veiculos S.A., "
    . "Sociedade Anonima Fechada, inscrita no CNPJ sob o nº 07976147002295, com sede na Av Bias Fortes, 704, Lourdes, "
    . "Município de Belo Horizonte, Estado de Minas Gerais, CEP: 30170-011, legítima proprietária do veículo acima "
    . "descrito, para que em meu nome assine o \"Termo de Apresentação do Condutor Infrator\", relativo à multa acima "
    . "descrita nos termos do artigo 257, parágrafo 7° do Código de Trânsito Brasileiro e a resolução do Contran n° 149, "
    . "de 19 de setembro de 2013.\n\n"
    . "DECLARO, ainda, ciência quanto aos termos do artigo 257, parágrafo 8° do Código de Trânsito Brasileiro, que prevê "
    . "que em caso de não identificação do condutor infrator e, em sendo o veículo de propriedade de pessoa jurídica, "
    . "será lavrada nova multa, cujo valor será o da multa originária multiplicada pelo número de infrações iguais, "
    . "cometidas no período subsequente de 12 (doze) meses, bem como ser responsável pelas referidas multas até a "
    . "formalização de minha indicação como condutor infrator junto ao órgão de trânsito\nresponsável. \n\n "
    . "$cidadeass, $dia de $mesd de $ano.\n\n\n\n\n\n"
    . "____________________________________________________________\n$nome \n\n\n"
), 0, 'J');

$pdf->Output();
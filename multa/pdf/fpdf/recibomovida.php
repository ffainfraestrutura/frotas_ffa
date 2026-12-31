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

class PDF extends FPDF
{
    function Header()
    {
        $this->Image('../../../src/images/logo-movida.png', 10, 6, 30, 0);
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(255);
        $this->Ln(10);
        $this->Cell(10);
        $this->Cell(0, 10, utf8_decode('TERMO DE DECLARAÇÃO DE RESPONSABILIDADE POR INFRAÇÃO DE TRÂNSITO E OUTRAS'), 0, 1, 'C', 'false');
        $this->Ln(2);
    }
}

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;
if (empty($id)) die('ID não informado');

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

$row = dbQuery($conn, "SELECT * FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1", [':id' => $id]);
if (!$row) die('Registro não encontrado');

$nome         = $row['nome'] ?? '';
$cpf          = $row['cpf'] ?? '';
$placa        = $row['placa'] ?? '';
$autoinfra    = $row['autoinfra'] ?? '';
$valor        = $row['valor'] ?? 0;
$idmovida     = $row['idmovida'] ?? '';
$autoinfracao = $row['autoinfra'] ?? '';
$idmulta      = $row['idmulta'] ?? '';

$valorlocador = '15.62';
$valortotal   = (float) $valor + (float) $valorlocador;

$valor      = str_replace('.', ',', (string) $valor);
$valortotal = str_replace('.', ',', (string) $valortotal);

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
     FROM bdcorp.tbfuncionario WHERE nome = :nome LIMIT 1",
    [':nome' => $nome]
);

$rg       = $row2['rg'] ?? '';
$cpf      = $row2['cpf'] ?? $cpf;
$endereco = isset($row2['endereco']) ? mb_convert_encoding($row2['endereco'], 'UTF-8', 'ISO-8859-1') : '';
$bairro   = isset($row2['bairro'])   ? mb_convert_encoding($row2['bairro'],   'UTF-8', 'ISO-8859-1') : '';
$cidade   = isset($row2['cidade'])   ? mb_convert_encoding($row2['cidade'],   'UTF-8', 'ISO-8859-1') : '';
$estado   = $row2['estado'] ?? '';
$cep      = $row2['cep'] ?? '';
$matricula = $row2['matricula'] ?? '';

// Correções pontuais do original
if ($nome == 'WALLACE GONCALVES DE OLIVEIRA') $rg = '0203954557';
if ($nome == 'MAXIMIANO BARBOSA DE JESUS NETO') $rg = '122126055';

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

if ($idmovida != '') {
    $row5 = dbQuery(
        $conn,
        "SELECT dataInfra AS data_infra, descricao AS descricao, endereco AS endereco, cidade AS cidade, filial AS filial
         FROM bdfrota.tbmovidamultas WHERE idmovida = :idmovida LIMIT 1",
        [':idmovida' => $idmovida]
    );
} else {
    if ($idmulta == '') {
        $row5 = dbQuery(
            $conn,
            "SELECT datainfracao AS data_infra, descricaoinfra AS descricao, endereco AS endereco, municipio AS cidade, filial AS filial
             FROM bdfrota.tbmulta WHERE placa = :placa AND autoinfracao = :autoinfra LIMIT 1",
            [':placa' => $placa, ':autoinfra' => $autoinfracao]
        );
    } else {
        $row5 = dbQuery(
            $conn,
            "SELECT datainfracao AS data_infra, descricaoinfra AS descricao, endereco AS endereco, municipio AS cidade, filial AS filial
             FROM bdfrota.tbmulta WHERE idtbmulta = :id LIMIT 1",
            [':id' => $idmulta]
        );
    }
}

$dataInfra     = $row5['data_infra'] ?? '';
$descricao     = isset($row5['descricao']) ? mb_convert_encoding($row5['descricao'], 'UTF-8', 'ISO-8859-1') : '';
$enderecoinfra = isset($row5['endereco'])  ? mb_convert_encoding($row5['endereco'],  'UTF-8', 'ISO-8859-1') : '';
$cidadeinfra   = isset($row5['cidade'])    ? mb_convert_encoding($row5['cidade'],    'UTF-8', 'ISO-8859-1') : '';
$filial        = $row5['filial'] ?? '';

$row2 = dbQuery(
    $conn,
    "SELECT cnpj, Estado FROM bdcorp.tbfilial WHERE descricao = :nome LIMIT 1",
    [':nome' => $filial]
);
$cnpj         = $row2['cnpj'] ?? '';
$estadofilial = $row2['Estado'] ?? '';

if ($filial == '') {
    $row3 = dbQuery(
        $conn,
        "SELECT unidade FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1",
        [':placa' => $placa]
    );
    $estadofilial = $row3['unidade'] ?? '';
}

if ($estadofilial == 'SP')      $cidadeass = 'São Paulo';
elseif ($estadofilial == 'RJ')  $cidadeass = 'Rio de Janeiro';
elseif ($estadofilial == 'PR')  $cidadeass = 'Curitiba';
else                            $cidadeass = 'São Paulo';

$dataInfraf = 'Data não informada';
if (!empty($dataInfra)) {
    $d1 = explode(' ', $dataInfra);
    $d2 = explode('-', $d1[0] ?? '');
    if (count($d2) === 3) {
        $dataInfraf = "{$d2[2]}/{$d2[1]}/{$d2[0]}" . (isset($d1[1]) ? " {$d1[1]}" : '');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 10.5);

$pdf->Cell(10);

$texto = "\nPelo presente instrumento, eu $nome, portador(a) da Carteira Nacional de Habilitação (CNH) nº $cnh, da Cédula de Identidade RG n° $documento e inscrito(a) no CPF/MF sob o n° $cpf, residente e domiciliado na $endereco, $bairro - $cidade - $estado - CEP $cep, DECLARO, para os devidos fins de direito, ser o condutor do veículo de placa $placa - renavam $renavam - chassi $chassi, e único responsável pela infração de trânsito abaixo:\n\nAUTO INFRAÇÃO: $autoinfra   -    DATA HORA $dataInfraf \nDESCRIÇÃO: $descricao \nENDEREÇO INFRAÇÃO: $enderecoinfra - $cidadeinfra \n\nbem como nomeio e constituo como minha bastante procuradora a empresa Movida Locacao de Veiculos S.A., Sociedade Anonima Fechada, inscrita no CNPJ sob o nº 07976147002295, com sede na Av Bias Fortes, 704, Lourdes, Município de Belo Horizonte, Estado de Minas Gerais, CEP: 30170-011, legítima proprietária do veículo acima descrito, para que em meu nome assine o \"Termo de Apresentação do Condutor Infrator\", relativo à multa acima descrita nos termos do artigo 257, parágrafo 7° do Código de Trânsito Brasileiro e a resolução do Contran n° 149, de 19 de setembro de 2009.\n\nDECLARO, ainda, ciência quanto aos termos do artigo 257, parágrafo 8° do Código de Trânsito Brasileiro, que prevê que em caso de não identificação do condutor infrator e, em sendo o veículo de propriedade de pessoa jurídica, será lavrada nova multa, cujo valor será o da multa originária multiplicada pelo número de infrações iguais, cometidas no período subsequente de 12 (doze) meses, bem como ser responsável pelas referidas multas até a formalização de minha indicação como condutor infrator junto ao órgão de trânsito responsável. \n\n $cidadeass, $dia de $mesd de $ano.\n\n\n\n\n\n____________________________________________________________\n$nome \n\n\n";

$pdf->MultiCell(0, 6, utf8_decode($texto), 0, 'J');

$pdf->Output();
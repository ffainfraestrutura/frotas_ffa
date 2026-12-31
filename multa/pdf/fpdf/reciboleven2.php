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

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

$row = dbQuery(
    $conn,
    "SELECT * FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1",
    [':id' => $id]
);
if (!$row) {
    die('Trâmite não encontrado');
}

$nome      = $row['nome'] ?? '';
$cpf       = $row['cpf'] ?? '';
$matricula = $row['matricula'] ?? '';
$placa     = $row['placa'] ?? '';
$autoinfra = $row['autoinfra'] ?? '';
$dtcons    = $row['dtcons'] ?? '';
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
$juros         = $row1['juros'] ?? 0;
$valortotal    = $row1['valtotal'] ?? 0;
$valparcelas   = $row1['valparcelas'] ?? 0;
$filial        = $row1['filial'] ?? '';
$dataInfra     = $row1['datainfracao'] ?? '';
$descricao     = isset($row1['descricaoinfra']) ? mb_convert_encoding($row1['descricaoinfra'], 'UTF-8', 'ISO-8859-1') : '';
$enderecoinfra = isset($row1['endereco'])       ? mb_convert_encoding($row1['endereco'],       'UTF-8', 'ISO-8859-1') : '';
$codmulta      = $row1['codigom'] ?? '';
$orgaoautuador = isset($row1['orgao']) ? mb_convert_encoding($row1['orgao'], 'UTF-8', 'ISO-8859-1') : '';
$valorparcelas = $row1['valparcelas'] ?? 0;
$numparcelas   = $row1['numparcelas'] ?? 0;

$valorparcelas = str_replace('.', ',', (string) $valorparcelas);
if (strpos($valorparcelas, ',') === false) {
    $valorparcelas .= ',00';
}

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
    JOIN bdcorp.tbfilial fi ON fi.idtbfilial = f.codfilial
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
    if (in_array($locadora, ['2', '9', '16', '17', '19'], true)) {
        $taxaadm1 = round(0.15 * (float) $valor1, 2);
    } elseif (in_array($locadora, ['3', '4', '14', '15'], true)) {
        $taxaadm1 = '25.00';
    } elseif (in_array($locadora, ['6', '8'], true)) {
        $taxaadm1 = round(0.2 * (float) $valor1, 2);
    }
}

$valortotal = ((float) $valor1 + (float) $taxaadm1) - (float) $valdesconto1;

if ($taxaadm1 == '') $taxaadm1 = '0.00';

$valor1       = str_replace('.', ',', (string) $valor1);
$valortotal   = str_replace('.', ',', (string) $valortotal);
$valdesconto1 = str_replace('.', ',', (string) $valdesconto1);
$taxaadm1     = str_replace('.', ',', (string) $taxaadm1);

$preco    = explode(',', $valortotal);
$centavos = $preco[1] ?? '';
if (strlen($centavos) == 1) $valortotal .= '0';
if (strpos($taxaadm1, ',') === false) $taxaadm1 .= ',00';
if (strpos($valortotal, ',') === false) $valortotal .= ',00';

$hoje  = date('Y-m-d');
$datah = explode('-', $hoje);
$ano   = $datah[0];
$mes   = (int) $datah[1];
$dia   = $datah[2] ?? '';
$hojef = "$dia/{$datah[1]}/$ano";

$meses = [
    1 => 'janeiro', 2 => 'fevereiro', 3 => 'março',    4 => 'abril',
    5 => 'maio',    6 => 'junho',     7 => 'julho',    8 => 'agosto',
    9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
];
$mesd = $meses[$mes] ?? '';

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
         FROM bdcorp.tbfuncionario WHERE idtbfuncionario = :id LIMIT 1",
        [':id' => $idtbfuncionario]
    );
}

$rg       = $row2['rg'] ?? '';
$orgaorg  = $row2['orgaorg'] ?? '';
$cpf      = $row2['cpf'] ?? $cpf;
$endereco = isset($row2['endereco']) ? mb_convert_encoding($row2['endereco'], 'UTF-8', 'ISO-8859-1') : '';
$bairro   = isset($row2['bairro'])   ? mb_convert_encoding($row2['bairro'],   'UTF-8', 'ISO-8859-1') : '';
$cidade   = isset($row2['cidade'])   ? mb_convert_encoding($row2['cidade'],   'UTF-8', 'ISO-8859-1') : '';
$estado   = $row2['estado'] ?? '';
$cep      = $row2['cep'] ?? '';
$matricula = $row2['matricula'] ?? $matricula;

$row3 = dbQuery(
    $conn,
    "SELECT renavam, chassi, modelo FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1",
    [':placa' => $placa]
);
$chassi  = $row3['chassi'] ?? '';
$renavam = $row3['renavam'] ?? '';
$modelo  = $row3['modelo'] ?? '';

$row4 = dbQuery(
    $conn,
    "SELECT numcnh FROM bdfrota.tbcnh WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$cnh = $row4['numcnh'] ?? '';

$row5 = dbQuery(
    $conn,
    "SELECT modelo FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic = :id LIMIT 1",
    [':id' => $modelo]
);
$modelof = $row5['modelo'] ?? '';

$row6 = dbQuery(
    $conn,
    "SELECT tel_corp FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$telefone = $row6['tel_corp'] ?? '';
$ddd      = substr($telefone, 0, 2);
$telefone = substr($telefone, 2);

class PDF extends FPDF
{
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->Image('../../src/images/logo-leven.png', 10, 6, 20);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(215);
$pdf->Ln(0.1);
$pdf->Cell(22);
$pdf->Cell(160, 20, 'RECIBO DE ADIANTAMENTO SALARIAL', 1, 1, 'C', 'true');

$pdf->SetFont('Arial', '', 10);
$pdf->SetFillColor(255);
$pdf->Ln(2);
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
    . "Valor desconto: $valdesconto1\nTotal: R$ $valortotal\n\n"
    . "Declaro, para todos os efeitos, ter recebido a título de \"Adiantamento Salarial para pagamento de multa\", "
    . "a importância de R$ $valortotal em espécie, e  em consonância com o disposto no art. 462, caput, da CLT, "
    . "tenho a  plena ciência de que o respectivo valor será descontado, pelo  empregador, quando do pagamento da "
    . "minha remuneração mensal relativa à folha de pagamento.\n\n"
    . "$cidadeass, $dia de $mesd de $ano.\n\n\n\n\n\n"
    . "                              ______________________________________________________\n"
    . "                                                                   Assinatura do Empregado \n\n\n"
), 1, 1);

$pdf->AddPage();

$pdf->Image('../../../src/logo/logo-leven.png', 80, 5, 45, 15);
$pdf->SetFont('Arial', 'B', 11);
$pdf->SetFillColor(255);
$pdf->Ln(10);
$pdf->Cell(35);
$pdf->MultiCell(0, 14.8, utf8_decode('FORMULÁRIO DE IDENTIFICAÇÃO DO CONDUTOR INFRATOR'), 0, 1, 'c', 'false');

$pdf->SetFont('Times', '', 12);

$pdf->Ln(6);
$pdf->Cell(10);
$pdf->Cell(20, 6, utf8_decode("PLACA: "), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(30, 6, utf8_decode("$placa"), 1, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(60, 6, utf8_decode("VEÍCULO (MODELO):"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(69, 6, utf8_decode("$modelof"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(50, 6, utf8_decode("AUTO DE INFRAÇÃO: "), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(40, 6, utf8_decode("$autoinfra"), 1, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(60, 6, utf8_decode("CÓDIGO DA INFRAÇÃO: "), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(0, 6, utf8_decode("$codmulta"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(120, 6, utf8_decode("DATA EM QUE ESTAVA CONDUZINDO O VEÍCULO:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(0, 6, utf8_decode("$dataInfraf"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(68, 6, utf8_decode("NOME (CONDUTORINFRATOR): "), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(112, 6, utf8_decode("$nome"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(40, 6, utf8_decode("NÚMERO DA CNH:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(40, 6, utf8_decode("$cnh"), 1, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(20, 6, utf8_decode("CPF:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(80, 6, utf8_decode("$cpf"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(60, 6, utf8_decode("Nº DE IDENTIDADE (RG):"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(40, 6, utf8_decode("$rg"), 1, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(20, 6, utf8_decode("UF: "), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(0, 6, utf8_decode("$orgaorg"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(60, 6, utf8_decode("ENDEREÇO ATUALIZADO:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(0, 6, utf8_decode("$endereco"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(25, 6, utf8_decode("BAIRRO:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(50, 6, utf8_decode("$bairro"), 1, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(25, 6, utf8_decode("CIDADE:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(0, 6, utf8_decode("$cidade"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(10, 6, utf8_decode("UF"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(10, 6, utf8_decode("$estado"), 1, 'J', false);
$pdf->Cell(25, 6, utf8_decode("CEP:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(30, 6, utf8_decode("$cep"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(15, 6, utf8_decode("DDD"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(15, 6, utf8_decode("$ddd"), 1, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(30, 6, utf8_decode("TELEFONE"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(50, 6, utf8_decode("$telefone"), 1, 'J', false);

$pdf->Ln(10);
$pdf->Cell(10);
$pdf->MultiCell(0, 6, utf8_decode("Declaramos, sob as penas da lei, a veracidade das informações neste FICI e dos documentos que o acompanham."), 0, 'J', false);

$pdf->Ln(8);
$pdf->Cell(110);
$pdf->Cell(40, 6, utf8_decode("DATA:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(40, 6, utf8_decode("$hojef"), 1, 'J', false);

$pdf->Ln(12);
$pdf->Cell(10);
$pdf->MultiCell(70, 6, utf8_decode("________________________________\nAssinatura do Condutor/Infrator"), 0, 'J', false);
$pdf->Ln(-12);
$pdf->Cell(90);
$pdf->MultiCell(90, 6, utf8_decode("__________________________________\nAssinatura do Proprietário do Veículo"), 0, 'J', false);

$pdf->SetFont('Times', '', 9);
$pdf->Ln(8);
$pdf->Cell(5);
$pdf->MultiCell(0, 6, utf8_decode("Observações\n1. A indicação do condutor infrator somente será acatada e produzirá seus efeitos legais se este Formulário de Indicação de Condutor Infrator - FICI estiver corretamente preenchido, sem rasuras, com assinaturas originais do condutor e do proprietário do veículo e acompanhados dos documentos citados no irem abaixo.\n2. O FICI deverá estar acompanhado de cópia repográfica legível do documento de habilitação do infrator e documento de identificação do proprietário do veículo ou de seu representante legal, que, neste caso, deverá juntar o documento que comprove a representação (procuração).\n3. Se o proprietário for pessoa jurídica, apresentação dos atos constitutivos da empresa e identificação do responsável pela mesma.\n4. O proprietário poderá responder civil, penal e administrativamente pela veracidade das informações constantes no FICI.\n5. Caso o proprietário do veículo não informe o nome do condutor responsável pela infração, a pontuação será lançada em seu prontuário.\n6. As assinaturas do condutor/infrator e do proprietário do veículo deverão ser idênticas com as do último formulário do RENACH, de emissão das respectivas CNHs e serão conferidas pelo Detran/GO.\n7. Quando o proprietário do veículo não for habilitado, sua assinatura deverá ser conferida com os documentos do processo de registro do veículo.\n8. Em caso de Procuração, seguir as orientações descritas no site www.detran.go.gov.br no lik: Serviços com Procuração.\n9. A não identificação do condutor infrator acarretará as consequências constantes pár. 7º e 8º do Art. 257, do Código de Trânsito Brasileiro.\n10. Endereço para entrega do Formulário de Indicação de Condutor Infrator - FICI: Departamento Estadual de Trânsito de Goiás - Av. Atílio Correia Lima, s/n, Cidade Jardi, Goiânia - GO, CEP: 74425-091."), 0, 'J', false);

$pdf->Output();
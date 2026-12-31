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
        $this->Image('../../src/images/logo-leven.png', 80, 5, 45, 15);
        $this->SetFont('Arial', 'B', 11);
        $this->SetFillColor(255);
        $this->Ln(10);
        $this->Cell(35);
        $this->MultiCell(0, 14.8, utf8_decode('FORMULÁRIO DE IDENTIFICAÇÃO DO CONDUTOR INFRATOR'), 0, 1, 'c', 'false');
    }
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

$matricula = $row['matricula'] ?? '';
$placa     = $row['placa'] ?? '';
$autoinfra = $row['autoinfra'] ?? '';
$datainfra = $row['dtinfra'] ?? '';

$datainfraf = '';
if (!empty($datainfra)) {
    $datainfra1 = explode(" ", $datainfra);
    $datainfra2 = explode("-", $datainfra1[0] ?? '');
    if (count($datainfra2) === 3) {
        $datainfraf = "{$datainfra2[2]}/{$datainfra2[1]}/{$datainfra2[0]}"
            . (isset($datainfra1[1]) ? " {$datainfra1[1]}" : '');
    }
}

$hoje  = date('Y-m-d');
$datah = explode("-", $hoje);
$ano   = $datah[0];
$mes   = $datah[1];
$dia   = $datah[2] ?? '';
$hojef = "$dia/$mes/$ano";

$meses = [
    1 => 'janeiro', 2 => 'fevereiro', 3 => 'março',    4 => 'abril',
    5 => 'maio',    6 => 'junho',     7 => 'julho',    8 => 'agosto',
    9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
];
$mesd = $meses[(int) $mes] ?? '';

$row2 = dbQuery(
    $conn,
    "SELECT nome, rg, cpf, endereco, bairro, cidade, estado, cep
     FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$nome     = $row2['nome'] ?? '';
$rg       = $row2['rg'] ?? '';
$cpf      = $row2['cpf'] ?? '';
$endereco = isset($row2['endereco']) ? mb_convert_encoding($row2['endereco'], 'UTF-8', 'ISO-8859-1') : '';
$bairro   = isset($row2['bairro'])   ? mb_convert_encoding($row2['bairro'],   'UTF-8', 'ISO-8859-1') : '';
$cidade   = isset($row2['cidade'])   ? mb_convert_encoding($row2['cidade'],   'UTF-8', 'ISO-8859-1') : '';
$estado   = $row2['estado'] ?? '';
$cep      = $row2['cep'] ?? '';

$row4 = dbQuery(
    $conn,
    "SELECT numcnh FROM bdfrota.tbcnh WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$numcnh = $row4['numcnh'] ?? '';

$row5 = dbQuery(
    $conn,
    "SELECT modelo FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1",
    [':placa' => $placa]
);
$modelo = $row5['modelo'] ?? '';

$row6 = dbQuery(
    $conn,
    "SELECT modelo FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic = :id LIMIT 1",
    [':id' => $modelo]
);
$modelof = $row6['modelo'] ?? '';

$row7 = dbQuery(
    $conn,
    "SELECT codigom FROM bdfrota.tbmulta WHERE placa = :placa AND autoinfracao = :autoinfra LIMIT 1",
    [':placa' => $placa, ':autoinfra' => $autoinfra]
);
$codmulta = $row7['codigom'] ?? '';

// Observação: $ddd/$telefone/$orgaorg não são preenchidos no original;
// o PDF abaixo os usa, então ficam vazios (mantido comportamento).
$orgaorg = '';
$ddd     = '';
$telefone = '';

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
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
$pdf->Cell(0, 6, utf8_decode("$datainfraf"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(68, 6, utf8_decode("NOME (CONDUTORINFRATOR): "), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(112, 6, utf8_decode("$nome"), 1, 'J', false);

$pdf->Ln(8);
$pdf->Cell(10);
$pdf->Cell(40, 6, utf8_decode("NÚMERO DA CNH:"), 0, 'J', false);
$pdf->Cell(0.1);
$pdf->Cell(40, 6, utf8_decode("$numcnh"), 1, 'J', false);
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
$pdf->MultiCell(70, 6, utf8_decode("______________________________\nAssinatura do Condutor/Infrator"), 0, 'J', false);
$pdf->Ln(-12);
$pdf->Cell(90);
$pdf->MultiCell(90, 6, utf8_decode("______________________________\nAssinatura do Proprietário do Veículo"), 0, 'J', false);

$pdf->SetFont('Times', '', 9);
$pdf->Ln(8);
$pdf->Cell(5);
$pdf->MultiCell(0, 6, utf8_decode("Observações\n1. A indicação do condutor infrator somente será acatada e produzirá seus efeitos legais se este Formulário de Indicação de Condutor Infrator - FICI estiver corretamente preenchido, sem rasuras, com assinaturas originais do condutor e do proprietário do veículo e acompanhados dos documentos citados no irem abaixo.\n2. O FICI deverá estar acompanhado de cópia repográfica legível do documento de habilitação do infrator e documento de identificação do proprietário do veículo ou de seu representante legal, que, neste caso, deverá juntar o documento que comprove a representação (procuração).\n3. Se o proprietário for pessoa jurídica, apresentação dos atos constitutivos da empresa e identificação do responsável pela mesma.\n4. O proprietário poderá responder civil, penal e administrativamente pela veracidade das informações constantes no FICI.\n5. Caso o proprietário do veículo não informe o nome do condutor responsável pela infração, a pontuação será lançada em seu prontuário.\n6. As assinaturas do condutor/infrator e do proprietário do veículo deverão ser idênticas com as do último formulário do RENACH, de emissão das respectivas CNHs e serão conferidas pelo Detran/GO.\n7. Quando o proprietário do veículo não for habilitado, sua assinatura deverá ser conferida com os documentos do processo de registro do veículo.\n8. Em caso de Procuração, seguir as orientações descritas no site www.detran.go.gov.br no lik: Serviços com Procuração.\n9. A não identificação do condutor infrator acarretará as consequências constantes pár. 7º e 8º do Art. 257, do Código de Trânsito Brasileiro.\n10. Endereço para entrega do Formulário de Indicação de Condutor Infrator - FICI: Departamento Estadual de Trânsito de Goiás - Av. Atílio Correia Lima, s/n, Cidade Jardi, Goiânia - GO, CEP: 74425-091."), 0, 'J', false);

$pdf->Output();
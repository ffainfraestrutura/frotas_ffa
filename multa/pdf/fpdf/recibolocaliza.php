<?php
require '../181/fpdf.php';
require('../../../control/conecta.php');
ini_set('memory_limit', '256M');

/**
 * Converte UTF-8 para ISO-8859-1, compatível com FPDF tradicional.
 * Substitui a função depreciada utf8_decode() no PHP 8.2+.
 */
function pdfText($texto): string
{
    $texto = (string) $texto;

    $convertido = iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $texto);

    return $convertido !== false ? $convertido : '';
}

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

$row = dbQuery(
    $conn,
    "SELECT * FROM bdfrota.tbmovidatramite
     WHERE idtbmovidatramite = :id
     LIMIT 1",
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
$locadora  = $row['locadora'] ?? '';
$idmulta   = $row['idmulta'] ?? '';

if ($idmulta != '') {
    $row1 = dbQuery(
        $conn,
        "SELECT * FROM bdfrota.tbmulta
         WHERE idtbmulta = :id
         LIMIT 1",
        [':id' => $idmulta]
    );
} else {
    $row1 = dbQuery(
        $conn,
        "SELECT * FROM bdfrota.tbmulta
         WHERE placa = :placa
         AND autoinfracao = :autoinfra
         LIMIT 1",
        [
            ':placa' => $placa,
            ':autoinfra' => $autoinfra
        ]
    );
}

$valor1        = $row1['valor'] ?? 0;
$valdesconto1  = $row1['valdesconto'] ?? 0;
$taxaadm1      = $row1['taxaadm'] ?? 0;
$valortotal    = $row1['valtotal'] ?? 0;
$valparcelas   = $row1['valparcelas'] ?? 0;
$filial        = $row1['filial'] ?? '';
$dataInfra     = $row1['datainfracao'] ?? '';
$codmulta      = $row1['codigom'] ?? '';
$orgaoautuador = $row1['orgao'] ?? '';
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
        $dataInfraf = "{$d2[2]}/{$d2[1]}/{$d2[0]}" .
            (isset($d1[1]) ? " {$d1[1]}" : '');
    }
}

if ($locadora == '') {
    $row2 = dbQuery(
        $conn,
        "SELECT idlocador FROM bdfrota.tbveiculo
         WHERE placa = :placa
         LIMIT 1",
        [':placa' => $placa]
    );

    $locadora = $row2['idlocador'] ?? '';
}

$row2 = dbQuery(
    $conn,
    "SELECT fi.CNPJ, fi.estado
     FROM bdcorp.tbfuncionario f
     JOIN bdcorp.tbfilial fi ON fi.idtbfilial = f.codfilial
     WHERE f.matricula = :matricula
     LIMIT 1",
    [':matricula' => $matricula]
);

$cnpj         = $row2['CNPJ'] ?? '';
$estadofilial = $row2['estado'] ?? '';

if ($filial == '') {
    $row3 = dbQuery(
        $conn,
        "SELECT unidade FROM bdfrota.tbveiculo
         WHERE placa = :placa
         LIMIT 1",
        [':placa' => $placa]
    );

    $estadofilial = $row3['unidade'] ?? '';
}

if ($estadofilial == 'SP') {
    if (empty($cnpj)) {
        $cnpj = '01.307.399/0001-10';
    }

    $cidadeass = 'SÃO PAULO/SP';

} elseif ($estadofilial == 'RJ') {
    if (empty($cnpj)) {
        $cnpj = '01.307.399/0001-10';
    }

    $cidadeass = 'RIO DE JANEIRO/RJ';

} elseif ($estadofilial == 'PR') {
    if (empty($cnpj)) {
        $cnpj = '01.307.399/0001-10';
    }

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

if ($taxaadm1 == '') {
    $taxaadm1 = '0.00';
}

$valor1       = str_replace('.', ',', (string) $valor1);
$valortotal   = str_replace('.', ',', (string) $valortotal);
$valdesconto1 = str_replace('.', ',', (string) $valdesconto1);
$taxaadm1     = str_replace('.', ',', (string) $taxaadm1);

$preco    = explode(',', $valortotal);
$centavos = $preco[1] ?? '';

if (strlen($centavos) == 1) {
    $valortotal .= '0';
}

if (strpos($taxaadm1, ',') === false) {
    $taxaadm1 .= ',00';
}

if (strpos($valortotal, ',') === false) {
    $valortotal .= ',00';
}

$hoje  = date('Y-m-d');
$datah = explode('-', $hoje);

$ano   = $datah[0];
$mes   = (int) $datah[1];
$dia   = $datah[2] ?? '';

$hojef = "$dia/{$datah[1]}/$ano";

$meses = [
    1 => 'janeiro',
    2 => 'fevereiro',
    3 => 'março',
    4 => 'abril',
    5 => 'maio',
    6 => 'junho',
    7 => 'julho',
    8 => 'agosto',
    9 => 'setembro',
    10 => 'outubro',
    11 => 'novembro',
    12 => 'dezembro',
];

$mesd = $meses[$mes] ?? '';

$row2a = dbQuery(
    $conn,
    "SELECT MAX(idtbfuncionario) AS idtbfuncionario
     FROM bdcorp.tbfuncionario
     WHERE nome = :nome
     AND status != 'demitido'",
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

$rg        = $row2['rg'] ?? '';
$orgaorg   = $row2['orgaorg'] ?? '';
$cpf       = $row2['cpf'] ?? $cpf;
$endereco  = $row2['endereco'] ?? '';
$bairro    = $row2['bairro'] ?? '';
$cidade    = $row2['cidade'] ?? '';
$estado    = $row2['estado'] ?? '';
$cep       = $row2['cep'] ?? '';
$matricula = $row2['matricula'] ?? $matricula;

$row3 = dbQuery(
    $conn,
    "SELECT renavam, chassi, modelo
     FROM bdfrota.tbveiculo
     WHERE placa = :placa
     LIMIT 1",
    [':placa' => $placa]
);

$chassi  = $row3['chassi'] ?? '';
$renavam = $row3['renavam'] ?? '';
$modelo  = $row3['modelo'] ?? '';

$row4 = dbQuery(
    $conn,
    "SELECT numcnh, uf, documento
     FROM bdfrota.tbcnh
     WHERE matricula = :matricula
     LIMIT 1",
    [':matricula' => $matricula]
);

$cnh   = $row4['numcnh'] ?? '';
$ufcnh = $row4['uf'] ?? '';
$documento = $row4['documento'] ?? $rg;

$row5 = dbQuery(
    $conn,
    "SELECT modelo
     FROM bdfrota.tbmodeloveic
     WHERE idtbmodeloveic = :id
     LIMIT 1",
    [':id' => $modelo]
);

$modelof = $row5['modelo'] ?? '';

// Original não preenche $ufrg
$ufrg = '';

class PDF extends FPDF
{
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->Image('../../../src/images/logo.png', 10, 6, 20);

$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(215);
$pdf->Ln(0.1);

$pdf->Cell(22);
$pdf->Cell(
    160,
    20,
    pdfText('RECIBO DE ADIANTAMENTO SALARIAL'),
    1,
    1,
    'C',
    'true'
);

$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);
$pdf->Cell(5);

$pdf->MultiCell(
    177,
    5,
    pdfText(
        "Nome do Empregador: FFA INFRAESTRUTURA E SERVICOS LTDA\nCNPJ n.º $cnpj\n"
    ),
    1,
    1
);

$pdf->Ln(2);
$pdf->Cell(5);

$pdf->MultiCell(
    177,
    5,
    pdfText("Nome do Empregado: $nome\nCPF: $cpf\n"),
    1,
    1
);

$pdf->Ln(2);
$pdf->Cell(5);

$pdf->MultiCell(
    177,
    5,
    pdfText(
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
    ),
    1,
    1
);

$pdf->AddPage();

$pdf->Image('../../../src/images/logo-localiza.png', 10, 6, 35);

$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(255);
$pdf->Ln(0);

$pdf->Cell(35);

$pdf->Cell(
    0,
    10,
    pdfText('TERMO DE RESPONSABILIDADE POR INFRAÇÃO DE TRÂNSITO'),
    0,
    1,
    'J',
    'false'
);

$pdf->Ln(2);

$pdf->SetFont('Arial', '', 10);

$pdf->Cell(8);

$pdf->MultiCell(
    30,
    5,
    pdfText("\nContrato nº:\n\nCliente:\n\n\nPlaca/Modelo:\n"),
    0,
    'J'
);

$pdf->Ln(-35);
$pdf->Cell(40);

$pdf->MultiCell(
    0,
    5,
    pdfText(
        "\nRIO0007/21\nFFA INFRAESTRUTURA E SERVICOS LTDA\nRUA TANAGRA, nº42 - OLARIA\nCEP: 21031560 - RIO DE JANEIRO - RJ - BRASIL\n\n$placa/$modelof"
    ),
    0,
    'J'
);

$pdf->Ln(2);
$pdf->Cell(10);

$pdf->MultiCell(
    0,
    5,
    pdfText("__________________________________________________________________________________"),
    0,
    'J'
);

$pdf->Ln(5);
$pdf->Cell(8);

$pdf->MultiCell(
    0,
    6,
    pdfText("INFORMAÇÕES DO CONDUTOR QUE SERÁ INDICADO"),
    0,
    'C'
);

$pdf->Ln(5);
$pdf->Cell(10);

$pdf->MultiCell(
    40,
    6,
    pdfText("Nome do Condutor:"),
    0,
    'J'
);

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(46);

$pdf->MultiCell(90, 6, pdfText("$nome"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', '');
$pdf->Cell(136);

$pdf->MultiCell(20, 6, pdfText("CPF:"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(146);

$pdf->MultiCell(70, 6, pdfText("$cpf"), 0, 'J');

$pdf->Ln(4);
$pdf->SetFont('', '');
$pdf->Cell(10);

$pdf->MultiCell(
    80,
    6,
    pdfText("Nº Registro Carteira Nacional de Habilitação:"),
    0,
    'J'
);

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(88);

$pdf->MultiCell(80, 6, pdfText("$cnh"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', '');
$pdf->Cell(118);

$pdf->MultiCell(80, 6, pdfText("UF(CNH):"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(138);

$pdf->MultiCell(70, 6, pdfText("$ufcnh"), 0, 'J');

$pdf->Ln(4);
$pdf->SetFont('', '');
$pdf->Cell(10);

$pdf->MultiCell(10, 6, pdfText("RG:"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(18);

$pdf->MultiCell(30, 6, pdfText("$documento"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', '');
$pdf->Cell(60);

$pdf->MultiCell(40, 6, pdfText("Órgão Emissor:"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(90);

$pdf->MultiCell(30, 6, pdfText("$orgaorg"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', '');
$pdf->Cell(130);

$pdf->MultiCell(40, 6, pdfText("UF(RG):"), 0, 'J');

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(147);

$pdf->MultiCell(30, 6, pdfText("$ufrg"), 0, 'J');

$pdf->Ln(8);
$pdf->SetFont('', '');
$pdf->Cell(10);

$pdf->MultiCell(
    0,
    6,
    pdfText(
        "O Usuário / condutor identificado acima declara que estava em posse do carro placa $placa
no dia $dataInfraf, momento do cometimento da infração nº AIT $autoinfra, emitida pelo(a) $orgaoautuador."
    ),
    0,
    'C'
);

$pdf->Ln(0);
$pdf->Cell(4);

$pdf->MultiCell(0, 6, pdfText("Data:"), 0, 'C');

$pdf->Ln(-6);
$pdf->SetFont('', 'U');
$pdf->Cell(35);

$pdf->MultiCell(0, 6, pdfText("$hojef"), 0, 'C');

$pdf->Ln(8);
$pdf->SetFont('', '');
$pdf->Cell(10);

$pdf->MultiCell(
    0,
    6,
    pdfText("Assinatura: ____________________________________________________________"),
    0,
    'C'
);

$pdf->Ln(1);
$pdf->Cell(10);

$pdf->MultiCell(
    0,
    6,
    pdfText("(Idêntica à assinatura da CNH)"),
    0,
    'C'
);

$pdf->Ln(4);
$pdf->SetFont('', 'B', 9);
$pdf->Cell(10);

$pdf->MultiCell(
    0,
    6,
    pdfText("Considerando a ciência do Usuário quanto ao Contrato de Aluguel e Gestão de Frota nº xxxxxxx"),
    0,
    'J'
);

$pdf->Ln(0);
$pdf->SetFont('', '', 8.8);
$pdf->Cell(12);

$pdf->MultiCell(
    0,
    6,
    pdfText(
        "firmado entre LOCALIZA FLEET S/A, CNPJ 02.286.479/0001-08, com sede em Belo Horizonte/MG Localiza Gestão de Frotas, e o Cliente (“Contrato”), o Usuário / condutor declara que:\n"
        . "1) Assume a responsabilidade pela infração supracitada cometida na condução do Carro alugado e pela pontuação decorrente desta infração, nos termos do artigo 5º e seus parágrafos, da Resolução 619/16 do CONTRAN, e da cláusula 1.7.1 do Contrato.\n"
        . "2) Autoriza a Localiza Fleet a assinar o termo de apresentação do condutor / infrator das multas de trânsito que envolvam o Carro alugado, nos termos do artigo 257, parágrafos 1º, 3º, 7º e 8º, do Código Brasileiro de Trânsito, e da cláusula 1.7.1 do Contrato.\n"
        . "3) É preposto autorizado pelo Cliente a conduzir os Carros alugados nos termos do Contrato.\n"
        . "4) Não havendo identificação do infrator e sendo o veículo de propriedade de pessoa jurídica, será lavrada nova multa ao proprietário do veículo, mantida a originada pela infração, cujo valor é o da multa multiplicada pelo número de infrações iguais cometidas no período de doze meses.\n"
        . "5) O preposto responsabiliza-se nas esferas cível, administrativa e penal, pela veracidade das informações e dos documentos fornecidos.\n"
        . "6) A identificação do condutor infrator só surtirá efeito se estiver corretamente preenchida, assinada e acompanhada de cópia legível do documento de habilitação, além de documento que comprove a assinatura do condutor infrator, quando esta não constar do referido documento.\n"
    ),
    0,
    'J'
);

$pdf->Image('../../../src/images/rodape-localiza.png', 50, 280, 120);

$pdf->Output();

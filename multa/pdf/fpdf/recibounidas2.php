<?php
require '../181/fpdf.php';
require('../../../control/conecta.php');
header("Content-type: text/html; charset=utf-8");
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('memory_limit', '256M');

$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (empty($id)) {
    die('ID não informado');
}

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

// ---------------------------------------------------------------
// Consulta única com JOINs
// ---------------------------------------------------------------
$sql = "
    SELECT 
        t.nome,
        t.cpf,
        t.matricula,
        t.placa,
        t.autoinfra,
        t.dtcons,
        t.locadora,
        t.idmulta,

        m.valor AS valor1,
        m.valdesconto AS valdesconto1,
        m.taxaadm AS taxaadm1,
        m.juros,
        m.valtotal AS valortotal,
        m.valparcelas,
        m.datainfracao AS dataInfra,
        m.numparcelas,

        v.renavam,
        v.chassi,
        v.idlocador,
        v.unidade AS estadofilial,

        f.idtbfuncionario,
        f.rg,
        f.endereco,
        f.bairro,
        f.cidade,
        f.estado,
        f.cep,
        f.matricula AS matricula_funcionario,
        f.codfilial AS filial,

        c.numcnh AS cnh,

        fi.cnpj,
        fi.Estado AS estado_filial_bd
    FROM bdfrota.tbmovidatramite t
    LEFT JOIN bdfrota.tbmulta m ON 
        (t.idmulta = m.idtbmulta OR (t.idmulta IS NULL AND m.placa = t.placa AND m.autoinfracao = t.autoinfra))
    LEFT JOIN bdfrota.tbveiculo v ON v.placa = t.placa
    LEFT JOIN bdcorp.tbfuncionario f ON f.nome = t.nome
    LEFT JOIN bdfrota.tbcnh c ON c.matricula = f.matricula
    LEFT JOIN bdcorp.tbfilial fi ON fi.idtbfilial = f.codfilial
    WHERE t.idtbmovidatramite = :id
    LIMIT 1
";

$stmt = $conn->prepare($sql);
if (!$stmt) {
    $info = $conn->errorInfo();
    die('Erro ao preparar consulta: ' . ($info[2] ?? 'desconhecido'));
}
$stmt->execute([':id' => $id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die('Registro não encontrado');
}

// ---------------------------------------------------------------
// Extrair variáveis
// ---------------------------------------------------------------
$nome      = $row['nome'] ?? '';
$cpf       = $row['cpf'] ?? '';
$matricula = $row['matricula'] ?? '';
$placa     = $row['placa'] ?? '';
$autoinfra = $row['autoinfra'] ?? '';
$dtcons    = $row['dtcons'] ?? '';
$locadora  = $row['locadora'] ?? '';
$idmulta   = $row['idmulta'] ?? '';

$valor1        = $row['valor1'] ?? 0;
$valdesconto1  = $row['valdesconto1'] ?? 0;
$taxaadm1      = $row['taxaadm1'] ?? null;
$juros         = $row['juros'] ?? null;
$valortotal    = $row['valortotal'] ?? null;
$valparcelas   = $row['valparcelas'] ?? null;
$filial        = $row['filial'] ?? '';
$dataInfra     = $row['dataInfra'] ?? '';
$numparcelas   = $row['numparcelas'] ?? 0;

$renavam      = $row['renavam'] ?? '';
$chassi       = $row['chassi'] ?? '';
$idlocador    = $row['idlocador'] ?? '';
$estadofilial = $row['estadofilial'] ?? '';

$idtbfuncionario      = $row['idtbfuncionario'] ?? null;
$rg                   = $row['rg'] ?? '';
$endereco             = $row['endereco'] ?? '';
$bairro               = $row['bairro'] ?? '';
$cidade               = $row['cidade'] ?? '';
$estado               = $row['estado'] ?? '';
$cep                  = $row['cep'] ?? '';
$matricula_funcionario = $row['matricula_funcionario'] ?? '';

$cnh = $row['cnh'] ?? '';

$cnpj            = $row['cnpj'] ?? '';
$estadofilial_bd = $row['estado_filial_bd'] ?? '';

// Caso locadora esteja vazio, tenta usar idlocador do veículo
if (empty($locadora)) {
    $locadora = $idlocador;
}

// Ajustes padrão para CNPJ e cidade conforme estado da filial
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

// ---------------------------------------------------------------
// Calcular taxa administrativa se estiver vazia ou zero
// ---------------------------------------------------------------
if ($taxaadm1 === null || $taxaadm1 === '' || $taxaadm1 == '0') {
    if (in_array($locadora, ['2', '9', '16', '17', '19'], true)) {
        $taxaadm1 = round(0.15 * (float) $valor1, 2);
    } elseif (in_array($locadora, ['3', '4', '14', '15'], true)) {
        $taxaadm1 = 25.00;
    } elseif (in_array($locadora, ['6', '8'], true)) {
        $taxaadm1 = round(0.2 * (float) $valor1, 2);
    } else {
        $taxaadm1 = 0.00;
    }
}

// Se valortotal não definido, calcular
if (empty($valortotal)) {
    $valortotal = ((float) $valor1 + (float) $taxaadm1) - (float) $valdesconto1;
}

// ---------------------------------------------------------------
// Formatar valores para exibir com vírgula decimal
// ---------------------------------------------------------------
function format_valor($valor)
{
    $valor = number_format((float) $valor, 2, ',', '');
    if (strpos($valor, ',') === false) {
        $valor .= ',00';
    }
    return $valor;
}

$valor1        = format_valor($valor1);
$valdesconto1  = format_valor($valdesconto1);
$taxaadm1      = format_valor($taxaadm1);
$valortotal    = format_valor($valortotal);
$valorparcelas = format_valor($row['valparcelas'] ?? 0);

// ---------------------------------------------------------------
// Formatando data da infração
// ---------------------------------------------------------------
$dataInfraf = '';
if (!empty($dataInfra)) {
    $dataInfra1 = explode(" ", $dataInfra);
    $dataInfra2 = explode("-", $dataInfra1[0] ?? '');
    if (count($dataInfra2) === 3) {
        $dataInfraf = $dataInfra2[2] . "/" . $dataInfra2[1] . "/" . $dataInfra2[0];
        if (isset($dataInfra1[1])) {
            $dataInfraf .= " " . $dataInfra1[1];
        }
    }
}

// ---------------------------------------------------------------
// Data atual para o recibo
// ---------------------------------------------------------------
$hoje  = date('Y-m-d');
$datah = explode("-", $hoje);
$ano   = $datah[0];
$mes   = (int) ($datah[1] ?? 0);
$dia   = $datah[2] ?? '';

$meses = [
    1 => 'janeiro', 2 => 'fevereiro', 3 => 'março',    4 => 'abril',
    5 => 'maio',    6 => 'junho',     7 => 'julho',    8 => 'agosto',
    9 => 'setembro', 10 => 'outubro', 11 => 'novembro', 12 => 'dezembro',
];
$mesd = $meses[$mes] ?? '';

// ---------------------------------------------------------------
// UTF-8 nas strings que vieram do banco
// (substitui utf8_encode, deprecated no PHP 8.2)
// ---------------------------------------------------------------
$endereco = isset($endereco) ? mb_convert_encoding($endereco, 'UTF-8', 'ISO-8859-1') : '';
$bairro   = isset($bairro)   ? mb_convert_encoding($bairro,   'UTF-8', 'ISO-8859-1') : '';
$cidade   = isset($cidade)   ? mb_convert_encoding($cidade,   'UTF-8', 'ISO-8859-1') : '';

// ---------------------------------------------------------------
// PDF
// ---------------------------------------------------------------
class PDF extends FPDF
{
    // Header opcional (mesmo comentário do original)
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->Image('../../../src/images/logoffa.png', 10, 6, 20);
$pdf->SetFont('Arial', 'B', 12);
$pdf->SetFillColor(215);
$pdf->Ln(0.1);
$pdf->Cell(22);
$pdf->Cell(160, 20, 'RECIBO DE ADIANTAMENTO SALARIAL', 1, 1, 'C', true);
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
// Segunda página — Indicação de Condutor
// ---------------------------------------------------------------
$pdf->AddPage();

$pdf->SetFont('Times', 'B', 12);
$pdf->SetFillColor(255);
$pdf->Ln(10);
$pdf->Cell(10);
$pdf->Cell(0, 10, utf8_decode('Indicação de Condutor e Declaração de Responsabilidade'), 0, 1, 'C', false);
$pdf->Ln(2);

$pdf->SetFont('Times', '', 11);
$pdf->Cell(10);
$pdf->MultiCell(0, 6, utf8_decode(
    "\nEu, $nome, portador (a) da Carteira de Habilitação (CNH) Nº $cnh, da Cédula de identidade RG: $rg, inscrito(a) no CPF /MF sob o nº $cpf, motorista / condutor de veículo locado,  neste ato autorizo a empresa Ouro Verde Locações, CNPJ XXXXXXX e  LW TECNOLOGIA, para, nos termos das Resoluções 17/98, 72/98 e 149/03, do Conselho Nacional de Trânsito, indicar meu nome, como condutor do veículo locado, acima identificado, preencher meus dados no formulário de \"Indicação do Condutor\", inclusive assinatura, e representar-me perante os órgãos que compõe o Sistema Nacional de Trânsito, quando assim for necessário pela imputação de qualquer penalidade em face de infrações cometidas durante o período de contrato, em que o veículo locado de placa $placa, renavam: $renavam e chassi $chassi estiver sob minha responsabilidade ou mesmo que não estiver mais na posse do mesmo a responsabilidade permanece em relação as infrações recebidas \"a posteriori\", mas no periodo do contrato de locação em referência."
), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\nAUTO INFRAÇÃO: $autoinfra\nDATA E HORA DA INFRAÇÃO: $dataInfraf"), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode(
    "\nPara atendimento às questões acima mencionadas, autorizo também o fornecimento de cópias de meus documentos (RG/CPF/CNH), bem como do Contrato de Locação, por mim assinado ou pela empresa onde trabalho, sempre que necessário.\n\n"
    . "Declaro conhecer todas as normas de trânsito, obrigando-me a respeitá-las e comunicar, imediatamente Ouro Verde Locações, CNPJ XXXXXXXX, qualquer circunstância anormal que envolva o veículo.\n\n"
    . "Declaro, também, para todos os fins de direito que na qualidade de Locatário/Usuário do veículo acima discriminado, a partir da assinatura do termo, assumo total responsabilidade, tanto na esfera civil, como na esfera criminal, com relação à utilização do veículo, conforme pactuado no Contrato de Locação acima referido.\n\n"
    . "Declaro, por fim, assumir eventuais penalidades (multas e pontuação) aplicadas em decorrência de quaisquer infrações cometidas quando da condução do veículo locado e durante o período em que este estiver sob minha responsabilidade."
), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\nCuritiba, _____de ___________ de_____"), 0, 'C');

$pdf->Ln(5);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\n_______________________________________________________________\nAssinatura do Condutor\n(Assinatura Idêntica a da CNH)"), 0, 'C');

$pdf->Output();
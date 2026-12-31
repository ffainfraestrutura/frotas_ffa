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

$nome         = $row['nome'] ?? '';
$cpf          = $row['cpf'] ?? '';
$placa        = $row['placa'] ?? '';
$autoinfra    = $row['autoinfra'] ?? '';
$valor        = $row['valor'] ?? 0;
$idmovida     = $row['idmovida'] ?? '';
$autoinfracao = $row['autoinfra'] ?? '';
$idmulta      = $row['idmulta'] ?? '';

// ---------------------------------------------------------------
// 2) Cálculo de valor
// ---------------------------------------------------------------
$valorlocador = '15.62';
$valortotal   = (float) $valor + (float) $valorlocador;

// Formatação de valores (mesma lógica do original)
$valor     = str_replace('.', ',', (string) $valor);
$valortotal = str_replace('.', ',', (string) $valortotal);

// ---------------------------------------------------------------
// 3) Data por extenso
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
// 4) Funcionário — busca por NOME (MAX id) e depois dados por ID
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
$matricula = $row2['matricula'] ?? '';

// ---------------------------------------------------------------
// 5) Dados do veículo
// ---------------------------------------------------------------
$row3 = dbQuery(
    $conn,
    "SELECT renavam, chassi FROM bdautofrota.tbveiculo WHERE placa = :placa LIMIT 1",
    [':placa' => $placa]
);
$chassi  = $row3['chassi'] ?? '';
$renavam = $row3['renavam'] ?? '';

// ---------------------------------------------------------------
// 6) CNH
// ---------------------------------------------------------------
$row4 = dbQuery(
    $conn,
    "SELECT numcnh FROM bdautofrota.tbcnh WHERE matricula = :matricula LIMIT 1",
    [':matricula' => $matricula]
);
$cnh = $row4['numcnh'] ?? '';

// ---------------------------------------------------------------
// 7) Dados da infração — 3 SQLs possíveis, mapeados para as MESMAS chaves
//    Nota: o original usa $row5[0..3] (acesso posicional) porque os nomes
//    de coluna diferem entre os 3 SELECTs. Aqui uso aliases comuns para
//    poder acessar por nome, mantendo a mesma semântica.
// ---------------------------------------------------------------
if ($idmovida != '') {
    $row5 = dbQuery(
        $conn,
        "SELECT dataInfra   AS data_infra,
                descricao    AS descricao,
                endereco     AS endereco,
                cidade       AS cidade
         FROM bdautofrota.tbmovidamultas
         WHERE idmovida = :idmovida
         LIMIT 1",
        [':idmovida' => $idmovida]
    );
} else {
    if ($idmulta == '') {
        $row5 = dbQuery(
            $conn,
            "SELECT datainfracao  AS data_infra,
                    descricaoinfra AS descricao,
                    endereco       AS endereco,
                    municipio      AS cidade
             FROM bdautofrota.tbmulta
             WHERE placa = :placa AND autoinfracao = :autoinfra
             LIMIT 1",
            [':placa' => $placa, ':autoinfra' => $autoinfra]
        );
    } else {
        $row5 = dbQuery(
            $conn,
            "SELECT datainfracao  AS data_infra,
                    descricaoinfra AS descricao,
                    endereco       AS endereco,
                    municipio      AS cidade
             FROM bdautofrota.tbmulta
             WHERE idtbmulta = :id
             LIMIT 1",
            [':id' => $idmulta]
        );
    }
}

$dataInfra     = $row5['data_infra'] ?? '';
$descricao     = isset($row5['descricao']) ? mb_convert_encoding($row5['descricao'], 'UTF-8', 'ISO-8859-1') : '';
$enderecoinfra = isset($row5['endereco'])  ? mb_convert_encoding($row5['endereco'],  'UTF-8', 'ISO-8859-1') : '';
$cidadeinfra   = isset($row5['cidade'])    ? mb_convert_encoding($row5['cidade'],    'UTF-8', 'ISO-8859-1') : '';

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
// 8) PDF
// ---------------------------------------------------------------
class PDF extends FPDF
{
    function Header()
    {
        $this->SetFont('Times', 'B', 12);
        $this->SetFillColor(255);
        $this->Ln(10);
        $this->Cell(10);
        $this->Cell(0, 10, utf8_decode('Indicação de Condutor e Declaração de Responsabilidade'), 0, 1, 'C', 'false');
        $this->Ln(2);
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Times', '', 11);

$pdf->Cell(10);
$pdf->MultiCell(0, 6, utf8_decode(
    "\nEu, $nome, portador (a) da Carteira de Habilitação (CNH) Nº $cnh, da Cédula de identidade RG: $rg (a) inscrito no CPF /MF sob o nº $cpf, motorista / condutor de veículo locado,  neste ato autorizo a empresa Ouro Verde Locações, CNPJ XXXXXXX e  LW TECNOLOGIA, para, nos termos das Resoluções 17/98, 72/98 e 149/03, do Conselho Nacional de Trânsito, indicar meu nome, como condutor do veículo locado, acima identificado, preencher meus dados no formulário de \"Indicação do Condutor\", inclusive assinatura, e representar-me perante os órgãos que compõe o Sistema Nacional de Trânsito, quando assim for necessário pela imputação de qualquer penalidade em face de infrações cometidas durante o período de contrato, em que o veículo locado de placa $placa, renavam: $renavam e chassi $chassi estiver sob minha responsabilidade ou mesmo que não estiver mais na posse do mesmo a responsabilidade permanece em relação as infrações recebidas \"a posteriori\", mas no periodo do contrato de locação em referência."
), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\nAUTO INFRAÇÃO: $autoinfra\nDATA E HORA DA INFRAÇÃO: $dataInfraf"), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\nPara atendimento às questões acima mencionadas, autorizo também o fornecimento de cópias de meus documentos (RG/CPF/CNH), bem como do Contrato de Locação, por mim assinado ou pela empresa onde trabalho, sempre que necessário.\n\nDeclaro conhecer todas as normas de trânsito, obrigando-rne a respeitá-las e comunicar, imediatamente Ouro Verde Locações, CNPJ XXXXXXXX, qualquer circunstância anormal que envolva o veículo.\n\nDeclaro, também, para todos os fins de direito que na qualidade de Locatário/Usuário do veículo acima discriminado, a partir da assinatura do termo, assumo total responsabilidade, tanto na esfera civil, como na esfera criminal, com relação à utilização do veículo, conforme pactuado no Contrato de Locação acima referido.\n\nDeclaro, por fim, assumir eventuais penalidades (multas e pontuação) aplicadas em decorrência de quaisquer infrações cometidas quando da condução do veículo locado e durante o período em que este estiver sob minha responsabilidade."), 0, 'J');

$pdf->Ln(2);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\nCuritiba, _____de ___________ de_____"), 0, 'C');

$pdf->Ln(5);
$pdf->Cell(10);
$pdf->MultiCell(0, 5, utf8_decode("\n_______________________________________________________________\nAssinatura do Condutor\n(Assinatura Idêntica a da CNH)"), 0, 'C');

$pdf->Output();
<?php
// Adicionado em 17/12 para resolver erro de memória
ini_set('memory_limit', '512M');
ini_set('max_execution_time', '300');

$conectaCandidates = [
    dirname(__DIR__) . '/conecta03.php',
    dirname(__DIR__) . '/conecta.php',
    dirname(dirname(__DIR__)) . '/conecta03.php',
    dirname(dirname(__DIR__)) . '/conecta.php',
];

$conectaPath = '';
foreach ($conectaCandidates as $candidate) {
    if (!is_file($candidate) || !is_readable($candidate)) {
        continue;
    }

    $conteudoConecta = @file_get_contents($candidate);
    if ($conteudoConecta === false) {
        continue;
    }

    $conectaPath = $candidate;
    break;
}

if ($conectaPath === '') {
    http_response_code(500);
    die('Erro ao carregar dependencias');
}

require_once dirname(__DIR__, 2) . '/config/dependencies.php';
app_load_fpdf();
require_once $conectaPath;

if (!isset($con)) {
    if (isset($conexao) && $conexao instanceof PDO) {
        $con = $conexao;
    } elseif (isset($conn) && $conn instanceof PDO) {
        $con = $conn;
    }
}

if (!isset($con) || !($con instanceof PDO)) {
    http_response_code(500);
    die('Erro de conexão');
}

// Limpa qualquer saída anterior
if (ob_get_level()) {
    ob_end_clean();
}
ob_start();

header("Content-type: text/html; charset=utf-8");

$placacorreta = $_POST['placa'] ?? $_GET['placa'] ?? '';
$datavistoria = $_POST['datavistoria'] ?? $_GET['datavistoria'] ?? '';
$idBruto = $_POST['idtbvistoria'] ?? $_GET['idtbvistoria'] ?? $_POST['vistoria'] ?? $_GET['vistoria'] ?? null;
$idtbvistoria = filter_var($idBruto, FILTER_VALIDATE_INT);

error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);

// Validação inicial
if (empty($idtbvistoria)) {
    die("ID da vistoria não informado");
}

// Usando prepared statement para prevenir SQL injection
$sql = "SELECT * FROM bdfrota.tbvistoria WHERE idtbvistoria = ?";
$stmt = app_prepare($con, $sql);
app_stmt_bind_param($stmt, "i", $idtbvistoria);
app_stmt_execute($stmt);
$resultado = app_stmt_get_result($stmt);

if (app_num_rows($resultado) == 0) {
    die("Vistoria não encontrada");
}

// Buscar status do veículo em uma única consulta
$sql_status = "SELECT idtbastatusvel, status FROM bdfrota.tbastatusvel";
$result_status = app_query($con, $sql_status);
$status_map = [];
while ($row = app_fetch_assoc($result_status)) {
    $status_map[$row['idtbastatusvel']] = $row['status'];
}

// Buscar tipo de vistoria em uma única consulta
$sql_tipo = "SELECT idtbatipovist, tipo FROM bdfrota.tbatipovist";
$result_tipo = app_query($con, $sql_tipo);
$tipo_map = [];
while ($row = app_fetch_assoc($result_tipo)) {
    $tipo_map[$row['idtbatipovist']] = $row['tipo'];
}

while ($row = app_fetch_assoc($resultado)) {
    $nome = $row['nome'];
    $matricula = $row['matricula'];
    $cpf = $row['cpf'];
    $cnh = $row['cnh'];
    $categoriacnh = $row['categoriacnh'];
    $validadecnh = $row['validadecnh'];
    $assinado = $row['assinadocond'];
    $statusveic_id = $row['statusveic'];
    $statusveic = $status_map[$statusveic_id] ?? $statusveic_id;
    $matrvistoriador = $row['matrvistoriador'];
    $placa = $row['placa'];
    $modelo = $row['modelo'];
    $anofabricacao = $row['anofabricacao'];
    $unidade = $row['unidade'];
    $centrocusto = $row['centrocusto'];
    $tipo_id = $row['tipo'];
    $tipo = $tipo_map[$tipo_id] ?? $tipo_id;
    $vistoriador = $row['vistoriador'];
    $datavistoria = $row['datavistoria'];
    $estado = strtoupper($row['estado']);
    $avaria = $row['avaria'];
    $hodometro = $row['hodometro'];
    $niveltanque = $row['niveltanque'];
    $observacao = str_replace("\n", " ", $row['observacao'] ?? '');

    $datavistoriareal = DateTime::createFromFormat('Y-m-d H:i:s', $datavistoria)->format('d/m/Y H:i:s');

    // Mapeamento dos campos de vistoria
    $campos_vistoria = [
        'teto', 'tetoesp', 'tetoesq', 'tetodir', 'frente', 'capo', 'parabrisa',
        'farolesq', 'faroldir', 'parachoque', 'grade', 'latesq', 'paralamaesq',
        'retrovesq', 'cxaresq', 'ptdiantesq', 'pttrasesq', 'latdir', 'paralamadir',
        'retrovdir', 'cxardir', 'ptdiantdir', 'pttrasdir', 'traseira', 'lantesq',
        'lantdir', 'tmpmala', 'parachoquet', 'itinterno', 'painel', 'som', 'bancos',
        'ilumint', 'tmpbag', 'retrovint', 'tapetes', 'pneus', 'step', 'marcapneus',
        'kitstep', 'calotas', 'bateria', 'safecar', 'limpint', 'limpext'
    ];
    
    foreach ($campos_vistoria as $campo) {
        $$campo = strtoupper($row[$campo] ?? '');
    }

    $imgassinaturavist = $row['dirassvist'] ?? '';
    $imgassinaturacond = $row['dir'] ?? '';
    $assinadovist = $row['assinadovist'] ?? 0;

    $validadecnhreal = '';
    $validadeISO = substr(trim((string) ($validadecnh ?? '')), 0, 10);
    $dataValidade = DateTimeImmutable::createFromFormat('!Y-m-d', $validadeISO);
    if ($dataValidade && $dataValidade->format('Y-m-d') === $validadeISO) {
        $validadecnhreal = $dataValidade->format('d/m/Y');
    }
}

$avaria = ($avaria == 0) ? 'NÃO' : (($avaria == 1) ? 'SIM' : $avaria);

// Função para tratar NAOOK
function tratarNaoOk(&$var) {
    if ($var == 'NAOOK') {
        $var = 'NÃO OK';
    }
}

$itensParaTratar = ['frente', 'teto', 'latesq', 'latdir', 'traseira', 'itinterno', 'painel', 'som', 'bancos', 'ilumint', 'pneus', 'step', 'kitstep', 'calotas'];
foreach ($itensParaTratar as $item) {
    if (isset($$item)) {
        tratarNaoOk($$item);
    }
}

// Buscar fotos com prepared statement
$sql_fotos = "SELECT * FROM bdfrota.tbvistoriafotos WHERE idtbvistoria = ? AND idtbvistfotos NOT IN (40,41,42,43,44,45,47,2639,2640,2641,2642,2643,2644,2645,2646,2647,3198,3199,3201)";
$stmt_fotos = app_prepare($con, $sql_fotos);
app_stmt_bind_param($stmt_fotos, "i", $idtbvistoria);
app_stmt_execute($stmt_fotos);
$resultado5 = app_stmt_get_result($stmt_fotos);

$frontal = $fototraseira = $direita = $esquerda = $bateriaf = $selfie = $fotocnh = $extra1 = $extra2 = $extra3 = $extra4 = $ftpainel = '';

// Definir caminhos base
$base_path = dirname(__DIR__, 2) . '/';
$pasta_atual = $base_path . 'docs/';
$pasta_antiga = $base_path . 'docs_old/';

while ($row = app_fetch_assoc($resultado5)) {
    $placa = $row['placa'];
    $frontal = getFilePath($row['frontal'] ?? '', $pasta_atual, $pasta_antiga);
    $fototraseira = getFilePath($row['traseira'] ?? '', $pasta_atual, $pasta_antiga);
    $direita = getFilePath($row['direita'] ?? '', $pasta_atual, $pasta_antiga);
    $esquerda = getFilePath($row['esquerda'] ?? '', $pasta_atual, $pasta_antiga);
    $bateriaf = $row['bateria'] ?? '';
    $selfie = getFilePath($row['selfie'] ?? '', $pasta_atual, $pasta_antiga);
    $fotocnh = getFilePath($row['cnh'] ?? '', $pasta_atual, $pasta_antiga);
    $extra1 = getFilePath($row['extra1'] ?? '', $pasta_atual, $pasta_antiga);
    $extra2 = getFilePath($row['extra2'] ?? '', $pasta_atual, $pasta_antiga);
    $extra3 = getFilePath($row['extra3'] ?? '', $pasta_atual, $pasta_antiga);
    $extra4 = getFilePath($row['extra4'] ?? '', $pasta_atual, $pasta_antiga);
    $ftpainel = getFilePath($row['painel'] ?? '', $pasta_atual, $pasta_antiga);
}

// Função para buscar arquivos
function getFilePath($file, $pasta_atual, $pasta_antiga) {
    if (empty($file)) {
        return '';
    }
    
    $file = basename($file);
    
    $possiveis_caminhos = [
        $pasta_atual . 'checklist/' . $file,
        $pasta_atual . $file,
        $pasta_antiga . $file,
        $pasta_atual . 'uploads/' . $file,
        $pasta_antiga . 'uploads/' . $file
    ];
    
    foreach ($possiveis_caminhos as $caminho) {
        if (file_exists($caminho) && is_readable($caminho)) {
            return $caminho;
        }
    }
    
    return '';
}

// Função para corrigir caminho de assinatura
function corrigirCaminhoAssinatura($caminho) {
    if (empty($caminho) || trim($caminho) == '') {
        return '';
    }
    
    $nome_arquivo = basename($caminho);
    
    $possiveis_caminhos = [
        dirname(__DIR__, 2) . '/docs/checklist/' . $nome_arquivo,
        "../../../assinaturas/docs/colass/" . $nome_arquivo,
        "/var/www/html/assinaturas/docs/colass/" . $nome_arquivo,
        $caminho
    ];
    
    foreach ($possiveis_caminhos as $path) {
        if (file_exists($path) && is_readable($path)) {
            return $path;
        }
    }
    
    return '';
}

$imgassinaturavist = corrigirCaminhoAssinatura($imgassinaturavist ?? '');
$imgassinaturacond = corrigirCaminhoAssinatura($imgassinaturacond ?? '');

class PDF extends FPDF
{
    function Header()
    {
        // Header vazio para evitar problemas
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();

$pdf->Image('../../src/images/logoredonda.png', 10, 8, 10);
$pdf->SetFont('Arial', 'B', 8);
$pdf->SetFillColor(255);
$pdf->Cell(12);
$pdf->Cell(170, 6, app_utf8_to_latin1('RELATÓRIO DE VISTORIA DE VEÍCULO'), 1, 1, 'C', 'true');
$pdf->Ln(1);

$pdf->SetFont('Arial', '', 8);

$pdf->Cell(12);
$pdf->MultiCell(170, 4, app_utf8_to_latin1("INFORMAÇÕES DO CONDUTOR"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(20, 4, app_utf8_to_latin1("Nome"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(32);
$pdf->MultiCell(68, 4, app_utf8_to_latin1("$nome"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(100);
$pdf->MultiCell(20, 4, app_utf8_to_latin1("CNH"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(120);
$pdf->MultiCell(62, 4, app_utf8_to_latin1("$cnh"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(20, 4, app_utf8_to_latin1("Matrícula"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(32);
$pdf->MultiCell(68, 4, app_utf8_to_latin1("$matricula"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(100);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("CNH categoria"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(140);
$pdf->MultiCell(42, 4, app_utf8_to_latin1("$categoriacnh"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(20, 4, app_utf8_to_latin1("CPF"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(32);
$pdf->MultiCell(68, 4, app_utf8_to_latin1("$cpf"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(100);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("CNH vencimento"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(140);
$pdf->MultiCell(42, 4, app_utf8_to_latin1("$validadecnhreal"), 1, 1);

$pdf->Ln(1);
$pdf->Cell(12);
$pdf->MultiCell(170, 4, app_utf8_to_latin1("INFORMAÇÕES DO VEÍCULO"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(15, 4, app_utf8_to_latin1("Placa"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(60, 4, app_utf8_to_latin1("$placa"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(15, 4, app_utf8_to_latin1("Unidade"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(102);
$pdf->MultiCell(80, 4, app_utf8_to_latin1("$unidade"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(15, 4, app_utf8_to_latin1("Modelo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(45, 4, app_utf8_to_latin1("$modelo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(72);
$pdf->MultiCell(35, 4, app_utf8_to_latin1("Centro de Custo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(107);
$pdf->MultiCell(75, 4, app_utf8_to_latin1("$centrocusto"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(15, 4, app_utf8_to_latin1("Ano"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(45, 4, app_utf8_to_latin1("$anofabricacao"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(72);
$pdf->MultiCell(30, 4, app_utf8_to_latin1("Status do Veículo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(102);
$pdf->MultiCell(80, 4, app_utf8_to_latin1("$statusveic"), 1, 1);

$pdf->Ln(1);
$pdf->Cell(12);
$pdf->MultiCell(170, 4, app_utf8_to_latin1("INFORMAÇÕES DA VISTORIA"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(15, 4, app_utf8_to_latin1("Tipo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(27);
$pdf->MultiCell(155, 4, app_utf8_to_latin1("$tipo"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(25, 4, app_utf8_to_latin1("Realizada por"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(78, 4, app_utf8_to_latin1("$vistoriador"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(115);
$pdf->MultiCell(15, 4, app_utf8_to_latin1("Data"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(130);
$pdf->MultiCell(52, 4, app_utf8_to_latin1("$datavistoriareal"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(25, 4, app_utf8_to_latin1("Estado geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(50, 4, app_utf8_to_latin1("$estado"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(30, 4, app_utf8_to_latin1("Possui avaria?"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(117);
$pdf->MultiCell(65, 4, app_utf8_to_latin1("$avaria"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(25, 4, app_utf8_to_latin1("Hodômetro"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(50, 4, app_utf8_to_latin1("$hodometro"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(30, 4, app_utf8_to_latin1("Nível do tanque"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(117);
$pdf->MultiCell(65, 4, app_utf8_to_latin1("$niveltanque"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(25, 4, app_utf8_to_latin1("Observação"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(37);
$pdf->MultiCell(145, 4, app_utf8_to_latin1("$observacao"), 1, 1);

$pdf->Ln(1);
$pdf->Cell(12);
$pdf->MultiCell(170, 4, app_utf8_to_latin1("ITENS PERSONALIZADOS DA VISTORIA"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Teto - Est Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$teto"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Teto Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$tetoesp"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Coluna do teto - esquerda"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$tetoesq"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Coluna do teto - lado direito"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$tetodir"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Frente Estado Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$frente"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Capô"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$capo"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Parabrisa"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$parabrisa"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Farol esquerdo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$farolesq"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Farol direito"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$faroldir"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Para-choque dianteiro"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$parachoque"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Grade frontal"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$grade"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Lateral esquerda - Estado Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$latesq"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Para-lama esquerdo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$paralamaesq"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Retrovisor Lado Esquerdo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$retrovesq"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Caixa de Ar Lado Esquerdo"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$cxaresq"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Porta Dianteira Esquerda"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$ptdiantesq"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Porta Traseira Esquerda"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$pttrasesq"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Lateral direita - Estado Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$latdir"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Para-lama direito"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$paralamadir"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Retrovisor Lado Direito"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$retrovdir"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Caixa de Ar Lado Direito"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$cxardir"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Porta Dianteira Direita"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$ptdiantdir"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Porta Traseira Direita"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$pttrasdir"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Traseira - Estado Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$traseira"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Lanterna Esquerda"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$lantesq"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Lanterna Direita"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$lantdir"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Tampa da Mala"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$tmpmala"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Para-choque Traseiro"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$parachoquet"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Itens Internos Estado Geral"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$itinterno"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Painel"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$painel"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Som"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$som"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Bancos"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$bancos"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Iluminação Interna"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$ilumint"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Tampa do Bagagito"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$tmpbag"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Retrovisor interno"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$retrovint"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Tapetes"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$tapetes"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Pneus"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$pneus"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Step"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$step"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Kit Step"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$kitstep"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Calotas"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$calotas"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Marca bateria"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$bateria"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("SafeCar"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$safecar"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Limpeza interna"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(27, 4, app_utf8_to_latin1("$limpint"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(87);
$pdf->MultiCell(55, 4, app_utf8_to_latin1("Limpeza externa"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(142);
$pdf->MultiCell(40, 4, app_utf8_to_latin1("$limpext"), 1, 1);

$pdf->Cell(12);
$pdf->MultiCell(48, 4, app_utf8_to_latin1("Marca dos Pneus"), 1, 1);

$pdf->Ln(-4);
$pdf->Cell(60);
$pdf->MultiCell(122, 4, app_utf8_to_latin1("$marcapneus"), 1, 1);

$pdf->Ln(1);
$pdf->Cell(2);
$pdf->MultiCell(181, 3, app_utf8_to_latin1("CIENTE QUE:\n    No exercício da função ao qual fui contratado, estou ciente de que necessitarei de deslocamento em via pública e que, para tanto, a empresa disponibilizará veículo próprio para esse fim. Declaro-me possuidor de Carteira Nacional de Habilitação (CNH), a qual se encontra em pleno vigor, e conhecedor do atual Código Nacional de Trânsito, estando ciente que as penalidades advindas de eventuais transgressões (Multas e/ou Avarias) são de minha responsabilidade, podendo a empresa efetuar descontos.\n    Comprometo-me neste ato a zelar pelo mesmo, e responsabilizando-me por qualquer avaria ou dano causado, inclusive a terceiro, desde que devidamente comprovada a minha responsabilidade. Obrigo-me também, na hipótese de ocorrer qualquer acidente, a providenciar o Registro de Ocorrência (R.O.) junto a delegacia e prestar o auxílio necessário e pronto atendimento no caso de possível (eis) vítima (s), eximindo a empresa de problemas jurídicos que possam ocorrer, tanto criminalmente, como civilmente. Declaro estar recebendo/devolvendo (vide tipo checklist) o veículo anteriormente identificado com documento e chave nas condições descritas.\n"), 0, 'J');

// FUNÇÃO PARA ADICIONAR IMAGEM
function adicionarImagemSegura($pdf, $caminho, $x, $y, $largura, $altura) {
    if (empty($caminho)) {
        return false;
    }
    
    $remoto = strpos($caminho, 'https://files.painel-telecom.com/assinaturas/') === 0;
    // echo $remoto;
    // exit;
    if (!$remoto && !file_exists($caminho)) {
        return false;
    }
    
    if (!$remoto && !is_readable($caminho)) {
        return false;
    }
    
    $info = @getimagesize($caminho);
    if ($info === false) {
        return false;
    }
    
    $formatos_suportados = [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_GIF];
    if (!in_array($info[2], $formatos_suportados)) {
        return false;
    }
    
    try {
        $pdf->Image($caminho, $x, $y, $largura, $altura);
        return true;
    } catch (Exception $e) {
        return false;
    }
}

// ADICIONAR IMAGENS PRINCIPAIS
adicionarImagemSegura($pdf, $frontal, 12, 203, 32, 32);
adicionarImagemSegura($pdf, $fototraseira, 45, 203, 32, 32);
adicionarImagemSegura($pdf, $direita, 78, 203, 32, 32);
adicionarImagemSegura($pdf, $esquerda, 111, 203, 32, 32);
adicionarImagemSegura($pdf, $selfie, 144, 203, 32, 32);
adicionarImagemSegura($pdf, $fotocnh, 177, 203, 32, 32);

// Posicionamento das assinaturas
if ($ftpainel == '') {
    $yassvist = 242;
    $yimgvist = 265;
    $yasscond = 242;
    $yimgcond = 265;
    $ln = 40;
} else {
    $yassvist = 10;
    $yimgvist = 32;
    $yasscond = 10;
    $yimgcond = 32;
    $ln = 90;
}

$pdf->Ln($ln);

// ============================================
// ASSINATURA DO VISTORIADOR
// ============================================
$pdf->Cell(12);
$pdf->MultiCell(80, 5, app_utf8_to_latin1("\n_________________________________________________\nAssinatura do Vistoriador \n $vistoriador"), 0, 'L', false);

// Só adiciona a imagem da assinatura do vistoriador se assinadovist for igual a 1
if ($assinadovist == 1) {
    // Tenta carregar a imagem da assinatura do vistoriador
    if (!empty($imgassinaturavist) && file_exists($imgassinaturavist) && is_readable($imgassinaturavist)) {
        adicionarImagemSegura($pdf, $imgassinaturavist, 25, $yimgvist, 25, 25);
    }
    if (!empty($matrvistoriador)) {
        // Tenta encontrar a assinatura pela matrícula
        $caminho_ass_vist = "https://files.painel-telecom.com/assinaturas/" . $matrvistoriador . ".png";
        adicionarImagemSegura($pdf, $caminho_ass_vist, 30, $yassvist, 50, 15);
    }
}

// ============================================
// ASSINATURA DO CONDUTOR
// ============================================
$pdf->Ln(-20);
$pdf->Cell(95);
$pdf->MultiCell(95, 5, app_utf8_to_latin1("\n_________________________________________________\nAssinatura do Condutor \n $nome"), 0, 'R', false);

// Só adiciona a imagem da assinatura do condutor se assinado for igual a 1
if ($assinado == 1) {
    // Tenta carregar a imagem da assinatura do condutor
    if (!empty($imgassinaturacond) && file_exists($imgassinaturacond) && is_readable($imgassinaturacond)) {
        adicionarImagemSegura($pdf, $imgassinaturacond, 175, $yimgcond, 25, 25);
    }
    if (!empty($matricula)) {
        // Tenta encontrar a assinatura pela matrícula
        $caminho_ass_cond = "https://files.painel-telecom.com/assinaturas/" . $matricula . ".png";
        adicionarImagemSegura($pdf, $caminho_ass_cond, 120, $yasscond, 50, 15);
    }
}

// Adiciona fotos extras
adicionarImagemSegura($pdf, $ftpainel, 12, 236, 32, 32);
adicionarImagemSegura($pdf, $extra1, 45, 236, 32, 32);
adicionarImagemSegura($pdf, $extra2, 78, 236, 32, 32);
adicionarImagemSegura($pdf, $extra3, 111, 236, 32, 32);
adicionarImagemSegura($pdf, $extra4, 176, 236, 32, 32);

// Fechar statements
if (isset($stmt)) {
    app_stmt_close($stmt);
}
if (isset($stmt_fotos)) {
    app_stmt_close($stmt_fotos);
}
app_db_close($con);

// Limpa buffer e gera PDF
ob_end_clean();
$pdf->Output();
?>
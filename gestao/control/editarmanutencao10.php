<?php
require_once __DIR__ . '/../../config/bootstrap.php';

date_default_timezone_set('America/Sao_Paulo');
include_once "../../func/log.php";
include "../../conecta2.php";

function converterMoedaParaDecimal($valor): string
{
    $str = trim((string)($valor ?? ''));
    if ($str === '') {
        return '0.00';
    }

    if (strpos($str, ' ') !== false) {
        $partes = explode(' ', $str);
        $str = trim((string)($partes[1] ?? $str));
    }

    $str = str_replace('R$', '', $str);
    $str = trim($str);

    if ($str === '') {
        return '0.00';
    }

    $str = str_replace('.', '', $str);
    $str = str_replace(',', '.', $str);

    return is_numeric($str) ? number_format((float)$str, 2, '.', '') : '0.00';
}

function normalizarDataHoraAgendamento(string $dataAg, string $horaAg): string
{
    $d = trim($dataAg);
    $h = trim($horaAg);

    if ($d === '') {
        return '';
    }

    if ($h === '') {
        return $d . ' 00:00:00';
    }

    if (strlen($h) === 5) {
        return $d . ' ' . $h . ':00';
    }

    return $d . ' ' . $h;
}

function sanitizarDataSql(string $data): ?string
{
    $d = trim($data);
    if ($d === '' || $d === '0000-00-00' || strpos($d, '0000-00-00') === 0) {
        return null;
    }
    return $d;
}

function sanitizarInteiroSql(string $valor): ?int
{
    $v = trim($valor);
    if ($v === '') {
        return null;
    }
    $limpo = preg_replace('/[^0-9-]/', '', $v);
    if ($limpo === '' || !is_numeric($limpo)) {
        return null;
    }
    return (int)$limpo;
}

$hoje = date('Y-m-d H:i:s');
$hojeArquivo = date('Y-m-d_H-i-s');

$idtbmanprev = trim((string)($_POST['idtbmanprev'] ?? ''));
$placaRaw = trim((string)($_POST['placa'] ?? ''));
$manutencao = app_utf8_to_latin1(trim((string)($_POST['manutencao'] ?? '')));
$hodometro = trim((string)($_POST['hodometro'] ?? ''));
$data = trim((string)($_POST['data'] ?? ''));
$matr_autor = trim((string)($_POST['matr_autor'] ?? ''));

$atualizadoem = trim((string)($_POST['atualizadoem'] ?? ''));
$solicitante = app_utf8_to_latin1(trim((string)($_POST['solicitante'] ?? '')));
$status = app_utf8_to_latin1(trim((string)($_POST['status'] ?? '')));
$etapa = app_utf8_to_latin1(trim((string)($_POST['etapa'] ?? '')));
$dataocorrencia = trim((string)($_POST['dataocorrencia'] ?? ''));
$modelo = app_utf8_to_latin1(trim((string)($_POST['modelo'] ?? '')));

$fornman = app_utf8_to_latin1(trim((string)($_POST['fornman'] ?? '')));
$descricao = app_utf8_to_latin1(trim((string)($_POST['descricao'] ?? '')));

// Tratando placa
if (strpos($placaRaw, '-') !== false) {
    $placa = str_replace('-', '', $placaRaw);
} else {
    $placa = str_replace(' ', '', $placaRaw);
}
$placa = strtoupper(trim($placa));

$ccusto = app_utf8_to_latin1(trim((string)($_POST['ccusto'] ?? '')));
if ($ccusto === '' && $placa !== '') {
    $stmt = app_prepare_strict($conexao, "SELECT ccusto FROM bdfrota.tbveiculo WHERE placa = ? LIMIT 1");
    app_stmt_bind_param($stmt, "s", $placa);
    app_stmt_execute($stmt);
    $result = app_stmt_get_result($stmt);
    $row = app_fetch_assoc($result);
    if (is_array($row) && isset($row['ccusto'])) {
        $ccusto = (string)$row['ccusto'];
    }
    app_stmt_close($stmt);
}

$oficina = app_utf8_to_latin1(trim((string)($_POST['oficina'] ?? '')));
$dataagendamento = trim((string)($_POST['dataagendamento'] ?? ''));
$horaagendamento = trim((string)($_POST['horaagendamento'] ?? ''));
$prevsaida = trim((string)($_POST['prevsaida'] ?? ''));
$dataentrada = trim((string)($_POST['dataentrada'] ?? ''));
$dataretirada = trim((string)($_POST['dataretirada'] ?? ''));
$tipopagamento = app_utf8_to_latin1(trim((string)($_POST['tipopagamento'] ?? '')));
$reembolsoaprov = trim((string)($_POST['reembolsoaprov'] ?? '0'));

$valorreembolso = converterMoedaParaDecimal($_POST['valorreembolso'] ?? '');
$valoroficina = converterMoedaParaDecimal($_POST['valoroficina'] ?? '');
$valordesconto = converterMoedaParaDecimal($_POST['valordesconto'] ?? '');
$valormaoobra = converterMoedaParaDecimal($_POST['valormaoobra'] ?? '');
$valormaterial = converterMoedaParaDecimal($_POST['valormaterial'] ?? '');
$valortransp = converterMoedaParaDecimal($_POST['valortransp'] ?? '');
$outrosvalor = converterMoedaParaDecimal($_POST['outrosvalor'] ?? '');
$valorparcela = converterMoedaParaDecimal($_POST['valorparcela'] ?? '');

$descontarcond = app_utf8_to_latin1(trim((string)($_POST['descontarcond'] ?? '0')));
$datavencimento = trim((string)($_POST['datavencimento'] ?? ''));
$datapagamento = trim((string)($_POST['datapagamento'] ?? ''));
$formapagam = app_utf8_to_latin1(trim((string)($_POST['formapagam'] ?? '')));
$condicaopag = app_utf8_to_latin1(trim((string)($_POST['condicaopag'] ?? '')));
$numparc = trim((string)($_POST['numparc'] ?? ''));
$dataprimparc = trim((string)($_POST['dataprimparc'] ?? ''));
$protocolo = trim((string)($_POST['protocolo'] ?? ''));
$dataconclusao = trim((string)($_POST['dataconclusao'] ?? ''));
$placaanterior = strtoupper(trim((string)($_POST['placaanterior'] ?? '')));
$observacao = app_utf8_to_latin1(trim((string)($_POST['observacao'] ?? '')));

$agendamento = normalizarDataHoraAgendamento($dataagendamento, $horaagendamento);

// Busca documento atual caso não seja enviado um novo
$nome_final1 = '';
if ($idtbmanprev !== '') {
    $stmtDoc = app_prepare_strict($conexao, "SELECT doc FROM bdfrota.tbmanprev WHERE idtbmanprev = ? LIMIT 1");
    app_stmt_bind_param($stmtDoc, "s", $idtbmanprev);
    app_stmt_execute($stmtDoc);
    $resDoc = app_stmt_get_result($stmtDoc);
    $rowDoc = app_fetch_assoc($resDoc);
    if (is_array($rowDoc) && isset($rowDoc['doc'])) {
        $nome_final1 = (string)$rowDoc['doc'];
    }
    app_stmt_close($stmtDoc);
}

$arquivo = trim((string)($_FILES['arquivo']['name'] ?? ''));
if ($arquivo !== '') {
    $_UP = [];
    $_UP['pasta'] = '../docs/docmanutencao/';
    $_UP['extensoes'] = ['jpg', 'png', 'gif', 'pdf'];
    $_UP['erros'] = [
        0 => 'Não houve erro',
        1 => 'O arquivo no upload é maior do que o limite do PHP',
        2 => 'O arquivo ultrapassa o limite de tamanho especificado no HTML',
        3 => 'O upload do arquivo foi feito parcialmente',
        4 => 'Não foi feito o upload do arquivo',
    ];

    $erroUpload = (int)($_FILES['arquivo']['error'] ?? 4);
    if ($erroUpload !== 0) {
        $msgErro = $_UP['erros'][$erroUpload] ?? 'Erro desconhecido no upload';
        die("Não foi possível fazer o upload, erro:<br />" . htmlspecialchars($msgErro, ENT_QUOTES, 'UTF-8'));
    }

    $partesNome = explode('.', $arquivo);
    $extensao = strtolower((string)end($partesNome));

    if (!in_array($extensao, $_UP['extensoes'], true)) {
        die("Por favor, envie arquivos com as seguintes extensões: jpg, png, gif ou pdf");
    }

    if (!is_dir($_UP['pasta'])) {
        @mkdir($_UP['pasta'], 0775, true);
    }

    $nome_final = preg_replace('/[^A-Za-z0-9._-]/', '', $placa . '-' . $hojeArquivo . '-' . $manutencao) . '.' . $extensao;
    $tmpName = (string)($_FILES['arquivo']['tmp_name'] ?? '');

    if ($tmpName !== '' && move_uploaded_file($tmpName, $_UP['pasta'] . $nome_final)) {
        $nome_final1 = $_UP['pasta'] . $nome_final;
    } else {
        die("Não foi possível enviar o arquivo, tente novamente");
    }
}

$hodometroNum = sanitizarInteiroSql($hodometro);
$reembolsoAprovNum = sanitizarInteiroSql($reembolsoaprov) ?? 0;
$descontarCondNum = sanitizarInteiroSql($descontarcond) ?? 0;
$numParcNum = sanitizarInteiroSql($numparc);

$dataSql = sanitizarDataSql($data);
$atualizadoEmSql = sanitizarDataSql($atualizadoem);
$dataOcorrenciaSql = sanitizarDataSql($dataocorrencia);
$agendamentoSql = sanitizarDataSql($agendamento);
$prevSaidaSql = sanitizarDataSql($prevsaida);
$dataEntradaSql = sanitizarDataSql($dataentrada);
$dataRetiradaSql = sanitizarDataSql($dataretirada);
$dataVencimentoSql = sanitizarDataSql($datavencimento);
$dataPagamentoSql = sanitizarDataSql($datapagamento);
$dataPrimParcSql = sanitizarDataSql($dataprimparc);
$dataConclusaoSql = sanitizarDataSql($dataconclusao);

$sqlUpdate = "UPDATE bdfrota.tbmanprev SET
    placa = ?,
    data = ?,
    tipo = ?,
    hodometro = ?,
    atualizadoem = ?,
    solicitante = ?,
    status = ?,
    etapa = ?,
    dataocorrencia = ?,
    modelo = ?,
    fornman = ?,
    descricao = ?,
    ccusto = ?,
    oficina = ?,
    dataagendamento = ?,
    prevsaida = ?,
    dataentrada = ?,
    dataretirada = ?,
    tipopagamento = ?,
    reembolsoaprov = ?,
    valorreembolso = ?,
    valoroficina = ?,
    valordesconto = ?,
    valormaoobra = ?,
    valormaterial = ?,
    valortransp = ?,
    outrosvalor = ?,
    descontarcond = ?,
    datavencimento = ?,
    datapagamento = ?,
    formapagam = ?,
    condicaopag = ?,
    numparc = ?,
    valorparcela = ?,
    dataprimparc = ?,
    protocolo = ?,
    dataconclusao = ?,
    placaanterior = ?,
    observacao = ?,
    doc = ?
WHERE idtbmanprev = ?";

$stmtUpd = app_prepare_strict($conexao, $sqlUpdate);
$types = "sssisssssssssssssssisssssssissssissssss";
app_stmt_bind_param(
    $stmtUpd,
    $types,
    $placa,
    $dataSql,
    $manutencao,
    $hodometroNum,
    $atualizadoEmSql,
    $solicitante,
    $status,
    $etapa,
    $dataOcorrenciaSql,
    $modelo,
    $fornman,
    $descricao,
    $ccusto,
    $oficina,
    $agendamentoSql,
    $prevSaidaSql,
    $dataEntradaSql,
    $dataRetiradaSql,
    $tipopagamento,
    $reembolsoAprovNum,
    $valorreembolso,
    $valoroficina,
    $valordesconto,
    $valormaoobra,
    $valormaterial,
    $valortransp,
    $outrosvalor,
    $descontarCondNum,
    $dataVencimentoSql,
    $dataPagamentoSql,
    $formapagam,
    $condicaopag,
    $numParcNum,
    $valorparcela,
    $dataPrimParcSql,
    $protocolo,
    $dataConclusaoSql,
    $placaanterior,
    $observacao,
    $nome_final1,
    $idtbmanprev
);
app_stmt_execute($stmtUpd);
app_stmt_close($stmtUpd);

$acao = 'Editou manutencao';
$tipoLog = 'cadastro';
enviarlognovo($hoje, $acao, '', $matr_autor, $tipoLog, $placa);

$idSafeJs = htmlspecialchars($idtbmanprev, ENT_QUOTES, 'UTF-8');

echo "
  <script language='javascript' type='text/javascript'>
    alert('Manutenção de veículo editada com sucesso.');
    window.open('../../pdf/fpdf/ordemdeservicoget.php?id=" . $idSafeJs . "', '_blank');
    window.location=\"../listagemmanutencaoaberta.php\";
  </script>";
exit;
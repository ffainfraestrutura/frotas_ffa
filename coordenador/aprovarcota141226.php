<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

$data = date('Y-m-d');
include_once "./controleacesso.php";
include_once "../conecta.php";
include_once "../func/log.php";
include_once "../func/consultacartao.php";

header("Content-type: text/html; charset=utf-8");

function normalizarTextoAprovacaoCota($valor)
{
  if ($valor === null) {
    return '';
  }

  $texto = function_exists('')
    ? ((string)$valor)
    : (string)$valor;

  if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
    if (!mb_detect_encoding($texto, 'UTF-8', true)) {
      $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
    }
  }

  return $texto;
}

function parseNumeroDecimalCota($valor)
{
  if ($valor === null || $valor === '') {
    return 0.0;
  }
  if (is_float($valor) || is_int($valor)) {
    return (float)$valor;
  }
  $str = trim((string)$valor);
  if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
    $str = str_replace('.', '', $str);
  }
  $str = str_replace(',', '.', $str);
  return is_numeric($str) ? (float)$str : 0.0;
}
?>

<?php
$matriculaSessao = isset($matricula) ? (string)$matricula : ($_SESSION['matricula'] ?? '');
$matriculaEsc = function_exists('app_escape_string')
  ? app_escape_string($conn, $matriculaSessao)
  : addslashes($matriculaSessao);

// Período da semana
$useg = date('Y-m-d', strtotime('last monday'));
$datam1 = date('Y-m-d', strtotime('-1 day'));

$diaSemanaStr = function_exists('app_strftime') ? strtolower((string)app_strftime('%A')) : strtolower(date('l'));
if ($diaSemanaStr === 'domingo' || $diaSemanaStr === 'sunday') {
  $segunda = date('Y-m-d', strtotime('last monday'));
  $domingo = date('Y-m-d');
} elseif ($diaSemanaStr === 'segunda' || $diaSemanaStr === 'monday') {
  $segunda = date('Y-m-d');
  $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
  $segunda = date('Y-m-d', strtotime('last monday'));
  $domingo = date('Y-m-d', strtotime('next sunday'));
}

$sql2 = "SELECT valor, orcrecebido FROM bdcorp.tbcoord WHERE matricula = '$matriculaEsc' LIMIT 1";
$resultado2 = app_query($conn, $sql2) or die(app_db_error());
$row2 = app_fetch_array($resultado2);

$saldoNum = is_array($row2) ? round(parseNumeroDecimalCota($row2['valor'] ?? ($row2[0] ?? 0)), 2) : 0.0;
$orccompNum = is_array($row2) ? parseNumeroDecimalCota($row2['orcrecebido'] ?? ($row2[1] ?? 0)) : 0.0;

$saldo = number_format($saldoNum, 2, ',', '.');
$orccompCoord = number_format($orccompNum, 2, ',', '.');

$hoje_numero = (int)date('N');
$useg = ($hoje_numero === 1) ? date('Y-m-d') : date('Y-m-d', strtotime('last monday'));
$hoje = date('Y-m-d');

// Centro de custo do coordenador logado
$sql_ccusto_coord = "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matriculaEsc' LIMIT 1";
$resultado_ccusto = app_query($conn, $sql_ccusto_coord) or die(app_db_error());
$row_ccusto = app_fetch_assoc($resultado_ccusto);
$ccusto_coordenador = is_array($row_ccusto) ? trim(normalizarTextoAprovacaoCota($row_ccusto['ccusto'] ?? '')) : '';
$ccustoCoordEsc = function_exists('app_escape_string')
  ? app_escape_string($conn, $ccusto_coordenador)
  : addslashes($ccusto_coordenador);

// Alertas disciplinares por uso indevido
$sql_alert = "SELECT
                  d.nome,
                  DATE_FORMAT(d.data_sol, '%d/%m/%Y') AS data
              FROM bdcorp.tbdisciplina d
              JOIN bdcorp.tbfuncionario f ON f.matricula = d.matricula
              JOIN bdcorp.tbusuario u ON u.matricula = d.matricula
              JOIN bdcorp.tbsupervisor s ON s.matricula = u.idtbsupervisor
              JOIN bdcorp.tbcoord c ON s.idtbcoordenador = c.idtbcoordenador
              JOIN bdcorp.tbfuncionario fc ON fc.matricula = c.matricula
              WHERE d.status = 'Emitida'
                AND c.matricula = '$matriculaEsc'
                AND narrativa LIKE '%USO INDEVIDO%'
                AND motivo = 6
                AND f.status = 'ATIVO'
                AND f.ccusto = fc.ccusto
                AND f.ccusto = '$ccustoCoordEsc'";

$resultado_alert = app_query($conn, $sql_alert) or die(app_db_error());
$alertas = [];
while ($rowAlert = app_fetch_assoc($resultado_alert)) {
  if (is_array($rowAlert)) {
    $alertas[] = [
      'nome' => normalizarTextoAprovacaoCota($rowAlert['nome'] ?? ''),
      'data' => normalizarTextoAprovacaoCota($rowAlert['data'] ?? ''),
    ];
  }
}

// Verifica cota extra indevida do dia
$sqlCotaIndevida = "SELECT 1
                    FROM bdfrota.tbcotaextraindevida ci
                    JOIN bdcorp.tbusuario u ON ci.matricula = u.matricula
                    JOIN bdcorp.tbsupervisor s ON u.idtbsupervisor = s.idtbsupervisor
                    JOIN bdcorp.tbcoord c ON s.idtbcoordenador = c.idtbcoordenador
                    WHERE c.matricula = '$matriculaEsc'
                      AND dataac >= '$data 00:00:00'
                    LIMIT 1";
$resCotaIndevida = app_query($conn, $sqlCotaIndevida) or die(app_db_error());
$temCotaIndevidaHoje = app_num_rows($resCotaIndevida) >= 1;

// Remanejamento semanal por matrícula
$remanejamentoPorMatricula = [];
$sqlRemanejamento = "SELECT
                         matricula,
                         SUM(CASE WHEN tipo = 1 THEN valor ELSE 0 END) AS remanejpositivo,
                         SUM(CASE WHEN tipo = 0 THEN valor ELSE 0 END) AS remanejnegativo,
                         SUM(CASE WHEN tipo = 1 AND perfil_autor = 4 THEN valor ELSE 0 END) AS ffrota
                     FROM bdfrota.tbremanejamento
                     WHERE data_e_hora BETWEEN '$useg 00:00:00' AND '$data 23:59:59'
                     GROUP BY matricula";
$resultadoRemanejamento = app_query($sqlRemanejamento) or die(app_db_error());
while ($rowRemanejamento = app_fetch_assoc($resultadoRemanejamento)) {
  if (is_array($rowRemanejamento)) {
    $matRem = trim(normalizarTextoAprovacaoCota($rowRemanejamento['matricula'] ?? ''));
    if ($matRem !== '') {
      $remanejamentoPorMatricula[$matRem] = $rowRemanejamento;
    }
  }
}

// Pedidos de cota dos técnicos
$sqlPedidos = "SELECT
                   tpt.justificativa,
                   ROUND(tpt.valor, 2) AS valor,
                   tpt.idtbpedidostec,
                   tpt.data,
                   tpt.dir,
                   tpt.kmhodometro,
                   tf.matricula,
                   tf.nome,
                   tf.codempresa,
                   ROUND(ts.saldo, 2) AS saldo,
                   ts.idtbsaldo,
                   ROUND(ts.orcsemanal, 2) AS orcsemanal,
                   ROUND(ts.kmproj, 0) AS kmproj,
                   ROUND(ts.kmosatual, 2) AS kmosatual,
                   ts.slddscnt,
                   ROUND(ts.kmorcsem, 0) AS kmorcsem,
                   ROUND(ts.valoraplicado, 2) AS valoraplicado,
                   ROUND(ts.sldprjtd, 2) AS sldprjtd,
                   ROUND(COALESCE(ts.valorcomb, 0), 2) AS valorcomb,
                   ROUND(COALESCE(tca.total_cota, 0), 2) AS total_cota,
                   v.placa,
                   v.unidade,
                   v.tipovel,
                   tv.km_litro_previsto,
                   tv.descricao,
                   fsup.nome AS nome_supervisor
               FROM bdfrota.tbpedidostec tpt
               JOIN bdcorp.tbusuario tu ON tpt.matricula = tu.matricula
               JOIN bdcorp.tbfuncionario tf ON tu.matricula = tf.matricula
               JOIN bdcorp.tbsupervisor tsup ON tu.idtbsupervisor = tsup.idtbsupervisor
               JOIN bdcorp.tbfuncionario fsup ON tsup.matricula = fsup.matricula
               JOIN bdcorp.tbcoord tc ON tsup.idtbcoordenador = tc.idtbcoordenador
               LEFT JOIN bdfrota.tbsaldo ts ON tu.matricula = ts.matricula
                   AND ts.idtbsaldo = (
                       SELECT ts2.idtbsaldo
                       FROM bdfrota.tbsaldo ts2
                       WHERE ts2.matricula = tu.matricula
                         AND ts2.data >= (
                             SELECT CASE
                                 WHEN WEEKDAY(CURDATE()) = 0 THEN CURDATE()
                                 WHEN WEEKDAY(CURDATE()) = 6 THEN DATE_SUB(CURDATE(), INTERVAL 6 DAY)
                                 ELSE DATE_SUB(CURDATE(), INTERVAL WEEKDAY(CURDATE()) DAY)
                             END
                         )
                       ORDER BY ts2.idtbsaldo DESC
                       LIMIT 1
                   )
               LEFT JOIN (
                   SELECT matricula, SUM(valorinserido) AS total_cota
                   FROM bdfrota.tbcotaextraac
                   WHERE data BETWEEN '$useg 00:00:00' AND '$datam1 23:59:59'
                   GROUP BY matricula
               ) tca ON tca.matricula = tpt.matricula
               JOIN bdfrota.tbveiculo v ON v.matcond = tpt.matricula
               LEFT JOIN bdfrota.tbtipoveiculo tv ON v.tipovel = tv.idtbtipoveiculo
               WHERE tc.matricula = '$matriculaEsc'
                 AND tpt.flag = 0
                 AND tpt.escalonado = 0
                 AND tpt.data >= '$hoje 00:00:00'
                 AND tpt.data <= '$hoje 23:59:59'
                 AND tpt.desctec IS NULL
                 AND tpt.frota <> 1";

$resultadoPedidos = app_query($sqlPedidos) or die(app_db_error());
$linhasTecnicos = [];
$placasExcecaoDevido = ['SQY0I35', 'SQV8G36', 'SQY0I37', 'RKF8H29', 'SQW8G79', 'SQW8G73'];

while ($row = app_fetch_array($resultadoPedidos)) {
  if (!is_array($row)) {
    continue;
  }

  $justificativa = normalizarTextoAprovacaoCota($row['justificativa'] ?? ($row[0] ?? ''));
  $valorPedidoNum = parseNumeroDecimalCota($row['valor'] ?? ($row[1] ?? 0));
  $novoorccomp = number_format($valorPedidoNum, 2, ',', '.');
  $valorpedido = $novoorccomp;
  $id = normalizarTextoAprovacaoCota($row['idtbpedidostec'] ?? ($row[2] ?? ''));
  $dataehora = normalizarTextoAprovacaoCota($row['data'] ?? ($row[3] ?? ''));
  $dirhod = ltrim(normalizarTextoAprovacaoCota($row['dir'] ?? ($row[4] ?? '')), '/');
  $kmhodometro = normalizarTextoAprovacaoCota($row['kmhodometro'] ?? ($row[5] ?? ''));
  $matriculatec = trim(normalizarTextoAprovacaoCota($row['matricula'] ?? ($row[6] ?? '')));
  $nometec = trim(normalizarTextoAprovacaoCota($row['nome'] ?? ($row[7] ?? '')));
  $codempresa = trim(normalizarTextoAprovacaoCota($row['codempresa'] ?? ($row[8] ?? '')));

  $saldotecNum = parseNumeroDecimalCota($row['saldo'] ?? ($row[9] ?? 0));
  $saldotec = number_format($saldotecNum, 2, ',', '.');
  $idtbsaldo = normalizarTextoAprovacaoCota($row['idtbsaldo'] ?? ($row[10] ?? ''));

  $orcsemanalNum = parseNumeroDecimalCota($row['orcsemanal'] ?? ($row[11] ?? 0));
  $orcsemanal = number_format($orcsemanalNum, 2, ',', '.');

  $kmproj = normalizarTextoAprovacaoCota($row['kmproj'] ?? ($row[12] ?? '0'));
  $kmosatual = parseNumeroDecimalCota($row['kmosatual'] ?? ($row[13] ?? 0));
  $valdesc = normalizarTextoAprovacaoCota($row['slddscnt'] ?? ($row[14] ?? ''));
  $kmorcsem = normalizarTextoAprovacaoCota($row['kmorcsem'] ?? ($row[15] ?? '0'));
  $kmsem = $kmorcsem;

  $valoraplicadoNum = parseNumeroDecimalCota($row['valoraplicado'] ?? ($row[16] ?? 0));
  $valoraplicado = number_format($valoraplicadoNum, 2, ',', '.');

  $sldprjtdNum = parseNumeroDecimalCota($row['sldprjtd'] ?? ($row[17] ?? 0));
  $sldprjtd_fmt = number_format($sldprjtdNum, 2, ',', '.');

  $valorcomb_num = parseNumeroDecimalCota($row['valorcomb'] ?? ($row[18] ?? 0));
  $totalextra = parseNumeroDecimalCota($row['total_cota'] ?? ($row[19] ?? 0));
  if ($totalextra < 0) {
    $totalextra = 0.0;
  }

  $placa = strtoupper(trim(normalizarTextoAprovacaoCota($row['placa'] ?? ($row[20] ?? ''))));
  $unidade = trim(normalizarTextoAprovacaoCota($row['unidade'] ?? ($row[21] ?? '')));
  $tipovel_id = trim(normalizarTextoAprovacaoCota($row['tipovel'] ?? ($row[22] ?? '')));
  $km_litro_vc = parseNumeroDecimalCota($row['km_litro_previsto'] ?? ($row[23] ?? 0));
  $tipovel = trim(normalizarTextoAprovacaoCota($row['descricao'] ?? ($row[24] ?? '')));
  $nome_supervisor = trim(normalizarTextoAprovacaoCota($row['nome_supervisor'] ?? ''));

  $nome_supervisor_exibicao = $nome_supervisor;
  if (mb_strlen($nome_supervisor_exibicao, 'UTF-8') > 25) {
    $nome_supervisor_exibicao = mb_substr($nome_supervisor_exibicao, 0, 25, 'UTF-8') . '...';
  }

  // Cálculo de KM Projetado Atual (Cota Semanal 80% + Cota Extra)
  $totcot = $totalextra;
  $orc_inicial_num = $sldprjtdNum;
  $orcsem80 = round($orc_inicial_num * 0.80, 2);
  $total_combustivel_disponivel = $orcsem80 + $totcot;

  $qtd_litros = 0.0;
  if ($valorcomb_num > 0 && $total_combustivel_disponivel > 0) {
    $qtd_litros = $total_combustivel_disponivel / $valorcomb_num;
  }

  if (strtoupper($tipovel) === 'LEVE') {
    $km_litro_vc = (strtoupper($unidade) === 'SP') ? 8.0 : 10.0;
  }

  $km_projetado_atual = 0.0;
  if ($km_litro_vc > 0 && $qtd_litros > 0) {
    $km_projetado_atual = $qtd_litros * $km_litro_vc;
  }

  $km_litro_previsto_fmt = number_format($km_litro_vc, 2, ',', '.');
  $qtd_litros_fmt = number_format($qtd_litros, 2, ',', '.');
  $km_projetado_atual_fmt = number_format($km_projetado_atual, 2, ',', '.');

  // Consulta saldo do cartão
  $saldoct = 0.0;
  $saldocartao = '0,00';
  try {
    $retornoCartao = consultacartao($codempresa, $placa);
    if (isset($resultado_cartao) && is_array($resultado_cartao) && isset($resultado_cartao[$codempresa][$placa]['saldo'])) {
      $saldoct = parseNumeroDecimalCota($resultado_cartao[$codempresa][$placa]['saldo']);
      $saldocartao = number_format($saldoct, 2, ',', '.');
    } elseif (is_numeric(str_replace(',', '.', (string)$retornoCartao))) {
      $saldoct = parseNumeroDecimalCota($retornoCartao);
      $saldocartao = number_format($saldoct, 2, ',', '.');
    } elseif (is_string($retornoCartao) && trim($retornoCartao) !== '') {
      $saldocartao = str_replace('Sem cartão vinculado', 'Sem comunicação', trim(normalizarTextoAprovacaoCota($retornoCartao)));
    }
  } catch (Throwable $e) {
    $saldocartao = 'Erro na consulta';
    $saldoct = 0.0;
    error_log("Erro ao consultar cartão para placa $placa: " . $e->getMessage());
  }

  if ($totalextra > 100) {
    $status = 'Proibido';
  } else {
    $status = 'Devido';
  }

  if (in_array($placa, $placasExcecaoDevido, true)) {
    $status = 'Devido';
  }

  $dadosRemanejamento = $remanejamentoPorMatricula[$matriculatec] ?? null;
  $remanejpositivo = is_array($dadosRemanejamento) ? parseNumeroDecimalCota($dadosRemanejamento['remanejpositivo'] ?? 0) : 0.0;
  $remanejnegativo = is_array($dadosRemanejamento) ? parseNumeroDecimalCota($dadosRemanejamento['remanejnegativo'] ?? 0) : 0.0;
  $saldoremanej = $remanejpositivo - $remanejnegativo;
  $ffrotaNum = is_array($dadosRemanejamento) ? parseNumeroDecimalCota($dadosRemanejamento['ffrota'] ?? 0) : 0.0;
  $ffrota = number_format($ffrotaNum, 2, ',', '.');

  // Centro de custo do técnico e limite máximo
  $matTecEsc = function_exists('app_escape_string')
    ? app_escape_string($conn, $matriculatec)
    : addslashes($matriculatec);
  $sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matTecEsc' LIMIT 1";
  $resultadoaux = app_query($conn, $sqlaux) or die(app_db_error());
  $rowaux = app_fetch_array($resultadoaux);
  $ccustoTec = is_array($rowaux) ? trim(normalizarTextoAprovacaoCota($rowaux['ccusto'] ?? ($rowaux[0] ?? ''))) : '';

  $max = 51.0;
  if (
    stripos($ccustoTec, 'rede externa') !== false ||
    stripos($ccustoTec, 'implanta') !== false ||
    stripos($ccustoTec, 'obra') !== false
  ) {
    $max = 81.0;
  }

  $valtotalind = 0.0;
  $actionAprovacaoIndevido = './justificarcotaindevida.php';
  if ($status === 'Indevido') {
    $segundaEsc = function_exists('app_escape_string') ? app_escape_string($conn, $segunda) : addslashes($segunda);
    $sql6 = "SELECT SUM(valorinserido) AS tot
                 FROM bdfrota.tbcotaextraac
                 WHERE dataaceite >= '$segundaEsc'
                   AND matricula = '$matriculaEsc'
                   AND cota_validade = 1";
    $resultado6 = app_query($conn, $sql6) or die(app_db_error());
    $row6 = app_fetch_array($resultado6);
    $totctxi = is_array($row6) ? parseNumeroDecimalCota($row6['tot'] ?? ($row6[0] ?? 0)) : 0.0;
    $valtotalind = $valorPedidoNum + $totctxi;
    $actionAprovacaoIndevido = ($valtotalind > 150.0)
      ? './control/cotaindevidafrota.php'
      : './justificarcotaindevida.php';
  }

  $linhasTecnicos[] = [
    'id'                         => $id,
    'matriculatec'               => $matriculatec,
    'valor_comunicacao' => $valorPedidoNum,
    'nometec'                    => $nometec,
    'nome_supervisor'            => $nome_supervisor,
    'nome_supervisor_exibicao'   => $nome_supervisor_exibicao,
    'placa'                      => $placa,
    'status'                     => $status,
    'kmhodometro'                => $kmhodometro,
    'dirhod'                     => $dirhod,
    'km_projetado_atual'         => $km_projetado_atual,
    'km_projetado_atual_fmt'     => $km_projetado_atual_fmt,
    'kmosatual'                  => $kmosatual,
    'orcsemanal'                 => $orcsemanal,
    'valoraplicado'              => $valoraplicado,
    'saldoremanej'               => $saldoremanej,
    'ffrota'                     => $ffrota,
    'saldoct'                    => $saldoct,
    'saldocartao'                => $saldocartao,
    'totalextra'                 => $totalextra,
    'dataehora'                  => $dataehora,
    'justificativa'              => $justificativa,
    'novoorccomp'                => $novoorccomp,
    'valorPedidoNum'             => $valorPedidoNum,
    'max'                        => $max,
    'actionAprovacaoIndevido'    => $actionAprovacaoIndevido,
    'idtbsaldo'                  => $idtbsaldo,
    'valdesc'                    => $valdesc,
    'kmproj'                     => $kmproj,
    'kmsem'                      => $kmsem,
    'kmorcsem'                   => $kmorcsem,
  ];
}

// Pedidos de cota dos supervisores
$linhasSupervisores = [];
$sqlCoordId = "SELECT idtbcoordenador FROM bdcorp.tbcoord WHERE matricula = '$matriculaEsc' LIMIT 1";
$resCoordId = app_query($conn, $sqlCoordId) or die(app_db_error());
$rowCoordId = app_fetch_array($resCoordId);
$idtbcoordenador = is_array($rowCoordId) ? trim(normalizarTextoAprovacaoCota($rowCoordId['idtbcoordenador'] ?? ($rowCoordId[0] ?? ''))) : '';
$idCoordEsc = function_exists('app_escape_string') ? app_escape_string($conn, $idtbcoordenador) : addslashes($idtbcoordenador);

if ($idtbcoordenador !== '') {
  $sqlSups = "SELECT a.matricula, a.valor, a.totcotaextra, b.nome, b.codempresa
                FROM bdcorp.tbsupervisor a
                JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                WHERE a.idtbcoordenador = '$idCoordEsc'";
  $resSups = app_query($conn, $sqlSups) or die(app_db_error());

  while ($rowSup = app_fetch_array($resSups)) {
    if (!is_array($rowSup)) {
      continue;
    }
    $matriculasup = trim(normalizarTextoAprovacaoCota($rowSup['matricula'] ?? ($rowSup[0] ?? '')));
    $saldosupNum = parseNumeroDecimalCota($rowSup['valor'] ?? ($rowSup[1] ?? 0));
    $saldosup = number_format($saldosupNum, 2, ',', '.');
    $orccompSupRaw = $rowSup['totcotaextra'] ?? ($rowSup[2] ?? null);
    $orccompSupNum = ($orccompSupRaw === null || $orccompSupRaw === '') ? 0.0 : parseNumeroDecimalCota($orccompSupRaw);
    $orccompSupFmt = number_format($orccompSupNum, 2, ',', '.');
    $nomeSup = trim(normalizarTextoAprovacaoCota($rowSup['nome'] ?? ($rowSup[3] ?? '')));
    $codempSup = trim(normalizarTextoAprovacaoCota($rowSup['codempresa'] ?? ($rowSup[4] ?? '')));

    $matSupEsc = function_exists('app_escape_string') ? app_escape_string($conn, $matriculasup) : addslashes($matriculasup);
    $sqlPedSup = "SELECT justificativa, ROUND(valor, 2) AS valor, idtbpedidossupcota, data
                      FROM bdfrota.tbpedidossupcota
                      WHERE matricula = '$matSupEsc'
                        AND flag = 0";
    $resPedSup = app_query($conn, $sqlPedSup) or die(app_db_error());

    if (app_num_rows($resPedSup) > 0) {
      while ($rowPedSup = app_fetch_array($resPedSup)) {
        if (!is_array($rowPedSup)) {
          continue;
        }
        $justSup = normalizarTextoAprovacaoCota($rowPedSup['justificativa'] ?? ($rowPedSup[0] ?? ''));
        $valPedSupNum = parseNumeroDecimalCota($rowPedSup['valor'] ?? ($rowPedSup[1] ?? 0));
        $novoorcSup = number_format($valPedSupNum, 2, ',', '.');
        $idPedSup = normalizarTextoAprovacaoCota($rowPedSup['idtbpedidossupcota'] ?? ($rowPedSup[2] ?? ''));
        $dataPedSup = normalizarTextoAprovacaoCota($rowPedSup['data'] ?? ($rowPedSup[3] ?? ''));

        $sqlVeicSup = "SELECT placa, unidade FROM bdfrota.tbveiculo WHERE matcond = '$matSupEsc' LIMIT 1";
        $resVeicSup = app_query($conn, $sqlVeicSup) or die(app_db_error());
        $rowVeicSup = app_fetch_array($resVeicSup);
        $placaSup = is_array($rowVeicSup) ? strtoupper(trim(normalizarTextoAprovacaoCota($rowVeicSup['placa'] ?? ($rowVeicSup[0] ?? '')))) : '';

        $sqlRemSup = "SELECT SUM(valor) AS tot
                              FROM bdfrota.tbremanejamento
                              WHERE matricula = '$matSupEsc'
                                AND data_e_hora BETWEEN '$useg 00:00:00' AND '$data 23:59:59'
                                AND tipo = 1
                                AND perfil_autor = 4";
        $resRemSup = app_query($conn, $sqlRemSup) or die(app_db_error());
        $rowRemSup = app_fetch_array($resRemSup);
        $ffrotaSupNum = is_array($rowRemSup) ? parseNumeroDecimalCota($rowRemSup['tot'] ?? ($rowRemSup[0] ?? 0)) : 0.0;
        $ffrotaSup = number_format($ffrotaSupNum, 2, ',', '.');

        $saldocartaoSup = '0,00';
        try {
          $retCartaoSup = consultacartao($codempSup, $placaSup);
          if (is_numeric(str_replace(',', '.', (string)$retCartaoSup))) {
            $saldocartaoSup = number_format(parseNumeroDecimalCota($retCartaoSup), 2, ',', '.');
          } elseif (is_string($retCartaoSup) && trim($retCartaoSup) !== '') {
            $saldocartaoSup = str_replace('Sem cartão vinculado', 'Sem comunicação', trim(normalizarTextoAprovacaoCota($retCartaoSup)));
          }
        } catch (Throwable $e) {
          $saldocartaoSup = 'Erro na consulta';
          error_log("Erro ao consultar cartão para supervisor $matriculasup: " . $e->getMessage());
        }

        $linhasSupervisores[] = [
          'valor_comunicacao' => $valPedSupNum,
          'matriculasup' => $matriculasup,
          'nome'         => $nomeSup,
          'placa'        => $placaSup,
          'saldocartao'  => $saldocartaoSup,
          'ffrota'       => $ffrotaSup,
          'orccomp'      => $orccompSupFmt,
          'dataehora'    => $dataPedSup,
          'justificativa' => $justSup,
          'novoorccomp'  => $novoorcSup,
          'id'           => $idPedSup,
        ];
      }
    }
  }
}
$casosSemComunicacao = [];
foreach ($linhasTecnicos as $linha) {
  if ($linha['saldocartao'] === 'Sem comunicação') $casosSemComunicacao[] = ['origem' => 1, 'tipo_pedido' => 'tecnico', 'id_pedido' => $linha['id'], 'matricula' => $linha['matriculatec'], 'placa' => $linha['placa'], 'valor' => $linha['valor_comunicacao']];
}
foreach ($linhasSupervisores as $linha) {
  if ($linha['saldocartao'] === 'Sem comunicação') $casosSemComunicacao[] = ['origem' => 1, 'tipo_pedido' => 'supervisor', 'id_pedido' => $linha['id'], 'matricula' => $linha['matriculasup'], 'placa' => $linha['placa'], 'valor' => $linha['valor_comunicacao']];
}
// Grava no próprio fluxo, inclusive quando config/queries.php ainda não contém o helper.
$falhaRegistroComunicacao = false;
try {
  foreach (array_chunk($casosSemComunicacao, 500) as $loteComunicacao) {
    $paramsComunicacao = [];
    foreach ($loteComunicacao as $casoComunicacao) {
      $idComunicacao = filter_var($casoComunicacao['id_pedido'], FILTER_VALIDATE_INT);
      if (!$idComunicacao || $idComunicacao < 1 || trim($casoComunicacao['matricula']) === '') {
        throw new UnexpectedValueException('Identificação do pedido sem comunicação incompleta.');
      }
      array_push($paramsComunicacao, $casoComunicacao['tipo_pedido'], $idComunicacao, $casoComunicacao['matricula'], strtoupper(trim($casoComunicacao['placa'])), $casoComunicacao['valor'], $casoComunicacao['origem']);
    }
    $sqlComunicacao = 'INSERT INTO bdfrota.tbpedidos_sem_comunicacao (tipo_pedido, id_pedido, matricula, placa, valor, origem, tratado, data_identificacao, data_conclusao) VALUES '
      . implode(',', array_fill(0, count($loteComunicacao), '(?,?,?,?,?,?,0,CURRENT_TIMESTAMP,NULL)'));
    $stmtComunicacao = $conn->prepare($sqlComunicacao);
    $stmtComunicacao->execute($paramsComunicacao);
  }
} catch (Throwable $erroComunicacao) {
  $falhaRegistroComunicacao = true;
  error_log('Falha ao registrar pedido sem comunicação: ' . $erroComunicacao->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Aprovação de Cota" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Aprovação de Cota | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <style>
    html,
    body {
      background-color: #f4f6f9;
      overflow-x: hidden;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    #layoutSidenav_content,
    #layoutSidenav_content main,
    .page-wrapper,
    .page-header-card,
    .card-custom,
    .card-body,
    .row>[class*="col-"] {
      min-width: 0;
      box-sizing: border-box;
    }

    .page-wrapper {
      width: 100%;
      margin: 0 auto;
    }

    .page-header-card {
      width: 100%;
      background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
      color: #ffffff;
      border-radius: 12px;
      padding: 1.15rem 1.25rem;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    @media (min-width: 768px) {
      .page-header-card {
        padding: 1.5rem 2rem;
      }
    }

    .card-custom {
      width: 100%;
      border: none;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.9rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    .datatable-container,
    .dataTables_wrapper {
      width: 100%;
      min-width: 0;
    }

    #datatablesSimple,
    #datatablesSimple2 {
      font-size: 0.82rem;
      width: 100%;
    }

    .dataTables_scroll {
      width: 100%;
    }

    .dataTables_scrollHead,
    .dataTables_scrollBody {
      box-sizing: border-box;
    }

    .dataTables_scrollHeadInner {
      box-sizing: border-box;
    }

    .dataTables_scrollHeadInner table,
    .dataTables_scrollBody table {
      margin-top: 0 !important;
      margin-bottom: 0 !important;
    }

    #datatablesSimple th,
    #datatablesSimple td,
    #datatablesSimple2 th,
    #datatablesSimple2 td {
      vertical-align: middle;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }
    }

    .col-justificativa {
      font-size: 0.78rem;
      min-width: 160px;
      max-width: 260px;
      white-space: normal;
      word-break: break-word;
    }

    #datatablesSimple .col-justificativa-tecnico {
      font-size: 0.78rem;
      max-width: 260px;
      white-space: normal;
      overflow-wrap: anywhere;
    }

    .input-valor {
      min-width: 120px;
      width: 135px;
    }
  </style>

  <script>
    function submitApproval(button) {
      if (!button || button.disabled) {
        return false;
      }

      const form = button.closest('form');

      if (!form) {
        alert('Formulário de aprovação não encontrado.');
        return false;
      }

      button.disabled = true;
      button.innerHTML = 'Processando...';

      // Envio tradicional: o navegador navega para o backend.
      HTMLFormElement.prototype.submit.call(form);

      return false;
    }

    function formatarMoeda(input) {
      if (!input) return;
      let v = String(input.value || '').replace(/\D/g, '');
      if (v === '') {
        input.value = '';
        return;
      }
      v = (Number(v) / 100).toFixed(2);
      v = v.replace('.', ',');
      v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
      input.value = v;
    }
  </script>
</head>

<body class="sb-nav-fixed vsc-initialized">
  <?php include_once "../menu.php"; ?>
  <?php
  $retornoAprovacaoCota = $_SESSION['retorno_aprovacao_cota'] ?? null;
  unset($_SESSION['retorno_aprovacao_cota']);

  if (is_array($retornoAprovacaoCota)):
    $tiposPermitidos = ['success', 'error', 'warning', 'info', 'question'];

    $tipoAlerta = $retornoAprovacaoCota['tipo'] ?? 'error';

    if ($tipoAlerta === 'danger') {
      $tipoAlerta = 'error';
    }

    if (!in_array($tipoAlerta, $tiposPermitidos, true)) {
      $tipoAlerta = 'error';
    }

    $mensagemAlerta = $retornoAprovacaoCota['mensagem'] ?? 'Ocorreu um erro.';
  ?>

    <script>
      document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
          icon: <?= json_encode($tipoAlerta) ?>,
          title: <?= json_encode(
                    $tipoAlerta === 'success' ? 'Sucesso!' : 'Atenção!',
                    JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                  ) ?>,
          text: <?= json_encode(
                  $mensagemAlerta,
                  JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
                ) ?>,
          confirmButtonText: 'OK',
          confirmButtonColor: '#3085d6',
          timer: 6000,
          timerProgressBar: true
        });
      });
    </script>

  <?php endif; ?>
  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <?php if ($falhaRegistroComunicacao): ?>
                <div class="alert alert-warning" role="alert">Não foi possível registrar os pedidos sem comunicação. Verifique a tabela de ocorrências.</div>
              <?php endif; ?>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fa-solid fa-gas-pump me-2"></i>Aprovação de Cota
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Saldo atual: <strong>R$ <?= htmlspecialchars($saldo, ENT_QUOTES, 'UTF-8') ?></strong>
              </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
              <?php if ($temCotaIndevidaHoje): ?>
                <a href="../cotasdescontosup.php" class="btn btn-warning mobile-touch-btn px-3" title="Cotas extras indevidas">
                  <i class="fa-solid fa-envelope"></i>
                  <span>Cota Extra Indevida</span>
                </a>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Técnicos -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fa-solid fa-users me-2 text-primary"></i>Técnicos
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="datatable-container">
                <table id="datatablesSimple" class="table table-striped table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Sel.</th>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Supervisor</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Status</th>
                      <th class="text-nowrap">Hodômetro</th>
                      <th class="text-nowrap">Foto Hodômetro</th>
                      <th class="text-nowrap">KM Proj. Atual</th>
                      <th class="text-nowrap">KM Trab.</th>
                      <th class="text-nowrap">Orç. Semanal</th>
                      <th class="text-nowrap">Valor Aplicado</th>
                      <th class="text-nowrap">Sld. Remanej.</th>
                      <th class="text-nowrap">Fd. Frota</th>
                      <th class="text-nowrap">Sld. Cartão</th>
                      <th class="text-nowrap">Tot. Extra</th>
                      <th class="text-nowrap">Data</th>
                      <th class="text-nowrap">Justificativa</th>
                      <th class="text-nowrap">Solicitação</th>
                      <th class="text-nowrap">Ações / Novo Valor</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($linhasTecnicos as $tec): ?>
                      <?php
                      $idSafe = htmlspecialchars($tec['id'], ENT_QUOTES, 'UTF-8');
                      $matTecSafe = htmlspecialchars($tec['matriculatec'], ENT_QUOTES, 'UTF-8');
                      $nomeTecSafe = htmlspecialchars($tec['nometec'], ENT_QUOTES, 'UTF-8');
                      $supTitleSafe = htmlspecialchars($tec['nome_supervisor'], ENT_QUOTES, 'UTF-8');
                      $supDispSafe = htmlspecialchars($tec['nome_supervisor_exibicao'], ENT_QUOTES, 'UTF-8');
                      $placaSafe = htmlspecialchars($tec['placa'], ENT_QUOTES, 'UTF-8');
                      $statusSafe = htmlspecialchars($tec['status'], ENT_QUOTES, 'UTF-8');
                      $hodoSafe = htmlspecialchars($tec['kmhodometro'], ENT_QUOTES, 'UTF-8');
                      $dirHodSafe = htmlspecialchars($tec['dirhod'], ENT_QUOTES, 'UTF-8');
                      $kmProjAtuSafe = htmlspecialchars($tec['km_projetado_atual_fmt'], ENT_QUOTES, 'UTF-8');
                      $kmOsSafe = htmlspecialchars((string)$tec['kmosatual'], ENT_QUOTES, 'UTF-8');
                      $orcSemSafe = htmlspecialchars($tec['orcsemanal'], ENT_QUOTES, 'UTF-8');
                      $valAplSafe = htmlspecialchars($tec['valoraplicado'], ENT_QUOTES, 'UTF-8');
                      $sldRemFmt = htmlspecialchars(number_format((float)$tec['saldoremanej'], 2, ',', '.'), ENT_QUOTES, 'UTF-8');
                      $ffrotaSafe = htmlspecialchars($tec['ffrota'], ENT_QUOTES, 'UTF-8');
                      $sldCartSafe = htmlspecialchars($tec['saldocartao'], ENT_QUOTES, 'UTF-8');
                      $totExtFmt = htmlspecialchars(number_format((float)$tec['totalextra'], 2, ',', '.'), ENT_QUOTES, 'UTF-8');
                      $totExtRawSafe = htmlspecialchars((string)$tec['totalextra'], ENT_QUOTES, 'UTF-8');
                      $dataHoraSafe = htmlspecialchars($tec['dataehora'], ENT_QUOTES, 'UTF-8');
                      $justSafe = htmlspecialchars($tec['justificativa'], ENT_QUOTES, 'UTF-8');
                      $novoOrcSafe = htmlspecialchars($tec['novoorccomp'], ENT_QUOTES, 'UTF-8');
                      $idtbsaldoSafe = htmlspecialchars($tec['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                      $valDescSafe = htmlspecialchars($tec['valdesc'], ENT_QUOTES, 'UTF-8');
                      $kmProjSafe = htmlspecialchars($tec['kmproj'], ENT_QUOTES, 'UTF-8');
                      $kmSemSafe = htmlspecialchars($tec['kmsem'], ENT_QUOTES, 'UTF-8');
                      $kmOrcSemSafe = htmlspecialchars($tec['kmorcsem'], ENT_QUOTES, 'UTF-8');

                      $statusClass = '';
                      if ($tec['status'] === 'Devido') {
                        $statusClass = 'text-success fw-semibold';
                      } elseif ($tec['status'] === 'Indevido') {
                        $statusClass = 'text-warning fw-semibold';
                      } elseif ($tec['status'] === 'Proibido') {
                        $statusClass = 'text-danger fw-semibold';
                      }

                      $kmTrabClass = (($tec['km_projetado_atual'] * 0.75) > $tec['kmosatual'])
                        ? 'bg-danger text-white'
                        : 'bg-success text-white';

                      $cartaoClass = ($tec['saldoct'] >= 40)
                        ? 'bg-danger text-white'
                        : 'bg-success text-white';

                      $excedeLimite = ($tec['valorPedidoNum'] > $tec['max']);
                      $actionAprov = ($tec['status'] === 'Indevido')
                        ? $tec['actionAprovacaoIndevido']
                        : './control/aprovarcota.php';
                      $actionAprovSafe = htmlspecialchars($actionAprov, ENT_QUOTES, 'UTF-8');
                      $placeholderValor = ($tec['status'] === 'Indevido')
                        ? 'R$ ' . $tec['novoorccomp']
                        : 'Insira novo valor';
                      $placeholderValorSafe = htmlspecialchars($placeholderValor, ENT_QUOTES, 'UTF-8');
                      ?>
                      <tr>
                        <td class="text-nowrap text-center">
                          <input type="radio" name="idtbpedido" id="ped_<?= $idSafe ?>" value="<?= $idSafe ?>" class="form-check-input" />
                        </td>
                        <td class="text-nowrap"><?= $matTecSafe ?></td>
                        <td class="text-nowrap"><?= $nomeTecSafe ?></td>
                        <td class="text-nowrap" title="<?= $supTitleSafe ?>"><?= $supDispSafe ?></td>
                        <td class="text-nowrap"><?= $placaSafe ?></td>
                        <td class="text-nowrap <?= $statusClass ?>"><?= $statusSafe ?></td>
                        <td class="text-nowrap"><?= $hodoSafe ?></td>
                        <td class="text-nowrap text-center">
                          <?php if ($tec['dirhod'] !== ''): ?>
                            <a href="../<?= $dirHodSafe ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-secondary mobile-touch-btn px-2" title="Ver foto do hodômetro">
                              <i class="fa-solid fa-eye"></i>
                            </a>
                          <?php else: ?>
                            <span class="text-muted small">-</span>
                          <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= $kmProjAtuSafe ?></td>
                        <td class="text-nowrap <?= $kmTrabClass ?>"><?= $kmOsSafe ?></td>
                        <td class="text-nowrap">R$ <?= $orcSemSafe ?></td>
                        <td class="text-nowrap">R$ <?= $valAplSafe ?></td>
                        <td class="text-nowrap">R$ <?= $sldRemFmt ?></td>
                        <td class="text-nowrap">R$ <?= $ffrotaSafe ?></td>
                        <td class="text-nowrap <?= $cartaoClass ?>">R$ <?= $sldCartSafe ?></td>
                        <td class="text-nowrap">R$ <?= $totExtFmt ?></td>
                        <td class="text-nowrap"><?= $dataHoraSafe ?></td>
                        <td class="col-justificativa-tecnico"><?= $justSafe ?></td>
                        <td class="text-nowrap">R$ <?= $novoOrcSafe ?></td>
                        <td class="text-nowrap">
                          <div class="d-flex align-items-center gap-2">
                            <?php if ($excedeLimite): ?>
                              <form action="./control/escalonarpedido.php" method="post" class="d-flex align-items-center gap-1 m-0">
                                <button type="button" onclick="return submitApproval(this);" class="btn btn-warning mobile-touch-btn px-2">
                                  Escalonar
                                </button>
                                <input type="hidden" name="orcpedido" value="<?= $novoOrcSafe ?>" />
                                <input type="hidden" name="matriculatec" value="<?= $matTecSafe ?>" />
                                <input type="hidden" name="decisao" value="2" />
                                <input type="hidden" name="id" value="<?= $idSafe ?>" />
                                <input type="hidden" name="idtbsaldo" value="<?= $idtbsaldoSafe ?>" />
                                <input type="hidden" name="valor_ant" value="<?= $sldCartSafe ?>" />
                                <input type="hidden" name="valor_desc" value="<?= $valDescSafe ?>" />
                                <input type="hidden" name="orcsem" value="<?= $orcSemSafe ?>" />
                                <input type="hidden" name="kmproj" value="<?= $kmProjSafe ?>" />
                                <input type="hidden" name="kmos" value="<?= $kmOsSafe ?>" />
                                <input type="hidden" name="kmsem" value="<?= $kmSemSafe ?>" />
                                <input type="hidden" name="totextra" value="<?= $totExtRawSafe ?>" />
                                <input type="hidden" name="kmprojini" value="<?= $kmOrcSemSafe ?>" />
                                <input type="hidden" name="orcsematu" value="<?= $valAplSafe ?>" />
                                <input type="hidden" name="tipocota" value="0" />
                                <input type="hidden" name="dataplantao" value="" />
                              </form>
                            <?php else: ?>
                              <form action="<?= $actionAprovSafe ?>" method="post" class="d-flex align-items-center gap-1 m-0">
                                <input type="text"
                                  class="form-control mobile-touch-input"
                                  name="valor"
                                  inputmode="decimal"
                                  placeholder="<?= $placeholderValorSafe ?>"
                                  style="min-width: 120px; width: 130px;"
                                  oninput="formatarMoeda(this)" />
                                <button type="button"
                                  onclick="return submitApproval(this);"
                                  class="btn btn-outline-success mobile-touch-btn px-2"
                                  title="Aprovar pedido (com ou sem alteração de valor)">
                                  <span class="material-symbols-outlined">done</span>
                                </button>
                                <input type="hidden" name="orcpedido" value="<?= $novoOrcSafe ?>" />
                                <input type="hidden" name="matriculatec" value="<?= $matTecSafe ?>" />
                                <input type="hidden" name="decisao" value="2" />
                                <input type="hidden" name="id" value="<?= $idSafe ?>" />
                                <input type="hidden" name="idtbsaldo" value="<?= $idtbsaldoSafe ?>" />
                                <input type="hidden" name="valor_ant" value="<?= $sldCartSafe ?>" />
                                <input type="hidden" name="valor_desc" value="<?= $valDescSafe ?>" />
                                <input type="hidden" name="orcsem" value="<?= $orcSemSafe ?>" />
                                <input type="hidden" name="kmproj" value="<?= $kmProjSafe ?>" />
                                <input type="hidden" name="kmos" value="<?= $kmOsSafe ?>" />
                                <input type="hidden" name="kmsem" value="<?= $kmSemSafe ?>" />
                                <input type="hidden" name="totextra" value="<?= $totExtRawSafe ?>" />
                                <input type="hidden" name="kmprojini" value="<?= $kmOrcSemSafe ?>" />
                                <input type="hidden" name="orcsematu" value="<?= $valAplSafe ?>" />
                                <input type="hidden" name="tipocota" value="0" />
                                <input type="hidden" name="dataplantao" value="" />
                              </form>
                            <?php endif; ?>

                            <form action="./control/aprovarcota.php" method="post" class="m-0">
                              <button type="button"
                                onclick="return submitApproval(this);"
                                class="btn btn-outline-danger mobile-touch-btn px-2"
                                title="Negar pedido de cota">
                                <span class="material-symbols-outlined">close</span>
                              </button>
                              <input type="hidden" name="matriculatec" value="<?= $matTecSafe ?>" />
                              <input type="hidden" name="decisao" value="1" />
                              <input type="hidden" name="id" value="<?= $idSafe ?>" />
                              <input type="hidden" name="idtbsaldo" value="<?= $idtbsaldoSafe ?>" />
                              <input type="hidden" name="tipocota" value="0" />
                            </form>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Card Supervisores -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fa-solid fa-user-tie me-2 text-primary"></i>Supervisores
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="datatable-container">
                <table id="datatablesSimple2" class="table table-striped table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Sld. Cartão</th>
                      <th class="text-nowrap">Fd. Frota</th>
                      <th class="text-nowrap">Tot. Extra</th>
                      <th class="text-nowrap">Data e Hora</th>
                      <th class="text-nowrap">Justificativa</th>
                      <th class="text-nowrap">Solicitação</th>
                      <th class="text-nowrap">Ações / Novo Valor</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($linhasSupervisores as $sup): ?>
                      <?php
                      $matSupSafe = htmlspecialchars($sup['matriculasup'], ENT_QUOTES, 'UTF-8');
                      $nomeSupSafe = htmlspecialchars($sup['nome'], ENT_QUOTES, 'UTF-8');
                      $placaSupSafe = htmlspecialchars($sup['placa'], ENT_QUOTES, 'UTF-8');
                      $sldCartSupSafe = htmlspecialchars($sup['saldocartao'], ENT_QUOTES, 'UTF-8');
                      $ffrotaSupSafe = htmlspecialchars($sup['ffrota'], ENT_QUOTES, 'UTF-8');
                      $orcCompSupSafe = htmlspecialchars($sup['orccomp'], ENT_QUOTES, 'UTF-8');
                      $dataSupSafe = htmlspecialchars($sup['dataehora'], ENT_QUOTES, 'UTF-8');
                      $justSupSafe = htmlspecialchars($sup['justificativa'], ENT_QUOTES, 'UTF-8');
                      $novoOrcSupSafe = htmlspecialchars($sup['novoorccomp'], ENT_QUOTES, 'UTF-8');
                      $idSupSafe = htmlspecialchars($sup['id'], ENT_QUOTES, 'UTF-8');
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= $matSupSafe ?></td>
                        <td class="text-nowrap"><?= $nomeSupSafe ?></td>
                        <td class="text-nowrap"><?= $placaSupSafe ?></td>
                        <td class="text-nowrap"><?= $sldCartSupSafe ?></td>
                        <td class="text-nowrap">R$ <?= $ffrotaSupSafe ?></td>
                        <td class="text-nowrap">R$ <?= $orcCompSupSafe ?></td>
                        <td class="text-nowrap"><?= $dataSupSafe ?></td>
                        <td class="col-justificativa"><?= $justSupSafe ?></td>
                        <td class="text-nowrap">R$ <?= $novoOrcSupSafe ?></td>
                        <td class="text-nowrap">
                          <div class="d-flex align-items-center gap-2">
                            <form action="./control/aprovarcotasupervisor.php" method="post" class="d-flex align-items-center gap-1 m-0">
                              <input type="text"
                                class="form-control mobile-touch-input input-valor"
                                placeholder="Novo valor (opcional)"
                                name="valor"
                                inputmode="decimal"
                                oninput="formatarMoeda(this)" />
                              <button type="button"
                                onclick="return submitApproval(this);"
                                class="btn btn-outline-success mobile-touch-btn px-2"
                                title="Aprovar pedido (com ou sem alteração de valor)">
                                <span class="material-symbols-outlined">done</span>
                              </button>
                              <input type="hidden" name="orcpedido" value="<?= $novoOrcSupSafe ?>" />
                              <input type="hidden" name="matriculasup" value="<?= $matSupSafe ?>" />
                              <input type="hidden" name="decisao" value="2" />
                              <input type="hidden" name="id" value="<?= $idSupSafe ?>" />
                              <input type="hidden" name="valor_ant" value="<?= $sldCartSupSafe ?>" />
                              <input type="hidden" name="tipocota" value="0" />
                              <input type="hidden" name="dataplantao" value="0" />
                            </form>

                            <form action="./control/aprovarcotasupervisor.php" method="post" class="m-0">
                              <button type="button"
                                onclick="return submitApproval(this);"
                                class="btn btn-outline-danger mobile-touch-btn px-2"
                                title="Negar pedido de cota">
                                <span class="material-symbols-outlined">close</span>
                              </button>
                              <input type="hidden" name="matriculasup" value="<?= $matSupSafe ?>" />
                              <input type="hidden" name="decisao" value="1" />
                              <input type="hidden" name="id" value="<?= $idSupSafe ?>" />
                              <input type="hidden" name="tipocota" value="0" />
                            </form>
                          </div>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </div>
      </div>
    </main>

    <!-- Modal Alerta Disciplinar -->
    <div class="modal fade" id="modalAlerta" tabindex="-1" aria-labelledby="modalAlertaLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
          <div class="modal-header bg-danger text-white">
            <h5 class="modal-title" id="modalAlertaLabel">
              <i class="fa-solid fa-triangle-exclamation me-2"></i>Atenção
            </h5>
            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
          </div>
          <div class="modal-body" id="modalAlertaBody"></div>
          <div class="modal-footer">
            <button type="button" class="btn btn-primary mobile-touch-btn px-4" data-bs-dismiss="modal">Entendi</button>
          </div>
        </div>
      </div>
    </div>

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-3 px-md-4">
        <div class="page-wrapper d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

  <script>
    document.addEventListener("DOMContentLoaded", function() {
      const alertas = <?php echo json_encode($alertas, JSON_UNESCAPED_UNICODE); ?>;
      const modalEl = document.getElementById("modalAlerta");
      const bodyEl = document.getElementById("modalAlertaBody");

      if (Array.isArray(alertas) && alertas.length > 0 && modalEl && bodyEl && typeof bootstrap !== "undefined") {
        let index = 0;

        function mostrarProximoAlerta() {
          if (index >= alertas.length) return;

          const alerta = alertas[index] || {};
          const nomeSafe = String(alerta.nome || "").replace(/</g, "&lt;").replace(/>/g, "&gt;");
          bodyEl.innerHTML =
            "Foi identificado que uma medida disciplinar por <b>USO INDEVIDO</b> foi atribuída ao colaborador <b>" +
            nomeSafe +
            "</b>.<br>Por favor, compareça no departamento pessoal junto ao colaborador.";

          const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
          modal.show();

          modalEl.addEventListener("hidden.bs.modal", function handler() {
            index++;
            modalEl.removeEventListener("hidden.bs.modal", handler);
            mostrarProximoAlerta();
          });
        }

        mostrarProximoAlerta();
      }
    });

    function obterPedidoSelecionado() {
      const radios = document.getElementsByName("idtbpedido");
      for (let i = 0; i < radios.length; i++) {
        if (radios[i].checked) {
          return radios[i].value;
        }
      }
      return "";
    }

    function submeterAcaoPedido(urlDestino, aguardarRelatorio) {
      const idSelecionado = obterPedidoSelecionado();
      if (!idSelecionado) {
        alert("Selecione um item antes de continuar");
        return;
      }

      const form = document.createElement("form");
      form.method = "post";
      form.action = urlDestino;
      form.target = "_blank";

      const input = document.createElement("input");
      input.type = "hidden";
      input.name = "idtbpedido";
      input.value = idSelecionado;

      form.appendChild(input);
      document.body.appendChild(form);
      form.submit();
      form.remove();

      if (aguardarRelatorio) {
        alert("Relatório está sendo gerado, por favor, aguarde");
      }
    }

    function endOS() {
      submeterAcaoPedido("../../frotas/detalhes-kmoscotaind-sup.php", false);
    }

    function endGPS() {
      submeterAcaoPedido("https://ffa.painel-telecom.com:4545/gerarelgpsrodado-sup.php", true);
    }

    function endAniel() {
      submeterAcaoPedido("../../frotas/detalhes-endcasa-sup.php", false);
    }

    function extratoKmProj() {
      submeterAcaoPedido("../../frotas/detalhes-extratokmproj-sup.php", false);
    }

    function enderecoForaTOA() {
      submeterAcaoPedido("../../frotas/detalhes-enderecoforatoa-sup.php", false);
    }

    $(document).ready(function() {
      if ($.fn.DataTable) {
        const configuracaoTabela = {
          scrollX: true,
          autoWidth: true,
          responsive: false,
          language: {
            url: "https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json",
            emptyTable: "Sem dados"
          },
          initComplete: function() {
            const tabela = this.api();

            // Recalcula as larguras após a criação do cabeçalho separado.
            // O pequeno atraso permite que o navegador conclua o layout da tabela.
            setTimeout(function() {
              tabela.columns.adjust().draw(false);
            }, 100);
          }
        };

        const configuracaoTecnicos = $.extend(true, {}, configuracaoTabela, {
          autoWidth: true
        });

        const configuracaoSupervisores = $.extend(true, {}, configuracaoTabela, {
          autoWidth: false
        });

        const tabelaTecnicos = $("#datatablesSimple").DataTable(configuracaoTecnicos);
        const tabelaSupervisores = $("#datatablesSimple2").DataTable(configuracaoSupervisores);

        // Mantém cabeçalho e corpo alinhados quando a janela muda de tamanho.
        let ajusteTabelas;
        let larguraJanela = window.innerWidth;
        $(window).on("resize", function() {
          // O teclado mobile muda a altura; redesenhar aqui pode remover o foco do campo.
          if (window.innerWidth === larguraJanela) return;
          larguraJanela = window.innerWidth;
          clearTimeout(ajusteTabelas);
          ajusteTabelas = setTimeout(function() {
            tabelaTecnicos.columns.adjust().draw(false);
            tabelaSupervisores.columns.adjust().draw(false);
          }, 150);
        });

        // Ajuste adicional quando todos os recursos da página estiverem carregados.
        $(window).on("load", function() {
          tabelaTecnicos.columns.adjust().draw(false);
          tabelaSupervisores.columns.adjust().draw(false);
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
</body>

</html>
<!--  -->
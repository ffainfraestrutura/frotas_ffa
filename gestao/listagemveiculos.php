<?php
date_default_timezone_set('America/Sao_Paulo');
// Defina o tempo de vida da sessão para 2 horas
$lifetime = 7200;

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$hoje = date('Y-m-d H:i:s');

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
  echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
  exit;
} elseif ($perfil <> '4' && $perfil <> '5' && $perfil <> '11') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  exit;
}

$matriculasRestritas = ['160030','501285', '410039', '411425', '003931'];
$npode = in_array((string)$matricula1, $matriculasRestritas, true) ? 'nao' : '';

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTexto($valor)
{
  if ($valor === null) {
    return '';
  }

  $texto = (string)$valor;

  if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
    if (!mb_detect_encoding($texto, 'UTF-8', true)) {
      $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
    }
  }

  $dicionario = [
    'Ã¡' => 'á',
    'Ã¢' => 'â',
    'Ã£' => 'ã',
    'Ã¤' => 'ä',
    'Ãª' => 'ê',
    'Ã©' => 'é',
    'Ã¨' => 'è',
    'Ã­' => 'í',
    'Ã¬' => 'ì',
    'Ã³' => 'ó',
    'Ã´' => 'ô',
    'Ãµ' => 'õ',
    'Ã¶' => 'ö',
    'Ãº' => 'ú',
    'Ã¼' => 'ü',
    'Ã§' => 'ç',
    'Ã' => 'Á',
    'Ã‚' => 'Â',
    'Ãƒ' => 'Ã',
    'Ã„' => 'Ä',
    'Ã‰' => 'É',
    'ÃŠ' => 'Ê',
    'Ã' => 'Í',
    'Ã“' => 'Ó',
    'Ã”' => 'Ô',
    'Ã•' => 'Õ',
    'Ãš' => 'Ú',
    'Ãœ' => 'Ü',
    'Ã‡' => 'Ç',
    'Ã±' => 'ñ',
    'Ã‘' => 'Ñ',
    'ÃƒÂ‡' => 'Ç',
    'ÃƒÂƒ' => 'Ã',
    'ÃƒÂ“' => 'Ó',
    'ÃƒÂ‰' => 'É',
    'Âº' => 'º',
    'Âª' => 'ª',
    'Â°' => '°',
    'Â' => ''
  ];

  return strtr($texto, $dicionario);
}

$statusa = trim((string)($_POST['statusa'] ?? ''));
$statusi = trim((string)($_POST['statusi'] ?? ''));
$anoMovimentacao = trim((string)($_POST['ano_movimentacao'] ?? ''));
if (!preg_match('/^[0-9]{4}$/', $anoMovimentacao) || (int)$anoMovimentacao < 1000 || (int)$anoMovimentacao > 9998) $anoMovimentacao = '';
$vinculoCondutor = (string)($_POST['vinculo_condutor'] ?? '');
if (!in_array($vinculoCondutor, ['com', 'sem'], true)) $vinculoCondutor = '';


$filtrosAplicados = ($_POST['aplicar_filtros'] ?? '') === '1';

$unidade = strtoupper(trim((string)($_POST['unidade'] ?? '')));
$ufs = ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'];
$ufFiltro = strtoupper(trim((string)($_POST['uf'] ?? '')));
if (!in_array($ufFiltro, $ufs, true)) $ufFiltro = '';

$unidadef = $unidade !== '' ? $unidade : 'TODOS';

// Última importação de excel de veículos
$sqlb = "SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog WHERE acao = 'Importou excel de veiculos' AND mat_autor <> '003535'";
$resultadob = app_query($conexao, $sqlb) or die(app_db_error($conexao));
$rowb = app_fetch_array($resultadob, PDO::FETCH_ASSOC);
$maxidb = is_array($rowb) ? trim((string)($rowb['idtblog'] ?? '')) : '';

$autor1 = '';
$datahr = '';
$nomed = '';

if ($maxidb !== '') {
  $maxidbEsc = addslashes($maxidb);
  $sql8 = "SELECT mat_autor, data_e_hora FROM bdfrota.tblog WHERE idtblog = '$maxidbEsc' LIMIT 1";
  $resultado8 = app_query($conexao, $sql8) or die(app_db_error($conexao));
  $row8 = app_fetch_array($resultado8, PDO::FETCH_ASSOC);

  if (is_array($row8)) {
    $autor1 = trim((string)($row8['mat_autor'] ?? ''));
    $datahrRaw = trim((string)($row8['data_e_hora'] ?? ''));
    if ($datahrRaw !== '' && $datahrRaw !== '0000-00-00 00:00:00') {
      $dtImp = DateTime::createFromFormat('Y-m-d H:i:s', $datahrRaw);
      $datahr = ($dtImp !== false) ? $dtImp->format('d/m/Y H:i:s') : $datahrRaw;
    }
  }

  if ($autor1 !== '') {
    $autor1Esc = addslashes($autor1);
    $sql6 = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$autor1Esc' LIMIT 1";
    $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
    $row6 = app_fetch_array($resultado6, PDO::FETCH_ASSOC);
    $nomed = is_array($row6) ? normalizarTexto($row6['nome'] ?? '') : '';
  }
}

$in = "('1241','1767','1764','1765', '1893', '1894', '1895', '1896')";

// Anos presentes na última movimentação dos veículos visíveis.
$anosMovimentacao = [];
$resultadoAnos = app_query($conexao, "SELECT DISTINCT SUBSTR(datamovimentacao, 1, 4) AS ano FROM bdfrota.tbveiculo WHERE visivel = 1 AND idtbveiculo NOT IN $in AND datamovimentacao IS NOT NULL ORDER BY ano DESC");
while ($rowAno = app_fetch_array($resultadoAnos, PDO::FETCH_ASSOC)) {
  $ano = (string)($rowAno['ano'] ?? '');
  if (preg_match('/^[0-9]{4}$/', $ano) && (int)$ano >= 1000 && (int)$ano <= 9998) $anosMovimentacao[] = $ano;
}


// Bases de gestão disponíveis
$basesOptions = [];
$sqlBases = "SELECT basegestao, MIN(unidade) AS unidade
FROM bdfrota.tbveiculo
WHERE basegestao IS NOT NULL
  AND basegestao <> ''
GROUP BY basegestao
ORDER BY basegestao;";
$resultadoBases = app_query($conexao, $sqlBases) or die(app_db_error($conexao));
$totalbase = 0;

while ($rowBase = app_fetch_array($resultadoBases, PDO::FETCH_ASSOC)) {
  if (!is_array($rowBase)) {
    continue;
  }
  $totalbase++;
  $bgVal = normalizarTexto(trim((string)($rowBase['basegestao'] ?? '')));
  $unidVal = strtoupper(trim((string)($rowBase['unidade'] ?? '')));
  $checkedVal = trim((string)($_POST['basegestao' . $totalbase] ?? ''));
  if ($bgVal !== '') {
    $basesOptions[] = [
      'idx'     => $totalbase,
      'base'    => $bgVal,
      'unidade' => $unidVal,
      'checked' => ($checkedVal !== '' && $bgVal === $checkedVal),
    ];
  }
}

// Acrescenta as bases de SC sem duplicar as opções vindas do banco.
foreach (['ITAJAI', 'BLUMENAU'] as $baseSc) {
  $basesExistentes = array_map(static fn($item) => strtoupper(trim($item['base'])), $basesOptions);
  if (!in_array($baseSc, $basesExistentes, true)) {
    $totalbase++;
    $basesOptions[] = [
      'idx' => $totalbase, 'base' => $baseSc, 'unidade' => 'SC',
      'checked' => (($_POST['basegestao' . $totalbase] ?? '') === $baseSc),
    ];
  }
}
usort($basesOptions, static fn($a, $b) => strnatcasecmp($a['base'], $b['base']));

// Filtros aplicados
$filtros_aplicados = [];
if ($unidadef !== '') {
  $filtros_aplicados[] = "<strong>Unidade:</strong> " . htmlspecialchars($unidadef, ENT_QUOTES, 'UTF-8');
}

if ($ufFiltro !== '') {
  $filtros_aplicados[] = '<strong>UF:</strong> ' . $ufFiltro;
}

$bases_selecionadas = [];
$basesSqlList = [];
for ($k = 1; $k <= $totalbase; $k++) {
  $base_check = trim((string)($_POST['basegestao' . $k] ?? ''));
  if ($base_check !== '') {
    $bases_selecionadas[] = $base_check;
    $basesSqlList[] = "'" . addslashes($base_check) . "'";
  }
}
if (count($bases_selecionadas) > 0) {
  $basesEscSafe = array_map(function ($b) {
    return htmlspecialchars($b, ENT_QUOTES, 'UTF-8');
  }, $bases_selecionadas);
  $filtros_aplicados[] = "<strong>Base(s) de Gestão:</strong> " . implode(', ', $basesEscSafe);
}

$status_aplicados = [];
if ($statusa === '1') {
  $status_aplicados[] = 'Ativo';
}
if ($statusi === '0') {
  $status_aplicados[] = 'Inativo';
}
if (count($status_aplicados) > 0) {
  $filtros_aplicados[] = "<strong>Status:</strong> " . implode(', ', $status_aplicados);
}

$basesf = '(' . implode(',', $basesSqlList) . ')';

if ($anoMovimentacao !== '') $filtros_aplicados[] = '<strong>Última movimentação em:</strong> ' . $anoMovimentacao;
if ($vinculoCondutor !== '') $filtros_aplicados[] = '<strong>Condutor:</strong> ' . ($vinculoCondutor === 'com' ? 'Com condutor' : 'Sem condutor');

// Montagem da consulta de veículos
$whereParts = ["visivel = 1", "idtbveiculo NOT IN $in"];

if ($statusa !== '' && $statusi !== '') {
  $saEsc = addslashes($statusa);
  $siEsc = addslashes($statusi);
  $whereParts[] = "(status = '$siEsc' OR status = '$saEsc')";
} elseif ($statusa !== '') {
  $saEsc = addslashes($statusa);
  $whereParts[] = "status = '$saEsc'";
} elseif ($statusi !== '') {
  $siEsc = addslashes($statusi);
  $whereParts[] = "status = '$siEsc'";
}

if ($unidadef !== 'TODOS' && $unidadef !== '') {
  $unidEsc = addslashes($unidadef);
  $whereParts[] = "unidade = '$unidEsc'";
}

if ($ufFiltro !== '') {
  $whereParts[] = "uf = '$ufFiltro'";
}

if ($basesf !== '()') {
  $whereParts[] = "basegestao IN $basesf";
}

if ($anoMovimentacao !== '') {
  $proximoAno = (int)$anoMovimentacao + 1;
  $whereParts[] = "datamovimentacao >= '$anoMovimentacao-01-01' AND datamovimentacao < '$proximoAno-01-01'";
}
if ($vinculoCondutor !== '') {
  $whereParts[] = "TRIM(COALESCE(matcond, '')) " . ($vinculoCondutor === 'com' ? 'NOT IN' : 'IN') . " ('', '0')";
}

$sqlVeic = "SELECT * FROM bdfrota.tbveiculo WHERE " . implode(' AND ', $whereParts);
$registrosVeiculos = [];
$referencias = [];
if ($filtrosAplicados) {
  $resultadoVeic = app_query($conexao, $sqlVeic) or die(app_db_error($conexao));
  $registrosVeiculos = $resultadoVeic->fetchAll(PDO::FETCH_ASSOC);
  $referencias = carregarReferenciasVeiculos($conexao, $registrosVeiculos, true);
}
$veiculos = [];
foreach ($registrosVeiculos as $row) {
  if (!is_array($row)) {
    continue;
  }

  $placa = trim((string)($row['placa'] ?? ''));
  if ($placa === '') {
    continue;
  }

  $statusvel = trim((string)($row['statusvel'] ?? '1'));
  if ($statusvel === '') {
    $statusvel = '1';
  }
  $aplicacao = trim((string)($row['aplicacao'] ?? ''));
  $tipoposseRaw = strtoupper(trim((string)($row['tipoposse'] ?? '')));
  $idlocador = trim((string)($row['idlocador'] ?? ''));
  $venclocacao = trim((string)($row['dtdevolucaoloc'] ?? ''));
  $idtbveiculo = (string)($row['idtbveiculo'] ?? '');
  $modelo = trim((string)($row['modelo'] ?? ''));
  $statusgeralRaw = trim((string)($row['status'] ?? ''));
  $datamovimentacao = trim((string)($row['datamovimentacao'] ?? ''));
  $matcond = trim((string)($row['matcond'] ?? ''));
  $ccustoVeic = strtoupper(trim((string)($row['ccusto'] ?? '')));

  // Status veículo (situação)
  $status1 = 'CONDUTOR FIXO';
  if ($statusvel !== '') {
    $row2 = $referencias['status'][$statusvel] ?? false;
    if (is_array($row2) && trim((string)($row2['status'] ?? '')) !== '') {
      $status1 = normalizarTexto($row2['status']);
    }
  }
  if ($ccustoVeic === 'CIA GRUPO') {
    $status1 = 'MULTICONDUTORES CIA-GRUPO';
  }

  // Aplicação
  $aplicacao1 = '';
  if ($aplicacao !== '') {
    $row3 = $referencias['aplicacoes'][$aplicacao] ?? false;
    if (is_array($row3)) {
      $aplicacao1 = normalizarTexto($row3['aplicacao'] ?? '');
    }
  }

  // Manutenção aberta
  $row1 = $referencias['manutencoes'][$placa] ?? false;

  $emManutencao = is_array($row1);
  $manutencao = $emManutencao ? 'SIM' : 'NÃO';
  $idtbmanprev = $emManutencao ? (string)($row1['idtbmanprev'] ?? '') : '';
  $oficinaManut = $emManutencao ? normalizarTexto($row1['oficina'] ?? '') : '';

  // Modelo
  $modelof = '';
  if ($modelo !== '') {
    $row4 = $referencias['modelos'][$modelo] ?? false;
    if (is_array($row4)) {
      $modelof = normalizarTexto($row4['modelo'] ?? '');
    }
  }

  // Locadora
  $fantasia = '';
  if ($idlocador !== '') {
    $row5 = $referencias['fornecedores'][$idlocador] ?? false;
    if (is_array($row5)) {
      $fantasia = normalizarTexto($row5['fantasia'] ?? '');
    }
  }

  // Condutor e cargo
  $nomecond = '';
  $cargoCond = '';
  if ($matcond !== '') {
    $row6 = $referencias['funcionarios'][$matcond] ?? false;
    if (is_array($row6)) {
      $nomecond = normalizarTexto($row6['nome'] ?? '');
      $cargoCond = normalizarTexto($row6['cargo'] ?? '');
    }
  }

  // Última movimentação

  $row7 = $referencias['logs'][$placa] ?? false;
  $idtblog = is_array($row7) ? trim((string)($row7['idtblog'] ?? '')) : '';

  $acao = '';
  $autor = '';
  $datamov = '';

  if ($idtblog !== '') {
    $row8 = $referencias['logs'][$placa] ?? false;

    if (is_array($row8)) {
      $acao = normalizarTexto($row8['acao'] ?? '');
      $autor = trim((string)($row8['mat_autor'] ?? ''));
      $datamov = trim((string)($row8['data_e_hora'] ?? ''));
    }
  }

  if ($autor === '003535' || $autor === '003427') {
    $autor = 'EQUIPE TI';
  } elseif ($autor !== '') {
    $row9 = $referencias['funcionarios'][$autor] ?? false;
    $autor = is_array($row9) ? normalizarTexto($row9['nome'] ?? $autor) : $autor;
  }

  if ($acao !== '') {
    if (strpos($acao, '-3') !== false) {
      $acao = trim(str_replace('-3', '', $acao));
    } elseif (strpos($acao, '-2') !== false) {
      $acao = trim(str_replace('-2', '', $acao));
    } elseif (strpos($acao, '-1') !== false) {
      $acao = trim(str_replace('-1', '', $acao));
    }
  }

  $statusgeral = '';
  if ($statusgeralRaw === '1') {
    $statusgeral = 'ATIVO';
  } elseif ($statusgeralRaw === '0') {
    $statusgeral = 'INATIVO';
  } else {
    $statusgeral = $statusgeralRaw;
  }

  // Vencimento locação
  if ($venclocacao === '' || $venclocacao === '0000-00-00 00:00:00' || $venclocacao === '0000-00-00') {
    $venclocacaof = '00/00/0000';
  } else {
    $tsVenc = strtotime($venclocacao);
    $venclocacaof = ($tsVenc !== false) ? date('d/m/Y', $tsVenc) : '00/00/0000';
  }

  // Data movimentação do veículo
  if ($datamovimentacao === '' || $datamovimentacao === '0000-00-00 00:00:00' || $datamovimentacao === '0000-00-00') {
    $datamovimentacaof = '00/00/0000';
  } else {
    $tsMovVeic = strtotime($datamovimentacao);
    $datamovimentacaof = ($tsMovVeic !== false) ? date('d/m/Y', $tsMovVeic) : '00/00/0000';
  }

  // Data/hora do último log
  $datamovf = '';
  if ($datamov !== '' && $datamov !== '0000-00-00 00:00:00' && $datamov !== '0000-00-00') {
    $tsMov = strtotime($datamov);
    if ($tsMov !== false) {
      $datamovf = date('d/m/Y H:i:s', $tsMov);
    }
  }

  if ($acao === 'Associou veículo' && $datamov !== '' && $datamov <= '2023-09-20 00:00:00') {
    $datamovf = '';
    $autor = '';
  }

  $tipoposse = ($tipoposseRaw === 'PROPRIO') ? 'PRÓPRIO' : $tipoposseRaw;

  $letra = '';
  $posseColorClass = 'text-dark';
  if ($tipoposse === 'AGREGADO') {
    $letra = 'color: green;';
    $posseColorClass = 'text-success fw-semibold';
  } elseif ($tipoposse === 'LOCADO') {
    $letra = 'color: blue;';
    $posseColorClass = 'text-primary fw-semibold';
  } elseif ($tipoposse === 'PRÓPRIO') {
    $letra = 'color: purple;';
    $posseColorClass = 'fw-semibold';
  } elseif ($tipoposse === 'TERCEIRO') {
    $letra = 'color: red;';
    $posseColorClass = 'text-danger fw-semibold';
  }

  $title = '';
  $locVencida = false;
  if ($venclocacaof !== '00/00/0000' && $venclocacao !== '') {
    if ($hoje > $venclocacao) {
      $title = "title='Locação vencida.'";
      $style = "style=\"background-color: #F0F0F0; $letra\"";
      $locVencida = true;
    } else {
      $style = "style=\"background-color: white; $letra\"";
    }
  } else {
    $style = "style=\"background-color: white; $letra\"";
  }

  $veiculos[] = [
    'idtbveiculo'   => $idtbveiculo,
    'placa'         => $placa,
    'nomecond'      => $nomecond,
    'cargoCond'     => $cargoCond,
    'matcond'       => $matcond,
    'status1'       => $status1,
    'statusgeral'   => $statusgeral,
    'aplicacao1'    => $aplicacao1,
    'emManutencao'  => $emManutencao,
    'manutencao'    => $manutencao,
    'idtbmanprev'   => $idtbmanprev,
    'oficinaManut'  => $oficinaManut,
    'tipoposse'     => $tipoposse,
    'posseColor'    => $posseColorClass,
    'locVencida'    => $locVencida,
    'fantasia'      => $fantasia,
    'venclocacaof'  => $venclocacaof,
    'modelof'       => $modelof,
    'acao'          => $acao,
    'datamovf'      => $datamovf,
    'autor'         => $autor,
    'style'         => $style,
    'title'         => $title,
  ];
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Listagem de Veículos Cadastrados" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Veículos Cadastrados Ativos | Portal FFA</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link href="../src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e DataTables (Bootstrap 5) -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
  <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
      overflow-x: hidden;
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
      max-width: 1680px;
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

    .form-label {
      font-weight: 600;
      font-size: 0.85rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.95rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.35rem;
    }

    .bases-box {
      max-height: 150px;
      overflow-y: auto;
      background-color: #f8fafc;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
      padding: 0.65rem 0.85rem;
    }

    .table thead th {
      background-color: #f8fafc;
      color: #334155;
      font-weight: 700;
      text-transform: uppercase;
      font-size: 0.68rem;
      letter-spacing: 0.03em;
      border-bottom: 2px solid #e2e8f0;
      white-space: nowrap;
      padding: 0.65rem 0.45rem;
    }

    .table tbody td {
      vertical-align: middle;
      font-size: 0.78rem;
      padding: 0.5rem 0.45rem;
    }

    .badge-placa {
      background-color: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 700;
      padding: 0.22em 0.5em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.78rem;
      display: inline-block;
    }

    .btn-info-inline {
      border: none;
      background: transparent;
      color: #0284c7;
      padding: 0 2px;
      vertical-align: middle;
      cursor: pointer;
    }

    .btn-action-icon {
      border: none;
      background: transparent;
      padding: 2px 4px;
      vertical-align: middle;
      cursor: pointer;
    }

    .mobile-veic-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background-color: #ffffff;
      padding: 1rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-count-badge {
        width: 100%;
        text-align: center;
        display: block;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">

    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-car me-2"></i>Veículos Cadastrados Ativos
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Gerencie veículos, manutenção preventiva, documentação, condutores e exportações.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                <i class="fas fa-car-side text-primary me-1"></i>
                Unidade: <strong><?= $filtrosAplicados ? htmlspecialchars($unidadef, ENT_QUOTES, 'UTF-8') : 'Nenhum filtro aplicado' ?></strong>
                &middot; <strong><?= count($veiculos) ?></strong> veículos
              </span>
            </div>
          </div>

          <!-- Ações de Cadastro / Inventário / Hodômetro -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-body p-3">
              <div class="row g-2">
                <?php if ($perfil == '4' && empty($npode)): ?>
                  <div class="col-12 col-sm-6 col-md-4 col-lg-auto">
                    <form action="https://ffa.frotas.painel-telecom.com/gestao/cadastroveiculo.php" method="post" target="_blank" class="m-0">
                      <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="btn btn-success w-100 mobile-touch-btn px-3">
                        <i class="fas fa-plus"></i> Cadastro Unitário
                      </button>
                    </form>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-auto">
                    <form action="https://ffa.frotas.painel-telecom.com/gestao/importhodometro.php" method="post" target="_blank" class="m-0">
                      <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                      <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="btn btn-primary w-100 mobile-touch-btn px-3">
                        <i class="fas fa-tachometer-alt"></i> Atualizar Hodômetro
                      </button>
                    </form>
                  </div>
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-md-4 col-lg-auto">
                  <form action="https://ffa.frotas.painel-telecom.com/gestao/relinventario.php" method="post" target="_blank" class="m-0">
                    <input type="hidden" name="matricula" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-secondary w-100 mobile-touch-btn px-3">
                      <i class="fas fa-boxes"></i> Todos os Veículos
                    </button>
                  </form>
                </div>
              </div>

              <?php if ($datahr !== '' || $nomed !== ''): ?>
                <!-- <div class="small text-muted mt-2 pt-2 border-top">
                  <i class="fas fa-file-import me-1 text-secondary"></i>
                  Última importação Excel de veículos:
                  <strong><?= htmlspecialchars($datahr !== '' ? $datahr : '—', ENT_QUOTES, 'UTF-8') ?></strong>
                  <?= $nomed !== '' ? ' por <strong>' . htmlspecialchars($nomed, ENT_QUOTES, 'UTF-8') . '</strong>' : '' ?>
                </div> -->
              <?php endif; ?>
            </div>
          </div>

          <!-- Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-filter text-primary me-2"></i>Filtros de Busca
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./listagemveiculos.php" method="POST">
                <input type="hidden" name="aplicar_filtros" value="1">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label for="unidadeSelect" class="form-label">Selecione a Unidade de posse do veículo</label>
                    <select id="unidadeSelect" class="form-select mobile-touch-input" name="unidade">
                      <option value="RJ" <?= ($unidadef === 'RJ') ? 'selected' : '' ?>>RJ</option>
                      <option value="PR" <?= ($unidadef === 'PR') ? 'selected' : '' ?>>PR</option>
                      <option value="SC" <?= ($unidadef === 'SC') ? 'selected' : '' ?>>SC</option>
                      <option value="SP" <?= ($unidadef === 'SP') ? 'selected' : '' ?>>SP</option>
                      <option value="MG" <?= ($unidadef === 'MG') ? 'selected' : '' ?>>MG</option>
                      <option value="ES" <?= ($unidadef === 'ES') ? 'selected' : '' ?>>ES</option>
                      <option value="TODOS" <?= ($unidadef === 'TODOS') ? 'selected' : '' ?>>TODOS</option>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-4">
                    <label for="ufSelect" class="form-label">Selecione UF de origem do veículo</label>
                    <select id="ufSelect" class="form-select mobile-touch-input" name="uf">
                      <option value="">TODAS</option>
                      <?php foreach ($ufs as $ufOpcao): ?>
                        <option value="<?= $ufOpcao ?>" <?= ($ufFiltro === $ufOpcao) ? 'selected' : '' ?>><?= $ufOpcao ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-8 col-lg-4">
                    <label class="form-label">Selecione o status</label>
                    <div class="form-control mobile-touch-input d-flex flex-wrap align-items-center gap-4">
                      <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" id="ativo" name="statusa" value="1" <?= ($statusa === '1') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="ativo">Ativo</label>
                      </div>
                      <div class="form-check m-0">
                        <input class="form-check-input" type="checkbox" id="inativo" name="statusi" value="0" <?= ($statusi === '0') ? 'checked' : '' ?>>
                        <label class="form-check-label" for="inativo">Inativo</label>
                      </div>
                    </div>
                  </div>

                  <div class="col-12 col-lg-12">
                    <label class="form-label">Selecione a base gestão</label>
                    <div class="bases-box d-flex flex-wrap gap-3">
                      <?php foreach ($basesOptions as $bgItem):
                        $bgSafe = htmlspecialchars($bgItem['base'], ENT_QUOTES, 'UTF-8');
                        $unSafe = htmlspecialchars($bgItem['unidade'], ENT_QUOTES, 'UTF-8');
                        $idxSafe = (int)$bgItem['idx'];
                        $chkAttr = $bgItem['checked'] ? 'checked' : '';
                      ?>
                        <div class="form-check m-0">
                          <input class="form-check-input <?= $unSafe ?>" type="checkbox" id="base_<?= $idxSafe ?>" name="basegestao<?= $idxSafe ?>" value="<?= $bgSafe ?>" <?= $chkAttr ?>>
                          <label class="form-check-label small <?= $unSafe ?>" for="base_<?= $idxSafe ?>"><?= $bgSafe ?></label>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  </div>
                </div>

                <div class="row g-3 mt-1">
                  <div class="col-12 col-sm-6 col-lg-3">
                    <label for="anoMovimentacao" class="form-label">Última movimentação em</label>
                    <select id="anoMovimentacao" name="ano_movimentacao" class="form-select mobile-touch-input">
                      <option value="">Todos os anos</option>
                      <?php foreach ($anosMovimentacao as $ano): ?>
                        <option value="<?= $ano ?>" <?= $anoMovimentacao === $ano ? 'selected' : '' ?>><?= $ano ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-12 col-sm-6 col-lg-3">
                    <label for="vinculoCondutor" class="form-label">Vínculo do condutor</label>
                    <select id="vinculoCondutor" name="vinculo_condutor" class="form-select mobile-touch-input">
                      <option value="">Todos</option>
                      <option value="com" <?= $vinculoCondutor === 'com' ? 'selected' : '' ?>>Com condutor</option>
                      <option value="sem" <?= $vinculoCondutor === 'sem' ? 'selected' : '' ?>>Sem condutor</option>
                    </select>
                  </div>
                </div>

                <div class="mt-3">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-filter"></i> Filtrar
                  </button>
                </div>
              </form>

              <?php if ($filtrosAplicados && count($filtros_aplicados) > 0): ?>
                <div class="alert alert-info mt-3 mb-0 small" role="alert">
                  <i class="fas fa-filter me-2"></i><strong>Filtros Aplicados:</strong><br>
                  <?= implode(' | ', $filtros_aplicados) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="fw-bold text-dark">
                <i class="fas fa-table text-primary me-2"></i>Veículos Cadastrados
              </span>
              <div class="d-flex flex-wrap gap-3 small fw-semibold">
                <span style="color: green;">● Agregados</span>
                <span style="color: blue;">● Locados</span>
                <span style="color: purple;">● Próprios</span>
                <span style="color: red;">● Terceiros</span>
              </div>
            </div>

            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchVeic" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar veículo
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchVeic" class="form-control mobile-touch-input" placeholder="Placa, condutor, modelo ou matrícula...">
                  </div>
                </div>

                <?php if (empty($veiculos)): ?>
                  <div class="text-center text-muted py-4">
                    <?= $filtrosAplicados ? 'Nenhum veículo encontrado para os filtros selecionados.' : 'Selecione os filtros e clique em Filtrar para consultar os veículos.' ?>
                  </div>
                <?php else: ?>
                  <div id="mobileVeicList" class="d-flex flex-column gap-3">
                    <?php foreach ($veiculos as $v):
                      $placaSafe     = htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8');
                      $nomeCondSafe  = htmlspecialchars($v['nomecond'], ENT_QUOTES, 'UTF-8');
                      $cargoCondSafe = htmlspecialchars($v['cargoCond'], ENT_QUOTES, 'UTF-8');
                      $matCondSafe   = htmlspecialchars($v['matcond'], ENT_QUOTES, 'UTF-8');
                      $st1Safe       = htmlspecialchars($v['status1'], ENT_QUOTES, 'UTF-8');
                      $stGerSafe     = htmlspecialchars($v['statusgeral'], ENT_QUOTES, 'UTF-8');
                      $ap1Safe       = htmlspecialchars($v['aplicacao1'], ENT_QUOTES, 'UTF-8');
                      $manutSafe     = htmlspecialchars($v['manutencao'], ENT_QUOTES, 'UTF-8');
                      $posseSafe     = htmlspecialchars($v['tipoposse'], ENT_QUOTES, 'UTF-8');
                      $vencSafe      = htmlspecialchars($v['venclocacaof'], ENT_QUOTES, 'UTF-8');
                      $modSafe       = htmlspecialchars($v['modelof'], ENT_QUOTES, 'UTF-8');
                      $acaoSafe      = htmlspecialchars($v['acao'], ENT_QUOTES, 'UTF-8');
                      $dtMovSafe     = htmlspecialchars($v['datamovf'], ENT_QUOTES, 'UTF-8');
                      $autorSafe     = htmlspecialchars($v['autor'], ENT_QUOTES, 'UTF-8');
                      $idVeicSafe    = htmlspecialchars($v['idtbveiculo'], ENT_QUOTES, 'UTF-8');
                      $idManPrevSafe = htmlspecialchars($v['idtbmanprev'], ENT_QUOTES, 'UTF-8');
                      $posseClass    = htmlspecialchars($v['posseColor'], ENT_QUOTES, 'UTF-8');
                    ?>
                      <div class="mobile-veic-card" data-search="<?= mb_strtolower("$placaSafe $nomeCondSafe $matCondSafe $modSafe $st1Safe $stGerSafe $posseSafe", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <div class="fw-bold text-dark mt-1"><?= $modSafe !== '' ? $modSafe : 'Modelo não informado' ?></div>
                          </div>
                          <span class="badge <?= $stGerSafe === 'ATIVO' ? 'bg-success' : 'bg-secondary' ?>"><?= $stGerSafe ?></span>
                        </div>

                        <div class="small text-muted mb-3">
                          <div><strong>Condutor:</strong> <?= $nomeCondSafe !== '' ? $nomeCondSafe : '—' ?> <?= $matCondSafe !== '' ? "($matCondSafe)" : '' ?></div>
                          <?php if ($cargoCondSafe !== ''): ?>
                            <div><strong>Cargo:</strong> <?= $cargoCondSafe ?></div>
                          <?php endif; ?>
                          <div><strong>Situação:</strong> <?= $st1Safe ?> &middot; <strong>Aplicação:</strong> <?= $ap1Safe !== '' ? $ap1Safe : '—' ?></div>
                          <div><strong>Tipo de posse:</strong> <span class="<?= $posseClass ?>"><?= $posseSafe !== '' ? $posseSafe : '—' ?></span> &middot; <strong>Venc. locação:</strong> <?= $vencSafe ?></div>
                          <div><strong>Em manutenção:</strong> <strong class="<?= $v['emManutencao'] ? 'text-danger' : 'text-dark' ?>"><?= $manutSafe ?></strong></div>
                          <?php if ($acaoSafe !== '' || $dtMovSafe !== ''): ?>
                            <div><strong>Últ. mov.:</strong> <?= $acaoSafe ?> <?= $dtMovSafe !== '' ? "($dtMovSafe)" : '' ?> <?= $autorSafe !== '' ? "- $autorSafe" : '' ?></div>
                          <?php endif; ?>
                        </div>

                        <?php if ($perfil == '4'): ?>
                          <div class="row g-2">
                            <?php if (!$v['emManutencao']): ?>
                              <div class="col-6">
                                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/cadastromanpreventiva.php" target="_blank" class="m-0">
                                  <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn btn-outline-warning text-dark w-100 mobile-touch-btn">
                                    <i class="fas fa-wrench"></i> Manutenção
                                  </button>
                                </form>
                              </div>
                            <?php else: ?>
                              <div class="col-6">
                                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/editarmanutencao.php" target="_blank" class="m-0">
                                  <input type="hidden" name="idtbmanprev" value="<?= $idManPrevSafe ?>">
                                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                  <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn btn-warning w-100 mobile-touch-btn">
                                    <i class="fas fa-wrench"></i> Ed. Manut.
                                  </button>
                                </form>
                              </div>
                            <?php endif; ?>

                            <div class="col-6">
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/editarcadveiculo.php" target="_blank" class="m-0">
                                <input type="hidden" name="idtbveiculo" value="<?= $idVeicSafe ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-outline-primary w-100 mobile-touch-btn">
                                  <i class="fas fa-edit"></i> Editar
                                </button>
                              </form>
                            </div>

                            <div class="col-6">
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/enviardocumento.php" target="_blank" class="m-0">
                                <input type="hidden" name="idtbveiculo" value="<?= $idVeicSafe ?>">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-outline-secondary w-100 mobile-touch-btn">
                                  <i class="fas fa-paperclip"></i> Docs
                                </button>
                              </form>
                            </div>

                            <?php if ($matricula1 == '004607' || $matricula1 == '086272'): ?>
                              <div class="col-6">
                                <button type="button" class="btn btn-outline-danger w-100 mobile-touch-btn" data-bs-toggle="modal" data-bs-target="#apagarveic" onclick="popupApagarVeiculo(<?= $idVeicSafe ?>, '<?= $placaSafe ?>')">
                                  <i class="fas fa-trash"></i> Apagar
                                </button>
                              </div>
                            <?php endif; ?>
                          </div>
                        <?php endif; ?>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- VISÃO DESKTOP (>= 992px) -->
              <div class="d-none d-lg-block">
                <div class="table-responsive">
                  <table id="tabela1" class="table table-striped table-hover align-middle w-100" style="font-size: 12px;">
                    <thead>
                      <tr>
                        <th>Placa</th>
                        <th>Condutor</th>
                        <th>Cargo</th>
                        <th>Matrícula</th>
                        <th>Situação</th>
                        <th>Status</th>
                        <th>Aplicação</th>
                        <th>Em manutenção?</th>
                        <th>Tipo de posse</th>
                        <th>Vencimento da locação</th>
                        <th>Modelo</th>
                        <th>Últ. movimentação</th>
                        <th>Data Últ. movimentação</th>
                        <th>Feita por</th>
                        <th class="text-center">Cadastrar/Editar Manutenção</th>
                        <th class="text-center">Editar Veículo</th>
                        <th class="text-center">Enviar Documentos</th>
                        <th class="text-center">Apagar Registro</th>
                      </tr>
                    </thead>

                    <tbody>
                      <?php foreach ($veiculos as $v):
                        $placaSafe     = htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8');
                        $nomeCondSafe  = htmlspecialchars($v['nomecond'], ENT_QUOTES, 'UTF-8');
                        $cargoCondSafe = htmlspecialchars($v['cargoCond'], ENT_QUOTES, 'UTF-8');
                        $matCondSafe   = htmlspecialchars($v['matcond'], ENT_QUOTES, 'UTF-8');
                        $st1Safe       = htmlspecialchars($v['status1'], ENT_QUOTES, 'UTF-8');
                        $stGerSafe     = htmlspecialchars($v['statusgeral'], ENT_QUOTES, 'UTF-8');
                        $ap1Safe       = htmlspecialchars($v['aplicacao1'], ENT_QUOTES, 'UTF-8');
                        $manutSafe     = htmlspecialchars($v['manutencao'], ENT_QUOTES, 'UTF-8');
                        $posseSafe     = htmlspecialchars($v['tipoposse'], ENT_QUOTES, 'UTF-8');
                        $vencSafe      = htmlspecialchars($v['venclocacaof'], ENT_QUOTES, 'UTF-8');
                        $modSafe       = htmlspecialchars($v['modelof'], ENT_QUOTES, 'UTF-8');
                        $acaoSafe      = htmlspecialchars($v['acao'], ENT_QUOTES, 'UTF-8');
                        $dtMovSafe     = htmlspecialchars($v['datamovf'], ENT_QUOTES, 'UTF-8');
                        $autorSafe     = htmlspecialchars($v['autor'], ENT_QUOTES, 'UTF-8');
                        $idVeicSafe    = htmlspecialchars($v['idtbveiculo'], ENT_QUOTES, 'UTF-8');
                        $idManPrevSafe = htmlspecialchars($v['idtbmanprev'], ENT_QUOTES, 'UTF-8');
                        $oficinaSafe   = htmlspecialchars($v['oficinaManut'], ENT_QUOTES, 'UTF-8');
                        $styleAttr     = $v['style'];
                        $titleAttr     = $v['title'];
                      ?>
                        <tr <?= $styleAttr ?>>
                          <td class="text-nowrap">
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <?php if ($perfil == '4'): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadosplaca.php" target="_blank" class="d-inline">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn-info-inline" title="Histórico Placa">
                                  <span style="font-size: 14px;" class="material-symbols-outlined">info</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>

                          <td class="text-nowrap">
                            <?= $nomeCondSafe ?>
                            <?php if ($perfil == '4' && $matCondSafe !== ''): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadoscondutor.php" target="_blank" class="d-inline">
                                <input type="hidden" name="matcond" value="<?= $matCondSafe ?>">
                                <button type="submit" class="btn-info-inline" title="Histórico Condutor">
                                  <span style="font-size: 14px;" class="material-symbols-outlined">info</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>

                          <td><?= $cargoCondSafe ?></td>
                          <td class="text-nowrap"><?= $matCondSafe ?></td>
                          <td><?= $st1Safe ?></td>
                          <td class="text-nowrap"><?= $stGerSafe ?></td>
                          <td><?= $ap1Safe ?></td>
                          <td class="text-nowrap" title="Oficina: <?= $oficinaSafe ?>"><?= $manutSafe ?></td>
                          <td class="text-nowrap"><?= $posseSafe ?></td>
                          <td class="text-nowrap" <?= $titleAttr ?>><?= $vencSafe ?></td>
                          <td><?= $modSafe ?></td>
                          <td><?= $acaoSafe ?></td>
                          <td class="text-nowrap"><?= $dtMovSafe ?></td>
                          <td><?= $autorSafe ?></td>

                          <td class="text-center text-nowrap">
                            <?php if ($perfil == '4'): ?>
                              <?php if (!$v['emManutencao']): ?>
                                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/cadastromanpreventiva.php" target="_blank" class="d-inline">
                                  <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn-action-icon" title="Cadastrar/Editar Manutenção">
                                    <span class="material-symbols-outlined">problem</span>
                                  </button>
                                </form>
                              <?php else: ?>
                                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/editarmanutencao.php" target="_blank" class="d-inline">
                                  <input type="hidden" name="idtbmanprev" value="<?= $idManPrevSafe ?>">
                                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                  <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn-action-icon" title="Cadastrar/Editar Manutenção">
                                    <span class="material-symbols-outlined">problem</span>
                                  </button>
                                </form>
                              <?php endif; ?>
                            <?php endif; ?>
                          </td>

                          <td class="text-center text-nowrap">
                            <?php if ($perfil == '4'): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/editarcadveiculo.php" target="_blank" class="d-inline">
                                <input type="hidden" name="idtbveiculo" value="<?= $idVeicSafe ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn-action-icon" title="Editar Veículo">
                                  <span class="material-symbols-outlined">edit_note</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>

                          <td class="text-center text-nowrap">
                            <?php if ($perfil == '4'): ?>
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/enviardocumento.php" target="_blank" class="d-inline">
                                <input type="hidden" name="idtbveiculo" value="<?= $idVeicSafe ?>">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn-action-icon" title="Enviar Documentos">
                                  <span class="material-symbols-outlined">attach_file</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>

                          <td class="text-center text-nowrap">
                            <?php if ($perfil == '4' && ($matricula1 == '004607' || $matricula1 == '086272')): ?>
                              <button type="button" class="btn-action-icon" data-bs-toggle="modal" data-bs-target="#apagarveic" onclick="popupApagarVeiculo(<?= $idVeicSafe ?>, '<?= $placaSafe ?>')" title="Apagar registro">
                                <span class="material-symbols-outlined">delete</span>
                              </button>
                            <?php endif; ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Rodapé de Ações / Relatórios -->
              <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row justify-content-end gap-2">
                <a class="btn btn-outline-secondary mobile-touch-btn px-4" href="./listagemmanutencaoaberta.php">
                  <i class="fas fa-tools"></i> Veículos em Manutenção
                </a>

                <form action="./control/gerarexcelveicativoscompleto.php" method="post" class="m-0">
                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="uf" value="<?= $ufFiltro ?>">
                  <input type="hidden" name="unidades" value="<?= htmlspecialchars($unidadef, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="bases_selecionadas" value="<?= htmlspecialchars(json_encode($bases_selecionadas), ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="bases" value="<?= htmlspecialchars($basesf, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="statusa" value="<?= htmlspecialchars($statusa, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="ano_movimentacao" value="<?= $anoMovimentacao ?>">
                  <input type="hidden" name="vinculo_condutor" value="<?= $vinculoCondutor ?>">
                  <input type="hidden" name="statusi" value="<?= htmlspecialchars($statusi, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" class="btn btn-primary w-100 mobile-touch-btn px-4" <?= $filtrosAplicados ? '' : 'disabled' ?>>
                    <i class="fas fa-file-excel"></i> Gerar Excel - Veículos
                  </button>
                </form>
              </div>

            </div>
          </div>

        </div>
      </div>
    </main>

    <?php include "./popupApagarVeiculo.php"; ?>

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-3 px-md-4">
        <div class="page-wrapper d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    function popupApagarVeiculo(idtbveiculo, placa) {
      $('#inputform').attr('value', idtbveiculo);
      $('#pc').html(placa);
      $('#pc2').attr('value', placa);
    }

    $(document).ready(function() {
      $('#mobileSearchVeic').on('input', function() {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobileVeicList .mobile-veic-card').each(function() {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      if (typeof $.fn.DataTable === 'function' && $('#tabela1').length) {
        $('#tabela1').DataTable({
          scrollX: true,
          pageLength: 25,
          lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "Todos"]
          ],
          language: {
            decimal: ",",
            emptyTable: <?= json_encode($filtrosAplicados ? 'Nada para exibir' : 'Selecione os filtros e clique em Filtrar para consultar os veículos.', JSON_UNESCAPED_UNICODE) ?>,
            info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
            infoEmpty: "Exibindo página 0 de 0 de 0 registros",
            infoFiltered: "(filtrado do total de _MAX_ registros)",
            thousands: ".",
            lengthMenu: "Exibir _MENU_ registros",
            loadingRecords: "Carregando...",
            processing: "Processando...",
            search: "Buscar:",
            zeroRecords: "Nenhum resultado encontrado",
            paginate: {
              first: "Primeira",
              last: "Última",
              next: "Próxima",
              previous: "Anterior"
            }
          }
        });
      }
    });
  </script>

</body>

</html>
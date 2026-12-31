<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
  echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
  exit;
} elseif ($perfil <> '4' && $perfil <> '11' && $perfil <> '5') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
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

  $texto = ((string)$valor);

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

function formatarDataBr($valor)
{
  $str = trim((string)($valor ?? ''));
  if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00') {
    return '';
  }
  $ts = strtotime($str);
  return ($ts !== false) ? date('d/m/Y', $ts) : '';
}

function formatarHoraData($valor)
{
  $str = trim((string)($valor ?? ''));
  if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00') {
    return '';
  }
  $parts = explode(' ', $str);
  return isset($parts[1]) ? trim((string)$parts[1]) : '';
}

$filtroAplicado = (
  $_SERVER['REQUEST_METHOD'] === 'POST' &&
  isset($_POST['aplicar_filtro'])
);

$unidadef = $filtroAplicado ? trim((string)($_POST['unidade'] ?? '')) : '';
$tpossef = $filtroAplicado ? trim((string)($_POST['tp'] ?? '')) : '';
$statusa = $filtroAplicado ? trim((string)($_POST['statusa'] ?? '')) : '';

// Unidades disponíveis para o filtro
$unidadesLista = [];
$sqlUnid = "SELECT DISTINCT unidade FROM bdfrota.tbveiculo WHERE unidade IS NOT NULL AND unidade <> '' ORDER BY unidade";
$resUnid = app_query($conexao, $sqlUnid) or die(app_db_error($conexao));
while ($rUn = app_fetch_array($resUnid, PDO::FETCH_ASSOC)) {
  if (!is_array($rUn)) continue;
  $unVal = normalizarTexto(trim((string)($rUn['unidade'] ?? '')));
  if ($unVal !== '') {
    $unidadesLista[] = $unVal;
  }
}

$inventario = [];

if ($filtroAplicado) {
  $whereParts = ["v.idtbveiculo NOT IN ('1241','1767','1764','1765')"];

  if ($tpossef !== '')  $whereParts[] = "v.tipoposse = '" . addslashes($tpossef) . "'";
  if ($unidadef !== '') $whereParts[] = "v.unidade = '" . addslashes($unidadef) . "'";
  if ($statusa !== '')  $whereParts[] = "v.status = '" . addslashes($statusa) . "'";

  $sql = "
        SELECT v.*,
            sv.status   AS status_veiculo_nome,
            m.marca     AS marca_nome,
            mo.modelo   AS modelo_nome,
            f.nome      AS condutor_nome, f.cargo, f.cpf, f.ccusto,
            c.numcnh, c.validade,
            DATEDIFF(c.validade, CURDATE()) AS dias_vencimento,
            t.tipo      AS tipo_frota_nome,
            forn.fantasia AS locadora_nome,
            vist.datavistoria,
            lg.acao, lg.mat_autor, lg.data_e_hora,
            autor.nome  AS autor_nome
        FROM bdfrota.tbveiculo v
          LEFT JOIN bdfrota.tbastatusvel sv ON sv.idtbastatusvel = v.statusvel
          LEFT JOIN bdfrota.tbmarcaveic  m  ON m.idtbmarcaveic   = v.marca
          LEFT JOIN bdfrota.tbmodeloveic mo ON mo.idtbmodeloveic = v.modelo
          LEFT JOIN bdcorp.tbfuncionario f
                ON f.matricula COLLATE utf8mb4_unicode_ci = v.matcond COLLATE utf8mb4_unicode_ci
          LEFT JOIN bdfrota.tbcnh c
                ON c.matricula COLLATE utf8mb4_unicode_ci = v.matcond COLLATE utf8mb4_unicode_ci
          LEFT JOIN bdfrota.tbatipovel   t    ON t.idtbatipovel    = v.tipovel
          LEFT JOIN bdfrota.tbfornecedor forn ON forn.idtbfornecedor = v.idlocador
          LEFT JOIN (
              SELECT placa, MAX(idtbvistoria) AS max_id
              FROM bdfrota.tbvistoria GROUP BY placa
          ) vm ON vm.placa COLLATE utf8mb4_unicode_ci = v.placa COLLATE utf8mb4_unicode_ci
          LEFT JOIN bdfrota.tbvistoria vist ON vist.idtbvistoria = vm.max_id
          LEFT JOIN (
              SELECT placa, MAX(idtblog) AS max_id
              FROM bdfrota.tblog
              WHERE tipo IN ('cadastro', 'edição')
              GROUP BY placa
          ) lm ON lm.placa COLLATE utf8mb4_unicode_ci = v.placa COLLATE utf8mb4_unicode_ci
          LEFT JOIN bdfrota.tblog lg ON lg.idtblog = lm.max_id
          LEFT JOIN bdcorp.tbfuncionario autor
                ON autor.matricula COLLATE utf8mb4_unicode_ci = lg.mat_autor COLLATE utf8mb4_unicode_ci
    ";

  $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

  while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    if (!is_array($row)) continue;

    $dias_vencimento = isset($row['dias_vencimento']) && $row['dias_vencimento'] !== null
      ? (string)$row['dias_vencimento'] : '';
    $diasNum = ($dias_vencimento !== '' && is_numeric($dias_vencimento)) ? (int)$dias_vencimento : null;

    $autorCod = trim((string)($row['mat_autor'] ?? ''));
    $autor = in_array($autorCod, ['003535', '003427'], true)
      ? 'EQUIPE TI'
      : normalizarTexto($row['autor_nome'] ?? $autorCod);

    $atagpedagioRaw = trim((string)($row['tagpedagio'] ?? ''));
    $statusRaw = trim((string)($row['status'] ?? ''));
    $avalaquisicaoRaw = trim((string)($row['valaquisicao'] ?? ''));

    $inventario[] = [
      'idtbveiculo'       => (string)($row['idtbveiculo'] ?? ''),
      'placa'             => normalizarTexto($row['placa'] ?? ''),
      'condutor'          => normalizarTexto($row['condutor_nome'] ?? ''),
      'matricula_cond'    => trim((string)($row['matcond'] ?? '')),
      'cpf'               => normalizarTexto($row['cpf'] ?? ''),
      'status_veiculo'    => normalizarTexto($row['status_veiculo_nome'] ?? ''),
      'ccusto'            => normalizarTexto($row['ccusto'] ?? ''),
      'status_geral'      => $statusRaw === '0' ? 'INATIVO' : ($statusRaw === '1' ? 'ATIVO' : $statusRaw),
      'marca'             => normalizarTexto($row['marca_nome'] ?? ''),
      'modelo'            => normalizarTexto($row['modelo_nome'] ?? ''),
      'hodometro'         => normalizarTexto($row['hodometro'] ?? ''),
      'propriedade'       => normalizarTexto($row['tipoposse'] ?? ''),
      'oficina'           => normalizarTexto($row['oficina'] ?? ''),
      'cnh'               => normalizarTexto($row['numcnh'] ?? ''),
      'vencimento_cnh'    => formatarDataBr($row['validade'] ?? ''),
      'dias_vencimento'   => $dias_vencimento,
      'dias_class'        => ($diasNum !== null && $diasNum < 0) ? 'text-danger fw-bold' : 'text-primary fw-semibold',
      'style'             => ($diasNum !== null && $diasNum < 0) ? "style='color: red;'" : "style='color: blue;'",
      'cargo'             => normalizarTexto($row['cargo'] ?? ''),
      'data_entrega'      => formatarDataBr($row['dtentrega'] ?? ''),
      'data_devolucao'    => formatarDataBr($row['dtdevolucao'] ?? ''),
      'tipo_frota'        => normalizarTexto($row['tipo_frota_nome'] ?? ''),
      'unidade'           => normalizarTexto($row['unidade'] ?? ''),
      'ano_fabricacao'    => normalizarTexto($row['anofabr'] ?? ''),
      'ano_modelo'        => normalizarTexto($row['anomodelo'] ?? ''),
      'gps'               => normalizarTexto($row['gpsemp'] ?? ''),
      'tag'               => $atagpedagioRaw === '1' ? 'SIM' : ($atagpedagioRaw === '0' ? 'NÃO' : normalizarTexto($atagpedagioRaw)),
      'locadora'          => normalizarTexto($row['locadora_nome'] ?? ''),
      'data_disp_loc'     => formatarDataBr($row['dtdisponivelloc'] ?? ''),
      'data_dev_loc'      => formatarDataBr($row['dtdevolucaoloc'] ?? ''),
      'valor_aquisicao'   => 'R$ ' . number_format((float)str_replace(',', '.', $avalaquisicaoRaw ?: '0'), 2, ',', '.'),
      'data_ult_vistoria' => trim(formatarDataBr($row['datavistoria'] ?? '') . ' ' . formatarHoraData($row['datavistoria'] ?? '')),
      'ult_movimentacao'  => normalizarTexto($row['acao'] ?? ''),
      'data_ult_mov'      => formatarDataBr($row['data_e_hora'] ?? ''),
      'realizada_por'     => $autor,
      'observacao'        => normalizarTexto($row['obsveiculo'] ?? ''),
      'data_mov_veic'     => formatarDataBr($row['datamovimentacao'] ?? ''),
    ];
  }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Relatório Inventário de Veículos" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Relatório de Inventário | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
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
      max-width: 1720px;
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
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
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
      white-space: nowrap;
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

    .btn-edit-inline {
      border: none;
      background: transparent;
      color: #1e293b;
      padding: 2px 4px;
      vertical-align: middle;
      cursor: pointer;
    }

    .mobile-inv-card {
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

      .excel-action-group .btn {
        width: 100%;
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
                <i class="fas fa-clipboard-list me-2"></i>Relatório Inventário de Veículos
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulte os dados completos da frota por unidade e status com exportação para Excel.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                <i class="fas fa-car text-primary me-1"></i>
                Registros: <strong><?= count($inventario) ?></strong>
              </span>
            </div>
          </div>

          <!-- Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-4">
              <span class="fw-bold text-dark">
                <i class="fas fa-filter text-primary me-2"></i>Filtros do Relatório
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./relinventario.php" method="POST">
                <div class="row g-3 align-items-end">
                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="unidade">Selecione a unidade</label>
                    <select class="form-select mobile-touch-input" name="unidade" id="unidade">
                      <option value="">Selecione...</option>
                      <?php foreach ($unidadesLista as $unItem):
                        $unSafe = htmlspecialchars($unItem, ENT_QUOTES, 'UTF-8');
                        $selAttr = ($unidadef === $unItem) ? 'selected' : '';
                      ?>
                        <option value="<?= $unSafe ?>" <?= $selAttr ?>><?= $unSafe ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                    <label class="form-label" for="statusa">Status</label>
                    <select class="form-select mobile-touch-input" name="statusa" id="statusa">
                      <option value="">Selecione...</option>
                      <option value="1" <?= ($statusa === '1') ? 'selected' : '' ?>>ATIVO</option>
                      <option value="0" <?= ($statusa === '0') ? 'selected' : '' ?>>INATIVO</option>
                    </select>
                  </div>

                  <div class="col-12 col-md-4 col-lg-3">
                    <button class="btn btn-success w-100 mobile-touch-btn px-4" type="submit" name="aplicar_filtro" value="1">
                      <i class="fas fa-filter"></i> Filtrar
                    </button>
                  </div>
                </div>
              </form>

              <?php if (!$filtroAplicado): ?>
                <div class="alert alert-info mt-3 mb-0 small" role="alert">
                  <i class="fas fa-info-circle me-1"></i>
                  Selecione os filtros desejados e clique em <strong>Filtrar</strong> para carregar os veículos.
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom">
            <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="fw-bold text-dark">
                <i class="fas fa-table text-primary me-2"></i>Dados do Inventário
              </span>
              <span class="small text-muted">
                <?= $filtroAplicado ? count($inventario) . ' veículo(s) carregado(s)' : 'Aguardando filtro' ?>
              </span>
            </div>

            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchInv" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar no inventário
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchInv" class="form-control mobile-touch-input" placeholder="Placa, condutor, marca, modelo ou unidade...">
                  </div>
                </div>

                <?php if (empty($inventario)): ?>
                  <div class="text-center text-muted py-4">
                    <?= $filtroAplicado ? 'Nenhum veículo encontrado para os filtros informados.' : 'Clique em Filtrar para exibir os registros.' ?>
                  </div>
                <?php else: ?>
                  <div id="mobileInvList" class="d-flex flex-column gap-3">
                    <?php foreach ($inventario as $item):
                      $idVeicSafe  = htmlspecialchars($item['idtbveiculo'], ENT_QUOTES, 'UTF-8');
                      $placaSafe   = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                      $condSafe    = htmlspecialchars($item['condutor'], ENT_QUOTES, 'UTF-8');
                      $matSafe     = htmlspecialchars($item['matricula_cond'], ENT_QUOTES, 'UTF-8');
                      $cpfSafe     = htmlspecialchars($item['cpf'], ENT_QUOTES, 'UTF-8');
                      $stVeicSafe  = htmlspecialchars($item['status_veiculo'], ENT_QUOTES, 'UTF-8');
                      $ccSafe      = htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8');
                      $stGerSafe   = htmlspecialchars($item['status_geral'], ENT_QUOTES, 'UTF-8');
                      $marcaSafe   = htmlspecialchars($item['marca'], ENT_QUOTES, 'UTF-8');
                      $modeloSafe  = htmlspecialchars($item['modelo'], ENT_QUOTES, 'UTF-8');
                      $hodoSafe    = htmlspecialchars($item['hodometro'], ENT_QUOTES, 'UTF-8');
                      $propSafe    = htmlspecialchars($item['propriedade'], ENT_QUOTES, 'UTF-8');
                      $oficSafe    = htmlspecialchars($item['oficina'], ENT_QUOTES, 'UTF-8');
                      $cnhSafe     = htmlspecialchars($item['cnh'], ENT_QUOTES, 'UTF-8');
                      $vencCnhSafe = htmlspecialchars($item['vencimento_cnh'], ENT_QUOTES, 'UTF-8');
                      $diasSafe    = htmlspecialchars($item['dias_vencimento'], ENT_QUOTES, 'UTF-8');
                      $diasClass   = htmlspecialchars($item['dias_class'], ENT_QUOTES, 'UTF-8');
                      $cargoSafe   = htmlspecialchars($item['cargo'], ENT_QUOTES, 'UTF-8');
                      $dtEntSafe   = htmlspecialchars($item['data_entrega'], ENT_QUOTES, 'UTF-8');
                      $dtDevSafe   = htmlspecialchars($item['data_devolucao'], ENT_QUOTES, 'UTF-8');
                      $tpFrotaSafe = htmlspecialchars($item['tipo_frota'], ENT_QUOTES, 'UTF-8');
                      $unidSafe    = htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8');
                      $anoFabSafe  = htmlspecialchars($item['ano_fabricacao'], ENT_QUOTES, 'UTF-8');
                      $anoModSafe  = htmlspecialchars($item['ano_modelo'], ENT_QUOTES, 'UTF-8');
                      $gpsSafe     = htmlspecialchars($item['gps'], ENT_QUOTES, 'UTF-8');
                      $tagSafe     = htmlspecialchars($item['tag'], ENT_QUOTES, 'UTF-8');
                      $locSafe     = htmlspecialchars($item['locadora'], ENT_QUOTES, 'UTF-8');
                      $dtDispSafe  = htmlspecialchars($item['data_disp_loc'], ENT_QUOTES, 'UTF-8');
                      $dtDevLocSafe = htmlspecialchars($item['data_dev_loc'], ENT_QUOTES, 'UTF-8');
                      $valAqSafe   = htmlspecialchars($item['valor_aquisicao'], ENT_QUOTES, 'UTF-8');
                      $dtVistSafe  = htmlspecialchars($item['data_ult_vistoria'], ENT_QUOTES, 'UTF-8');
                      $ultMovSafe  = htmlspecialchars($item['ult_movimentacao'], ENT_QUOTES, 'UTF-8');
                      $dtMovSafe   = htmlspecialchars($item['data_ult_mov'], ENT_QUOTES, 'UTF-8');
                      $autorSafe   = htmlspecialchars($item['realizada_por'], ENT_QUOTES, 'UTF-8');
                      $obsSafe     = htmlspecialchars($item['observacao'], ENT_QUOTES, 'UTF-8');
                    ?>
                      <div class="mobile-inv-card" data-search="<?= mb_strtolower("$placaSafe $condSafe $matSafe $marcaSafe $modeloSafe $unidSafe $stGerSafe", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <div class="fw-bold text-dark mt-1">
                              <?= trim("$marcaSafe $modeloSafe") !== '' ? trim("$marcaSafe $modeloSafe") : 'Veículo' ?>
                            </div>
                          </div>
                          <span class="badge <?= $stGerSafe === 'ATIVO' ? 'bg-success' : 'bg-secondary' ?>"><?= $stGerSafe ?></span>
                        </div>

                        <div class="small text-muted mb-2">
                          <div><strong>Condutor:</strong> <?= $condSafe !== '' ? $condSafe : '—' ?> <?= $matSafe !== '' ? "($matSafe)" : '' ?></div>
                          <?php if ($cpfSafe !== ''): ?><div><strong>CPF:</strong> <?= $cpfSafe ?></div><?php endif; ?>
                          <div><strong>Unidade:</strong> <?= $unidSafe !== '' ? $unidSafe : '—' ?> &middot; <strong>Status Veículo:</strong> <?= $stVeicSafe !== '' ? $stVeicSafe : '—' ?></div>
                          <div><strong>Centro de Custo:</strong> <?= $ccSafe !== '' ? $ccSafe : '—' ?> &middot; <strong>Propriedade:</strong> <?= $propSafe !== '' ? $propSafe : '—' ?></div>
                          <div><strong>Hodômetro:</strong> <?= $hodoSafe !== '' ? $hodoSafe : '—' ?> &middot; <strong>Ano:</strong> <?= $anoFabSafe ?>/<?= $anoModSafe ?></div>
                          <?php if ($cnhSafe !== '' || $vencCnhSafe !== ''): ?>
                            <div>
                              <strong>CNH:</strong> <?= $cnhSafe ?> &middot; <strong>Venc.:</strong> <?= $vencCnhSafe ?>
                              <?php if ($diasSafe !== ''): ?>
                                <span class="<?= $diasClass ?>">(<?= $diasSafe ?> dias)</span>
                              <?php endif; ?>
                            </div>
                          <?php endif; ?>
                          <?php if ($cargoSafe !== ''): ?><div><strong>Cargo:</strong> <?= $cargoSafe ?></div><?php endif; ?>
                          <?php if ($dtEntSafe !== '' || $dtDevSafe !== ''): ?>
                            <div><strong>Entrega:</strong> <?= $dtEntSafe ?> &middot; <strong>Devolução:</strong> <?= $dtDevSafe ?></div>
                          <?php endif; ?>
                          <div><strong>Tipo Frota:</strong> <?= $tpFrotaSafe ?> &middot; <strong>GPS:</strong> <?= $gpsSafe ?> &middot; <strong>TAG:</strong> <?= $tagSafe ?></div>
                          <?php if ($locSafe !== '' || $valAqSafe !== ''): ?>
                            <div><strong>Locadora:</strong> <?= $locSafe !== '' ? $locSafe : '—' ?> &middot; <strong>Aquisição:</strong> <?= $valAqSafe ?></div>
                          <?php endif; ?>
                          <?php if ($dtDispSafe !== '' || $dtDevLocSafe !== ''): ?>
                            <div><strong>Disp. Loc.:</strong> <?= $dtDispSafe ?> &middot; <strong>Dev. Loc.:</strong> <?= $dtDevLocSafe ?></div>
                          <?php endif; ?>
                          <?php if ($oficSafe !== ''): ?><div><strong>Oficina:</strong> <?= $oficSafe ?></div><?php endif; ?>
                          <?php if ($dtVistSafe !== ''): ?><div><strong>Últ. Vistoria:</strong> <?= $dtVistSafe ?></div><?php endif; ?>
                          <?php if ($ultMovSafe !== '' || $dtMovSafe !== ''): ?>
                            <div><strong>Últ. Mov.:</strong> <?= $ultMovSafe ?> <?= $dtMovSafe !== '' ? "($dtMovSafe)" : '' ?> <?= $autorSafe !== '' ? "- $autorSafe" : '' ?></div>
                          <?php endif; ?>
                          <?php if ($obsSafe !== ''): ?><div><strong>Observação:</strong> <?= $obsSafe ?></div><?php endif; ?>
                        </div>

                        <?php if ($perfil == 4): ?>
                          <div class="mt-2">
                            <form method="post" action="./editarcadveiculo.php" class="m-0">
                              <input type="hidden" name="idtbveiculo" value="<?= $idVeicSafe ?>">
                              <button type="submit" class="btn btn-outline-primary w-100 mobile-touch-btn">
                                <i class="fas fa-edit"></i> Editar Veículo
                              </button>
                            </form>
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
                  <table id="datatablesSimple" class="table table-bordered table-striped table-hover align-middle w-100" style="font-size: 12px;">
                    <thead>
                      <tr>
                        <th>Editar</th>
                        <th>Placa</th>
                        <th>Condutor</th>
                        <th>Matricula</th>
                        <th>CPF</th>
                        <th>Status Veículo</th>
                        <th>Centro de Custo</th>
                        <th>Status</th>
                        <th>Marca</th>
                        <th>Modelo</th>
                        <th>Hodometro</th>
                        <th>Propriedade</th>
                        <th>Oficina</th>
                        <th>CNH</th>
                        <th>Vencimento CNH</th>
                        <th>Dias p/ Vencimento</th>
                        <th>Cargo</th>
                        <th>Data Entrega</th>
                        <th>Data Devolução</th>
                        <th>Tipo Frota</th>
                        <th>Unidade</th>
                        <th>Ano Fabricação</th>
                        <th>Ano Modelo</th>
                        <th>GPS</th>
                        <th>TAG</th>
                        <th>Locadora</th>
                        <th>Data Disp Locadora</th>
                        <th>Data Dev Locadora</th>
                        <th>Valor Aquisição</th>
                        <th>Data Últ. Vistoria</th>
                        <th>Últ. Movimentação</th>
                        <th>Data Últ. Movimentação</th>
                        <th>Realizada Por</th>
                        <th>Observação</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($inventario as $item):
                        $idVeicSafe  = htmlspecialchars($item['idtbveiculo'], ENT_QUOTES, 'UTF-8');
                        $placaSafe   = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                        $condSafe    = htmlspecialchars($item['condutor'], ENT_QUOTES, 'UTF-8');
                        $matSafe     = htmlspecialchars($item['matricula_cond'], ENT_QUOTES, 'UTF-8');
                        $cpfSafe     = htmlspecialchars($item['cpf'], ENT_QUOTES, 'UTF-8');
                        $stVeicSafe  = htmlspecialchars($item['status_veiculo'], ENT_QUOTES, 'UTF-8');
                        $ccSafe      = htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8');
                        $stGerSafe   = htmlspecialchars($item['status_geral'], ENT_QUOTES, 'UTF-8');
                        $marcaSafe   = htmlspecialchars($item['marca'], ENT_QUOTES, 'UTF-8');
                        $modeloSafe  = htmlspecialchars($item['modelo'], ENT_QUOTES, 'UTF-8');
                        $hodoSafe    = htmlspecialchars($item['hodometro'], ENT_QUOTES, 'UTF-8');
                        $propSafe    = htmlspecialchars($item['propriedade'], ENT_QUOTES, 'UTF-8');
                        $oficSafe    = htmlspecialchars($item['oficina'], ENT_QUOTES, 'UTF-8');
                        $cnhSafe     = htmlspecialchars($item['cnh'], ENT_QUOTES, 'UTF-8');
                        $vencCnhSafe = htmlspecialchars($item['vencimento_cnh'], ENT_QUOTES, 'UTF-8');
                        $diasSafe    = htmlspecialchars($item['dias_vencimento'], ENT_QUOTES, 'UTF-8');
                        $styleAttr   = $item['style'];
                        $cargoSafe   = htmlspecialchars($item['cargo'], ENT_QUOTES, 'UTF-8');
                        $dtEntSafe   = htmlspecialchars($item['data_entrega'], ENT_QUOTES, 'UTF-8');
                        $dtDevSafe   = htmlspecialchars($item['data_devolucao'], ENT_QUOTES, 'UTF-8');
                        $tpFrotaSafe = htmlspecialchars($item['tipo_frota'], ENT_QUOTES, 'UTF-8');
                        $unidSafe    = htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8');
                        $anoFabSafe  = htmlspecialchars($item['ano_fabricacao'], ENT_QUOTES, 'UTF-8');
                        $anoModSafe  = htmlspecialchars($item['ano_modelo'], ENT_QUOTES, 'UTF-8');
                        $gpsSafe     = htmlspecialchars($item['gps'], ENT_QUOTES, 'UTF-8');
                        $tagSafe     = htmlspecialchars($item['tag'], ENT_QUOTES, 'UTF-8');
                        $locSafe     = htmlspecialchars($item['locadora'], ENT_QUOTES, 'UTF-8');
                        $dtDispSafe  = htmlspecialchars($item['data_disp_loc'], ENT_QUOTES, 'UTF-8');
                        $dtDevLocSafe = htmlspecialchars($item['data_dev_loc'], ENT_QUOTES, 'UTF-8');
                        $valAqSafe   = htmlspecialchars($item['valor_aquisicao'], ENT_QUOTES, 'UTF-8');
                        $dtVistSafe  = htmlspecialchars($item['data_ult_vistoria'], ENT_QUOTES, 'UTF-8');
                        $ultMovSafe  = htmlspecialchars($item['ult_movimentacao'], ENT_QUOTES, 'UTF-8');
                        $dtMovSafe   = htmlspecialchars($item['data_ult_mov'], ENT_QUOTES, 'UTF-8');
                        $autorSafe   = htmlspecialchars($item['realizada_por'], ENT_QUOTES, 'UTF-8');
                        $obsSafe     = htmlspecialchars($item['observacao'], ENT_QUOTES, 'UTF-8');
                      ?>
                        <tr>
                          <td class="text-center">
                            <?php if ($perfil == 4): ?>
                              <form method="post" action="./editarcadveiculo.php" class="d-inline">
                                <input type="hidden" name="idtbveiculo" value="<?= $idVeicSafe ?>">
                                <button type="submit" class="btn-edit-inline" title="Editar Veículo">
                                  <span class="material-symbols-outlined">edit_note</span>
                                </button>
                              </form>
                            <?php endif; ?>
                          </td>
                          <td><span class="badge-placa"><?= $placaSafe ?></span></td>
                          <td><?= $condSafe ?></td>
                          <td><?= $matSafe ?></td>
                          <td><?= $cpfSafe ?></td>
                          <td><?= $stVeicSafe ?></td>
                          <td><?= $ccSafe ?></td>
                          <td><?= $stGerSafe ?></td>
                          <td><?= $marcaSafe ?></td>
                          <td><?= $modeloSafe ?></td>
                          <td><?= $hodoSafe ?></td>
                          <td><?= $propSafe ?></td>
                          <td><?= $oficSafe ?></td>
                          <td><?= $cnhSafe ?></td>
                          <td><?= $vencCnhSafe ?></td>
                          <td <?= $styleAttr ?>><?= $diasSafe ?></td>
                          <td><?= $cargoSafe ?></td>
                          <td><?= $dtEntSafe ?></td>
                          <td><?= $dtDevSafe ?></td>
                          <td><?= $tpFrotaSafe ?></td>
                          <td><?= $unidSafe ?></td>
                          <td><?= $anoFabSafe ?></td>
                          <td><?= $anoModSafe ?></td>
                          <td><?= $gpsSafe ?></td>
                          <td><?= $tagSafe ?></td>
                          <td><?= $locSafe ?></td>
                          <td><?= $dtDispSafe ?></td>
                          <td><?= $dtDevLocSafe ?></td>
                          <td><?= $valAqSafe ?></td>
                          <td><?= $dtVistSafe ?></td>
                          <td><?= $ultMovSafe ?></td>
                          <td><?= $dtMovSafe ?></td>
                          <td><?= $autorSafe ?></td>
                          <td><?= $obsSafe ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>

              <!-- Exportação Excel -->
              <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row justify-content-start gap-2 excel-action-group">
                <form action="https://ffa.frotas.painel-telecom.com/gestao/control/gerarexcelrelinventario.php" method="post" class="m-0">
                  <input type="hidden" name="unidade" value="<?= htmlspecialchars($unidadef, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="tp" value="<?= htmlspecialchars($tpossef, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="statusa" value="<?= htmlspecialchars($statusa, ENT_QUOTES, 'UTF-8') ?>">
                  <input type="hidden" name="matricula" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-file-excel"></i> GERAR EXCEL
                  </button>
                </form>
              </div>

            </div>
          </div>

        </div>
      </div>
    </main>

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
    $(document).ready(function() {
      $('#mobileSearchInv').on('input', function() {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobileInvList .mobile-inv-card').each(function() {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      if (typeof $.fn.DataTable === 'function' && $('#datatablesSimple').length) {
        $('#datatablesSimple').DataTable({
          pageLength: 25,
          lengthMenu: [
            [10, 25, 50, 100, -1],
            [10, 25, 50, 100, "Todos"]
          ],
          language: {
            decimal: ",",
            emptyTable: "Nada para exibir",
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
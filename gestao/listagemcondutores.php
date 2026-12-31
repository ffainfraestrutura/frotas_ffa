<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil <> '4' && $perfil <> '5' && $perfil <> '11') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão.');window.location=\"../index.php\"</script>";
    exit;
}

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
        'Ã¡' => 'á', 'Ã¢' => 'â', 'Ã£' => 'ã', 'Ã¤' => 'ä', 'Ãª' => 'ê', 'Ã©' => 'é', 'Ã¨' => 'è',
        'Ã­' => 'í', 'Ã¬' => 'ì', 'Ã³' => 'ó', 'Ã´' => 'ô', 'Ãµ' => 'õ', 'Ã¶' => 'ö',
        'Ãº' => 'ú', 'Ã¼' => 'ü', 'Ã§' => 'ç', 'Ã' => 'Á', 'Ã‚' => 'Â', 'Ãƒ' => 'Ã',
        'Ã„' => 'Ä', 'Ã‰' => 'É', 'ÃŠ' => 'Ê', 'Ã' => 'Í', 'Ã“' => 'Ó', 'Ã”' => 'Ô',
        'Ã•' => 'Õ', 'Ãš' => 'Ú', 'Ãœ' => 'Ü', 'Ã‡' => 'Ç', 'Ã±' => 'ñ', 'Ã‘' => 'Ñ',
        'ÃƒÂ‡' => 'Ç', 'ÃƒÂƒ' => 'Ã', 'ÃƒÂ“' => 'Ó', 'ÃƒÂ‰' => 'É',
        'Âº' => 'º', 'Âª' => 'ª', 'Â°' => '°', 'Â' => ''
    ];

    return strtr($texto, $dicionario);
}

$matEscaped = addslashes((string)$matricula1);
$sqla = "SELECT estado FROM bdcorp.tbfuncionario WHERE matricula = '$matEscaped' AND status <> 'Demitido' LIMIT 1";
$resultadoa = app_query($conexao, $sqla) or die(app_db_error($conexao));
$rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
$estadofunc = is_array($rowa) ? strtoupper(trim((string)($rowa['estado'] ?? ''))) : '';

$unidade = strtoupper(trim((string)($_POST['unidade'] ?? '')));

if ($unidade !== '') {
    $unidadef = $unidade;
} elseif ($estadofunc !== '') {
    $unidadef = $estadofunc;
} else {
    $unidadef = 'TODOS';
}

$matriculasRestritas = ['160030', '410109', '500422', '501285', '410039', '501640', '500459', '411425', '003931'];
$npode = in_array((string)$matricula1, $matriculasRestritas, true) ? 'não pode' : '';

$hoje = date('Y-m-d');

if ($unidadef === 'TODOS') {
    $sql = "SELECT * FROM bdfrota.tbcondutor WHERE ativo = 1 AND matricula <> '003535'";
} else {
    $unidadeEscaped = addslashes($unidadef);
    $sql = "SELECT * FROM bdfrota.tbcondutor WHERE ativo = 1 AND matricula <> '003535' AND placaassoc IN (SELECT placa FROM bdfrota.tbveiculo WHERE unidade = '$unidadeEscaped')";
}

$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

$condutores = [];
while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
    if (!is_array($row)) {
        continue;
    }

    $idtbcondutor = (string)($row['idtbcondutor'] ?? '');
    $nomecond = normalizarTexto($row['nome'] ?? '');
    $matricula = trim((string)($row['matricula'] ?? ''));
    $dataassoc = trim((string)($row['dataassoc'] ?? ''));
    $placaassoc = trim((string)($row['placaassoc'] ?? ''));

    if ($matricula === '') {
        continue;
    }

    $matCondEscaped = addslashes($matricula);
    $placaEscaped = addslashes($placaassoc);

    // Validade CNH, Número da CNH e Categoria
    $sql2 = "SELECT validade, numcnh, categoria FROM bdfrota.tbcnh WHERE matricula = '$matCondEscaped' LIMIT 1";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
    $validadeCNH = is_array($row2) ? trim((string)($row2['validade'] ?? '')) : '';
    $numCnh      = is_array($row2) ? trim((string)($row2['numcnh'] ?? '')) : '';
    $categoriaCnh = is_array($row2) ? normalizarTexto($row2['categoria'] ?? '') : '';

    // Último log
    $sql5 = "SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog WHERE matricula = '$matCondEscaped' AND (tipo = 'checklist' OR tipo = 'cadastro' OR tipo = 'edição')";
    $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
    $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
    $idtblog1 = is_array($row5) ? trim((string)($row5['idtblog'] ?? '')) : '';

    $acao1 = '';
    $autor1 = '';
    $datamov = '';

    if ($idtblog1 !== '') {
        $idtblogEscaped = addslashes($idtblog1);
        $sql6 = "SELECT acao, mat_autor, data_e_hora FROM bdfrota.tblog WHERE idtblog = '$idtblogEscaped' LIMIT 1";
        $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
        $row6 = app_fetch_array($resultado6, PDO::FETCH_BOTH);

        if (is_array($row6)) {
            $acao1 = normalizarTexto($row6['acao'] ?? '');
            $autor1 = trim((string)($row6['mat_autor'] ?? ''));
            $datamov = trim((string)($row6['data_e_hora'] ?? ''));
        }
    }

    if ($acao1 !== '') {
        if (strpos($acao1, '-1') !== false) {
            $acao1 = str_replace('-1', '', $acao1);
        }
        if (strpos($acao1, '-2') !== false) {
            $acao1 = str_replace('-2', '', $acao1);
        }
        if (strpos($acao1, '-3') !== false) {
            $acao1 = str_replace('-3', '', $acao1);
        }
    }

    if ($autor1 === '003535' || $autor1 === '003427') {
        $autor1 = 'EQUIPE TI';
    } elseif ($autor1 !== '') {
        $autorEscaped = addslashes($autor1);
        $sql7 = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '$autorEscaped' LIMIT 1";
        $resultado7 = app_query($conexao, $sql7) or die(app_db_error($conexao));
        $row7 = app_fetch_array($resultado7, PDO::FETCH_BOTH);
        $autor1 = is_array($row7) ? normalizarTexto($row7['nome'] ?? $autor1) : $autor1;
    }

    $datamovf = '';
    if ($datamov !== '' && $datamov !== '0000-00-00' && $datamov !== '0000-00-00 00:00:00') {
        $tsMov = strtotime($datamov);
        if ($tsMov !== false) {
            $datamovf = date('d/m/Y', $tsMov);
        }
    }

    $datafim = '';
    $dataSort = '0000-00-00';
    if ($dataassoc !== '' && $dataassoc !== '0000-00-00' && $dataassoc !== '0000-00-00 00:00:00') {
        $tsAssoc = strtotime($dataassoc);
        if ($tsAssoc !== false) {
            $datafim = date('d/m/Y', $tsAssoc);
            $dataSort = date('Y-m-d', $tsAssoc);
        }
    }

    $title = '';
    $style = '';
    $style2 = "style='background-color: #ffffff;'";
    $statuscnh = 'CNH não cadastrada.';
    $validadefim = '—';
    $cnhLevel = 'sem_cnh';

    if ($validadeCNH !== '' && $validadeCNH !== '0000-00-00') {
        $validadeData = substr($validadeCNH, 0, 10);
        $tsVal = strtotime($validadeData);
        if ($tsVal !== false) {
            $validadefim = date('d/m/Y', $tsVal);
            $periodo = date('Y-m-d', strtotime($validadeData . ' -30 days'));

            if ($hoje >= $validadeData) {
                $title = "title='Carteira vencida.'";
                $style = "style='color: red;'";
                $statuscnh = 'Carteira vencida.';
                $style2 = "style='background-color: #d98a85;'";
                $cnhLevel = 'vencida';
            } elseif ($hoje >= $periodo) {
                $title = "title='Data de vencimento em menos de 30 dias.'";
                $style = "style='color: #000000;'";
                $statuscnh = 'Data de vencimento em menos de 30 dias.';
                $style2 = "style='background-color: #f6ffc7;'";
                $cnhLevel = 'alerta';
            } else {
                $title = "title='Carteira dentro do período de validade.'";
                $style = "style='color: blue;'";
                $statuscnh = 'Carteira dentro do período de validade.';
                $style2 = "style='background-color: #ffffff;'";
                $cnhLevel = 'ok';
            }
        }
    }

    $status = '';
    $matcond = '';
    if ($placaassoc !== '') {
        $sql3 = "SELECT status, matcond FROM bdfrota.tbveiculo WHERE placa = '$placaEscaped' LIMIT 1";
        $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
        $row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
        if (is_array($row3)) {
            $status = (string)($row3['status'] ?? '');
            $matcond = (string)($row3['matcond'] ?? '');
        }
    }

    $sql4 = "SELECT ccusto, nome, status FROM bdcorp.tbfuncionario WHERE matricula = '$matCondEscaped' LIMIT 1";
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
    $row4 = app_fetch_array($resultado4, PDO::FETCH_BOTH);

    $ccusto = '';
    $nomefunc = '';
    $statusani = '';
    if (is_array($row4)) {
        $ccusto = normalizarTexto($row4['ccusto'] ?? '');
        $nomefunc = normalizarTexto($row4['nome'] ?? '');
        $statusani = normalizarTexto($row4['status'] ?? '');
    }

    $nomefinal = ($nomecond === '') ? $nomefunc : $nomecond;

    $condutores[] = [
        'idtbcondutor' => $idtbcondutor,
        'matricula'    => $matricula,
        'nomefinal'    => $nomefinal,
        'placaassoc'   => $placaassoc,
        'statusani'    => $statusani,
        'datafim'      => $datafim,
        'dataSort'     => $dataSort,
        'numCnh'       => $numCnh,
        'categoriaCnh' => $categoriaCnh,
        'validadefim'  => $validadefim,
        'statuscnh'    => $statuscnh,
        'cnhLevel'     => $cnhLevel,
        'title'        => $title,
        'style'        => $style,
        'style2'       => $style2,
        'ccusto'       => $ccusto,
        'datamovf'     => $datamovf,
        'acao1'        => $acao1,
        'autor1'       => $autor1,
        'status_veic'  => $status,
        'matcond_veic' => $matcond,
    ];
}
?>

<!DOCTYPE html>
<html lang="pt-br">
  <head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Condutores Ativos" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="../src/images/favicon.png" />

    <title>Condutores Ativos | Portal FFA</title>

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
      .row > [class*="col-"] {
        min-width: 0;
        box-sizing: border-box;
      }

      .page-wrapper {
        width: 100%;
        max-width: 1600px;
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

      .table thead th,
      .table tfoot th {
        background-color: #f8fafc;
        color: #334155;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 0.7rem;
        letter-spacing: 0.03em;
        border-bottom: 2px solid #e2e8f0;
        white-space: nowrap;
        padding: 0.7rem 0.5rem;
      }

      .table tbody td {
        vertical-align: middle;
        font-size: 0.8rem;
        color: #1e293b;
        padding: 0.55rem 0.5rem;
      }

      .badge-code {
        background-color: #e2e8f0;
        color: #1e293b;
        font-weight: 600;
        padding: 0.25em 0.5em;
        border-radius: 6px;
        font-family: monospace;
        font-size: 0.78rem;
        display: inline-block;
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

      .badge-categoria {
        background-color: #f0fdf4;
        color: #166534;
        border: 1px solid #bbf7d0;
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
        padding: 0 3px;
        vertical-align: middle;
        cursor: pointer;
      }

      .btn-info-inline:hover {
        color: #0369a1;
      }

      .mobile-cond-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        background-color: #ffffff;
        padding: 1rem;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
      }

      .mobile-cond-card.card-cnh-vencida {
        border-left: 4px solid #dc2626;
        background-color: #fef2f2;
      }

      .mobile-cond-card.card-cnh-alerta {
        border-left: 4px solid #eab308;
        background-color: #fefce8;
      }

      @media (max-width: 575.98px) {
        .page-header-card h1 {
          font-size: 1.25rem;
        }

        .header-unit-badge {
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
                  <i class="fas fa-id-card-alt me-2"></i>Condutores Ativos
                </h1>
                <p class="mb-0 text-light opacity-75 small">
                  A associação e desassociação de veículo deve ser realizada através de checklist (vistoria).
                </p>
              </div>
              <div>
                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-unit-badge">
                  <i class="fas fa-map-marker-alt text-primary me-1"></i>
                  Unidade: <strong><?= htmlspecialchars($unidadef, ENT_QUOTES, 'UTF-8') ?></strong>
                  &middot; <strong><?= count($condutores) ?></strong> ativos
                </span>
              </div>
            </div>

            <!-- Aviso informativo -->
            <div class="alert alert-light border shadow-sm small text-secondary mb-3 mb-md-4" role="alert">
              <i class="fas fa-info-circle text-primary me-1"></i>
              Para otimizar o carregamento, nesta página estarão listados apenas os condutores com veículos com unidade em seu estado. Para visualizar todos os condutores ativos, filtre por <strong>TODOS</strong>.
            </div>

            <!-- Filtro e Atalhos -->
            <div class="card card-custom mb-3 mb-md-4">
              <div class="card-body p-3 p-md-4">
                <div class="row g-3 align-items-end justify-content-between">
                  <div class="col-12 col-md-5 col-lg-4">
                    <form action="./listagemcondutores.php" method="POST">
                      <label for="unidadeSelect" class="form-label">Selecione unidade</label>
                      <div class="d-flex gap-2">
                        <select id="unidadeSelect" class="form-select mobile-touch-input" name="unidade">
                          <option value="RJ" <?= ($unidadef === 'RJ') ? 'selected' : '' ?>>RJ</option>
                          <option value="PR" <?= ($unidadef === 'PR') ? 'selected' : '' ?>>PR</option>
                          <option value="SP" <?= ($unidadef === 'SP') ? 'selected' : '' ?>>SP</option>
                          <option value="MG" <?= ($unidadef === 'MG') ? 'selected' : '' ?>>MG</option>
                          <option value="TODOS" <?= ($unidadef === 'TODOS') ? 'selected' : '' ?>>TODOS</option>
                        </select>
                        <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                          <i class="fas fa-filter"></i> Filtrar
                        </button>
                      </div>
                    </form>
                  </div>

                  <?php if ($perfil == 4 && empty($npode)): ?>
                    <div class="col-12 col-md-7 col-lg-8">
                      <div class="row g-2 justify-content-md-end">
                        <div class="col-12 col-sm-4 col-lg-auto">
                          <form action="https://ffa.frotas.painel-telecom.com/gestao/importcnh.php" method="post" target="_blank" class="m-0">
                            <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-primary w-100 mobile-touch-btn px-3">
                              <i class="fas fa-file-import"></i> Importar CNHs em Lote
                            </button>
                          </form>
                        </div>

                        <div class="col-12 col-sm-4 col-lg-auto">
                          <form action="https://ffa.frotas.painel-telecom.com/gestao/listagemfuncionarios2.php" method="post" target="_blank" class="m-0">
                            <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-success w-100 mobile-touch-btn px-3">
                              <i class="fas fa-plus"></i> Cadastrar Nova CNH
                            </button>
                          </form>
                        </div>

                        <div class="col-12 col-sm-4 col-lg-auto">
                          <form action="https://ffa.frotas.painel-telecom.com/gestao/listagemcnh.php" method="post" target="_blank" class="m-0">
                            <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="perfil_autor" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline-secondary w-100 mobile-touch-btn px-3">
                              <i class="fas fa-list"></i> Listagens de CNHs Cadastradas
                            </button>
                          </form>
                        </div>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>

            <!-- Card Principal -->
            <div class="card card-custom">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold text-dark">
                  <i class="fas fa-users text-primary me-2"></i>Listagem de Condutores
                </span>
                <div class="d-flex flex-wrap gap-2 small">
                  <span class="badge bg-danger">CNH Vencida</span>
                  <span class="badge bg-warning text-dark">Vence em &lt; 30 dias</span>
                  <span class="badge bg-success">CNH Válida</span>
                </div>
              </div>

              <div class="card-body p-3 p-md-4">

                <!-- VISÃO MOBILE (< 992px) -->
                <div class="d-lg-none">
                  <div class="mb-3">
                    <label for="mobileSearchCond" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                      Buscar condutor
                    </label>
                    <div class="input-group">
                      <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                      <input type="search" id="mobileSearchCond" class="form-control mobile-touch-input" placeholder="Nome, matrícula, placa ou centro de custo...">
                    </div>
                  </div>

                  <?php if (empty($condutores)): ?>
                    <div class="text-center text-muted py-4">
                      Nenhum condutor ativo encontrado.
                    </div>
                  <?php else: ?>
                    <div id="mobileCondList" class="d-flex flex-column gap-3">
                      <?php foreach ($condutores as $cond):
                        $matSafe    = htmlspecialchars($cond['matricula'], ENT_QUOTES, 'UTF-8');
                        $nomeSafe   = htmlspecialchars($cond['nomefinal'], ENT_QUOTES, 'UTF-8');
                        $placaSafe  = htmlspecialchars($cond['placaassoc'], ENT_QUOTES, 'UTF-8');
                        $stAniSafe  = htmlspecialchars($cond['statusani'], ENT_QUOTES, 'UTF-8');
                        $dtAssSafe  = htmlspecialchars($cond['datafim'], ENT_QUOTES, 'UTF-8');
                        $numCnhSafe = htmlspecialchars($cond['numCnh'], ENT_QUOTES, 'UTF-8');
                        $catCnhSafe = htmlspecialchars($cond['categoriaCnh'], ENT_QUOTES, 'UTF-8');
                        $valSafe    = htmlspecialchars($cond['validadefim'], ENT_QUOTES, 'UTF-8');
                        $stCnhSafe  = htmlspecialchars($cond['statuscnh'], ENT_QUOTES, 'UTF-8');
                        $ccSafe     = htmlspecialchars($cond['ccusto'], ENT_QUOTES, 'UTF-8');
                        $dtMovSafe  = htmlspecialchars($cond['datamovf'], ENT_QUOTES, 'UTF-8');
                        $acaoSafe   = htmlspecialchars($cond['acao1'], ENT_QUOTES, 'UTF-8');
                        $autorSafe  = htmlspecialchars($cond['autor1'], ENT_QUOTES, 'UTF-8');

                        $cardClass = '';
                        $cnhBadge = 'bg-secondary';
                        if ($cond['cnhLevel'] === 'vencida') {
                            $cardClass = 'card-cnh-vencida';
                            $cnhBadge = 'bg-danger';
                        } elseif ($cond['cnhLevel'] === 'alerta') {
                            $cardClass = 'card-cnh-alerta';
                            $cnhBadge = 'bg-warning text-dark';
                        } elseif ($cond['cnhLevel'] === 'ok') {
                            $cnhBadge = 'bg-success';
                        }
                      ?>
                        <div class="mobile-cond-card <?= $cardClass ?>" data-search="<?= mb_strtolower("$matSafe $nomeSafe $placaSafe $ccSafe $stCnhSafe $numCnhSafe $catCnhSafe", 'UTF-8') ?>">
                          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                              <div class="fw-bold text-dark fs-6"><?= $nomeSafe ?></div>
                              <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                <span class="badge-code"><?= $matSafe ?></span>
                                <?php if ($placaSafe !== ''): ?>
                                  <span class="badge-placa"><?= $placaSafe ?></span>
                                <?php endif; ?>
                                <?php if ($catCnhSafe !== ''): ?>
                                  <span class="badge-categoria">Cat. <?= $catCnhSafe ?></span>
                                <?php endif; ?>
                              </div>
                            </div>
                            <span class="badge <?= $cnhBadge ?>"><?= $valSafe ?></span>
                          </div>

                          <div class="small text-muted mb-2">
                            <div><strong>Nº CNH:</strong> <?= $numCnhSafe !== '' ? $numCnhSafe : '—' ?></div>
                            <div><strong>Categoria:</strong> <?= $catCnhSafe !== '' ? $catCnhSafe : '—' ?></div>
                            <div><strong>Status CNH:</strong> <?= $stCnhSafe ?></div>
                            <div><strong>Status Aniel:</strong> <?= $stAniSafe !== '' ? $stAniSafe : '—' ?></div>
                            <div><strong>Centro de Custo:</strong> <?= $ccSafe !== '' ? $ccSafe : '—' ?></div>
                            <div><strong>Associado em:</strong> <?= $dtAssSafe !== '' ? $dtAssSafe : '—' ?></div>
                            <?php if ($dtMovSafe !== '' || $acaoSafe !== ''): ?>
                              <div><strong>Última atualização:</strong> <?= $dtMovSafe ?> <?= $acaoSafe !== '' ? "($acaoSafe - $autorSafe)" : '' ?></div>
                            <?php endif; ?>
                          </div>

                          <?php if ($perfil == 4 || $perfil == 5): ?>
                            <div class="d-flex gap-2 mt-3">
                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadoscondutor.php" target="_blank" class="flex-fill m-0">
                                <input type="hidden" name="matcond" value="<?= $matSafe ?>">
                                <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-outline-primary w-100 mobile-touch-btn">
                                  <i class="fas fa-user-clock"></i> Hist. Condutor
                                </button>
                              </form>

                              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadosplaca.php" target="_blank" class="flex-fill m-0">
                                <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="btn btn-outline-secondary w-100 mobile-touch-btn">
                                  <i class="fas fa-car"></i> Hist. Placa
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
                    <table id="tabela1" class="table table-striped table-hover align-middle w-100" style="font-size: 12px;">
                      <thead>
                        <tr>
                          <th>Matrícula</th>
                          <th>Nome</th>
                          <th>Placa</th>
                          <th>Status Aniel</th>
                          <th>Associado em</th>
                          <th>Num. CNH</th>
                          <th>Categoria</th>
                          <th>Venc. CNH</th>
                          <th>Status CNH</th>
                          <th>Centro de Custo</th>
                          <th>Atualizado em</th>
                          <th>Última atualização</th>
                          <th>Realizada por</th>
                        </tr>
                      </thead>

                      <tbody>
                        <?php foreach ($condutores as $cond):
                          $matSafe    = htmlspecialchars($cond['matricula'], ENT_QUOTES, 'UTF-8');
                          $nomeSafe   = htmlspecialchars($cond['nomefinal'], ENT_QUOTES, 'UTF-8');
                          $placaSafe  = htmlspecialchars($cond['placaassoc'], ENT_QUOTES, 'UTF-8');
                          $stAniSafe  = htmlspecialchars($cond['statusani'], ENT_QUOTES, 'UTF-8');
                          $dtAssSafe  = htmlspecialchars($cond['datafim'], ENT_QUOTES, 'UTF-8');
                          $dtSort     = htmlspecialchars($cond['dataSort'], ENT_QUOTES, 'UTF-8');
                          $numCnhSafe = htmlspecialchars($cond['numCnh'], ENT_QUOTES, 'UTF-8');
                          $catCnhSafe = htmlspecialchars($cond['categoriaCnh'], ENT_QUOTES, 'UTF-8');
                          $valSafe    = htmlspecialchars($cond['validadefim'], ENT_QUOTES, 'UTF-8');
                          $stCnhSafe  = htmlspecialchars($cond['statuscnh'], ENT_QUOTES, 'UTF-8');
                          $ccSafe     = htmlspecialchars($cond['ccusto'], ENT_QUOTES, 'UTF-8');
                          $dtMovSafe  = htmlspecialchars($cond['datamovf'], ENT_QUOTES, 'UTF-8');
                          $acaoSafe   = htmlspecialchars($cond['acao1'], ENT_QUOTES, 'UTF-8');
                          $autorSafe  = htmlspecialchars($cond['autor1'], ENT_QUOTES, 'UTF-8');
                          $titleAttr  = $cond['title'];
                          $styleAttr  = $cond['style'];
                          $style2Attr = $cond['style2'];
                        ?>
                          <tr <?= $style2Attr ?>>
                            <td class="text-nowrap"><span class="badge-code"><?= $matSafe ?></span></td>
                            <td class="text-nowrap fw-semibold">
                              <?= $nomeSafe ?>
                              <?php if ($perfil == 4 || $perfil == 5): ?>
                                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadoscondutor.php" target="_blank" class="d-inline">
                                  <input type="hidden" name="matcond" value="<?= $matSafe ?>">
                                  <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn-info-inline" title="Histórico Condutor">
                                    <span style="font-size: 15px;" class="material-symbols-outlined">info</span>
                                  </button>
                                </form>
                              <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                              <?php if ($placaSafe !== ''): ?>
                                <span class="badge-placa"><?= $placaSafe ?></span>
                              <?php endif; ?>
                              <?php if (($perfil == 4 || $perfil == 5) && $placaSafe !== ''): ?>
                                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/dadosplaca.php" target="_blank" class="d-inline">
                                  <input type="hidden" name="placa" value="<?= $placaSafe ?>">
                                  <input type="hidden" name="perfil" value="<?= htmlspecialchars((string)$perfil, ENT_QUOTES, 'UTF-8') ?>">
                                  <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
                                  <button type="submit" class="btn-info-inline" title="Histórico Placa">
                                    <span style="font-size: 15px;" class="material-symbols-outlined">info</span>
                                  </button>
                                </form>
                              <?php endif; ?>
                            </td>
                            <td><?= $stAniSafe ?></td>
                            <td class="text-nowrap" data-order="<?= $dtSort ?>"><?= $dtAssSafe ?></td>
                            <td class="text-nowrap"><?= $numCnhSafe !== '' ? $numCnhSafe : '—' ?></td>
                            <td class="text-nowrap">
                              <?php if ($catCnhSafe !== ''): ?>
                                <span class="badge-categoria"><?= $catCnhSafe ?></span>
                              <?php else: ?>
                                —
                              <?php endif; ?>
                            </td>
                            <td class="text-nowrap" <?= $titleAttr ?> <?= $styleAttr ?>><?= $valSafe ?></td>
                            <td><?= $stCnhSafe ?></td>
                            <td><?= $ccSafe ?></td>
                            <td class="text-nowrap"><?= $dtMovSafe ?></td>
                            <td><?= $acaoSafe ?></td>
                            <td><?= $autorSafe ?></td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>

                      <tfoot>
                        <tr>
                          <th>Matrícula</th>
                          <th>Nome</th>
                          <th>Placa</th>
                          <th>Status Aniel</th>
                          <th>Associado em</th>
                          <th>Num. CNH</th>
                          <th>Categoria</th>
                          <th>Venc. CNH</th>
                          <th>Status CNH</th>
                          <th>Centro de Custo</th>
                          <th>Atualizado em</th>
                          <th>Última atualização</th>
                          <th>Realizada por</th>
                        </tr>
                      </tfoot>
                    </table>
                  </div>
                </div>

                <!-- Ações inferiores -->
                <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row justify-content-end gap-2">
                  <a class="btn btn-outline-secondary mobile-touch-btn px-4" href="./listagemgeralcondutores.php">
                    <i class="fas fa-users"></i> Listar Todos Condutores
                  </a>

                  <form action="https://ffa.frotas.painel-telecom.com/gestao/control/gerarexcelcondativos.php" method="POST" class="m-0">
                    <input type="hidden" name="unidadef" value="<?= htmlspecialchars($unidadef, ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" class="btn btn-success w-100 mobile-touch-btn px-4">
                      <i class="fas fa-file-excel"></i> Excel Condutores Ativos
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
      $(document).ready(function () {
        $('#mobileSearchCond').on('input', function () {
          var termo = $(this).val().toLowerCase().trim();
          $('#mobileCondList .mobile-cond-card').each(function () {
            var texto = $(this).data('search') || '';
            $(this).toggle(texto.indexOf(termo) !== -1);
          });
        });

        if (typeof $.fn.DataTable === 'function' && $('#tabela1').length) {
          $('#tabela1').DataTable({
            scrollX: true,
            pageLength: 25,
            lengthMenu: [[10, 25, 50, 100, -1], [10, 25, 50, 100, "Todos"]],
            order: [[4, 'asc']],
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
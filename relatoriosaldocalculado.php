<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function escapeSqlCalculoSaldo($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryCalculoSaldo($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarAssocCalculoSaldo($resultado)
{
    if (!$resultado) {
        return null;
    }
    if (function_exists('app_fetch_assoc')) {
        return app_fetch_assoc($resultado);
    }
    if (function_exists('app_fetch_array')) {
        $params = (new ReflectionFunction('app_fetch_array'))->getNumberOfParameters();
        return $params >= 2
            ? app_fetch_array($resultado, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)
            : app_fetch_array($resultado);
    }
    return null;
}

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
}

include "conecta2.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $conexao ?? ($con ?? null);

$datai = "";
$diaSemana = "";
$gerenteFiltro = "";
$arrayFinal = [];
$exportacaoExcel = [];

if (isset($_POST['datai']) && trim((string)$_POST['datai']) !== '') {
    $dataiRaw = trim((string)$_POST['datai']);
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataiRaw)) {
        $dtVal = DateTime::createFromFormat('Y-m-d', $dataiRaw);
        if ($dtVal && $dtVal->format('Y-m-d') === $dataiRaw) {
            $datai = $dataiRaw;
            $numeroDiaSemana = (int)$dtVal->format('N');
            if ($numeroDiaSemana !== 1) {
                $dtSeg = clone $dtVal;
                $dtSeg->modify('monday this week');
                $diaSemana = $dtSeg->format('Y-m-d');
            } else {
                $diaSemana = $dtVal->format('Y-m-d');
            }

            $sqlFuncionarios = "SELECT nome, matricula, ccusto, status FROM bdcorp.tbfuncionario";
            $stmtFunc = executarQueryCalculoSaldo($dbLink, $sqlFuncionarios) or die(app_db_error($dbLink));

            $funcionarios = [];
            while ($rowFunc = buscarAssocCalculoSaldo($stmtFunc)) {
                if (!is_array($rowFunc)) {
                    continue;
                }
                $funcionarios[$rowFunc['matricula']] = [
                    'nome'   => $rowFunc['nome'],
                    'ccusto' => $rowFunc['ccusto'],
                    'status' => $rowFunc['status'],
                ];
            }

            $queryGerente = "";
            if (isset($_POST['gerente']) && trim((string)$_POST['gerente']) !== '') {
                $gerenteFiltro = trim((string)$_POST['gerente']);
                $gerenteEsc = escapeSqlCalculoSaldo($dbLink, $gerenteFiltro);
                $queryGerente = "AND tg.matricula = '$gerenteEsc'";
            }

            $diaSemanaEsc = escapeSqlCalculoSaldo($dbLink, $diaSemana);

            $sqlSaldo = "
                SELECT
                    sldprjtd AS cota_inicial_tecnico,
                    ts.saldo_real_calculado,
                    tu.matricula AS matricula_tecnico,
                    tsup.matricula AS matricula_supervisor,
                    tc.matricula AS matricula_coordenador,
                    tg.matricula AS matricula_gerente,
                    tg.valor AS orcamento_atual_gerente,
                    tg.saldoinicial AS saldo_inicial_gerente,
                    hcrc.valor AS orcamento_atual_coordenador,
                    hcrc.valor AS saldo_inicial_coordenador
                FROM bdfrota.tbsaldo ts
                JOIN bdcorp.tbusuario tu ON ts.matricula = tu.matricula
                JOIN bdcorp.tbsupervisor tsup ON tu.idtbsupervisor = tsup.idtbsupervisor
                JOIN bdcorp.tbcoord tc ON tsup.idtbcoordenador = tc.idtbcoordenador
                JOIN bdcorp.tbgerente tg ON tg.idtbgerente = tc.idtbgerente
                JOIN bdfrota.historico_cota_recebida_coordenador hcrc ON tc.matricula = hcrc.matricula
                    AND hcrc.data_referencia = '$diaSemanaEsc'
                JOIN bdfrota.historico_cota_recebida_gerente hcrg ON tg.matricula = hcrg.matricula
                    AND hcrg.data_referencia = '$diaSemanaEsc'
                WHERE ts.data = '$diaSemanaEsc'
                $queryGerente
            ";

            $stmt = executarQueryCalculoSaldo($dbLink, $sqlSaldo) or die(app_db_error($dbLink));

            while ($row = buscarAssocCalculoSaldo($stmt)) {
                if (!is_array($row)) {
                    continue;
                }

                $matGerente = $row['matricula_gerente'];
                $matCoord = $row['matricula_coordenador'];
                $matSup = $row['matricula_supervisor'];
                $matTecnico = $row['matricula_tecnico'];

                $nomeGerente = $funcionarios[$matGerente]['nome'] ?? 'N/A';
                $ccustoGerente = $funcionarios[$matGerente]['ccusto'] ?? 'N/A';
                $nomeCoordenador = $funcionarios[$matCoord]['nome'] ?? 'N/A';
                $ccustoCoordenador = $funcionarios[$matCoord]['ccusto'] ?? 'N/A';
                $nomeSupervisor = $funcionarios[$matSup]['nome'] ?? 'N/A';
                $ccustoSupervisor = $funcionarios[$matSup]['ccusto'] ?? 'N/A';
                $nomeTecnico = $funcionarios[$matTecnico]['nome'] ?? 'N/A';
                $ccustoTecnico = $funcionarios[$matTecnico]['ccusto'] ?? 'N/A';
                $statusTecnico = $funcionarios[$matTecnico]['status'] ?? 'N/A';

                if (!isset($arrayFinal[$matGerente])) {
                    $arrayFinal[$matGerente] = [
                        "nome_gerente"              => $nomeGerente,
                        "ccusto_gerente"            => $ccustoGerente,
                        "orcamento_atual_gerente"   => $row['orcamento_atual_gerente'] ?? 0,
                        "orcamento_inicial_gerente" => $row['saldo_inicial_gerente'] ?? 0,
                        "coordenadores"             => [],
                    ];
                }

                if (!isset($arrayFinal[$matGerente]['coordenadores'][$matCoord])) {
                    $arrayFinal[$matGerente]['coordenadores'][$matCoord] = [
                        "nome_coordenador"          => $nomeCoordenador,
                        "ccusto_coordenador"        => $ccustoCoordenador,
                        "saldo_atual_coordenador"   => $row['orcamento_atual_coordenador'] ?? 0,
                        "saldo_inicial_coordenador" => $row['saldo_inicial_coordenador'] ?? 0,
                        "supervisores"              => [],
                    ];
                }

                if (!isset($arrayFinal[$matGerente]['coordenadores'][$matCoord]['supervisores'][$matSup])) {
                    $arrayFinal[$matGerente]['coordenadores'][$matCoord]['supervisores'][$matSup] = [
                        "nome_supervisor"   => $nomeSupervisor,
                        "ccusto_supervisor" => $ccustoSupervisor,
                        "tecnicos"          => [],
                    ];
                }

                $cota_inicial = (float)($row['cota_inicial_tecnico'] ?? 0);
                $saldo_real_calculado = (float)($row['saldo_real_calculado'] ?? 0);
                $cota_repasse_gerente = $cota_inicial * 0.10;
                $cota_repasse_coordenador = $cota_inicial * 0.10;

                $arrayFinal[$matGerente]['coordenadores'][$matCoord]['supervisores'][$matSup]['tecnicos'][$matTecnico] = [
                    "nome_tecnico"            => $nomeTecnico,
                    "ccusto_tecnico"          => $ccustoTecnico,
                    "cota_inicial"            => $cota_inicial,
                    "saldo_real_calculado"    => $saldo_real_calculado,
                    "status"                  => $statusTecnico,
                    "cota_repasse_gerente"    => $cota_repasse_gerente,
                    "cota_repasse_coordenador"=> $cota_repasse_coordenador,
                ];
            }

            foreach ($arrayFinal as $matGer => $dadosGer) {
                $exportacaoExcel[] = [
                    'Nível Hierárquico'         => 'Gerente: ' . $dadosGer['nome_gerente'],
                    'Matrícula'                 => $matGer,
                    'CCusto'                    => $dadosGer['ccusto_gerente'],
                    'Cota Inicial (Técnico)'    => '',
                    'Saldo Real Calculado'      => '',
                    'Repasse Gerente (10%)'     => '',
                    'Repasse Coordenador (10%)' => '',
                    'Orçamento Inicial (G/C)'   => 'R$ ' . number_format((float)$dadosGer['orcamento_inicial_gerente'], 2, ',', '.'),
                ];

                foreach ($dadosGer['coordenadores'] as $matC => $dadosC) {
                    $exportacaoExcel[] = [
                        'Nível Hierárquico'         => '  Coordenador: ' . $dadosC['nome_coordenador'],
                        'Matrícula'                 => $matC,
                        'CCusto'                    => $dadosC['ccusto_coordenador'],
                        'Cota Inicial (Técnico)'    => '',
                        'Saldo Real Calculado'      => '',
                        'Repasse Gerente (10%)'     => '',
                        'Repasse Coordenador (10%)' => '',
                        'Orçamento Inicial (G/C)'   => 'R$ ' . number_format((float)$dadosC['saldo_inicial_coordenador'], 2, ',', '.'),
                    ];

                    foreach ($dadosC['supervisores'] as $matS => $dadosS) {
                        $exportacaoExcel[] = [
                            'Nível Hierárquico'         => '    Supervisor: ' . $dadosS['nome_supervisor'],
                            'Matrícula'                 => $matS,
                            'CCusto'                    => $dadosS['ccusto_supervisor'],
                            'Cota Inicial (Técnico)'    => '',
                            'Saldo Real Calculado'      => '',
                            'Repasse Gerente (10%)'     => '',
                            'Repasse Coordenador (10%)' => '',
                            'Orçamento Inicial (G/C)'   => '',
                        ];

                        foreach ($dadosS['tecnicos'] as $matT => $dadosT) {
                            if ($dadosT['status'] !== 'Demitido') {
                                $exportacaoExcel[] = [
                                    'Nível Hierárquico'         => '      Técnico: ' . $dadosT['nome_tecnico'],
                                    'Matrícula'                 => $matT,
                                    'CCusto'                    => $dadosT['ccusto_tecnico'],
                                    'Cota Inicial (Técnico)'    => 'R$ ' . number_format((float)$dadosT['cota_inicial'], 2, ',', '.'),
                                    'Saldo Real Calculado'      => 'R$ ' . number_format((float)$dadosT['saldo_real_calculado'], 2, ',', '.'),
                                    'Repasse Gerente (10%)'     => 'R$ ' . number_format((float)$dadosT['cota_repasse_gerente'], 2, ',', '.'),
                                    'Repasse Coordenador (10%)' => 'R$ ' . number_format((float)$dadosT['cota_repasse_coordenador'], 2, ',', '.'),
                                    'Orçamento Inicial (G/C)'   => '',
                                ];
                            }
                        }
                    }
                }
            }
        }
    }
}

$opcoesGerentes = [];
$sqlG = "SELECT g.matricula, f.nome
         FROM bdcorp.tbgerente g
         JOIN bdcorp.tbfuncionario f ON g.matricula = f.matricula
         WHERE f.status = 'Ativo'
         ORDER BY f.nome";
$resG = executarQueryCalculoSaldo($dbLink, $sqlG);
if ($resG) {
    while ($g = buscarAssocCalculoSaldo($resG)) {
        if (is_array($g)) {
            $opcoesGerentes[] = $g;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Relatório Cálculo Saldo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Relatório Cálculo Saldo | Portal FFA</title>

  <link href="https://cdn.datatables.net/2.1.6/css/dataTables.dataTables.css" rel="stylesheet" />
  <link href="https://cdn.datatables.net/buttons/3.1.2/css/buttons.dataTables.css" rel="stylesheet" />
  <link href="src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
      color: #1e293b;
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
      max-width: 1420px;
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
      font-size: 0.9rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.92rem;
    }

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .table-calculo-saldo {
      font-size: 0.84rem;
    }

    .table-calculo-saldo th,
    .table-calculo-saldo td {
      vertical-align: middle;
    }

    .dt-button.buttons-excel,
    .dt-button.buttons-excel:hover {
      background-color: #28a745 !important;
      border-color: #28a745 !important;
      color: #ffffff !important;
    }

    .dt-button.buttons-excel:focus,
    .dt-button.buttons-excel:active {
      background-color: #1e7e34 !important;
      border-color: #1c7430 !important;
      color: #ffffff !important;
      box-shadow: 0 0 0 0.2rem rgba(40, 167, 69, 0.5) !important;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .mobile-touch-btn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-calculator me-2"></i>Relatório Cálculo Saldo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Visão hierárquica de cotas iniciais, saldos calculados e repasses por semana
                <?php if ($diaSemana !== ''): ?>
                  · Semana: <?= htmlspecialchars(date('d/m/Y', strtotime($diaSemana)), ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($exportacaoExcel)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarCalculoSaldoExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Exportar Excel</span>
                </button>
              <?php endif; ?>
              <a href="./dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar para Dashboard</span>
              </a>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Consulta
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-md-6">
                  <label class="form-label" for="datai">
                    Semana (Segunda-feira) <span class="text-danger">*</span>
                  </label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="datai"
                    name="datai"
                    value="<?= htmlspecialchars($datai, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-md-6">
                  <label class="form-label" for="gerente">
                    Gerente
                  </label>
                  <select class="form-select mobile-touch-input" id="gerente" name="gerente">
                    <option value="">-- Todos --</option>
                    <?php foreach ($opcoesGerentes as $g): ?>
                      <?php $matGEsc = htmlspecialchars((string)$g['matricula'], ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $matGEsc ?>" <?= ($gerenteFiltro === (string)$g['matricula']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars((string)$g['nome'] . ' (' . (string)$g['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </div>

                <div class="col-12">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Resultados -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-sitemap me-2 text-primary"></i>Hierarquia e Cálculo de Saldos
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($arrayFinal) ?> gerente(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <?php if (!empty($arrayFinal)): ?>
                <div class="table-responsive">
                  <table id="datatablesSimple" class="table table-bordered table-hover table-calculo-saldo align-middle mb-0 w-100">
                    <thead class="table-light">
                      <tr>
                        <th class="text-nowrap">Nível Hierárquico</th>
                        <th class="text-nowrap">Matrícula</th>
                        <th class="text-nowrap">CCusto</th>
                        <th class="text-nowrap text-end">Cota Inicial (Técnico)</th>
                        <th class="text-nowrap text-end">Saldo Real Calculado</th>
                        <th class="text-nowrap text-end">Repasse Gerente (10%)</th>
                        <th class="text-nowrap text-end">Repasse Coordenador (10%)</th>
                        <th class="text-nowrap text-end">Orçamento Inicial (G/C)</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($arrayFinal as $matGerente => $dadosGerente): ?>
                        <tr class="table-primary">
                          <td class="text-nowrap">
                            <i class="fas fa-user-tie me-1"></i>Gerente: <?= htmlspecialchars((string)$dadosGerente['nome_gerente'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap"><?= htmlspecialchars((string)$matGerente, ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars((string)$dadosGerente['ccusto_gerente'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td></td>
                          <td></td>
                          <td></td>
                          <td></td>
                          <td class="text-nowrap text-end">
                            R$ <?= number_format((float)$dadosGerente['orcamento_inicial_gerente'], 2, ',', '.') ?>
                          </td>
                        </tr>

                        <?php foreach ($dadosGerente['coordenadores'] as $matCoord => $dadosCoord): ?>
                          <tr class="table-info">
                            <td class="text-nowrap">
                              &nbsp;&nbsp;&nbsp;&nbsp;<i class="fas fa-sitemap me-1"></i>Coordenador: <?= htmlspecialchars((string)$dadosCoord['nome_coordenador'], ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td class="text-nowrap"><?= htmlspecialchars((string)$matCoord, ENT_QUOTES, 'UTF-8') ?></td>
                            <td class="text-nowrap"><?= htmlspecialchars((string)$dadosCoord['ccusto_coordenador'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td></td>
                            <td class="text-nowrap text-end">
                              R$ <?= number_format((float)$dadosCoord['saldo_inicial_coordenador'], 2, ',', '.') ?>
                            </td>
                          </tr>

                          <?php foreach ($dadosCoord['supervisores'] as $matSup => $dadosSup): ?>
                            <tr class="table-light">
                              <td class="text-nowrap">
                                &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<i class="fas fa-user-shield me-1"></i>Supervisor: <?= htmlspecialchars((string)$dadosSup['nome_supervisor'], ENT_QUOTES, 'UTF-8') ?>
                              </td>
                              <td class="text-nowrap"><?= htmlspecialchars((string)$matSup, ENT_QUOTES, 'UTF-8') ?></td>
                              <td class="text-nowrap"><?= htmlspecialchars((string)$dadosSup['ccusto_supervisor'], ENT_QUOTES, 'UTF-8') ?></td>
                              <td></td>
                              <td></td>
                              <td></td>
                              <td></td>
                              <td></td>
                            </tr>

                            <?php foreach ($dadosSup['tecnicos'] as $matTecnico => $dadosTecnico): ?>
                              <?php if ($dadosTecnico['status'] !== 'Demitido'): ?>
                                <tr>
                                  <td class="text-nowrap">
                                    &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<i class="fas fa-tools me-1"></i>Técnico: <?= htmlspecialchars((string)$dadosTecnico['nome_tecnico'], ENT_QUOTES, 'UTF-8') ?>
                                  </td>
                                  <td class="text-nowrap"><?= htmlspecialchars((string)$matTecnico, ENT_QUOTES, 'UTF-8') ?></td>
                                  <td class="text-nowrap"><?= htmlspecialchars((string)$dadosTecnico['ccusto_tecnico'], ENT_QUOTES, 'UTF-8') ?></td>
                                  <td class="text-nowrap text-end">R$ <?= number_format((float)$dadosTecnico['cota_inicial'], 2, ',', '.') ?></td>
                                  <td class="text-nowrap text-end">R$ <?= number_format((float)$dadosTecnico['saldo_real_calculado'], 2, ',', '.') ?></td>
                                  <td class="text-nowrap text-end">R$ <?= number_format((float)$dadosTecnico['cota_repasse_gerente'], 2, ',', '.') ?></td>
                                  <td class="text-nowrap text-end">R$ <?= number_format((float)$dadosTecnico['cota_repasse_coordenador'], 2, ',', '.') ?></td>
                                  <td></td>
                                </tr>
                              <?php endif; ?>
                            <?php endforeach; ?>
                          <?php endforeach; ?>
                        <?php endforeach; ?>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p class="text-muted mb-0">
                  Selecione uma semana ou nenhum dado foi encontrado para a semana selecionada
                  (<?= htmlspecialchars($datai, ENT_QUOTES, 'UTF-8') ?>).
                </p>
              <?php endif; ?>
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

  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://code.jquery.com/jquery-3.7.1.js"></script>
  <script src="https://cdn.datatables.net/2.1.6/js/dataTables.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.1.2/js/dataTables.buttons.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.1.2/js/buttons.dataTables.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/pdfmake.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdfmake/0.2.7/vfs_fonts.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.1.2/js/buttons.html5.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/3.1.2/js/buttons.print.min.js"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
  <script src="src/js/scripts.js"></script>

  <script>
    const DADOS_EXCEL_CALCULO_SALDO = <?= json_encode($exportacaoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const DATA_SEMANA_SALDO = <?= json_encode($diaSemana, JSON_UNESCAPED_UNICODE) ?>;

    function exportarCalculoSaldoExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      let worksheet;
      if (Array.isArray(DADOS_EXCEL_CALCULO_SALDO) && DADOS_EXCEL_CALCULO_SALDO.length > 0) {
        worksheet = XLSX.utils.json_to_sheet(DADOS_EXCEL_CALCULO_SALDO);
      } else {
        const tabela = document.getElementById('datatablesSimple');
        worksheet = XLSX.utils.table_to_sheet(tabela);
      }

      const workbook = XLSX.utils.book_new();
      XLSX.utils.book_append_sheet(workbook, worksheet, 'Cálculo Saldo');

      const nomeArquivo = DATA_SEMANA_SALDO
        ? ('relatorio-calculo-saldo_' + DATA_SEMANA_SALDO + '.xlsx')
        : 'relatorio-calculo-saldo.xlsx';

      const xlsxFile = XLSX.write(workbook, { bookType: 'xlsx', type: 'array' });
      const blob = new Blob([xlsxFile], {
        type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
      });
      const url = URL.createObjectURL(blob);

      const link = document.createElement('a');
      link.href = url;
      link.download = nomeArquivo;
      document.body.appendChild(link);
      link.click();
      document.body.removeChild(link);

      setTimeout(function () {
        URL.revokeObjectURL(url);
      }, 1000);
    }

    $(document).ready(function () {
      if ($('#datatablesSimple').length) {
        new DataTable('#datatablesSimple', {
          ordering: false,
          layout: {
            topStart: {
              buttons: [
                {
                  extend: 'excelHtml5',
                  text: 'Exportar para Excel',
                  title: 'Relatório Remanejamento'
                }
              ]
            }
          },
          language: {
            decimal: '',
            emptyTable: 'Nada para exibir',
            info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
            infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
            infoFiltered: '(filtrado do total de _MAX_ registros)',
            infoPostFix: '',
            thousands: ',',
            lengthMenu: 'Exibir _MENU_ registros',
            loadingRecords: 'Carregando...',
            processing: 'Processando...',
            search: 'Buscar:',
            zeroRecords: 'Nenhum resultado encontrado',
            paginate: {
              first: 'Primeira',
              last: 'Última',
              next: 'Próxima',
              previous: 'Anterior'
            }
          },
          lengthMenu: [
            [25, 50, 100, -1],
            [25, 50, 100, 'All']
          ]
        });
      }
    });
  </script>
</body>

</html>
<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

function escapeSqlExtratoGerente($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryExtratoGerente($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarAssocExtratoGerente($resultado)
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

$nome = ($_SESSION['nome'] ?? '');
$usuariof = ($_SESSION['usuario'] ?? '');
$matriculaSessao = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matriculaSessao;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
}

include "conecta2.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $conexao ?? ($con ?? null);

$dataiRaw = isset($_POST['datai']) ? trim((string)$_POST['datai']) : '';
$datai = '';
$diaSemana = '';
$gerenteFiltro = isset($_POST['gerente']) ? trim((string)$_POST['gerente']) : '';

$arrayFinal = [];
$exportResumoExcel = [];
$exportTransacoesExcel = [];

if ($dataiRaw !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataiRaw)) {
    $dtDatai = DateTime::createFromFormat('Y-m-d', $dataiRaw);
    if ($dtDatai && $dtDatai->format('Y-m-d') === $dataiRaw) {
        $datai = $dataiRaw;
        $numeroDiaSemana = (int)$dtDatai->format('N');
        if ($numeroDiaSemana !== 1) {
            $dtSeg = clone $dtDatai;
            $dtSeg->modify('monday this week');
            $diaSemana = $dtSeg->format('Y-m-d');
        } else {
            $diaSemana = $dtDatai->format('Y-m-d');
        }

        $sqlFuncionarios = "SELECT nome, matricula, ccusto FROM bdcorp.tbfuncionario";
        $stmtFunc = executarQueryExtratoGerente($dbLink, $sqlFuncionarios);

        $funcionarios = [];
        if ($stmtFunc) {
            while ($rowFunc = buscarAssocExtratoGerente($stmtFunc)) {
                if (!is_array($rowFunc)) {
                    continue;
                }
                $matFunc = trim((string)($rowFunc['matricula'] ?? ''));
                if ($matFunc !== '') {
                    $funcionarios[$matFunc] = [
                        'nome'   => trim(($rowFunc['nome'] ?? '')),
                        'ccusto' => trim(($rowFunc['ccusto'] ?? '')),
                    ];
                }
            }
        }

        $sqlGerente = '';
        if ($gerenteFiltro !== '') {
            $gerenteEsc = escapeSqlExtratoGerente($dbLink, $gerenteFiltro);
            $sqlGerente = "WHERE matricula_gerente = '$gerenteEsc'";
        }

        $dataiEsc = escapeSqlExtratoGerente($dbLink, $datai);

        $sqlSaldo = "
            WITH cte_debito AS (
                SELECT
                    tg.matricula AS matricula_gerente,
                    tl.matricula AS matricula_aprovante,
                    tl.valor_novo AS valor,
                    '' AS saldo_atual,
                    'debito' AS tipo,
                    tl.acao AS descricao,
                    tl.data_e_hora AS data_transacao
                FROM bdcorp.tbgerente tg
                JOIN bdfrota.tblog tl ON tl.mat_autor = tg.matricula
                WHERE tl.flag = 2
                  AND (
                    tl.acao = 'Aceitou orçamento extra'
                    OR tl.acao = 'Aceitou or?amento extra'
                    OR tl.acao = 'Distribuição de orçamento extra'
                    OR tl.acao = 'Aceitou cota extra Escalonada'
                  )
                  AND DATE(tl.data_e_hora) >= '$dataiEsc'
            ),
            cte_credito AS (
                SELECT
                    tg.matricula AS matricula_gerente,
                    tl.mat_autor AS matricula_aprovante,
                    tl.valor_novo AS valor,
                    '' AS saldo_atual,
                    'credito' AS tipo,
                    'Recebimento de Orçamento Complementar' AS descricao,
                    tl.data_e_hora AS data_transacao
                FROM bdcorp.tbgerente tg
                JOIN bdfrota.tblog tl ON tl.matricula = tg.matricula
                WHERE tl.flag = 2
                  AND tl.acao = 'Orçamento extra frota'
                  AND DATE(tl.data_e_hora) >= '$dataiEsc'
            ),
            cte_saldo_inicial AS (
                SELECT
                    tg.matricula AS matricula_gerente,
                    '' AS matricula_aprovante,
                    hc.valor AS valor,
                    tg.valor AS saldo_atual,
                    'inicial' AS tipo,
                    'Saldo Inicial' AS descricao,
                    hc.data_referencia AS data_transacao
                FROM bdcorp.tbgerente tg
                JOIN bdfrota.historico_cota_recebida_gerente hc ON tg.matricula = hc.matricula
                WHERE hc.data_referencia = '$dataiEsc'
            )
            SELECT *
            FROM (
                SELECT * FROM cte_debito
                UNION ALL
                SELECT * FROM cte_credito
                UNION ALL
                SELECT * FROM cte_saldo_inicial
            ) AS uniao
            $sqlGerente
            ORDER BY uniao.matricula_gerente, uniao.data_transacao
        ";

        $stmtSaldo = executarQueryExtratoGerente($dbLink, $sqlSaldo);
        if ($stmtSaldo) {
            while ($row = buscarAssocExtratoGerente($stmtSaldo)) {
                if (!is_array($row)) {
                    continue;
                }

                $matGer = trim((string)($row['matricula_gerente'] ?? ''));
                $matAprov = trim((string)($row['matricula_aprovante'] ?? ''));
                $tipoRow = (string)($row['tipo'] ?? '');
                $descRow = trim(($row['descricao'] ?? ''));
                $dataTransacao = trim((string)($row['data_transacao'] ?? ''));
                $valorFloat = is_numeric($row['valor'] ?? null) ? (float)$row['valor'] : 0.0;
                $saldoAtualFloat = is_numeric($row['saldo_atual'] ?? null) ? (float)$row['saldo_atual'] : 0.0;

                if ($matGer === '') {
                    continue;
                }

                if (!isset($arrayFinal[$matGer])) {
                    $arrayFinal[$matGer] = [
                        'matricula'     => $matGer,
                        'nome'          => $funcionarios[$matGer]['nome'] ?? 'Desconhecido',
                        'ccusto'        => $funcionarios[$matGer]['ccusto'] ?? '',
                        'saldo_inicial' => 0.0,
                        'saldo_atual'   => 0.0,
                        'transacoes'    => [],
                    ];
                }

                if ($tipoRow === 'inicial') {
                    $arrayFinal[$matGer]['saldo_inicial'] = $valorFloat;
                    $arrayFinal[$matGer]['saldo_atual'] = $saldoAtualFloat;
                } else {
                    $autorNome = $funcionarios[$matAprov]['nome'] ?? $matAprov;
                    $arrayFinal[$matGer]['transacoes'][] = [
                        'tipo'      => $tipoRow,
                        'descricao' => $descRow,
                        'autor'     => $autorNome,
                        'valor'     => $valorFloat,
                        'data'      => $dataTransacao,
                    ];

                    $exportTransacoesExcel[] = [
                        'Matrícula Gerente'   => $matGer,
                        'Gerente'             => $arrayFinal[$matGer]['nome'],
                        'Centro de Custo'     => $arrayFinal[$matGer]['ccusto'],
                        'Data'                => $dataTransacao,
                        'Tipo'                => $tipoRow,
                        'Descrição'           => $descRow,
                        'Autor / Beneficiário'=> $autorNome,
                        'Valor'               => number_format($valorFloat, 2, ',', '.'),
                    ];
                }
            }
        }

        foreach ($arrayFinal as $matGer => $infoGer) {
            $exportResumoExcel[] = [
                'Matrícula'       => $matGer,
                'Gerente'         => $infoGer['nome'],
                'Centro de Custo' => $infoGer['ccusto'],
                'Saldo Inicial'   => number_format((float)$infoGer['saldo_inicial'], 2, ',', '.'),
                'Qtd. Transações' => count($infoGer['transacoes']),
            ];
        }
    }
}

$opcoesGerentes = [];
$sqlG = "SELECT g.matricula, f.nome
         FROM bdcorp.tbgerente g
         JOIN bdcorp.tbfuncionario f ON g.matricula = f.matricula
         ORDER BY f.nome";
$resG = executarQueryExtratoGerente($dbLink, $sqlG);
if ($resG) {
    while ($g = buscarAssocExtratoGerente($resG)) {
        if (!is_array($g)) {
            continue;
        }
        $matG = trim((string)($g['matricula'] ?? ''));
        $nomeG = trim(($g['nome'] ?? ''));
        if ($matG !== '') {
            $opcoesGerentes[] = [
                'matricula' => $matG,
                'nome'      => $nomeG,
            ];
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
  <meta name="description" content="FFA Infraestrutura - Extrato de Orçamento por Gerente" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />

  <title>Extrato de Orçamento Gerente | Portal FFA</title>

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
      max-width: 1360px;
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

    .bg-red {
      background-color: #ffd6d6 !important;
    }

    .bg-green {
      background-color: #d6ffda !important;
    }

    .details-control {
      cursor: pointer;
      font-weight: 700;
      user-select: none;
      min-width: 44px;
    }

    .table-extrato-gerente {
      font-size: 0.85rem;
    }

    .table-extrato-gerente th,
    .table-extrato-gerente td {
      vertical-align: middle;
    }

    div.dt-buttons .dt-button.btn-success,
    div.dt-buttons .dt-button.btn-success:hover {
      background: #198754 !important;
      border-color: #198754 !important;
      color: #fff !important;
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
                <i class="fas fa-wallet me-2"></i>Extrato de Orçamento por Gerente
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Movimentações de débito, crédito e saldo inicial por gerente
                <?php if ($diaSemana !== ''): ?>
                  · Semana de referência: <?= htmlspecialchars(date('d/m/Y', strtotime($diaSemana)), ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <?php if (!empty($arrayFinal)): ?>
                <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarExtratoGerenteExcel()">
                  <i class="fas fa-file-excel"></i>
                  <span>Exportar Excel</span>
                </button>
              <?php endif; ?>
              <a href="./dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Dashboard</span>
              </a>
            </div>
          </div>

          <!-- Card Filtro -->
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
                      <?php $matGEsc = htmlspecialchars($g['matricula'], ENT_QUOTES, 'UTF-8'); ?>
                      <option value="<?= $matGEsc ?>" <?= ($gerenteFiltro === $g['matricula']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($g['nome'] . ' (' . $g['matricula'] . ')', ENT_QUOTES, 'UTF-8') ?>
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
                <i class="fas fa-table me-2 text-primary"></i>Resumo e Transações por Gerente
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($arrayFinal) ?> gerente(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <?php if (!empty($arrayFinal)): ?>
                <div class="table-responsive">
                  <table id="datatablesSimple" class="table table-bordered table-striped table-hover table-extrato-gerente align-middle mb-0 w-100">
                    <thead class="table-light">
                      <tr>
                        <th class="text-center" style="width: 56px;"></th>
                        <th class="text-nowrap">Gerente</th>
                        <th class="text-nowrap">Centro de Custo</th>
                        <th class="text-nowrap text-end">Saldo Inicial</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($arrayFinal as $gerenteInfo): ?>
                        <?php
                        $jsonTransacoes = json_encode(
                            $gerenteInfo['transacoes'],
                            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
                        );
                        $jsonTransacoesAttr = htmlspecialchars((string)$jsonTransacoes, ENT_QUOTES, 'UTF-8');
                        ?>
                        <tr data-transacoes="<?= $jsonTransacoesAttr ?>">
                          <td class="details-control text-center">+</td>
                          <td class="text-nowrap"><?= htmlspecialchars($gerenteInfo['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap"><?= htmlspecialchars($gerenteInfo['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap text-end">
                            R$ <?= number_format((float)$gerenteInfo['saldo_inicial'], 2, ',', '.') ?>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              <?php else: ?>
                <p class="text-muted mb-0">
                  <?php if ($datai !== ''): ?>
                    Nenhuma movimentação encontrada para a data <?= htmlspecialchars($datai, ENT_QUOTES, 'UTF-8') ?>.
                  <?php else: ?>
                    Selecione uma semana para consultar o extrato de orçamento.
                  <?php endif; ?>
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
    const DADOS_RESUMO_EXCEL = <?= json_encode($exportResumoExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const DADOS_TRANSACOES_EXCEL = <?= json_encode($exportTransacoesExcel, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;
    const DATA_REFERENCIA_EXTRATO = <?= json_encode($datai, JSON_UNESCAPED_UNICODE) ?>;

    function format(transacoes) {
      if (!Array.isArray(transacoes) || transacoes.length === 0) {
        return '<div class="p-3 text-muted">Nenhuma transação encontrada</div>';
      }

      let html = `
        <div class="table-responsive p-2">
          <table class="table table-sm table-bordered bg-light mb-0">
            <thead class="table-secondary">
              <tr>
                <th>Data</th>
                <th>Tipo</th>
                <th>Descrição</th>
                <th>Autor / Beneficiário</th>
                <th class="text-end">Valor</th>
              </tr>
            </thead>
            <tbody>
      `;

      transacoes.forEach(function (t) {
        const classeLinha = (t.tipo === 'debito') ? 'bg-red' : 'bg-green';
        const valorNum = parseFloat(t.valor || 0);
        const valorFormatado = valorNum.toLocaleString('pt-BR', {
          minimumFractionDigits: 2,
          maximumFractionDigits: 2
        });

        html += `
          <tr class="${classeLinha}">
            <td class="text-nowrap">${t.data || ''}</td>
            <td class="text-nowrap">${t.tipo || ''}</td>
            <td>${t.descricao || ''}</td>
            <td>${t.autor || ''}</td>
            <td class="text-nowrap text-end">R$ ${valorFormatado}</td>
          </tr>
        `;
      });

      html += `
            </tbody>
          </table>
        </div>
      `;
      return html;
    }

    function exportarExtratoGerenteExcel() {
      if (typeof XLSX === 'undefined') {
        alert('Biblioteca de exportação Excel indisponível no momento.');
        return;
      }

      const workbook = XLSX.utils.book_new();

      if (Array.isArray(DADOS_RESUMO_EXCEL) && DADOS_RESUMO_EXCEL.length > 0) {
        const wsResumo = XLSX.utils.json_to_sheet(DADOS_RESUMO_EXCEL);
        XLSX.utils.book_append_sheet(workbook, wsResumo, 'Resumo Gerentes');
      }

      if (Array.isArray(DADOS_TRANSACOES_EXCEL) && DADOS_TRANSACOES_EXCEL.length > 0) {
        const wsTransacoes = XLSX.utils.json_to_sheet(DADOS_TRANSACOES_EXCEL);
        XLSX.utils.book_append_sheet(workbook, wsTransacoes, 'Transações');
      }

      if (workbook.SheetNames.length === 0) {
        const tabela = document.getElementById('datatablesSimple');
        if (tabela) {
          const wsTabela = XLSX.utils.table_to_sheet(tabela);
          XLSX.utils.book_append_sheet(workbook, wsTabela, 'Extrato');
        }
      }

      const nomeArquivo = DATA_REFERENCIA_EXTRATO
        ? ('extrato-orcamento-gerente_' + DATA_REFERENCIA_EXTRATO + '.xlsx')
        : 'extrato-orcamento-gerente.xlsx';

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
        const table = new DataTable('#datatablesSimple', {
          ordering: false,
          layout: {
            topStart: {
              buttons: [
                {
                  extend: 'excelHtml5',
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
            search: 'Buscar:',
            zeroRecords: 'Nenhum resultado encontrado',
            paginate: {
              first: 'Primeira',
              last: 'Última',
              next: 'Próxima',
              previous: 'Anterior'
            }
          }
        });

        $('#datatablesSimple tbody').on('click', 'td.details-control', function () {
          const tr = $(this).closest('tr');
          const row = table.row(tr);

          if (row.child.isShown()) {
            row.child.hide();
            tr.removeClass('shown');
            $(this).text('+');
          } else {
            let dataTransacoes = tr.data('transacoes');
            if (typeof dataTransacoes === 'string') {
              try {
                dataTransacoes = JSON.parse(dataTransacoes);
              } catch (e) {
                dataTransacoes = [];
              }
            }
            row.child(format(dataTransacoes)).show();
            tr.addClass('shown');
            $(this).text('–');
          }
        });
      }
    });
  </script>
</body>

</html>
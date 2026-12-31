<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso'); window.location='index.php';</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$datai = isset($_POST['datai']) ? trim((string)$_POST['datai']) : '';
$dataf = isset($_POST['dataf']) ? trim((string)$_POST['dataf']) : '';

include "conecta2.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoRemanejamento($valor)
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

function infoFuncionario($conexao, $matriculaFunc)
{
    $matStr = trim((string)$matriculaFunc);
    if ($matStr === '' || !function_exists('app_query_find_employee')) {
        return [];
    }
    $info = app_query_find_employee($conexao, $matStr);
    return is_array($info) ? $info : [];
}

function formatarDataValidaRemanejamento($dataStr)
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataStr)) {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $dataStr);
    if (!$dt || $dt->format('Y-m-d') !== $dataStr) {
        return '';
    }
    return $dt->format('Y-m-d');
}

function formatarNumeroBrRemanejamento($valor)
{
    if ($valor === null || $valor === '') {
        return '0,00';
    }
    if (is_string($valor)) {
        $limpo = str_replace(',', '.', trim($valor));
        $num = is_numeric($limpo) ? (float)$limpo : 0.0;
    } elseif (is_numeric($valor)) {
        $num = (float)$valor;
    } else {
        $num = 0.0;
    }
    return number_format($num, 2, ',', '.');
}

$dataiValida = formatarDataValidaRemanejamento($datai);
$datafValida = formatarDataValidaRemanejamento($dataf);

$linhasRelatorio = [];
if ($dataiValida !== '' && $datafValida !== '' && function_exists('app_query_remanejamento_saldo_between')) {
    $resultado = app_query_remanejamento_saldo_between(
        $conexao ?? null,
        $dataiValida . ' 00:00:00',
        $datafValida . ' 23:59:59'
    );

    if (is_array($resultado)) {
        foreach ($resultado as $row) {
            if (!is_array($row)) {
                continue;
            }

            $origInfo = infoFuncionario($conexao ?? null, $row['matricula_origem'] ?? '');
            $origMat = trim((string)($origInfo['matricula'] ?? ($row['matricula_origem'] ?? '')));
            $origNome = trim(normalizarTextoRemanejamento($origInfo['nome'] ?? ''));
            $funcionario_origem = trim($origMat . ($origNome !== '' ? ' - ' . $origNome : ''));

            $destInfo = infoFuncionario($conexao ?? null, $row['matricula_destino'] ?? '');
            $destMat = trim((string)($destInfo['matricula'] ?? ($row['matricula_destino'] ?? '')));
            $destNome = trim(normalizarTextoRemanejamento($destInfo['nome'] ?? ''));
            $funcionario_destino = trim($destMat . ($destNome !== '' ? ' - ' . $destNome : ''));

            $autorInfo = infoFuncionario($conexao ?? null, $row['autor'] ?? '');
            $autorMat = trim((string)($autorInfo['matricula'] ?? ($row['autor'] ?? '')));
            $autorNome = trim(normalizarTextoRemanejamento($autorInfo['nome'] ?? ''));
            $centroCusto = trim(normalizarTextoRemanejamento($autorInfo['ccusto'] ?? ''));
            $autorFmt = trim($autorMat . ($autorNome !== '' ? ' - ' . $autorNome : ''));

            $horario_movimentacao = trim((string)($row['data_hora_transferencia'] ?? ''));

            $linhasRelatorio[] = [
                'funcionario_origem'   => $funcionario_origem,
                'saldo_inicial_origem' => formatarNumeroBrRemanejamento($row['saldo_inicial_origem'] ?? 0),
                'saldo_final_origem'   => formatarNumeroBrRemanejamento($row['saldo_final_origem'] ?? 0),
                'funcionario_destino'  => $funcionario_destino,
                'saldo_inicial_destino'=> formatarNumeroBrRemanejamento($row['saldo_inicial_destino'] ?? 0),
                'saldo_final_destino'  => formatarNumeroBrRemanejamento($row['saldo_final_destino'] ?? 0),
                'valor_transferido'    => formatarNumeroBrRemanejamento($row['valor_transferido'] ?? 0),
                'horario_movimentacao' => $horario_movimentacao,
                'autor'                => $autorFmt,
                'centro_custo'         => $centroCusto,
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
  <meta name="description" content="FFA Infraestrutura - Relatório Remanejamento" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Relatório Remanejamento | Portal FFA</title>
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
      max-width: 1440px;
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

    .table-remanejamento {
      font-size: 0.84rem;
    }

    .table-remanejamento th,
    .table-remanejamento td {
      vertical-align: middle;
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

<body class="sb-nav-fixed vsc-initialized">
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-right-left me-2"></i>Relatório Remanejamento
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de movimentações e remanejamento de saldo por período
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <a href="./dashboard.php" class="btn btn-outline-light mobile-touch-btn px-3">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar para Dashboard</span>
              </a>
            </div>
          </div>

          <!-- Card Filtro -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Selecione o Período
            </div>
            <div class="card-body p-3 p-md-4">
              <form action="./relatorioremanejamento.php" method="post" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-4">
                  <label for="datai" class="form-label">Data Inicial <span class="text-danger">*</span></label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="datai"
                    name="datai"
                    value="<?= htmlspecialchars($dataiValida !== '' ? $dataiValida : $datai, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label for="dataf" class="form-label">Data Final <span class="text-danger">*</span></label>
                  <input
                    type="date"
                    class="form-control mobile-touch-input"
                    id="dataf"
                    name="dataf"
                    value="<?= htmlspecialchars($datafValida !== '' ? $datafValida : $dataf, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-md-4 d-grid">
                  <button type="submit" class="btn btn-success mobile-touch-btn">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Movimentações de Saldo
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasRelatorio) ?> registro(s)
              </span>
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="datatablesSimple" class="table table-bordered table-hover table-remanejamento align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Funcionário de Origem</th>
                      <th class="text-nowrap text-end">Saldo Inicial</th>
                      <th class="text-nowrap text-end">Saldo Final</th>
                      <th class="text-nowrap">Funcionário de Destino</th>
                      <th class="text-nowrap text-end">Saldo Inicial</th>
                      <th class="text-nowrap text-end">Saldo Final</th>
                      <th class="text-nowrap text-end">Quantidade Transferida</th>
                      <th class="text-nowrap">Horário da Movimentação</th>
                      <th class="text-nowrap">Autor</th>
                      <th class="text-nowrap">Centro de Custo</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($linhasRelatorio as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['funcionario_origem'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($item['saldo_inicial_origem'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($item['saldo_final_origem'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['funcionario_destino'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($item['saldo_inicial_destino'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end"><?= htmlspecialchars($item['saldo_final_destino'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap text-end fw-semibold"><?= htmlspecialchars($item['valor_transferido'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['horario_movimentacao'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['autor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['centro_custo'], ENT_QUOTES, 'UTF-8') ?></td>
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

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-3 px-md-4">
        <div class="page-wrapper d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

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
  <script src="src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      if ($.fn.DataTable && $('#datatablesSimple').length) {
        new DataTable('#datatablesSimple', {
          layout: {
            topStart: {
              buttons: [{ extend: 'excelHtml5', title: 'Relatório Remanejamento' }]
            }
          },
          language: {
            decimal: ",",
            emptyTable: "Nada para exibir",
            info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
            infoEmpty: "Exibindo página 0 de 0 de 0 registros",
            infoFiltered: "(filtrado do total de _MAX_ registros)",
            infoPostFix: "",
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
          },
          lengthMenu: [
            [25, 50, 100, -1],
            [25, 50, 100, 'Todos']
          ]
        });
      }
    });
  </script>
</body>

</html>
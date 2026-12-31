<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoPendentesVist($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('app_latin1_to_utf8')
        ? app_latin1_to_utf8((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

function escapeSqlPendentesVist($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryPendentesVist($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaPendentesVist($resultado, $modo = null)
{
    if (!$resultado) {
        return null;
    }
    $params = (new ReflectionFunction('app_fetch_array'))->getNumberOfParameters();
    if ($params >= 2 && $modo !== null) {
        return app_fetch_array($resultado, $modo);
    }
    return app_fetch_array($resultado);
}

function verificarAssinaturaVistoriador($matricula)
{
    $matLimpa = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$matricula);
    if ($matLimpa === '') {
        return false;
    }

    $assinaturaURL = "https://files.painel-telecom.com/assinaturas/" . rawurlencode($matLimpa) . ".png";

    if (function_exists('curl_init')) {
        $ch = curl_init($assinaturaURL);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY         => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 3,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($httpCode >= 200 && $httpCode < 300);
    }

    $contexto = stream_context_create([
        'http' => [
            'method'  => 'HEAD',
            'timeout' => 3,
        ],
    ]);
    $headers = @get_headers($assinaturaURL, false, $contexto);
    if (!is_array($headers) || empty($headers[0])) {
        return false;
    }
    return (strpos($headers[0], '200') !== false || strpos($headers[0], '302') !== false);
}

$nome1 = normalizarTextoPendentesVist($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoPendentesVist($_SESSION['usuario'] ?? '');
$matricula1 = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$data = date('Y-m-d');

include "../conecta.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);
$possuiAssinatura = verificarAssinaturaVistoriador($matricula1);

if (!$possuiAssinatura && (string)$perfil === '4') {
    echo "<script language='javascript' type='text/javascript'>alert('Sem assinatura, procurar o DP');window.location=\"../dashboard.php\"</script>";
    exit;
}

$pendentes = [];
if ($possuiAssinatura) {
    $matEsc = escapeSqlPendentesVist($dbLink, $matricula1);
    $sql1 = "SELECT DISTINCT idtbvistoria, datavistoria, placa, idnextfleet
             FROM bdfrota.tbvistoria
             WHERE matrvistoriador = '$matEsc'
               AND assinadovist = '0'
               AND idtbvistoria > 3026
               AND idtbvistoria <> 3028
               AND placa NOT IN ('ABC1234', 'ABC1245', 'ABC1122', 'ABC0000')
             ORDER BY datavistoria DESC";

    $resultado1 = executarQueryPendentesVist($dbLink, $sql1);
    if ($resultado1) {
        while ($row1 = buscarLinhaPendentesVist($resultado1, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (!is_array($row1)) {
                continue;
            }

            $idtbvistoria = (int)($row1['idtbvistoria'] ?? 0);
            $placa = trim(normalizarTextoPendentesVist($row1['placa'] ?? ''));
            $datavistoria = trim((string)($row1['datavistoria'] ?? ''));

            $dataFormatada = '-';
            $dataSort = '00000000000000';
            if ($datavistoria !== '' && strpos($datavistoria, '0000-00-00') !== 0) {
                try {
                    $dt = new DateTime($datavistoria);
                    $dataFormatada = $dt->format('d/m/Y');
                    $dataSort = $dt->format('YmdHis');
                } catch (Throwable $e) {
                    $dataFormatada = $datavistoria;
                }
            }

            $pendentes[] = [
                'id'         => $idtbvistoria,
                'placa'      => $placa,
                'data_texto' => $dataFormatada,
                'data_sort'  => $dataSort,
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
  <meta name="description" content="FFA Infraestrutura - Relatórios Pendentes de Assinatura" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Vistoria · Pendentes de Assinatura | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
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
      max-width: 1140px;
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

    .btn-assinatura-acao {
      min-height: 44px;
      min-width: 44px;
      border: 1px solid #cbd5e1;
      background-color: #ffffff;
      color: #1e293b;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    .btn-assinatura-acao:hover {
      background-color: #f1f5f9;
      color: #0f172a;
    }

    .table-pendentes {
      font-size: 0.85rem;
    }

    .table-pendentes th,
    .table-pendentes td {
      vertical-align: middle;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-file-signature me-2"></i>Relatórios Pendentes de Assinatura
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Vistoriador: <?= htmlspecialchars($nome1, ENT_QUOTES, 'UTF-8') ?>
                <?php if ($matricula1 !== ''): ?>
                  · Matrícula <?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </p>
            </div>
          </div>

          <?php if (!$possuiAssinatura): ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-3 p-md-4 text-center">
                <div class="alert alert-warning mb-3" role="alert">
                  <i class="fas fa-exclamation-triangle me-1"></i>
                  <strong>Atenção:</strong> Você não possui assinatura cadastrada.
                </div>
                <p class="text-muted mb-3">
                  Por favor procure o Departamento Pessoal para cadastrar a sua assinatura digital.
                </p>
                <a class="btn btn-secondary mobile-touch-btn px-4" href="../index.php">
                  <i class="fas fa-arrow-left"></i>
                  <span>Voltar à página inicial</span>
                </a>
              </div>
            </div>
          <?php elseif (count($pendentes) === 0): ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-3 p-md-4 text-center">
                <p class="mb-0 text-muted">
                  Não há relatórios de vistoria pendentes de assinatura.
                </p>
              </div>
            </div>
          <?php else: ?>
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
                <span class="fw-semibold text-dark">
                  <i class="fas fa-table me-2 text-primary"></i>Relatórios Pendentes
                </span>
                <span class="badge bg-primary rounded-pill px-3 py-2">
                  <?= count($pendentes) ?> pendente(s)
                </span>
              </div>

              <div class="card-body p-3 p-md-4">
                <p class="text-muted mb-3">
                  Há relatório(s) de vistoria pendente(s) de assinatura. Clique no botão abaixo, verifique e assine o relatório.
                </p>

                <div class="table-responsive">
                  <table id="tabela1" class="table table-striped table-bordered table-hover table-pendentes text-center align-middle mb-0 w-100">
                    <thead class="table-light">
                      <tr>
                        <th class="text-center text-nowrap">Relatório placa nº</th>
                        <th class="text-center text-nowrap">Data</th>
                        <th class="text-center text-nowrap">Visualizar relatório</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($pendentes as $item): ?>
                        <?php $idSafe = htmlspecialchars((string)$item['id'], ENT_QUOTES, 'UTF-8'); ?>
                        <tr>
                          <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                          <td class="text-nowrap" data-order="<?= htmlspecialchars($item['data_sort'], ENT_QUOTES, 'UTF-8') ?>">
                            <?= htmlspecialchars($item['data_texto'], ENT_QUOTES, 'UTF-8') ?>
                          </td>
                          <td class="text-nowrap">
                            <form method="post" action="./verrelatorio.php?id=<?= $idSafe ?>" class="m-0 d-inline-block">
                              <input type="hidden" name="idtbvistoria" value="<?= $idSafe ?>" />
                              <button class="btn-assinatura-acao px-3" type="submit" title="Verificar e assinar relatório">
                                <span class="material-symbols-outlined">edit_note</span>
                              </button>
                            </form>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>
          <?php endif; ?>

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

  <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script src="https://cdn.datatables.net/plug-ins/1.10.20/sorting/date-eu.js"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      if ($('#tabela1').length) {
        $('#tabela1').DataTable({
          columns: [
            null,
            { type: 'date-eu' },
            null
          ],
          order: [[1, 'desc']],
          searching: true,
          info: false,
          language: {
            decimal: '',
            emptyTable: 'Nada para exibir',
            info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
            infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
            infoFiltered: '(filtrado do total de _MAX_ registros)',
            infoPostFix: '',
            thousands: '.',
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
            },
            aria: {
              sortAscending: ': activate to sort column ascending',
              sortDescending: ': activate to sort column descending'
            }
          }
        });
      }
    });
  </script>
</body>

</html>
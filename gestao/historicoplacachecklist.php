<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nomeSessao = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ($perfil <> '4' && $perfil <> '5') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeSessao;
$_SESSION['usuario'] = $usuariof;

include "../conecta2.php";
include_once "../func/log.php";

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
        'Ã¡' => 'á', 'Ã¢' => 'â', 'Ã£' => 'ã', 'Ã¤' => 'ä', 'Ãª' => 'ê', 'Ã©' => 'é', 'Ã¨' => 'è',
        'Ã­' => 'í', 'Ã¬' => 'ì', 'Ã³' => 'ó', 'Ã´' => 'ô', 'Ãµ' => 'õ', 'Ã¶' => 'ö',
        'Ãº' => 'ú', 'Ã¼' => 'ü', 'Ã§' => 'ç', 'Ã' => 'Á', 'Ã‚' => 'Â', 'Ãƒ' => 'Ã',
        'Ã„' => 'Ä', 'Ã‰' => 'É', 'ÃŠ' => 'Ê', 'Ã' => 'Í', 'Ã“' => 'Ó', 'Ã”' => 'Ô',
        'Ã•' => 'Õ', 'Ãš' => 'Ú', 'Ãœ' => 'Ü', 'Ã‡' => 'Ç', 'Ã±' => 'ñ', 'Ã‘' => 'Ñ',
        'ÃƒÂ‡' => 'Ç', 'ÃƒÂƒ' => 'Ã', 'ÃƒÂ“' => 'Ó', 'ÃƒÂ‰' => 'É',
        'Âº' => 'º', 'Âª' => 'ª', 'Â°' => '°', 'Â' => ''
    ];

    return strtr($texto, $dicionario);
}

function formatarDataHoraVist($valor): string
{
    $str = trim((string)($valor ?? ''));
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00' || strpos($str, '0000-00-00') === 0) {
        return '00/00/0000';
    }

    $partes = explode(' ', $str);
    $dataPart = $partes[0] ?? '';
    $horaPart = trim((string)($partes[1] ?? ''));

    $ymd = explode('-', $dataPart);
    if (count($ymd) !== 3) {
        return $str;
    }

    $dataBr = $ymd[2] . '/' . $ymd[1] . '/' . $ymd[0];
    if ($horaPart !== '' && $horaPart !== '00:00:00') {
        return $dataBr . ' ' . $horaPart;
    }

    return $dataBr;
}

$placa = strtoupper(trim((string)($_POST['placa'] ?? '')));
$autoinfra = trim((string)($_POST['autoinfra'] ?? ''));

$datainfraf = '';
$horainfra = '';
if ($autoinfra !== '') {
    $sql2 = "SELECT datainfracao FROM bdfrota.tbmulta WHERE autoinfracao = '" . addslashes($autoinfra) . "' LIMIT 1";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_ASSOC);

    if (is_array($row2)) {
        $datainfra = trim((string)($row2['datainfracao'] ?? ''));
        if ($datainfra !== '' && strpos($datainfra, '0000-00-00') !== 0) {
            $datainfra1 = explode(' ', $datainfra);
            $horainfra = trim((string)($datainfra1[1] ?? ''));
            $datainfra2 = explode('-', $datainfra1[0] ?? '');
            if (count($datainfra2) === 3) {
                $datainfraf = $datainfra2[2] . '/' . $datainfra2[1] . '/' . $datainfra2[0];
            }
        }
    }
}

$vistorias = [];
$tiposCache = [];

if ($placa !== '') {
    $sql = "SELECT * FROM bdfrota.tbvistoria WHERE placa = '" . addslashes($placa) . "' ORDER BY datavistoria";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

    while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
        if (!is_array($row)) {
            continue;
        }

        $nomeCond = normalizarTexto($row['nome'] ?? '');
        $datavistoria = trim((string)($row['datavistoria'] ?? ''));
        $placaLinha = normalizarTexto($row['placa'] ?? $placa);
        $tipoId = trim((string)($row['tipo'] ?? ''));
        $vistoriador = normalizarTexto($row['vistoriador'] ?? '');

        if (!isset($tiposCache[$tipoId])) {
            $statusTipo = '';
            if ($tipoId !== '') {
                $sql1 = "SELECT tipo FROM bdfrota.tbatipovist WHERE idtbatipovist = '" . addslashes($tipoId) . "' LIMIT 1";
                $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
                $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);
                if (is_array($row1)) {
                    $statusTipo = normalizarTexto($row1['tipo'] ?? '');
                }
            }
            $tiposCache[$tipoId] = $statusTipo;
        }

        $vistorias[] = [
            'placa'        => $placaLinha,
            'condutor'     => $nomeCond,
            'tipo_vist'    => $tiposCache[$tipoId],
            'vistoriador'  => $vistoriador,
            'data_vist'    => formatarDataHoraVist($datavistoria),
        ];
    }
}

app_db_close($conexao);
$totalVistorias = count($vistorias);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Histórico de Vistorias" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Histórico de Vistorias | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e DataTables -->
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

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.95rem;
    }

    .badge-placa {
      background-color: #eff6ff;
      color: #1d4ed8;
      border: 1px solid #bfdbfe;
      font-weight: 700;
      padding: 0.22em 0.5em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.82rem;
      display: inline-block;
    }

    .mobile-vist-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background-color: #ffffff;
      padding: 1rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    #tabela1 th,
    #tabela1 td {
      white-space: nowrap;
      vertical-align: middle;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-badges {
        width: 100%;
      }

      .header-badges .badge {
        flex: 1 1 auto;
        text-align: center;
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
                <i class="fas fa-clipboard-check me-2"></i>Histórico de Vistorias
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Registro cronológico de vistorias realizadas, condutores, vistoriadores e datas.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2 header-badges">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <?php if ($autoinfra !== ''): ?>
                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm">
                  Autoinfração: <strong><?= htmlspecialchars($autoinfra, ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
              <?php endif; ?>
              <span class="badge bg-primary text-white px-3 py-2 rounded-pill shadow-sm">
                Registros: <strong><?= (int)$totalVistorias ?></strong>
              </span>
            </div>
          </div>

          <?php if ($autoinfra !== '' && ($datainfraf !== '' || $horainfra !== '')): ?>
            <div class="card card-custom mb-3">
              <div class="card-body py-2 px-3 px-md-4 small text-dark">
                <strong>Autoinfração:</strong> <?= htmlspecialchars($autoinfra, ENT_QUOTES, 'UTF-8') ?>
                &mdash; <strong>Data infração:</strong> <?= htmlspecialchars(trim($datainfraf . ' ' . $horainfra), ENT_QUOTES, 'UTF-8') ?>
              </div>
            </div>
          <?php endif; ?>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchVist" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar vistoria
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchVist" class="form-control mobile-touch-input" placeholder="Condutor, tipo, vistoriador ou data...">
                  </div>
                </div>

                <?php if (empty($vistorias)): ?>
                  <div class="text-center text-muted py-4">
                    Nenhuma vistoria encontrada para esta placa.
                  </div>
                <?php else: ?>
                  <div id="mobileVistList" class="d-flex flex-column gap-3">
                    <?php foreach ($vistorias as $v):
                      $placaSafe = htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8');
                      $condSafe  = htmlspecialchars($v['condutor'], ENT_QUOTES, 'UTF-8');
                      $tipoSafe  = htmlspecialchars($v['tipo_vist'], ENT_QUOTES, 'UTF-8');
                      $vistSafe  = htmlspecialchars($v['vistoriador'], ENT_QUOTES, 'UTF-8');
                      $dtSafe    = htmlspecialchars($v['data_vist'], ENT_QUOTES, 'UTF-8');
                    ?>
                      <div class="mobile-vist-card" data-search="<?= mb_strtolower("$placaSafe $condSafe $tipoSafe $vistSafe $dtSafe", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <div class="fw-bold text-dark mt-1"><?= $tipoSafe !== '' ? $tipoSafe : '—' ?></div>
                          </div>
                          <span class="badge bg-secondary"><?= $dtSafe ?></span>
                        </div>

                        <div class="small text-muted">
                          <div><strong>Condutor:</strong> <?= $condSafe !== '' ? $condSafe : '—' ?></div>
                          <div><strong>Realizada por:</strong> <?= $vistSafe !== '' ? $vistSafe : '—' ?></div>
                        </div>
                      </div>
                    <?php endforeach; ?>
                  </div>
                <?php endif; ?>
              </div>

              <!-- VISÃO DESKTOP (>= 992px) -->
              <div class="d-none d-lg-block">
                <div class="table-responsive">
                  <table id="tabela1" class="table table-striped table-hover w-100">
                    <thead>
                      <tr>
                        <th>Placa</th>
                        <th>Condutor</th>
                        <th>Tipo da vistoria</th>
                        <th>Realizada Por</th>
                        <th>Data de vistoria</th>
                      </tr>
                    </thead>

                    <tbody>
                      <?php foreach ($vistorias as $v):
                        $placaSafe = htmlspecialchars($v['placa'], ENT_QUOTES, 'UTF-8');
                        $condSafe  = htmlspecialchars($v['condutor'], ENT_QUOTES, 'UTF-8');
                        $tipoSafe  = htmlspecialchars($v['tipo_vist'], ENT_QUOTES, 'UTF-8');
                        $vistSafe  = htmlspecialchars($v['vistoriador'], ENT_QUOTES, 'UTF-8');
                        $dtSafe    = htmlspecialchars($v['data_vist'], ENT_QUOTES, 'UTF-8');
                      ?>
                        <tr>
                          <td><?= $placaSafe ?></td>
                          <td><?= $condSafe ?></td>
                          <td><?= $tipoSafe ?></td>
                          <td><?= $vistSafe ?></td>
                          <td><?= $dtSafe ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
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
      $('#mobileSearchVist').on('input', function () {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobileVistList .mobile-vist-card').each(function () {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      if ($.fn.DataTable) {
        $('#tabela1').DataTable({
          order: [[4, 'asc']],
          pageLength: 25,
          language: {
            decimal: "",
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
          }
        });
      }
    });
  </script>

</body>
</html>
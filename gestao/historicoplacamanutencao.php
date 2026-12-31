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
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

include "../conecta2.php";
include_once "../func/log.php";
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

function formatarDataHoraHist($valor, bool $incluirHora = false): string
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
    if ($incluirHora && $horaPart !== '' && $horaPart !== '00:00:00') {
        return $dataBr . ' ' . $horaPart;
    }

    return $dataBr;
}

$placa = strtoupper(trim((string)($_POST['placa'] ?? '')));

$historicos = [];
if ($placa !== '') {
    $sql = "SELECT * FROM bdfrota.tbmanprev WHERE placa = '" . addslashes($placa) . "' ORDER BY data";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

    while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
        if (!is_array($row)) {
            continue;
        }

        $idtbmanprev = (string)($row['idtbmanprev'] ?? '');
        $placaLinha = normalizarTexto($row['placa'] ?? $placa);
        $dataCadastro = formatarDataHoraHist($row['data'] ?? '', true);
        $atualizadoEm = formatarDataHoraHist($row['atualizadoem'] ?? '', true);
        $dataAgendamento = formatarDataHoraHist($row['dataagendamento'] ?? '', false);
        $dataConclusao = formatarDataHoraHist($row['dataretirada'] ?? '', false);
        $tipomRaw = trim((string)($row['tipo'] ?? ''));
        $statusLinha = normalizarTexto($row['status'] ?? '');

        if ($tipomRaw === 'MP') {
            $tipoLabel = 'Manutenção Preventiva';
        } elseif ($tipomRaw === 'OS') {
            $tipoLabel = 'Ordem de Serviço';
        } elseif ($tipomRaw === 'MC') {
            $tipoLabel = 'Manutenção Corretiva';
        } elseif ($tipomRaw === 'SS') {
            $tipoLabel = 'Sinistro';
        } else {
            $tipoLabel = normalizarTexto($tipomRaw);
        }

        $historicos[] = [
            'idtbmanprev'      => $idtbmanprev,
            'placa'            => $placaLinha,
            'data_cadastro'    => $dataCadastro,
            'atualizado_em'    => $atualizadoEm,
            'data_agendamento'=> $dataAgendamento,
            'data_conclusao'   => $dataConclusao,
            'tipo_label'       => $tipoLabel,
            'status_label'     => $statusLinha,
        ];
    }
}

app_db_close($conexao);
$totalRegistros = count($historicos);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Histórico de Manutenções" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Histórico de Manutenções | Portal FFA</title>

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

    .btn-icon-os {
      border: none;
      background-color: transparent;
      padding: 2px 4px;
      vertical-align: middle;
      cursor: pointer;
    }

    .mobile-hist-card {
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
                <i class="fas fa-tools me-2"></i>Histórico de Manutenções
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Histórico completo de manutenções, datas, status e ordens de serviço da placa.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2 header-badges">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-car text-primary me-1"></i>
                Placa: <strong><?= htmlspecialchars($placa !== '' ? $placa : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <span class="badge bg-primary text-white px-3 py-2 rounded-pill shadow-sm">
                Registros: <strong><?= (int)$totalRegistros ?></strong>
              </span>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">

              <!-- VISÃO MOBILE (< 992px) -->
              <div class="d-lg-none">
                <div class="mb-3">
                  <label for="mobileSearchHist" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                    Buscar no histórico
                  </label>
                  <div class="input-group">
                    <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                    <input type="search" id="mobileSearchHist" class="form-control mobile-touch-input" placeholder="Tipo, status ou data...">
                  </div>
                </div>

                <?php if (empty($historicos)): ?>
                  <div class="text-center text-muted py-4">
                    Nenhum registro de manutenção encontrado para esta placa.
                  </div>
                <?php else: ?>
                  <div id="mobileHistList" class="d-flex flex-column gap-3">
                    <?php foreach ($historicos as $h):
                      $idSafe      = htmlspecialchars($h['idtbmanprev'], ENT_QUOTES, 'UTF-8');
                      $placaSafe   = htmlspecialchars($h['placa'], ENT_QUOTES, 'UTF-8');
                      $dtCadSafe   = htmlspecialchars($h['data_cadastro'], ENT_QUOTES, 'UTF-8');
                      $dtAtuSafe   = htmlspecialchars($h['atualizado_em'], ENT_QUOTES, 'UTF-8');
                      $dtAgSafe    = htmlspecialchars($h['data_agendamento'], ENT_QUOTES, 'UTF-8');
                      $dtConcSafe  = htmlspecialchars($h['data_conclusao'], ENT_QUOTES, 'UTF-8');
                      $tipoSafe    = htmlspecialchars($h['tipo_label'], ENT_QUOTES, 'UTF-8');
                      $statusSafe  = htmlspecialchars($h['status_label'], ENT_QUOTES, 'UTF-8');
                    ?>
                      <div class="mobile-hist-card" data-search="<?= mb_strtolower("$placaSafe $tipoSafe $statusSafe $dtCadSafe $dtAgSafe $dtConcSafe", 'UTF-8') ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                          <div>
                            <span class="badge-placa"><?= $placaSafe ?></span>
                            <div class="fw-bold text-dark mt-1"><?= $tipoSafe ?></div>
                          </div>
                          <span class="badge bg-secondary"><?= $statusSafe !== '' ? $statusSafe : '—' ?></span>
                        </div>

                        <div class="small text-muted mb-3">
                          <div><strong>Cadastro:</strong> <?= $dtCadSafe ?></div>
                          <div><strong>Atualizado em:</strong> <?= $dtAtuSafe ?></div>
                          <div><strong>Agendamento:</strong> <?= $dtAgSafe ?></div>
                          <div><strong>Conclusão:</strong> <?= $dtConcSafe ?></div>
                        </div>

                        <form method="post" action="../pdf/fpdf/ordemdeservico.php" target="_blank" class="m-0">
                          <input type="hidden" name="idtbmanprev" value="<?= $idSafe ?>">
                          <button type="submit" class="btn btn-outline-primary w-100 mobile-touch-btn">
                            <i class="fas fa-file-pdf"></i> Ver Ordem de Serviço
                          </button>
                        </form>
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
                        <th>Data de Cadastro</th>
                        <th>Atualizado em</th>
                        <th>Data de Agendamento</th>
                        <th>Data de Conclusão</th>
                        <th>Tipo</th>
                        <th>Status</th>
                        <th>Ordem de Serviço</th>
                      </tr>
                    </thead>

                    <tbody>
                      <?php foreach ($historicos as $h):
                        $idSafe     = htmlspecialchars($h['idtbmanprev'], ENT_QUOTES, 'UTF-8');
                        $placaSafe  = htmlspecialchars($h['placa'], ENT_QUOTES, 'UTF-8');
                        $dtCadSafe  = htmlspecialchars($h['data_cadastro'], ENT_QUOTES, 'UTF-8');
                        $dtAtuSafe  = htmlspecialchars($h['atualizado_em'], ENT_QUOTES, 'UTF-8');
                        $dtAgSafe   = htmlspecialchars($h['data_agendamento'], ENT_QUOTES, 'UTF-8');
                        $dtConcSafe = htmlspecialchars($h['data_conclusao'], ENT_QUOTES, 'UTF-8');
                        $tipoSafe   = htmlspecialchars($h['tipo_label'], ENT_QUOTES, 'UTF-8');
                        $statusSafe = htmlspecialchars($h['status_label'], ENT_QUOTES, 'UTF-8');
                      ?>
                        <tr>
                          <td><?= $placaSafe ?></td>
                          <td><?= $dtCadSafe ?></td>
                          <td><?= $dtAtuSafe ?></td>
                          <td><?= $dtAgSafe ?></td>
                          <td><?= $dtConcSafe ?></td>
                          <td><?= $tipoSafe ?></td>
                          <td><?= $statusSafe ?></td>
                          <td class="text-center">
                            <form method="post" action="../pdf/fpdf/ordemdeservico.php" target="_blank" class="d-inline">
                              <input type="hidden" name="idtbmanprev" value="<?= $idSafe ?>">
                              <button class="btn-icon-os" type="submit" title="Visualizar Ordem de Serviço">
                                <span class="material-symbols-outlined">visibility</span>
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
      $('#mobileSearchHist').on('input', function () {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobileHistList .mobile-hist-card').each(function () {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      if ($.fn.DataTable) {
        $('#tabela1').DataTable({
          order: [[1, 'asc']],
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
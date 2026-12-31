<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$hoje = date("Y-m-d");

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil <> '1' && $perfil <> '4' && $perfil <> '5' && $perfil <> '11') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "../conecta2.php";
include_once "./func/log.php";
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

function formatarDataBr($valorData)
{
    $str = trim((string)($valorData ?? ''));
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00' || strpos($str, '0000-00-00') === 0) {
        return '00/00/0000';
    }
    try {
        $dt = new DateTime($str);
        return $dt->format('d/m/Y');
    } catch (Exception $e) {
        return '';
    }
}

$datainicial = trim((string)($_POST['datai'] ?? ''));
$datafinal = trim((string)($_POST['dataf'] ?? ''));

// Buscar o ID do supervisor logado (SOMENTE para perfil 1)
$idtbsupervisor = null;
if ($perfil == '1' && $matricula !== '') {
    $sql_supervisor = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor WHERE matricula = '" . addslashes((string)$matricula) . "' LIMIT 1";
    $resultado_supervisor = app_query($conexao, $sql_supervisor) or die(app_db_error($conexao));
    $row_supervisor = app_fetch_array($resultado_supervisor, PDO::FETCH_ASSOC);
    if (is_array($row_supervisor)) {
        $idtbsupervisor = trim((string)($row_supervisor['idtbsupervisor'] ?? ''));
    }
}

// Query diferenciada SOMENTE para perfil 1 (supervisor) - apenas técnicos da equipe
if ($perfil == '1' && !empty($idtbsupervisor)) {
    $sql_base = "SELECT DISTINCT m.*
                FROM bdfrota.tbmanprev m
                INNER JOIN bdfrota.tbveiculo v ON m.placa = v.placa
                INNER JOIN bdcorp.tbusuario u ON v.matcond = u.matricula
                WHERE m.placa <> 'ABC1234'
                AND m.tipo <> 'Desativada'
                AND m.placa <> ''
                AND m.status = 'ABERTO'
                AND u.idtbsupervisor = '" . addslashes($idtbsupervisor) . "'";

    if ($datainicial !== '' && $datafinal !== '') {
        $sql = $sql_base . " AND m.data >= '" . addslashes($datainicial) . "' AND m.data <= '" . addslashes($datafinal) . "'";
    } elseif ($datainicial !== '') {
        $sql = $sql_base . " AND m.data >= '" . addslashes($datainicial) . "'";
    } elseif ($datafinal !== '') {
        $sql = $sql_base . " AND m.data <= '" . addslashes($datafinal) . "'";
    } else {
        $sql = $sql_base;
    }

    $sql .= " ORDER BY m.data DESC";
} else {
    $whereData = '';
    if ($datainicial !== '' && $datafinal !== '') {
        $whereData = " AND data >= '" . addslashes($datainicial) . "' AND data <= '" . addslashes($datafinal) . "'";
    } elseif ($datainicial !== '') {
        $whereData = " AND data >= '" . addslashes($datainicial) . "'";
    } elseif ($datafinal !== '') {
        $whereData = " AND data <= '" . addslashes($datafinal) . "'";
    }

    $sql = "SELECT * FROM bdfrota.tbmanprev WHERE placa <> 'ABC1234' AND tipo <> 'Desativada' AND placa <> '' AND status = 'ABERTO'" . $whereData;
}

$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
$linhas = app_num_rows($resultado);
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Veículos em Manutenção" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Veículos em Manutenção | Portal FFA</title>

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
      font-size: 0.92rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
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

      .header-count-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .filter-actions .btn,
      .footer-actions .btn,
      .footer-actions form {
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
                <i class="fas fa-tools me-2"></i>Veículos em Manutenção
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acompanhe manutenções em aberto, previsão de saída, oficina e última movimentação.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-count-badge">
                <i class="fas fa-clipboard-list text-primary me-1"></i>
                Total: <strong><?= (int)$linhas ?></strong>
              </span>
            </div>
          </div>

          <?php if ($perfil == '1' && !empty($idtbsupervisor)): ?>
            <div class="alert alert-info mb-3" role="alert">
              <i class="fas fa-info-circle me-1"></i>
              <strong>Supervisor:</strong> Exibindo apenas manutenções de veículos com condutores da sua equipe.
            </div>
          <?php endif; ?>

          <!-- Filtro por data -->
          <div class="card card-custom mb-3">
            <div class="card-body p-3 p-md-4">
              <form action="./listagemmanutencaoabertaDEV.php" method="POST">
                <p class="fw-semibold text-dark mb-3">
                  <i class="fas fa-filter text-primary me-1"></i>
                  Filtre as manutenções em aberto por data de cadastro:
                </p>

                <div class="row g-3 mb-3">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="datai">
                      <i class="far fa-calendar me-1"></i>Data inicial
                    </label>
                    <input class="form-control mobile-touch-input" type="date" name="datai" id="datai" value="<?= htmlspecialchars($datainicial, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="dataf">
                      <i class="far fa-calendar me-1"></i>Data final
                    </label>
                    <input class="form-control mobile-touch-input" type="date" name="dataf" id="dataf" value="<?= htmlspecialchars($datafinal, ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>

                <div class="d-flex flex-column flex-sm-row gap-2 filter-actions">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-search"></i> Filtrar
                  </button>
                  <?php if ($datainicial !== '' || $datafinal !== ''): ?>
                    <a href="./listagemmanutencaoabertaDEV.php" class="btn btn-outline-secondary mobile-touch-btn px-4">
                      <i class="fas fa-times"></i> Limpar Filtros
                    </a>
                  <?php endif; ?>
                </div>
              </form>
            </div>
          </div>

          <!-- Total -->
          <div class="mb-2 small text-muted fw-semibold">
            Total de manutenções em aberto<?= ($perfil == '1' && !empty($idtbsupervisor)) ? ' da sua equipe' : '' ?>:
            <span class="text-dark"><?= (int)$linhas ?></span>.
          </div>

          <!-- Listagem -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-hover w-100">
                  <thead>
                    <tr>
                      <th>Placa</th>
                      <th>Unidade</th>
                      <th>Condutor</th>
                      <th>Data de Agendamento</th>
                      <th>Data de Cadastro</th>
                      <th>Prev de Saída</th>
                      <th>Tipo</th>
                      <th>Status</th>
                      <th>Oficina</th>
                      <th>Observação</th>
                      <th>Últ. movimentação</th>
                      <th>Data Últ. movimentação</th>
                      <th>Feita por</th>
                    </tr>
                  </thead>

                  <tbody>
                    <?php
                    while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
                        if (!is_array($row)) {
                            continue;
                        }

                        $placa = normalizarTexto($row['placa'] ?? '');
                        $data = trim((string)($row['data'] ?? ''));
                        $prevsaida = trim((string)($row['prevsaida'] ?? ''));
                        $tipoMan = trim((string)($row['tipo'] ?? ''));
                        $dataagendamento = trim((string)($row['dataagendamento'] ?? ''));
                        $statusMan = normalizarTexto($row['status'] ?? '');
                        $oficina = normalizarTexto($row['oficina'] ?? '');
                        $observacao = normalizarTexto($row['observacao'] ?? '');

                        $unidade = '';
                        $matcond = '';
                        if ($placa !== '') {
                            $sql1 = "SELECT unidade, matcond FROM bdfrota.tbveiculo WHERE placa = '" . addslashes($placa) . "' LIMIT 1";
                            $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
                            $row1 = app_fetch_array($resultado1, PDO::FETCH_ASSOC);
                            if (is_array($row1)) {
                                $unidade = normalizarTexto($row1['unidade'] ?? '');
                                $matcond = trim((string)($row1['matcond'] ?? ''));
                            }
                        }

                        $condutor = '';
                        if ($matcond !== '') {
                            $sql_condutor = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($matcond) . "' LIMIT 1";
                            $resultado_condutor = app_query($conexao, $sql_condutor);
                            if ($resultado_condutor) {
                                $row_condutor = app_fetch_array($resultado_condutor, PDO::FETCH_ASSOC);
                                if (is_array($row_condutor)) {
                                    $condutor = normalizarTexto($row_condutor['nome'] ?? '');
                                }
                            }
                        }

                        $acao = '';
                        $autorCod = '';
                        $datamov = '';
                        if ($placa !== '') {
                            $sql2 = "SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog WHERE placa = '" . addslashes($placa) . "' AND (tipo = 'cadastro' OR tipo = 'edição')";
                            $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
                            $row2 = app_fetch_array($resultado2, PDO::FETCH_ASSOC);
                            $idtblog = is_array($row2) ? trim((string)($row2['idtblog'] ?? '')) : '';

                            if ($idtblog !== '') {
                                $sql3 = "SELECT acao, mat_autor, data_e_hora FROM bdfrota.tblog WHERE idtblog = '" . addslashes($idtblog) . "' LIMIT 1";
                                $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
                                $row3 = app_fetch_array($resultado3, PDO::FETCH_ASSOC);
                                if (is_array($row3)) {
                                    $acao = normalizarTexto($row3['acao'] ?? '');
                                    $autorCod = trim((string)($row3['mat_autor'] ?? ''));
                                    $datamov = trim((string)($row3['data_e_hora'] ?? ''));
                                }
                            }
                        }

                        $autor = '';
                        if ($autorCod === '003535' || $autorCod === '003427') {
                            $autor = 'EQUIPE TI';
                        } elseif ($autorCod !== '') {
                            $sql4 = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($autorCod) . "' LIMIT 1";
                            $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
                            $row4 = app_fetch_array($resultado4, PDO::FETCH_ASSOC);
                            $autor = is_array($row4) ? normalizarTexto($row4['nome'] ?? $autorCod) : $autorCod;
                        }

                        $dataf = formatarDataBr($data);
                        $dataagendamentof = formatarDataBr($dataagendamento);

                        if ($datamov !== '' && strpos($datamov, '0000-00-00') !== 0) {
                            $datamovf = formatarDataBr($datamov);
                        } else {
                            $datamovf = '';
                        }

                        $prevsaidaf = '';
                        $prevDataIso = '';
                        if ($prevsaida !== '' && strpos($prevsaida, '0000-00-00') !== 0) {
                            $prevsaida1 = explode(' ', $prevsaida);
                            $prevDataIso = $prevsaida1[0] ?? '';
                            $prevsaida2 = explode('-', $prevDataIso);
                            if (count($prevsaida2) === 3) {
                                $prevsaidaf = $prevsaida2[2] . '/' . $prevsaida2[1] . '/' . $prevsaida2[0];
                            } else {
                                $prevsaidaf = formatarDataBr($prevsaida);
                            }
                        }

                        if ($tipoMan === 'MP') {
                            $tipoLabel = 'Manutenção Preventiva';
                        } elseif ($tipoMan === 'OS') {
                            $tipoLabel = 'Ordem de Serviço';
                        } elseif ($tipoMan === 'MC') {
                            $tipoLabel = 'Manutenção Corretiva';
                        } elseif ($tipoMan === 'SS') {
                            $tipoLabel = 'Sinistro';
                        } else {
                            $tipoLabel = normalizarTexto($tipoMan);
                        }

                        if ($statusMan === '1') {
                            $statusLabel = 'ABERTO';
                        } elseif ($statusMan === '2') {
                            $statusLabel = 'CONCLUIDO';
                        } else {
                            $statusLabel = $statusMan;
                        }

                        $infoHtml = '';
                        if ((string)$perfil === '4') {
                            $infoHtml = "<form method='post' action='https://ffa.frotas.painel-telecom.com/gestao/historicoplacamanutencao.php' target='_blank' class='d-inline ms-1'>"
                                . "<input type='hidden' name='placa' value='" . htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') . "' />"
                                . "<button type='submit' style='border: none; background-color: transparent; padding: 0; vertical-align: middle;' title='Histórico Manutenções'>"
                                . "<span style='font-size: 16px;' class='material-symbols-outlined text-primary'>info</span>"
                                . "</button>"
                                . "</form>";
                        }

                        $stylePrev = '';
                        if ($prevDataIso !== '') {
                            try {
                                $date1 = new DateTime($hoje);
                                $date2 = new DateTime($prevDataIso);
                                if ($date1 > $date2) {
                                    $stylePrev = " style='color: #dc3545; font-weight: 600;'";
                                }
                            } catch (Exception $e) {
                                $stylePrev = '';
                            }
                        }
                        ?>
                        <tr>
                          <td><?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') . $infoHtml ?></td>
                          <td><?= htmlspecialchars($unidade, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($condutor, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($dataagendamentof, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($dataf, ENT_QUOTES, 'UTF-8') ?></td>
                          <td<?= $stylePrev ?>><?= htmlspecialchars($prevsaidaf, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($tipoLabel, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($oficina, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($observacao, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($acao, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($datamovf, ENT_QUOTES, 'UTF-8') ?></td>
                          <td><?= htmlspecialchars($autor, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php } ?>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          <!-- Ações inferiores -->
          <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 footer-actions">
            <form action="https://ffa.frotas.painel-telecom.com/gestao/control/gerarexcelmanaberta.php" method="post" class="m-0">
              <input type="hidden" name="matricula" value="<?= htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="datafinal" value="<?= htmlspecialchars($datafinal, ENT_QUOTES, 'UTF-8') ?>">
              <input type="hidden" name="datainicial" value="<?= htmlspecialchars($datainicial, ENT_QUOTES, 'UTF-8') ?>">
              <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                <i class="fas fa-file-excel"></i> Gerar Excel
              </button>
            </form>

            <a class="btn btn-secondary mobile-touch-btn px-4" href="./listagemveiculos.php">
              <i class="fas fa-car"></i> Veículos Cadastrados
            </a>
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
      if ($.fn.DataTable) {
        $('#tabela1').DataTable({
          order: [[4, 'desc']],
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
<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nomeUsuario = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipoUsuario = $_SESSION['tipo'] ?? '';

if ($perfil === null || (string)$perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
}

if (!in_array((string)$perfil, ['4', '5', '6'], true)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nomeUsuario;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipoUsuario;

include_once "../func/log.php";
include "conecta.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoChamadosPeriodo($valor)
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

function resolverUrlImagemChamado($arquivo)
{
    $base = basename(trim((string)$arquivo));
    if ($base === '' || $base === '.' || $base === '..') {
        return '';
    }

    if (is_file(__DIR__ . '/../docs/chamados/image/' . $base)) {
        return '../docs/chamados/image/' . rawurlencode($base);
    }
    if (is_file(__DIR__ . '/../docs/' . $base)) {
        return '../docs/' . rawurlencode($base);
    }
    return './image/' . rawurlencode($base);
}

$autor = isset($_POST['autor']) ? trim((string)$_POST['autor']) : '';
$hoje = date('Y-m-d H:i:s');
$dataInicio = is_string($_GET['data_inicio'] ?? null) ? trim($_GET['data_inicio']) : date('Y-m-d');
$dataFim = is_string($_GET['data_fim'] ?? null) ? trim($_GET['data_fim']) : date('Y-m-d');

$inicio = DateTimeImmutable::createFromFormat('!Y-m-d', $dataInicio);
$fimPeriodo = DateTimeImmutable::createFromFormat('!Y-m-d', $dataFim);
$periodoValido = $inicio && $fimPeriodo
    && $inicio->format('Y-m-d') === $dataInicio
    && $fimPeriodo->format('Y-m-d') === $dataFim
    && $inicio <= $fimPeriodo;

$inicioSQL = $periodoValido ? $inicio->format('Y-m-d 00:00:00') : date('Y-m-d 00:00:00');
$fimSQL = $periodoValido ? $fimPeriodo->modify('+1 day')->format('Y-m-d 00:00:00') : $inicioSQL;

$chamadosLinhas = [];
if ($periodoValido) {
    $sql = "SELECT
              idtbchamados,
              matricula,
              nome,
              ccusto,
              placa,
              tipodechamado,
              tiposinistro,
              tipomanuprev,
              tipomanucor,
              data_abert,
              status,
              enderecog,
              telefone,
              resposta,
              img1,
              img2,
              img3,
              (
                SELECT v.basegestao
                FROM bdfrota.tbveiculo v
                WHERE v.placa = ch.placa
                ORDER BY v.idtbveiculo DESC
                LIMIT 1
              ) AS base_gestao
            FROM bdfrota.tbchamados ch
            WHERE status <> 2
              AND data_abert >= :inicio_periodo
              AND data_abert < :fim_periodo
            ORDER BY idtbchamados DESC";

    $stmtPeriodo = app_prepare_strict(app_db('FROTAS'), $sql);
    $stmtPeriodo->bindValue(':inicio_periodo', $inicioSQL, PDO::PARAM_STR);
    $stmtPeriodo->bindValue(':fim_periodo', $fimSQL, PDO::PARAM_STR);
    app_stmt_execute($stmtPeriodo);

    $agoraDt = new DateTimeImmutable($hoje);

    while ($row = $stmtPeriodo->fetch(PDO::FETCH_ASSOC)) {
        $numero = (string)($row['idtbchamados'] ?? '');
        $nomeTec = trim(normalizarTextoChamadosPeriodo($row['nome'] ?? ''));
        $ccusto = trim(normalizarTextoChamadosPeriodo($row['ccusto'] ?? ''));
        $placa = trim(normalizarTextoChamadosPeriodo($row['placa'] ?? ''));
        $baseGestaoRaw = trim(normalizarTextoChamadosPeriodo($row['base_gestao'] ?? ''));
        $baseGestao = $baseGestaoRaw !== '' ? $baseGestaoRaw : 'Não informado';

        $tipodechamado = trim(normalizarTextoChamadosPeriodo($row['tipodechamado'] ?? ''));
        $tiposinistro = trim(normalizarTextoChamadosPeriodo($row['tiposinistro'] ?? ''));
        $tipomanuprev = trim(normalizarTextoChamadosPeriodo($row['tipomanuprev'] ?? ''));
        $tipomanucor = trim(normalizarTextoChamadosPeriodo($row['tipomanucor'] ?? ''));
        $dataAbertRaw = trim((string)($row['data_abert'] ?? ''));
        $statusCode = (string)($row['status'] ?? '');
        $enderecog = trim(normalizarTextoChamadosPeriodo($row['enderecog'] ?? ''));
        $telefoneRaw = trim((string)($row['telefone'] ?? ''));
        $respostaRaw = trim(normalizarTextoChamadosPeriodo($row['resposta'] ?? ''));
        $resposta = $respostaRaw !== '' ? $respostaRaw : '-';

        $dataAbertFormatada = '-';
        $intervaloDias = 0;
        if ($dataAbertRaw !== '') {
            try {
                $dtAbert = new DateTimeImmutable($dataAbertRaw);
                $dataAbertFormatada = $dtAbert->format('d/m/Y');
                $intervaloDias = max(0, (int)$dtAbert->diff($agoraDt)->days);
            } catch (Throwable $e) {
                $dataAbertFormatada = $dataAbertRaw;
            }
        }

        if ($tipodechamado === 'Comunicado de Sinistro') {
            $problemaTexto = $tiposinistro;
        } elseif ($tipodechamado === 'Solicitação de Manutenção Preventiva') {
            $problemaTexto = $tipomanuprev;
        } elseif ($tipodechamado === 'Solicitação de Manutenção Corretiva') {
            $problemaTexto = $tipomanucor;
        } elseif ($tipodechamado === 'Solicitação de Guincho') {
            $problemaTexto = $enderecog;
        } else {
            $problemaTexto = '';
        }

        if ($statusCode === '0' || $statusCode === '1') {
            $statusRotulo = 'Aberto';
            $statusBadge = "<span class='badge bg-success'>Aberto</span>";
        } elseif ($statusCode === '3') {
            $statusRotulo = 'Pendente';
            $statusBadge = "<span class='badge bg-warning text-dark'>Pendente</span>";
        } elseif ($statusCode === '4') {
            $statusRotulo = 'Cancelado';
            $statusBadge = "<span class='badge bg-secondary'>Cancelado</span>";
        } else {
            $statusRotulo = $statusCode;
            $statusBadge = "<span class='badge bg-light text-dark border'>" . htmlspecialchars($statusCode, ENT_QUOTES, 'UTF-8') . "</span>";
        }

        $urlsFotos = [];
        foreach (['img1', 'img2', 'img3'] as $campoImg) {
            if (!empty($row[$campoImg])) {
                $urlResolvida = resolverUrlImagemChamado($row[$campoImg]);
                if ($urlResolvida !== '') {
                    $urlsFotos[] = $urlResolvida;
                }
            }
        }

        $telefoneLimpo = preg_replace('/[^0-9]/', '', $telefoneRaw);

        $chamadosLinhas[] = [
            'numero'         => $numero,
            'data_aberta'    => $dataAbertFormatada,
            'intervalo'      => (string)$intervaloDias,
            'placa'          => $placa,
            'base_gestao'    => $baseGestao,
            'status_rotulo'  => $statusRotulo,
            'status_badge'   => $statusBadge,
            'resposta'       => $resposta,
            'categoria'      => $tipodechamado,
            'problema'       => $problemaTexto,
            'fotos'          => $urlsFotos,
            'tecnico'        => $nomeTec,
            'telefone_limpo' => $telefoneLimpo,
            'ccusto'         => $ccusto,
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
  <meta name="description" content="FFA Infraestrutura - Chamados por período" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Chamados por período | Portal FFA</title>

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

    .btn-whatsapp {
      background-color: #25D366 !important;
      border-color: #25D366 !important;
      color: #ffffff !important;
      transition: transform 0.2s ease, background-color 0.2s ease;
      font-size: 13px !important;
      border-radius: 50% !important;
      width: 34px !important;
      height: 34px !important;
      min-width: 34px;
      padding: 0 !important;
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
    }

    .btn-whatsapp:hover {
      background-color: #128C7E !important;
      border-color: #128C7E !important;
      color: #ffffff !important;
      transform: scale(1.06);
    }

    .foto-thumb-chamado {
      width: 44px;
      height: 44px;
      object-fit: cover;
      border: 1px solid #cbd5e1;
      border-radius: 6px;
      margin: 2px;
    }

    .table-chamados {
      font-size: 0.82rem;
    }

    .table-chamados th,
    .table-chamados td {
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
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-calendar-check me-2"></i>Chamados por período
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de chamados filtrada pela data de abertura
              </p>
            </div>
            <div class="d-flex flex-wrap align-items-center gap-2">
              <a href="listagemchamados.php" class="btn btn-outline-light mobile-touch-btn px-3">
                <i class="fas fa-list"></i>
                <span>Ver listagem original</span>
              </a>
            </div>
          </div>

          <!-- Card Período e Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Período e Filtros
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="get" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                  <label for="dataInicio" class="form-label">De</label>
                  <input
                    type="date"
                    id="dataInicio"
                    name="data_inicio"
                    class="form-control mobile-touch-input"
                    required
                    value="<?= htmlspecialchars($dataInicio, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="dataFim" class="form-label">Até</label>
                  <input
                    type="date"
                    id="dataFim"
                    name="data_fim"
                    class="form-control mobile-touch-input"
                    required
                    value="<?= htmlspecialchars($dataFim, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-md-6 d-flex flex-column flex-sm-row gap-2">
                  <button type="submit" class="btn btn-primary mobile-touch-btn px-4">
                    <i class="fas fa-search"></i>
                    <span>Filtrar</span>
                  </button>
                  <a href="listagemchamados-periodo.php" class="btn btn-outline-secondary mobile-touch-btn px-4">
                    <i class="fas fa-calendar-day"></i>
                    <span>Hoje</span>
                  </a>
                </div>
              </form>

              <p class="text-muted small mt-2 mb-0">
                Período pela data de abertura do chamado.
              </p>

              <?php if (!$periodoValido): ?>
                <div class="alert alert-warning mt-3 mb-0">
                  Informe datas válidas, com a data inicial menor ou igual à final.
                </div>
              <?php endif; ?>

              <hr class="my-3" />

              <div class="row g-3">
                <div class="col-12 col-sm-6 col-md-3">
                  <label for="filtroStatus" class="form-label">Filtrar por Status</label>
                  <select id="filtroStatus" class="form-select mobile-touch-input">
                    <option value="">Todos</option>
                    <option value="Aberto">Aberto</option>
                    <option value="Pendente">Pendente</option>
                    <option value="Cancelado">Cancelado</option>
                  </select>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label for="filtroCategoria" class="form-label">Filtrar por Categoria</label>
                  <select id="filtroCategoria" class="form-select mobile-touch-input">
                    <option value="">Todos</option>
                  </select>
                </div>

                <div class="col-12 col-md-6">
                  <label for="buscaGeral" class="form-label">Buscar</label>
                  <input type="text" id="buscaGeral" class="form-control mobile-touch-input" placeholder="Pesquisar..." />
                </div>
              </div>
            </div>
          </div>

          <!-- Card Tabela e Exportação -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Chamados no Período
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($chamadosLinhas) ?> chamado(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover table-chamados align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Nº</th>
                      <th class="text-nowrap">Data de abertura</th>
                      <th class="text-nowrap">Dias</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Base gestão</th>
                      <th class="text-nowrap">Status</th>
                      <th class="text-nowrap">Resposta</th>
                      <th class="text-nowrap">Categoria</th>
                      <th class="text-nowrap">Problema/End. p/ Guincho</th>
                      <th class="text-nowrap">Fotos</th>
                      <th class="text-nowrap">Técnico</th>
                      <th class="text-nowrap text-center">Telefone</th>
                      <th class="text-nowrap">Centro de custo</th>
                      <th class="text-nowrap text-center">Responder</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($chamadosLinhas as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['numero'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['data_aberta'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['intervalo'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['base_gestao'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap" data-search="<?= htmlspecialchars($item['status_rotulo'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= $item['status_badge'] ?>
                        </td>
                        <td><?= htmlspecialchars($item['resposta'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['categoria'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($item['problema'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap">
                          <?php if (!empty($item['fotos'])): ?>
                            <?php foreach ($item['fotos'] as $urlFoto): ?>
                              <a href="<?= htmlspecialchars($urlFoto, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                <img
                                  src="<?= htmlspecialchars($urlFoto, ENT_QUOTES, 'UTF-8') ?>"
                                  alt="Foto do chamado"
                                  loading="lazy"
                                  class="foto-thumb-chamado"
                                  onerror="this.style.display='none'"
                                />
                              </a>
                            <?php endforeach; ?>
                          <?php else: ?>
                            -
                          <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['tecnico'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center text-nowrap">
                          <?php if ($item['telefone_limpo'] !== ''): ?>
                            <a
                              href="https://wa.me/55<?= htmlspecialchars($item['telefone_limpo'], ENT_QUOTES, 'UTF-8') ?>"
                              target="_blank"
                              rel="noopener noreferrer"
                              class="btn btn-whatsapp"
                              title="Abrir conversa no WhatsApp"
                            >
                              <i class="fab fa-whatsapp"></i>
                            </a>
                          <?php else: ?>
                            -
                          <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center text-nowrap">
                          <form method="post" action="./editarchamado.php" class="d-inline">
                            <input type="hidden" name="idtbchamados" value="<?= htmlspecialchars($item['numero'], ENT_QUOTES, 'UTF-8') ?>" />
                            <button type="submit" class="btn btn-light btn-sm border" title="Editar chamado">
                              <span class="material-symbols-outlined align-middle">edit_note</span>
                            </button>
                          </form>
                        </td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="mt-4">
                <form action="./control/gerarexcelgeral.php" method="post">
                  <input type="hidden" name="autor1" value="<?= htmlspecialchars($autor, ENT_QUOTES, 'UTF-8') ?>" />
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-file-excel"></i>
                    <span>Gerar Excel Geral</span>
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

  <script src="https://code.jquery.com/jquery-3.5.1.js"></script>
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>
  <script src="https://cdn.datatables.net/plug-ins/1.10.12/sorting/date-eu.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      const tabela = $('#tabela1').DataTable({
        order: [[0, 'desc']],
        pageLength: 25,
        deferRender: true,
        processing: false,
        columns: [
          null,
          { type: 'date-eu' },
          null,
          null,
          null,
          { orderable: false },
          null,
          null,
          null,
          { orderable: false },
          null,
          { orderable: false },
          null,
          { orderable: false }
        ],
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
          }
        },
        dom: 'lrtip'
      });

      $('#buscaGeral').on('keyup', function () {
        tabela.search(this.value).draw();
      });

      const categoriasUnicas = [];
      tabela.column(7).data().each(function (d) {
        const textoLimpo = $('<div>').html(d || '').text().trim();
        if (textoLimpo !== '' && categoriasUnicas.indexOf(textoLimpo) === -1) {
          categoriasUnicas.push(textoLimpo);
        }
      });
      categoriasUnicas.sort();

      const selectCategoria = $('#filtroCategoria');
      categoriasUnicas.forEach(function (categoria) {
        selectCategoria.append(
          $('<option>', { value: categoria, text: categoria })
        );
      });

      $('#filtroStatus').on('change', function () {
        const valorStatus = $(this).val();
        if (!valorStatus) {
          tabela.column(5).search('').draw();
        } else {
          const escapado = $.fn.dataTable.util.escapeRegex(valorStatus);
          tabela.column(5).search('^' + escapado + '$', true, false).draw();
        }
      });

      $('#filtroCategoria').on('change', function () {
        const valorCategoria = $(this).val();
        if (!valorCategoria) {
          tabela.column(7).search('').draw();
        } else {
          const escapado = $.fn.dataTable.util.escapeRegex(valorCategoria);
          tabela.column(7).search('^' + escapado + '$', true, false).draw();
        }
      });
    });
  </script>
</body>

</html>
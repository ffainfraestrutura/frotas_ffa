<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
header("Content-Type: text/html; charset=utf-8");

include_once "./controleacesso.php";
include_once "../conecta.php";
include_once "../func/log.php";

function normalizarTextoManutencao($valor)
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

function formatarDataBrSegura($dataStr)
{
    $str = trim((string)$dataStr);
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00') {
        return ['display' => '-', 'iso' => ''];
    }

    try {
        $dt = new DateTime($str);
        return [
            'display' => $dt->format('d/m/Y'),
            'iso'     => $dt->format('Y-m-d'),
        ];
    } catch (Throwable $e) {
        return ['display' => '-', 'iso' => ''];
    }
}

$matriculaSessao = isset($matricula) ? (string)$matricula : ($_SESSION['matricula'] ?? '');
$matriculaEsc = function_exists('app_escape_string')
    ? app_escape_string($conn, $matriculaSessao)
    : addslashes($matriculaSessao);

$filtroInformado = array_key_exists('filtroCoordenador', $_GET);
$filtroCoordRaw = $filtroInformado
    ? trim((string)$_GET['filtroCoordenador'])
    : trim((string)$matriculaSessao);

$filtroCoordEsc = function_exists('app_escape_string')
    ? app_escape_string($conn, $filtroCoordRaw)
    : addslashes($filtroCoordRaw);

$sql_coordenadores = "SELECT tc.matricula, tf.nome
                      FROM bdcorp.tbcoord tc
                      JOIN bdcorp.tbfuncionario tf ON tc.matricula = tf.matricula
                      ORDER BY tf.nome ASC";

$result_coordenadores = app_query($conn, $sql_coordenadores);
$coordenadoresRaw = $result_coordenadores ? app_fetch_all($result_coordenadores, PDO::FETCH_ASSOC) : [];
$coordenadores = [];
if (is_array($coordenadoresRaw)) {
    foreach ($coordenadoresRaw as $coordRow) {
        if (!is_array($coordRow)) {
            continue;
        }
        $coordenadores[] = [
            'matricula' => trim(normalizarTextoManutencao($coordRow['matricula'] ?? '')),
            'nome'      => trim(normalizarTextoManutencao($coordRow['nome'] ?? '')),
        ];
    }
}

$whereCoordenador = '';
if ($filtroCoordRaw !== '') {
    $whereCoordenador = " WHERE tc.matricula = '$filtroCoordEsc' ";
}

$sql_registros = "SELECT
                      mh.placa,
                      tf.matricula,
                      tf.nome,
                      tf.ccusto,
                      mh.hodometro,
                      mh.previsao_manutencao,
                      mh.km_medio_diario,
                      am.data_agendada_gerencia,
                      am.data_agendada_frota,
                      mh.faixa_km_atual
                  FROM bdfrota.metricas_hodometro mh
                  LEFT JOIN agendamento_manutencao am
                      ON am.faixa_km = mh.faixa_km_atual
                     AND am.placa = mh.placa
                  JOIN bdfrota.tbveiculo tv
                      ON mh.placa = tv.placa
                  LEFT JOIN bdcorp.tbfuncionario tf
                      ON tf.matricula = tv.matcond
                  LEFT JOIN bdcorp.tbusuario tu
                      ON tu.matricula = tf.matricula
                  LEFT JOIN bdcorp.tbsupervisor ts
                      ON tu.idtbsupervisor = ts.idtbsupervisor
                  LEFT JOIN bdcorp.tbcoord tc
                      ON ts.idtbcoordenador = tc.idtbcoordenador
                  {$whereCoordenador}
                  ORDER BY mh.previsao_manutencao ASC";

$result_registros = app_query($conn, $sql_registros);
$registrosRaw = $result_registros ? app_fetch_all($result_registros, PDO::FETCH_ASSOC) : [];

$hojeObj = new DateTime('today');
$registros = [];

if (is_array($registrosRaw)) {
    foreach ($registrosRaw as $regRow) {
        if (!is_array($regRow)) {
            continue;
        }

        $prevStr = trim((string)($regRow['previsao_manutencao'] ?? ''));
        $dataFormatada = '-';
        $textoDias = 'Sem previsão';
        $classeBadge = 'bg-secondary';
        $prevIso = '';

        if ($prevStr !== '' && $prevStr !== '0000-00-00' && $prevStr !== '0000-00-00 00:00:00') {
            try {
                $dataPrevista = new DateTime($prevStr);
                $dataPrevistaDia = new DateTime($dataPrevista->format('Y-m-d'));
                $intervalo = $hojeObj->diff($dataPrevistaDia);
                $diasRestantes = (int)$intervalo->format('%r%a');
                $dataFormatada = $dataPrevista->format('d/m/Y');
                $prevIso = $dataPrevista->format('Y-m-d');

                if ($diasRestantes <= 0) {
                    $classeBadge = 'bg-danger text-white';
                    $textoDias = 'Urgência';
                } elseif ($diasRestantes <= 15) {
                    $classeBadge = 'bg-warning text-dark';
                    $textoDias = $diasRestantes . ' dias restantes';
                } else {
                    $classeBadge = 'bg-success text-white';
                    $textoDias = $diasRestantes . ' dias restantes';
                }
            } catch (Throwable $e) {
                $dataFormatada = '-';
                $textoDias = 'Sem previsão';
                $classeBadge = 'bg-secondary';
            }
        }

        $coordData = formatarDataBrSegura($regRow['data_agendada_gerencia'] ?? '');
        $frotaData = formatarDataBrSegura($regRow['data_agendada_frota'] ?? '');

        $registros[] = [
            'placa'              => trim(normalizarTextoManutencao($regRow['placa'] ?? '')),
            'matricula'          => trim(normalizarTextoManutencao($regRow['matricula'] ?? '')),
            'nome'               => trim(normalizarTextoManutencao($regRow['nome'] ?? '')),
            'ccusto'             => trim(normalizarTextoManutencao($regRow['ccusto'] ?? '')),
            'hodometro'          => trim(normalizarTextoManutencao($regRow['hodometro'] ?? '0')),
            'km_medio_diario'    => trim(normalizarTextoManutencao($regRow['km_medio_diario'] ?? '0')),
            'faixa_km_atual'     => trim(normalizarTextoManutencao($regRow['faixa_km_atual'] ?? '')),
            'prev_display'       => $dataFormatada,
            'prev_dias'          => $textoDias,
            'prev_badge'         => $classeBadge,
            'prev_iso'           => $prevIso,
            'coord_display'      => $coordData['display'],
            'coord_iso'          => $coordData['iso'],
            'frota_display'      => $frotaData['display'],
            'frota_iso'          => $frotaData['iso'],
        ];
    }
}

$totalRegistros = count($registros);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Gestão de Manutenção de Frota" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Gestão de Manutenção de Frota | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="../src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
      overflow-x: hidden;
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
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

    .btn-acao-inline {
      min-height: 36px;
      min-width: 36px;
      border-radius: 6px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
    }

    #tabelaManutencao {
      font-size: 0.88rem;
      width: 100% !important;
    }

    #tabelaManutencao th,
    #tabelaManutencao td {
      vertical-align: middle;
    }

    .datatable-input {
      border-radius: 8px !important;
      border: 1px solid #ced4da !important;
      padding: 7px 12px !important;
      min-height: 40px;
    }

    .datatable-selector {
      border-radius: 8px !important;
      padding: 6px 10px !important;
      border: 1px solid #ced4da !important;
      min-height: 38px;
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
                <i class="fa-solid fa-truck-moving me-2"></i>Gestão de Manutenção de Frota
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Acompanhe previsões e agendamentos de manutenção dos veículos
              </p>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
              <button type="button" class="btn btn-success mobile-touch-btn px-3 shadow-sm" onclick="exportarExcel()">
                <i class="fa-solid fa-file-excel"></i>
                <span>Exportar Excel</span>
              </button>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">

              <!-- Filtros e Totalizador -->
              <div class="d-flex flex-column flex-lg-row gap-3 align-items-stretch align-items-lg-end mb-4 justify-content-between border-bottom pb-4">
                <div class="row g-2 g-sm-3 align-items-end flex-grow-1">
                  <div class="col-12 col-sm-6 col-lg-5">
                    <label class="form-label" for="filtroCoordenador">Coordenador</label>
                    <select class="form-select mobile-touch-input" name="filtroCoordenador" id="filtroCoordenador">
                      <option value="">Todos os Coordenadores</option>
                      <?php foreach ($coordenadores as $coordenador): ?>
                        <?php
                        $cMat = htmlspecialchars($coordenador['matricula'], ENT_QUOTES, 'UTF-8');
                        $cNome = htmlspecialchars($coordenador['nome'], ENT_QUOTES, 'UTF-8');
                        $selectedAttr = ($filtroCoordRaw === $coordenador['matricula']) ? 'selected' : '';
                        ?>
                        <option value="<?= $cMat ?>" <?= $selectedAttr ?>><?= $cNome ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-6 col-sm-3 col-lg-auto">
                    <button type="button" class="btn btn-primary mobile-touch-btn px-3 w-100 shadow-sm" onclick="aplicarFiltro()">
                      <i class="fa-solid fa-filter"></i>
                      <span>Filtrar</span>
                    </button>
                  </div>

                  <div class="col-6 col-sm-3 col-lg-auto">
                    <button type="button" class="btn btn-outline-secondary mobile-touch-btn px-3 w-100" onclick="limparFiltro()">
                      <i class="fa-solid fa-rotate-left"></i>
                      <span>Limpar</span>
                    </button>
                  </div>
                </div>

                <div class="d-flex align-items-center justify-content-between justify-content-lg-end gap-2">
                  <span class="text-muted small">Total de registros:</span>
                  <span class="badge bg-primary px-3 py-2 fs-6 shadow-sm">
                    <i class="fa-solid fa-database me-1"></i><?= (int)$totalRegistros ?>
                  </span>
                </div>
              </div>

              <!-- Tabela -->
              <div class="table-responsive">
                <table id="tabelaManutencao" class="table table-striped table-hover align-middle datatable mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">C. Custo</th>
                      <th class="text-nowrap">Hodômetro Atual</th>
                      <th class="text-nowrap">Km médio diário</th>
                      <th class="text-nowrap">Previsão Manutenção</th>
                      <th class="text-nowrap">Data Sugerida (Coordenador)</th>
                      <th class="text-nowrap">Data Agendada (Frota)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($registros as $registro): ?>
                      <?php
                      $placaSafe = htmlspecialchars($registro['placa'], ENT_QUOTES, 'UTF-8');
                      $matSafe = htmlspecialchars($registro['matricula'], ENT_QUOTES, 'UTF-8');
                      $nomeSafe = htmlspecialchars($registro['nome'], ENT_QUOTES, 'UTF-8');
                      $ccustoSafe = htmlspecialchars($registro['ccusto'], ENT_QUOTES, 'UTF-8');
                      $hodoSafe = htmlspecialchars($registro['hodometro'], ENT_QUOTES, 'UTF-8');
                      $kmMedSafe = htmlspecialchars($registro['km_medio_diario'], ENT_QUOTES, 'UTF-8');
                      $faixaSafe = htmlspecialchars($registro['faixa_km_atual'], ENT_QUOTES, 'UTF-8');
                      $prevDispSafe = htmlspecialchars($registro['prev_display'], ENT_QUOTES, 'UTF-8');
                      $prevDiasSafe = htmlspecialchars($registro['prev_dias'], ENT_QUOTES, 'UTF-8');
                      $prevBadgeSafe = htmlspecialchars($registro['prev_badge'], ENT_QUOTES, 'UTF-8');
                      $prevIsoSafe = htmlspecialchars($registro['prev_iso'], ENT_QUOTES, 'UTF-8');
                      $coordDispSafe = htmlspecialchars($registro['coord_display'], ENT_QUOTES, 'UTF-8');
                      $coordIsoSafe = htmlspecialchars($registro['coord_iso'], ENT_QUOTES, 'UTF-8');
                      $frotaDispSafe = htmlspecialchars($registro['frota_display'], ENT_QUOTES, 'UTF-8');
                      $frotaIsoSafe = htmlspecialchars($registro['frota_iso'], ENT_QUOTES, 'UTF-8');
                      ?>
                      <tr>
                        <td class="text-nowrap"><span class="badge bg-dark"><?= $placaSafe ?></span></td>
                        <td class="text-nowrap"><?= $matSafe ?></td>
                        <td class="text-nowrap"><?= $nomeSafe ?></td>
                        <td class="text-nowrap"><?= $ccustoSafe ?></td>
                        <td class="text-nowrap" data-order="<?= $hodoSafe ?>">
                          <strong><?= $hodoSafe ?> km</strong>
                        </td>
                        <td class="text-nowrap" data-order="<?= $kmMedSafe ?>">
                          <strong><?= $kmMedSafe ?> km</strong>
                        </td>
                        <td class="text-nowrap" data-order="<?= $prevIsoSafe ?>">
                          <span class="badge <?= $prevBadgeSafe ?>">
                            <?= $prevDispSafe ?>
                            <small>(<?= $prevDiasSafe ?>)</small>
                          </span>
                        </td>
                        <td class="text-nowrap"
                          data-placa="<?= $placaSafe ?>"
                          data-faixa="<?= $faixaSafe ?>"
                          data-order="<?= $coordIsoSafe ?>">
                          <div class="d-flex align-items-center gap-2">
                            <span class="data-text"><?= $coordDispSafe ?></span>
                            <input type="date"
                              class="form-control form-control-sm d-none input-data"
                              value="<?= $coordIsoSafe ?>" />
                            <button type="button" class="btn btn-sm btn-outline-primary btn-acao-inline btn-editar" title="Editar data sugerida">
                              <i class="fa-solid fa-pen"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-success btn-acao-inline d-none btn-salvar" title="Salvar data sugerida">
                              <i class="fa-solid fa-check"></i>
                            </button>
                          </div>
                        </td>
                        <td class="text-nowrap" data-order="<?= $frotaIsoSafe ?>">
                          <?= $frotaDispSafe ?>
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
    </main>

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-3 px-md-4">
        <div class="page-wrapper d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest"></script>
  <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>

  <script>
    function aplicarFiltro() {
      const selectCoord = document.getElementById('filtroCoordenador');
      const coord = selectCoord ? encodeURIComponent(selectCoord.value) : '';
      window.location.href = '?filtroCoordenador=' + coord;
    }

    function limparFiltro() {
      window.location.href = window.location.pathname + '?filtroCoordenador=';
    }

    function exportarExcel() {
      const tabela = document.getElementById('tabelaManutencao');
      if (!tabela || typeof XLSX === 'undefined') {
        return;
      }
      const wb = XLSX.utils.table_to_book(tabela, { sheet: 'Manutenção' });
      XLSX.writeFile(wb, 'manutencao_frota.xlsx');
    }

    document.addEventListener('DOMContentLoaded', function () {
      const tabela = document.getElementById('tabelaManutencao');
      let dataTable = null;

      if (tabela && typeof simpleDatatables !== 'undefined' && simpleDatatables.DataTable) {
        dataTable = new simpleDatatables.DataTable(tabela, {
          searchable: true,
          fixedHeight: false,
          perPage: 10,
          perPageSelect: [10, 25, 50, 100],
          labels: {
            placeholder: 'Buscar...',
            noRows: 'Nenhum registro encontrado',
            info: 'Mostrando {start} até {end} de {rows} registros'
          }
        });
      }

      document.addEventListener('click', function (e) {
        const btnEditar = e.target.closest('.btn-editar');
        if (btnEditar) {
          const td = btnEditar.closest('td');
          if (!td) return;

          const dataText = td.querySelector('.data-text');
          const inputData = td.querySelector('.input-data');
          const btnSalvar = td.querySelector('.btn-salvar');

          if (dataText) dataText.classList.add('d-none');
          if (inputData) {
            inputData.classList.remove('d-none');
            inputData.focus();
          }
          btnEditar.classList.add('d-none');
          if (btnSalvar) btnSalvar.classList.remove('d-none');
          return;
        }

        const btnSalvar = e.target.closest('.btn-salvar');
        if (btnSalvar) {
          const td = btnSalvar.closest('td');
          if (!td) return;

          const input = td.querySelector('.input-data');
          const novaData = input ? input.value : '';

          if (!novaData) {
            Swal.fire({
              icon: 'warning',
              title: 'Atenção',
              text: 'Selecione uma data antes de salvar'
            });
            return;
          }

          const placa = td.dataset.placa || '';
          const faixa_km = td.dataset.faixa || '';

          Swal.fire({
            title: 'Salvando...',
            text: 'Aguarde um momento',
            allowOutsideClick: false,
            didOpen: function () {
              Swal.showLoading();
            }
          });

          fetch('./control/salvar_data_manutencao.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              placa: placa,
              faixa_km: faixa_km,
              data: novaData
            })
          })
            .then(function (res) {
              if (!res.ok) {
                throw new Error('HTTP ' + res.status);
              }
              return res.json();
            })
            .then(function (data) {
              Swal.close();

              if (data && data.success) {
                const partes = novaData.split('-');
                const dataFormatada = partes.length === 3
                  ? partes[2] + '/' + partes[1] + '/' + partes[0]
                  : novaData;

                const dataText = td.querySelector('.data-text');
                const btnEditar = td.querySelector('.btn-editar');

                if (dataText) {
                  dataText.textContent = dataFormatada;
                  dataText.classList.remove('d-none');
                }
                td.setAttribute('data-order', novaData);

                if (input) input.classList.add('d-none');
                btnSalvar.classList.add('d-none');
                if (btnEditar) btnEditar.classList.remove('d-none');

                if (dataTable && typeof dataTable.update === 'function') {
                  dataTable.update();
                }

                Swal.fire({
                  icon: 'success',
                  title: 'Sucesso',
                  text: 'Data salva com sucesso!',
                  timer: 1500,
                  showConfirmButton: false
                });
              } else {
                Swal.fire({
                  icon: 'error',
                  title: 'Erro',
                  text: (data && data.message) ? data.message : 'Erro ao salvar'
                });
              }
            })
            .catch(function (err) {
              Swal.close();
              Swal.fire({
                icon: 'error',
                title: 'Erro',
                text: 'Falha na comunicação com o servidor'
              });
              console.error(err);
            });
        }
      });
    });
  </script>
</body>

</html>
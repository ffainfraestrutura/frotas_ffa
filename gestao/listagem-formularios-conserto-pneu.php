<?php
require_once __DIR__ . '/formulario-conserto-pneu-funcoes.php';

function normalizarTextoPneu($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = (string)$valor;

    if (function_exists('')) {
        $texto = ($texto);
    }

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

function formatarDataPneu($valorData): string
{
    $str = trim((string)($valorData ?? ''));
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00' || strpos($str, '0000-00-00') === 0) {
        return '—';
    }

    $ts = strtotime($str);
    if ($ts === false) {
        return $str;
    }

    return date('d/m/Y', $ts);
}

$sql = 'SELECT id, data, cc, motorista_nome, motorista_matricula, placa, defeito,
               servico_executado, valor_total, autorizado_por, endereco
        FROM bdfrota.tbconsertopneu ORDER BY data DESC, id DESC';
$resultado = app_query($conexao, $sql);
$erroBanco = $resultado ? '' : app_db_error($conexao);

$registros = [];
if (!$erroBanco && $resultado) {
    while ($registro = app_fetch_assoc($resultado)) {
        if (!is_array($registro)) {
            continue;
        }

        $dataBruta = trim((string)($registro['data'] ?? ''));
        $registros[] = [
            'id'                => (int)($registro['id'] ?? 0),
            'data_ordem'        => $dataBruta,
            'data_formatada'    => formatarDataPneu($dataBruta),
            'cc'                => normalizarTextoPneu($registro['cc'] ?? ''),
            'motorista_nome'    => normalizarTextoPneu($registro['motorista_nome'] ?? ''),
            'motorista_mat'     => normalizarTextoPneu($registro['motorista_matricula'] ?? ''),
            'placa'             => strtoupper(normalizarTextoPneu($registro['placa'] ?? '')),
            'defeito'           => normalizarTextoPneu($registro['defeito'] ?? ''),
            'servico_executado' => normalizarTextoPneu($registro['servico_executado'] ?? ''),
            'valor_total'       => normalizarTextoPneu($registro['valor_total'] ?? ''),
            'autorizado_por'    => normalizarTextoPneu($registro['autorizado_por'] ?? ''),
            'endereco'          => normalizarTextoPneu($registro['endereco'] ?? ''),
        ];
    }
}

$totalRegistros = count($registros);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="icon" type="image/png" href="../src/images/favicon.png">
  <title>Consertos de pneu | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.min.css">
  <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.3.3/css/buttons.dataTables.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.0/css/all.min.css">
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

    table.dataTable thead th {
      background-color: #2e2851;
      color: #ffffff;
      white-space: nowrap;
    }

    #tabelaFormularios td {
      white-space: nowrap;
      vertical-align: middle;
    }

    .acoes {
      white-space: nowrap;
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

    .mobile-pneu-card {
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      background-color: #ffffff;
      padding: 1rem;
      box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-actions .btn {
        width: 100%;
      }
    }
  </style>
</head>
<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include '../menu.php'; ?>

  <div id="layoutSidenav_content">
    <main class="mb-5" style="width:100%">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-circle-notch me-2"></i>Consertos de pneu/borracharia
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulte, cadastre, edite, imprima em PDF ou exporte os registros de borracharia e pneus.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2 header-actions">
              <a class="btn btn-primary mobile-touch-btn px-3" href="preencher-formulario-conserto-pneu.php">
                <i class="fas fa-plus"></i> Novo
              </a>
              <button class="btn btn-success mobile-touch-btn px-3" id="exportarExcel" type="button" <?= $erroBanco ? 'disabled' : '' ?>>
                <i class="fas fa-file-excel"></i> Exportar Excel
              </button>
            </div>
          </div>

          <?php if (isset($_GET['salvo'])): ?>
            <div class="alert alert-success" role="alert">Formulário salvo com sucesso.</div>
          <?php endif; ?>

          <?php if ($erroBanco): ?>
            <div class="alert alert-danger" role="alert">
              Não foi possível carregar os registros. Execute o arquivo <strong>sql/consertos_pneu.sql</strong>.
            </div>
          <?php else: ?>
            <div class="card card-custom mb-4">
              <div class="card-body p-3 p-md-4">

                <!-- VISÃO MOBILE (< 992px) -->
                <div class="d-lg-none">
                  <div class="mb-3">
                    <label for="mobileSearchPneu" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                      Buscar conserto de pneu
                    </label>
                    <div class="input-group">
                      <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                      <input type="search" id="mobileSearchPneu" class="form-control mobile-touch-input" placeholder="Placa, motorista, CC, defeito ou serviço...">
                    </div>
                  </div>

                  <?php if (empty($registros)): ?>
                    <div class="text-center text-muted py-4">
                      Nenhum registro de conserto de pneu encontrado.
                    </div>
                  <?php else: ?>
                    <div id="mobilePneuList" class="d-flex flex-column gap-3">
                      <?php foreach ($registros as $reg):
                        $idReg      = (int)$reg['id'];
                        $dataFmt    = formularioEscapar($reg['data_formatada']);
                        $ccFmt      = formularioEscapar($reg['cc']);
                        $motFmt     = formularioEscapar($reg['motorista_nome']);
                        $placaFmt   = formularioEscapar($reg['placa']);
                        $defFmt     = formularioEscapar($reg['defeito']);
                        $servFmt    = formularioEscapar($reg['servico_executado']);
                        $valorFmt   = formularioEscapar($reg['valor_total']);
                        $autFmt     = formularioEscapar($reg['autorizado_por']);
                        $endFmt     = formularioEscapar($reg['endereco']);
                      ?>
                        <div class="mobile-pneu-card" data-search="<?= mb_strtolower("$dataFmt $ccFmt $motFmt $placaFmt $defFmt $servFmt $valorFmt $autFmt $endFmt", 'UTF-8') ?>">
                          <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                            <div>
                              <span class="badge-placa"><?= $placaFmt ?></span>
                              <div class="fw-bold text-dark mt-1"><?= $motFmt !== '' ? $motFmt : '—' ?></div>
                            </div>
                            <span class="badge bg-secondary"><?= $dataFmt ?></span>
                          </div>

                          <div class="small text-muted mb-3">
                            <div><strong>CC:</strong> <?= $ccFmt !== '' ? $ccFmt : '—' ?> &middot; <strong>Valor total:</strong> <?= $valorFmt !== '' ? $valorFmt : '—' ?></div>
                            <div><strong>Defeito:</strong> <?= $defFmt !== '' ? $defFmt : '—' ?></div>
                            <div><strong>Serviço executado:</strong> <?= $servFmt !== '' ? $servFmt : '—' ?></div>
                            <div><strong>Autorizado por:</strong> <?= $autFmt !== '' ? $autFmt : '—' ?></div>
                            <?php if ($endFmt !== ''): ?><div><strong>Endereço:</strong> <?= $endFmt ?></div><?php endif; ?>
                          </div>

                          <div class="d-flex flex-wrap gap-2">
                            <a class="btn btn-sm btn-warning flex-fill mobile-touch-btn" href="editar-formulario-conserto-pneu.php?id=<?= $idReg ?>" title="Editar">
                              <i class="fas fa-pen"></i> Editar
                            </a>
                            <a class="btn btn-sm btn-secondary flex-fill mobile-touch-btn" href="visualizar-formulario-conserto-pneu.php?id=<?= $idReg ?>" target="_blank" title="Visualizar e imprimir">
                              <i class="fas fa-file-pdf"></i> Visualizar PDF
                            </a>
                          </div>
                        </div>
                      <?php endforeach; ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- VISÃO DESKTOP (>= 992px) -->
                <div class="d-none d-lg-block">
                  <div class="table-responsive">
                    <table class="table table-striped table-hover w-100" id="tabelaFormularios">
                      <thead>
                        <tr>
                          <th>Data</th>
                          <th>CC</th>
                          <th>Motorista</th>
                          <th>Placa</th>
                          <th>Defeito</th>
                          <th>Serviço executado</th>
                          <th>Valor total</th>
                          <th>Autorizado por</th>
                          <th>Endereço</th>
                          <th class="text-center">Ações</th>
                        </tr>
                      </thead>
                      <tbody>
                        <?php foreach ($registros as $reg):
                          $idReg = (int)$reg['id'];
                        ?>
                          <tr>
                            <td data-order="<?= formularioEscapar($reg['data_ordem']) ?>"><?= formularioEscapar($reg['data_formatada']) ?></td>
                            <td><?= formularioEscapar($reg['cc']) ?></td>
                            <td><?= formularioEscapar($reg['motorista_nome']) ?></td>
                            <td><?= formularioEscapar($reg['placa']) ?></td>
                            <td><?= formularioEscapar($reg['defeito']) ?></td>
                            <td><?= formularioEscapar($reg['servico_executado']) ?></td>
                            <td><?= formularioEscapar($reg['valor_total']) ?></td>
                            <td><?= formularioEscapar($reg['autorizado_por']) ?></td>
                            <td><?= formularioEscapar($reg['endereco']) ?></td>
                            <td class="text-center acoes">
                              <a class="btn btn-sm btn-warning" href="editar-formulario-conserto-pneu.php?id=<?= $idReg ?>" title="Editar">
                                <i class="fas fa-pen"></i> Editar
                              </a>
                              <a class="btn btn-sm btn-secondary" href="visualizar-formulario-conserto-pneu.php?id=<?= $idReg ?>" target="_blank" title="Visualizar e imprimir">
                                <i class="fas fa-file-pdf"></i> Visualizar PDF
                              </a>
                            </td>
                          </tr>
                        <?php endforeach; ?>
                      </tbody>
                    </table>
                  </div>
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

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jszip/3.10.1/jszip.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.3.3/js/dataTables.buttons.min.js"></script>
  <script src="https://cdn.datatables.net/buttons/2.3.3/js/buttons.html5.min.js"></script>
  <script>
    $(function () {
      $('#mobileSearchPneu').on('input', function () {
        var termo = $(this).val().toLowerCase().trim();
        $('#mobilePneuList .mobile-pneu-card').each(function () {
          var texto = $(this).data('search') || '';
          $(this).toggle(texto.indexOf(termo) !== -1);
        });
      });

      var $tabelaEl = $('#tabelaFormularios');
      if ($tabelaEl.length && $.fn.DataTable) {
        var tabela = $tabelaEl.DataTable({
          order: [[0, 'desc']],
          dom: 'frtipB',
          buttons: [
            {
              extend: 'excelHtml5',
              title: '',
              messageTop: '',
              className: 'd-none',
              filename: 'consertos-pneu',
              exportOptions: {
                columns: [0, 1, 2, 3, 4, 5, 6, 7, 8],
                modifier: {
                  search: 'applied',
                  order: 'applied',
                  page: 'all'
                }
              }
            }
          ],
          language: {
            url: '//cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json'
          }
        });

        $('#exportarExcel').prop('disabled', false).on('click', function () {
          tabela.button('.buttons-excel').trigger();
        });
      }
    });
  </script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
</body>
</html>
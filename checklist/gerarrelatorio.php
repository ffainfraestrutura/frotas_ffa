<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoRelPlaca($valor)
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

function escapeSqlRelPlaca($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryRelPlaca($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaRelPlaca($resultado, $modo = null)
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

function urlAssinaturaAcessivel($url)
{
    if ($url === '') {
        return false;
    }

    if (function_exists('curl_init')) {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_NOBODY         => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 1,
            CURLOPT_TIMEOUT        => 2,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        curl_exec($ch);
        $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        return ($code >= 200 && $code < 300);
    }

    $ctx = stream_context_create(['http' => ['method' => 'HEAD', 'timeout' => 2]]);
    $headers = @get_headers($url, false, $ctx);
    if (!is_array($headers) || empty($headers[0])) {
        return false;
    }
    return (strpos($headers[0], '200') !== false || strpos($headers[0], '302') !== false);
}

function formatarDataHoraVistoria($valorData)
{
    $limpa = trim((string)$valorData);
    if ($limpa === '' || strpos($limpa, '0000-00-00') === 0) {
        return ['texto' => '-', 'sort' => '00000000000000'];
    }

    $dt = DateTime::createFromFormat('Y-m-d H:i:s', $limpa);
    if (!$dt) {
        try {
            $dt = new DateTime($limpa);
        } catch (Throwable $e) {
            return ['texto' => $limpa, 'sort' => '00000000000000'];
        }
    }

    return [
        'texto' => $dt->format('d/m/Y H:i:s'),
        'sort'  => $dt->format('YmdHis'),
    ];
}

$nome1 = normalizarTextoRelPlaca($_GET['nome'] ?? ($_SESSION['nome'] ?? ''));
$usuariof = normalizarTextoRelPlaca($_GET['usuario'] ?? ($_SESSION['usuario'] ?? ''));
$matricula1 = trim((string)($_GET['matricula'] ?? ($_SESSION['matricula'] ?? '')));
$perfil = $_GET['perfil'] ?? ($_SESSION['perfil'] ?? '');
$tipoUsuario = $_GET['tipo'] ?? ($_SESSION['tipo'] ?? '');

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipoUsuario;

$data = date('Y-m-d');

$placaveic = trim((string)($_POST['placa'] ?? ''));
$placacorreta = strtoupper(str_replace(['-', ' '], '', $placaveic));

include "../conecta03.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$linhasRelatorio = [];
if ($placacorreta !== '') {
    $placaEsc = escapeSqlRelPlaca($dbLink, $placacorreta);

    $sql1 = "SELECT DISTINCT idtbvistoria, datavistoria, placa, assinadocond, idnextfleet, tipo, nome, matricula
             FROM bdfrota.tbvistoria
             WHERE placa = '$placaEsc'
               AND placa <> ''
               AND placa NOT IN ('ABC1234', 'ABC1245', 'ABC1122')
               AND (idtbvistoria < 2995 OR idtbvistoria > 3015)
               AND idtbvistoria NOT IN (3028, 3031, 3032, 4719, 4718)
               AND statusreg = 1
             ORDER BY datavistoria DESC";

    $resultado1 = executarQueryRelPlaca($dbLink, $sql1);

    if ($resultado1) {
        while ($row1 = buscarLinhaRelPlaca($resultado1, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (!is_array($row1)) {
                continue;
            }

            $idtbvistoria = (int)($row1['idtbvistoria'] ?? 0);
            $placaRow = trim(normalizarTextoRelPlaca($row1['placa'] ?? ''));
            $datavistoria = trim((string)($row1['datavistoria'] ?? ''));
            $assinado = (string)($row1['assinadocond'] ?? '0');
            $idnextfleet = trim((string)($row1['idnextfleet'] ?? ''));
            $tipo = trim((string)($row1['tipo'] ?? ''));
            $nomeCondutor = trim(normalizarTextoRelPlaca($row1['nome'] ?? ''));
            $matriculaCondutor = trim((string)($row1['matricula'] ?? ''));

            $baseAssinaturaCondutor = 'https://files.painel-telecom.com/assinaturas/';
            if ($matriculaCondutor !== '') {
                $matSafe = preg_replace('/[^A-Za-z0-9_-]/', '', $matriculaCondutor);
                if ($matSafe !== '') {
                    foreach ([$matSafe . '.png', $matSafe . '.jpg', $matSafe . '.jpeg', $matSafe] as $candidato) {
                        $caminhoAssinatura = $baseAssinaturaCondutor . rawurlencode($candidato);
                        if (urlAssinaturaAcessivel($caminhoAssinatura)) {
                            break;
                        }
                    }
                }
            }

            $paramsCompartilhaveis = [
                'idtbvistoria'      => $idtbvistoria,
                'vistoria'          => $idtbvistoria,
                'datavistoria'      => $datavistoria,
                'placa'             => $placaRow,
                'matricula'         => $matriculaCondutor,
                'matriculacondutor' => $matriculaCondutor,
                'nome'              => $nome1,
                'usuario'           => $usuariof,
                'matriculausuario'  => $matricula1,
                'perfil'            => $perfil,
                'tipo'              => $tipoUsuario,
            ];

            $dataInfo = formatarDataHoraVistoria($datavistoria);

            $tipof = '';
            if ($tipo !== '') {
                $tipoEsc = escapeSqlRelPlaca($dbLink, $tipo);
                $resTipo = executarQueryRelPlaca($dbLink, "SELECT tipo FROM bdfrota.tbatipovist WHERE idtbatipovist = '$tipoEsc'");
                if ($resTipo) {
                    $row4 = buscarLinhaRelPlaca($resTipo, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
                    if (is_array($row4)) {
                        $tipof = trim(normalizarTextoRelPlaca($row4['tipo'] ?? ''));
                    }
                }
            }

            $fotosRows = [];
            $resFotos = executarQueryRelPlaca(
                $dbLink,
                "SELECT * FROM bdfrota.tbvistoriafotos WHERE idtbvistoria = '$idtbvistoria' AND idtbvistfotos NOT IN (40,41,42,43,44,45,47)"
            );
            if ($resFotos) {
                while ($rf = buscarLinhaRelPlaca($resFotos, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
                    if (is_array($rf)) {
                        $fotosRows[] = $rf;
                    }
                }
            }
            $linhasFotos = count($fotosRows);

            $pdfHtml = '<td>-</td>';
            $verfotosHtml = '';

            if ($linhasFotos <= 0 && $idnextfleet === '') {
                $linkPdf = 'https://ffa.frotas.painel-telecom.com/checklist/fpdf/relatorio.php?' . http_build_query($paramsCompartilhaveis);
                $pdfHtml = "<td><a class='btn btn-success btn-sm mobile-touch-btn' href='" . htmlspecialchars($linkPdf, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer'>Visualizar PDF</a></td>";
            } elseif ($linhasFotos > 0 && $idnextfleet === '') {
                $row5 = $fotosRows[0];
                $extra1 = (string)($row5['extra1'] ?? '');
                $frontal = (string)($row5['frontal'] ?? '');

                if (strpos($extra1, 'pdf') !== false) {
                    $linkManual = './veranexos2.php?' . http_build_query([
                        'idtbvistoria' => $idtbvistoria,
                        'matricula'    => $matriculaCondutor,
                    ]);
                    $pdfHtml = "<td><a class='btn btn-secondary btn-sm mobile-touch-btn' href='" . htmlspecialchars($linkManual, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer'>Vistoria Manual</a></td>";
                } else {
                    $achou = false;
                    $dirin = __DIR__ . '/docs_old/';
                    $link = 'https://ffa.frotas.painel-telecom.com/checklist/fpdf/relatoriocomfotos.php';
                    $action = 'https://ffa.frotas.painel-telecom.com/checklist/verfotos.php';
                    $buscar = basename($frontal);

                    if (is_dir($dirin) && is_readable($dirin)) {
                        $diretorio = dir($dirin);
                        while ($diretorio !== false && ($arquivo = $diretorio->read()) !== false && !$achou) {
                            if ($arquivo !== '.' && $arquivo !== '..' && $buscar !== '' && strpos($arquivo, $buscar) !== false) {
                                $action = './verfotos05.php';
                                $achou = true;
                            }
                        }
                        if ($diretorio !== false) {
                            $diretorio->close();
                        }
                    }

                    $linkPdf = $link . '?' . http_build_query($paramsCompartilhaveis);
                    $linkFotos = $action . '?' . http_build_query($paramsCompartilhaveis);
                    if (strpos($frontal, '/docs/checklist/') === 0) {
                        $linkFotos = './verrelatorio.php?' . http_build_query(['id' => $idtbvistoria]);
                    }

                    $pdfHtml = "<td><a class='btn btn-success btn-sm mobile-touch-btn' href='" . htmlspecialchars($linkPdf, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer'>Visualizar PDF</a></td>";
                    $verfotosHtml = "<a class='btn btn-primary btn-sm mobile-touch-btn' href='" . htmlspecialchars($linkFotos, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer'>Ver fotos</a>";
                }
            } elseif ($idnextfleet !== '') {
                $dirin = __DIR__ . '/nextfleet/';
                $href = '';
                if (is_dir($dirin) && is_readable($dirin)) {
                    $diretorio = dir($dirin);
                    while ($diretorio !== false && ($arquivo = $diretorio->read()) !== false) {
                        if ($arquivo !== '.' && $arquivo !== '..' && strpos($arquivo, $idnextfleet) !== false) {
                            $href = $arquivo;
                        }
                    }
                    if ($diretorio !== false) {
                        $diretorio->close();
                    }
                }

                if ($href !== '') {
                    $linkPdf = 'https://ffa.frotas.painel-telecom.com/checklist/nextfleet/' . rawurlencode($href);
                    $pdfHtml = "<td><a class='btn btn-success btn-sm mobile-touch-btn' href='" . htmlspecialchars($linkPdf, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer'>Visualizar PDF</a></td>";
                } else {
                    $pdfHtml = "<td><span class='text-muted small'>PDF Nextfleet não encontrado.</span></td>";
                }

                $linkFotos = './verfotosnextfleet.php?' . http_build_query($paramsCompartilhaveis + ['idnextfleet' => $idnextfleet]);
                $verfotosHtml = "<a class='btn btn-primary btn-sm mobile-touch-btn' href='" . htmlspecialchars($linkFotos, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer'>Ver fotos</a>";
            }

            $assinadoTexto = ($assinado === '1') ? 'Sim' : 'Não';

            $linhasRelatorio[] = [
                'placa'       => $placaRow,
                'data_texto'  => $dataInfo['texto'],
                'data_sort'   => $dataInfo['sort'],
                'tipo'        => $tipof,
                'condutor'    => $nomeCondutor,
                'assinado'    => $assinadoTexto,
                'pdf_html'    => $pdfHtml,
                'fotos_html'  => $verfotosHtml,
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
  <meta name="description" content="FFA Infraestrutura - Relatórios por Placa" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Visualizar Relatório | Portal FFA</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/2.1.5/css/dataTables.dataTables.css" />
  <link href="../src/css/styles.css" rel="stylesheet" />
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
      max-width: 1320px;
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
      font-size: 0.92rem;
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
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .table-rel-placa {
      font-size: 0.84rem;
    }

    .table-rel-placa th,
    .table-rel-placa td {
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

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-car me-2"></i>Relatórios por Placa
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de relatórios de vistoria por placa do veículo
              </p>
            </div>
          </div>

          <!-- Card Formulário -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-search me-2 text-primary"></i>Buscar Relatórios
            </div>
            <div class="card-body p-3 p-md-4">
              <p class="text-muted mb-3">
                Insira a placa do veículo para visualizar seus relatórios de vistoria.
              </p>

              <form method="post" action="./gerarrelatorio.php" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-5">
                  <label class="form-label" for="placa">
                    Placa <span class="text-danger">*</span>
                  </label>
                  <input
                    type="text"
                    name="placa"
                    id="placa"
                    class="form-control mobile-touch-input text-uppercase"
                    placeholder="Nº da Placa"
                    value="<?= htmlspecialchars($placaveic, ENT_QUOTES, 'UTF-8') ?>"
                    required
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-7">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-file-pdf"></i>
                    <span>Visualizar relatório(s)</span>
                  </button>
                </div>

                <div class="col-12">
                  <p class="small text-danger mb-0">* Campos obrigatórios.</p>
                </div>
              </form>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Relatórios Encontrados
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasRelatorio) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover table-rel-placa align-middle mb-0 w-100">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Relatório</th>
                      <th class="text-nowrap">Data</th>
                      <th class="text-nowrap">Tipo de vistoria</th>
                      <th class="text-nowrap">Condutor</th>
                      <th class="text-nowrap text-center">Assinado pelo condutor?</th>
                      <th class="text-nowrap">PDF / Anexo</th>
                      <th class="text-nowrap">Fotos</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($linhasRelatorio as $item): ?>
                      <tr>
                        <td class="text-nowrap">Placa <?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap" data-order="<?= htmlspecialchars($item['data_sort'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($item['data_texto'], ENT_QUOTES, 'UTF-8') ?>
                        </td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['tipo'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['condutor'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-center text-nowrap"><?= htmlspecialchars($item['assinado'], ENT_QUOTES, 'UTF-8') ?></td>
                        <?= $item['pdf_html'] ?>
                        <td class="text-nowrap"><?= $item['fotos_html'] ?></td>
                      </tr>
                    <?php endforeach; ?>
                  </tbody>
                </table>
              </div>

              <div class="mt-4 d-flex flex-column flex-sm-row gap-2 align-items-stretch align-items-sm-center">
                <form action="./control/gerarexcelplaca.php" method="post" class="m-0">
                  <input type="hidden" name="placa" value="<?= htmlspecialchars($placacorreta, ENT_QUOTES, 'UTF-8') ?>" />
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4 w-100">
                    <i class="fas fa-file-excel"></i>
                    <span>Gerar Relatório Excel</span>
                  </button>
                </form>

                <a href="https://ffa.frotas.painel-telecom.com/telainicio.php" class="btn btn-primary mobile-touch-btn px-4" rel="noopener noreferrer">
                  <i class="fas fa-home"></i>
                  <span>Início</span>
                </a>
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

  <script src="https://code.jquery.com/jquery-3.7.1.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdn.datatables.net/2.1.5/js/dataTables.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      new DataTable('#tabela1', {
        order: [[1, 'desc']],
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
        lengthMenu: [
          [10, 5, 1, -1],
          [10, 5, 1, 'Todos']
        ]
      });

      if ($.fn.mask) {
        $('#placa').mask('AAA0U00', {
          translation: {
            'A': { pattern: /[A-Za-z]/ },
            'U': { pattern: /[A-Za-z0-9]/ }
          },
          onKeyPress: function (value, e, field, options) {
            e.currentTarget.value = value.toUpperCase();
            const val = value.replace(/[^\w]/g, '');
            const isNumeric = val.length > 4 && !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            const mask = isNumeric ? 'AAA-0000' : 'AAA 0U00';
            $(field).mask(mask, options);
          }
        });
      }
    });
  </script>
</body>

</html>
<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoRelPeriodo($valor)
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

function escapeSqlRelPeriodo($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryRelPeriodo($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaRelPeriodo($resultado, $modo = null)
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

function validarDataRelPeriodo($dataStr)
{
    $limpa = trim((string)$dataStr);
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $limpa)) {
        return '';
    }
    $dt = DateTime::createFromFormat('Y-m-d', $limpa);
    if (!$dt || $dt->format('Y-m-d') !== $limpa) {
        return '';
    }
    return $dt->format('Y-m-d');
}

function formatarDataHoraRelPeriodo($valorData)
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

$nome1 = normalizarTextoRelPeriodo($_SESSION['nome'] ?? '');
$usuariof = normalizarTextoRelPeriodo($_SESSION['usuario'] ?? '');
$matricula1 = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;
$tipoUsuario = $_SESSION['tipo'] ?? '';

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipoUsuario;

$data = date('Y-m-d');

$inicioRaw = isset($_POST['inicio']) ? trim((string)$_POST['inicio']) : '';
$fimRaw = isset($_POST['fim']) ? trim((string)$_POST['fim']) : '';

$inicio = validarDataRelPeriodo($inicioRaw);
$fim = validarDataRelPeriodo($fimRaw);

include "../conecta03.php";
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? null);

$linhasPeriodo = [];
if ($inicio !== '' && $fim !== '') {
    $inicioEsc = escapeSqlRelPeriodo($dbLink, $inicio . ' 00:00:00');
    $fimEsc = escapeSqlRelPeriodo($dbLink, $fim . ' 23:59:59');

    $sql1 = "SELECT DISTINCT *
             FROM bdfrota.tbvistoria
             WHERE datavistoria BETWEEN '$inicioEsc' AND '$fimEsc'
               AND (idtbvistoria < 2995 OR idtbvistoria > 3015)
               AND idtbvistoria NOT IN (3028, 3031, 3032, 4719, 4718)
               AND placa NOT IN ('ABC1234', 'ABC1245', 'ABC1122')
               AND statusreg = 1
             ORDER BY datavistoria ASC";

    $resultado1 = executarQueryRelPeriodo($dbLink, $sql1);

    if ($resultado1) {
        while ($row1 = buscarLinhaRelPeriodo($resultado1, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (!is_array($row1)) {
                continue;
            }

            $idtbvistoria = (int)($row1['idtbvistoria'] ?? 0);
            $placacorreta = trim(normalizarTextoRelPeriodo($row1['placa'] ?? ''));
            $datavistoria = trim((string)($row1['datavistoria'] ?? ''));
            $assinado = (string)($row1['assinadocond'] ?? '0');
            $idnextfleet = trim((string)($row1['idnextfleet'] ?? ''));
            $tipo = trim((string)($row1['tipo'] ?? ''));
            $nomeCondutor = trim(normalizarTextoRelPeriodo($row1['nome'] ?? ''));

            $dataInfo = formatarDataHoraRelPeriodo($datavistoria);

            $fotosRows = [];
            $resFotos = executarQueryRelPeriodo(
                $dbLink,
                "SELECT * FROM bdfrota.tbvistoriafotos WHERE idtbvistoria = '$idtbvistoria' AND idtbvistfotos NOT IN (40,41,42,43,44,45,47)"
            );
            if ($resFotos) {
                while ($rf = buscarLinhaRelPeriodo($resFotos, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
                    if (is_array($rf)) {
                        $fotosRows[] = $rf;
                    }
                }
            }
            $linhasFotos = count($fotosRows);

            $pdfHtml = '<td>-</td>';
            $verfotosHtml = '';

            $idSafe = htmlspecialchars((string)$idtbvistoria, ENT_QUOTES, 'UTF-8');
            $dataSafe = htmlspecialchars($datavistoria, ENT_QUOTES, 'UTF-8');
            $placaSafe = htmlspecialchars($placacorreta, ENT_QUOTES, 'UTF-8');

            if ($linhasFotos <= 0 && $idnextfleet === '') {
                $linkPdf = 'https://ffa.frotas.painel-telecom.com/checklist/fpdf/relatorio.php';
                $pdfHtml = "
                  <td>
                    <form method='post' action='" . htmlspecialchars($linkPdf, ENT_QUOTES, 'UTF-8') . "' target='_blank' class='m-0'>
                      <input type='hidden' name='idtbvistoria' value='$idSafe' />
                      <input type='hidden' name='datavistoria' value='$dataSafe' />
                      <input type='hidden' name='placa' value='$placaSafe' />
                      <button class='btn btn-success btn-sm mobile-touch-btn' type='submit'>Visualizar PDF</button>
                    </form>
                  </td>";
            } elseif ($linhasFotos > 0 && $idnextfleet === '') {
                $row5 = $fotosRows[0];
                $extra1 = (string)($row5['extra1'] ?? '');
                $frontal = (string)($row5['frontal'] ?? '');

                if (strpos($extra1, 'pdf') !== false) {
                    $pdfHtml = "
                      <td>
                        <form action='./veranexos2.php' method='post' target='_blank' class='m-0'>
                          <input type='hidden' name='idtbvistoria' value='$idSafe' />
                          <button type='submit' class='btn btn-secondary btn-sm mobile-touch-btn'>Vistoria Manual</button>
                        </form>
                      </td>";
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

                    if (strpos($frontal, '/docs/checklist/') === 0) {
                        $action = './verrelatorio.php?id=' . $idtbvistoria;
                    }

                    $pdfHtml = "
                      <td>
                        <form method='post' action='" . htmlspecialchars($link, ENT_QUOTES, 'UTF-8') . "' target='_blank' class='m-0'>
                          <input type='hidden' name='idtbvistoria' value='$idSafe' />
                          <input type='hidden' name='datavistoria' value='$dataSafe' />
                          <input type='hidden' name='placa' value='$placaSafe' />
                          <button class='btn btn-success btn-sm mobile-touch-btn' type='submit'>Visualizar PDF</button>
                        </form>
                      </td>";

                    $verfotosHtml = "
                      <form method='post' action='" . htmlspecialchars($action, ENT_QUOTES, 'UTF-8') . "' target='_blank' class='m-0'>
                        <input type='hidden' name='idtbvistoria' value='$idSafe' />
                        <input type='hidden' name='datavistoria' value='$dataSafe' />
                        <input type='hidden' name='placa' value='$placaSafe' />
                        <button class='btn btn-primary btn-sm mobile-touch-btn' type='submit'>Ver fotos</button>
                      </form>";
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
                    $urlNextfleet = 'nextfleet/' . rawurlencode($href);
                    $pdfHtml = "<td><a href='" . htmlspecialchars($urlNextfleet, ENT_QUOTES, 'UTF-8') . "' target='_blank' rel='noopener noreferrer' class='btn btn-success btn-sm mobile-touch-btn'>Visualizar PDF</a></td>";
                } else {
                    $pdfHtml = "<td><span class='text-muted small'>PDF Nextfleet não encontrado.</span></td>";
                }

                $nfSafe = htmlspecialchars($idnextfleet, ENT_QUOTES, 'UTF-8');
                $verfotosHtml = "
                  <form method='post' action='./verfotosnextfleet.php' target='_blank' class='m-0'>
                    <input type='hidden' name='idtbvistoria' value='$idSafe' />
                    <input type='hidden' name='datavistoria' value='$dataSafe' />
                    <input type='hidden' name='placa' value='$placaSafe' />
                    <input type='hidden' name='idnextfleet' value='$nfSafe' />
                    <button class='btn btn-primary btn-sm mobile-touch-btn' type='submit'>Ver fotos</button>
                  </form>";
            }

            $tipof = '';
            if ($tipo !== '') {
                $tipoEsc = escapeSqlRelPeriodo($dbLink, $tipo);
                $resTipo = executarQueryRelPeriodo($dbLink, "SELECT tipo FROM bdfrota.tbatipovist WHERE idtbatipovist = '$tipoEsc'");
                if ($resTipo) {
                    $row2 = buscarLinhaRelPeriodo($resTipo, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
                    if (is_array($row2)) {
                        $tipof = trim(normalizarTextoRelPeriodo($row2['tipo'] ?? ''));
                    }
                }
            }

            $assinadoTexto = ($assinado === '1') ? 'Sim' : 'Não';

            $linhasPeriodo[] = [
                'placa'      => $placacorreta,
                'data_texto' => $dataInfo['texto'],
                'data_sort'  => $dataInfo['sort'],
                'tipo'       => $tipof,
                'condutor'   => $nomeCondutor,
                'assinado'   => $assinadoTexto,
                'pdf_html'   => $pdfHtml,
                'fotos_html' => $verfotosHtml,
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
  <meta name="description" content="FFA Infraestrutura - Relatórios por Período" />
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

    .table-rel-periodo {
      font-size: 0.84rem;
    }

    .table-rel-periodo th,
    .table-rel-periodo td {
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
  <?php include __DIR__ . '/../menu.php'; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-calendar-alt me-2"></i>Relatórios por Período
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulta de relatórios de vistorias realizadas por intervalo de datas
              </p>
            </div>
          </div>

          <!-- Card Formulário -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Período da Vistoria
            </div>
            <div class="card-body p-3 p-md-4">
              <p class="text-muted mb-3">
                Insira o período para visualizar os relatórios das vistorias realizadas.
              </p>

              <form id="formPeriodo" method="post" action="./gerarrelatorioperiodo.php" class="row g-3 align-items-end">
                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="inicio">
                    Data Inicial <span class="text-danger">*</span>
                  </label>
                  <input
                    type="date"
                    name="inicio"
                    id="inicio"
                    class="form-control mobile-touch-input"
                    required
                    value="<?= htmlspecialchars($inicio, ENT_QUOTES, 'UTF-8') ?>"
                    max="<?= htmlspecialchars($data, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="fim">
                    Data Final <span class="text-danger">*</span>
                  </label>
                  <input
                    type="date"
                    name="fim"
                    id="fim"
                    class="form-control mobile-touch-input"
                    required
                    value="<?= htmlspecialchars($fim, ENT_QUOTES, 'UTF-8') ?>"
                    max="<?= htmlspecialchars($data, ENT_QUOTES, 'UTF-8') ?>"
                  />
                </div>

                <div class="col-12 col-sm-6 col-md-auto">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-search"></i>
                    <span>Exibir relatórios</span>
                  </button>
                </div>

                <div class="col-12 col-sm-6 col-md-auto ms-md-auto">
                  <button
                    id="btnExcelPeriodo"
                    type="submit"
                    formaction="./control/gerarexcelperiodo.php"
                    class="btn btn-success mobile-touch-btn px-4"
                  >
                    <i class="fas fa-file-excel"></i>
                    <span>Gerar Relatório Excel</span>
                  </button>
                </div>

                <div class="col-12">
                  <p class="small text-danger mb-0">* Campos obrigatórios.</p>
                </div>
              </form>

              <div id="retornoExcelPeriodo" class="alert alert-info d-none mt-3 mb-0" role="alert"></div>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Relatórios do Período
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasPeriodo) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered table-hover table-rel-periodo align-middle mb-0 w-100">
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
                    <?php foreach ($linhasPeriodo as $item): ?>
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
  <script src="https://cdn.datatables.net/2.1.5/js/dataTables.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/moment.js/2.29.2/moment.min.js"></script>
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
  <script src="../src/js/scripts.js"></script>

  <script type="text/javascript">
    $(document).ready(function () {
      DataTable.datetime('DD/MM/YYYY HH:mm:ss');

      new DataTable('#tabela1', {
        order: [[1, 'asc']],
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
    });

    document.getElementById('formPeriodo').addEventListener('submit', async function (event) {
      if (!event.submitter || event.submitter.id !== 'btnExcelPeriodo') {
        return;
      }
      event.preventDefault();

      const botao = event.submitter;
      const retorno = document.getElementById('retornoExcelPeriodo');
      botao.disabled = true;
      retorno.classList.remove('d-none');
      retorno.textContent = 'Gerando Excel. Aguarde...';

      try {
        const resposta = await fetch(botao.getAttribute('formaction'), {
          method: 'POST',
          body: new FormData(this)
        });
        const tipo = resposta.headers.get('Content-Type') || '';
        if (!resposta.ok || !tipo.includes('application/vnd.ms-excel')) {
          const mensagem = (await resposta.text()).trim();
          throw new Error(
            mensagem && mensagem.length < 500 && !mensagem.includes('<')
              ? mensagem
              : 'Falha ao gerar o Excel (HTTP ' + resposta.status + ').'
          );
        }
        const arquivo = await resposta.blob();
        if (!arquivo.size) {
          throw new Error('A exportação retornou um arquivo vazio.');
        }

        const link = document.createElement('a');
        const url = URL.createObjectURL(arquivo);
        link.href = url;
        link.download = 'vistorias-' + this.elements.inicio.value + '-' + this.elements.fim.value + '.xls';
        document.body.appendChild(link);
        link.click();
        link.remove();
        setTimeout(function () {
          URL.revokeObjectURL(url);
        }, 1000);
        retorno.textContent = 'Excel gerado. Confira os downloads do navegador.';
      } catch (erro) {
        retorno.textContent = erro.message || 'Não foi possível gerar o Excel.';
      } finally {
        botao.disabled = false;
      }
    });
  </script>
</body>

</html>
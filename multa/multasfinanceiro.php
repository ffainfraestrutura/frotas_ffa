<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoMultasDp($valor)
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

function escapeSqlMultasDp($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        $params = (new ReflectionFunction('app_escape_string'))->getNumberOfParameters();
        if ($params >= 2 && $connRecurso !== null) {
            return app_escape_string($connRecurso, $str);
        }
        return app_escape_string($str);
    }
    return addslashes($str);
}

function executarQueryMultasDp($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaMultasDp($resultado, $modo = null)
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

function esc(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function formatarData(?string $valor): string
{
    if (empty($valor) || $valor === '0000-00-00' || $valor === '0000-00-00 00:00:00') {
        return '-';
    }

    $data = date_create($valor);
    return $data ? date_format($data, 'd/m/Y') : (string)$valor;
}

function calcularDiasVencimento(string $dataVencimento, DateTimeImmutable $hoje): array
{
    if (
        empty($dataVencimento) ||
        $dataVencimento === '0000-00-00' ||
        $dataVencimento === '0000-00-00 00:00:00'
    ) {
        return ['texto' => 'Indeterminado', 'classe' => ''];
    }

    $dtVenc = date_create($dataVencimento);
    if (!$dtVenc) {
        return ['texto' => 'Indeterminado', 'classe' => ''];
    }

    $dtVencImmutable = DateTimeImmutable::createFromMutable($dtVenc);
    $intervalo = $hoje->diff($dtVencImmutable);

    if ($hoje > $dtVencImmutable) {
        return [
            'texto'  => 'Venceu há ' . $intervalo->format('%a') . ' dia(s)',
            'classe' => 'situacao-vencido',
        ];
    }

    return [
        'texto'  => 'Vence em ' . $intervalo->format('%a') . ' dia(s)',
        'classe' => 'situacao-aberto',
    ];
}

function validarDataFiltro(string $data): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
        return false;
    }

    $dt = DateTime::createFromFormat('!Y-m-d', $data);
    return $dt && $dt->format('Y-m-d') === $data;
}

include_once __DIR__ . '/../conecta.php';
if (file_exists(__DIR__ . '/../func/log.php')) {
    include_once __DIR__ . '/../func/log.php';
}
header("Content-type: text/html; charset=utf-8");

$dbLink = $con ?? ($conn ?? ($conexao ?? null));

$perfil = $_SESSION['perfil'] ?? null;
$nome = normalizarTextoMultasDp($_SESSION['nome'] ?? '');
$usuario = normalizarTextoMultasDp($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$tipo = trim((string)($_SESSION['tipo'] ?? ''));

$dataInicial = trim((string)($_POST['data_inicial'] ?? $_GET['data_inicial'] ?? ''));
$dataFinal = trim((string)($_POST['data_final'] ?? $_GET['data_final'] ?? ''));
$incluirFinalizadas = trim((string)($_POST['incluir_finalizadas'] ?? $_GET['incluir_finalizadas'] ?? 'nao'));

$hoje = new DateTimeImmutable('now');
$linhasMultas = [];

$filtroDp = ($incluirFinalizadas === 'sim')
    ? '1=1'
    : "mt.tdp <> 'DP Finalizado'";

$filtroData = '';
if (
    $dataInicial !== '' &&
    $dataFinal !== '' &&
    validarDataFiltro($dataInicial) &&
    validarDataFiltro($dataFinal)
) {
    $dataInicioEsc = escapeSqlMultasDp($dbLink, $dataInicial . ' 00:00:00');
    $dataFinalEsc = escapeSqlMultasDp($dbLink, $dataFinal . ' 23:59:59');

    $filtroData = "
        AND YEAR(m.datahoracadastro) = YEAR(CURDATE())
        AND m.datahoracadastro BETWEEN '$dataInicioEsc' AND '$dataFinalEsc'
    ";
}

$sql = "
    SELECT
        mt.idtbmovidatramite,
        mt.idmovida,
        mt.placa,
        mt.autoinfra,
        mt.dtinfra,
        mt.dtvenc,
        mt.valor,
        mt.tdp,
        mt.gravidade,
        mt.recibo,
        m.datahoracadastro,
        f.nome,
        f.matricula,
        f.status AS status_condutor,
        (
            SELECT tlog.data_e_hora
            FROM tblog tlog
            WHERE tlog.placa = mt.placa
              AND tlog.tipo = 'multa'
              AND tlog.acao LIKE CONCAT('%', mt.autoinfra, '-Imprimir Recibo DP%')
            ORDER BY tlog.data_e_hora DESC
            LIMIT 1
        ) AS data_recibo
    FROM tbmovidatramite mt
    INNER JOIN tbmulta m ON m.idtbmulta = mt.idmulta
    INNER JOIN bdcorp.tbfuncionario f ON f.matricula = mt.matricula
    WHERE {$filtroDp}
      AND mt.placa <> ''
      AND mt.placa <> 'ABC1234'
      AND mt.placa <> 'ABC1245'
      AND mt.recibo <> ''
      AND f.status <> 'demitido'
      {$filtroData}
    ORDER BY m.datahoracadastro DESC
";

$resultado = executarQueryMultasDp($dbLink, $sql) or die(app_db_error());

while ($row = buscarLinhaMultasDp($resultado, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
    if (!is_array($row)) {
        continue;
    }

    $id = trim((string)($row['idtbmovidatramite'] ?? ''));
    $placa = trim(normalizarTextoMultasDp($row['placa'] ?? ''));
    $gravidade = trim(normalizarTextoMultasDp($row['gravidade'] ?? ''));
    $autoinfra = trim(normalizarTextoMultasDp($row['autoinfra'] ?? ''));

    $datainfra = trim((string)($row['dtinfra'] ?? ''));
    $dtvenc = trim((string)($row['dtvenc'] ?? ''));

    $valorNum = (float)str_replace(',', '.', (string)($row['valor'] ?? 0));
    $tdp = trim(normalizarTextoMultasDp($row['tdp'] ?? ''));

    $nomecond = trim(normalizarTextoMultasDp($row['nome'] ?? ''));
    $matcond = trim(normalizarTextoMultasDp($row['matricula'] ?? ''));
    $statusCondutor = trim(normalizarTextoMultasDp($row['status_condutor'] ?? ''));

    if ($tdp === 'Validar recibo') {
        $tdp = 'Validar Recibo';
    }

    $valorFormatado = 'R$ ' . number_format($valorNum, 2, ',', '.');
    $datainfraFormatada = formatarData($datainfra);
    $dtvencFormatada = formatarData($dtvenc);
    $situacaoVencimento = calcularDiasVencimento($dtvenc, $hoje);
    $dataRecibo = formatarData((string)($row['data_recibo'] ?? ''));

    $botaoTramite = '';
    if ($id !== '') {
        $classeBotao = ($tdp === 'Validar Recibo') ? 'btn-success' : 'btn-secondary';
        $botaoTramite = sprintf(
            '<form method="post" action="./validar_recibo.php" class="m-0">
                <input type="hidden" name="id" value="%s">
                <button type="submit" class="btn %s btn-sm mobile-touch-btn px-2 w-100">%s</button>
            </form>',
            esc($id),
            $classeBotao,
            esc($tdp)
        );
    }

    $linhasMultas[] = [
        'matricula'           => $matcond,
        'nome_condutor'       => $nomecond,
        'status_condutor'     => $statusCondutor,
        'placa'               => $placa,
        'gravidade'           => $gravidade,
        'auto_infracao'       => $autoinfra,
        'data_infracao'       => $datainfraFormatada,
        'data_vencimento'     => $dtvencFormatada,
        'situacao_vencimento' => $situacaoVencimento['texto'],
        'classe_vencimento'   => $situacaoVencimento['classe'],
        'data_recibo'         => $dataRecibo,
        'valor'               => $valorFormatado,
        'tramite'             => $botaoTramite,
    ];
}

if ((string)$perfil === '5') {
    $depart = 'Administrador';
} elseif ($tipo === '1') {
    $depart = 'Supervisor';
} elseif ($tipo === '4') {
    $depart = 'Frotas';
} elseif ($tipo === '6') {
    $depart = 'DP';
} elseif ($tipo === '7') {
    $depart = 'Financeiro';
} elseif ($tipo === '8') {
    $depart = 'Controladoria';
} else {
    $depart = '';
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Listar Multas Financeiro" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Listar Multas Financeiro | Portal FFA</title>

  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" />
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
      font-size: 0.88rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.4rem;
    }

    #tabelaMultas {
      font-size: 0.82rem;
      width: 100% !important;
    }

    #tabelaMultas thead th {
      color: #1e293b;
      font-size: 0.84rem;
      white-space: nowrap;
      vertical-align: middle;
    }

    #tabelaMultas tbody td {
      font-size: 0.82rem;
      vertical-align: middle;
      white-space: nowrap;
    }

    .situacao-vencido {
      color: #ffffff;
      background-color: #dc3545;
      display: inline-block;
      padding: 0.25rem 0.55rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.78rem;
    }

    .situacao-aberto {
      color: #ffffff;
      background-color: #0d6efd;
      display: inline-block;
      padding: 0.25rem 0.55rem;
      border-radius: 6px;
      font-weight: 600;
      font-size: 0.78rem;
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
                <i class="fas fa-file-invoice-dollar me-2"></i>Multas - Financeiro
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                <?= $depart !== '' ? 'Perfil: <strong>' . esc($depart) . '</strong> · ' : '' ?>
                Usuário: <strong><?= esc($nome !== '' ? $nome : $usuario) ?></strong>
              </p>
            </div>
            <div class="d-flex flex-column flex-sm-row gap-2">
              <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarExcel()">
                <i class="fas fa-file-excel"></i>
                <span>Exportar para Excel</span>
              </button>
              <a href="../dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Voltar</span>
              </a>
            </div>
          </div>

          <!-- Card Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-filter me-2 text-primary"></i>Filtros de Pesquisa
            </div>
            <div class="card-body p-3 p-md-4">
              <form method="post" action="">
                <div class="row g-3 align-items-end">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="data_inicial">Data Inicial</label>
                    <input class="form-control mobile-touch-input" type="date" name="data_inicial" id="data_inicial" value="<?= esc($dataInicial) ?>" />
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="data_final">Data Final</label>
                    <input class="form-control mobile-touch-input" type="date" name="data_final" id="data_final" value="<?= esc($dataFinal) ?>" />
                  </div>

                  <div class="col-12 col-md-4">
                    <div class="form-check d-flex align-items-center gap-2" style="min-height: 44px;">
                      <input class="form-check-input mt-0" type="checkbox" name="incluir_finalizadas" id="incluir_finalizadas" value="sim" <?= $incluirFinalizadas === 'sim' ? 'checked' : '' ?> style="width: 20px; height: 20px;" />
                      <label class="form-check-label fw-semibold" for="incluir_finalizadas">
                        Incluir multas finalizadas
                      </label>
                    </div>
                  </div>

                  <div class="col-12 d-flex flex-column flex-sm-row gap-2">
                    <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                      <i class="fas fa-search"></i>
                      <span>Filtrar</span>
                    </button>
                    <button class="btn btn-danger mobile-touch-btn px-4" type="button" onclick="limparFiltro()">
                      <i class="fas fa-eraser"></i>
                      <span>Limpar Filtro</span>
                    </button>
                  </div>
                </div>
              </form>

              <?php if ($dataInicial !== '' && $dataFinal !== ''):
                  $dataInicialFmt = DateTime::createFromFormat('Y-m-d', $dataInicial);
                  $dataFinalFmt = DateTime::createFromFormat('Y-m-d', $dataFinal);
                  $msgFinalizadas = ($incluirFinalizadas === 'sim') ? ' | Incluindo multas DP Finalizado' : '';
              ?>
                <div class="alert alert-info mt-3 mb-0 py-2 px-3 small" role="alert">
                  <strong>Filtro Aplicado:</strong> Período de <strong><?= $dataInicialFmt ? $dataInicialFmt->format('d/m/Y') : esc($dataInicial) ?></strong> a <strong><?= $dataFinalFmt ? $dataFinalFmt->format('d/m/Y') : esc($dataFinal) ?></strong><?= esc($msgFinalizadas) ?>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
              <span class="fw-semibold text-dark">
                <i class="fas fa-table me-2 text-primary"></i>Relatório de Multas
              </span>
              <span class="badge bg-primary rounded-pill px-3 py-2">
                <?= count($linhasMultas) ?> registro(s)
              </span>
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabelaMultas" class="table table-striped table-bordered table-hover align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th>Matrícula condutor</th>
                      <th>Nome condutor</th>
                      <th>Situação condutor</th>
                      <th>Placa</th>
                      <th>Gravidade</th>
                      <th>Nº do Auto</th>
                      <th>Data Infração</th>
                      <th>Data Vencimento</th>
                      <th>Situação</th>
                      <th>Recibo Enviado em</th>
                      <th>Valor</th>
                      <th>Trâmite</th>
                    </tr>
                  </thead>
                  <tbody></tbody>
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

  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    const dadosMultas = <?= json_encode(
        !empty($linhasMultas) ? $linhasMultas : [],
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ) ?>;

    function limparFiltro() {
      $('#data_inicial').val('');
      $('#data_final').val('');
      $('#incluir_finalizadas').prop('checked', false);
      window.location.href = window.location.pathname;
    }

    function escaped(str) {
      if (!str) return '';
      return String(str).replace(/[&<>]/g, function (m) {
        if (m === '&') return '&amp;';
        if (m === '<') return '&lt;';
        if (m === '>') return '&gt;';
        return m;
      });
    }

    function exportarExcel() {
      try {
        if (typeof XLSX === 'undefined') {
          alert('Biblioteca de exportação Excel indisponível no momento.');
          return;
        }

        if (!Array.isArray(dadosMultas) || dadosMultas.length === 0) {
          alert('Nenhum dado para exportar!');
          return;
        }

        const cabecalhos = [
          'Matrícula condutor',
          'Nome condutor',
          'Situação condutor',
          'Placa',
          'Gravidade',
          'Nº do Auto',
          'Data Infração',
          'Data Vencimento',
          'Situação',
          'Recibo Enviado em',
          'Valor'
        ];

        const dadosExportacao = dadosMultas.map(function (item) {
          return [
            item.matricula || '',
            item.nome_condutor || '',
            item.status_condutor || '',
            item.placa || '',
            item.gravidade || '',
            item.auto_infracao || '',
            item.data_infracao || '',
            item.data_vencimento || '',
            item.situacao_vencimento || '',
            item.data_recibo || '',
            item.valor || ''
          ];
        });

        const wsData = [cabecalhos, ...dadosExportacao];
        const ws = XLSX.utils.aoa_to_sheet(wsData);

        ws['!cols'] = cabecalhos.map(function () {
          return { wch: 20 };
        });

        const wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'Multas DP');

        const dataAtual = new Date();
        const nomeArquivo = `multas_dp_${dataAtual.getFullYear()}-${String(dataAtual.getMonth() + 1).padStart(2, '0')}-${String(dataAtual.getDate()).padStart(2, '0')}.xlsx`;

        const xlsxFile = XLSX.write(wb, { bookType: 'xlsx', type: 'array' });
        const blob = new Blob([xlsxFile], {
          type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        });
        const url = URL.createObjectURL(blob);

        const link = document.createElement('a');
        link.href = url;
        link.download = nomeArquivo;
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);

        setTimeout(function () {
          URL.revokeObjectURL(url);
        }, 1000);
      } catch (error) {
        console.error('Erro na exportação:', error);
        alert('Erro ao exportar: ' + error.message);
      }
    }

    $(document).ready(function () {
      if ($.fn && $.fn.DataTable) {
        $('#tabelaMultas').DataTable({
          data: dadosMultas,
          autoWidth: false,
          columns: [
            { data: 'matricula', defaultContent: '' },
            { data: 'nome_condutor', defaultContent: '' },
            { data: 'status_condutor', defaultContent: '' },
            { data: 'placa', defaultContent: '' },
            { data: 'gravidade', defaultContent: '' },
            { data: 'auto_infracao', defaultContent: '' },
            { data: 'data_infracao', defaultContent: '' },
            { data: 'data_vencimento', defaultContent: '' },
            {
              data: 'situacao_vencimento',
              defaultContent: '',
              render: function (data, type, row) {
                if (type !== 'display') return data;
                const classe = row.classe_vencimento || '';
                return `<span class="${escaped(classe)}">${escaped(data)}</span>`;
              }
            },
            { data: 'data_recibo', defaultContent: '' },
            { data: 'valor', defaultContent: '' },
            { data: 'tramite', defaultContent: '', orderable: false }
          ],
          order: [[7, 'asc']],
          language: {
            decimal: '',
            emptyTable: 'Nada para exibir',
            info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
            infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
            infoFiltered: '(filtrado do total de _MAX_ registros)',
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
          }
        });
      }
    });
  </script>
</body>

</html>
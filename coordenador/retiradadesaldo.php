<?php
date_default_timezone_set('America/Sao_Paulo');
include_once "./controleacesso.php";

$ultseg = date('Y-m-d', strtotime('-1 Monday'));

// Tentar carregar de ambos os caminhos possíveis
if (file_exists("../conecta05.php")) {
    include "../conecta05.php";
} elseif (file_exists("../../conecta05.php")) {
    include "../../conecta05.php";
} else {
    die("ERRO: Arquivo conecta05.php não encontrado");
}

// Verificar conexão
if (!isset($conexao05) || !$conexao05) {
    die("ERRO CRÍTICO: Conexão com banco de dados não foi estabelecida.");
}

if (!app_db_ping($conexao05)) {
    die("ERRO CRÍTICO: Conexão com banco de dados perdida. Erro: " . app_db_error());
}

include_once "../func/log.php";
include_once "../func/consultacartao.php";

header("Content-type: text/html; charset=utf-8");

function normalizarTextoRetiradaSaldo($valor)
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

function parseDecimalRetirada($valor)
{
    if ($valor === null || $valor === '') {
        return 0.0;
    }
    if (is_float($valor) || is_int($valor)) {
        return (float)$valor;
    }
    $str = trim((string)$valor);
    $str = str_replace(['R$', ' '], '', $str);
    if (strpos($str, ',') !== false && strpos($str, '.') !== false) {
        $str = str_replace('.', '', $str);
    }
    $str = str_replace(',', '.', $str);
    return is_numeric($str) ? (float)$str : 0.0;
}

$matriculaSessao = isset($matricula) ? (string)$matricula : ($_SESSION['matricula'] ?? '');
$matriculaEsc = function_exists('app_escape_string')
    ? app_escape_string($conexao05, $matriculaSessao)
    : addslashes($matriculaSessao);

$sqlSaldoCoord = "SELECT saldo FROM bdcorp.tbcoord WHERE matricula = '$matriculaEsc' LIMIT 1";
$resSaldoCoord = app_query($conexao05, $sqlSaldoCoord) or die(app_db_error($conexao05));
$rowSaldoCoord = app_fetch_array($resSaldoCoord);

$saldosupNum = is_array($rowSaldoCoord)
    ? parseDecimalRetirada($rowSaldoCoord['saldo'] ?? ($rowSaldoCoord[0] ?? 0))
    : 0.0;
$saldosup = number_format($saldosupNum, 2, '.', '');
$saldosupFmt = number_format($saldosupNum, 2, ',', '.');

$sql = "SELECT
            a.matricula,
            b.nome,
            tf.codempresa,
            b.status,
            c.idtbcoordenador,
            ts.totalextra,
            ts.idtbsaldo,
            ts.saldo,
            ts.orcsemanal,
            v.placa
        FROM bdcorp.tbusuario a
        JOIN bdcorp.tbfuncionario tf ON tf.matricula = a.matricula
        JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
        JOIN bdcorp.tbsupervisor s ON s.idtbsupervisor = a.idtbsupervisor
        JOIN bdcorp.tbcoord c ON s.idtbcoordenador = c.idtbcoordenador
        JOIN (
            SELECT t1.*
            FROM bdfrota.tbsaldo t1
            INNER JOIN (
                SELECT matricula, MAX(idtbsaldo) AS max_id
                FROM bdfrota.tbsaldo
                GROUP BY matricula
            ) t2 ON t1.matricula = t2.matricula AND t1.idtbsaldo = t2.max_id
        ) ts ON a.matricula = ts.matricula
        JOIN bdfrota.tbveiculo v ON v.matcond = a.matricula
        WHERE c.matricula = '$matriculaEsc'
          AND a.perfil = 0
          AND b.status <> 'Demitido'";

$resultado = app_query($conexao05, $sql) or die(app_db_error($conexao05));
$linhasRetirada = [];
$numeroCartao = '';

while ($row = app_fetch_array($resultado)) {
    if (!is_array($row)) {
        continue;
    }

    $matriculatec = trim(normalizarTextoRetiradaSaldo($row['matricula'] ?? ($row[0] ?? '')));
    $nometec = trim(normalizarTextoRetiradaSaldo($row['nome'] ?? ($row[1] ?? '')));
    $codemptec = trim(normalizarTextoRetiradaSaldo($row['codempresa'] ?? ($row[2] ?? '')));
    $statustec = trim(normalizarTextoRetiradaSaldo($row['status'] ?? ($row[3] ?? '')));
    $idtbcoordenador = trim(normalizarTextoRetiradaSaldo($row['idtbcoordenador'] ?? ($row[4] ?? '')));
    $totalextra = trim(normalizarTextoRetiradaSaldo($row['totalextra'] ?? ($row[5] ?? '0')));
    $idtbsaldo = trim(normalizarTextoRetiradaSaldo($row['idtbsaldo'] ?? ($row[6] ?? '')));
    $orcsemanalNum = parseDecimalRetirada($row['orcsemanal'] ?? ($row[8] ?? 0));
    $orcsemanalFmt = number_format($orcsemanalNum, 2, ',', '.');
    $placa = strtoupper(trim(normalizarTextoRetiradaSaldo($row['placa'] ?? ($row[9] ?? ''))));

    if ($placa !== '') {
        $saldocartaov = consultacartao($codemptec, $placa);
        $saldocartaovStr = trim(normalizarTextoRetiradaSaldo((string)$saldocartaov));

        if ($saldocartaovStr === 'Sem cartão vinculado' || $saldocartaovStr === '') {
            $d = 'disabled';
            $saldocartao = '0';
            $saldocartaovFmt = $saldocartaovStr !== '' ? $saldocartaovStr : 'Sem cartão vinculado';
        } else {
            $d = '';
            $valCartaoNum = parseDecimalRetirada($saldocartaovStr);
            $saldocartao = number_format($valCartaoNum, 2, '.', '');
            $saldocartaovFmt = strpos($saldocartaovStr, 'R$') === 0
                ? $saldocartaovStr
                : 'R$ ' . number_format($valCartaoNum, 2, ',', '.');
        }

        $linhasRetirada[] = [
            'matriculatec'    => $matriculatec,
            'nometec'         => $nometec,
            'codemptec'       => $codemptec,
            'statustec'       => $statustec,
            'idtbcoordenador' => $idtbcoordenador,
            'totalextra'      => $totalextra,
            'idtbsaldo'       => $idtbsaldo,
            'orcsemanal'      => $orcsemanalFmt,
            'placa'           => $placa,
            'saldocartaov'    => $saldocartaovFmt,
            'saldocartao'     => $saldocartao,
            'numeroCartao'    => $numeroCartao,
            'disabled'        => $d,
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
  <meta name="description" content="FFA Infraestrutura - Retirada de saldo" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Retirada de Saldo | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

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
      gap: 0.4rem;
    }

    #tabela1 {
      font-size: 0.86rem;
      width: 100% !important;
    }

    #tabela1 th,
    #tabela1 td {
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
                <i class="fa-solid fa-wallet me-2"></i>Retirada de Saldo
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Gerencie a retirada de saldo de combustível por técnico
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill fs-6 shadow-sm">
                <i class="fa-solid fa-coins text-success me-1"></i>
                Saldo Retirado: <strong>R$ <?= htmlspecialchars($saldosupFmt, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-table me-2 text-primary"></i>Retirada de Saldo
            </div>
            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabela1" class="table table-striped table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Orç. Semanal</th>
                      <th class="text-nowrap">Saldo Atual</th>
                      <th class="text-nowrap">Retirar (R$)</th>
                    </tr>
                  </thead>
                  <tbody>
                    <?php foreach ($linhasRetirada as $item): ?>
                      <?php
                      $matSafe = htmlspecialchars($item['matriculatec'], ENT_QUOTES, 'UTF-8');
                      $nomeSafe = htmlspecialchars($item['nometec'], ENT_QUOTES, 'UTF-8');
                      $placaSafe = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                      $orcSemSafe = htmlspecialchars($item['orcsemanal'], ENT_QUOTES, 'UTF-8');
                      $sldAtualDispSafe = htmlspecialchars($item['saldocartaov'], ENT_QUOTES, 'UTF-8');
                      $sldAtualValSafe = htmlspecialchars($item['saldocartao'], ENT_QUOTES, 'UTF-8');
                      $saldoSupValSafe = htmlspecialchars($saldosup, ENT_QUOTES, 'UTF-8');
                      $idSaldoSafe = htmlspecialchars($item['idtbsaldo'], ENT_QUOTES, 'UTF-8');
                      $codEmpSafe = htmlspecialchars($item['codemptec'], ENT_QUOTES, 'UTF-8');
                      $idCoordSafe = htmlspecialchars($item['idtbcoordenador'], ENT_QUOTES, 'UTF-8');
                      $numCartaoSafe = htmlspecialchars($item['numeroCartao'], ENT_QUOTES, 'UTF-8');
                      $matCoordSafe = htmlspecialchars($matriculaSessao, ENT_QUOTES, 'UTF-8');
                      $disAttr = $item['disabled'];
                      ?>
                      <tr>
                        <td class="text-nowrap"><?= $matSafe ?></td>
                        <td class="text-nowrap"><?= $nomeSafe ?></td>
                        <td class="text-nowrap"><?= $placaSafe ?></td>
                        <td class="text-nowrap">R$ <?= $orcSemSafe ?></td>
                        <td class="text-nowrap"><?= $sldAtualDispSafe ?></td>
                        <td style="min-width: 220px;">
                          <form action="./control/retiradadesaldo.php" method="post" class="m-0">
                            <input type="hidden" name="matriculatec" value="<?= $matSafe ?>" />
                            <input type="hidden" name="saldoatual" value="<?= $sldAtualValSafe ?>" />
                            <input type="hidden" name="saldosup" value="<?= $saldoSupValSafe ?>" />
                            <input type="hidden" name="idtbsaldo" value="<?= $idSaldoSafe ?>" />
                            <input type="hidden" name="codemptec" value="<?= $codEmpSafe ?>" />
                            <input type="hidden" name="placa" value="<?= $placaSafe ?>" />
                            <input type="hidden" name="idtbcoordenador" value="<?= $idCoordSafe ?>" />
                            <input type="hidden" name="numeroCartao" value="<?= $numCartaoSafe ?>" />
                            <input type="hidden" name="matriculacoord" value="<?= $matCoordSafe ?>" />

                            <div class="mb-1 small">
                              <span class="fw-semibold">Tipo de Ação:</span>
                              <div class="form-check form-check-inline ms-1 mb-0">
                                <input class="form-check-input" type="radio" name="tipoacao" id="remov_<?= $matSafe ?>" value="0" checked <?= $disAttr ?> />
                                <label class="form-check-label" for="remov_<?= $matSafe ?>">Remover Saldo</label>
                              </div>
                            </div>

                            <div class="d-flex align-items-center gap-2">
                              <input type="text"
                                class="form-control mobile-touch-input numerico"
                                placeholder="0,00"
                                aria-label="Valor a retirar"
                                name="valor"
                                <?= $disAttr ?>
                                required />
                              <button type="submit"
                                class="btn btn-outline-success mobile-touch-btn px-3"
                                <?= $disAttr ?>
                                title="Confirmar retirada">
                                <span class="material-symbols-outlined">done</span>
                              </button>
                            </div>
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
    </main>

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-3 px-md-4">
        <div class="page-wrapper d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

  <script>
    function formatarMoeda(input) {
      if (!input) return;
      let v = String(input.value || '').replace(/\D/g, '');
      if (v === '') {
        input.value = '';
        return;
      }
      v = (Number(v) / 100).toFixed(2);
      v = v.replace('.', ',');
      v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
      input.value = v;
    }

    document.addEventListener('input', function (e) {
      if (e.target && e.target.classList && e.target.classList.contains('numerico')) {
        formatarMoeda(e.target);
      }
    });

    $(document).ready(function () {
      if ($.fn.DataTable) {
        $('#tabela1').DataTable({
          scrollX: true,
          order: [[1, 'asc']],
          language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json',
            emptyTable: 'Sem dados'
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>
</body>

</html>
<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $perfil === '') {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ((string)$perfil !== '1') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoVisaoForca($valor)
{
 return $valor;
}

function consultarSaldoValecardVisao($placa)
{
    $saldocartao = '0';
    $curl = curl_init();
    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://kissapi.valecard.com.br/core/services/frotaCliente/buscarBasedeCartoes',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Basic NTI0MDczQHdlYlNlcnZpY2U6MDY5NDc=',
        ],
        CURLOPT_HEADER         => 0,
        CURLOPT_POSTFIELDS     => json_encode([
            'contratoCliente' => '524073',
            'numeroCartao'    => null,
            'placa'           => (string)$placa,
        ]),
    ]);

    $raw = curl_exec($curl);
    curl_close($curl);

    if (!is_string($raw) || $raw === '') {
        return $saldocartao;
    }

    $result = json_decode($raw);
    if (!is_iterable($result)) {
        return $saldocartao;
    }

    foreach ($result as $itens) {
        if (!is_object($itens)) {
            continue;
        }
        $statusCartao = $itens->statusCartao ?? '';
        if ((string)$statusCartao === 'A' && isset($itens->saldo)) {
            $saldocartao = str_replace('.', ',', (string)$itens->saldo);
            break;
        }
    }

    return $saldocartao;
}

function consultarSaldoTicketLogVisao($placa)
{
    $saldocartao = '0';
    $curl = curl_init();
    $body = json_encode([
        'codigoCliente'                    => 183062,
        'codigoProduto'                    => 4,
        'numeroCartao'                     => null,
        'especieCartao'                    => null,
        'numeroMatricula'                  => null,
        'nomeCompleto'                     => null,
        'placaVeiculo'                     => (string)$placa,
        'numeroFrota'                      => null,
        'codigoTipoFrota'                  => null,
        'codigoFamiliaVeiculo'             => null,
        'codigoVeiculoModelo'              => null,
        'codigoCidade'                     => null,
        'codigoClienteTCVeiculoResponsavel'=> null,
        'nomeResponsavel'                  => null,
        'codigoGrupo'                      => 4,
        'codigoTipoCombustivel'            => null,
        'informacoesAdicionais'            => [
            [
                'labelIA'     => null,
                'codigoIA'    => null,
                'descricaoIA' => null,
            ],
        ],
        'situacaoCartao'                   => 'T',
        'ordem'                            => 'C',
        'quebra'                           => null,
        'tipoMotorista'                    => null,
        'ativacao'                         => null,
        'tipoCartao'                       => null,
        'controlaHodometro'                => null,
        'controlaHorimetro'                => null,
        'situacaoVeiculo'                  => null,
        'trackOnLine'                      => null,
    ]);

    curl_setopt_array($curl, [
        CURLOPT_URL            => 'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/relatorioExtratoSimplificado/search',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_TIMEOUT        => 12,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'Accept-Charset: utf-8',
            'Accept-Encoding: gzip',
            'Authorization: Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA=',
        ],
        CURLOPT_HEADER         => 0,
        CURLOPT_POSTFIELDS     => $body,
    ]);

    $raw = curl_exec($curl);
    curl_close($curl);

    if (!is_string($raw) || $raw === '') {
        return $saldocartao;
    }

    $result = json_decode($raw);
    if (!is_object($result) || !isset($result->itens) || !is_iterable($result->itens)) {
        return $saldocartao;
    }

    foreach ($result->itens as $itens) {
        if (!is_object($itens)) {
            continue;
        }
        $situacao = $itens->situacao ?? '';
        if ((string)$situacao === 'A' && isset($itens->saldo)) {
            $saldocartao = str_replace('.', ',', (string)$itens->saldo);
            break;
        }
    }

    return $saldocartao;
}

$matSupEsc = addslashes((string)$matricula);

$sqlEmp = "SELECT codempresa FROM bdcorp.tbfuncionario WHERE matricula = '$matSupEsc' LIMIT 1";
$resEmp = app_query($sqlEmp) or die(app_db_error());
$rowEmp = app_fetch_array($resEmp);
$codempresa = is_array($rowEmp) ? ($rowEmp['codempresa'] ?? ($rowEmp[0] ?? '')) : '';

$sqlSup = "SELECT idtbsupervisor, valor FROM bdcorp.tbsupervisor WHERE matricula = '$matSupEsc' LIMIT 1";
$resSup = app_query($sqlSup) or die(app_db_error());
$rowSup = app_fetch_array($resSup);

$idtbsupervisor = is_array($rowSup) ? ($rowSup['idtbsupervisor'] ?? ($rowSup[0] ?? '')) : '';
$saldosupRaw = is_array($rowSup) ? ($rowSup['valor'] ?? ($rowSup[1] ?? '0,00')) : '0,00';
$saldosup = normalizarTextoVisaoForca($saldosupRaw);
if ($saldosup === '') {
    $saldosup = '0,00';
}

$linhasForca = [];

if ($idtbsupervisor !== '' && $idtbsupervisor !== null) {
    $supEsc = addslashes((string)$idtbsupervisor);

    $sqlTec = "SELECT DISTINCT
                   a.matricula,
                   b.nome,
                   b.codempresa
               FROM
                   bdcorp.tbusuario a
               JOIN
                   bdcorp.tbfuncionario b ON a.matricula = b.matricula
               LEFT JOIN
                   bdfrota.tbcondutor c ON a.matricula = c.matricula
               WHERE
                   a.idtbsupervisor = '$supEsc'
                   AND a.perfil = 0
                   AND LOWER(b.status) <> 'demitido'
               ORDER BY
                   b.nome";

    $resTec = app_query($sqlTec) or die(app_db_error());

    while ($row = app_fetch_array($resTec)) {
        if (!is_array($row)) {
            continue;
        }

        $matriculatec = trim(normalizarTextoVisaoForca($row['matricula'] ?? ($row[0] ?? '')));
        $nometec = trim(normalizarTextoVisaoForca($row['nome'] ?? ($row[1] ?? '')));
        $codemptec = trim(normalizarTextoVisaoForca($row['codempresa'] ?? ($row[2] ?? '')));

        if ($matriculatec === '') {
            continue;
        }

        $matTecEsc = addslashes($matriculatec);

        $sqlSaldo = "SELECT totalextra, idtbsaldo
                     FROM bdfrota.tbsaldo
                     WHERE matricula = '$matTecEsc'
                     ORDER BY data DESC
                     LIMIT 1";
        $resSaldo = app_query($sqlSaldo) or die(app_db_error());
        $rowSaldo = app_fetch_array($resSaldo);
        $totalextra = is_array($rowSaldo) ? normalizarTextoVisaoForca($rowSaldo['totalextra'] ?? ($rowSaldo[0] ?? '0,00')) : '0,00';

        $sqlVeic = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matTecEsc' LIMIT 1";
        $resVeic = app_query($sqlVeic) or die(app_db_error());
        $rowVeic = app_fetch_array($resVeic);
        $numVeic = app_num_rows($resVeic);

        $placa = is_array($rowVeic) ? strtoupper(trim(normalizarTextoVisaoForca($rowVeic['placa'] ?? ($rowVeic[0] ?? '')))) : '';
        $saldocartao = '0';

        if ($numVeic >= 1 && $placa !== '') {
            if (false && (string)$codemptec === '2') { // Temporário: sempre TicketLog.
                $saldocartao = consultarSaldoValecardVisao($placa);
            } else {
                $saldocartao = consultarSaldoTicketLogVisao($placa);
            }
        } else {
            $placa = 'Sem placa';
            $saldocartao = '0';
        }

        $linhasForca[] = [
            'matricula'  => $matriculatec,
            'nome'       => $nometec,
            'placa'      => $placa,
            'saldo'      => normalizarTextoVisaoForca($saldocartao),
            'totalextra' => $totalextra !== '' ? $totalextra : '0,00',
        ];
    }
}

if (isset($conexao)) {
    app_db_close($conexao);
}

$nomeSupSafe = htmlspecialchars(normalizarTextoVisaoForca($nome), ENT_QUOTES, 'UTF-8');
$saldosupSafe = htmlspecialchars($saldosup, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Visão Força" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Visão Força | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="src/vendor/jquery/jquery-3.2.1.min.js"></script>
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
      max-width: 1350px;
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

    #tabelaForca {
      font-size: 0.88rem;
      width: 100% !important;
    }

    #tabelaForca th,
    #tabelaForca td {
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
  <!-- nav -->
  <?php include "menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-users-cog me-2"></i>Visão Força
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Supervisor: <strong><?= $nomeSupSafe ?></strong>
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm fs-6">
                <i class="fas fa-coins text-success me-1"></i>
                Saldo Supervisor: <strong>R$ <?= $saldosupSafe ?></strong>
              </span>
            </div>
          </div>

          <!-- Card da Tabela -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-table me-2 text-primary"></i>Saldos e Orçamentos da Equipe
            </div>

            <div class="card-body p-3 p-md-4">
              <div class="table-responsive">
                <table id="tabelaForca" class="table table-striped table-bordered align-middle mb-0">
                  <thead class="table-light">
                    <tr>
                      <th class="text-nowrap">Matrícula</th>
                      <th class="text-nowrap">Nome</th>
                      <th class="text-nowrap">Placa</th>
                      <th class="text-nowrap">Saldo</th>
                      <th class="text-nowrap">Total Orçamento</th>
                    </tr>
                  </thead>

                  <tbody>
                    <?php foreach ($linhasForca as $item): ?>
                      <tr>
                        <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap">R$ <?= htmlspecialchars($item['saldo'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="text-nowrap"><?= htmlspecialchars($item['totalextra'], ENT_QUOTES, 'UTF-8') ?></td>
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
    $(document).ready(function () {
      if ($.fn.DataTable) {
        $('#tabelaForca').DataTable({
          order: [[1, 'asc']],
          scrollX: true,
          language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json'
          }
        });
      }
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>
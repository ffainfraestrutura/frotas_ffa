<?php
session_start();
$perfil = $_SESSION['perfil'];
require_once __DIR__ . '/../conecta.php';

if (!isset($_SESSION['usuario']) || $_SESSION['usuario'] === null || $_SESSION['usuario'] === '') {
  echo '<script>alert("Você deve logar para ter acesso."); window.location = "./index.php";</script>';
  exit;
}

if (!isset($conn) || !($conn instanceof PDO)) {
  die('Conexão com o banco de dados não é PDO. Verifique o arquivo conecta.php.');
}

$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

try {
  $conn->exec("SET NAMES utf8mb4");
} catch (PDOException $e) {
  error_log('Validar recibo - charset: ' . $e->getMessage());
}

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT) ?: 0;
$usuariof = (string) ($_SESSION['usuario'] ?? '');
$tipoUsuario = (string) ($_SESSION['tipo'] ?? '');

$dadosMulta = [];
$statusCondutor = '';
$recibo = '';

function esc(?string $valor): string
{
  return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function formatarDataHora(?string $valor): string
{
  if (empty($valor) || $valor === '0000-00-00' || $valor === '0000-00-00 00:00:00') {
    return '-';
  }

  $data = date_create($valor);
  return $data ? $data->format('d/m/Y H:i:s') : (string) $valor;
}

function formatarData(?string $valor): string
{
  if (empty($valor) || $valor === '0000-00-00' || $valor === '0000-00-00 00:00:00') {
    return '-';
  }

  $data = date_create($valor);
  return $data ? $data->format('d/m/Y') : (string) $valor;
}

function limparNomeArquivo(string $nomeArquivo): string
{
  $nomeArquivo = trim($nomeArquivo);
  $nomeArquivo = str_replace('-%20', '-', $nomeArquivo);
  return str_replace('- ', '-', $nomeArquivo);
}

if ($id > 0) {
  try {
    // Dados do recibo e da multa são obtidos da mesma tabela.
    $sqlMulta = "
            SELECT
                dtcons,
                placa,
                gravidade,
                idmovida,
                dtinfra,
                dtvenc,
                valor,
                tramite,
                autoinfra,
                nome,
                matricula,
                recibo
            FROM bdfrota.tbmovidatramite
            WHERE idtbmovidatramite = :id
            LIMIT 1
        ";

    $stmtMulta = $conn->prepare($sqlMulta);
    $stmtMulta->execute([':id' => $id]);
    $rowMulta = $stmtMulta->fetch();

    if ($rowMulta) {
      $reciboPath = (string) ($rowMulta['recibo'] ?? '');

      if ($reciboPath !== '') {
        $caminhoRecibo = parse_url($reciboPath, PHP_URL_PATH);
        $nomeRecibo = basename(str_replace('\\', '/', rawurldecode((string)$caminhoRecibo)));
        $recibo = $nomeRecibo !== '' ? '/docs/multas/' . rawurlencode($nomeRecibo) : '';
      }

      $dadosMulta = [
        'dtcons' => formatarDataHora((string) ($rowMulta['dtcons'] ?? '')),
        'placa' => (string) ($rowMulta['placa'] ?? ''),
        'gravidade' => (string) ($rowMulta['gravidade'] ?? ''),
        'idmovida' => (string) ($rowMulta['idmovida'] ?? ''),
        'dtinfra' => formatarDataHora((string) ($rowMulta['dtinfra'] ?? '')),
        'dtvenc' => formatarData((string) ($rowMulta['dtvenc'] ?? '')),
        'valor' => (string) ($rowMulta['valor'] ?? '0'),
        'tramite' => (string) ($rowMulta['tramite'] ?? ''),
        'autoinfra' => (string) ($rowMulta['autoinfra'] ?? ''),
        'nome' => (string) ($rowMulta['nome'] ?? ''),
        'matricula' => (string) ($rowMulta['matricula'] ?? '')
      ];

      if ($dadosMulta['matricula'] !== '') {
        $sqlStatus = "
                    SELECT status
                    FROM bdcorp.tbfuncionario
                    WHERE matricula = :matricula
                    LIMIT 1
                ";
        $stmtStatus = $conn->prepare($sqlStatus);
        $stmtStatus->execute([':matricula' => $dadosMulta['matricula']]);
        $rowStatus = $stmtStatus->fetch();
        $statusCondutor = (string) ($rowStatus['status'] ?? '');
      }
    }
  } catch (PDOException $e) {
    error_log('Validar recibo - consulta: ' . $e->getMessage());
    http_response_code(500);
    echo '<div style="padding:12px;color:#842029;background:#f8d7da;">Não foi possível carregar os dados da multa. Verifique o log do servidor.</div>';
  }
}

$valorBruto = str_replace(',', '.', (string) ($dadosMulta['valor'] ?? '0'));
$valorFormatado = 'R$ ' . number_format((float) $valorBruto, 2, ',', '.');

// Determinar o botão de voltar conforme o perfil.
$botaoVoltar = '';
if ($tipoUsuario === '4') {
  $botaoVoltar = '<a href="/multas/multasfrota.php" class="btn btn-secondary">Voltar para página inicial</a>';
} elseif ($tipoUsuario === '6') {
  $botaoVoltar = '<a href="/multas/multasdp.php" class="btn btn-secondary">Voltar para página inicial</a>';
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Validar Recibo</title>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.datatables.net/2.2.2/css/dataTables.bootstrap5.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
    rel="stylesheet" />
  <link href="../src/css/styles.css" rel="stylesheet">

  <style>
    body {
      background: #f8f9fc;
      color: #000000;
      font-size: 12px;
    }

    .page-wrapper {
      max-width: 100%;
      overflow-x: auto;
      padding: 20px;
    }

    .page-title {
      font-size: 24px;
      font-weight: 600;
      margin: 0 0 5px;
    }

    .card-shadow {
      box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.075);
      border-radius: 0.5rem;
      background: white;
      padding: 20px;
      margin-bottom: 20px;
    }

    .btn-primary {
      background-color: #0d6efd;
      border-color: #0d6efd;
    }

    .btn-primary:hover {
      background-color: #0b5ed7;
      border-color: #0a58ca;
    }

    .form-check-input:checked {
      background-color: #0d6efd;
      border-color: #0d6efd;
    }

    .table-container {
      overflow-x: auto;
    }

    #tabelaMultas {
      width: 100%;
    }

    #tabelaMultas thead th {
      color: #000000;
      font-size: 12px;
      vertical-align: bottom;
      white-space: nowrap;
      padding: 8px 6px;
    }

    #tabelaMultas tbody td {
      font-size: 11px;
      padding: 8px 6px;
      vertical-align: middle;
    }
  </style>
</head>

<body class="sb-nav-fixed">
  <?php
  $menuPath = __DIR__ . '/../menu.php';
  if (is_file($menuPath)) {
    include $menuPath;
  }
  ?>

  <div id="layoutSidenav_content">
    <main class="page-wrapper py-3">
      <h1 class="page-title text-center mb-4">Validar Recibo</h1>

      <!-- Cards de ação -->
      <div class="row justify-content-center g-4 mb-5">
        <!-- Card Visualizar Recibo -->
        <div class="col-md-5">
          <div class="card-shadow h-100 text-center">
            <?php if (!empty($recibo) && $id != 7977): ?>
              <p class="mb-3">Para visualizar o recibo referente a esta multa, clique no botão abaixo.</p>
              <a class="btn btn-primary" href="<?= htmlspecialchars($recibo, ENT_QUOTES, 'UTF-8') ?>" target="_blank">
                Abrir o Recibo
              </a>
              <a class="btn btn-primary" href="multasdp.php" target="_blank">
                Voltar
              </a>
            <?php elseif (!empty($recibo)): ?>
              <p class="mb-3">Para visualizar o recibo referente a esta multa, clique no botão abaixo.</p>
              <a class="btn btn-primary" href="<?= htmlspecialchars($recibo, ENT_QUOTES, 'UTF-8') ?>" target="_blank">
                Abrir o Recibo
              </a>
              <a class="btn btn-primary" href="multasdp.php" target="_blank">
                Voltar
              </a>
            <?php else: ?>
              <p class="mb-3">Para visualizar o recibo referente a esta multa, clique no botão abaixo.</p>
              <form action="./pdf/fpdf/reciboffaass.php" method="post" target="_blank">
                <input type="hidden" name="id" value="<?= $id ?>">
                <button type="submit" class="btn btn-primary">Abrir o Recibo</button>
              </form>
              <a class="btn btn-primary" href="multasdp.php" target="_blank">
                Voltar
              </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Card Validar Recibo -->
        <div class="col-md-5">
          <div class="card-shadow h-100 text-center">
            <p> O desconto será feito?</p>
            <form name="tramiteDF" method="post" action="./control/finalizar_multa.php">
              <input type="hidden" name="id" value="<?= (int) $id ?>">
              <input type="hidden" name="mat_autor" value="<?= esc($usuariof) ?>">

              <div class="d-flex text-center justify-content-around mb-2">
                <div class="form-check">
                  <input class="form-check-input" type="radio" id="sim" name="dif1" value="sim">
                  <label class="form-check-label" for="sim">Sim</label>
                </div>

                <div class="form-check">
                  <input class="form-check-input" type="radio" id="nao" name="dif1" value="nao" checked>
                  <label class="form-check-label" for="nao">Não</label>
                </div>
              </div>

              <input class="btn btn-primary" type="submit" value="Enviar">
            </form>
          </div>
        </div>
      </div>

      <!-- Tabela de dados da multa -->
      <div class="card-shadow">
        <div class="table-container">
          <table id="tabelaMultas" class="table table-striped">
            <thead>
              <tr>
                <th>Nome</th>
                <th>Matrícula</th>
                <th>Status do funcionário</th>
                <th>Data da Consulta</th>
                <th>Placa do Veículo</th>
                <th>Gravidade</th>
                <th>Nº do Auto</th>
                <th>Data da Infração</th>
                <th>Vencimento</th>
                <th>Valor</th>
              </tr>
            </thead>
            <tbody>
              <?php if (!empty($dadosMulta['nome'])): ?>
                <tr>
                  <td><?= esc($dadosMulta['nome']) ?></td>
                  <td><?= esc($dadosMulta['matricula']) ?></td>
                  <td><?= esc($statusCondutor) ?></td>
                  <td><?= esc($dadosMulta['dtcons']) ?></td>
                  <td><?= esc($dadosMulta['placa']) ?></td>
                  <td><?= esc($dadosMulta['gravidade']) ?></td>
                  <td><?= esc($dadosMulta['autoinfra']) ?></td>
                  <td><?= esc($dadosMulta['dtinfra']) ?></td>
                  <td><?= esc($dadosMulta['dtvenc']) ?></td>
                  <td><?= esc($valorFormatado) ?></td>
                </tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Botão Voltar -->
      <div class="text-center mt-4">
        <?= $botaoVoltar ?>
      </div>
    </main>

    <footer class="py-4 bg-light mt-auto">
      <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
        </div>
      </div>
    </footer>
  </div>

  <!-- ============================
         SCRIPTS (ORDEM IMPORTA)
         ============================ -->
  <!-- 1) Bootstrap -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

  <!-- 2) jQuery -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

  <!-- 3) DataTables (necessário para construir a tabela) -->
  <script src="https://cdn.datatables.net/2.2.2/js/dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/2.2.2/js/dataTables.bootstrap5.min.js"></script>

  <!-- 4) Plugins de máscara -->
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>

  <!-- 5) Select2 (JS + i18n) -->
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>

  <!-- 6) Scripts do template -->
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      $('#tabelaMultas').DataTable({
        paging: false,
        ordering: false,
        info: false,
        searching: false,
        language: {
          emptyTable: "Nenhum dado encontrado"
        }
      });
    });
  </script>
</body>

</html>
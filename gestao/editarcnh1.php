<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$tipo = $_SESSION['tipo'] ?? '';

$matriculasBloqueadas = [
    '160030', '410109', '500422', '501285',
    '410039', '501640', '500459', '411425', '003931'
];

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
} elseif (in_array((string)$matricula1, $matriculasBloqueadas, true)) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include "../conecta2.php";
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

function formatarDataDateInput($valorData): string
{
    $str = trim((string)($valorData ?? ''));
    if ($str === '' || $str === '0000-00-00' || $str === '0000-00-00 00:00:00' || strpos($str, '0000-00-00') === 0) {
        return '';
    }

    $partes = explode(' ', $str);
    $dataYmd = trim((string)($partes[0] ?? ''));
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataYmd)) {
        return $dataYmd;
    }

    return '';
}

$matricula = trim((string)($_POST['matricula'] ?? ''));

$id = '';
$numcnh = '';
$validade1 = '';
$uf = '';
$categoria = '';
$pontos = '';
$consulta1 = '';
$suspensa = '0';
$doc1 = '';
$doc2 = '';
$nomecond = '';

if ($matricula !== '') {
    $matEsc = addslashes($matricula);
    $sql = "SELECT * FROM bdfrota.tbcnh WHERE matricula = '$matEsc'";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

    while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
        if (!is_array($row)) {
            continue;
        }

        $id = trim((string)($row['idtbcnh'] ?? ''));
        $matricula = trim((string)($row['matricula'] ?? $matricula));
        $numcnh = normalizarTexto($row['numcnh'] ?? '');
        $validade1 = formatarDataDateInput($row['validade'] ?? '');
        $uf = strtoupper(trim((string)($row['uf'] ?? '')));
        $categoria = normalizarTexto($row['categoria'] ?? '');
        $pontos = normalizarTexto($row['pontos'] ?? '');
        $consulta1 = formatarDataDateInput($row['consulta'] ?? '');
        $suspensa = trim((string)($row['suspensa'] ?? '0'));
        $doc1 = trim((string)($row['doc1'] ?? ''));
        $doc2 = trim((string)($row['doc2'] ?? ''));

        $sql2 = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = '" . addslashes($matricula) . "' LIMIT 1";
        $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
        $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
        if (is_array($row2)) {
            $nomecond = normalizarTexto($row2['nome'] ?? '');
        }
    }
}

app_db_close($conexao);

$href = '';
if ($doc2 !== '') {
    $href = 'https://ffa.frotas.painel-telecom.com/gestao' . $doc2;
} elseif ($doc1 !== '') {
    $href = 'https://ffa.frotas.painel-telecom.com/gestao' . $doc1;
}

$ufsLista = [
    'AC', 'AL', 'AP', 'AM', 'BA', 'CE', 'DF', 'ES', 'GO',
    'MA', 'MT', 'MS', 'MG', 'PA', 'PB', 'PR', 'PE', 'PI',
    'RJ', 'RN', 'RS', 'RO', 'RR', 'SC', 'SP', 'SE', 'TO'
];
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Editar CNH" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Editar CNH | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery e Masks -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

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
      max-width: 1200px;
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

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .form-actions-bar .btn {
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
                <i class="fas fa-id-badge me-2"></i>Editar CNH
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Atualize os dados da habilitação, pontuação, consulta ao DETRAN e anexo do condutor.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-user text-primary me-1"></i>
                Matrícula: <strong><?= htmlspecialchars($matricula !== '' ? $matricula : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <!-- Card do Formulário -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">
              <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/control/editarcnh.php" enctype="multipart/form-data">
                <input type="hidden" name="matr_autor" value="<?= htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="id" value="<?= htmlspecialchars($id, ENT_QUOTES, 'UTF-8') ?>">

                <!-- Identificação -->
                <div class="row g-3 mb-3">
                  <div class="col-12 col-md-7">
                    <label class="form-label" for="nome">Nome <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="nome" id="nome" placeholder="Nome" value="<?= htmlspecialchars($nomecond, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-md-5">
                    <label class="form-label" for="matricula">Matrícula <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="matricula" id="matricula" value="<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>" placeholder="Matrícula" required>
                  </div>
                </div>

                <!-- Dados da CNH -->
                <div class="row g-3 mb-3">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="cnh">Número da CNH <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="cnh" id="cnh" required placeholder="00000000000" value="<?= htmlspecialchars($numcnh, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="validade">Validade <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="validade" id="validade" required value="<?= htmlspecialchars($validade1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label" for="uf">U.F. <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="uf" id="uf" required>
                      <option value="">Selecione</option>
                      <?php foreach ($ufsLista as $siglaUf): ?>
                        <option value="<?= htmlspecialchars($siglaUf, ENT_QUOTES, 'UTF-8') ?>" <?= ($uf === $siglaUf) ? 'selected' : '' ?>>
                          <?= htmlspecialchars($siglaUf, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-2">
                    <label class="form-label" for="categoria">Categoria <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="text" name="categoria" id="categoria" required value="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>">
                  </div>
                </div>

                <!-- Pontos, Consulta DETRAN e Suspensão -->
                <div class="row g-3 mb-4">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="pontos">Pontos</label>
                    <input class="form-control mobile-touch-input" type="text" name="pontos" id="pontos" maxlength="3" value="<?= htmlspecialchars($pontos, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="consulta">Consulta ao DETRAN <span class="text-danger">*</span></label>
                    <input class="form-control mobile-touch-input" type="date" name="consulta" id="consulta" required value="<?= htmlspecialchars($consulta1, ENT_QUOTES, 'UTF-8') ?>">
                  </div>

                  <div class="col-12 col-md-4">
                    <label class="form-label" for="suspensa">Suspensa <span class="text-danger">*</span></label>
                    <select name="suspensa" id="suspensa" class="form-select mobile-touch-input" required>
                      <option value="0" <?= ($suspensa === '0' || $suspensa === '') ? 'selected' : '' ?>>Não</option>
                      <option value="1" <?= ($suspensa === '1') ? 'selected' : '' ?>>Sim</option>
                    </select>
                  </div>
                </div>

                <!-- Anexo e ações de arquivo -->
                <div class="row g-3 align-items-end mb-4">
                  <div class="col-12 col-md-6">
                    <label class="form-label" for="arquivo">Anexar habilitação</label>
                    <input class="form-control mobile-touch-input" type="file" name="arquivo" id="arquivo" accept=".jpg, .png, .gif, .pdf">
                  </div>

                  <?php if ($href !== ''): ?>
                    <div class="col-12 col-sm-6 col-md-3">
                      <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-secondary mobile-touch-btn w-100" title="Baixar Último Arquivo" download>
                        <i class="fas fa-download"></i> Baixar Último Arquivo
                      </a>
                    </div>

                    <div class="col-12 col-sm-6 col-md-3">
                      <a href="./apagararqcnh.php?id=<?= urlencode($id) ?>" target="_blank" class="btn btn-outline-danger mobile-touch-btn w-100" title="Apagar Último Arquivo">
                        <i class="fas fa-trash-alt"></i> Apagar Último Arquivo
                      </a>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Campos obrigatórios -->
                <div class="border-top pt-3 small text-danger fw-semibold">
                  * Campos obrigatórios.
                </div>

                <!-- Botões -->
                <div class="mt-4 d-flex flex-column flex-sm-row justify-content-center gap-3 form-actions-bar">
                  <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                    <i class="fas fa-check"></i> Confirmar edição
                  </button>
                  <a class="btn btn-danger mobile-touch-btn px-4" href="./listagemgeralcondutores.php">
                    <i class="fas fa-times"></i> Cancelar edição
                  </a>
                </div>
              </form>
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

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function () {
      if ($.fn.mask) {
        $('#cnh').mask('00000000000', { reverse: true });
        $('#pontos').mask('000', { reverse: true });
      }
    });
  </script>

</body>
</html>
<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nomeSessao = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matriculaSessao = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ($perfil <> '4' && $perfil <> '5') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matriculaSessao;
$_SESSION['nome'] = $nomeSessao;
$_SESSION['usuario'] = $usuariof;

include "../conecta2.php";
include_once "../func/log.php";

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

function formatarDataInput($valorData): string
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

$matriculacond = trim((string)($_POST['matcond'] ?? ''));

$nomecond = '';
$cargo = '';
$status = '';
$ccusto = '';
$endereco = '';
$bairro = '';
$cidade = '';
$cep = '';
$cpf = '';
$rg = '';
$codempresa = '';
$codfilial = '';
$dtnasc = '';
$dtadmissao = '';
$dtdemissao = '';
$filial = '';
$numcnh = '';
$validade = '';
$categoria = '';
$doc1 = '';
$doc2 = '';
$emailcond = '';
$telcond = '';
$placaassoc = '';

if ($matriculacond !== '') {
    $matEsc = addslashes($matriculacond);

    $sql = "SELECT nome, matricula, cargo, status, ccusto, endereco, bairro, cidade, cep, cpf, rg, codempresa, codfilial, dtnasc, dtadmissao, dtdemissao
            FROM bdcorp.tbfuncionario
            WHERE matricula = '$matEsc'
            LIMIT 1";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
    $row = app_fetch_array($resultado, PDO::FETCH_ASSOC);

    if (is_array($row)) {
        $nomecond   = normalizarTexto($row['nome'] ?? '');
        $cargo      = normalizarTexto($row['cargo'] ?? '');
        $status     = normalizarTexto($row['status'] ?? '');
        $ccusto     = normalizarTexto($row['ccusto'] ?? '');
        $endereco   = normalizarTexto($row['endereco'] ?? '');
        $bairro     = normalizarTexto($row['bairro'] ?? '');
        $cidade     = normalizarTexto($row['cidade'] ?? '');
        $cep        = normalizarTexto($row['cep'] ?? '');
        $cpf        = normalizarTexto($row['cpf'] ?? '');
        $rg         = normalizarTexto($row['rg'] ?? '');
        $codempresa = normalizarTexto($row['codempresa'] ?? '');
        $codfilial  = trim((string)($row['codfilial'] ?? ''));
        $dtnasc     = formatarDataInput($row['dtnasc'] ?? '');
        $dtadmissao = formatarDataInput($row['dtadmissao'] ?? '');
        $dtdemissao = formatarDataInput($row['dtdemissao'] ?? '');
    }

    if ($codfilial !== '') {
        $sql2 = "SELECT descricao AS nome FROM bdcorp.tbfilial WHERE idtbfilial = '" . addslashes($codfilial) . "' LIMIT 1";
        $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
        $row2 = app_fetch_array($resultado2, PDO::FETCH_ASSOC);
        if (is_array($row2)) {
            $filial = mb_strtoupper(normalizarTexto($row2['nome'] ?? ''), 'UTF-8');
        }
    }

    $sql3 = "SELECT numcnh, validade, categoria, doc1, doc2 FROM bdfrota.tbcnh WHERE matricula = '$matEsc' LIMIT 1";
    $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
    $row3 = app_fetch_array($resultado3, PDO::FETCH_ASSOC);
    if (is_array($row3)) {
        $numcnh    = normalizarTexto($row3['numcnh'] ?? '');
        $validade  = formatarDataInput($row3['validade'] ?? '');
        $categoria = normalizarTexto($row3['categoria'] ?? '');
        $doc1      = trim((string)($row3['doc1'] ?? ''));
        $doc2      = trim((string)($row3['doc2'] ?? ''));
    }

    $sql4 = "SELECT email, telefone FROM bdcorp.tbusuario WHERE matricula = '$matEsc' LIMIT 1";
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
    $row4 = app_fetch_array($resultado4, PDO::FETCH_ASSOC);
    if (is_array($row4)) {
        $emailcond = normalizarTexto($row4['email'] ?? '');
        $telcond   = normalizarTexto($row4['telefone'] ?? '');
    }

    $sql5 = "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matEsc' LIMIT 1";
    $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
    $row5 = app_fetch_array($resultado5, PDO::FETCH_ASSOC);
    if (is_array($row5)) {
        $placaassoc = strtoupper(normalizarTexto($row5['placa'] ?? ''));
    }
}

app_db_close($conexao);

$href = '';
if ($doc2 !== '') {
    $href = 'https://ffa.frotas.painel-telecom.com' . $doc2;
} elseif ($doc1 !== '') {
    $href = 'https://ffa.frotas.painel-telecom.com' . $doc1;
}
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Dados do Condutor" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Dados Condutor | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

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

    .section-title {
      font-size: 0.85rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      color: #334155;
      border-bottom: 1px solid #e2e8f0;
      padding-bottom: 0.45rem;
      margin-bottom: 1rem;
    }

    .form-label {
      font-weight: 600;
      font-size: 0.85rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .form-control[readonly] {
      background-color: #f8fafc;
      color: #1e293b;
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
      padding: 0.25em 0.6em;
      border-radius: 6px;
      font-family: monospace;
      font-size: 0.85rem;
      display: inline-block;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-badges {
        width: 100%;
      }

      .header-badges .badge {
        flex: 1 1 auto;
        text-align: center;
      }

      .historico-actions form,
      .historico-actions .btn {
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
                <i class="fas fa-id-card me-2"></i>Dados do Condutor
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Informações cadastrais, documentação CNH, contato e vínculo de veículo do condutor.
              </p>
            </div>
            <div class="d-flex flex-wrap gap-2 header-badges">
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-user text-primary me-1"></i>
                Matrícula: <strong><?= htmlspecialchars($matriculacond !== '' ? $matriculacond : '—', ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
              <?php if ($placaassoc !== ''): ?>
                <span class="badge bg-primary text-white px-3 py-2 rounded-pill shadow-sm">
                  Placa: <strong><?= htmlspecialchars($placaassoc, ENT_QUOTES, 'UTF-8') ?></strong>
                </span>
              <?php endif; ?>
            </div>
          </div>

          <!-- Card Principal -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">

              <input type="hidden" name="matr_autor" value="<?= htmlspecialchars((string)$matriculaSessao, ENT_QUOTES, 'UTF-8') ?>">

              <!-- Identificação e Situação -->
              <div class="section-title">
                <i class="fas fa-user-check me-1 text-primary"></i> Identificação e Vínculo Funcional
              </div>

              <div class="row g-3 mb-3">
                <div class="col-12 col-md-5">
                  <label class="form-label" for="nome">Nome</label>
                  <input class="form-control mobile-touch-input" type="text" name="nome" id="nome" value="<?= htmlspecialchars($nomecond, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                  <label class="form-label" for="dtnasc">Data de Nasc.</label>
                  <input class="form-control mobile-touch-input" type="date" name="dtnasc" id="dtnasc" value="<?= htmlspecialchars($dtnasc, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                  <label class="form-label" for="matricula">Matrícula</label>
                  <input class="form-control mobile-touch-input" type="text" name="matricula" id="matricula" value="<?= htmlspecialchars($matriculacond, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="status">Status</label>
                  <input class="form-control mobile-touch-input" type="text" name="status" id="status" value="<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>

              <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="dtadmissao">Data de admissão</label>
                  <input class="form-control mobile-touch-input" type="date" name="dtadmissao" id="dtadmissao" value="<?= htmlspecialchars($dtadmissao, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <?php if ($status === 'Demitido'): ?>
                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="dtdemissao">Data de demissão</label>
                    <input class="form-control mobile-touch-input" type="date" name="dtdemissao" id="dtdemissao" value="<?= htmlspecialchars($dtdemissao, ENT_QUOTES, 'UTF-8') ?>" readonly>
                  </div>
                <?php endif; ?>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="cargo">Cargo</label>
                  <input class="form-control mobile-touch-input" type="text" name="cargo" id="cargo" value="<?= htmlspecialchars($cargo, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>

              <div class="row g-3 mb-4">
                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="filial">Filial</label>
                  <input class="form-control mobile-touch-input" type="text" name="filial" id="filial" value="<?= htmlspecialchars($filial, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="ccusto">Centro de custo</label>
                  <input class="form-control mobile-touch-input" type="text" name="ccusto" id="ccusto" value="<?= htmlspecialchars($ccusto, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="placaassoc">Placa associada</label>
                  <input class="form-control mobile-touch-input" type="text" name="placaassoc" id="placaassoc" value="<?= htmlspecialchars($placaassoc, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>

              <!-- Documentos e Contato -->
              <div class="section-title">
                <i class="fas fa-address-card me-1 text-primary"></i> Documentos e Contato
              </div>

              <div class="row g-3 mb-3">
                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="cpf">CPF</label>
                  <input class="form-control mobile-touch-input" type="text" name="cpf" id="cpf" value="<?= htmlspecialchars($cpf, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="rg">RG</label>
                  <input class="form-control mobile-touch-input" type="text" name="rg" id="rg" value="<?= htmlspecialchars($rg, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="telefone">Telefone</label>
                  <input class="form-control mobile-touch-input" type="text" name="telefone" id="telefone" value="<?= htmlspecialchars($telcond, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="email">Email</label>
                  <input class="form-control mobile-touch-input" type="text" name="email" id="email" value="<?= htmlspecialchars($emailcond, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>

              <div class="row g-3 align-items-end mb-4">
                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="cnh">CNH</label>
                  <input class="form-control mobile-touch-input" type="text" name="cnh" id="cnh" value="<?= htmlspecialchars($numcnh, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-4">
                  <label class="form-label" for="validadecnh">Validade CNH</label>
                  <input class="form-control mobile-touch-input" type="date" name="validadecnh" id="validadecnh" value="<?= htmlspecialchars($validade, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                  <label class="form-label" for="categoriacnh">Categoria CNH</label>
                  <input class="form-control mobile-touch-input" type="text" name="categoriacnh" id="categoriacnh" value="<?= htmlspecialchars($categoria, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <?php if ($href !== ''): ?>
                    <a href="<?= htmlspecialchars($href, ENT_QUOTES, 'UTF-8') ?>" target="_blank" class="btn btn-secondary mobile-touch-btn w-100" title="Baixar Último Arquivo">
                      <i class="fas fa-eye"></i> Visualizar CNH
                    </a>
                  <?php else: ?>
                    <form action="./editarcnh1.php" method="post" target="_blank" class="m-0">
                      <input type="hidden" name="matricula" value="<?= htmlspecialchars($matriculacond, ENT_QUOTES, 'UTF-8') ?>">
                      <button type="submit" class="btn btn-secondary mobile-touch-btn w-100">
                        <i class="fas fa-file-upload"></i> Editar CNH / Enviar Arquivo
                      </button>
                    </form>
                  <?php endif; ?>
                </div>
              </div>

              <!-- Endereço -->
              <div class="section-title">
                <i class="fas fa-map-marker-alt me-1 text-primary"></i> Endereço
              </div>

              <div class="row g-3 mb-4">
                <div class="col-12 col-md-5">
                  <label class="form-label" for="endereco">Endereço</label>
                  <input class="form-control mobile-touch-input" type="text" name="endereco" id="endereco" value="<?= htmlspecialchars($endereco, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-3">
                  <label class="form-label" for="bairro">Bairro</label>
                  <input class="form-control mobile-touch-input" type="text" name="bairro" id="bairro" value="<?= htmlspecialchars($bairro, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                  <label class="form-label" for="cidade">Cidade</label>
                  <input class="form-control mobile-touch-input" type="text" name="cidade" id="cidade" value="<?= htmlspecialchars($cidade, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>

                <div class="col-12 col-sm-6 col-md-2">
                  <label class="form-label" for="cep">CEP</label>
                  <input class="form-control mobile-touch-input" type="text" name="cep" id="cep" value="<?= htmlspecialchars($cep, ENT_QUOTES, 'UTF-8') ?>" readonly>
                </div>
              </div>

              <!-- Históricos -->
              <div class="d-flex flex-column flex-sm-row justify-content-around gap-3 pt-2 border-top historico-actions">
                <form action="./historicocondchecklist.php" method="post" target="_blank" class="m-0">
                  <input type="hidden" name="matcond" value="<?= htmlspecialchars($matriculacond, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                    <i class="fas fa-clipboard-check"></i> Histórico de Vistorias
                  </button>
                </form>

                <form action="./historicocondutor.php" method="post" target="_blank" class="m-0">
                  <input type="hidden" name="matcond" value="<?= htmlspecialchars($matriculacond, ENT_QUOTES, 'UTF-8') ?>">
                  <button type="submit" class="btn btn-secondary mobile-touch-btn px-4">
                    <i class="fas fa-car"></i> Histórico de Placas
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

  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

</body>
</html>
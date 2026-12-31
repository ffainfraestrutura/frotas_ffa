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

if ($perfil === null) {
  echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
  exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  exit;
} elseif ($matricula1 == '500422') {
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

$matriculaPost = trim((string)($_POST['matricula'] ?? ''));
$nomeCondutor = '';
$matriculaCondutor = $matriculaPost;

if ($matriculaPost !== '') {
  $matEscaped = addslashes($matriculaPost);
  $sql = "SELECT nome, matricula FROM bdcorp.tbfuncionario WHERE matricula = '$matEscaped' LIMIT 1";
  $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
  if ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    $nomeCondutor = ((string)($row['nome'] ?? ''));
    $matriculaCondutor = (string)($row['matricula'] ?? $matriculaPost);
  }
}

// Gera a próxima matrícula automaticamente (inicia em 620000)
$sql_mat = "SELECT MAX(CAST(matricula AS UNSIGNED)) AS max_mat FROM bdcorp.tbfuncionario WHERE matricula REGEXP '^62[0-9]{4}$'";
$resultado_mat = app_query($conexao, $sql_mat);
$proxima_matricula = '620000';

if ($resultado_mat && ($row_mat = app_fetch_array($resultado_mat, PDO::FETCH_ASSOC))) {
  if (!empty($row_mat['max_mat'])) {
    $proxima_matricula = str_pad((string)((int)$row_mat['max_mat'] + 1), 6, '0', STR_PAD_LEFT);
  }
}

// Opções de Base de Gestão (Filiais)
$filiaisOptions = [];
$sql_empresa = "SELECT DISTINCT idtbfilial, TRIM(descricao) AS nome FROM bdcorp.tbfilial WHERE TRIM(descricao) != '' ORDER BY nome";
$resultado_empresa = app_query($conexao, $sql_empresa);
$nomes_exibidos = [];
if ($resultado_empresa) {
  while ($row_empresa = app_fetch_array($resultado_empresa, PDO::FETCH_ASSOC)) {
    $id_filial = (string)$row_empresa['idtbfilial'];
    $nome_filial = (trim((string)$row_empresa['nome']));
    if ($nome_filial !== '' && !in_array(strtoupper($nome_filial), $nomes_exibidos, true)) {
      $nomes_exibidos[] = strtoupper($nome_filial);
      $filiaisOptions[] = ['id' => $id_filial, 'nome' => $nome_filial];
    }
  }
}

// Opções de Centro de Custo
$ccustoOptions = [];
$sql_depto = "SELECT DISTINCT UPPER(ccusto) AS ccusto FROM bdcorp.tbfuncionario WHERE ccusto IS NOT NULL AND ccusto != '' ORDER BY ccusto";
$resultado_depto = app_query($conexao, $sql_depto);
if ($resultado_depto) {
  while ($row_depto = app_fetch_array($resultado_depto, PDO::FETCH_ASSOC)) {
    $ccusto_item = (trim((string)$row_depto['ccusto']));
    if ($ccusto_item !== '' && !is_numeric($ccusto_item) && !preg_match('/^\d+$/', $ccusto_item)) {
      $ccustoOptions[] = $ccusto_item;
    }
  }
}

// Opções de Cargo
$cargoOptions = [];
$sql_cargo = "SELECT DISTINCT UPPER(cargo) AS cargo FROM bdcorp.tbfuncionario WHERE cargo IS NOT NULL AND cargo != '' ORDER BY cargo";
$resultado_cargo = app_query($conexao, $sql_cargo);
if ($resultado_cargo) {
  while ($row_cargo = app_fetch_array($resultado_cargo, PDO::FETCH_ASSOC)) {
    $cargo_item = (trim((string)$row_cargo['cargo']));
    if ($cargo_item !== '' && !is_numeric($cargo_item) && !preg_match('/^\d+$/', $cargo_item)) {
      $cargoOptions[] = $cargo_item;
    }
  }
}

// Opções de Projeto
$projetoOptions = [];
$sql_projeto = "SELECT DISTINCT UPPER(TRIM(projeto)) AS projeto FROM bdcorp.tbfuncionario WHERE projeto IS NOT NULL AND TRIM(projeto) != '' ORDER BY projeto";
$resultado_projeto = app_query($conexao, $sql_projeto);
if ($resultado_projeto) {
  while ($row_projeto = app_fetch_array($resultado_projeto, PDO::FETCH_ASSOC)) {
    $projeto_item = (trim((string)$row_projeto['projeto']));
    if ($projeto_item !== '' && !is_numeric($projeto_item) && !preg_match('/^\d+$/', $projeto_item)) {
      $projetoOptions[] = $projeto_item;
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
  <meta name="description" content="FFA Infraestrutura - Cadastro de Condutor PJ" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Cadastro de Condutor | Portal FFA</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- jQuery, Masks e Select2 -->
  <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>
  <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
  <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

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
    .row>[class*="col-"] {
      min-width: 0;
      box-sizing: border-box;
    }

    .page-wrapper {
      width: 100%;
      max-width: 1360px;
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

    .btn-collapse {
      background: none;
      border: none;
      color: #475569;
      cursor: pointer;
      padding: 0.25rem 0.5rem;
      transition: transform 0.25s ease;
    }

    .btn-collapse.rotated {
      transform: rotate(180deg);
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

    /* Ajuste visual do Select2 */
    .select2-container {
      width: 100% !important;
    }

    .select2-container--default .select2-selection--single {
      min-height: 44px;
      border: 1px solid #ced4da;
      border-radius: 0.375rem;
      display: flex;
      align-items: center;
      padding: 0 0.75rem;
      background-color: #ffffff;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
      padding-left: 0;
      padding-right: 1.5rem;
      color: #1e293b;
      font-size: 0.92rem;
      line-height: 1.3;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
      height: 42px;
      right: 8px;
    }

    .char-counter {
      font-size: 0.75rem;
      font-weight: 500;
      margin-top: 3px;
      transition: color 0.2s ease;
    }

    .char-counter.complete {
      color: #198754;
    }

    .char-counter.incomplete {
      color: #dc3545;
    }

    .char-counter.neutral {
      color: #64748b;
    }

    /* Barra de ações inferior fixa no mobile e flutuante no desktop */
    .action-bar-sticky {
      position: sticky;
      bottom: 12px;
      z-index: 1040;
      background: rgba(255, 255, 255, 0.96);
      backdrop-filter: blur(8px);
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      padding: 0.85rem 1rem;
      box-shadow: 0 6px 20px rgba(15, 23, 42, 0.12);
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .header-mat-badge {
        width: 100%;
        text-align: center;
        display: block;
      }

      .action-bar-sticky .btn {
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
                <i class="fas fa-user-plus me-2"></i>Cadastro de Condutor
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Preencha os dados pessoais, documentos, endereço e informações contratuais do condutor PJ.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-mat-badge">
                <i class="fas fa-id-badge text-primary me-1"></i>
                Próxima Matrícula: <strong><?= htmlspecialchars($proxima_matricula, ENT_QUOTES, 'UTF-8') ?></strong>
              </span>
            </div>
          </div>

          <form id="formCondutor" method="post" action="./control/processarcondutor.php">
            <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matricula1, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="matricula" value="<?= htmlspecialchars($matriculaCondutor, ENT_QUOTES, 'UTF-8') ?>">

            <div class="small text-danger fw-semibold mb-3">
              * Campos obrigatórios.
            </div>

            <!-- CARD 1: Informações Pessoais -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-user text-primary me-2"></i>Informações Pessoais
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#collapseExample1" id="botao1" onclick="girarBotao('botao1')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="collapseExample1">
                <div class="row g-3">
                  <div class="col-12 col-md-8">
                    <label for="nome" class="form-label">Nome Completo <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="nome" name="nome" value="<?= htmlspecialchars($nomeCondutor, ENT_QUOTES, 'UTF-8') ?>" required>
                  </div>

                  <div class="col-12 col-md-4">
                    <label for="datanascimento" class="form-label">Data de Nascimento <span class="text-danger">*</span></label>
                    <input type="date" class="form-control mobile-touch-input data-validation" id="datanascimento" name="datanascimento" required>
                  </div>
                </div>
              </div>
            </div>

            <!-- CARD 2: Documentos -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-file-alt text-primary me-2"></i>Documentos
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#collapseExample2" id="botao2" onclick="girarBotao('botao2')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="collapseExample2">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-4">
                    <label for="cpf" class="form-label">CPF (somente números) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="cpf" name="cpf" pattern="[0-9]*" inputmode="numeric" onkeypress="return event.charCode >= 48 && event.charCode <= 57" maxlength="11" required>
                    <div class="char-counter incomplete" id="cpf-counter">0/11 dígitos</div>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label for="rg" class="form-label">RG (somente números)</label>
                    <input type="text" class="form-control mobile-touch-input" id="rg" name="rg" pattern="[0-9]*" inputmode="numeric" onkeypress="return event.charCode >= 48 && event.charCode <= 57" maxlength="11" minlength="6">
                    <div class="char-counter neutral" id="rg-counter">0 dígitos (6-11)</div>
                  </div>
                </div>
              </div>
            </div>

            <!-- CARD 3: Informações de Endereço -->
            <div class="card card-custom mb-3">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-address-book text-primary me-2"></i>Informações de Endereço
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#collapseExample3" id="botao3" onclick="girarBotao('botao3')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="collapseExample3">
                <div class="row g-3">
                  <div class="col-12 col-sm-4 col-md-3 col-lg-2">
                    <label for="cep" class="form-label">CEP <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="cep" name="cep" pattern="[0-9]*" inputmode="numeric" onkeypress="return event.charCode >= 48 && event.charCode <= 57" maxlength="8" required>
                    <div class="char-counter incomplete" id="cep-counter">0/8 dígitos</div>
                  </div>

                  <div class="col-12 col-sm-8 col-md-6 col-lg-5">
                    <label for="endereco" class="form-label">Endereço <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="endereco" name="endereco" required>
                  </div>

                  <div class="col-12 col-sm-4 col-md-3 col-lg-2">
                    <label for="numres" class="form-label">Número <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="numres" name="numres" pattern="[0-9]*" inputmode="numeric" onkeypress="return event.charCode >= 48 && event.charCode <= 57" maxlength="10" required>
                  </div>

                  <div class="col-12 col-sm-8 col-md-4 col-lg-3">
                    <label for="bairro" class="form-label">Bairro <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="bairro" name="bairro" required>
                  </div>

                  <div class="col-12 col-sm-8 col-md-4 col-lg-4">
                    <label for="cidade" class="form-label">Cidade <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="cidade" name="cidade" required>
                  </div>

                  <div class="col-12 col-sm-4 col-md-2 col-lg-2">
                    <label for="estado" class="form-label">Estado (UF) <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="estado" name="estado" maxlength="2" required>
                  </div>

                  <div class="col-12 col-md-6 col-lg-6">
                    <label for="email" class="form-label">E-mail</label>
                    <input type="email" class="form-control mobile-touch-input" id="email" name="email">
                  </div>
                </div>
              </div>
            </div>

            <!-- CARD 4: Dados Contratuais -->
            <div class="card card-custom mb-4">
              <div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                  <i class="fas fa-briefcase text-primary me-2"></i>Dados Contratuais
                </span>
                <button type="button" data-bs-toggle="collapse" data-bs-target="#collapseExample4" id="botao4" onclick="girarBotao('botao4')" class="btn-collapse" aria-label="Recolher seção">
                  <i class="fa-solid fa-chevron-up"></i>
                </button>
              </div>
              <div class="card-body p-3 p-md-4 collapse show" id="collapseExample4">
                <div class="row g-3">
                  <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label for="matfunc" class="form-label">Matrícula <span class="text-danger">*</span></label>
                    <input type="text" class="form-control mobile-touch-input" id="matfunc" name="matfunc" value="<?= htmlspecialchars($proxima_matricula, ENT_QUOTES, 'UTF-8') ?>" readonly style="background-color: #e9ecef;">
                    <small class="text-muted">Auto-gerada (6 dígitos)</small>
                  </div>

                  <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label for="mataux" class="form-label">Mat. Auxiliar</label>
                    <input type="text" class="form-control mobile-touch-input" id="mataux" name="mataux" pattern="[0-9]*" inputmode="numeric" onkeypress="return event.charCode >= 48 && event.charCode <= 57" maxlength="6">
                    <div class="char-counter neutral" id="mataux-counter">0/6 dígitos</div>
                  </div>

                  <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                    <label for="status" class="form-label">Situação</label>
                    <select class="form-select mobile-touch-input" name="status_display" id="status" disabled>
                      <option value="ATIVO" selected>Ativo</option>
                      <option value="INATIVO">Inativo</option>
                      <option value="AFASTADO">Afastado</option>
                      <option value="FERIAS">Férias</option>
                    </select>
                    <input type="hidden" name="status" value="ATIVO">
                  </div>

                  <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                    <label for="dtadmissao" class="form-label">Data Admissão <span class="text-danger">*</span></label>
                    <input type="date" class="form-control mobile-touch-input data-validation" id="dtadmissao" name="dtadmissao" required>
                  </div>

                  <div class="col-12 col-md-6 col-lg-3">
                    <label for="codempresa" class="form-label">Base de Gestão <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input select-searchable" name="codempresa" id="codempresa" required>
                      <option value="">Selecione</option>
                      <option value="999999">Hallen</option>
                      <?php foreach ($filiaisOptions as $filialOpt): ?>
                        <option value="<?= htmlspecialchars($filialOpt['id'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($filialOpt['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-md-6 col-lg-3">
                    <label for="ccusto" class="form-label">Departamento / Centro de Custo <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input select-searchable" name="ccusto" id="ccusto" required>
                      <option value="">Selecione</option>
                      <?php foreach ($ccustoOptions as $ccOpt): ?>
                        <option value="<?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-md-6 col-lg-3">
                    <label for="cargo" class="form-label">Cargo <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input select-searchable" name="cargo" id="cargo" required>
                      <option value="">Selecione</option>
                      <?php foreach ($cargoOptions as $cgOpt): ?>
                        <option value="<?= htmlspecialchars($cgOpt, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($cgOpt, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-md-6 col-lg-4">
                    <label for="projeto" class="form-label">Projeto</label>
                    <select class="form-select mobile-touch-input select-searchable" name="projeto" id="projeto">
                      <option value="">Selecione</option>
                      <?php foreach ($projetoOptions as $pjOpt): ?>
                        <option value="<?= htmlspecialchars($pjOpt, ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($pjOpt, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-sm-6 col-md-4 col-lg-2">
                    <label for="uf_trabalho" class="form-label">UF de Trabalho <span class="text-danger">*</span></label>
                    <select class="form-select mobile-touch-input" name="uf_trabalho" id="uf_trabalho" required>
                      <option value="">Selecione</option>
                      <?php
                      $ufs = ['AC', 'AL', 'AM', 'AP', 'BA', 'CE', 'DF', 'ES', 'GO', 'MA', 'MG', 'MS', 'MT', 'PA', 'PB', 'PE', 'PI', 'PR', 'RJ', 'RN', 'RO', 'RR', 'RS', 'SC', 'SE', 'SP', 'TO'];
                      foreach ($ufs as $ufItem) {
                        echo "<option value='$ufItem'>$ufItem</option>";
                      }
                      ?>
                    </select>
                  </div>
                </div>
              </div>
            </div>

            <!-- Barra de ações -->
            <div class="action-bar-sticky d-flex flex-column flex-sm-row justify-content-end gap-2">
              <a class="btn btn-outline-danger mobile-touch-btn px-4" href="./listar_condutorespj.php">
                <i class="fa-solid fa-arrow-left"></i> Voltar / Cancelar
              </a>
              <button class="btn btn-success mobile-touch-btn px-4" type="submit">
                <i class="fa-solid fa-floppy-disk"></i> Salvar Cadastro
              </button>
            </div>
          </form>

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
    //mascaras de input - REMOVIDAS para CPF, RG e CEP permitirem apenas números puros
    $(document).ready(function() {
      // Máscaras removidas - campos aceitam apenas dígitos conforme validação
      // CPF: 11 dígitos, RG: 9 dígitos, CEP: 8 dígitos, Matrícula: 6 dígitos

      //formatação do texto no input para maiúsculas
      $("input[type='text']").on("input", function() {
        $(this).val($(this).val().toUpperCase());
      });

      // Função para atualizar contadores de caracteres
      function updateCharCounter(inputId, counterId, maxLength, isRequired) {
        const input = $('#' + inputId);
        const counter = $('#' + counterId);

        input.on('input', function() {
          const currentLength = $(this).val().length;

          // Formatação especial para RG (6-11 dígitos)
          if (inputId === 'rg') {
            if (currentLength >= 6 && currentLength <= 11) {
              counter.text(currentLength + ' dígitos (✓ válido)');
              counter.removeClass('incomplete neutral').addClass('complete');
            } else if (currentLength > 0) {
              counter.text(currentLength + ' dígitos (6-11 necessários)');
              counter.removeClass('complete neutral').addClass('incomplete');
            } else {
              counter.text('0 dígitos (6-11)');
              counter.removeClass('complete incomplete').addClass('neutral');
            }
          } else {
            // Formatação padrão para outros campos
            counter.text(currentLength + '/' + maxLength + ' dígitos');

            if (currentLength === maxLength) {
              counter.removeClass('incomplete neutral').addClass('complete');
            } else if (currentLength > 0 && isRequired) {
              counter.removeClass('complete neutral').addClass('incomplete');
            } else if (currentLength > 0 && !isRequired) {
              counter.removeClass('complete incomplete').addClass('neutral');
            } else if (currentLength === 0 && isRequired) {
              counter.removeClass('complete neutral').addClass('incomplete');
            } else {
              counter.removeClass('complete incomplete').addClass('neutral');
            }
          }
        });
      }

      // Inicializa contadores para campos com limite
      updateCharCounter('cpf', 'cpf-counter', 11, true);
      updateCharCounter('rg', 'rg-counter', 9, false);
      updateCharCounter('cep', 'cep-counter', 8, true);
      updateCharCounter('mataux', 'mataux-counter', 6, false);

      // Inicializa Select2 para selects com busca
      $('.select-searchable').select2({
        placeholder: 'Selecione ou digite para buscar',
        allowClear: true,
        language: {
          noResults: function() {
            return "Nenhum resultado encontrado";
          },
          searching: function() {
            return "Buscando...";
          }
        }
      });

      // Validação de CPF e RG antes do envio
      $('#formCondutor').on('submit', function(e) {
        var cpf = $('#cpf').val().replace(/\D/g, '');
        var rg = $('#rg').val().replace(/\D/g, '');

        // Valida CPF - exatamente 11 dígitos
        if (cpf.length !== 11) {
          e.preventDefault();
          alert('CPF deve conter exatamente 11 dígitos!');
          $('#cpf').focus();
          return false;
        }

        // Verifica se CPF é inválido (todos os dígitos iguais)
        if (/^(.)\1+$/.test(cpf)) {
          e.preventDefault();
          alert('CPF inválido! Não é permitido CPF com todos os dígitos iguais (ex: 00000000000).');
          $('#cpf').focus();
          return false;
        }

        // Valida RG se preenchido - entre 6 e 11 dígitos
        if (rg.length > 0) {
          if (rg.length < 6 || rg.length > 11) {
            e.preventDefault();
            alert('RG deve conter entre 6 e 11 dígitos!');
            $('#rg').focus();
            return false;
          }

          // Verifica se RG é inválido (todos os dígitos iguais)
          if (/^(.)\1+$/.test(rg)) {
            e.preventDefault();
            alert('RG inválido! Não é permitido RG com todos os dígitos iguais (ex: 000000000).');
            $('#rg').focus();
            return false;
          }
        }

        // Valida CEP - exatamente 8 dígitos
        var cep = $('#cep').val().replace(/\D/g, '');
        if (cep.length !== 8) {
          e.preventDefault();
          alert('CEP deve conter exatamente 8 dígitos!');
          $('#cep').focus();
          return false;
        }
      });

      // Busca CEP
      function limpa_formulario_cep() {
        $("#endereco").val("");
        $("#numres").val("");
        $("#bairro").val("");
        $("#cidade").val("");
        $("#estado").val("");
      }

      $("#cep").blur(function() {
        var cep = $(this).val().replace(/\D/g, '');

        if (cep != "") {
          var validacep = /^[0-9]{8}$/;

          if (validacep.test(cep)) {
            $("#endereco").val("...");
            $("#bairro").val("...");
            $("#cidade").val("...");
            $("#estado").val("...");

            $.getJSON("https://viacep.com.br/ws/" + cep + "/json/?callback=?", function(dados) {
              if (!("erro" in dados)) {
                // Monta o endereço completo
                var enderecoCompleto = dados.logradouro;
                $("#endereco").val(enderecoCompleto);
                $("#bairro").val(dados.bairro);
                $("#cidade").val(dados.localidade);
                $("#estado").val(dados.uf);
              } else {
                limpa_formulario_cep();
                alert("CEP não encontrado.");
              }
            });
          } else {
            limpa_formulario_cep();
            alert("Formato de CEP inválido.");
          }
        } else {
          limpa_formulario_cep();
        }
      });
    });

    // Função para girar o botão de collapse
    function girarBotao(btnId) {
      const btn = document.getElementById(btnId);
      btn.classList.toggle('rotated');
    }

    // Validação de ano nas datas
    function validateYear(input) {
      const inputDate = input.value;

      if (inputDate) {
        const dateParts = inputDate.split('-');
        const year = parseInt(dateParts[0], 10);

        if (isNaN(year) || year < 1000 || year > 9999) {
          alert("Por favor, insira um ano válido.");
          input.value = "";
        }
      }
    }

    document.querySelectorAll('.data-validation').forEach(field => {
      field.addEventListener('blur', function() {
        validateYear(this);
      });
    });
    // 
  </script>

</body>

</html>
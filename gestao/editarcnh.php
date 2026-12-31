<?php
date_default_timezone_set('America/Sao_Paulo');
// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';
$nome1 = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula1 = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$tipo = $_SESSION['tipo'];

if ($perfil === null) {
  echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
  exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  exit;
} elseif ($matricula1 == '160030' || $matricula1 == '500422' || $matricula1 == '501285' || $matricula1 == '410039' || $matricula1 == '501640' || $matricula1 == '500459' || $matricula1 == '411425' || $matricula1 == '003931') {
  echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
  exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$matricula = $_POST['matricula'] ?? '';

include "../conecta2.php";
header("Content-type: text/html; charset=utf-8");

$id = '';
$numcnh = '';
$validade = '';
$uf = '';
$categoria = '';
$pontos = '';
$consulta = '';
$suspensa = '0';
$doc1 = '';
$doc2 = '';
$documento = '';
$consulta1 = '';
$validade1 = '';
$nome = '';
$codempresa = '';

if (!empty($matricula)) {
  $sql = "SELECT * FROM bdfrota.tbcnh WHERE matricula='$matricula';";
  $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
  while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {
    $id = $row['idtbcnh'];
    $matricula = $row['matricula'];
    $numcnh = $row['numcnh'];
    $validade = $row['validade'];
    $uf = $row['uf'];
    $categoria = $row['categoria'];
    $pontos = $row['pontos'];
    $consulta = $row['consulta'];
    $suspensa = $row['suspensa'];
    $doc1 = $row['doc1'];
    $doc2 = $row['doc2'];
    $documento = $row['documento'] ?? '';

    $consultaParts = explode(" ", (string)$consulta);
    $consulta1 = $consultaParts[0] ?? '';

    $validadeParts = explode(" ", (string)$validade);
    $validade1 = $validadeParts[0] ?? '';

    $sql2 = "SELECT nome, codempresa FROM bdcorp.tbfuncionario WHERE matricula='$matricula';";
    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
    $nome = ($row2['nome'] ?? '');
    $codempresa = (string)($row2['codempresa'] ?? '');
  }
}

$href = '';
if (!empty($doc2)) {
  $href = $doc2;
} elseif (!empty($doc1)) {
  $href = 'http://ffa.frotas.painel-telecom.com/' . $doc1;
}

$documentoSafe = htmlspecialchars(
  (string)$documento,
  ENT_QUOTES,
  'UTF-8'
);
$idSafe = htmlspecialchars((string)$id, ENT_QUOTES, 'UTF-8');
$nomeSafe = htmlspecialchars((string)$nome, ENT_QUOTES, 'UTF-8');
$matriculaSafe = htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8');
$matriculaAutorSafe = htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8');
$numcnhSafe = htmlspecialchars((string)$numcnh, ENT_QUOTES, 'UTF-8');
$validade1Safe = htmlspecialchars((string)$validade1, ENT_QUOTES, 'UTF-8');
$categoriaSafe = htmlspecialchars((string)$categoria, ENT_QUOTES, 'UTF-8');
$pontosSafe = htmlspecialchars((string)$pontos, ENT_QUOTES, 'UTF-8');
$consulta1Safe = htmlspecialchars((string)$consulta1, ENT_QUOTES, 'UTF-8');
$hrefSafe = htmlspecialchars((string)$href, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Editar CNH" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />

  <title>Editar CNH | Frotas</title>

  <link href="../src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- Material Symbols -->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

  <!-- jQuery e Masks -->
  <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

  <style>
    body {
      background-color: #f4f6f9;
    }

    .page-header-card {
      background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
      color: #ffffff;
      border-radius: 12px;
      padding: 1.5rem 2rem;
      box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
    }

    .card-custom {
      border: none;
      border-radius: 12px;
      box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
      background-color: #ffffff;
    }

    .section-title {
      font-size: 0.85rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      color: #475569;
      border-bottom: 1px solid #e2e8f0;
      padding-bottom: 0.5rem;
      margin-bottom: 1.25rem;
      display: flex;
      align-items: center;
      gap: 0.5rem;
    }

    .form-label {
      font-weight: 600;
      font-size: 0.88rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .form-control,
    .form-select {
      border-radius: 8px;
      border-color: #cbd5e1;
      padding: 0.5rem 0.75rem;
      font-size: 0.92rem;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: #3b82f6;
      box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.15);
    }

    .required-mark {
      color: #dc2626;
      font-weight: 700;
    }

    .btn-action {
      border-radius: 8px;
      padding: 0.55rem 1.35rem;
      font-weight: 600;
      font-size: 0.92rem;
      display: inline-flex;
      align-items: center;
      gap: 0.45rem;
    }

    .btn-file-action {
      border-radius: 8px;
      padding: 0.45rem 0.85rem;
      font-weight: 500;
      font-size: 0.84rem;
      display: inline-flex;
      align-items: center;
      gap: 0.35rem;
    }

    .btn-file-action .material-symbols-outlined {
      font-size: 18px;
    }
  </style>
</head>

<body class="sb-nav-fixed sb-sidenav-toggled">

  <!-- nav -->
  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-4 mt-4" style="max-width: 1140px;">

        <!-- Cabeçalho -->
        <div class="page-header-card mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
          <div>
            <h1 class="h3 mb-1 fw-bold">
              <i class="fas fa-user-edit me-2"></i>Editar CNH
            </h1>
            <p class="mb-0 text-light opacity-75 small">
              Atualize as informações da Carteira Nacional de Habilitação, situação do DETRAN ou documento anexado.
            </p>
          </div>
          <div>
            <a href="./listagemgeralcondutores.php" class="btn btn-outline-light btn-sm px-3 py-2 rounded-pill">
              <i class="fas fa-arrow-left me-1"></i> Voltar à Listagem
            </a>
          </div>
        </div>

        <!-- Formulário -->
        <form method="post" action="./control/editarcnh.php" enctype="multipart/form-data">
          <input type="hidden" name="matr_autor" value="<?= $matriculaAutorSafe ?>">
          <input type="hidden" name="id" value="<?= $idSafe ?>">

          <!-- Seção 1: Identificação -->
          <div class="card card-custom mb-4">
            <div class="card-body p-4">
              <div class="section-title">
                <i class="fas fa-user text-primary"></i> Identificação do Colaborador
              </div>

              <div class="row g-3">
                <div class="col-12 col-md-8">
                  <label class="form-label" for="nome">
                    Nome Completo <span class="required-mark">*</span>
                  </label>
                  <input class="form-control" type="text" name="nome" id="nome" placeholder="Nome do colaborador" value="<?= $nomeSafe ?>" required>
                </div>

                <div class="col-12 col-md-4">
                  <label class="form-label" for="matricula">
                    Matrícula <span class="required-mark">*</span>
                  </label>
                  <input class="form-control" type="text" name="matricula" id="matricula" value="<?= $matriculaSafe ?>" placeholder="Matrícula" required>
                </div>
                <div class="col-12 col-md-6">
                  <label class="form-label" for="codempresa">Cartão de Combustível <span class="required-mark">*</span></label>
                  <select class="form-select" name="codempresa" id="codempresa" required>
                    <option value="">Selecione</option>
                    <option value="1" <?= $codempresa === '1' ? 'selected' : '' ?>>Ticket Log</option>
                    <option value="2" <?= $codempresa === '2' ? 'selected' : '' ?>>Valecard</option>
                  </select>
                </div>
              </div>
            </div>
          </div>

          <!-- Seção 2: Dados da CNH e DETRAN -->
          <div class="card card-custom mb-4">
            <div class="card-body p-4">
              <div class="section-title">
                <i class="fas fa-address-card text-success"></i> Dados da Habilitação e Consulta DETRAN
              </div>

              <div class="row g-3">
                <div class="col-12 col-sm-6 col-lg-4">
                  <label class="form-label" for="cnh">
                    Número da CNH <span class="required-mark">*</span>
                  </label>
                  <input class="form-control" type="text" name="cnh" id="cnh" required placeholder="00000000000" value="<?= $numcnhSafe ?>">
                </div>

                <div class="col-12 col-sm-6 col-lg-3">
                  <label class="form-label" for="validade">
                    Validade <span class="required-mark">*</span>
                  </label>
                  <input class="form-control" type="date" name="validade" id="validade" required value="<?= $validade1Safe ?>">
                </div>

                <div class="col-6 col-sm-4 col-lg-2">
                  <label class="form-label" for="uf">
                    U.F. <span class="required-mark">*</span>
                  </label>
                  <select class="form-select" id="uf" name="uf" required>
                    <option value="AC" <?= ($uf == 'AC') ? 'selected' : '' ?>>AC</option>
                    <option value="AL" <?= ($uf == 'AL') ? 'selected' : '' ?>>AL</option>
                    <option value="AP" <?= ($uf == 'AP') ? 'selected' : '' ?>>AP</option>
                    <option value="AM" <?= ($uf == 'AM') ? 'selected' : '' ?>>AM</option>
                    <option value="BA" <?= ($uf == 'BA') ? 'selected' : '' ?>>BA</option>
                    <option value="CE" <?= ($uf == 'CE') ? 'selected' : '' ?>>CE</option>
                    <option value="DF" <?= ($uf == 'DF') ? 'selected' : '' ?>>DF</option>
                    <option value="ES" <?= ($uf == 'ES') ? 'selected' : '' ?>>ES</option>
                    <option value="GO" <?= ($uf == 'GO') ? 'selected' : '' ?>>GO</option>
                    <option value="MA" <?= ($uf == 'MA') ? 'selected' : '' ?>>MA</option>
                    <option value="MT" <?= ($uf == 'MT') ? 'selected' : '' ?>>MT</option>
                    <option value="MS" <?= ($uf == 'MS') ? 'selected' : '' ?>>MS</option>
                    <option value="MG" <?= ($uf == 'MG') ? 'selected' : '' ?>>MG</option>
                    <option value="PA" <?= ($uf == 'PA') ? 'selected' : '' ?>>PA</option>
                    <option value="PB" <?= ($uf == 'PB') ? 'selected' : '' ?>>PB</option>
                    <option value="PR" <?= ($uf == 'PR') ? 'selected' : '' ?>>PR</option>
                    <option value="PE" <?= ($uf == 'PE') ? 'selected' : '' ?>>PE</option>
                    <option value="PI" <?= ($uf == 'PI') ? 'selected' : '' ?>>PI</option>
                    <option value="RJ" <?= ($uf == 'RJ') ? 'selected' : '' ?>>RJ</option>
                    <option value="RN" <?= ($uf == 'RN') ? 'selected' : '' ?>>RN</option>
                    <option value="RS" <?= ($uf == 'RS') ? 'selected' : '' ?>>RS</option>
                    <option value="RO" <?= ($uf == 'RO') ? 'selected' : '' ?>>RO</option>
                    <option value="RR" <?= ($uf == 'RR') ? 'selected' : '' ?>>RR</option>
                    <option value="SC" <?= ($uf == 'SC') ? 'selected' : '' ?>>SC</option>
                    <option value="SP" <?= ($uf == 'SP') ? 'selected' : '' ?>>SP</option>
                    <option value="SE" <?= ($uf == 'SE') ? 'selected' : '' ?>>SE</option>
                    <option value="TO" <?= ($uf == 'TO') ? 'selected' : '' ?>>TO</option>
                  </select>
                </div>

                <div class="col-6 col-sm-4 col-lg-3">
                  <label class="form-label" for="categoria">
                    Categoria <span class="required-mark">*</span>
                  </label>
                  <input class="form-control" type="text" name="categoria" id="categoria" required value="<?= $categoriaSafe ?>">
                </div>

                <div class="col-12 col-sm-4 col-lg-3">
                  <label class="form-label" for="pontos">
                    Pontos na CNH
                  </label>
                  <input class="form-control" type="text" name="pontos" id="pontos" maxlength="3" value="<?= $pontosSafe ?>">
                </div>

                <div class="col-12 col-sm-6 col-lg-4">
                  <label class="form-label" for="consulta">
                    Consulta ao DETRAN <span class="required-mark">*</span>
                  </label>
                  <input class="form-control" type="date" name="consulta" id="consulta" required value="<?= $consulta1Safe ?>">
                </div>

                <div class="col-12 col-sm-6 col-lg-5">
                  <label class="form-label" for="suspensa">
                    CNH Suspensa? <span class="required-mark">*</span>
                  </label>
                  <select name="suspensa" id="suspensa" class="form-select" required>
                    <option value="0" <?= ($suspensa == '0') ? 'selected' : '' ?>>Não</option>
                    <option value="1" <?= ($suspensa == '1') ? 'selected' : '' ?>>Sim</option>
                  </select>
                </div>
                <div class="col-12 col-md-6">
                  <label class="form-label" for="documento">
                    Número do Documento
                  </label>

                  <input
                    class="form-control"
                    type="text"
                    name="documento"
                    id="documento"
                    maxlength="100"
                    placeholder="RG, CPF, Carteira de Trabalho, etc."
                    value="<?= $documentoSafe ?>">
                </div>
              </div>
            </div>
          </div>

          <!-- Seção 3: Anexo e Ações -->
          <div class="card card-custom">
            <div class="card-body p-4">
              <div class="section-title">
                <i class="fas fa-paperclip text-warning"></i> Anexo e Confirmação
              </div>

              <div class="row g-3 align-items-end">
                <div class="col-12 col-lg-6">
                  <label class="form-label" for="arquivo">
                    Anexar Nova Habilitação
                  </label>
                  <input class="form-control" type="file" name="arquivo" id="arquivo" accept=".jpg, .jpeg, .png, .gif, .pdf">
                  <div class="form-text text-muted">
                    Formatos aceitos: JPG, PNG, GIF ou PDF.
                  </div>
                </div>

                <?php if (!empty($href)): ?>
                  <div class="col-12 col-lg-6">
                    <div class="d-flex flex-wrap align-items-center gap-2 p-2 rounded-3 bg-light border">
                      <span class="small fw-semibold text-secondary me-1">
                        <i class="fas fa-file-alt me-1"></i>Arquivo atual:
                      </span>
                      <a href="<?= $hrefSafe ?>" target="_blank" class="btn btn-outline-secondary btn-file-action" title="Baixar Último Arquivo" download>
                        <span class="material-symbols-outlined">download</span>
                        Baixar
                      </a>
                      <!-- <a href="./apagararqcnh.php?id=<?= $idSafe ?>&mat_autor=<?= $matriculaAutorSafe ?>" target="_blank" class="btn btn-outline-danger btn-file-action" title="Apagar Último Arquivo" onclick="return confirm('Deseja realmente apagar o último arquivo anexado desta CNH?');">
                        <span class="material-symbols-outlined">delete_forever</span>
                        Apagar
                      </a> -->
                    </div>
                  </div>
                <?php endif; ?>
              </div>

              <div class="mt-4 pt-3 border-top d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <span class="small text-danger fw-semibold">
                  <span class="required-mark">*</span> Campos obrigatórios
                </span>

                <div class="d-flex flex-wrap gap-3">
                  <a class="btn btn-outline-danger btn-action" href="./listagemgeralcondutores.php">
                    <i class="fas fa-times"></i> Cancelar edição
                  </a>
                  <button class="btn btn-success btn-action" type="submit">
                    <i class="fas fa-check"></i> Confirmar edição
                  </button>
                </div>
              </div>
            </div>
          </div>

        </form>
      </div>
    </main>

    <footer class="py-4 bg-white border-top mt-auto">
      <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
          <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
        </div>
      </div>
    </footer>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>
    $(document).ready(function() {
      $('#cnh').mask('00000000000', {
        reverse: true
      });
      $('#pontos').mask('000', {
        reverse: true
      });

      $("#nome, #categoria").on("input", function() {
        $(this).val($(this).val().toUpperCase());
      });
    });
  </script>

</body>

</html>
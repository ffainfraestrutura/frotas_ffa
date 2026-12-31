<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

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

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoAtividade($valor)
{
 return $valor;
}

$matSupEsc = addslashes((string)$matricula);
$tecnicosOpcoes = [];

$sql3 = "SELECT DISTINCT a.matricula, b.nome
         FROM bdcorp.tbusuario a
         JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
         JOIN bdcorp.tbsupervisor c ON a.idtbsupervisor = c.idtbsupervisor
         WHERE a.perfil = 0
           AND c.matricula = '$matSupEsc'
         ORDER BY b.nome";

$resultado3 = app_query($sql3) or die(app_db_error());
while ($row3 = app_fetch_array($resultado3)) {
    if (!is_array($row3)) {
        continue;
    }
    $mattecf = trim(normalizarTextoAtividade($row3['matricula'] ?? ($row3[0] ?? '')));
    $nometec = trim(normalizarTextoAtividade($row3['nome'] ?? ($row3[1] ?? '')));
    if ($mattecf !== '') {
        $tecnicosOpcoes[] = [
            'matricula' => $mattecf,
            'nome'      => $nometec,
        ];
    }
}

if (isset($conexao)) {
    app_db_close($conexao);
}

$nomeSupSafe = htmlspecialchars(normalizarTextoAtividade($nome), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Atividades Complementares" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Atividades Complementares | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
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
      max-width: 1100px;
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
      gap: 0.45rem;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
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
                <i class="fas fa-clipboard-check me-2"></i>Atividades Complementares
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                SUP: <strong><?= $nomeSupSafe ?></strong>
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-users text-primary me-1"></i>
                Técnicos: <strong><?= count($tecnicosOpcoes) ?></strong>
              </span>
            </div>
          </div>

          <!-- Card do Formulário -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4">
              <form action="./control/atividadecomplementarclarosup.php" method="post" onsubmit="return validarAtividadeComplementar();">
                <div class="row g-3 pb-3 mb-3 border-bottom">
                  <div class="col-12 col-md-6">
                    <label class="form-label" for="selecttecnico">Técnico</label>
                    <select class="form-select mobile-touch-input" name="tecnico" id="selecttecnico">
                      <option value="">Selecione o técnico</option>
                      <?php foreach ($tecnicosOpcoes as $tecOpt): ?>
                        <option value="<?= htmlspecialchars($tecOpt['matricula'], ENT_QUOTES, 'UTF-8') ?>">
                          <?= htmlspecialchars($tecOpt['nome'], ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                </div>

                <div class="row g-3 pb-3 mb-3 border-bottom">
                  <div class="col-12 col-sm-6 col-lg-5">
                    <label class="form-label" for="endereco1">
                      Rua <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="text" name="endereco1" id="endereco1" required />
                  </div>

                  <div class="col-6 col-sm-3 col-lg-2">
                    <label class="form-label" for="numero">
                      N° <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="number" name="numero" id="numero" required />
                  </div>

                  <div class="col-6 col-sm-3 col-lg-5">
                    <label class="form-label" for="bairro">
                      Bairro <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="text" name="bairro" id="bairro" required />
                  </div>

                  <div class="col-12 col-sm-8 col-lg-8">
                    <label class="form-label" for="cidade">Cidade</label>
                    <input class="form-control mobile-touch-input" type="text" name="cidade" id="cidade" />
                  </div>

                  <div class="col-12 col-sm-4 col-lg-4">
                    <label class="form-label" for="estado">Estado</label>
                    <input class="form-control mobile-touch-input" type="text" name="estado" id="estado" maxlength="2" placeholder="Ex.: RJ" />
                  </div>
                </div>

                <div class="row g-3 align-items-end">
                  <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label" for="data">
                      Data <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="date" name="data" id="data" required />
                  </div>

                  <div class="col-12 col-sm-6 col-lg-3">
                    <label class="form-label" for="hora">
                      Hora <span class="text-danger">*</span>
                    </label>
                    <input class="form-control mobile-touch-input" type="time" name="hora" id="hora" required />
                  </div>

                  <div class="col-12 col-lg-6">
                    <label class="form-label" for="motivo1">Motivo</label>
                    <input class="form-control mobile-touch-input" type="text" name="motivo1" id="motivo1" />
                  </div>
                </div>

                <div class="mt-4">
                  <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="meuBotao">
                    <i class="fas fa-check"></i>
                    <span>Confirmar</span>
                  </button>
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

  <script>
    let atividadeEnviada = false;

    function validarAtividadeComplementar() {
      if (atividadeEnviada) return false;
      const btn = document.getElementById('meuBotao');
      if (btn) {
        btn.disabled = true;
      }
      atividadeEnviada = true;
      return true;
    }
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>
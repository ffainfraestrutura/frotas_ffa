<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;
$filial = $_SESSION['filial'] ?? '';

if ($perfil === null || $perfil === '') {
    echo "<script>alert('Você deve logar para ter acesso');window.location='../index.php';</script>";
    exit;
}

require_once __DIR__ . '/../config/database.php';
header("Content-type: text/html; charset=utf-8");

function normalizarTextoManual($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = (string) $valor;

    // Se já for UTF-8 válido, não converte novamente.
    if (mb_check_encoding($texto, 'UTF-8')) {
        return $texto;
    }

    // Caso contrário, tenta converter de Windows-1252.
    return mb_convert_encoding($texto, 'UTF-8', 'Windows-1252');
}

$nivel_acesso = (int)$perfil;
$busca = isset($_GET['busca']) ? trim((string)$_GET['busca']) : '';
$filtro_nivel = (isset($_GET['nivel']) && $_GET['nivel'] !== '') ? (int)$_GET['nivel'] : null;

$sql = 'SELECT * FROM bdfrota.tbajuda WHERE nivel_acesso <= :nivel_acesso';
if ($filtro_nivel !== null && $filtro_nivel <= $nivel_acesso) {
    $sql .= ' AND nivel_acesso = :filtro_nivel';
} else {
    $filtro_nivel = null;
}
if ($busca !== '') {
    $sql .= ' AND (titulo LIKE :busca_titulo OR descricao LIKE :busca_descricao)';
}
$sql .= ' ORDER BY nivel_acesso DESC, titulo ASC';

$pdo = app_db('FROTAS');
$stmt = app_prepare_strict($pdo, $sql);
$stmt->bindValue(':nivel_acesso', $nivel_acesso, PDO::PARAM_INT);
if ($filtro_nivel !== null) {
    $stmt->bindValue(':filtro_nivel', $filtro_nivel, PDO::PARAM_INT);
}
if ($busca !== '') {
    $termoBusca = '%' . $busca . '%';
    $stmt->bindValue(':busca_titulo', $termoBusca, PDO::PARAM_STR);
    $stmt->bindValue(':busca_descricao', $termoBusca, PDO::PARAM_STR);
}
app_stmt_execute($stmt);
$manuais = $stmt->fetchAll(PDO::FETCH_ASSOC);

$niveis = [
    0 => 'Técnico',
    1 => 'Supervisor',
    2 => 'Coordenador',
    3 => 'Gerente',
    4 => 'Frota',
];

$nomeUsuarioExibicao = normalizarTextoManual($nome);
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Manuais de Ajuda" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="<?= htmlspecialchars(app_asset_url('images/favicon.png'), ENT_QUOTES, 'UTF-8') ?>" />
  <title>Manuais de Ajuda | Portal FFA</title>
  <link href="<?= htmlspecialchars(app_asset_url('css/styles.css'), ENT_QUOTES, 'UTF-8') ?>" rel="stylesheet" />
  <script src="<?= htmlspecialchars(app_required_url('FONTAWESOME_JS_URL'), ENT_QUOTES, 'UTF-8') ?>" crossorigin="anonymous"></script>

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

    .manual-card {
      width: 100%;
      height: 100%;
      border: 1px solid #e2e8f0;
      border-radius: 12px;
      box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
      background-color: #ffffff;
      display: flex;
      flex-direction: column;
      transition: transform 0.15s ease, box-shadow 0.15s ease;
    }

    .manual-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 14px rgba(15, 23, 42, 0.09);
    }

    .manual-desc {
      color: #64748b;
      font-size: 0.875rem;
      line-height: 1.5;
      display: -webkit-box;
      -webkit-line-clamp: 3;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    .form-label {
      font-weight: 600;
      font-size: 0.85rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.9rem;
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

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .filter-actions .btn {
        width: 100%;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

  <?php include "../menu.php"; ?>

  <div id="layoutSidenav_content">
    <main class="mb-4">
      <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
        <div class="page-wrapper">

          <!-- Cabeçalho -->
          <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
            <div>
              <h1 class="h3 mb-1 fw-bold">
                <i class="fas fa-book-open me-2"></i>Manuais de Ajuda ao Sistema de Frota
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Consulte guias e documentos disponíveis para o seu perfil de acesso.
              </p>
            </div>
            <div>
              <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                <i class="fas fa-book text-primary me-1"></i>
                <?= count($manuais) ?> manual(is)
              </span>
            </div>
          </div>

          <!-- Card de Busca e Filtros -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-body p-3 p-md-4">
              <form method="GET" class="row g-3 align-items-end">
                <div class="col-12 col-md-7 col-lg-8">
                  <label class="form-label" for="busca">Buscar por título ou descrição</label>
                  <input type="text"
                         id="busca"
                         name="busca"
                         class="form-control mobile-touch-input"
                         placeholder="Digite para buscar..."
                         value="<?= htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') ?>">
                </div>

                <div class="col-12 col-md-5 col-lg-4">
                  <div class="d-flex flex-column flex-sm-row gap-2 filter-actions">
                    <button type="submit" class="btn btn-primary mobile-touch-btn px-3 flex-fill">
                      <i class="fas fa-search"></i> Buscar
                    </button>
                    <a href="?" class="btn btn-outline-secondary mobile-touch-btn px-3 flex-fill">
                      <i class="fas fa-times"></i> Limpar
                    </a>
                  </div>
                </div>
              </form>

              <?php if ($busca !== '' || $filtro_nivel !== null): ?>
                <?php
                $filtrosAtivos = [];
                if ($busca !== '') {
                    $filtrosAtivos[] = 'busca: "' . htmlspecialchars($busca, ENT_QUOTES, 'UTF-8') . '"';
                }
                if ($filtro_nivel !== null && isset($niveis[$filtro_nivel])) {
                    $filtrosAtivos[] = 'nível: ' . htmlspecialchars($niveis[$filtro_nivel], ENT_QUOTES, 'UTF-8');
                }
                ?>
                <div class="mt-3 pt-2 border-top small text-muted">
                  <i class="fas fa-info-circle me-1"></i>
                  Filtrando por <?= implode(' e ', $filtrosAtivos) ?> &mdash;
                  <strong><?= count($manuais) ?></strong> manual(is) encontrado(s).
                </div>
              <?php endif; ?>
            </div>
          </div>

          <!-- Cards de Manuais -->
          <div class="row g-3 g-md-4">
            <?php if (empty($manuais)): ?>
              <div class="col-12">
                <div class="card card-custom">
                  <div class="card-body p-5 text-center text-muted">
                    <i class="fas fa-book fa-3x mb-3 opacity-50"></i>
                    <p class="mb-3 fw-medium">
                      <?php if ($busca !== '' || $filtro_nivel !== null): ?>
                        Nenhum manual encontrado com os filtros aplicados.
                      <?php else: ?>
                        Nenhum manual disponível para o seu nível de acesso.
                      <?php endif; ?>
                    </p>
                    <?php if ($busca !== '' || $filtro_nivel !== null): ?>
                      <a href="?" class="btn btn-secondary mobile-touch-btn px-4">
                        <i class="fas fa-times"></i> Limpar filtros
                      </a>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            <?php else: ?>
              <?php foreach ($manuais as $manual): ?>
                <?php
                $titulo = htmlspecialchars(normalizarTextoManual($manual['titulo'] ?? 'Sem título'), ENT_QUOTES, 'UTF-8');
                $descricao = htmlspecialchars(normalizarTextoManual($manual['descricao'] ?? 'Sem descrição'), ENT_QUOTES, 'UTF-8');
                $urlPdfRaw = trim((string)($manual['url_pdf'] ?? ''));
                $urlPdfResolvida = ($urlPdfRaw !== '' && $urlPdfRaw !== '#' && !preg_match('~^https?://~i', $urlPdfRaw))
                    ? app_document_url($urlPdfRaw)
                    : $urlPdfRaw;
                $temPdf = ($urlPdfResolvida !== '' && $urlPdfResolvida !== '#');
                $urlPdfSafe = htmlspecialchars($urlPdfResolvida, ENT_QUOTES, 'UTF-8');
                $nivel = isset($manual['nivel_acesso']) ? (int)$manual['nivel_acesso'] : 1;
                $nivel_texto = htmlspecialchars($niveis[$nivel] ?? "Nível $nivel", ENT_QUOTES, 'UTF-8');
                ?>
                <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
                  <div class="manual-card">
                    <div class="card-body p-3 p-md-4 flex-grow-1 d-flex flex-column">
                      <h3 class="h6 fw-bold text-dark mb-2"><?= $titulo ?></h3>
                      <p class="manual-desc mb-3 flex-grow-1"><?= $descricao ?></p>

                      <div class="mb-2">
                        <span class="badge bg-light text-dark border px-2 py-1 small">
                          <i class="fas fa-user-shield me-1 text-primary"></i><?= $nivel_texto ?>
                        </span>
                      </div>

                      <?php if ($temPdf): ?>
                        <div class="d-flex align-items-center small text-secondary bg-light border rounded px-2 py-1 mt-1">
                          <i class="fas fa-file-pdf text-danger me-2"></i>
                          <span>Documento PDF disponível</span>
                        </div>
                      <?php endif; ?>
                    </div>

                    <div class="px-3 py-3 bg-light border-top" style="border-bottom-left-radius: 12px; border-bottom-right-radius: 12px;">
                      <?php if ($temPdf): ?>
                        <a href="<?= $urlPdfSafe ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary mobile-touch-btn w-100">
                          <i class="fas fa-external-link-alt"></i>
                          <span>Abrir PDF</span>
                        </a>
                      <?php else: ?>
                        <div class="text-center small text-muted fst-italic py-2">
                          Sem documento disponível
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                </div>
              <?php endforeach; ?>
            <?php endif; ?>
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

  <script src="<?= htmlspecialchars(app_required_url('BOOTSTRAP_JS_URL'), ENT_QUOTES, 'UTF-8') ?>"
      crossorigin="anonymous"></script>
  <script src="<?= htmlspecialchars(app_asset_url('js/scripts.js'), ENT_QUOTES, 'UTF-8') ?>"></script>
</body>

</html>
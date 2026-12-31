<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? null;

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$idpedidotec = $_POST['idpedidotec'] ?? null;
$valdesc = $_POST['valdesc'] ?? null;
$id = $_POST['id'] ?? null;

include "conecta.php";
include_once "./func/log.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoPolitica($valor)
{
 return $valor;
}

$idpedidotecSafe = htmlspecialchars((string)($idpedidotec ?? ''), ENT_QUOTES, 'UTF-8');
$valdescSafe = htmlspecialchars((string)($valdesc ?? ''), ENT_QUOTES, 'UTF-8');
$idSafe = htmlspecialchars((string)($id ?? ''), ENT_QUOTES, 'UTF-8');
$matriculaSafe = htmlspecialchars((string)($matricula ?? ''), ENT_QUOTES, 'UTF-8');
$nomeExibicao = htmlspecialchars(normalizarTextoPolitica($nome), ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <meta name="description" content="FFA Infraestrutura - Política de Utilização da Frota de Veículos" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="src/images/favicon.png" />
  <title>Política de Utilização da Frota | Portal FFA</title>
  <link href="src/css/styles.css" rel="stylesheet" />
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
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

    .policy-content h2 {
      font-size: 1.15rem;
      font-weight: 700;
      color: #1e293b;
      margin-top: 1.5rem;
      margin-bottom: 0.6rem;
      padding-bottom: 0.3rem;
      border-bottom: 1px solid #e2e8f0;
    }

    .policy-content h3 {
      font-size: 1rem;
      font-weight: 700;
      color: #334155;
      margin-top: 1.1rem;
      margin-bottom: 0.45rem;
    }

    .policy-content p,
    .policy-content li {
      color: #334155;
      font-size: 0.95rem;
      line-height: 1.6;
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

      .policy-actions .btn {
        width: 100%;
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
                <i class="fas fa-file-signature me-2"></i>Política de Utilização da Frota de Veículos
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                Leia atentamente as diretrizes e registre seu aceite com foto/anexo ou recusa.
              </p>
            </div>
            <?php if ($nomeExibicao !== ''): ?>
              <div>
                <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                  <i class="fas fa-user text-primary me-1"></i><?= $nomeExibicao ?>
                </span>
              </div>
            <?php endif; ?>
          </div>

          <!-- Texto da Política e Aceite -->
          <div class="card card-custom mb-3 mb-md-4">
            <div class="card-body p-3 p-md-4 policy-content">
              <h2>1. OBJETIVO</h2>
              <p>Estabelecer critérios e diretrizes a fim de disciplinar à utilização da frota de veículos por colaboradores da FFA Infraestrutura e Serviços e prestadores de serviços, visando assegurar a sua correta utilização.</p>

              <h2>2. CAMPO DE APLICAÇÃO</h2>
              <p>Essa política se aplica a todos os colaboradores e prestadores de serviço da FFA Infraestrutura e Serviços que utilizam a frota de veículos da empresa.</p>

              <h2>3. DEFINIÇÕES</h2>
              <p><strong>Frota de Veículos:</strong> Conjunto de veículos próprios e/ou contratados pela FFA Infraestrutura e Serviços, utilizados para atender às necessidades da empresa.</p>
              <p><strong>Veículos Locados:</strong> Veículos locados junto a empresas especializadas em locação de veículos.</p>
              <p><strong>Veículos Agregados:</strong> Veículos locados de pessoa física, normalmente o próprio colaborador, utilizado por este para execução de suas atividades laborais.</p>

              <h3>3.1. Símbolos e Abreviaturas</h3>
              <ul>
                <li><strong>CNH:</strong> Carteira Nacional de Habilitação</li>
                <li><strong>DETRAN:</strong> Departamento Estadual de Trânsito</li>
              </ul>

              <h2>4. FISCALIZAÇÃO</h2>
              <p>A área de Frota deve fiscalizar, aleatoriamente, o uso da frota de veículos da empresa, seja através de vistorias presenciais ou fazendo uso de relatórios e ferramentas de monitoramento remoto.</p>
              <p>Sempre que for constatada alguma irregularidade, a área de Frota notificará o gestor responsável para que sejam tomadas as medidas administrativas cabíveis.</p>

              <h2>5. NORMAS DE UTILIZAÇÃO DOS VEÍCULOS</h2>

              <h3>5.1. Uso Exclusivo em Serviço</h3>
              <p>Os veículos devem ser utilizados exclusivamente para o desempenho de atividades laborais, dentro dos horários e locais autorizados.</p>
              <p>É terminantemente proibido o uso dos veículos para fins pessoais ou quaisquer outras finalidades não autorizadas pela FFA Infraestrutura e Serviços.</p>
              <p>Qualquer desvio de uso será considerado falta gravíssima, acarretando medidas disciplinares cabíveis, incluindo demissão por justa causa para os casos mais graves.</p>

              <h3>5.2. Autorização para Conduzir Veículos</h3>
              <p>Apenas pessoas autorizadas pela área de Frota podem dirigir os veículos da frota da FFA Infraestrutura e Serviços. É proibido transportar pessoas que não tenham relação direta com a empresa ou com a atividade laboral executada.</p>
              <ul>
                <li>O colaborador deve possuir CNH válida e em conformidade com os requisitos de sua categoria.</li>
                <li>Não ter multas graves ou gravíssimas nos últimos 6 meses.</li>
                <li>Não possuir mais de 20 pontos acumulados na CNH nos últimos 12 meses.</li>
                <li>Estar aprovado em teste de direção prático, caso exigido pela área de Frota.</li>
              </ul>

              <h3>5.3. Comunicação de Danos</h3>
              <p>Qualquer dano no veículo deve ser comunicado imediatamente à área de Frota. Em caso de acidente, o condutor deve registrar um Boletim de Ocorrência e coletar todas as informações necessárias.</p>

              <h3>5.4. Apuração de Responsabilidade de Acidente</h3>
              <p>A responsabilidade pelo acidente será determinada por órgão oficial ou pela área de Frota, com base na análise dos fatos.</p>

              <h3>5.5. Multas de Trânsito</h3>
              <p>O condutor é responsável por qualquer infração de trânsito cometida durante o uso do veículo. A empresa se reserva o direito de descontar os custos de multas e taxas administrativas, se aplicável.</p>

              <h3>5.6. Verificação e Manutenção</h3>
              <p>O colaborador é responsável pelas verificações de manutenção de primeiro nível, como checagem de óleo, pneus, luzes e outros itens essenciais. Anomalias devem ser comunicadas imediatamente à área de Frota.</p>

              <h3>5.7. Direção Defensiva</h3>
              <p>Todos os condutores devem adotar práticas de direção defensiva e cumprir as normas de trânsito. É obrigatório o uso do cinto de segurança por todos os ocupantes do veículo.</p>

              <h3>5.8. Diretrizes de Velocidade</h3>
              <p>Os motoristas devem respeitar os limites de velocidade estabelecidos pelas autoridades de trânsito e seguir as normas locais.</p>

              <h3>5.9. Diretrizes de Utilização do Cartão de Combustível</h3>
              <p>O cartão de combustível deve ser usado exclusivamente para abastecer veículos da empresa. Qualquer uso indevido está sujeito a sanções disciplinares.</p>

              <hr class="my-4" />

              <form method="post" id="deacordo" action="./control/memorando.php" enctype="multipart/form-data">
                <input type="hidden" name="idpedidotec" value="<?= $idpedidotecSafe ?>" />
                <input type="hidden" name="valdesc" value="<?= $valdescSafe ?>" />
                <input type="hidden" name="matricula" value="<?= $matriculaSafe ?>" />

                <div class="d-flex flex-column flex-sm-row align-items-stretch align-items-sm-center gap-3 policy-actions">
                  <label for="inputGroupFile04" class="btn btn-primary mobile-touch-btn px-4 mb-0">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-camera" viewBox="0 0 16 16" aria-hidden="true">
                      <path d="M15 12a1 1 0 0 1-1 1H2a1 1 0 0 1-1-1V6a1 1 0 0 1 1-1h1.172a3 3 0 0 0 2.12-.879l.83-.828A1 1 0 0 1 6.827 3h2.344a1 1 0 0 1 .707.293l.828.828A3 3 0 0 0 12.828 5H14a1 1 0 0 1 1 1v6zM2 4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V6a2 2 0 0 0-2-2h-1.172a2 2 0 0 1-1.414-.586l-.828-.828A2 2 0 0 0 9.172 2H6.828a2 2 0 0 0-1.414.586l-.828.828A2 2 0 0 1 3.172 4H2z" />
                      <path d="M8 11a2.5 2.5 0 1 1 0-5 2.5 2.5 0 0 1 0 5zm0 1a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7zM3 6.5a.5.5 0 1 1-1 0 .5.5 0 0 1 1 0z" />
                    </svg>
                    <span>Assinar digitalmente</span>
                  </label>

                  <input type="file" class="form-control d-none" id="inputGroupFile04" aria-label="Upload" capture="camera" name="arquivo" required />

                  <button class="btn btn-success mobile-touch-btn px-4 d-none" type="submit" id="btnConfirmarAceite">
                    <i class="fas fa-check"></i>
                    <span>Confirmar</span>
                  </button>
                </div>

                <div id="nomeArquivoSelecionado" class="small text-muted mt-2 d-none">
                  <i class="fas fa-paperclip me-1"></i><span></span>
                </div>
              </form>
            </div>
          </div>

          <!-- Card de Recusa -->
          <div class="card card-custom mb-4">
            <div class="card-body p-3 p-md-4 text-center">
              <form method="post" action="./control/semacordo.php" class="d-inline-block w-100 w-sm-auto">
                <input type="hidden" name="idpedidotec" value="<?= $idpedidotecSafe ?>" />
                <input type="hidden" name="valdesc" value="<?= $valdescSafe ?>" />
                <input type="hidden" name="id" value="<?= $idSafe ?>" />
                <button type="submit" class="btn btn-outline-secondary mobile-touch-btn px-4 w-100 w-sm-auto">
                  <i class="fas fa-times"></i>
                  <span>Não aceitar e voltar</span>
                </button>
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

  <?php
  if (isset($conexao)) {
      app_db_close($conexao);
  }
  ?>

  <script>
    $(document).ready(function () {
      const $inputArquivo = $('#inputGroupFile04');
      const $btnConfirmar = $('#btnConfirmarAceite');
      const $infoArquivo = $('#nomeArquivoSelecionado');

      function atualizarEstadoArquivo() {
        const inputEl = $inputArquivo.get(0);
        const temArquivo = Boolean(inputEl && inputEl.value);

        if (temArquivo) {
          $btnConfirmar.removeClass('d-none');
          const nomeArq = (inputEl.files && inputEl.files[0]) ? inputEl.files[0].name : inputEl.value.split('\\').pop().split('/').pop();
          $infoArquivo.removeClass('d-none').find('span').text('Arquivo selecionado: ' + nomeArq);
        } else {
          $btnConfirmar.addClass('d-none');
          $infoArquivo.addClass('d-none').find('span').text('');
        }
      }

      $inputArquivo.on('change input', atualizarEstadoArquivo);
      atualizarEstadoArquivo();
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="src/js/scripts.js"></script>
</body>

</html>
<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['matricula']) || !isset($_SESSION['perfil']) || $_SESSION['perfil'] === '') {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ../index.php');
    exit;
}

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = trim((string)$_SESSION['matricula']);
$perfil = $_SESSION['perfil'];
$tipo = $_SESSION['tipo'] ?? '';

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

include_once "../func/log.php";
include "conecta.php";
header("Content-type: text/html; charset=utf-8");

function normalizarTextoChamado($valor)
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

function escapeSqlChamado($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($connRecurso, $str);
    }
    return addslashes($str);
}

function executarQueryChamado($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaChamado($resultado, $modo = null)
{
    if (!$resultado) {
        return null;
    }
    $params = (new ReflectionFunction('app_fetch_array'))->getNumberOfParameters();
    if ($params >= 2 && $modo !== null) {
        return app_fetch_array($resultado, $modo);
    }
    return app_fetch_array($resultado);
}

$dbLink = $con ?? ($conn ?? null);
$matEsc = escapeSqlChamado($dbLink, $matricula);

$rotuloPerfil = 'Colaborador';
if ((string)$perfil === '0') {
    $rotuloPerfil = 'Técnico';
} elseif ((string)$perfil === '1') {
    $rotuloPerfil = 'Supervisor';
} elseif ((string)$perfil === '2') {
    $rotuloPerfil = 'Coordenador';
}

$placa = '';
$res1 = executarQueryChamado($dbLink, "SELECT placa FROM bdfrota.tbveiculo WHERE matcond = '$matEsc' LIMIT 1");
if ($res1) {
    $row1 = buscarLinhaChamado($res1, defined('PDO::FETCH_BOTH') ? PDO::FETCH_BOTH : null);
    if (is_array($row1)) {
        $placa = trim(normalizarTextoChamado($row1['placa'] ?? ($row1[0] ?? '')));
    }
}

$telefone = '';
$res2 = executarQueryChamado($dbLink, "SELECT telefone FROM bdcorp.tbusuario WHERE matricula = '$matEsc' LIMIT 1");
if ($res2) {
    $row2 = buscarLinhaChamado($res2, defined('PDO::FETCH_BOTH') ? PDO::FETCH_BOTH : null);
    if (is_array($row2)) {
        $telefone = trim(normalizarTextoChamado($row2['telefone'] ?? ($row2[0] ?? '')));
    }
}

$centro = '';
$resCentro = executarQueryChamado($dbLink, "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matEsc' LIMIT 1");
if ($resCentro) {
    $rowCentro = buscarLinhaChamado($resCentro, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null);
    if (is_array($rowCentro)) {
        $centro = trim(normalizarTextoChamado($rowCentro['ccusto'] ?? ($rowCentro[0] ?? '')));
    }
}

$ccustosOpcoes = [];
$sqlCcusto = "SELECT DISTINCT ccusto
              FROM bdcorp.tbfuncionario
              WHERE ccusto <> ''
                AND status = 'Ativo'
                AND ccusto REGEXP '[A-Za-z]'
              ORDER BY ccusto";
$resCcusto = executarQueryChamado($dbLink, $sqlCcusto);
if ($resCcusto) {
    while ($rowC = buscarLinhaChamado($resCcusto, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
        if (!is_array($rowC)) {
            continue;
        }
        $valC = trim(normalizarTextoChamado($rowC['ccusto'] ?? ($rowC[0] ?? '')));
        if ($valC !== '') {
            $ccustosOpcoes[] = $valC;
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
  <meta name="description" content="FFA Infraestrutura - Abrir Chamado" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png" />
  <title>Abrir Chamado | Portal FFA</title>
  <link href="../src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
  <script src="https://code.jquery.com/jquery-3.6.0.min.js" integrity="sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=" crossorigin="anonymous"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

  <style>
    html,
    body {
      background-color: #f4f6f9;
      color: #1e293b;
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
      max-width: 1120px;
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
      font-size: 0.92rem;
      color: #1e293b;
      margin-bottom: 0.35rem;
    }

    .mobile-touch-input {
      min-height: 44px;
      font-size: 0.92rem;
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

    .orientacao-box {
      background-color: #f8fafc;
      border: 1px solid #cbd5e1;
      border-radius: 8px;
      padding: 0.9rem 1rem;
      font-size: 0.88rem;
      line-height: 1.5;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .mobile-touch-btn {
        width: 100%;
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
                <i class="fas fa-tools me-2"></i>Abrir Chamado
              </h1>
              <p class="mb-0 text-light opacity-75 small">
                <?= htmlspecialchars($rotuloPerfil . ': ' . normalizarTextoChamado($nome), ENT_QUOTES, 'UTF-8') ?>
                <?php if ($matricula !== ''): ?>
                  · Matrícula <?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>
                <?php endif; ?>
              </p>
            </div>
          </div>

          <!-- Card Formulário -->
          <div class="card card-custom mb-4">
            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
              <i class="fas fa-clipboard-list me-2 text-primary"></i>Dados do Chamado
            </div>

            <div class="card-body p-3 p-md-4">
              <form action="./control/abrirchamado.php" method="post" enctype="multipart/form-data" id="formChamado">
                <input type="hidden" name="nome" value="<?= htmlspecialchars(normalizarTextoChamado($nome), ENT_QUOTES, 'UTF-8') ?>" />
                <input type="hidden" name="matricula" value="<?= htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>" />

                <div class="row g-3">
                  <div class="col-12 col-md-4">
                    <label class="form-label" for="telefone">
                      Celular para contato <span class="text-danger">*</span>
                    </label>
                    <input
                      class="form-control mobile-touch-input"
                      type="text"
                      name="telefone"
                      id="telefone"
                      required
                      placeholder="(00) 00000-0000"
                      value="<?= htmlspecialchars($telefone, ENT_QUOTES, 'UTF-8') ?>"
                    />
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="placa">
                      Placa <span class="text-danger">*</span>
                    </label>
                    <input
                      class="form-control mobile-touch-input text-uppercase"
                      type="text"
                      name="placa"
                      id="placa"
                      required
                      placeholder="Informe a Placa"
                      value="<?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8') ?>"
                    />
                  </div>

                  <div class="col-12 col-sm-6 col-md-4">
                    <label class="form-label" for="hodometro">
                      Hodômetro <span class="text-danger">*</span>
                    </label>
                    <input
                      class="form-control mobile-touch-input"
                      type="text"
                      name="hodometro"
                      id="hodometro"
                      required
                      placeholder="Km do Hodômetro"
                      maxlength="8"
                    />
                  </div>

                  <div class="col-12 col-md-6">
                    <label class="form-label" for="ccusto">Centro de Custo</label>
                    <select class="form-select mobile-touch-input" id="ccusto" name="ccusto">
                      <?php foreach ($ccustosOpcoes as $ccOpt): ?>
                        <?php $selCc = ($centro !== '' && $centro === $ccOpt) ? 'selected' : ''; ?>
                        <option value="<?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>" <?= $selCc ?>>
                          <?= htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                  </div>

                  <div class="col-12 col-md-6">
                    <label class="form-label" for="tipochamado">
                      Tipo de chamado <span class="text-danger">*</span>
                    </label>
                    <select class="form-select mobile-touch-input" id="tipochamado" name="tipochamado" required>
                      <option value="">Tipo de chamado...</option>
                      <option value="Comunicado de Sinistro">Comunicado de Sinistro / Roubo / Furto</option>
                      <option value="Solicitação de Manutenção Preventiva">Solicitação de Manutenção Preventiva</option>
                      <option value="Solicitação de Manutenção Corretiva">Solicitação de Manutenção Corretiva</option>
                      <option value="Solicitação de Troca de Pneu">Solicitação de Troca de Pneu</option>
                      <option value="Solicitação de Guincho">Solicitação de Guincho</option>
                    </select>
                  </div>
                </div>

                <!-- Sinistro -->
                <div id="tiposinistrod" class="mt-3 d-none">
                  <label class="form-label" for="tiposinistro">Tipo de sinistro</label>
                  <select class="form-select mobile-touch-input" id="tiposinistro" name="tiposinistro">
                    <option value="">Tipo de sinistro...</option>
                    <option value="ROUBO/FURTO">ROUBO/FURTO</option>
                    <option value="COLISÃO">COLISÃO</option>
                  </select>
                </div>

                <div id="orientacao" class="mt-3 d-none">
                  <div class="orientacao-box mb-2">
                    <div class="fw-bold mb-1">Orientações relacionadas ao sinistro: <span class="text-danger">*</span></div>
                    <ul class="mb-0 ps-3">
                      <li>Todo sinistro deve ser comunicado à frota imediatamente.</li>
                      <li>É imprescindível a abertura do Boletim de Ocorrência ou E-BRAT nas primeiras 12 horas do sinistro.</li>
                      <li>Toda a documentação deve ser enviada à Frota imediatamente.</li>
                      <li>O colaborador deve comparecer à frota imediatamente.</li>
                    </ul>
                  </div>
                  <div class="form-check">
                    <input class="form-check-input" type="checkbox" value="sim" id="corientesini" name="corientesini" />
                    <label class="form-check-label fw-semibold" for="corientesini">Ciente</label>
                  </div>
                </div>

                <!-- Preventiva -->
                <div id="manuprevd" class="mt-3 d-none">
                  <label class="form-label" for="manuprev">Manutenção preventiva</label>
                  <select class="form-select mobile-touch-input" id="manuprev" name="manuprev">
                    <option value="">Tipo de revisão...</option>
                    <option value="REVISÃO DE 10.000">REVISÃO DE 10.000</option>
                    <option value="REVISÃO DE 20.000">REVISÃO DE 20.000</option>
                    <option value="REVISÃO DE 30.000">REVISÃO DE 30.000</option>
                    <option value="REVISÃO DE 40.000">REVISÃO DE 40.000</option>
                    <option value="REVISÃO DE 50.000">REVISÃO DE 50.000</option>
                    <option value="REVISÃO DE 60.000">REVISÃO DE 60.000</option>
                    <option value="REVISÃO DE 70.000">REVISÃO DE 70.000</option>
                    <option value="REVISÃO DE 80.000">REVISÃO DE 80.000</option>
                    <option value="REVISÃO DE 90.000">REVISÃO DE 90.000</option>
                    <option value="REVISÃO DE 100.000">REVISÃO DE 100.000</option>
                  </select>
                </div>

                <div id="prevcord" class="mt-3 d-none">
                  <label class="form-label" for="prevcor">Além da revisão preventiva, há solicitação de manutenção corretiva?</label>
                  <select class="form-select mobile-touch-input" id="prevcor" name="prevcor">
                    <option value="">Escolha</option>
                    <option value="Sim">Sim</option>
                    <option value="Não">Não</option>
                  </select>
                </div>

                <!-- Corretiva -->
                <div id="manucord" class="mt-3 d-none">
                  <label class="form-label" for="manucor">Descrição da manutenção</label>
                  <input class="form-control mobile-touch-input" type="text" name="manucor" id="manucor" placeholder="Descreva a manutenção..." />
                </div>

                <!-- Guincho -->
                <div id="guincho" class="mt-3 d-none">
                  <label class="form-label" for="enderecog">
                    Endereço <span class="text-danger">*</span>
                  </label>
                  <input class="form-control mobile-touch-input" type="text" name="enderecog" id="enderecog" placeholder="Informe o endereço" />
                </div>

                <!-- Fotos -->
                <div class="mt-3">
                  <label class="form-label" for="fotos">
                    Anexar fotos (mínimo 1, máximo 3) <span class="text-danger">*</span>
                  </label>
                  <div id="fotos-container">
                    <div class="input-group mb-2">
                      <input class="form-control mobile-touch-input" type="file" name="fotos[]" accept="image/*" required />
                    </div>
                  </div>
                  <button type="button" id="add-foto-btn" class="btn btn-secondary btn-sm mobile-touch-btn px-3">
                    <i class="fas fa-plus"></i>
                    <span>Adicionar mais fotos</span>
                  </button>
                </div>

                <!-- Observação -->
                <div id="observacao-box" class="mt-3">
                  <label class="form-label" for="observacao">Observação</label>
                  <textarea rows="5" class="form-control" name="observacao" id="observacao" placeholder="Digite aqui qualquer observação adicional"></textarea>
                </div>

                <!-- Botão Confirmar -->
                <div class="mt-4 text-center d-none" id="botao">
                  <button class="btn btn-success mobile-touch-btn px-5" type="submit" id="btnConfirmarChamado">
                    <i class="fas fa-check"></i>
                    <span>Confirmar</span>
                  </button>
                </div>

                <div class="mt-4 pt-2 border-top small text-muted">
                  <p class="mb-1"><span class="text-danger fw-bold">*</span> Campos obrigatórios.</p>
                  <p class="mb-0">
                    <i class="fas fa-info-circle me-1"></i>
                    Preencha os campos obrigatórios e anexe pelo menos uma foto para habilitar o botão <strong>Confirmar</strong>.
                  </p>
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
        $('#telefone').mask('(00) 00000-0000');

        $('#placa').mask('AAA0U00', {
          translation: {
            'A': { pattern: /[A-Za-z]/ },
            'U': { pattern: /[A-Za-z0-9]/ }
          },
          onKeyPress: function (value, e, field, options) {
            e.currentTarget.value = value.toUpperCase();
            const val = value.replace(/[^\w]/g, '');
            const isNumeric = val.length > 4 && !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            const mask = isNumeric ? 'AAA-0000' : 'AAA 0U00';
            $(field).mask(mask, options);
          }
        });
      }

      $('#add-foto-btn').on('click', function () {
        const totalFotos = $('#fotos-container input[type="file"]').length;
        if (totalFotos < 3) {
          const novoCampoFoto = `
            <div class="input-group mb-2">
              <input class="form-control mobile-touch-input" type="file" name="fotos[]" accept="image/*" />
              <button type="button" class="btn btn-danger mobile-touch-btn remove-foto-btn px-3">Remover</button>
            </div>
          `;
          $('#fotos-container').append(novoCampoFoto);
        }

        if ($('#fotos-container input[type="file"]').length >= 3) {
          $('#add-foto-btn').hide();
        }
        atualizarEstadoFormulario();
      });

      $('#fotos-container').on('click', '.remove-foto-btn', function () {
        $(this).closest('.input-group').remove();
        $('#add-foto-btn').show();
        atualizarEstadoFormulario();
      });

      function possuiFotoAnexada() {
        let temFoto = false;
        $('#fotos-container input[type="file"]').each(function () {
          if (this.files && this.files.length > 0) {
            temFoto = true;
            return false;
          }
        });
        return temFoto;
      }

      function atualizarEstadoFormulario() {
        const tipoChamado = $('#tipochamado').val();
        const telefone = ($('#telefone').val() || '').trim();
        const placa = ($('#placa').val() || '').trim();
        const hodometro = ($('#hodometro').val() || '').trim();
        const temFoto = possuiFotoAnexada();
        const camposBasicosOk = Boolean(telefone && placa && hodometro && tipoChamado && temFoto);

        $('#tiposinistrod, #orientacao, #manuprevd, #prevcord, #manucord, #guincho').addClass('d-none');
        $('#enderecog').prop('required', false);

        let especificoOk = false;

        if (tipoChamado === 'Comunicado de Sinistro') {
          $('#tiposinistrod, #orientacao').removeClass('d-none');
          especificoOk = $('#corientesini').is(':checked');
        } else if (tipoChamado === 'Solicitação de Manutenção Preventiva') {
          $('#manuprevd, #prevcord').removeClass('d-none');
          if ($('#prevcor').val() === 'Sim') {
            $('#manucord').removeClass('d-none');
          }
          especificoOk = true;
        } else if (tipoChamado === 'Solicitação de Manutenção Corretiva' || tipoChamado === 'Solicitação de Troca de Pneu') {
          $('#manucord').removeClass('d-none');
          especificoOk = true;
        } else if (tipoChamado === 'Solicitação de Guincho') {
          $('#guincho').removeClass('d-none');
          $('#enderecog').prop('required', true);
          especificoOk = Boolean(($('#enderecog').val() || '').trim());
        } else {
          especificoOk = false;
        }

        if (camposBasicosOk && especificoOk) {
          $('#botao').removeClass('d-none');
        } else {
          $('#botao').addClass('d-none');
        }
      }

      $(document).on('change input', '#formChamado input, #formChamado select, #formChamado textarea', function () {
        atualizarEstadoFormulario();
      });

      $('#formChamado').on('submit', function (event) {
        atualizarEstadoFormulario();
        if (!possuiFotoAnexada()) {
          alert('É obrigatório anexar pelo menos uma foto para abrir o chamado.');
          event.preventDefault();
          return;
        }
        if ($('#tipochamado').val() === 'Comunicado de Sinistro' && !$('#corientesini').is(':checked')) {
          alert('Marque "Ciente" nas orientações do sinistro.');
          event.preventDefault();
          return;
        }
        if ($('#tipochamado').val() === 'Solicitação de Guincho' && !($('#enderecog').val() || '').trim()) {
          alert('Informe o endereço para solicitação de guincho.');
          event.preventDefault();
          return;
        }

        const btn = document.getElementById('btnConfirmarChamado');
        if (btn) {
          btn.disabled = true;
        }
      });

      atualizarEstadoFormulario();
    });
  </script>
</body>

</html>
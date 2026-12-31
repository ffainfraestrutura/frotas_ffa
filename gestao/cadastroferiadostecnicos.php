<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$perfil = isset($_SESSION['perfil']) ? (string)$_SESSION['perfil'] : '';
$matricula = isset($_SESSION['matricula']) ? trim((string)$_SESSION['matricula']) : '';

if ($perfil === '' || $perfil !== '2' || $matricula === '') {
    echo "<script>alert('Apenas coordenadores têm acesso'); window.location='../index.php';</script>";
    exit;
}

include '../conecta.php';
header('Content-type: text/html; charset=utf-8');

function normalizarTextoFeriado($valor)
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

app_query($conn, "CREATE TABLE IF NOT EXISTS bdfrota.tbferiados_escala_tecnico (
    id INT NOT NULL AUTO_INCREMENT,
    data_feriado DATE NOT NULL,
    uf CHAR(2) NOT NULL,
    is_nacional TINYINT(1) NOT NULL DEFAULT 0,
    descricao VARCHAR(150) NOT NULL,
    observacao VARCHAR(255) DEFAULT NULL,
    matricula_cadastro VARCHAR(20) NOT NULL,
    data_cadastro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    INDEX idx_data_uf (data_feriado, uf)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$mensagem = '';
$tipoMensagem = '';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $dataFeriadoInput = isset($_POST['data_feriado']) ? trim((string)$_POST['data_feriado']) : '';
    $uf = isset($_POST['uf']) ? strtoupper(trim((string)$_POST['uf'])) : '';
    $descricao = isset($_POST['descricao']) ? trim(normalizarTextoFeriado($_POST['descricao'])) : '';
    $observacaoRaw = isset($_POST['observacao']) ? trim(normalizarTextoFeriado($_POST['observacao'])) : '';
    $isNacional = isset($_POST['is_nacional']) && (string)$_POST['is_nacional'] === '1' ? 1 : 0;

    if ($isNacional === 1) {
        $uf = 'BR';
    }

    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dataFeriadoInput)) {
        $mensagem = 'Data inválida. Selecione uma data válida no calendário.';
        $tipoMensagem = 'danger';
    } elseif (!preg_match('/^[A-Z]{2}$/', $uf)) {
        $mensagem = 'UF inválida. Informe 2 letras (ex: SP) ou marque como feriado nacional.';
        $tipoMensagem = 'danger';
    } elseif ($descricao === '') {
        $mensagem = 'Informe a descrição do feriado.';
        $tipoMensagem = 'danger';
    } else {
        $partesData = explode('-', $dataFeriadoInput);
        $ano = isset($partesData[0]) ? (int)$partesData[0] : 0;
        $mes = isset($partesData[1]) ? (int)$partesData[1] : 0;
        $dia = isset($partesData[2]) ? (int)$partesData[2] : 0;

        if (!checkdate($mes, $dia, $ano)) {
            $mensagem = 'Data inválida. Selecione uma data válida no calendário.';
            $tipoMensagem = 'danger';
        } else {
            $dataFeriado = sprintf('%04d-%02d-%02d', $ano, $mes, $dia);
            $observacao = $observacaoRaw !== '' ? $observacaoRaw : null;

            $stmtExiste = app_prepare($conn, "SELECT id FROM bdfrota.tbferiados_escala_tecnico WHERE data_feriado = ? AND uf = ? LIMIT 1");
            if ($stmtExiste) {
                app_stmt_bind_param($stmtExiste, 'ss', $dataFeriado, $uf);
                app_stmt_execute($stmtExiste);
                app_stmt_store_result($stmtExiste);

                if (app_stmt_num_rows($stmtExiste) > 0) {
                    $mensagem = 'Já existe um feriado cadastrado para esta data e UF.';
                    $tipoMensagem = 'warning';
                } else {
                    $stmt = app_prepare($conn, "INSERT INTO bdfrota.tbferiados_escala_tecnico (data_feriado, uf, is_nacional, descricao, observacao, matricula_cadastro) VALUES (?, ?, ?, ?, ?, ?)");
                    if ($stmt) {
                        app_stmt_bind_param($stmt, 'ssisss', $dataFeriado, $uf, $isNacional, $descricao, $observacao, $matricula);

                        if (app_stmt_execute($stmt)) {
                            $mensagem = 'Feriado cadastrado com sucesso.';
                            $tipoMensagem = 'success';
                        } else {
                            $mensagem = 'Não foi possível salvar o feriado.';
                            $tipoMensagem = 'danger';
                        }

                        app_stmt_close($stmt);
                    } else {
                        $mensagem = 'Erro ao preparar o cadastro do feriado.';
                        $tipoMensagem = 'danger';
                    }
                }

                app_stmt_close($stmtExiste);
            } else {
                $mensagem = 'Erro ao verificar duplicidade do feriado.';
                $tipoMensagem = 'danger';
            }
        }
    }
}

$feriados = [];
$sqlFeriados = "SELECT id, data_feriado, uf, is_nacional, descricao, observacao, data_cadastro
                FROM bdfrota.tbferiados_escala_tecnico
                ORDER BY data_feriado ASC, uf ASC
                LIMIT 200";
$resultFeriados = app_query($conn, $sqlFeriados);
if ($resultFeriados) {
    while ($row = app_fetch_assoc($resultFeriados)) {
        if (is_array($row)) {
            $feriados[] = $row;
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
  <title>Cadastro de Feriados - Escala Técnicos | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.0/css/all.min.css" rel="stylesheet" />

  <style>
    html,
    body {
      background-color: #f4f6f9;
      color: #1e293b;
      overflow-x: hidden;
    }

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

    .table-feriados {
      font-size: 0.88rem;
    }

    .table-feriados th,
    .table-feriados td {
      vertical-align: middle;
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

<body>
  <div class="container-fluid px-3 px-md-4 py-3 py-md-4">
    <div class="page-wrapper">

      <!-- Cabeçalho -->
      <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
        <div>
          <h1 class="h3 mb-1 fw-bold">
            <i class="fas fa-calendar-plus me-2"></i>Cadastro de Feriados
          </h1>
          <p class="mb-0 text-light opacity-75 small">
            Feriados estaduais (UF) e nacionais (BR) para escala de técnicos
          </p>
        </div>
        <div class="d-flex flex-wrap gap-2">
          <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
            <i class="fas fa-list text-primary me-1"></i>
            <strong><?= count($feriados) ?></strong> Cadastrados
          </span>
        </div>
      </div>

      <!-- Card Formulário -->
      <div class="card card-custom mb-4">
        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
          <i class="fas fa-pen-to-square me-2 text-primary"></i>Novo Feriado
        </div>
        <div class="card-body p-3 p-md-4">
          <?php if ($mensagem !== ''): ?>
            <?php $classeAlerta = in_array($tipoMensagem, ['success', 'warning', 'danger', 'info'], true) ? $tipoMensagem : 'info'; ?>
            <div class="alert alert-<?= htmlspecialchars($classeAlerta, ENT_QUOTES, 'UTF-8') ?> mb-4" role="alert">
              <?= htmlspecialchars($mensagem, ENT_QUOTES, 'UTF-8') ?>
            </div>
          <?php endif; ?>

          <form method="post" class="row g-3" id="formFeriado">
            <div class="col-12 col-md-4">
              <label for="data_feriado" class="form-label">Data do feriado</label>
              <input type="date"
                     id="data_feriado"
                     name="data_feriado"
                     class="form-control mobile-touch-input"
                     required />
            </div>

            <div class="col-12 col-sm-4 col-md-2">
              <label for="uf" class="form-label">UF</label>
              <input type="text"
                     id="uf"
                     name="uf"
                     class="form-control mobile-touch-input text-uppercase"
                     maxlength="2"
                     placeholder="SP"
                     required />
            </div>

            <div class="col-12 col-sm-8 col-md-6 d-flex align-items-end">
              <div class="form-check mb-2">
                <input class="form-check-input"
                       type="checkbox"
                       value="1"
                       name="is_nacional"
                       id="is_nacional" />
                <label class="form-check-label fw-medium" for="is_nacional">
                  Feriado nacional (define UF como BR)
                </label>
              </div>
            </div>

            <div class="col-12 col-md-6">
              <label for="descricao" class="form-label">Descrição do feriado</label>
              <input type="text"
                     id="descricao"
                     name="descricao"
                     class="form-control mobile-touch-input"
                     maxlength="150"
                     placeholder="Ex: Tiradentes"
                     required />
            </div>

            <div class="col-12 col-md-6">
              <label for="observacao" class="form-label">Observação</label>
              <input type="text"
                     id="observacao"
                     name="observacao"
                     class="form-control mobile-touch-input"
                     maxlength="255"
                     placeholder="Opcional" />
            </div>

            <div class="col-12 d-flex justify-content-end pt-2">
              <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                <i class="fas fa-save"></i>
                <span>Salvar feriado</span>
              </button>
            </div>
          </form>
        </div>
      </div>

      <!-- Card Lista -->
      <div class="card card-custom mb-4">
        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
          <i class="fas fa-list me-2 text-primary"></i>Feriados cadastrados (até 200)
        </div>
        <div class="card-body p-3 p-md-4">
          <div class="table-responsive">
            <table class="table table-striped table-bordered table-hover table-feriados align-middle mb-0">
              <thead class="table-light">
                <tr>
                  <th class="text-nowrap">Data</th>
                  <th class="text-nowrap text-center">UF</th>
                  <th>Descrição</th>
                  <th>Observação</th>
                  <th class="text-nowrap">Cadastro</th>
                </tr>
              </thead>
              <tbody>
                <?php if (empty($feriados)): ?>
                  <tr>
                    <td colspan="5" class="text-center text-muted py-4">Nenhum feriado cadastrado.</td>
                  </tr>
                <?php else: ?>
                  <?php foreach ($feriados as $feriado): ?>
                    <?php
                    $dataFmt = !empty($feriado['data_feriado']) ? date('d/m/Y', strtotime((string)$feriado['data_feriado'])) : '';
                    $ufFmt = strtoupper(trim(normalizarTextoFeriado($feriado['uf'] ?? '')));
                    $isNac = !empty($feriado['is_nacional']);
                    $descFmt = trim(normalizarTextoFeriado($feriado['descricao'] ?? ''));
                    $obsFmt = trim(normalizarTextoFeriado($feriado['observacao'] ?? ''));
                    $cadFmt = !empty($feriado['data_cadastro']) ? date('d/m/Y H:i', strtotime((string)$feriado['data_cadastro'])) : '';
                    ?>
                    <tr>
                      <td class="text-nowrap"><?= htmlspecialchars($dataFmt, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-center text-nowrap">
                        <span class="badge <?= $isNac ? 'bg-success' : 'bg-secondary' ?>">
                          <?= htmlspecialchars($ufFmt, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                      </td>
                      <td><?= htmlspecialchars($descFmt, ENT_QUOTES, 'UTF-8') ?></td>
                      <td><?= htmlspecialchars($obsFmt, ENT_QUOTES, 'UTF-8') ?></td>
                      <td class="text-nowrap"><?= htmlspecialchars($cadFmt, ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                  <?php endforeach; ?>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>

  <script>
    document.addEventListener('DOMContentLoaded', function () {
      const checkNacional = document.getElementById('is_nacional');
      const ufInput = document.getElementById('uf');
      const formFeriado = document.getElementById('formFeriado');

      if (!checkNacional || !ufInput) {
        return;
      }

      function atualizarEstadoUf() {
        if (checkNacional.checked) {
          ufInput.value = 'BR';
          ufInput.readOnly = true;
          ufInput.required = false;
        } else {
          if (ufInput.value.toUpperCase() === 'BR') {
            ufInput.value = '';
          }
          ufInput.readOnly = false;
          ufInput.required = true;
        }
      }

      checkNacional.addEventListener('change', atualizarEstadoUf);

      if (formFeriado) {
        formFeriado.addEventListener('submit', function () {
          if (checkNacional.checked) {
            ufInput.value = 'BR';
          } else {
            ufInput.value = ufInput.value.trim().toUpperCase();
          }
        });
      }

      atualizarEstadoUf();
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
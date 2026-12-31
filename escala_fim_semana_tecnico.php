<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';

$nome = $_SESSION['nome'] ?? '';
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil === null || (string)$perfil !== '2' || $matricula === '') {
    echo "<script>alert('Apenas coordenadores têm acesso'); window.location='index.php';</script>";
    exit;
}

include 'conecta.php';
header("Content-type: text/html; charset=utf-8");

function normalizarTextoEscalaTecnico($valor)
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

function escapeSqlEscalaTecnico($conn, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        return app_escape_string($conn, $str);
    }
    return addslashes($str);
}

$diaEncerramento = 5; // padrão: sexta-feira
$horaEncerramento = 15; // padrão: 15h

$sqlConfigEscala = "SELECT dia_encerramento, hora_encerramento
                    FROM tbconfiguracao_escala_tecnicos
                    ORDER BY id DESC
                    LIMIT 1";
$resultConfigEscala = app_query($conn, $sqlConfigEscala);

if ($resultConfigEscala && app_num_rows($resultConfigEscala) > 0) {
    $configEscala = app_fetch_assoc($resultConfigEscala);
    if (is_array($configEscala)) {
        $diaTabela = (int)($configEscala['dia_encerramento'] ?? $diaEncerramento);
        $horaTabela = (int)($configEscala['hora_encerramento'] ?? $horaEncerramento);

        if ($diaTabela >= 0 && $diaTabela <= 6) {
            $diaEncerramento = $diaTabela;
        }

        if ($horaTabela >= 0 && $horaTabela <= 23) {
            $horaEncerramento = $horaTabela;
        }
    }
}

$diasSemana = [
    'domingo',
    'segunda-feira',
    'terça-feira',
    'quarta-feira',
    'quinta-feira',
    'sexta-feira',
    'sábado',
];
$diaEncerramentoTexto = $diasSemana[$diaEncerramento] ?? 'sexta-feira';
$horarioEncerramentoTexto = sprintf('%02d:00', $horaEncerramento);

/* ==============================
    COORDENADOR
============================== */
$matriculaEsc = escapeSqlEscalaTecnico($conn ?? null, $matricula);
$sql_coord = "SELECT c.idtbcoordenador
              FROM bdcorp.tbcoord c
              INNER JOIN bdcorp.tbfuncionario f ON c.matricula = f.matricula
              WHERE c.matricula = '$matriculaEsc'
                AND f.status = 'Ativo'
              LIMIT 1";

$result_coord = app_query($sql_coord) or die(app_db_error());
$dados_coord = app_fetch_array($result_coord);

if (!is_array($dados_coord) || !isset($dados_coord[0])) {
    die("Coordenador não encontrado.");
}

$idtbcoordenadorlogado = (int)($dados_coord['idtbcoordenador'] ?? $dados_coord[0]);

/* ==============================
    SEMANA ATUAL (FIXA)
============================== */
$segunda = strtotime('monday this week');
$sabado  = date('Y-m-d', strtotime('+5 days', $segunda));
$domingo = date('Y-m-d', strtotime('+6 days', $segunda));

/* ==============================
    SUPERVISORES
============================== */
$sql_sup_ids = "SELECT idtbsupervisor
                FROM bdcorp.tbsupervisor
                WHERE idtbcoordenador = $idtbcoordenadorlogado";

$result_sup_ids = app_query($sql_sup_ids);
$lista_ids_sups = [];

if ($result_sup_ids) {
    while ($row = app_fetch_array($result_sup_ids)) {
        if (is_array($row)) {
            $idSup = (int)($row['idtbsupervisor'] ?? ($row[0] ?? 0));
            if ($idSup > 0) {
                $lista_ids_sups[] = $idSup;
            }
        }
    }
}

$tecnicos_data = [];

if (!empty($lista_ids_sups)) {
    $lista_ids_sups_str = implode(',', array_unique($lista_ids_sups));

    /* ==============================
        TÉCNICOS
    ============================== */
    $sql_tecnicos = "SELECT DISTINCT u.matricula, f.nome, u.idtbsupervisor
                     FROM bdcorp.tbusuario u
                     INNER JOIN bdcorp.tbfuncionario f ON u.matricula = f.matricula
                     WHERE u.perfil = 0
                       AND f.status = 'Ativo'
                       AND f.cargo IS NOT NULL
                       AND f.cargo NOT REGEXP '^(SUPERVISOR|GERENTE|ANALISTA|CADISTA|MONITOR|ASSISTENTE|ENGENHEIRO|COMPRADOR|COORD|RH|RECEPCIONISTA|PROGRAMADOR|PORTEIRO|PROJETISTA|VIGIA|DIRETOR|APRENDIZ|ALMOXARIFE|AUXILIAR ADM|AUXILIAR DE FROTA|AUXILIAR DE ALMOX|AUDITOR DE LOG)'
                       AND EXISTS (
                           SELECT 1
                           FROM bdfrota.tbveiculo v
                           WHERE v.matcond = u.matricula
                       )
                       AND u.idtbsupervisor IN ($lista_ids_sups_str)
                     ORDER BY f.nome ASC";

    $result_tecnicos = app_query($sql_tecnicos) or die(app_db_error());

    /* ==============================
        ESCALAS DA SEMANA
    ============================== */
    $sabadoEsc = escapeSqlEscalaTecnico($conn ?? null, $sabado);
    $domingoEsc = escapeSqlEscalaTecnico($conn ?? null, $domingo);

    $sql_escalas = "SELECT matricula, DATE(dia) as dia, status
                    FROM bdfrota.tbescala
                    WHERE DATE(dia) IN ('$sabadoEsc', '$domingoEsc')
                      AND matricula IN (
                          SELECT u.matricula
                          FROM bdcorp.tbusuario u
                          INNER JOIN bdcorp.tbfuncionario f ON u.matricula = f.matricula
                          WHERE u.idtbsupervisor IN ($lista_ids_sups_str)
                            AND f.status = 'Ativo'
                            AND f.cargo IS NOT NULL
                            AND f.cargo NOT REGEXP '^(SUPERVISOR|GERENTE|ANALISTA|CADISTA|MONITOR|ASSISTENTE|ENGENHEIRO|COMPRADOR|COORD|RH|RECEPCIONISTA|PROGRAMADOR|PORTEIRO|PROJETISTA|VIGIA|DIRETOR|APRENDIZ|ALMOXARIFE|AUXILIAR ADM|AUXILIAR DE FROTA|AUXILIAR DE ALMOX|AUDITOR DE LOG)'
                            AND EXISTS (
                                SELECT 1
                                FROM bdfrota.tbveiculo v
                                WHERE v.matcond = u.matricula
                            )
                      )";

    $result_escalas = app_query($sql_escalas) or die(app_db_error());

    $escalas = [];

    if ($result_escalas) {
        while ($row_escala = app_fetch_array($result_escalas)) {
            if (!is_array($row_escala)) {
                continue;
            }
            $matEsc = trim((string)($row_escala['matricula'] ?? ($row_escala[0] ?? '')));
            $diaEsc = (string)($row_escala['dia'] ?? ($row_escala[1] ?? ''));
            $statusEsc = (int)($row_escala['status'] ?? ($row_escala[2] ?? 0));

            if ($matEsc !== '' && $diaEsc !== '') {
                $escalas[$matEsc][$diaEsc] = $statusEsc;
            }
        }
    }

    /* ==============================
        MONTA ARRAY FINAL
    ============================== */
    while ($tecnico = app_fetch_array($result_tecnicos)) {
        if (!is_array($tecnico)) {
            continue;
        }
        $matricula_tec = trim((string)($tecnico['matricula'] ?? ($tecnico[0] ?? '')));
        $nome_tecnico = trim(normalizarTextoEscalaTecnico($tecnico['nome'] ?? ($tecnico[1] ?? '')));
        $id_supervisor = (int)($tecnico['idtbsupervisor'] ?? ($tecnico[2] ?? 0));

        $nome_supervisor = 'Sem supervisor';

        if ($id_supervisor > 0) {
            $sql_sup_nome = "SELECT f.nome
                             FROM bdcorp.tbsupervisor s
                             INNER JOIN bdcorp.tbfuncionario f ON s.matricula = f.matricula
                             WHERE s.idtbsupervisor = $id_supervisor
                             LIMIT 1";

            $result_sup_nome = app_query($sql_sup_nome);
            if ($result_sup_nome) {
                $row_sup = app_fetch_array($result_sup_nome);
                if (is_array($row_sup)) {
                    $nomeSupRaw = trim(normalizarTextoEscalaTecnico($row_sup['nome'] ?? ($row_sup[0] ?? '')));
                    if ($nomeSupRaw !== '') {
                        $nome_supervisor = $nomeSupRaw;
                    }
                }
            }
        }

        $sabado_status  = (int)($escalas[$matricula_tec][$sabado] ?? 0);
        $domingo_status = (int)($escalas[$matricula_tec][$domingo] ?? 0);

        $tecnicos_data[] = [
            'matricula'      => $matricula_tec,
            'nome'           => $nome_tecnico,
            'supervisor'     => $nome_supervisor,
            'sabado_status'  => $sabado_status,
            'domingo_status' => $domingo_status,
        ];
    }
}

$total_escalados = 0;
foreach ($tecnicos_data as $t) {
    if (!empty($t['sabado_status']) || !empty($t['domingo_status'])) {
        $total_escalados++;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
  <meta charset="utf-8" />
  <meta http-equiv="X-UA-Compatible" content="IE=edge" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
  <title>Escala Fim de Semana - Técnicos | Portal FFA</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.1.0/css/all.min.css" rel="stylesheet" />
  <link href="https://cdn.datatables.net/1.13.1/css/dataTables.bootstrap5.min.css" rel="stylesheet" />
  <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.min.js"></script>
  <script src="https://cdn.datatables.net/1.13.1/js/dataTables.bootstrap5.min.js"></script>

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
      max-width: 1320px;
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

    .mobile-touch-btn {
      min-height: 44px;
      font-weight: 600;
      font-size: 0.9rem;
      border-radius: 8px;
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.45rem;
    }

    .sabado {
      background-color: #f0f7ff !important;
    }

    .domingo {
      background-color: #fdf4f8 !important;
    }

    .status-ativo {
      background-color: #d1fae5 !important;
      color: #065f46;
    }

    .status-reserva {
      background-color: #fef3c7 !important;
      color: #92400e;
    }

    .supervisor-badge {
      background-color: #475569;
      color: #ffffff;
      border-radius: 999px;
      padding: 0.35rem 0.75rem;
      font-size: 0.8rem;
      font-weight: 600;
      display: inline-block;
    }

    .form-check-input.escala-checkbox {
      width: 2.6em;
      height: 1.35em;
      cursor: pointer;
    }

    .btn-salvar-flutuante {
      position: fixed;
      bottom: 20px;
      right: 20px;
      z-index: 1050;
      min-height: 48px;
      padding: 0.75rem 1.5rem;
      font-size: 0.95rem;
      font-weight: 700;
      border-radius: 999px;
      box-shadow: 0 8px 24px rgba(25, 135, 84, 0.35);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
    }

    .btn-salvar-flutuante.hidden {
      display: none !important;
    }

    @media (max-width: 575.98px) {
      .page-header-card h1 {
        font-size: 1.25rem;
      }

      .btn-salvar-flutuante {
        left: 1rem;
        right: 1rem;
        bottom: 1rem;
        width: calc(100% - 2rem);
      }
    }
  </style>
</head>

<body>
  <div class="container-fluid px-3 px-md-4 py-3 py-md-4 pb-5">
    <div class="page-wrapper">

      <!-- Cabeçalho -->
      <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
        <div>
          <h1 class="h3 mb-1 fw-bold">
            <i class="fas fa-calendar-week me-2"></i>Escala Fim de Semana
          </h1>
          <p class="mb-0 text-light opacity-75 small">
            Sábado <?= htmlspecialchars(date('d/m/Y', strtotime($sabado)), ENT_QUOTES, 'UTF-8') ?> e Domingo <?= htmlspecialchars(date('d/m/Y', strtotime($domingo)), ENT_QUOTES, 'UTF-8') ?>
          </p>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
          <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
            <i class="fas fa-users text-primary me-1"></i>
            <strong><?= count($tecnicos_data) ?></strong> Técnicos
          </span>
          <span class="badge bg-success text-white px-3 py-2 rounded-pill shadow-sm">
            <i class="fas fa-check-circle me-1"></i>
            <strong><?= (int)$total_escalados ?></strong> Escalados
          </span>
          <span class="badge bg-warning text-dark px-3 py-2 rounded-pill shadow-sm">
            <i class="fas fa-lock me-1"></i>
            Fecha: <strong><?= htmlspecialchars(ucfirst($diaEncerramentoTexto) . ' ' . $horarioEncerramentoTexto, ENT_QUOTES, 'UTF-8') ?></strong>
          </span>
        </div>
      </div>

      <!-- Barra de Ações -->
      <div class="card card-custom mb-3 mb-md-4">
        <div class="card-body p-3 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
          <div class="small text-muted">
            <i class="fas fa-info-circle text-primary me-1"></i>
            Marque ou desmarque sábado e domingo e clique em <strong>Salvar Escalas</strong>.
          </div>
          <div class="d-flex flex-column flex-sm-row gap-2">
            <a href="gerar_excel_escala_tecnico.php" class="btn btn-success mobile-touch-btn px-3">
              <i class="fas fa-file-excel"></i>
              <span>Gerar Excel</span>
            </a>
            <button type="button" class="btn btn-outline-secondary mobile-touch-btn px-3" onclick="location.reload()">
              <i class="fas fa-sync-alt"></i>
              <span>Atualizar</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Card Tabela -->
      <div class="card card-custom mb-4">
        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
          <i class="fas fa-table me-2 text-primary"></i>Escala por Técnico
        </div>
        <div class="card-body p-3 p-md-4">
          <div class="table-responsive">
            <table id="tabelaEscala" class="table table-bordered table-hover align-middle mb-0 w-100">
              <thead class="table-light">
                <tr>
                  <th class="text-nowrap">Técnico</th>
                  <th class="text-nowrap text-center">Supervisor</th>
                  <th class="text-nowrap text-center">Sábado (<?= htmlspecialchars(date('d/m', strtotime($sabado)), ENT_QUOTES, 'UTF-8') ?>)</th>
                  <th class="text-nowrap text-center">Domingo (<?= htmlspecialchars(date('d/m', strtotime($domingo)), ENT_QUOTES, 'UTF-8') ?>)</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($tecnicos_data as $tecnico): ?>
                  <?php
                  $sabStatus = (int)$tecnico['sabado_status'];
                  $domStatus = (int)$tecnico['domingo_status'];

                  $sabClasse = $sabStatus === 1 ? 'status-ativo' : ($sabStatus === 2 ? 'status-reserva' : '');
                  $domClasse = $domStatus === 1 ? 'status-ativo' : ($domStatus === 2 ? 'status-reserva' : '');

                  $sabTexto = $sabStatus === 1 ? 'ESCALADO' : ($sabStatus === 2 ? 'RESERVA' : 'NÃO');
                  $domTexto = $domStatus === 1 ? 'ESCALADO' : ($domStatus === 2 ? 'RESERVA' : 'NÃO');
                  ?>
                  <tr>
                    <td class="text-nowrap">
                      <div class="fw-semibold"><?= htmlspecialchars($tecnico['nome'], ENT_QUOTES, 'UTF-8') ?></div>
                      <small class="text-muted">Mat: <?= htmlspecialchars($tecnico['matricula'], ENT_QUOTES, 'UTF-8') ?></small>
                    </td>
                    <td class="text-center text-nowrap">
                      <span class="supervisor-badge"><?= htmlspecialchars($tecnico['supervisor'], ENT_QUOTES, 'UTF-8') ?></span>
                    </td>
                    <td class="text-center text-nowrap sabado <?= $sabClasse ?>">
                      <div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 m-0">
                        <input class="form-check-input escala-checkbox m-0"
                               type="checkbox"
                               data-matricula="<?= htmlspecialchars($tecnico['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                               data-dia="<?= htmlspecialchars($sabado, ENT_QUOTES, 'UTF-8') ?>"
                               data-status="<?= $sabStatus > 0 ? $sabStatus : 1 ?>"
                               <?= $sabStatus > 0 ? 'checked' : '' ?>
                               onchange="toggleStatus(event, this)" />
                        <label class="form-check-label fw-semibold small mb-0 <?= $sabStatus > 0 ? 'text-success' : 'text-muted' ?>">
                          <?= htmlspecialchars($sabTexto, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                      </div>
                    </td>
                    <td class="text-center text-nowrap domingo <?= $domClasse ?>">
                      <div class="form-check form-switch d-inline-flex align-items-center justify-content-center gap-2 m-0">
                        <input class="form-check-input escala-checkbox m-0"
                               type="checkbox"
                               data-matricula="<?= htmlspecialchars($tecnico['matricula'], ENT_QUOTES, 'UTF-8') ?>"
                               data-dia="<?= htmlspecialchars($domingo, ENT_QUOTES, 'UTF-8') ?>"
                               data-status="<?= $domStatus > 0 ? $domStatus : 1 ?>"
                               <?= $domStatus > 0 ? 'checked' : '' ?>
                               onchange="toggleStatus(event, this)" />
                        <label class="form-check-label fw-semibold small mb-0 <?= $domStatus > 0 ? 'text-success' : 'text-muted' ?>">
                          <?= htmlspecialchars($domTexto, ENT_QUOTES, 'UTF-8') ?>
                        </label>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- Botão Salvar Flutuante -->
  <button type="button" id="btnSalvarFlutuante" class="btn btn-success btn-salvar-flutuante" onclick="salvarTodos()">
    <i class="fas fa-save"></i>
    <span>Salvar Escalas</span>
  </button>

  <script>
    const DIA_ENCERRAMENTO = <?= (int)$diaEncerramento ?>;
    const HORA_ENCERRAMENTO = <?= (int)$horaEncerramento ?>;

    function passouDoDiaEncerramento(diaAtual, diaLimite) {
      if (diaLimite === 0) {
        return diaAtual >= 1 && diaAtual <= 6;
      }
      return diaAtual > diaLimite || diaAtual === 0;
    }

    function verificarHorario() {
      const agora = new Date();
      const diaSemana = agora.getDay();
      const horas = agora.getHours();
      const btnSalvar = document.getElementById('btnSalvarFlutuante');

      if (!btnSalvar) {
        return;
      }

      const bloqueado = (diaSemana === DIA_ENCERRAMENTO && horas >= HORA_ENCERRAMENTO) ||
                        passouDoDiaEncerramento(diaSemana, DIA_ENCERRAMENTO);

      if (bloqueado) {
        btnSalvar.classList.add('hidden');
      } else {
        btnSalvar.classList.remove('hidden');
      }
    }

    function toggleStatus(event, checkbox) {
      const td = $(checkbox).closest('td');
      const isChecked = checkbox.checked;
      const statusVal = parseInt(checkbox.dataset.status || '1', 10);
      const label = $(checkbox).next('label');

      td.removeClass('status-ativo status-reserva');
      label.removeClass('text-success text-muted');

      if (isChecked) {
        td.addClass(statusVal === 2 ? 'status-reserva' : 'status-ativo');
        label.text(statusVal === 2 ? 'RESERVA' : 'ESCALADO').addClass('text-success');
      } else {
        label.text('NÃO').addClass('text-muted');
      }
    }

    function salvarTodos() {
      const escalas = [];
      $('.escala-checkbox:checked').each(function () {
        escalas.push({
          matricula: $(this).data('matricula'),
          dia: $(this).data('dia'),
          status: parseInt($(this).data('status') || 1, 10)
        });
      });

      if (escalas.length === 0) {
        if (confirm('Nenhum técnico escalado. Deseja limpar todas as escalas do fim de semana?')) {
          $.ajax({
            url: 'salvar_escala.php',
            method: 'POST',
            data: { limpar: true },
            dataType: 'json',
            success: function (resp) {
              if (resp && resp.success) {
                alert('Escalas limpas com sucesso.');
                location.reload();
              } else {
                alert('Erro ao limpar escalas: ' + ((resp && resp.msg) || 'Erro desconhecido'));
              }
            },
            error: function () {
              alert('Erro de conexão ao limpar escalas.');
            }
          });
        }
        return;
      }

      let preview = 'Salvar ' + escalas.length + ' escala(s)?\n\n';
      escalas.forEach(function (item, idx) {
        preview += (idx + 1) + '. ' + item.matricula + ' - ' + item.dia + ' (' + (item.status === 2 ? 'RESERVA' : 'ESCALADO') + ')\n';
      });

      if (confirm(preview)) {
        $.ajax({
          url: 'salvar_escala.php',
          method: 'POST',
          data: { escalas: JSON.stringify(escalas) },
          dataType: 'json',
          success: function (resp) {
            if (resp && resp.success) {
              alert('Escalas atualizadas com sucesso.');
              location.reload();
            } else {
              alert('Erro: ' + ((resp && resp.msg) || 'Erro desconhecido'));
            }
          },
          error: function () {
            alert('Erro de conexão. Verifique salvar_escala.php');
          }
        });
      }
    }

    $(document).ready(function () {
      if ($.fn.DataTable && $('#tabelaEscala').length) {
        $('#tabelaEscala').DataTable({
          paging: false,
          searching: false,
          info: false,
          lengthChange: false,
          scrollX: true,
          order: [[0, 'asc']],
          columnDefs: [
            { targets: [2, 3], orderable: false }
          ],
          language: {
            url: 'https://cdn.datatables.net/plug-ins/1.13.1/i18n/pt-BR.json',
            emptyTable: 'Nenhum técnico vinculado aos seus supervisores'
          }
        });
      }

      verificarHorario();
      setInterval(verificarHorario, 60000);
    });
  </script>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
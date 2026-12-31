<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

include_once "./controleacesso.php";
include_once "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

$nome = $_SESSION['nome'] ?? ($nome ?? '');
$matricula = $_SESSION['matricula'] ?? ($matricula ?? '');

function normalizarTextoCota($valor)
{
 return $valor;
}

// ==========================================
// SISTEMA DE NOTIFICAÇÕES DE MANUTENÇÕES
// ==========================================
$alertas = [];
$matEsc = addslashes((string)$matricula);

// 1. Buscar o supervisor logado
$sql_supervisor = "SELECT idtbsupervisor FROM bdcorp.tbsupervisor WHERE matricula = '$matEsc' LIMIT 1";
$resultado_supervisor = app_query($sql_supervisor) or die(app_db_error());
$row_supervisor = app_fetch_array($resultado_supervisor);
$idtbsupervisor = is_array($row_supervisor) ? ($row_supervisor[0] ?? ($row_supervisor['idtbsupervisor'] ?? '')) : '';

// 2. Calcular período da semana atual (segunda a domingo)
$hoje = date('Y-m-d');
$dia_semana = (int)date('N'); // 1 = segunda, 7 = domingo

if ($dia_semana === 1) {
    $inicio_semana = $hoje;
} else {
    $inicio_semana = date('Y-m-d', strtotime('last monday'));
}
$fim_semana = date('Y-m-d', strtotime($inicio_semana . ' +6 days'));

$tipo_traducao = [
    'MP' => 'Manutenção Preventiva',
    'OS' => 'Ordem de Serviço',
    'MC' => 'Manutenção Corretiva',
    'SS' => 'Sinistro',
];

if ($idtbsupervisor !== '' && $idtbsupervisor !== null) {
    $supEsc = addslashes((string)$idtbsupervisor);

    // 3. Buscar manutenções da semana dos técnicos deste supervisor
    //    EXCETO as que já foram visualizadas HOJE (Notificação Diária)
    $sql_manutencoes = "SELECT DISTINCT
                            mp.idtbmanprev,
                            mp.placa,
                            f.nome,
                            mp.dataagendamento,
                            DATE_FORMAT(mp.dataagendamento, '%d/%m/%Y') AS data_agendamento,
                            mp.tipo,
                            mp.oficina
                        FROM
                            bdfrota.tbmanprev mp
                        JOIN
                            bdfrota.tbveiculo v ON mp.placa = v.placa
                        JOIN
                            bdcorp.tbusuario u ON v.matcond = u.matricula
                        JOIN
                            bdcorp.tbfuncionario f ON u.matricula = f.matricula
                        LEFT JOIN
                            bdfrota.tbnotificacoes_visualizadas nv
                            ON nv.referencia_id = mp.idtbmanprev
                            AND nv.matricula = '$matEsc'
                            AND nv.tipo_notificacao = 'manutencao'
                            AND DATE(nv.data_visualizacao) = CURDATE()
                        WHERE
                            u.idtbsupervisor = '$supEsc'
                            AND mp.dataagendamento BETWEEN '$inicio_semana' AND '$fim_semana'
                            AND mp.status = 'ABERTO'
                            AND mp.tipo <> 'Desativada'
                            AND nv.id IS NULL
                        ORDER BY mp.dataagendamento, mp.placa";

    $resultado_manutencoes = app_query($sql_manutencoes) or die(app_db_error());

    while ($row_man = app_fetch_assoc($resultado_manutencoes)) {
        if (!is_array($row_man)) {
            continue;
        }
        $tipo_man = trim(normalizarTextoCota($row_man['tipo'] ?? ''));
        $alertas[] = [
            'idtbmanprev' => normalizarTextoCota($row_man['idtbmanprev'] ?? ''),
            'placa'       => strtoupper(trim(normalizarTextoCota($row_man['placa'] ?? ''))),
            'tecnico'     => normalizarTextoCota($row_man['nome'] ?? ''),
            'data'        => normalizarTextoCota($row_man['data_agendamento'] ?? ''),
            'tipo'        => $tipo_traducao[$tipo_man] ?? $tipo_man,
            'oficina'     => normalizarTextoCota($row_man['oficina'] ?? ''),
        ];
    }
}

$nomeSupervisorExibicao = htmlspecialchars(normalizarTextoCota($nome), ENT_QUOTES, 'UTF-8');
$matriculaSafe = htmlspecialchars((string)$matricula, ENT_QUOTES, 'UTF-8');
$alertasJson = json_encode($alertas, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP);
if ($alertasJson === false) {
    $alertasJson = '[]';
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Solicitação de Cota Extra" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="../src/images/favicon.png" />
    <title>Solicitação Cota Extra | Portal FFA</title>
    <link href="../src/css/styles.css" rel="stylesheet" />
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
        .row>[class*="col-"] {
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

            .modal-footer-actions {
                width: 100%;
                display: flex;
                flex-direction: column;
                gap: 0.5rem;
            }

            .modal-footer-actions .btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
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
                                <i class="fas fa-gas-pump me-2"></i>Solicitação de Cota Extra
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Supervisor: <strong><?= $nomeSupervisorExibicao ?></strong>
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm">
                                <i class="fas fa-bell text-primary me-1"></i>
                                Alertas hoje: <strong><?= count($alertas) ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- Card do Formulário -->
                    <div class="card card-custom mb-4">
                        <div class="card-body p-3 p-md-4">
                            <form action="./control/solicitarcotaextra.php" method="post" onsubmit="return validarSolicitacaoCota();">
                                <div class="mb-3">
                                    <label class="form-label" for="ivalor">
                                        Solicitação <span class="text-danger">*</span>
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text">R$</span>
                                        <input class="form-control mobile-touch-input" type="text" name="valor" id="ivalor" inputmode="numeric" required placeholder="Informe o valor" oninput="formatarMoeda()" />
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label" for="ijust">
                                        Justificativa <span class="text-danger">*</span>
                                    </label>
                                    <textarea rows="6" class="form-control" name="justificativa" id="ijust" placeholder="Escreva a justificativa" required></textarea>
                                </div>

                                <input type="hidden" name="matricula" value="<?= $matriculaSafe ?>" />

                                <div class="mt-3">
                                    <button class="btn btn-success mobile-touch-btn px-4 w-100 w-sm-auto" type="submit" id="btnConfirmarCota">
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

        <!-- Modal de Alerta -->
        <div class="modal fade" id="modalAlerta" tabindex="-1" aria-labelledby="modalAlertaLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow">
                    <div class="modal-header bg-dark text-white">
                        <h5 class="modal-title" id="modalAlertaLabel">
                            <i class="fas fa-exclamation-triangle me-2"></i>Manutenções Agendadas
                        </h5>
                        <button type="button" class="btn-close btn-close-white" onclick="fecharSemMarcar()" aria-label="Fechar"></button>
                    </div>
                    <div class="modal-body p-4" id="modalAlertaBody">
                        <!-- Conteúdo preenchido dinamicamente -->
                    </div>
                    <div class="modal-footer bg-light d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                        <a href="../gestao/listagem-manutencoes-abertas-tecsup.php" class="btn btn-sm btn-outline-primary mobile-touch-btn px-3" target="_blank" rel="noopener noreferrer" title="Ver todas as manutenções da equipe">
                            <i class="fas fa-list"></i>
                            <span>Ver Listagem Completa</span>
                        </a>
                        <div class="d-flex flex-column flex-sm-row gap-2 modal-footer-actions">
                            <button type="button" class="btn btn-secondary btn-sm mobile-touch-btn px-3" onclick="lembraDepois()">
                                <i class="fas fa-clock"></i>
                                <span>Lembrar Depois</span>
                            </button>
                            <button type="button" class="btn btn-dark btn-sm mobile-touch-btn px-3" onclick="marcarComoLida()">
                                <i class="fas fa-check"></i>
                                <span>Entendi</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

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
        // ==========================================
        // SISTEMA DE NOTIFICAÇÕES DE MANUTENÇÕES
        // ==========================================
        const alertas = <?= $alertasJson ?>;
        let currentIndex = 0;
        let modalInstance = null;
        let formCotaEnviado = false;

        function escapeHtml(texto) {
            return String(texto ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function obterModalAlerta() {
            const modalElement = document.getElementById('modalAlerta');
            if (!modalElement || typeof bootstrap === 'undefined' || !bootstrap.Modal) {
                return null;
            }
            if (!modalInstance) {
                modalInstance = bootstrap.Modal.getOrCreateInstance(modalElement);
            }
            return modalInstance;
        }

        document.addEventListener('DOMContentLoaded', function() {
            if (Array.isArray(alertas) && alertas.length > 0) {
                mostrarAlerta(0);
            }
        });

        function mostrarAlerta(index) {
            if (!Array.isArray(alertas) || index >= alertas.length) return;

            currentIndex = index;
            const alerta = alertas[index] || {};
            const body = document.getElementById('modalAlertaBody');

            if (body) {
                body.innerHTML = `
          <div class="text-center">
            <i class="fas fa-wrench fa-3x text-dark mb-3"></i>
            <p class="fs-6 mb-2"><b>Placa:</b> ${escapeHtml(alerta.placa)}</p>
            <p class="fs-6 mb-2"><b>Técnico:</b> ${escapeHtml(alerta.tecnico)}</p>
            <p class="fs-6 mb-2"><b>Data:</b> ${escapeHtml(alerta.data)}</p>
            <p class="fs-6 mb-2"><b>Tipo:</b> ${escapeHtml(alerta.tipo)}</p>
            <p class="fs-6 mb-2"><b>Oficina:</b> ${escapeHtml(alerta.oficina || 'Não informada')}</p>
            <hr class="border-dark">
            <p class="text-secondary small mb-0">Manutenção ${index + 1} de ${alertas.length}</p>
            <input type="hidden" id="currentIdManprev" value="${escapeHtml(alerta.idtbmanprev)}">
          </div>
        `;
            }

            const inst = obterModalAlerta();
            if (inst) {
                inst.show();
            }
        }

        function avancarProximoAlerta() {
            const nextIndex = currentIndex + 1;
            if (nextIndex < alertas.length) {
                setTimeout(function() {
                    mostrarAlerta(nextIndex);
                }, 300);
            }
        }

        function marcarComoLida() {
            const inputId = document.getElementById('currentIdManprev');
            const idtbmanprev = inputId ? inputId.value : '';

            const inst = obterModalAlerta();
            if (inst) {
                inst.hide();
            }

            if (idtbmanprev !== '') {
                fetch('./control/marcar_notificacao_visualizada.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded'
                        },
                        body: 'idtbmanprev=' + encodeURIComponent(idtbmanprev)
                    })
                    .then(function(response) {
                        return response.json();
                    })
                    .then(function(data) {
                        if (!data || !data.success) {
                            console.error('Erro ao marcar notificação:', data && data.message ? data.message : 'Resposta inválida');
                        }
                    })
                    .catch(function(error) {
                        console.error('Erro na requisição de notificação:', error);
                    });
            }

            avancarProximoAlerta();
        }

        function lembraDepois() {
            const inst = obterModalAlerta();
            if (inst) {
                inst.hide();
            }
            avancarProximoAlerta();
        }

        function fecharSemMarcar() {
            const inst = obterModalAlerta();
            if (inst) {
                inst.hide();
            }
            avancarProximoAlerta();
        }

        function formatarMoeda() {
            const elemento = document.getElementById('ivalor');
            if (!elemento) return;

            const digitos = String(elemento.value || '').replace(/\D+/g, '');
            if (digitos === '') {
                elemento.value = '';
                return;
            }

            const numero = parseInt(digitos, 10);
            if (Number.isNaN(numero)) {
                elemento.value = '';
                return;
            }

            const centavos = String(numero).padStart(3, '0');
            const parteInteira = centavos.slice(0, -2).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            const parteDecimal = centavos.slice(-2);
            elemento.value = parteInteira + ',' + parteDecimal;
        }

        function validarSolicitacaoCota() {
            if (formCotaEnviado) {
                return false;
            }
            const btn = document.getElementById('btnConfirmarCota');
            if (btn) {
                btn.disabled = true;
            }
            formCotaEnviado = true;
            return true;
        }
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../src/js/scripts.js"></script>
</body>

</html>
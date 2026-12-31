<?php
declare(strict_types=1);

date_default_timezone_set('America/Sao_Paulo');

const APP_DEBUG = true;

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    ini_set('display_startup_errors', '0');
    error_reporting(E_ALL);
}

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');

session_set_cookie_params([
    'lifetime' => 3600,
    'path' => '/',
    'domain' => '',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);

session_start();

$perfil = $_SESSION['perfil'] ?? null;
$nome = (string) ($_SESSION['nome'] ?? '');
$usuario = (string) ($_SESSION['usuario'] ?? '');
$matricula = (string) ($_SESSION['matricula'] ?? '');
$tipo = (string) ($_SESSION['tipo'] ?? '');

require_once '../control/conecta.php';

/* ---------- Charset (compatível com PDO e mysqli) ---------- */
if (isset($conn) && $conn instanceof PDO) {
    $conn->exec("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");
} elseif (isset($conn) && $conn instanceof mysqli) {
    mysqli_set_charset($conn, 'utf8mb4');
}

header('Content-Type: text/html; charset=utf-8');

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/**
 * Carrega opções para <select> a partir de uma query PDO.
 * Aceita tanto PDO quanto mysqli (auto-detecta).
 */
function carregarOpcoes($conn, string $sql, string $valueField, string $labelField): array
{
    $opcoes = [];

    try {
        if ($conn instanceof PDO) {
            $stmt = $conn->query($sql);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                if (!array_key_exists($valueField, $row) || !array_key_exists($labelField, $row)) {
                    error_log("[carregarOpcoes] Campo '{$valueField}' ou '{$labelField}' ausente no SELECT.");
                    continue;
                }
                $opcoes[] = ['value' => $row[$valueField], 'label' => $row[$labelField]];
            }
        } elseif ($conn instanceof mysqli) {
            $res = $conn->query($sql);
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    if (!array_key_exists($valueField, $row) || !array_key_exists($labelField, $row)) {
                        error_log("[carregarOpcoes] Campo '{$valueField}' ou '{$labelField}' ausente no SELECT.");
                        continue;
                    }
                    $opcoes[] = ['value' => $row[$valueField], 'label' => $row[$labelField]];
                }
                $res->free();
            }
        } else {
            error_log('[carregarOpcoes] Conexão inválida: ' . get_debug_type($conn));
        }
    } catch (Throwable $ex) {
        error_log('[carregarOpcoes] ' . $ex->getMessage());
    }

    return $opcoes;
}

$colaboradores = carregarOpcoes(
    $conn,
    "SELECT c.matricula, c.nome
     FROM tbcondutor c
     LEFT JOIN bdcorp.tbfuncionario f
            ON c.matricula COLLATE utf8mb4_unicode_ci
             = f.matricula COLLATE utf8mb4_unicode_ci
     WHERE f.status = 'Ativo' AND c.ativo = 1
     ORDER BY f.nome",
    'matricula',
    'nome'
);

$filiais = carregarOpcoes(
    $conn,
    'SELECT idtbfilial, descricao AS nome FROM bdcorp.tbfilial ORDER BY descricao',
    'idtbfilial',
    'nome'
);

$centrosCusto = carregarOpcoes(
    $conn,
    "SELECT descricao AS ccusto FROM bdcorp.tbccusto WHERE visivel = 1 ORDER BY descricao",
    'ccusto',
    'ccusto'
);

$fornecedores = carregarOpcoes(
    $conn,
    'SELECT idtbfornecedor, fantasia FROM tbfornecedor WHERE tipo = 4 ORDER BY fantasia',
    'idtbfornecedor',
    'fantasia'
);

$placas = carregarOpcoes(
    $conn,
    'SELECT placa, placa FROM tbveiculo WHERE statusvel = 1 ORDER BY placa',
    'placa',
    'placa'
);
?>
<!doctype html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Cadastro de multa">
    <meta name="author" content="FFA">
    <link rel="icon" type="image/png" href="../src/images/favicon.png">
    <title>Cadastro de Multa</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <link href="../src/css/styles.css" rel="stylesheet">

    <style>
        body {
            background: #f5f7fb;
        }

        a {
            text-decoration: none;
            color: black;
        }

        .fa-arrow-left {
            background-color: #fff;
            border-radius: 50%;
        }

        .page-shell {
            max-width: 1180px;
        }

        .form-section {
            background: #fff;
            border: 1px solid rgba(15, 23, 42, .08);
            border-radius: .5rem;
            box-shadow: 0 .5rem 1.5rem rgba(15, 23, 42, .06);
        }

        .section-title {
            color: #344054;
            font-size: .95rem;
            font-weight: 700;
            text-transform: uppercase;
        }

        .required {
            color: #dc3545;
            font-weight: 700;
        }

        .select2-container--bootstrap-5 .select2-selection {
            min-height: calc(2.5rem + 2px);
            font-size: 1rem;
        }

        .select2-container--bootstrap-5 .select2-selection--single .select2-selection__rendered {
            line-height: calc(2.5rem + 2px);
        }

        .was-validated .select2-container--bootstrap-5 .select2-selection,
        .select2-container--bootstrap-5.invalid .select2-selection {
            border-color: #dc3545;
        }

        .form-section .select2-container--bootstrap-5 .select2-selection {
            border: 1px solid #dee2e6;
            border-radius: 0.375rem;
        }

        .form-section .select2-container--bootstrap-5 .select2-selection:hover {
            border-color: #86b7fe;
        }
    </style>
</head>

<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../menu.php'; ?>

    <div id="layoutSidenav_content">
        <main class="container page-shell py-4">
            <div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-2 mb-4">
                <div>
                    <h1 class="h3 mb-1">
                        <a href="./multasfrota.php"><i class="fa-solid fa-arrow-left p-2"></i></a>
                        Cadastro de Multa
                    </h1>
                    <p class="text-muted mb-0">Preencha os dados da infração para registrar a multa.</p>
                </div>
                <span class="badge text-bg-light border align-self-start align-self-lg-center">
                    Usuário: <?= e($nome ?: $usuario) ?>
                </span>
            </div>

            <form method="post" action="./control/cadastrarmulta.php" id="formCadastroMulta" novalidate>
                <input type="hidden" name="matr_autor" id="matr_autor" value="<?= e($matricula) ?>">

                <section class="form-section p-3 p-md-4 mb-3">
                    <h2 class="section-title mb-3">Dados iniciais</h2>
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="placa">Placa <span class="required">*</span></label>
                            <select class="form-select select2-init" name="placa" id="placa" required>
                                <option value="">Selecione a placa</option>
                                <?php foreach ($placas as $placa): ?>
                                    <option value="<?= e((string) $placa['value']) ?>"><?= e((string) $placa['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecione uma placa.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="filial">Filial <span class="required">*</span></label>
                            <select class="form-select select2-init" name="filial" id="filial" required>
                                <option value="">Selecione a filial</option>
                                <?php foreach ($filiais as $filial): ?>
                                    <option value="<?= e((string) $filial['value']) ?>"><?= e((string) $filial['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecione uma filial.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="ccusto">Centro de custo <span
                                    class="required">*</span></label>
                            <select class="form-select select2-init" name="ccusto" id="ccusto" required>
                                <option value="">Selecione o centro de custo</option>
                                <?php foreach ($centrosCusto as $centro): ?>
                                    <option value="<?= e((string) $centro['value']) ?>"><?= e((string) $centro['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecione um centro de custo.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="fornecedor">Fornecedor <span
                                    class="required">*</span></label>
                            <select class="form-select select2-init" name="fornecedor" id="fornecedor" required>
                                <option value="">Selecione o fornecedor</option>
                                <?php foreach ($fornecedores as $fornecedor): ?>
                                    <option value="<?= e((string) $fornecedor['value']) ?>">
                                        <?= e((string) $fornecedor['label']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="invalid-feedback">Selecione um fornecedor.</div>
                        </div>
                    </div>
                </section>

                <section class="form-section p-3 p-md-4 mb-3">
                    <h2 class="section-title mb-3">Infração</h2>
                    <div class="row g-3">
                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="anotacao">Anotação</label>
                            <textarea class="form-control" name="anotacao" id="anotacao" rows="3"
                                placeholder="Deixe aqui sua anotação"></textarea>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="tipoinfracao">Tipo de infração <span
                                    class="required">*</span></label>
                            <select name="tipoinfracao" id="tipoinfracao" class="form-select select2-init" required>
                                <option value="">Selecione tipo de infração</option>
                                <option value="NOTIFICAÇÃO">Notificação</option>
                                <option value="MULTA">Multa</option>
                                <option value="MULTA FORA DO PRAZO">Multa fora do prazo</option>
                                <option value="AGRAVO">Agravo</option>
                            </select>
                            <div class="invalid-feedback">Selecione o tipo de infração.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="autoinfracao">Número do auto <span
                                    class="required">*</span></label>
                            <input type="text" class="form-control text-uppercase" name="autoinfracao" id="autoinfracao"
                                placeholder="Nº do auto de infração" required>
                            <div class="invalid-feedback">Informe o número do auto.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="datainfracao">Data da infração <span
                                    class="required">*</span></label>
                            <input type="date" class="form-control" name="datainfracao" id="datainfracao" required>
                            <div class="invalid-feedback">Informe a data da infração.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="horainfracao">Hora da infração <span
                                    class="required">*</span></label>
                            <input type="time" class="form-control" name="horainfracao" id="horainfracao" required>
                            <div class="invalid-feedback">Informe a hora da infração.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="datalimitecond">Limite para condutor <span
                                    class="required">*</span></label>
                            <input type="date" class="form-control" name="datalimitecond" id="datalimitecond" required>
                            <div class="invalid-feedback">Informe a data limite.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="datalimiteloc">Limite para locadora <span
                                    class="required">*</span></label>
                            <input type="date" class="form-control" name="datalimiteloc" id="datalimiteloc" required>
                            <div class="invalid-feedback">Informe a data limite.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="expedicao">Multa expedida em <span
                                    class="required">*</span></label>
                            <input type="date" class="form-control" name="expedicao" id="expedicao" required>
                            <div class="invalid-feedback">Informe a data de expedição.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="recebimento">Multa recebida em <span
                                    class="required">*</span></label>
                            <input type="date" class="form-control" name="recebimento" id="recebimento" required>
                            <div class="invalid-feedback">Informe a data de recebimento.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="vencimento">Vencimento da multa <span
                                    class="required">*</span></label>
                            <input type="date" class="form-control" name="vencimento" id="vencimento" required>
                            <div class="invalid-feedback">Informe a data de vencimento.</div>
                        </div>
                    </div>
                </section>

                <section class="form-section p-3 p-md-4 mb-3">
                    <h2 class="section-title mb-3">Valores e classificação</h2>
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="codigom">Código da multa <span
                                    class="required">*</span></label>
                            <input type="text" class="form-control" name="codigom" id="codigom" inputmode="numeric"
                                placeholder="000-00" required>
                            <div class="invalid-feedback">Informe o código da multa.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="pontos">Pontos <span class="required">*</span></label>
                            <input type="number" class="form-control" name="pontos" id="pontos" min="0" step="1"
                                placeholder="Nº de pontos" required>
                            <div class="invalid-feedback">Informe a pontuação.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="gravidade">Gravidade <span class="required">*</span></label>
                            <select name="gravidade" id="gravidade" class="form-select select2-init" required>
                                <option value="">Selecione a gravidade</option>
                                <option value="LEVE">Leve</option>
                                <option value="MEDIA">Média</option>
                                <option value="GRAVE">Grave</option>
                                <option value="GRAVISSIMA">Gravíssima</option>
                            </select>
                            <div class="invalid-feedback">Selecione a gravidade.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="valor">Valor da multa <span class="required">*</span></label>
                            <input type="text" class="form-control valor" name="valor" id="valor" inputmode="decimal"
                                placeholder="R$ 0,00" required>
                            <div class="invalid-feedback">Informe o valor da multa.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="valdesconto">Valor do desconto</label>
                            <input type="text" class="form-control valor" name="valdesconto" id="valdesconto"
                                inputmode="decimal" placeholder="R$ 0,00">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="juros">Juros (%)</label>
                            <input type="text" class="form-control" name="juros" id="juros" inputmode="decimal"
                                placeholder="000.00" maxlength="6">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="valtotal">Valor total</label>
                            <input type="text" class="form-control valor" name="valtotal" id="valtotal"
                                inputmode="decimal" placeholder="R$ 0,00">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="valcomdesc">Valor com desconto</label>
                            <input type="text" class="form-control valor" name="valcomdesc" id="valcomdesc"
                                inputmode="decimal" placeholder="R$ 0,00">
                        </div>
                    </div>
                </section>

                <section class="form-section p-3 p-md-4 mb-3">
                    <h2 class="section-title mb-3">Local e condutor</h2>
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="orgao">Órgão autuador <span class="required">*</span></label>
                            <input type="text" class="form-control text-uppercase" name="orgao" id="orgao"
                                placeholder="Nome do órgão" required>
                            <div class="invalid-feedback">Informe o órgão autuador.</div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="endereco">Endereço <span class="required">*</span></label>
                            <input type="text" class="form-control text-uppercase" name="endereco" id="endereco"
                                placeholder="Endereço" required>
                            <div class="invalid-feedback">Informe o endereço.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="municipio">Município <span class="required">*</span></label>
                            <input type="text" class="form-control text-uppercase" name="municipio" id="municipio"
                                placeholder="Município" required>
                            <div class="invalid-feedback">Informe o município.</div>
                        </div>

                        <div class="col-12 col-lg-6">
                            <label class="form-label" for="descricao">Descrição da multa</label>
                            <textarea class="form-control" name="descricao" id="descricao" rows="3"
                                placeholder="Descrição da infração"></textarea>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="nomec">Nome do colaborador <span
                                    class="required">*</span></label>
                            <input
                                type="text"
                                class="form-control"
                                id="nomec"
                                placeholder="Selecione a placa e informe a data"
                                readonly
                                required
                            >
                            <!-- Mantém a matrícula no POST em nomec, como no select antigo -->
                            <input type="hidden" name="nomec" id="nomec_hidden">
                            <div class="invalid-feedback">Informe o condutor.</div>
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="matriculac">Matrícula do condutor <span
                                    class="required">*</span></label>
                            <input type="text" class="form-control" name="matriculac" id="matriculac"
                                inputmode="numeric" maxlength="6" placeholder="Matrícula" required readonly>
                            <div class="invalid-feedback">Informe a matrícula do condutor.</div>
                        </div>
                    </div>
                </section>

                <section class="form-section p-3 p-md-4 mb-3">
                    <h2 class="section-title mb-3">Recursos e protocolo</h2>
                    <div class="row g-3">
                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="datarecorg">Data de recurso ao órgão</label>
                            <input type="date" class="form-control" name="datarecorg" id="datarecorg">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="protrecorg">Protocolo de recurso</label>
                            <input type="text" class="form-control" name="protrecorg" id="protrecorg">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="datanumprotocolo">Protocolo da multa</label>
                            <input type="text" class="form-control" name="datanumprotocolo" id="datanumprotocolo">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="expprotocolo">Dia de expedição</label>
                            <input type="date" class="form-control" name="expprotocolo" id="expprotocolo">
                        </div>

                        <div class="col-12 col-md-6 col-lg-3">
                            <label class="form-label" for="recprotocolo">Dia de recebimento</label>
                            <input type="date" class="form-control" name="recprotocolo" id="recprotocolo">
                        </div>
                    </div>
                </section>

                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4">
                    <p class="text-danger mb-0"><strong>*</strong> Campos obrigatórios.</p>
                    <div>
                        <a class="btn btn-danger px-4" href="./multasfrota.php">
                            <i class="fa-solid fa-x me-2"></i>Cancelar
                        </a>
                        <button class="btn btn-success px-4" type="submit" id="btnSubmit">
                            <i class="fa-solid fa-check me-2"></i>Confirmar cadastro
                        </button>
                    </div>
                </div>
            </form>
        </main>

        <footer class="py-4 bg-white border-top">
            <div class="container page-shell">
                <div class="text-muted small">Copyright &copy; FFA Infraestrutura</div>
            </div>
        </footer>
    </div>

    <!-- ============================
         SCRIPTS (ORDEM IMPORTA)
         ============================ -->
    <!-- 1) Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- 2) jQuery (3.x, exigido pelo Select2 4.1) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- 3) Plugins de máscara -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>

    <!-- 4) Select2 (JS + i18n) -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>

    <!-- 5) Scripts do template -->
    <script src="../src/js/scripts.js"></script>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function (event) {
            event.preventDefault();
            document.body.classList.toggle('sb-sidenav-toggled');
        });
    </script>

    <script>

        (() => {
            'use strict';

            const form = document.getElementById('formCadastroMulta');
            const submitButton = document.getElementById('btnSubmit');

            const selectPlaca = document.getElementById('placa');
            const dataInfracao = document.getElementById('datainfracao');

            const nomeCondutor = document.getElementById('nomec');
            const matriculaCondutor = document.getElementById('matriculac');
            const nomeHidden = document.getElementById('nomec_hidden');

            const uppercaseFields = document.querySelectorAll('.text-uppercase');

            let consultaAtual = 0;
            let condutorEncontrado = false;

            /* -------- Select2 -------- */

            if (window.jQuery && jQuery.fn.select2) {
                jQuery('.select2-init').select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Selecione uma opção',
                    allowClear: false,
                    language: 'pt-BR'
                });
            }

            /* -------- Limpar condutor -------- */

            function limparCondutor(mensagem = 'Selecione placa e data') {
                condutorEncontrado = false;

                if (nomeCondutor) {
                    nomeCondutor.value = '';
                    nomeCondutor.placeholder = mensagem;
                    nomeCondutor.classList.remove('is-invalid');
                }

                if (matriculaCondutor) {
                    matriculaCondutor.value = '';
                    matriculaCondutor.placeholder = mensagem;
                    matriculaCondutor.classList.remove('is-invalid');
                }

                if (nomeHidden) {
                    nomeHidden.value = '';
                }
            }

            /* -------- Consulta do condutor -------- */

            async function buscarCondutor() {
                const placa = selectPlaca?.value?.trim() ?? '';
                const data = dataInfracao?.value ?? '';
                const idConsulta = ++consultaAtual;

                console.log('[Evento de consulta]', { placa, data });

                limparCondutor();

                if (!placa || !data) {
                    console.log('[Consulta não iniciada] Informe placa e data.');
                    return;
                }

                if (!nomeCondutor || !matriculaCondutor || !nomeHidden) {
                    console.error(
                        '[Erro de HTML] Verifique os elementos #nomec, #matriculac e #nomec_hidden.'
                    );
                    return;
                }

                nomeCondutor.placeholder = 'Consultando...';
                matriculaCondutor.placeholder = 'Consultando...';

                try {
                    // Mantido o mesmo padrão de caminho usado pelo formulário.
                    const url = new URL(
                        './control/buscar_condutor.php',
                        window.location.href
                    );

                    url.searchParams.set('placa', placa);
                    url.searchParams.set('data', data);

                    console.log('[FETCH INICIADO]', url.href);

                    const response = await fetch(url.href, {
                        method: 'GET',
                        headers: {
                            'Accept': 'application/json'
                        },
                        cache: 'no-store'
                    });

                    const texto = await response.text();

                    console.log('[HTTP STATUS]', response.status);
                    console.log('[RESPOSTA PHP]', texto);

                    let resultado;

                    try {
                        resultado = JSON.parse(texto);
                    } catch (parseError) {
                        throw new Error(
                            'O PHP não retornou JSON válido. Confira o caminho do endpoint e os erros PHP.'
                        );
                    }

                    if (idConsulta !== consultaAtual) return;

                    if (!response.ok || !resultado.ok) {
                        throw new Error(
                            resultado.error || 'Nenhum condutor encontrado para essa placa e data.'
                        );
                    }

                    if (!resultado.nome || !resultado.matricula) {
                        throw new Error('A resposta não contém nome ou matrícula do condutor.');
                    }

                    nomeCondutor.value = resultado.nome;
                    matriculaCondutor.value = resultado.matricula;
                    nomeHidden.value = resultado.matricula;

                    nomeCondutor.placeholder = '';
                    matriculaCondutor.placeholder = '';

                    nomeCondutor.classList.remove('is-invalid');
                    matriculaCondutor.classList.remove('is-invalid');

                    condutorEncontrado = true;

                    console.log('[CONDUTOR ENCONTRADO]', resultado);

                } catch (error) {
                    if (idConsulta !== consultaAtual) return;

                    limparCondutor('Condutor não encontrado');

                    nomeCondutor?.classList.add('is-invalid');
                    matriculaCondutor?.classList.add('is-invalid');

                    console.error('[ERRO AO BUSCAR CONDUTOR]', error);
                }
            }

            selectPlaca?.addEventListener('change', buscarCondutor);
            dataInfracao?.addEventListener('change', buscarCondutor);

            /* -------- Uppercase -------- */

            uppercaseFields.forEach((field) => {
                field.addEventListener('input', () => {
                    field.value = field.value.toLocaleUpperCase('pt-BR');
                });
            });

            /* -------- Somente números -------- */

            const numericFields = ['matriculac'];

            numericFields.forEach((id) => {
                const field = document.getElementById(id);

                if (!field) return;

                field.addEventListener('input', () => {
                    field.value = field.value.replace(/\D/g, '');
                });
            });

            /* -------- Máscaras -------- */

            if (window.jQuery && jQuery.fn.mask) {
                jQuery('#codigom').mask('000-00');
            }

            if (window.jQuery && jQuery.fn.maskMoney) {
                jQuery('.valor').maskMoney({
                    prefix: 'R$ ',
                    allowNegative: false,
                    thousands: '.',
                    decimal: ',',
                    affixesStay: true
                });

                jQuery('#juros').maskMoney({
                    allowNegative: false,
                    decimal: '.',
                    affixesStay: false
                });
            }

            /* -------- Validação do formulário -------- */

            form.addEventListener('submit', (event) => {
                let isValid = true;

                const selects = document.querySelectorAll('.select2-init');

                selects.forEach((select) => {
                    const wrapper = jQuery(select).next('.select2-container');

                    if (select.hasAttribute('required') && !select.value) {
                        select.classList.add('is-invalid');
                        wrapper.addClass('invalid');
                        isValid = false;
                    } else {
                        select.classList.remove('is-invalid');
                        wrapper.removeClass('invalid');
                    }
                });

                // Verifica se o condutor foi localizado.
                if (
                    !condutorEncontrado ||
                    !nomeCondutor.value ||
                    !matriculaCondutor.value ||
                    !nomeHidden.value
                ) {
                    nomeCondutor.classList.add('is-invalid');
                    matriculaCondutor.classList.add('is-invalid');

                    isValid = false;
                }

                if (!form.checkValidity() || !isValid) {
                    event.preventDefault();
                    event.stopPropagation();

                    form.classList.add('was-validated');

                    const primeiroInvalido = form.querySelector(
                        '.is-invalid, :invalid'
                    );

                    if (primeiroInvalido) {
                        primeiroInvalido.focus();
                    }

                    return;
                }

                submitButton.disabled = true;

                submitButton.innerHTML =
                    '<i class="fa-solid fa-spinner fa-spin me-2"></i>Processando...';
            });

        })();
    </script>

</body>

</html>
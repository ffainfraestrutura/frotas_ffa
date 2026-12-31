<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600;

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
    echo "<script>alert('Você deve logar para ter acesso');window.location='../index.php'</script>";
    exit;
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script>alert('Você não tem permissão');window.location='../index.php'</script>";
    exit;
} elseif (
    $matricula1 == '160030' ||
    $matricula1 == '500422' ||
    $matricula1 == '501285' ||
    $matricula1 == '410039' ||
    $matricula1 == '501640' ||
    $matricula1 == '500459' ||
    $matricula1 == '411425' ||
    $matricula1 == '003931'
) {
    echo "<script>alert('Você não tem permissão');window.location='../index.php'</script>";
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

$nome = '';
$matriculaFunc = '';

if (!empty($matricula)) {
    $sql = "SELECT nome, matricula FROM bdcorp.tbfuncionario WHERE matricula = '$matricula';";
    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

    while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
        $nome = $row['nome'];
        $matriculaFunc = $row['matricula'];
    }
}

if (empty($matriculaFunc)) {
    $matriculaFunc = $matricula;
}

$nomeSafe = htmlspecialchars((string)$nome, ENT_QUOTES, 'UTF-8');
$matriculaFuncSafe = htmlspecialchars((string)$matriculaFunc, ENT_QUOTES, 'UTF-8');
$matriculaAutorSafe = htmlspecialchars((string)$matricula1, ENT_QUOTES, 'UTF-8');
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Cadastro de CNH" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="../src/images/favicon.png" />

    <title>Cadastro de CNH | Frotas</title>

    <link href="../src/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />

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
    </style>
</head>

<body class="sb-nav-fixed sb-sidenav-toggled">

    <?php include "../menu.php"; ?>

    <div id="layoutSidenav_content">
        <main class="mb-4">
            <div class="container-fluid px-4 mt-4" style="max-width: 1140px;">

                <div class="page-header-card mb-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div>
                        <h1 class="h3 mb-1 fw-bold">
                            <i class="fas fa-id-card-alt me-2"></i>Cadastro de CNH
                        </h1>
                        <p class="mb-0 text-light opacity-75 small">
                            Preencha os dados da Carteira Nacional de Habilitação e anexe o documento do colaborador.
                        </p>
                    </div>
                    <div>
                        <a href="./listagemfuncionarios2.php" class="btn btn-outline-light btn-sm px-3 py-2 rounded-pill">
                            <i class="fas fa-arrow-left me-1"></i> Voltar à Listagem
                        </a>
                    </div>
                </div>

                <form method="post" action="https://ffa.frotas.painel-telecom.com/gestao/control/cadastrarcnh.php" enctype="multipart/form-data">

                    <input type="hidden" name="matr_autor" value="<?= $matriculaAutorSafe ?>">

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
                                    <input class="form-control" type="text" name="matricula" id="matricula" value="<?= $matriculaFuncSafe ?>" placeholder="000000" maxlength="6" required>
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
                                    <input class="form-control" type="text" name="cnh" id="cnh" required placeholder="000000000000" maxlength="12">
                                </div>

                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label" for="validade">
                                        Validade <span class="required-mark">*</span>
                                    </label>
                                    <input class="form-control" type="date" name="validade" id="validade" required>
                                </div>

                                <div class="col-6 col-sm-4 col-lg-2">
                                    <label class="form-label" for="uf">
                                        U.F. <span class="required-mark">*</span>
                                    </label>
                                    <select class="form-select" id="uf" name="uf" required>
                                        <option value="AC">AC</option>
                                        <option value="AL">AL</option>
                                        <option value="AP">AP</option>
                                        <option value="AM">AM</option>
                                        <option value="BA">BA</option>
                                        <option value="CE">CE</option>
                                        <option value="DF">DF</option>
                                        <option value="ES">ES</option>
                                        <option value="GO">GO</option>
                                        <option value="MA">MA</option>
                                        <option value="MT">MT</option>
                                        <option value="MS">MS</option>
                                        <option value="MG">MG</option>
                                        <option value="PA">PA</option>
                                        <option value="PB">PB</option>
                                        <option value="PR">PR</option>
                                        <option value="PE">PE</option>
                                        <option value="PI">PI</option>
                                        <option value="RJ" selected>RJ</option>
                                        <option value="RN">RN</option>
                                        <option value="RS">RS</option>
                                        <option value="RO">RO</option>
                                        <option value="RR">RR</option>
                                        <option value="SC">SC</option>
                                        <option value="SP">SP</option>
                                        <option value="SE">SE</option>
                                        <option value="TO">TO</option>
                                    </select>
                                </div>

                                <div class="col-6 col-sm-4 col-lg-3">
                                    <label class="form-label" for="categoria">
                                        Categoria <span class="required-mark">*</span>
                                    </label>
                                    <input class="form-control" type="text" name="categoria" id="categoria" placeholder="Ex.: B, AB, D, AE" maxlength="3" required>
                                </div>

                                <div class="col-12 col-sm-4 col-lg-3">
                                    <label class="form-label" for="pontos">
                                        Pontos na CNH
                                    </label>
                                    <input class="form-control" type="text" name="pontos" id="pontos" value="0" placeholder="0" maxlength="3" inputmode="numeric" pattern="[0-9]{1,3}">
                                </div>

                                <div class="col-12 col-sm-6 col-lg-4">
                                    <label class="form-label" for="consulta">
                                        Consulta ao DETRAN <span class="required-mark">*</span>
                                    </label>
                                    <input class="form-control" type="date" name="consulta" id="consulta" required>
                                </div>

                                <div class="col-12 col-sm-6 col-lg-5">
                                    <label class="form-label" for="suspensa">
                                        CNH Suspensa? <span class="required-mark">*</span>
                                    </label>
                                    <select name="suspensa" id="suspensa" class="form-select" required>
                                        <option value="0" selected>Não</option>
                                        <option value="1">Sim</option>
                                    </select>
                                </div>

                                <!-- Novo campo: Documento -->
                                <div class="col-12 col-md-6">
                                    <label class="form-label" for="documento">
                                        Documento Adicional
                                    </label>
                                    <input
                                        class="form-control"
                                        type="text"
                                        name="documento"
                                        id="documento"
                                        maxlength="100"
                                        placeholder="RG, CPF, Carteira de Trabalho, etc."
                                    >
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
                                <div class="col-12 col-md-7">
                                    <label class="form-label" for="arquivo">
                                        Anexar Habilitação
                                    </label>
                                    <input class="form-control" type="file" name="arquivo" id="arquivo" accept=".jpg, .jpeg, .png, .gif, .pdf">
                                    <div class="form-text text-muted">
                                        Formatos aceitos: JPG, PNG, GIF ou PDF.
                                    </div>
                                </div>

                                <div class="col-12 col-md-5 text-md-end">
                                    <span class="small text-danger fw-semibold">
                                        <span class="required-mark">*</span> Campos obrigatórios
                                    </span>
                                </div>
                            </div>

                            <hr class="my-4">

                            <div class="d-flex flex-wrap justify-content-end gap-3">
                                <a class="btn btn-outline-danger btn-action" href="./listagemfuncionarios2.php">
                                    <i class="fas fa-times"></i> Cancelar cadastro
                                </a>
                                <button class="btn btn-success btn-action" type="submit">
                                    <i class="fas fa-check"></i> Confirmar cadastro
                                </button>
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

    </div><!-- div para fechar a div que fica aberta no menu.php -->

    <script>
        $(document).ready(function () {
            $('#cnh').mask('000000000000', { reverse: true });
            $('#pontos').mask('000', { reverse: true });

            $("#nome, #categoria").on("input", function () {
                $(this).val($(this).val().toUpperCase());
            });
        });
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../src/js/scripts.js"></script>

</body>
</html>
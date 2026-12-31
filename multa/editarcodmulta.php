<?php

ini_set('display_errors', 0);
error_reporting(0);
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
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
} elseif ($perfil == '0' || $perfil == '1' || $perfil == '2' || $perfil == '3') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
} elseif (
    $matricula1 == '160030' ||
    $matricula1 == '410109' ||
    $matricula1 == '500422' ||
    $matricula1 == '501285' ||
    $matricula1 == '410039' ||
    $matricula1 == '501640' ||
    $matricula1 == '500459' ||
    $matricula1 == '411425' ||
    $matricula1 == '003931'
) {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;
$_SESSION['tipo'] = $tipo;

$idtbacodmulta = $_POST['idtbacodmulta'] ?? null;

include "../conecta2.php";

header("Content-type: text/html; charset=utf-8");

?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA" />
    <meta name="author" content="FFA" />

    <link rel="icon" type="image/png" href="../src/images/favicon.png" />

    <title>Editar Código Multa</title>

    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
    <link href="../src/css/styles.css" rel="stylesheet" />

</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

    <!-- nav -->
    <?php include "../menu.php"; ?>

    <div id="layoutSidenav_content">

        <main style="width: 100%;">

            <div class="container-fluid px-4" style="width: 100%;">

                <h1 class="h1 pt-2 pb-2 m-auto text-center">
                    Editar Código de Multa
                </h1>

                <!-- div do formulario -->
                <div>

                    <form method="post" action="./control/editarcodmulta.php" style="width: 80%;" class="m-auto">

                        <?php

                        $sql = "SELECT * FROM bdfrota.tbacodmulta WHERE idtbacodmulta = '$idtbacodmulta';";

                        $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));

                        while ($row = app_fetch_array($resultado, PDO::FETCH_ASSOC)) {

                            $idtbacodmulta = $row['idtbacodmulta'];
                            $codigo = $row['codigomulta'];
                            $descricao = $row['descricao'];
                            $infrator = $row['infrator'];
                            $valor = $row['valor'];
                            $pontos = $row['pontos'];
                            $valorcdesc = $row['valorcdesc'];
                            $valorsdesc = $row['valorsdesc'];
                            $valorjuros = $row['valorjuros'];
                            $gravidade = $row['gravidade'];
                        }

                        // Tratando valores vazios ou nulos
                        $valor = ($valor === null || trim((string) $valor) === '') ? '0' : $valor;
                        $valorcdesc = ($valorcdesc === null || trim((string) $valorcdesc) === '') ? '0' : $valorcdesc;
                        $valorsdesc = ($valorsdesc === null || trim((string) $valorsdesc) === '') ? '0' : $valorsdesc;
                        $valorjuros = ($valorjuros === null || trim((string) $valorjuros) === '') ? '0' : $valorjuros;

                        // Formatação monetária
                        $valor = "R$ " . number_format((float) $valor, 2, ',', '.');
                        $valorcdesc = "R$ " . number_format((float) $valorcdesc, 2, ',', '.');
                        $valorsdesc = "R$ " . number_format((float) $valorsdesc, 2, ',', '.');
                        $valorjuros = "R$ " . number_format((float) $valorjuros, 2, ',', '.');

                        print "

                        <!-- div cadastro -->
                        <div class='d-flex input-group-sm col-sm-10 m-auto justify-content-start'>

                            <input type='hidden' name='idtbacodmulta' id='idtbacodmulta' value='$idtbacodmulta'>
                            <input type='hidden' name='matr_autor' id='matr_autor' value='$matricula1'>

                            <div>
                                <label class='form-label mb-0' for='codigo'>
                                    Código da multa:<span style='color: red;'>*</span>
                                </label>

                                <input class='form-control' type='text' name='codigo' id='codigo'
                                    onkeypress='return event.charCode >= 48 && event.charCode <= 57'
                                    value='$codigo' required>
                            </div>

                            <div class='ms-2'>
                                <label class='form-label mb-0' for='pontos'>
                                    Pontos:<span style='color: red;'>*</span>
                                </label>

                                <input class='form-control' type='text' name='pontos' id='pontos'
                                    onkeypress='return event.charCode >= 48 && event.charCode <= 57'
                                    value='$pontos' required>
                            </div>

                            <div class='ms-2'>
                                <label class='form-label mb-0' for='valor'>Valor:</label>

                                <input class='form-control valor' type='text' name='valor' id='valor'
                                    value='$valor'>
                            </div>

                        </div>

                        <!-- div descrição -->
                        <div class='mt-2 col-sm-10 m-auto'>

                            <label class='form-label mb-0' for='descricao'>
                                Descrição:<span style='color: red;'>*</span>
                            </label>

                            <input class='form-control' style='width: 84%;' type='text'
                                name='descricao' id='descricao' value='$descricao' required>

                        </div>

                        <div class='mt-2 col-sm-10 m-auto d-flex justify-content-start'>

                            <!-- div infrator -->
                            <div class='col-sm-4'>

                                <label class='form-label mb-0' for='infrator'>
                                    Infrator:<span style='color: red;'>*</span>
                                </label>

                                <input class='form-control' type='text' name='infrator'
                                    id='infrator' value='$infrator' required>

                            </div>

                            <div class='ms-2 col-sm-4'>

                            <label class='form-label mb-0' for='gravidade'>
                                Gravidade:<span style='color: red;'>*</span>
                            </label>

                            <select class='form-select' name='gravidade' id='gravidade' required>

                                <option value=''>SELECIONE...</option>

                                <option value='LEVE' <?= ($gravidade == 'LEVE') ? 'selected' : '' ?>
                                    LEVE
                                </option>

                                <option value='MÉDIA' <?= ($gravidade == 'MEDIA') ? 'selected' : '' ?>
                                    MÉDIA
                                </option>

                                <option value='GRAVE' <?= ($gravidade == 'GRAVE') ? 'selected' : '' ?>
                                    GRAVE
                                </option>

                                <option value='GRAVÍSSIMA' <?= ($gravidade == 'GRAVÍSSIMA') ? 'selected' : '' ?>
                                    GRAVÍSSIMA
                                </option>

                            </select>

                        </div>

                        </div>";

                        ?>

                        <!-- div gravidade -->
                        

                        <?php

                        print "

                        <!-- div valor com desconto, valor sem desconto e valor juros -->
                        <div class='mt-2 d-flex input-group-sm col-sm-10 m-auto justify-content-start'>

                            <!-- div valor com desconto -->
                            <div>

                                <label class='form-label mb-0' for='valorcdesc'>
                                    Valor com Desconto:
                                </label>

                                <input class='form-control valor' type='text'
                                    name='valorcdesc' id='valorcdesc' value='$valorcdesc'>

                            </div>

                            <!-- div valor sem desconto -->
                            <div class='ms-2'>

                                <label class='form-label mb-0' for='valorsdesc'>
                                    Valor sem desconto:
                                </label>

                                <input class='form-control valor' type='text'
                                    name='valorsdesc' id='valorsdesc' value='$valorsdesc'>

                            </div>

                            <!-- div valor juros -->
                            <div class='ms-2'>

                                <label class='form-label mb-0' for='valorjuros'>
                                    Valor juros:
                                </label>

                                <input class='form-control valor' type='text'
                                    name='valorjuros' id='valorjuros' value='$valorjuros'>

                            </div>

                        </div>";

                        ?>

                        <!-- div texto campos obrigatório -->
                        <div style="color: red;" class="mt-4 border-top border-dark pt-2 col-sm-10 m-auto">

                            <p>* Campos obrigatórios.</p>

                        </div>

                        <!-- div botão -->
                        <div class="mt-3 pb-2 d-flex col-sm-12 justify-content-center">

                            <div>
                                <button class="btn btn-success" type="submit">
                                    Confirmar edição
                                </button>
                            </div>

                            <div class="ms-5">
                                <a class="btn btn-danger" href="./listagemcodmulta.php">
                                    Descartar edição
                                </a>
                            </div>

                        </div>

                    </form>

                </div>

            </div>

        </main>

        <footer class="py-4 bg-light mt-auto" style="position: fixed; bottom: 0; start: 0; width: 100%;">

            <div class="container-fluid px-4">

                <div class="d-flex align-items-center justify-content-between small">

                    <div class="text-muted">
                        Copyright &copy; FFA Infraestrutura
                    </div>

                </div>

            </div>

        </footer>

    </div>

    <!-- jquery 3.7 -->
    <script type="text/javascript" src="https://code.jquery.com/jquery-3.7.0.js"></script>

    <!-- datatables 1.13 -->
    <script type="text/javascript" src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

    <!-- fontawesome -->
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!-- bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>

    <!-- scripts próprios -->
    <script src="../src/js/scripts.js"></script>

    <!-- script local -->
    <script type="text/javascript">

        $(document).ready(function () {

            // Formatação monetária dos campos
            $('.valor').maskMoney({
                prefix: 'R$ ',
                allowNegative: true,
                thousands: '.',
                decimal: ',',
                affixesStay: true
            });

        });

    </script>

</body>

</html>

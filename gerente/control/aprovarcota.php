<?php
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../config/session.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    die('Não foi possível iniciar a sessão.');
}

$nome = $_SESSION['nome'] ?? null;
$usuariof = $_SESSION['usuario'] ?? null;
$matricula = $_SESSION['matricula'] ?? null;

if (empty($matricula)) {
    die('Sessão inválida. Faça login novamente.');
}

$hoje = date('Y-m-d H:i:s');
?>
<head>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <?php
    include("../../conecta.php");
    include_once "../../func/log.php";
    include_once "../../func/saldocartao.php";
    include_once "../../func/consultacartao.php";

    $matriculaf = is_string($_POST['matriculasup'] ?? null) ? trim($_POST['matriculasup']) : '';
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $idtbsaldo = $_POST['idtbsaldo'] ?? '';
    $decisao = is_string($_POST['decisao'] ?? null) ? $_POST['decisao'] : '';
    if (!$id || $id < 1 || !preg_match('/^[0-9]+$/D', $matriculaf) || !in_array($decisao, ['1', '2'], true)) {
        exit('Pedido ou decisão inválidos. Atualize a tela e tente novamente.');
    }
    // A recusa envia apenas a identificação do pedido; não depende dos campos de crédito.
    if ($decisao === '1') {
        $stmtRecusa = app_db('FROTAS')->prepare(
            'UPDATE bdfrota.tbpedidoscoordcota SET flag = 1 WHERE idtbpedidoscoordcota = :id AND matricula = :matricula AND flag = 0'
        );
        $stmtRecusa->execute([':id' => $id, ':matricula' => $matriculaf]);
        if ($stmtRecusa->rowCount() !== 1) {
            exit('Pedido não encontrado ou já processado. Atualize a tela.');
        }
        enviarlog($hoje, 'Não aceitou cota extra', 2, $matriculaf, $matricula, 0, 0);
        echo "<script>alert('Pedido não aceito!');window.location='../aprovarcota.php';</script>";
        exit;
    }

    function normalizarValorMoeda($valor)
    {
        $valor = trim((string) $valor);

        if ($valor === '') {
            return '';
        }

        if (strpos($valor, ',') !== false) {
            $valor = str_replace('.', '', $valor);
            $valor = str_replace(',', '.', $valor);
        }

        return $valor;
    }

    $valor = normalizarValorMoeda($_POST["valor"]);
    $valor_ant = normalizarValorMoeda($_POST["valor_ant"]);
    $orcpedido = normalizarValorMoeda($_POST["orcpedido"]);
    $tipocota = 0;

    if ($valor == '') {
        $valor = $orcpedido;
    }

    $sql = "SELECT valor FROM bdcorp.tbgerente where matricula = '$matricula'";
    $resultado = app_query($sql) or die(app_db_error());
    $row = app_fetch_array($resultado);
    $saldosup = (float) $row[0];
    $valor = (float) $valor;
    $orcpedido = (float) $orcpedido;

    if ($decisao == 2) {

        if ($valor > $saldosup) {

            echo "<script language='javascript' type='text/javascript'>alert('Saldo Insuficiente!');window.location=\"../aprovarcota.php\"</script>";

        } else {

            $sql = "SELECT placa, codempresa FROM bdfrota.tbveiculo tv join bdcorp.tbfuncionario tf on tv.matcond = tf.matricula where matcond = '$matriculaf'";
            $resultado = app_query($sql) or die(app_db_error());
            $row = app_fetch_array($resultado);
            $placa = $row[0];
            $codempresa = $row[1];

            // Identifica a operadora do cartão
            $cartaosup = consultarCartoes($placa, null, $codempresa);

            $placaNormalizada = strtoupper(trim($placa));
            $placaNormalizada = str_replace("-", "", $placaNormalizada);
            $saldo = null;
            $operadora = 'desconhecida';

            if (isset($cartaosup[$codempresa])) {
                if (isset($cartaosup[$codempresa][$placaNormalizada])) {
                    $saldo = $cartaosup[$codempresa][$placaNormalizada]['saldo'];
                    // Identifica qual operadora com base no código
                    if ($codempresa == 2) {
                        $operadora = 'Valecard';
                    } else {
                        $operadora = 'TicketLog';
                    }
                }
            }

            $resultado = inserirSaldo($codempresa, $placa, $valor);

            if (!$resultado) {
                $mensagemErro = 'Erro de comunicação com ' . $operadora . ', tente novamente mais tarde, caso o erro persista favor entrar em contato com a frota.';
                echo "
                <script>
                    Swal.fire({
                        icon: 'error',
                        title: 'Erro!',
                        text: '$mensagemErro',
                        confirmButtonText: 'Voltar'
                    }).then(() => {
                        window.location=\"../aprovarcota.php\"
                    });
                </script>
                ";
                exit;
            } else {
                $acao = 'Aceitou cota extra';
                $flag = '2';

                $sql = "UPDATE bdfrota.tbpedidoscoordcota SET flag = $decisao, tipocota = '$tipocota', dataplantao = current_timestamp where idtbpedidoscoordcota = $id";
                $resultado = app_query($sql) or die(app_db_error());

                $sql = "UPDATE bdcorp.tbcoord SET saldo = saldo + $valor, totcotaextra = totcotaextra + $valor where matricula = '$matriculaf'";
                $resultado = app_query($sql) or die(app_db_error());

                $sql = "UPDATE bdcorp.tbgerente SET valor = valor - $valor where matricula = '$matricula'";
                $resultado = app_query($sql) or die(app_db_error());

                $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, $valor_ant, $valor);

                echo "
                <script>
                    Swal.fire({
                        icon: 'success',
                        title: 'Sucesso!',
                        text: 'Saldo inserido com sucesso.',
                        confirmButtonText: 'Voltar'
                    }).then(() => {
                        window.location=\"../aprovarcota.php\"
                    });
                </script>
                ";
                exit;
            }
        }
    }
    ?>
</body>
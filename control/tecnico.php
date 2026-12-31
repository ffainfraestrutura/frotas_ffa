<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
$dthj = date('Y-m-d ');
require_once __DIR__ . '/../config/session.php';

if (!isset($_POST['form_token'], $_SESSION['form_token'])) {
    die("Requisição inválida.");
}

if ($_POST['form_token'] !== $_SESSION['form_token']) {
    die("Formulário já enviado.");
}

// invalida o token após uso
unset($_SESSION['form_token']);
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
require_once __DIR__ . '/../conecta.php';
require_once __DIR__ . '/../func/log.php';
require_once __DIR__ . '/../func/consultacartao.php';

$matriculaf = $_POST['matricula'];
$placa = $_POST['placa'];
$justificativa = $_POST['justificativa'];
$kmhodometro = $_POST['kmhodometro'];
$valor = $_POST['valor'];
$valor = str_replace(".", "", $valor);
$valor = str_replace(",", ".", $valor);

if (app_strftime('%A') == "domingo") {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
} elseif (app_strftime('%A') == "segunda") {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
}

$sql = "SELECT * FROM bdfrota.tbpedidostec where valor = $valor and data >= '$dthj 00:00:00' and data <= '$dthj 23:59:59'";
$resultado = app_query($sql) or die(app_db_error());
if (app_num_rows($resultado) >= 1) {
    echo "<script language='javascript' type='text/javascript'>alert('Pedido incorreto! Valor já solicitado no dia!');window.location=\"../tecnico.php\"</script>";
}

$sql = "SELECT dataaceite FROM bdfrota.tbmemorando WHERE matricula = '$matricula' AND dataaceite IS NOT NULL";
$resultado = app_query($sql) or die(app_db_error());
if (app_num_rows($resultado) <= 0) {
    echo "<script language='javascript' type='text/javascript'>alert('Você precisa assinar o termo');window.location=\"../memorando.php\"</script>";
}

$datacomp = date('m-d h:i');
$datacomp = str_replace(' ', '', $datacomp);
$datacomp = str_replace('-', '', $datacomp);
$datacomp = str_replace(':', '', $datacomp);
$codigopro = $matriculaf . $datacomp;


if (is_uploaded_file($_FILES['arquivo']['tmp_name'])) {

    $dir1 = '../docs/hodometros/';
    // Pasta onde o arquivo vai ser salvo
    $_UP['pasta'] = '../docs/hodometros/';

    // Tamanho máximo do arquivo (em Bytes)
    $_UP['tamanho'] = 1024 * 1024 * 32; // 32Mb

    // Array com as extensões permitidas
    $_UP['extensoes'] = array('jpg', 'jpeg', 'png', 'gif', 'pdf');

    // Renomeia o arquivo? (Se true, o arquivo será salvo como .jpg e um nome único)
    $_UP['renomeia'] = false;

    // Array com os tipos de erros de upload do PHP
    $_UP['erros'][0] = 'Não houve erro';
    $_UP['erros'][1] = 'O arquivo no upload é maior do que o limite do PHP';
    $_UP['erros'][2] = 'O arquivo ultrapassa o limite de tamanho especifiado no HTML';
    $_UP['erros'][3] = 'O upload do arquivo foi feito parcialmente';
    $_UP['erros'][4] = 'Não foi feito o upload do arquivo';

    // Verifica se houve algum erro com o upload. Se sim, exibe a mensagem do erro
    if ($_FILES['arquivo']['error'] != 0) {
        die("Não foi possível fazer o upload, erro:<br />" . $_UP['erros'][$_FILES['arquivo']['error']]);
        exit; // Para a execução do script
    }

    // Caso script chegue a esse ponto, não houve erro com o upload e o PHP pode continuar

    // Faz a verificação da extensão do arquivo
    $partes = explode('.', $_FILES['arquivo']['name']);
    $extensao = strtolower(end($partes));
    if (array_search($extensao, $_UP['extensoes']) === false) {
        echo "Por favor, envie arquivos com as seguintes extensões: jpg, png, pdf ou gif";
    }

    // Faz a verificação do tamanho do arquivo
    else if ($_UP['tamanho'] < $_FILES['arquivo']['size']) {
        echo "O arquivo enviado é muito grande, envie arquivos de até 32Mb.";
    }

    // O arquivo passou em todas as verificações, hora de tentar movê-lo para a pasta
    else {
        // Primeiro verifica se deve trocar o nome do arquivo
        if ($_UP['renomeia'] == true) {
            // Cria um nome baseado no UNIX TIMESTAMP atual e com extensão .jpg
            $nome_final = time() . '.jpg';
            $dir_finald1 = $dir1 . $nome_final;
        } else {
            // Mantém o nome original do arquivo
            $nomeaux = explode(".", $_FILES['arquivo']['name']);

            $nomearq = str_replace(" ", "-", $nome);

            $nome_final = $codigopro . "." . $nomeaux[1];
            $dir_finald1 = $dir1 . $nome_final;
        }

        // Depois verifica se é possível mover o arquivo para a pasta escolhida
        if (move_uploaded_file($_FILES['arquivo']['tmp_name'], $_UP['pasta'] . $nome_final)) {

            $sql2 = "SELECT codempresa FROM bdcorp.tbfuncionario where matricula = '$matricula' and status <> 'demitido'";
            $resultado2 = app_query($sql2) or die(app_db_error());
            $row2 = app_fetch_array($resultado2);
            $codempresa = $row2[0] ?? null;

            $sql2 = "SELECT 
            ROUND(saldo,2) as saldo, 
            idtbsaldo, 
            orcsemanal, 
            kmproj, 
            kmosatual, 
            (valoraplicado - orcsemanal) as totalextra, 
            slddscnt 
         FROM bdfrota.tbsaldo 
         WHERE matricula = '$matricula' 
         ORDER BY data DESC";

            $resultado2 = app_query($sql2) or die(app_db_error());
            $row2 = app_fetch_array($resultado2);


            $saldotec   = $row2[0] ?? 0;
            $idtbsaldo  = $row2[1] ?? null;
            $orcsemanal = $row2[2] ?? 0;
            $kmproj     = $row2[3] ?? 0;
            $kmosatual  = $row2[4] ?? 0;
            $totalextra = $row2[5] ?? 0;
            $valdesc    = $row2[6] ?? 0;



            /*$servidor5="10.17.0.5";
            $db5 = "bdfrota";
            $conexao5=app_db_for_name($db5);

            $sql5 = "SELECT ROUND((max(kmtotal) - min(kmtotal)),2) as kmsem FROM bdfrota.tbgps where placa = '$placa' and datagps >= '$segunda' group by placa";

            $resultado5 = app_query($conexao5, $sql5) or die(app_db_error($conexao5));
            $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
            $kmsem = $row5[0];
            if ($kmsem > 2500) {
                $kmsem = 0;
            }*/


            // A consulta compartilhada atende ValeCard e TicketLog.
            // A coluna sldcartao é numérica e NOT NULL; indisponibilidade usa 0 e é registrada no log.
            $saldocartao = 0.0;
            $saldoConsultado = null;
            $placaConsulta = strtoupper(str_replace(['-', ' '], '', (string)$placa));
            try {
                if ($codempresa !== null) {
                    $cartoes = consultarCartoes($placaConsulta, null, $codempresa);
                    $saldoConsultado = $cartoes[$codempresa][$placaConsulta]['saldo'] ?? null;
                }
            } catch (Throwable $erroCartao) {
                error_log('[pedido-tecnico] Falha na consulta do saldo do cartão.');
            }
            if (is_int($saldoConsultado) || is_float($saldoConsultado) || is_string($saldoConsultado)) {
                $numeroSaldo = str_replace(['R$', 'r$', "\xC2\xA0", ' '], '', trim((string)$saldoConsultado));
                if (str_contains($numeroSaldo, ',')) $numeroSaldo = str_replace('.', '', $numeroSaldo);
                $numeroSaldo = str_replace(',', '.', $numeroSaldo);
                if (is_numeric($numeroSaldo) && is_finite((float)$numeroSaldo)) $saldocartao = (float)$numeroSaldo;
                else error_log('[pedido-tecnico] Saldo do cartão não numérico; pedido registrado com sldcartao=0.');
            } else {
                error_log('[pedido-tecnico] Saldo do cartão não identificado; pedido registrado com sldcartao=0.');
            }

            $sql = 'INSERT INTO bdfrota.tbpedidostec (matricula, valor, justificativa, data, dir, orcsemanal, kmproj, kmos, gps, valordescontado, sldcartao, totalextra, kmhodometro, placa, flag, escalonado, frota) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0, ?, ?, ?, ?, ?, 0, 0, 0)';
            $resultado = app_query($sql, [$matriculaf, $valor, $justificativa, $hoje, $dir_finald1, $orcsemanal, $kmproj, $kmosatual, $valdesc, $saldocartao, $totalextra, $kmhodometro, $placa]) or die(app_db_error());

            $sql2 = "INSERT INTO bdfrota.tbhodometros(placa, matricula, image_path) values ('$placa', '$matriculaf', '$dir_finald1')";
            $resultado2 = app_query($sql2) or die(app_db_error());

            $acao = 'Pediu cota extra';
            $flag = '2';
            $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, '', $valor);
            echo "<script language='javascript' type='text/javascript'>alert('Pedido realizado com sucesso');window.location=\"../tecnico.php\"</script>";
        } else {
            // Não foi possível fazer o upload, provavelmente a pasta está incorreta
            echo "<script>alert('erro no envio da foto, tente novamente.');</script>";
            echo "<script>window.location=\"../tecnico.php\"</script>";
        }
    }
}
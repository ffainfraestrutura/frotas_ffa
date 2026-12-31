<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

$perfil = $_SESSION['perfil'] ?? null;
if ($perfil === null || $perfil === '') {
    if (($_GET['acao'] ?? '') === 'sugestoes') {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['veiculos' => [], 'condutores' => []]);
        exit;
    }
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
}

include __DIR__ . '/../conecta2.php';

$termoRaw = trim((string)($_POST['termo'] ?? $_GET['q'] ?? ''));
$termoLimpo = preg_replace('/[^A-Za-z0-9À-ÿ\s-]/u', '', $termoRaw);
$termoBusca = strtoupper(str_replace(['-', ' '], '', $termoLimpo));

if (($_GET['acao'] ?? '') === 'sugestoes') {
    header('Content-Type: application/json; charset=utf-8');
    if (mb_strlen($termoLimpo, 'UTF-8') < 2) {
        echo json_encode(['veiculos' => [], 'condutores' => []]);
        exit;
    }

    $likeTermo = addslashes($termoLimpo);
    $likePlaca = addslashes($termoBusca);
    $veiculos = [];
    $condutores = [];

    $sqlVeic = "SELECT placa, modelo FROM bdfrota.tbveiculo
                WHERE REPLACE(REPLACE(UPPER(placa), '-', ''), ' ', '') LIKE '%{$likePlaca}%'
                   OR modelo LIKE '%{$likeTermo}%'
                LIMIT 5";
    $resVeic = app_query($conexao, $sqlVeic);
    if ($resVeic) {
        while ($r = app_fetch_array($resVeic, PDO::FETCH_ASSOC)) {
            $p = strtoupper(trim((string)($r['placa'] ?? '')));
            $m = trim((string)($r['modelo'] ?? ''));
            if ($p !== '') {
                $veiculos[] = [
                    'tipo' => 'veiculo',
                    'chave' => $p,
                    'titulo' => $p,
                    'subtitulo' => $m !== '' ? $m : 'Veículo'
                ];
            }
        }
    }

    $sqlCond = "SELECT matricula, nome FROM bdcorp.tbfuncionario
                WHERE nome LIKE '%{$likeTermo}%' OR matricula LIKE '%{$likeTermo}%'
                LIMIT 5";
    $resCond = app_query($conexao, $sqlCond);
    if ($resCond) {
        while ($r = app_fetch_array($resCond, PDO::FETCH_ASSOC)) {
            $nomeCond = trim((string)($r['nome'] ?? ''));
            $matCond  = trim((string)($r['matricula'] ?? ''));
            if ($matCond !== '' || $nomeCond !== '') {
                $condutores[] = [
                    'tipo' => 'condutor',
                    'chave' => $matCond !== '' ? $matCond : $nomeCond,
                    'titulo' => $nomeCond !== '' ? $nomeCond : $matCond,
                    'subtitulo' => $matCond !== '' ? "Matrícula: {$matCond}" : 'Condutor'
                ];
            }
        }
    }

    if (isset($conexao)) {
        app_db_close($conexao);
    }

    echo json_encode(['veiculos' => $veiculos, 'condutores' => $condutores]);
    exit;
}

$destinoEscolhido = trim((string)($_POST['destino'] ?? ''));
$chaveEscolhida   = trim((string)($_POST['chave'] ?? ''));

if ($termoLimpo === '' && $chaveEscolhida === '') {
    if (isset($conexao)) {
        app_db_close($conexao);
    }
    header('Location: telainicio.php');
    exit;
}

if ($destinoEscolhido === 'veiculo' && $chaveEscolhida !== '') {
    if (isset($conexao)) {
        app_db_close($conexao);
    }
    $val = htmlspecialchars($chaveEscolhida, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><body><form id='f' method='post' action='../gestao/dadosplaca.php'><input type='hidden' name='placa' value='{$val}'></form><script>document.getElementById('f').submit();</script></body></html>";
    exit;
}

if ($destinoEscolhido === 'condutor' && $chaveEscolhida !== '') {
    if (isset($conexao)) {
        app_db_close($conexao);
    }
    $val = htmlspecialchars($chaveEscolhida, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><body><form id='f' method='post' action='../gestao/dadoscondutor.php'><input type='hidden' name='matcond' value='{$val}'><input type='hidden' name='matricula' value='{$val}'></form><script>document.getElementById('f').submit();</script></body></html>";
    exit;
}

$escPlaca = addslashes($termoBusca);
$escTermo = addslashes($termoLimpo);

$placaEncontrada = '';
if ($termoBusca !== '') {
    $sqlV = "SELECT placa FROM bdfrota.tbveiculo
             WHERE REPLACE(REPLACE(UPPER(placa), '-', ''), ' ', '') = '{$escPlaca}'
                OR REPLACE(REPLACE(UPPER(placa), '-', ''), ' ', '') LIKE '{$escPlaca}%'
             LIMIT 1";
    $resV = app_query($conexao, $sqlV);
    if ($resV && ($rowV = app_fetch_array($resV, PDO::FETCH_ASSOC))) {
        $placaEncontrada = trim((string)($rowV['placa'] ?? ''));
    }
}

$matriculaEncontrada = '';
$sqlC = "SELECT matricula FROM bdcorp.tbfuncionario
         WHERE matricula = '{$escTermo}'
            OR nome LIKE '%{$escTermo}%'
            OR matricula LIKE '%{$escTermo}%'
         LIMIT 1";
$resC = app_query($conexao, $sqlC);
if ($resC && ($rowC = app_fetch_array($resC, PDO::FETCH_ASSOC))) {
    $matriculaEncontrada = trim((string)($rowC['matricula'] ?? ''));
}

if (isset($conexao)) {
    app_db_close($conexao);
}

if ($placaEncontrada !== '' && $matriculaEncontrada === '') {
    $val = htmlspecialchars($placaEncontrada, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><body><form id='f' method='post' action='../gestao/dadosplaca.php'><input type='hidden' name='placa' value='{$val}'></form><script>document.getElementById('f').submit();</script></body></html>";
    exit;
}

if ($matriculaEncontrada !== '') {
    $val = htmlspecialchars($matriculaEncontrada, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><body><form id='f' method='post' action='../gestao/dadoscondutor.php'><input type='hidden' name='matcond' value='{$val}'><input type='hidden' name='matricula' value='{$val}'></form><script>document.getElementById('f').submit();</script></body></html>";
    exit;
}

if ($placaEncontrada !== '') {
    $val = htmlspecialchars($placaEncontrada, ENT_QUOTES, 'UTF-8');
    echo "<!DOCTYPE html><html><body><form id='f' method='post' action='../gestao/dadosplaca.php'><input type='hidden' name='placa' value='{$val}'></form><script>document.getElementById('f').submit();</script></body></html>";
    exit;
}

echo "<script language='javascript' type='text/javascript'>alert('Nenhum veículo ou condutor encontrado para: " . addslashes($termoLimpo) . "');window.history.back();</script>";
exit;
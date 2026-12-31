<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';
include_once __DIR__ . '/../func/log.php';

$usuariof = trim((string) ($_POST['login'] ?? ''));
$pass = (string) ($_POST['pass'] ?? '');
try {
    $pdo = app_db('FROTAS');
} catch (PDOException $exception) {
    echo('Falha ao conectar ao banco de autenticação: ' . $exception->getMessage());
    error_log('[LOGIN] Falha ao conectar ao banco de autenticação: ' . $exception->getCode());
    http_response_code(503);
    echo '<!doctype html><html lang="pt-br"><meta charset="utf-8"><title>Indisponível</title><p>Não foi possível conectar ao banco de autenticação. Verifique a configuração do banco e tente novamente.</p></html>';
    exit;
}

$stmt = app_prepare_strict($pdo, 'SELECT nome, matricula, frotas, pacesso, tipo FROM bdcorp.tbusuario WHERE usuario = :usuario AND senha = :senha LIMIT 1');
$stmt->bindValue(':usuario', $usuariof, PDO::PARAM_STR);
$stmt->bindValue(':senha', $pass, PDO::PARAM_STR);
app_stmt_execute($stmt);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    $stmt = app_prepare_strict($pdo, 'SELECT matricula FROM bdcorp.tbusuario WHERE usuario = :usuario LIMIT 1');
    $stmt->bindValue(':usuario', $usuariof, PDO::PARAM_STR);
    app_stmt_execute($stmt);
    $usuarioExiste = $stmt->fetchColumn() !== false;

    if (!$usuarioExiste) {
        $stmt = app_prepare_strict($pdo, 'SELECT 1 FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1');
        $stmt->bindValue(':matricula', $usuariof, PDO::PARAM_STR);
        app_stmt_execute($stmt);
        if ($stmt->fetchColumn() !== false) {
            $_SESSION['matricula'] = $usuariof;
            echo "<script>alert('PRIMEIRO ACESSO: Criar usuário'); window.location=\"../cadastro.php\";</script>";
            exit;
        }
        echo "<script>alert('Matrícula não existe'); window.location=\"../index.php\";</script>";
        exit;
    }

    echo "<script>alert('Senha incorreta'); window.location=\"../index.php\";</script>";
    exit;
}

$pacesso = $row['pacesso'];
$nome = $row['nome'];
$matricula = $row['matricula'];
$perfil = $row['frotas'];
$tipo = $row['tipo'];

$stmt = app_prepare_strict($pdo, 'SELECT codempresa, ccusto FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1');
$stmt->bindValue(':matricula', (string) $matricula, PDO::PARAM_STR);
app_stmt_execute($stmt);
$funcionario = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
$ccusto = $funcionario['ccusto'] ?? '';
$filial = $funcionario['codempresa'] ?? '';

if (stripos($ccusto, 'claro') !== false) $ccusto = 'claro';
if (stripos($ccusto, 'tim') !== false) $ccusto = 'tim';
if (stripos($ccusto, 'ligga') !== false) $ccusto = 'ligga';

$_SESSION['filial'] = $filial;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['matricula'] = trim((string) $matricula);
$_SESSION['perfil'] = $perfil;
$_SESSION['tipo'] = $tipo;
$_SESSION['ccusto'] = $ccusto;

enviarlog($hoje, 'logou', '0', $matricula, '', '', '');

    switch ($perfil) {
        case '0':
            $stmtSupervisor = app_prepare_strict($pdo, 'SELECT 1 FROM bdcorp.tbusuario u WHERE u.matricula = :matricula AND u.frotas = 0 AND u.idtbsupervisor IS NOT NULL AND u.idtbsupervisor <> 0 LIMIT 1');
            $stmtSupervisor->bindValue(':matricula', (string) $matricula, PDO::PARAM_STR);
            app_stmt_execute($stmtSupervisor);
            $supervisorExiste = $stmtSupervisor->fetchColumn() !== false;


            echo "<script>window.location=\"../tecnico.php\";</script>";
            break;
        case '1':
            echo "<script>window.location=\"../supervisor/solicitarcotaextra.php\";</script>";
            break;
        case '2':
            echo "<script>window.location=\"../gerenciar-equipe-coord.php\";</script>";
            break;
        case '3':
            echo "<script>window.location=\"../dashboard.php\";</script>";
            break;
        case '4':
            echo "<script>window.location=\"../telainicio.php\";</script>";
            break;
        case '5':
            if ($matricula == '002625') {
                echo "<script>window.location=\"../gestao/relinventario.php\";</script>";
            } else {
                echo "<script>window.location=\"../dashboard.php\";</script>";
            }
            break;
        case '6':
            if ($ccusto == 'tim') {
                echo "<script>window.location=\"../atividadecomplementartim.php\";</script>";
            } elseif ($ccusto == 'claro') {
                echo "<script>window.location=\"../atividadecomplementarclaro.php\";</script>";
            } elseif ($ccusto == 'ligga') {
                echo "<script>window.location=\"../atividadecomplementarligga.php\";</script>";
            } else {
                echo "<script>window.location=\"../atividadecomplementar.php\";</script>";
            }
            break;
        case '7':
            echo "<script>window.location=\"../gestao/relinventario.php\";</script>";
            break;
        case '8':
            echo "<script>window.location=\"../checklist/checklistinicio.php\";</script>";
            break;
        case '9':
            echo "<script>window.location=\"../telainicio.php\";</script>";
            break;
        case '10':
            echo "<script>window.location=\"../diretor/aprovarorcamentocomplementar.php\";</script>";
            break;
        case '11':
            echo "<script>window.location=\"../gestao/listagemveiculos.php\";</script>";
            break;
        case '12':
            echo "<script>window.location=\"../../multa/multasdp.php\";</script>";
            break;
        default:
            $datahora = $hoje;
            $acao = 'erro login';
            $flag = '0';
            enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
            echo "<script>alert('Colaborador sem acesso. Solicitar acesso e atualizar cadastro.'); window.location=\"../index.php\";</script>";
    }
?>

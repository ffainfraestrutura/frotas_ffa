<?php

date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../config/session.php';

// =====================================================
// VALIDAÇÃO DA SESSÃO
// =====================================================

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$nome      = $_SESSION['nome'] ?? null;
$usuariof  = $_SESSION['usuario'] ?? null;
$matricula = $_SESSION['matricula'] ?? null;

if (empty($matricula)) {
    die('Sessão inválida ou expirada. Faça login novamente.');
}

$hoje = date('Y-m-d H:i:s');

// =====================================================
// INCLUDES
// =====================================================

include_once __DIR__ . '/../../conecta.php';
include_once __DIR__ . '/../../func/log.php';
include_once __DIR__ . '/../../func/saldocartao.php';
include_once __DIR__ . '/../../func/consultacartao.php';

// =====================================================
// FUNÇÃO PARA EXIBIR MENSAGENS
// =====================================================

function exibirMensagem($icon, $titulo, $mensagem, $destino = '../aprovarcotaescalonada.php')
{
    $icon = json_encode($icon);
    $titulo = json_encode($titulo, JSON_UNESCAPED_UNICODE);
    $mensagem = json_encode($mensagem, JSON_UNESCAPED_UNICODE);
    $destino = json_encode($destino);

    echo <<<HTML
    <!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: $icon,
                title: $titulo,
                text: $mensagem,
                confirmButtonText: 'Voltar'
            }).then(() => {
                window.location.href = $destino;
            });
        </script>
    </body>
    </html>
    HTML;

    exit;
}

// =====================================================
// RECEBIMENTO DOS DADOS DO POST
// =====================================================

$matriculaf = $_POST['matriculatec'] ?? '';
$id         = (int) ($_POST['id'] ?? 0);
$idtbsaldo  = (int) ($_POST['idtbsaldo'] ?? 0);
$decisao    = (int) ($_POST['decisao'] ?? 0);

$valor      = $_POST['valor'] ?? '';
$valor_ant  = $_POST['valor_ant'] ?? '';

$orcpedido  = $_POST['orcpedido'] ?? '';
$tipocota   = $_POST['tipocota'] ?? '';

$valor_desc = $_POST['valor_desc'] ?? '';
$orcsem     = $_POST['orcsem'] ?? '';
$kmproj     = $_POST['kmproj'] ?? '';
$kmos       = $_POST['kmos'] ?? '';
$kmsem      = $_POST['kmsem'] ?? '';
$totextra   = $_POST['totextra'] ?? '';

$dataplantao = $_POST['dataplantao'] ?? '';
$justsup     = $_POST['justificativa'] ?? '';

// A recusa não recebe valores nem exige saldo semanal ou consulta à operadora.
if ($id <= 0 || !is_string($matriculaf) || !preg_match('/^[0-9]+$/D', $matriculaf) || !in_array($decisao, [1, 2], true)) {
    exibirMensagem('error', 'Dados inválidos!', 'Pedido, matrícula ou decisão inválidos. Atualize a tela.');
}
if ($decisao === 1) {
    $stmtRecusa = app_db('FROTAS')->prepare(
        'UPDATE bdfrota.tbpedidostec SET flag = 1 WHERE idtbpedidostec = :id AND matricula = :matricula AND flag = 0'
    );
    $stmtRecusa->execute([':id' => $id, ':matricula' => $matriculaf]);
    if ($stmtRecusa->rowCount() !== 1) {
        exibirMensagem('warning', 'Pedido indisponível!', 'Pedido não encontrado ou já processado. Atualize a tela.');
    }
    enviarlog($hoje, 'Não aceitou cota extra', 2, $matriculaf, $matricula, 0, 0);
    exibirMensagem('info', 'Pedido recusado!', 'O pedido não foi aceito.');
}

// =====================================================
// NORMALIZAÇÃO DOS VALORES
// =====================================================

$valor      = str_replace(',', '.', $valor);
$valor_ant  = str_replace(',', '.', $valor_ant);
$orcpedido  = str_replace(',', '.', $orcpedido);
$valor_desc = str_replace(',', '.', $valor_desc);
$orcsem     = str_replace(',', '.', $orcsem);
$kmproj     = str_replace(',', '.', $kmproj);
$kmos       = str_replace(',', '.', $kmos);
$kmsem      = str_replace(',', '.', $kmsem);
$totextra   = str_replace(',', '.', $totextra);

if ($valor === '') {
    $valor = $orcpedido;
}

// =====================================================
// VALIDAÇÃO DOS DADOS OBRIGATÓRIOS
// =====================================================

if ($id <= 0 || $idtbsaldo <= 0) {
    exibirMensagem(
        'error',
        'Dados inválidos!',
        'Não foi possível identificar o pedido ou o saldo.'
    );
}

if (!is_numeric($valor) || (float) $valor < 0) {
    exibirMensagem(
        'error',
        'Valor inválido!',
        'Informe um valor válido para a operação.'
    );
}

if ($matriculaf === '') {
    exibirMensagem(
        'error',
        'Dados inválidos!',
        'Matrícula do colaborador não informada.'
    );
}

// =====================================================
// PROTEÇÃO CONTRA DUPLO CLIQUE / DUPLICAÇÃO
// =====================================================

$sql_verifica = "
    SELECT flag
    FROM bdfrota.tbpedidostec
    WHERE idtbpedidostec = $id
";

$resultado_verifica = app_query($sql_verifica);

if (!$resultado_verifica) {
    die(app_db_error());
}

$row_verifica = app_fetch_array($resultado_verifica);

if (!$row_verifica) {
    exibirMensagem(
        'error',
        'Pedido não encontrado!',
        'Não foi possível localizar o pedido informado.'
    );
}

$flag_atual = $row_verifica[0];

if ($flag_atual != 0) {
    exibirMensagem(
        'warning',
        'Pedido já processado!',
        'Este pedido já foi processado anteriormente.'
    );
}

// Validação independente antes do orçamento e da inserção de crédito.
if ((int)$decisao === 2) {
    $veiculoCartao = app_query('SELECT placa FROM bdfrota.tbveiculo WHERE matcond = ? LIMIT 1', [$matriculaf]);
    $veiculoCartao = $veiculoCartao ? app_fetch_array($veiculoCartao) : false;
    $placaCartao = strtoupper(trim((string)($veiculoCartao[0] ?? '')));
    $funcionarioCartao = app_query('SELECT codempresa FROM bdcorp.tbfuncionario WHERE matricula = ? LIMIT 1', [$matriculaf]);
    $funcionarioCartao = $funcionarioCartao ? app_fetch_array($funcionarioCartao) : false;
    $retornoCartao = '';
    try {
        if ($placaCartao !== '' && $funcionarioCartao) {
            $retornoCartao = consultacartao(1, $placaCartao);
        }
    } catch (Throwable $erroCartao) {
        error_log('Falha ao validar cartão na aprovação: ' . $erroCartao->getMessage());
    }
    $saldoValidado = is_string($retornoCartao) && strncmp(trim($retornoCartao), 'R$ ', 3) === 0
        ? str_replace(',', '.', substr(trim($retornoCartao), 3)) : '';
    if (!is_numeric($saldoValidado) || !is_finite((float)$saldoValidado)) {
        // Aprovação administrativa; o crédito continua aguardando a Frota.
        try {
            $conn->beginTransaction();
            $stmtSemComunicacao = $conn->prepare('UPDATE bdfrota.tbpedidostec SET flag = 2 WHERE idtbpedidostec = ? AND matricula = ? AND flag = 0');
            $stmtSemComunicacao->execute([$id, $matriculaf]);
            if ($stmtSemComunicacao->rowCount() !== 1) throw new RuntimeException('Pedido não encontrado ou já processado.');
            $stmtSemComunicacao = $conn->prepare('INSERT INTO bdfrota.tbpedidos_sem_comunicacao (tipo_pedido, id_pedido, matricula, placa, valor, origem, tratado, data_identificacao, data_conclusao) VALUES (?, ?, ?, ?, ?, ?, 0, CURRENT_TIMESTAMP, NULL)');
            $stmtSemComunicacao->execute(['tecnico', $id, $matriculaf, $placaCartao, $valor, 2]);
            $conn->commit();
        } catch (Throwable $erroSemComunicacao) {
            if ($conn->inTransaction()) $conn->rollBack();
            error_log('Falha ao aprovar pedido sem comunicação: ' . $erroSemComunicacao->getMessage());
            exibirMensagem('error', 'Erro!', 'Não foi possível aprovar e registrar a ocorrência. Atualize a tela e tente novamente.');
        }
        exibirMensagem('warning', 'Pedido aprovado!', 'Sem comunicação com o cartão, encaminhado para a Frota adicionar o crédito.');
    }
}

// =====================================================
// CONSULTA DO SALDO DO GERENTE
// =====================================================

$sql = "
    SELECT valor
    FROM bdcorp.tbgerente
    WHERE matricula = '$matricula'
";

$resultado = app_query($sql);

if (!$resultado) {
    die(app_db_error());
}

$row = app_fetch_array($resultado);

if (!$row) {
    exibirMensagem(
        'error',
        'Gerente não encontrado!',
        'Não foi possível localizar o saldo do gerente.'
    );
}

$saldosup = (float) $row[0];

// =====================================================
// APROVAÇÃO DA COTA
// =====================================================

if ($decisao == 2) {

    // -------------------------------------------------
    // VERIFICAÇÃO DE SALDO
    // -------------------------------------------------

    if ((float) $valor > $saldosup) {

        exibirMensagem(
            'warning',
            'Saldo insuficiente!',
            'O saldo disponível do gerente não é suficiente para esta operação.'
        );
    }

    // -------------------------------------------------
    // CONSULTA DO VEÍCULO E DA EMPRESA
    // -------------------------------------------------

    $sql = "
        SELECT placa, codempresa
        FROM bdfrota.tbveiculo tv
        JOIN bdcorp.tbfuncionario tf
            ON tv.matcond = tf.matricula
        WHERE matcond = '$matriculaf'
    ";

    $resultado = app_query($sql);

    if (!$resultado) {
        die(app_db_error());
    }

    $row = app_fetch_array($resultado);

    if (!$row) {
        exibirMensagem(
            'error',
            'Veículo não encontrado!',
            'Não foi possível localizar o veículo vinculado ao colaborador.'
        );
    }

    $placa = $row[0];
    $codempresa = 1; // Temporário: sempre TicketLog.

    // -------------------------------------------------
    // INSERÇÃO DO SALDO NA OPERADORA
    // -------------------------------------------------

    $resultado = inserirSaldo($codempresa, $placa, $valor);

    if (!$resultado) {

        exibirMensagem(
            'error',
            'Erro!',
            'Erro de comunicação com a operadora do cartão. Tente novamente mais tarde. Caso o problema persista, verifique o cadastro do colaborador e entre em contato com a frota.'
        );
    } else {

        // -------------------------------------------------
        // REGISTRO DO LOG
        // -------------------------------------------------

        $acao = 'Aceitou cota extra';
        $flag = '2';

        $logresult = enviarlog(
            $hoje,
            $acao,
            $flag,
            $matriculaf,
            $matricula,
            $saldocartao ?? 0,
            $valor
        );

        // -------------------------------------------------
        // ATUALIZAÇÃO DO PEDIDO
        // -------------------------------------------------

        $sql = "
            UPDATE bdfrota.tbpedidostec
            SET
                flag = $decisao,
                tipocota = 0,
                valorinserido = $valor
            WHERE idtbpedidostec = $id
        ";

        $resultado = app_query($sql);

        if (!$resultado) {
            die(app_db_error());
        }

        // -------------------------------------------------
        // INSERÇÃO NA TABELA DE COTAS EXTRAS
        // -------------------------------------------------

        $sql = "
            INSERT INTO bdfrota.tbcotaextraac (
                matricula,
                matsup,
                valor,
                justificativa,
                data,
                flag,
                dataaceite,
                dir,
                valorinserido,
                kmhodometro,
                orcsemanal,
                kmproj,
                kmos,
                gps,
                valordescontado,
                sldcartao,
                totalextra,
                cota_validade
            )
            SELECT
                matricula,
                '$matricula',
                valor,
                justificativa,
                data,
                '$decisao',
                '$hoje',
                dir,
                valorinserido,
                kmhodometro,
                '$orcsem',
                '$kmproj',
                '$kmos',
                '$kmsem',
                '$valor_desc',
                '$valor_ant',
                '$totextra',
                '2'
            FROM bdfrota.tbpedidostec
            WHERE idtbpedidostec = $id
        ";

        $resultado = app_query($sql);

        if (!$resultado) {
            die(app_db_error());
        }

        // -------------------------------------------------
        // ATUALIZAÇÃO DO SALDO DO CARTÃO
        // -------------------------------------------------

        $sql = "
            UPDATE bdfrota.tbsaldo
            SET
                saldo = saldo + $valor,
                valoraplicado = valoraplicado + $valor,
                totalextra = totalextra + $valor
            WHERE idtbsaldo = $idtbsaldo
        ";

        $resultado = app_query($sql);

        if (!$resultado) {
            die(app_db_error());
        }

        // -------------------------------------------------
        // RECÁLCULO DO KM PROJETADO
        // -------------------------------------------------

        $sql = "
            UPDATE bdfrota.tbsaldo
            SET kmproj = COALESCE(ROUND(
                (kmorcsem / NULLIF(NULLIF(orcsemanal, ''), 0)) * valoraplicado,
                2
            ), kmproj)
            WHERE idtbsaldo = $idtbsaldo
        ";

        $resultado = app_query($sql);

        if (!$resultado) {
            die(app_db_error());
        }

        // -------------------------------------------------
        // DESCONTO DO SALDO DO GERENTE
        // -------------------------------------------------

        $sql = "
            UPDATE bdcorp.tbgerente
            SET valor = valor - $valor
            WHERE matricula = '$matricula'
        ";

        $resultado = app_query($sql);

        if (!$resultado) {
            die(app_db_error());
        }

        // -------------------------------------------------
        // SUCESSO
        // -------------------------------------------------

        exibirMensagem(
            'success',
            'Sucesso!',
            'Saldo inserido com sucesso.'
        );
    }

}
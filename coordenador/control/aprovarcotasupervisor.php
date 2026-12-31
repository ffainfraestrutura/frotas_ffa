<?php
date_default_timezone_set('America/Sao_Paulo');

require_once __DIR__ . '/../../config/session.php';

/*
|--------------------------------------------------------------------------
| Validação de sessão
|--------------------------------------------------------------------------
*/
$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'] ?? '';

if ($nome === '' || $usuariof === '' || $matricula === '') {
    exit('Sessão inválida. Faça login novamente.');
}

$hoje = date('Y-m-d H:i:s');

/*
|--------------------------------------------------------------------------
| Includes
|--------------------------------------------------------------------------
*/
include __DIR__ . '/../../conecta.php';

include_once __DIR__ . '/../../func/log.php';
include_once __DIR__ . '/../../func/saldocartao.php';
include_once __DIR__ . '/../../func/consultacartao.php';

/*
|--------------------------------------------------------------------------
| Função para exibir SweetAlert e redirecionar
|--------------------------------------------------------------------------
*/
function alertaRedirecionar($icone, $titulo, $mensagem, $url = '../aprovarcota.php')
{
    $iconeJS = json_encode($icone);
    $tituloJS = json_encode($titulo);
    $mensagemJS = json_encode($mensagem);
    $urlJS = json_encode($url);

    echo <<<HTML
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="UTF-8">
        <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    </head>
    <body>
        <script>
            Swal.fire({
                icon: $iconeJS,
                title: $tituloJS,
                text: $mensagemJS,
                confirmButtonText: 'Voltar'
            }).then(() => {
                window.location.href = $urlJS;
            });
        </script>
    </body>
    </html>
    HTML;

    exit;
}

/*
|--------------------------------------------------------------------------
| Recebimento e validação dos dados
|--------------------------------------------------------------------------
*/
$matriculaf = $_POST['matriculasup'] ?? '';
$id = $_POST['id'] ?? '';
$decisao = $_POST['decisao'] ?? '';
$valor = $_POST['valor'] ?? '';
$valor_ant = $_POST['valor_ant'] ?? '';
$orcpedido = $_POST['orcpedido'] ?? '';
$tipocota = $_POST['tipocota'] ?? '';
$dataplantao = $_POST['dataplantao'] ?? '';

$valor = trim((string)$valor);
$valor_ant = trim((string)$valor_ant);
$orcpedido = trim((string)$orcpedido);

if ($valor === '') {
    $valor = $orcpedido;
}

$valor = (float)str_replace(',', '.', $valor);
$valor_ant = (float)str_replace(',', '.', $valor_ant);
$orcpedido = (float)str_replace(',', '.', $orcpedido);

/*
|--------------------------------------------------------------------------
| Validação básica
|--------------------------------------------------------------------------
*/
if (
    $matriculaf === '' ||
    $id === '' ||
    !in_array($decisao, ['1', '2'], true) ||
    !is_numeric($id) || (int)$id < 1
) {
    alertaRedirecionar(
        'error',
        'Dados inválidos!',
        'Os dados enviados para processamento estão incompletos.'
    );
}

$id = (int)$id;

    // A recusa envia apenas a identificação do pedido; não depende dos campos de crédito.
    if ($decisao === '1') {
        $stmtRecusa = app_db('FROTAS')->prepare(
            'UPDATE bdfrota.tbpedidossupcota SET flag = 1 WHERE idtbpedidossupcota = :id AND matricula = :matricula AND flag = 0'
        );
        $stmtRecusa->execute([':id' => $id, ':matricula' => $matriculaf]);
        if ($stmtRecusa->rowCount() !== 1) {
            alertaRedirecionar('error', 'Pedido indisponível!', 'Pedido não encontrado ou já processado. Atualize a tela.');
        }
        enviarlog($hoje, 'Não aceitou cota extra', 2, $matriculaf, $matricula, 0, 0);
        alertaRedirecionar('info', 'Pedido rejeitado!', 'Pedido não aceito.');
    }



if (!is_numeric($valor) || !is_numeric($valor_ant)) {
    alertaRedirecionar(
        'error',
        'Valor inválido!',
        'O valor informado não é válido.'
    );
}

if ($decisao == 2 && $valor <= 0) {
    alertaRedirecionar(
        'error',
        'Valor inválido!',
        'O valor da cota deve ser maior que zero.'
    );
}

/*
|--------------------------------------------------------------------------
| Escapamento de dados textuais
|--------------------------------------------------------------------------
*/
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
            $retornoCartao = consultacartao($funcionarioCartao[0], $placaCartao);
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
            $stmtSemComunicacao = $conn->prepare('UPDATE bdfrota.tbpedidossupcota SET flag = 2 WHERE idtbpedidossupcota = ? AND matricula = ? AND flag = 0');
            $stmtSemComunicacao->execute([$id, $matriculaf]);
            if ($stmtSemComunicacao->rowCount() !== 1) throw new RuntimeException('Pedido não encontrado ou já processado.');
            $stmtSemComunicacao = $conn->prepare('INSERT INTO bdfrota.tbpedidos_sem_comunicacao (tipo_pedido, id_pedido, matricula, placa, valor, origem, tratado, data_identificacao, data_conclusao) VALUES (?, ?, ?, ?, ?, ?, 0, CURRENT_TIMESTAMP, NULL)');
            $stmtSemComunicacao->execute(['supervisor', $id, $matriculaf, $placaCartao, $valor, 1]);
            $conn->commit();
        } catch (Throwable $erroSemComunicacao) {
            if ($conn->inTransaction()) $conn->rollBack();
            error_log('Falha ao aprovar pedido sem comunicação: ' . $erroSemComunicacao->getMessage());
            alertaRedirecionar('error', 'Erro!', 'Não foi possível aprovar e registrar a ocorrência. Atualize a tela e tente novamente.');
        }
        alertaRedirecionar('warning', 'Pedido aprovado!', 'Sem comunicação com o cartão, encaminhado para a Frota adicionar o crédito.');
    }
}

$matriculafEsc = app_escape_string($conexao, $matriculaf);
$matriculaEsc = app_escape_string($conexao, $matricula);
$tipocotaEsc = 0;
$dataplantaoEsc = app_escape_string($conexao, $dataplantao);

/*
|--------------------------------------------------------------------------
| Consulta do saldo do coordenador
|--------------------------------------------------------------------------
*/
$sql = "SELECT valor
        FROM bdcorp.tbcoord
        WHERE matricula = '$matriculaEsc'";

$resultado = app_query($sql);

if (!$resultado) {
    alertaRedirecionar(
        'error',
        'Erro!',
        'Erro ao consultar saldo do coordenador.'
    );
}

$row = app_fetch_array($resultado);

if ($row === false) {
    alertaRedirecionar(
        'error',
        'Erro!',
        'Nenhum saldo de coordenador encontrado.'
    );
}

$saldosup = (float)$row[0];

/*
|--------------------------------------------------------------------------
| APROVAÇÃO
|--------------------------------------------------------------------------
*/
if ($decisao == 2) {

    /*
    |--------------------------------------------------------------------------
    | Validação de saldo
    |--------------------------------------------------------------------------
    */
    if ($valor >= $saldosup) {
        alertaRedirecionar(
            'warning',
            'Saldo insuficiente!',
            'O saldo disponível do coordenador não é suficiente para esta operação.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Busca veículo e empresa do técnico
    |--------------------------------------------------------------------------
    */
    $sql = "SELECT tv.placa, tf.codempresa
            FROM bdfrota.tbveiculo tv
            JOIN bdcorp.tbfuncionario tf
                ON tv.matcond = tf.matricula
            WHERE tv.matcond = '$matriculafEsc'";

    $resultado = app_query($sql);

    if (!$resultado) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Erro ao consultar veículo do funcionário.'
        );
    }

    $row = app_fetch_array($resultado);

    if ($row === false) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Não foi encontrado veículo vinculado ao funcionário.'
        );
    }

    $placa = $row[0];
    $codempresatec = $row[1];

    /*
    |--------------------------------------------------------------------------
    | Inserção de saldo na operadora
    |--------------------------------------------------------------------------
    */
    $resultado = inserirSaldo($codempresatec, $placa, $valor);

    if (!$resultado) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Erro de comunicação com a operadora do cartão. Tente novamente mais tarde. Caso o erro persista, entre em contato com a frota.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Atualiza o pedido
    |--------------------------------------------------------------------------
    */
    $sql = "UPDATE bdfrota.tbpedidossupcota
            SET flag = $decisao,
                tipocota = '$tipocotaEsc',
                dataplantao = current_timestamp
            WHERE idtbpedidossupcota = $id";

    if (!app_query($sql)) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Erro ao atualizar o pedido de cota.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Registra cota extra
    |--------------------------------------------------------------------------
    */
    $valorSQL = number_format($valor, 2, '.', '');

    $sql = "INSERT INTO bdfrota.tbcotaextraac
                (matricula, matsup, valor, justificativa, data, flag, dataaceite, valorinserido)
            SELECT matricula,
                   '$matriculaEsc',
                   $valorSQL,
                   justificativa,
                   data,
                   '$decisao',
                   '$hoje',
                   $valorSQL
            FROM bdfrota.tbpedidossupcota
            WHERE idtbpedidossupcota = $id";

    if (!app_query($sql)) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Erro ao registrar cota extra.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Atualiza saldo do supervisor
    |--------------------------------------------------------------------------
    */
    $sql = "UPDATE bdcorp.tbsupervisor
            SET saldo = saldo + $valorSQL,
                totcotaextra = totcotaextra + $valorSQL
            WHERE matricula = '$matriculafEsc'";

    if (!app_query($sql)) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Erro ao atualizar o saldo do supervisor.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Debita saldo do coordenador
    |--------------------------------------------------------------------------
    */
    $sql = "UPDATE bdcorp.tbcoord
            SET valor = valor - $valorSQL
            WHERE matricula = '$matriculaEsc'";

    if (!app_query($sql)) {
        alertaRedirecionar(
            'error',
            'Erro!',
            'Erro ao atualizar o saldo do coordenador.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Log
    |--------------------------------------------------------------------------
    */
    $acao = 'Aceitou cota extra';
    $flag = '2';

    $logresult = enviarlog(
        $hoje,
        $acao,
        $flag,
        $matriculaf,
        $matricula,
        $valor_ant,
        $valor
    );

    /*
    |--------------------------------------------------------------------------
    | Sucesso
    |--------------------------------------------------------------------------
    */
    alertaRedirecionar(
        'success',
        'Sucesso!',
        'Saldo inserido com sucesso.'
    );

    /*
|--------------------------------------------------------------------------
| REJEIÇÃO
|--------------------------------------------------------------------------
*/
}
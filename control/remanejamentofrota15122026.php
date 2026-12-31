<?php
date_default_timezone_set('America/Sao_Paulo');

ob_start();
session_start();

header('Content-Type: text/html; charset=utf-8');

require_once __DIR__ . '/../conecta.php';
require_once __DIR__ . '/../func/log.php';

$hoje = date('Y-m-d H:i:s');

/**
 * Exibe erros detalhados durante o debug.
 */
function debugRemanejamento($titulo, $detalhes = '')
{
    echo '<!DOCTYPE html>
    <html lang="pt-BR">
    <head>
        <meta charset="UTF-8">
        <title>Debug - Remanejamento</title>
        <style>
            body {
                font-family: Arial, sans-serif;
                background: #f4f4f4;
                padding: 25px;
            }
            .container {
                max-width: 1000px;
                margin: auto;
                background: #fff;
                padding: 25px;
                border-radius: 8px;
            }
            .erro {
                color: #b00020;
                font-weight: bold;
            }
            pre {
                background: #eee;
                padding: 15px;
                overflow-x: auto;
                white-space: pre-wrap;
            }
            a {
                display: inline-block;
                margin-top: 15px;
            }
        </style>
    </head>
    <body>
        <div class="container">
            <h2 class="erro">' . htmlspecialchars($titulo) . '</h2>
            <pre>' . htmlspecialchars((string)$detalhes) . '</pre>
            <a href="../relsaldoveiculos.php">Voltar</a>
        </div>
    </body>
    </html>';

    exit;
}

/**
 * Executa uma consulta utilizando os helpers do projeto.
 */
function executarQuery($sql, $descricao = 'Erro na consulta')
{
    $resultado = app_query($sql);

    if (!$resultado) {
        debugRemanejamento(
            $descricao,
            "SQL executado:\n{$sql}\n\nErro:\n" . app_db_error()
        );
    }

    return $resultado;
}

/**
 * Executa uma chamada HTTP e valida a resposta.
 */
function executarCurl($url, $metodo, $headers, $body)
{
    $curl = curl_init();

    curl_setopt_array($curl, [
        CURLOPT_URL => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CUSTOMREQUEST => $metodo,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HEADER => false,
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 60
    ]);

    $resposta = curl_exec($curl);
    $erroCurl = curl_error($curl);
    $httpCode = curl_getinfo($curl, CURLINFO_HTTP_CODE);

    curl_close($curl);

    if ($resposta === false) {
        debugRemanejamento(
            'Erro na comunicação com a API',
            "URL: {$url}\nErro cURL: {$erroCurl}"
        );
    }

    $json = json_decode($resposta);

    if (json_last_error() !== JSON_ERROR_NONE) {
        debugRemanejamento(
            'A API retornou uma resposta inválida',
            "HTTP: {$httpCode}\nResposta:\n{$resposta}\n\nErro JSON: " . json_last_error_msg()
        );
    }

    if ($httpCode < 200 || $httpCode >= 300) {
        debugRemanejamento(
            'A API retornou um erro HTTP',
            "HTTP: {$httpCode}\nResposta:\n" . json_encode(
                $json,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            )
        );
    }

    return $json;
}

/**
 * Escapa valores textuais para utilização nas consultas SQL.
 */
function escaparSql($valor)
{
    return addslashes(trim((string)$valor));
}

/**
 * Valida os valores numéricos recebidos.
 */
function valorNumerico($valor, $campo)
{
    $valor = str_replace(',', '.', trim((string)$valor));

    if ($valor === '' || !is_numeric($valor)) {
        debugRemanejamento(
            'Valor inválido',
            "O campo {$campo} recebeu um valor inválido: {$valor}"
        );
    }

    return (float)$valor;
}

/**
 * Consulta o cartão na TicketLog e retorna seu número.
 */
function consultarCartaoTicketLog($placa)
{
    $body = [
        'codigoCliente' => 183062,
        'codigoProduto' => 4,
        'numeroCartao' => null,
        'especieCartao' => null,
        'numeroMatricula' => null,
        'nomeCompleto' => null,
        'placaVeiculo' => $placa,
        'numeroFrota' => null,
        'codigoTipoFrota' => null,
        'codigoFamiliaVeiculo' => null,
        'codigoVeiculoModelo' => null,
        'codigoCidade' => null,
        'codigoClienteTCVeiculoResponsavel' => null,
        'nomeResponsavel' => null,
        'codigoGrupo' => 4,
        'codigoTipoCombustivel' => null,
        'informacoesAdicionais' => [
            [
                'labelIA' => null,
                'codigoIA' => null,
                'descricaoIA' => null
            ]
        ],
        'situacaoCartao' => 'T',
        'ordem' => 'C',
        'quebra' => null,
        'tipoMotorista' => null,
        'ativacao' => null,
        'tipoCartao' => null,
        'controlaHodometro' => null,
        'controlaHorimetro' => null,
        'situacaoVeiculo' => null,
        'trackOnLine' => null
    ];

    $result = executarCurl(
        'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/relatorioExtratoSimplificado/search',
        'POST',
        [
            'Content-Type: application/json',
            'Accept: application/json',
            'Accept-Charset: utf-8',
            'Accept-Encoding: gzip',
            'Authorization: Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA='
        ],
        json_encode($body, JSON_UNESCAPED_UNICODE)
    );

    if (empty($result->itens) || !is_array($result->itens)) {
        debugRemanejamento(
            'Cartão não encontrado na TicketLog',
            "Placa: {$placa}\nResposta:\n" .
                json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
        );
    }

    foreach ($result->itens as $item) {
        if (isset($item->situacao) && $item->situacao === 'A') {
            return $item->numeroCartao;
        }
    }

    debugRemanejamento(
        'Nenhum cartão ativo encontrado',
        "Placa: {$placa}\nResposta:\n" .
            json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)
    );
}

/**
 * Altera o limite na TicketLog.
 */
function alterarLimiteTicketLog($numeroCartao, $valor, $tipoAlteracao)
{
    $body = [
        'codigoCliente' => 183062,
        'codigoProduto' => 4,
        'tipoAlteracao' => $tipoAlteracao,
        'tipoLimite' => 'AS',
        'tipoOperacao' => 'SP',
        'cartoes' => [
            [
                'numeroCartao' => (string)$numeroCartao,
                'valorLimite' => $valor,
                'valorLimiteProxPeriodo' => null,
                'mensagem' => 'Controle Combustivel'
            ]
        ]
    ];

    return executarCurl(
        'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/usuarioCartaoLimite',
        'PUT',
        [
            'Content-Type: application/json',
            'Authorization: Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA='
        ],
        json_encode($body, JSON_UNESCAPED_UNICODE)
    );
}

/**
 * Altera o limite na ValeCard.
 */
function alterarLimiteValeCard($placa, $valor, $tipoAlteracao)
{
    $body = [
        'contratoCliente' => '524073',
        'veiculoId' => null,
        'placa' => $placa,
        'numeroCartao' => null,
        'valorAlteracao' => (string)$valor,
        'tipoAlteracao' => $tipoAlteracao,
        'periodo' => 'atual',
        'motivo' => 'Sistema Combustivel',
        'modulo' => 'abastecimento'
    ];

    return executarCurl(
        'https://kissapi.valecard.com.br/core/services/frotaCliente/alterarLimiteveiculo',
        'POST',
        [
            'Content-Type: application/json',
            'Authorization: Basic NTI0MDczQHdlYlNlcnZpY2U6MDY5NDc='
        ],
        json_encode($body, JSON_UNESCAPED_UNICODE)
    );
}

/**
 * Executa a alteração no cartão conforme a unidade.
 */
function processarCartao($unidade, $placa, $valor, $tipoAcao)
{
    if (in_array($unidade, ['SP', 'PR', 'MG'], true)) {
        $tipoAlteracao = ($tipoAcao == 0) ? 'diminuir' : 'adicionar';

        return alterarLimiteValeCard($placa, $valor, $tipoAlteracao);
    }

    $numeroCartao = consultarCartaoTicketLog($placa);

    $tipoAlteracao = ($tipoAcao == 0) ? 'DR' : 'AR';

    return alterarLimiteTicketLog(
        $numeroCartao,
        $valor,
        $tipoAlteracao
    );
}

/* =========================================================
   VALIDAÇÃO DA SESSÃO E DOS DADOS
========================================================= */

if (
    empty($_SESSION['matricula']) ||
    !isset($_SESSION['perfil'])
) {
    debugRemanejamento(
        'Sessão inválida',
        'Não foi possível identificar o usuário logado.'
    );
}

$nome = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    debugRemanejamento(
        'Método inválido',
        'Este backend deve receber uma requisição POST.'
    );
}

$matriculatec = escaparSql($_POST['matriculatec'] ?? '');
$idtbsaldo = escaparSql($_POST['idtbsaldo'] ?? '');
$unidade = strtoupper(trim($_POST['unidade'] ?? ''));
$placa = escaparSql($_POST['placa'] ?? '');
$tipoacao = (int)($_POST['tipoacao'] ?? -1);
$justificativa = escaparSql($_POST['justificativa'] ?? '');

$saldoatual = valorNumerico($_POST['saldoatual'] ?? '', 'saldoatual');
$valor = valorNumerico($_POST['valor'] ?? '', 'valor');

if ($matriculatec === '' || $idtbsaldo === '' || $placa === '') {
    debugRemanejamento(
        'Dados obrigatórios ausentes',
        'Matrícula, ID do saldo e placa são obrigatórios.'
    );
}

if (!in_array($tipoacao, [0, 1], true)) {
    debugRemanejamento(
        'Ação inválida',
        "Tipo de ação recebido: {$tipoacao}"
    );
}

if ($valor <= 0) {
    debugRemanejamento(
        'Valor inválido',
        'O valor do remanejamento precisa ser maior que zero.'
    );
}

/* =========================================================
   CONSULTA E ATUALIZAÇÃO DO SALDO
========================================================= */

$avisosDebug = [];

if ($tipoacao == 0) {

    $sql = "
        SELECT valoraplicado, kmproj, valrem, totalextra
        FROM bdfrota.tbsaldo
        WHERE idtbsaldo = '{$idtbsaldo}'
    ";
} else {

    $sql = "
        SELECT valoraplicado, kmproj, totalextra
        FROM bdfrota.tbsaldo
        WHERE idtbsaldo = '{$idtbsaldo}'
    ";
}

$resultado = app_query($sql);

if (!$resultado) {
    debugRemanejamento(
        'Erro ao consultar o saldo',
        "SQL:\n{$sql}\n\nErro:\n" . app_db_error()
    );
}

$row = app_fetch_array($resultado);

if ($row) {

    $valoraplicado = (float)$row[0];
    $kmproj = round((float)$row[1], 2);

    if ($tipoacao == 0) {

        $valrem = (float)$row[2];
        $totalextra = (float)$row[3];

        $novovaloraplic = $valoraplicado - $valor;
        $novovalrem = $valrem - $valor;
        $novototalextra = $totalextra - $valor;

        $novokmproj = $kmproj;

        if ($kmproj != 0 && $valoraplicado != 0) {
            $novokmproj = round(
                ($novovaloraplic * $kmproj) / $valoraplicado,
                2
            );
        }

        $sql = "
            UPDATE bdfrota.tbsaldo
            SET
                valoraplicado = {$novovaloraplic},
                kmproj = {$novokmproj},
                valrem = {$novovalrem},
                totalextra = {$novototalextra}
            WHERE idtbsaldo = '{$idtbsaldo}'
        ";

        executarQuery($sql, 'Erro ao atualizar o saldo do técnico');
    } else {

        $totalextra = (float)$row[2];

        $novovaloraplic = $valoraplicado + $valor;
        $novototalextra = $totalextra + $valor;

        $novokmproj = $kmproj;

        if ($kmproj != 0 && $valoraplicado != 0) {
            $novokmproj = round(
                ($novovaloraplic * $kmproj) / $valoraplicado,
                2
            );
        }

        $sql = "
            UPDATE bdfrota.tbsaldo
            SET
                valoraplicado = {$novovaloraplic},
                kmproj = {$novokmproj},
                totalextra = {$novototalextra}
            WHERE idtbsaldo = '{$idtbsaldo}'
        ";

        executarQuery($sql, 'Erro ao atualizar o saldo do técnico');
    }
} else {

    // Não encontrou saldo: não interrompe o remanejamento.
    // Apenas ignora a atualização da tbsaldo.
    $avisosDebug[] = "Nenhum registro encontrado em tbsaldo para o ID {$idtbsaldo}. A atualização do saldo foi ignorada, mas o processamento continuará.";
}

/* =========================================================
   REGISTRO DO REMANEJAMENTO
========================================================= */

$tipoBanco = ($tipoacao == 0) ? 0 : 1;

$sql = "
    INSERT INTO bdfrota.tbremanejamento
    (
        data_e_hora,
        matricula,
        matr_autor,
        valor,
        perfil_autor,
        tipo,
        valor_anterior
    )
    VALUES
    (
        '{$hoje}',
        '{$matriculatec}',
        '{$matricula}',
        {$valor},
        1,
        {$tipoBanco},
        {$saldoatual}
    )
";

executarQuery($sql, 'Erro ao registrar o remanejamento');

/* =========================================================
   REGISTRO DA JUSTIFICATIVA
========================================================= */

if (trim($justificativa) !== '') {
    $sql = "
        INSERT INTO bdfrota.tbjustificativa
        (
            matricula_autor,
            data_hora,
            tipo_acao,
            justificativa,
            matricula_tecnico,
            placa,
            valor
        )
        VALUES
        (
            '{$matricula}',
            '{$hoje}',
            {$tipoBanco},
            '{$justificativa}',
            '{$matriculatec}',
            '{$placa}',
            {$valor}
        )
    ";

    executarQuery($sql, 'Erro ao registrar a justificativa');
}

/* =========================================================
   INTEGRAÇÃO COM VALECARD / TICKETLOG
========================================================= */

$resultApi = processarCartao(
    $unidade,
    $placa,
    $valor,
    $tipoacao
);

/* =========================================================
   REGISTRO DE LOG
========================================================= */

$acao = ($tipoacao == 0)
    ? 'Remanejou cota - retirou'
    : 'Remanejou cota - adicionou';

$flag = '2';

$logresult = enviarlog(
    $hoje,
    $acao,
    $flag,
    $matriculatec,
    $matricula,
    $saldoatual,
    $valor
);

/* =========================================================
   FINALIZAÇÃO
========================================================= */

echo "
<script>
    alert('Remanejamento feito com sucesso!');
    window.location = '../relsaldoveiculos.php';
</script>
";

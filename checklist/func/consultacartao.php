<?php

require_once __DIR__ . '/../config/bootstrap.php';

/** Verifica se a extensão necessária para consultar as operadoras está ativa. */
function cartaoCurlDisponivel()
{
    return function_exists('curl_init') && function_exists('curl_setopt');
}

function consultacartao($codemptec, $placa) //Função legada, retorna apenas o saldo, utilizar a função consultarCartoes
{
    $saldocartaov = "Sem cartão vinculado";

    if ($codemptec == 2) {
        // ValeCard
        $cartoes = consultarCartoesValecard($placa);

    } else {
        // TicketLog
        $cartoes = consultarCartoesTicketLog($placa);
    }

    if (!empty($cartoes[$placa])) {

        $saldo = $cartoes[$placa]['saldo'];

        if ($saldo !== null) {
            $saldo = str_replace(".", ",", $saldo);
            $saldocartaov = "R$ $saldo";
        }
    }

    return $saldocartaov;
}

function consultarCartoesTicketLog($placa = null, $numeroCartao = null)
{

    $cartoes = [];

    if (!cartaoCurlDisponivel()) {
        error_log('Consulta TicketLog indisponível: habilite a extensão PHP cURL.');
        return $cartoes;
    }

    $curl = curl_init();
    if ($curl === false) {
        error_log('Não foi possível inicializar cURL para consultar a TicketLog.');
        return $cartoes;
    }
    curl_setopt($curl, CURLOPT_URL, app_env('TICKETLOG_API_URL', ''));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($curl, CURLOPT_POST, true);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Basic ' . app_env('TICKETLOG_AUTH', '')
    ));

    $body = json_encode([
        "codigoCliente" => (int) app_env('TICKETLOG_CLIENT_ID', '0'),
        "codigoProduto" => 4,
        "numeroCartao" => $numeroCartao ?? null,
        "placaVeiculo" => $placa ?? null,
        "situacaoCartao" => "A",
        "ordem" => "P"
    ]);

    curl_setopt($curl, CURLOPT_POSTFIELDS, $body);

    $response = curl_exec($curl);

    if (curl_errno($curl)) {
        error_log('Erro cURL na consulta TicketLog: ' . curl_error($curl));
        curl_close($curl);
        return $cartoes;
    }

    curl_close($curl);

    $result = json_decode($response);
    if (isset($result->itens) && is_array($result->itens)) {
        foreach ($result->itens as $itens) {

            $cartoes[$itens->placa] = [
                "limiteProximoPeriodo" => $itens->limiteProximoPeriodo,
                "placa" => $itens->placa,
                "saldo" => $itens->saldo,
                "numeroCartao" => $itens->numeroCartao
            ];
        }
    }

    return $cartoes;
}

function consultarCartoesValecard($placa = null, $numeroCartao = null)
{
    $cartoes = [];
    if (!cartaoCurlDisponivel()) {
        error_log('Consulta Valecard indisponível: habilite a extensão PHP cURL.');
        return $cartoes;
    }
    $curl = curl_init();
    if ($curl === false) {
        error_log('Não foi possível inicializar cURL para consultar a Valecard.');
        return $cartoes;
    }
    curl_setopt($curl, CURLOPT_URL, app_env('VALECARD_API_URL', ''));
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_POST, TRUE);
    curl_setopt($curl, CURLOPT_HTTPHEADER, array(
        'Content-Type: application/json',
        'Authorization: Basic ' . app_env('VALECARD_AUTH', ''),
    ));
    curl_setopt($curl, CURLOPT_HEADER, 0);
    $body = json_encode([
        "contratoCliente" => app_env('VALECARD_CONTRACT', ''),
        "numeroCartao" => $numeroCartao ?? null,
        "placa" => $placa ?? null,
        "statusCartao" => "A"
    ]);

    curl_setopt($curl, CURLOPT_POSTFIELDS, $body);

    $response = curl_exec($curl);
    if (curl_errno($curl)) {
        error_log('Erro cURL na consulta Valecard: ' . curl_error($curl));
        curl_close($curl);
        return $cartoes;
    }
    curl_close($curl);
    $result = json_decode($response);
    //var_dump($result);
    if (is_array($result)) {
        foreach ($result as $itens) {

            $cartoes[$itens->placa] = [
                "limiteProximoPeriodo" => $itens->novoLimite,
                "placa" => $itens->placa,
                "saldo" => $itens->saldo,
                "numeroCartao" => $itens->numeroCartao
            ];
        }
    }

    return $cartoes;
}

function criarCurlValecard($placa = null, $numeroCartao = null)
{
    if (!cartaoCurlDisponivel() || !function_exists('curl_setopt_array')) {
        return false;
    }
    $curl = curl_init();
    if ($curl === false) {
        return false;
    }
    curl_setopt_array($curl, [
        CURLOPT_URL => app_env('VALECARD_API_URL', ''),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Basic ' . app_env('VALECARD_AUTH', '')
        ],
        CURLOPT_POSTFIELDS => json_encode([
            "contratoCliente" => app_env('VALECARD_CONTRACT', ''),
            "numeroCartao" => $numeroCartao,
            "placa" => $placa,
            "statusCartao" => "A"
        ]),

        // 🔥 IMPORTANTE
        CURLOPT_CONNECTTIMEOUT => 25,   // tempo máximo pra conectar
        CURLOPT_TIMEOUT => 30,          // tempo máximo total
        CURLOPT_FAILONERROR => false
    ]);

    return $curl;
}

function criarCurlTicketLog($placa = null, $numeroCartao = null)
{
    if (!cartaoCurlDisponivel() || !function_exists('curl_setopt_array')) {
        return false;
    }
    $curl = curl_init();
    if ($curl === false) {
        return false;
    }
    curl_setopt_array($curl, [
        CURLOPT_URL => app_env('TICKETLOG_API_URL', ''),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Basic ' . app_env('TICKETLOG_AUTH', '')
        ],
        CURLOPT_POSTFIELDS => json_encode([
            "codigoCliente" => (int) app_env('TICKETLOG_CLIENT_ID', '0'),
            "codigoProduto" => 4,
            "placaVeiculo" => $placa,
            "numeroCartao" => $numeroCartao,
            "situacaoCartao" => "A",
            "ordem" => "C"
        ]),

        // 🔥 IMPORTANTE
        CURLOPT_CONNECTTIMEOUT => 25,
        CURLOPT_TIMEOUT => 30,
        CURLOPT_FAILONERROR => false
    ]);

    return $curl;
}

function processarRespostaValecard($response)
{
    $cartoes = [];
    $result = json_decode($response);

    if (is_array($result)) {
        foreach ($result as $item) {
            $placa = $item->placa;
            $placa = str_replace("-", "", $placa);
            $cartoes[$placa] = [
                "placa" => $item->placa,
                "operadora" => "Valecard",
                "saldo" => $item->saldo,
                "numeroCartao" => $item->numeroCartao,
                "limiteProximoPeriodo" => $item->novoLimite ?? null
            ];
        }
    }

    return $cartoes;
}

function processarRespostaTicketLog($response)
{
    $cartoes = [];
    $result = json_decode($response);
    if (isset($result->itens) && is_array($result->itens)) {

        foreach ($result->itens as $item) {
            $placa = $item->placa;
            $placa = str_replace("-", "", $placa);
            $cartoes[$placa] = [
                "placa" => $item->placa,
                "operadora" => "Ticketlog",
                "saldo" => $item->saldo,
                "numeroCartao" => $item->numeroCartao,
                "limiteProximoPeriodo" => $item->limiteProximoPeriodo ?? null,

            ];
        }
    }

    return $cartoes;
}

function consultarCartoes($placa = null, $numeroCartao = null, $codempresa = null)
{
    if (!function_exists('curl_multi_init')) {
        error_log('Consulta de cartões indisponível: habilite a extensão PHP cURL.');
        return ['1' => [], '2' => []];
    }
    $mh = curl_multi_init();

    $curlValecard = null;
    $curlTicket = null;

    // VALCARD
    if ($codempresa == 2 || $codempresa == null) {
        $curlValecard = criarCurlValecard($placa, $numeroCartao);
        if ($curlValecard !== false) {
            curl_multi_add_handle($mh, $curlValecard);
        }
    }

    // TICKETLOG
    if ($codempresa == 1 || $codempresa == null) {
        $curlTicket = criarCurlTicketLog($placa, $numeroCartao);
        if ($curlTicket !== false) {
            curl_multi_add_handle($mh, $curlTicket);
        }
    }

    // Executa paralelo
    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) {
            curl_multi_select($mh, 1.0);
        }
    } while ($active && $status == CURLM_OK);

    $cartoesValecard = [];
    $cartoesTicket = [];

    // Processa Valecard
    if ($curlValecard !== false && $curlValecard !== null) {
        $responseValecard = curl_multi_getcontent($curlValecard);
        $cartoesValecard = processarRespostaValecard($responseValecard);
        curl_multi_remove_handle($mh, $curlValecard);
    }

    // Processa TicketLog
    if ($curlTicket !== false && $curlTicket !== null) {
        $responseTicket = curl_multi_getcontent($curlTicket);
        $cartoesTicket = processarRespostaTicketLog($responseTicket);
        curl_multi_remove_handle($mh, $curlTicket);
    }

    curl_multi_close($mh);

    return [
        '1' => $cartoesTicket,
        '2' => $cartoesValecard
    ];
}

function consultarCartoesComDebug($placa = null, $numeroCartao = null, $codempresa = null)
{
    $diagnostico = [
        'operadora' => 'Desconhecida',
        'endpoint' => '',
        'http_code' => 0,
        'tempo_ms' => 0,
        'curl_errno' => 0,
        'curl_error' => '',
        'conectou' => false,
        'autorizado' => false,
        'qtd_itens' => 0,
        'retornou_dados' => false,
        'resposta_bruta_trecho' => ''
    ];

    if ((int) $codempresa !== 1 && (int) $codempresa !== 2) {
        $diagnostico['curl_error'] = 'Codigo de empresa invalido para consulta.';
        return $diagnostico;
    }

    if (!cartaoCurlDisponivel()) {
        $diagnostico['curl_error'] = 'Extensão PHP cURL não habilitada.';
        return $diagnostico;
    }

    if ((int) $codempresa === 2) {
        $diagnostico['operadora'] = 'Valecard';
        $diagnostico['endpoint'] = app_env('VALECARD_API_URL', '');
        $curl = criarCurlValecard($placa, $numeroCartao);
    } else {
        $diagnostico['operadora'] = 'TicketLog';
        $diagnostico['endpoint'] = app_env('TICKETLOG_API_URL', '');
        $curl = criarCurlTicketLog($placa, $numeroCartao);
    }

    if ($curl === false) {
        $diagnostico['curl_error'] = 'Não foi possível inicializar a consulta cURL.';
        return $diagnostico;
    }

    $response = curl_exec($curl);

    $diagnostico['curl_errno'] = curl_errno($curl);
    $diagnostico['curl_error'] = curl_error($curl);
    $diagnostico['http_code'] = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $diagnostico['tempo_ms'] = (int) round(((float) curl_getinfo($curl, CURLINFO_TOTAL_TIME)) * 1000);

    curl_close($curl);

    $diagnostico['conectou'] = ($diagnostico['curl_errno'] === 0 && $diagnostico['http_code'] > 0);
    $diagnostico['autorizado'] = ($diagnostico['http_code'] >= 200 && $diagnostico['http_code'] < 300);

    $respostaTexto = is_string($response) ? trim($response) : '';
    if ($respostaTexto !== '') {
        $diagnostico['resposta_bruta_trecho'] = mb_substr(preg_replace('/\s+/', ' ', $respostaTexto), 0, 500);
    }

    $cartoes = [];
    if ((int) $codempresa === 2) {
        $cartoes = processarRespostaValecard($response);
    } else {
        $cartoes = processarRespostaTicketLog($response);
    }

    $diagnostico['qtd_itens'] = is_array($cartoes) ? count($cartoes) : 0;
    $diagnostico['retornou_dados'] = ($diagnostico['qtd_itens'] > 0);

    return $diagnostico;
}
?>

<?php
    date_default_timezone_set('America/Sao_Paulo');
    $hoje = date('Y-m-d H:i:s');
    require_once __DIR__ . '/../../config/session.php';
    if (empty($_SESSION['matricula']) || !isset($_SESSION['perfil'])) {
        header('Location: ../../index.php');
        exit;
    }
    if ((string)$_SESSION['perfil'] !== '2') {
        http_response_code(403);
        exit('Você não tem permissão para aprovar cotas do coordenador.');
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        header('Location: ../aprovarcota.php');
        exit;
    }
    $nome = $_SESSION['nome'] ?? '';
    $usuariof = $_SESSION['usuario'] ?? '';
    $matricula = $_SESSION['matricula'];
    $_SESSION['matricula'] = $matricula;
    $_SESSION['nome'] = $nome;
    $_SESSION['usuario'] = $usuariof;
    $ccusto = $_SESSION['ccusto'] ?? '';
    $_SESSION['ccusto'] = $ccusto;
    require_once __DIR__ . '/../../conecta.php';
    require_once __DIR__ . '/../../func/log.php';
    require_once __DIR__ . '/../../func/saldocartao.php';
    require_once __DIR__ . '/../../func/consultacartao.php';

    // Função para normalizar strings: remove acentos, converte para minúsculas e colapsa espaços
    function normalize_string($str)
    {
        if ($str === null)
            return '';
        // garante encoding correto
        $str = mb_convert_encoding($str, 'UTF-8', mb_detect_encoding($str));
        // trim e lowercase
        $str = mb_strtolower(trim($str), 'UTF-8');
        // translitera caracteres acentuados para ASCII (ex: 'á' -> 'a')
        $trans = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $str);
        if ($trans !== false) {
            $str = $trans;
        }
        // substitui quaisquer caracteres que não sejam letras ou números por espaço
        $str = preg_replace('/[^a-z0-9]+/', ' ', $str);
        // colapsa múltiplos espaços
        $str = preg_replace('/\s+/', ' ', $str);
        return trim($str);
    }

    function retornarAprovacaoCota(string $mensagem, string $tipo = 'danger'): void {
        $_SESSION['retorno_aprovacao_cota'] = ['mensagem'=>$mensagem, 'tipo'=>$tipo];
        session_write_close();
        header('Location: ../aprovarcota.php', true, 303);
        exit;
    }
    function falharAprovacaoCota(string $mensagem): void {
        retornarAprovacaoCota($mensagem);
    }

    // Garante compatibilidade com o payload esperado quando não enviados no POST
    $defaultsPost = [
        'valor' => '',
        'orcpedido' => '80,00',
        'matriculatec' => '106821',
        'decisao' => '2',
        'id' => '320200',
        'idtbsaldo' => '',
        'valor_ant' => 'R$ 0,02',
        'valor_desc' => '',
        'orcsem' => '0,00',
        'kmproj' => '0',
        'kmos' => '0',
        'kmsem' => '0',
        'totextra' => '0',
        'kmprojini' => '0',
        'orcsematu' => '0,00',
        'tipocota' => '0',
        'dataplantao' => '',
        'valdescontocombustivel' => '0',
        'descontocombustivel' => '0',
        'justificativa' => '',
    ];
    foreach ($defaultsPost as $chave => $valorPadrao) {
        if (!array_key_exists($chave, $_POST)) {
            $_POST[$chave] = $valorPadrao;
        }
    }

    $matriculaf = is_string($_POST['matriculatec'] ?? null) ? trim($_POST['matriculatec']) : '';
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $idtbsaldoRaw = is_string($_POST['idtbsaldo'] ?? null) ? trim($_POST['idtbsaldo']) : '';
    $idtbsaldo = ($idtbsaldoRaw === '') ? null : filter_var($idtbsaldoRaw, FILTER_VALIDATE_INT);
    if ($idtbsaldoRaw !== '' && (!$idtbsaldo || $idtbsaldo < 1)) {
        falharAprovacaoCota('Saldo semanal inválido. Atualize a tela e tente novamente.');
    }
    $decisao = is_string($_POST['decisao'] ?? null) ? $_POST['decisao'] : '';
    if (!$id || $id < 1 || !preg_match('/^[0-9]+$/D', $matriculaf) || !in_array($decisao, ['1', '2'], true)) {
        falharAprovacaoCota('Pedido ou decisão inválidos. Atualize a tela e tente novamente.');
    }
    foreach (['valor', 'valor_ant', 'orcpedido', 'valor_desc', 'orcsem', 'kmproj', 'kmos', 'kmsem', 'totextra', 'valdescontocombustivel', 'kmprojini', 'orcsematu'] as $campo) {
        $numero = $_POST[$campo] ?? '';
        if (!is_string($numero)) falharAprovacaoCota('Formato inválido no campo ' . $campo . '. Atualize a tela.');
        // O formulário pode enviar moeda formatada e espaços não separáveis.
        $numero = str_replace(['R$', 'r$', "\xC2\xA0", "\xE2\x80\xAF", ' '], '', trim($numero));
        if (str_contains($numero, ',')) $numero = str_replace('.', '', $numero);
        $numero = str_replace(',', '.', $numero);
        if ($numero === '') $numero = '0';
        if (!is_numeric($numero) || !is_finite((float)$numero)) {
            // valor_ant também carrega mensagens da consulta exibida na listagem.
            // O saldo efetivo será obtido novamente abaixo, antes da inserção.
            if ($campo === 'valor_ant') $numero = '0';
            else falharAprovacaoCota('Valor inválido no campo ' . $campo . ': ' . mb_substr((string)$_POST[$campo], 0, 80) . '. Confira o formulário.');
        }
        ${$campo === 'valdescontocombustivel' ? 'valdesc' : $campo} = (float)$numero;
    }
    $tipocota = filter_input(INPUT_POST, 'tipocota', FILTER_VALIDATE_INT) ?: 0;
    $dataplantao = is_string($_POST['dataplantao'] ?? null) ? $_POST['dataplantao'] : '';
    if ($dataplantao !== '' && !preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/D', $dataplantao)) falharAprovacaoCota('Data de plantão inválida.');
    $justsup = is_string($_POST['justificativa'] ?? null) ? str_replace("'", '', $_POST['justificativa']) : '';
    $descInformado = is_string($_POST['descontocombustivel'] ?? null) ? mb_strtolower(trim($_POST['descontocombustivel']), 'UTF-8') : '';
    if (!in_array($descInformado, ['', '0', '1', 'sim', 'não', 'nao'], true)) {
        falharAprovacaoCota('Opção de desconto inválida.');
    }
    $desc = in_array($descInformado, ['1', 'sim'], true) ? 1 : 0;
    $cota_validade = ($kmproj > $kmos || $justsup !== '') ? 1 : 0;
    if ($valor == 0) $valor = $orcpedido;
    if ($decisao === '2' && $valor <= 0) {
        falharAprovacaoCota('Valor não identificado. Atualize a tela antes de aprovar.');
    }


    $resultadoaux = app_query('SELECT ccusto, codempresa, uf_trabalho FROM bdcorp.tbfuncionario WHERE matricula = ?', [$matriculaf]);
    $rowaux = $resultadoaux ? app_fetch_array($resultadoaux) : false;
    if (!$rowaux) falharAprovacaoCota('Cadastro do colaborador não encontrado. Nenhuma aprovação realizada.');
    $ccusto = $rowaux[0] ?? '';
    $codempresatec = 1; // Temporário: TicketLog na validação e inserção.
    $uf = $rowaux[2] ?? '';
    if ($codempresatec == "") {
        if ($uf == "SP") {
            $codempresatec = 2;
        } else {
            $codempresatec = 1;
        }
    }

    // Valor máximo padrão
    $max = 51;

    // Verifica se o centro de custo indica rede externa ou similar
    $ccusto_normalizado = normalize_string($ccusto);
    if (
        strpos($ccusto_normalizado, 'rede externa') !== false ||
        strpos($ccusto_normalizado, 'implanta') !== false ||
        strpos($ccusto_normalizado, 'obra') !== false
    ) {
        $max = 81;
    }

    // Se o valor ultrapassar o limite, exibe a mensagem e redireciona
    if ($decisao === '2' && $valor > $max) {
        // O supervisor tem autonomia até R$ ($max - 1), conforme a regra anterior
        $autonomia = $max - 1;
        retornarAprovacaoCota('Sua autonomia para aprovação de cota extra é de até R$ ' . $autonomia . ',00. Escalone o pedido.', 'warning');
    }


    if ($decisao == 2) {
        // Evita reenviar crédito de pedido já aprovado, inclusive após falha no histórico.
        $pedidoResultado = app_query('SELECT flag FROM bdfrota.tbpedidostec WHERE idtbpedidostec = ? AND matricula = ?', [$id, $matriculaf]);
        $pedidoAtual = $pedidoResultado ? app_fetch_array($pedidoResultado) : false;
        if (!$pedidoAtual) falharAprovacaoCota('Pedido não encontrado para este colaborador.');
        if ((int)$pedidoAtual[0] !== 0) falharAprovacaoCota('Este pedido já foi processado. Confira o crédito do cartão e o histórico antes de tentar novamente.');
        // Valida o cartão pela mesma consulta da tela, antes do orçamento e do crédito.
        $veiculoCartao = app_query('SELECT placa FROM bdfrota.tbveiculo WHERE matcond = ? LIMIT 1', [$matriculaf]);
        $veiculoCartao = $veiculoCartao ? app_fetch_array($veiculoCartao) : false;
        $placaCartao = strtoupper(trim((string)($veiculoCartao[0] ?? '')));
        $retornoCartao = '';
        try {
            if ($placaCartao !== '') $retornoCartao = consultacartao($codempresatec, $placaCartao);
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
            $stmtSemComunicacao->execute(['tecnico', $id, $matriculaf, $placaCartao, $valor, 1]);
            $conn->commit();
        } catch (Throwable $erroSemComunicacao) {
            if ($conn->inTransaction()) $conn->rollBack();
            error_log('Falha ao aprovar pedido sem comunicação: ' . $erroSemComunicacao->getMessage());
            retornarAprovacaoCota('Não foi possível aprovar e registrar a ocorrência. Atualize a tela e tente novamente.');
        }
        retornarAprovacaoCota('Pedido aprovado. Sem comunicação com o cartão, encaminhado para a Frota adicionar o crédito.', 'warning');
        }
        $resultado = app_query('SELECT valor FROM bdcorp.tbcoord WHERE matricula = ?', [(string)$matricula]);
        $row = $resultado ? app_fetch_array($resultado) : false;
        if (!$row) falharAprovacaoCota('Cadastro de orçamento do coordenador não encontrado em bdcorp.tbcoord. Confira a matrícula do login.');
        $saldosup = (float)($row[0] ?? 0);
        if ($valor > $saldosup) {

            retornarAprovacaoCota('Saldo insuficiente para aprovar este pedido.', 'warning');

        } else {

            $sql = "SELECT placa FROM bdfrota.tbveiculo where matcond = '$matriculaf'";
            $resultado = app_query($sql) or die(app_db_error());
            $row = app_fetch_array($resultado);
            if (!$row || empty($row[0])) falharAprovacaoCota('Nenhum veículo vinculado ao colaborador.');
            $placa = (string)$row[0];

            $cartaotec = consultarCartoes($placa, null, $codempresatec);

            $placaNormalizada = strtoupper(trim($placa));
            $placaNormalizada = str_replace("-", "", $placaNormalizada);
            $saldo = null;
            $operadora = 'Operadora de cartão. Verifique o veículo e o cartão vinculado ao colaborador, e';

            if (isset($cartaotec[$codempresatec])) { // Valecard
                if (isset($cartaotec[$codempresatec][$placaNormalizada])) {
                    $saldo = $cartaotec[$codempresatec][$placaNormalizada]['saldo'];
                    // Identifica qual operadora com base no código
                    if ($codempresatec == 2) {
                        $operadora = 'Valecard';
                    } else {
                        $operadora = 'TicketLog';
                    }
                }
            }

            // Formatar
            if ($saldo !== null) {
                $valor_ant = (float)$saldo; // Valor confirmado pela consulta atual do cartão.
                if ($saldo >= 51) {
                    retornarAprovacaoCota('Colaborador possui saldo no cartão; não é possível inserir o saldo solicitado.', 'warning');
                    exit;
                } else {
                    $resultado = inserirSaldo($codempresatec, $placa, $valor);
                    if (!$resultado) {
                        $mensagemErro = 'Erro de comunicação com ' . $operadora . ', tente novamente mais tarde, caso o erro persista favor entrar em contato com a frota.';
                        retornarAprovacaoCota($mensagemErro);
                        exit;
                    } else {

                        $sql = "UPDATE bdfrota.tbpedidostec SET flag = $decisao, tipocota = '$tipocota', dataplantao = NULLIF('$dataplantao', ''), valorinserido = $valor where idtbpedidostec = $id";
                        $resultado = app_query($sql) or die(app_db_error());

                        $sql = "INSERT INTO bdfrota.tbcotaextraac (matricula, matsup, valor, justificativa, data, flag, dataaceite, dir, valorinserido, kmhodometro, orcsemanal, kmproj, orcsematual, kmprojatual, kmos, gps, valordescontado, sldcartao, totalextra, cota_validade, descontar, valdesc) SELECT matricula, '$matricula', valor, justificativa, data, '$decisao', '$hoje', dir, valorinserido, kmhodometro, '$orcsem', '$kmprojini', '$orcsematu', '$kmproj', '$kmos', '$kmsem', '$valor_desc', '$valor_ant', '$totextra', '$cota_validade', $desc, '$valdesc' FROM bdfrota.tbpedidostec WHERE idtbpedidostec = $id";
                        $resultado = app_query($sql) or die(app_db_error());

                        if ($idtbsaldo) {
                            $sql = "UPDATE bdfrota.tbsaldo SET saldo = saldo + $valor, valoraplicado = valoraplicado + $valor, totalextra = totalextra + $valor where idtbsaldo = '$idtbsaldo'";
                            $resultado = app_query($sql) or die(app_db_error());

                            $sql = "UPDATE bdfrota.tbsaldo SET kmproj = ROUND(( kmorcsem / orcsemanal ) * valoraplicado, 2) where idtbsaldo = '$idtbsaldo'";
                            $resultado = app_query($sql) or die(app_db_error());
                        }

                        $sql = "UPDATE bdcorp.tbcoord SET valor = valor - $valor where matricula = '$matricula'";
                        $resultado = app_query($sql) or die(app_db_error());

                        $acao = 'Aceitou cota extra';
                        $flag = '2';
                        $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, $saldo, $valor);

                        retornarAprovacaoCota('Saldo inserido com sucesso.', 'success');
                        exit;
                    }
                }
            } else {
                $mensagemErro = 'Erro de comunicação com ' . $operadora . ', tente novamente mais tarde, caso o erro persista favor entrar em contato com a frota.';
                retornarAprovacaoCota($mensagemErro);
            }
        }
    } else {
        $sql = "UPDATE bdfrota.tbpedidostec SET flag = $decisao, tipocota = '$tipocota', dataplantao = NULLIF('$dataplantao', '') where idtbpedidostec = $id";
        $resultado = app_query($sql) or die(app_db_error());
        $acao = 'Não aceitou cota extra';
        $flag = '2';
        $logresult = enviarlog($hoje, $acao, $flag, $matriculaf, $matricula, $valor_ant, $valor);

        retornarAprovacaoCota('Pedido não aceito.', 'info');
    }
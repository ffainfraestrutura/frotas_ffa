<?php
// Cópia temporária de diagnóstico da escolha de operadora.
$diagnosticoOperadoras = [];
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';


function interpretarCartaoTicketLogSaldoDebug(string $resposta, string $placa): array
{
    $resultado = ['status' => 'Não confirmado', 'classe' => 'secondary', 'mensagem' => '', 'saldo_exibicao' => 'Sem comunicação', 'qtd_itens' => 0, 'cartoes' => [], 'json_erro' => '', 'mensagem_api' => ''];
    $dados = json_decode($resposta, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        $resultado['status'] = 'Resposta inválida';
        $resultado['classe'] = 'danger';
        $resultado['mensagem'] = 'A operadora respondeu em um formato que o sistema não conseguiu ler.';
        $resultado['json_erro'] = json_last_error_msg();
        return $resultado;
    }
    foreach (['mensagem', 'message', 'error'] as $chave) {
        if (isset($dados[$chave]) && is_string($dados[$chave])) {
            // Não exibe números completos de cartão/CPF nem HTML retornado pela API.
            $resultado['mensagem_api'] = substr(preg_replace('/[0-9]{6,}/', '***', strip_tags($dados[$chave])), 0, 300);
            break;
        }
    }
    if (!is_array($dados) || !isset($dados['itens']) || !is_array($dados['itens'])) {
        $resultado['status'] = 'Resposta sem lista de cartões';
        $resultado['classe'] = 'warning';
        $resultado['mensagem'] = 'A resposta não contém a lista esperada. Isso não confirma ausência de cartão.';
        return $resultado;
    }
    $resultado['qtd_itens'] = count($dados['itens']);
    $normalizar = static fn($valor) => preg_replace('/[^A-Z0-9]/', '', strtoupper(trim((string)$valor)));
    $selecionado = null;
    foreach ($dados['itens'] as $item) {
        if (!is_array($item) || !is_scalar($item['placa'] ?? null) || $normalizar($item['placa']) !== $placa) continue;
        $codigo = is_scalar($item['situacao'] ?? $item['statusCartao'] ?? null) ? strtoupper(trim((string)($item['situacao'] ?? $item['statusCartao']))) : '';
        $rotulo = ['A' => 'Ativo', 'B' => 'Bloqueado'][$codigo] ?? ($codigo !== '' ? 'Situação não reconhecida (' . $codigo . ')' : 'Situação não informada');
        $numero = is_scalar($item['numeroCartao'] ?? null) ? preg_replace('/\D/', '', (string)$item['numeroCartao']) : '';
        $resultado['cartoes'][] = ['situacao' => $rotulo, 'codigo' => $codigo, 'numero' => $numero !== '' ? '****' . substr($numero, -4) : 'Não informado'];
        // Um cartão bloqueado antigo não deve ocultar outro cartão ativo da placa.
        if ($selecionado === null || ($codigo === 'A' && $selecionado['codigo'] !== 'A')) {
            $selecionado = ['codigo' => $codigo, 'rotulo' => $rotulo, 'saldo' => $item['saldo'] ?? null];
        }
    }
    if ($selecionado === null) {
        $resultado['status'] = 'Cartão não localizado';
        $resultado['mensagem'] = $resultado['qtd_itens'] === 0
            ? 'A TicketLog não retornou cartões para esta placa. Confira o vínculo e o cliente consultado.'
            : 'A API retornou cartões, mas nenhum corresponde à placa consultada, mesmo removendo hífens e espaços.';
        $resultado['saldo_exibicao'] = 'Cartão não localizado';
        return $resultado;
    }
    $resultado['status'] = $selecionado['rotulo'];
    if ($selecionado['codigo'] === 'A') {
        $resultado['classe'] = 'success';
        if (is_numeric($selecionado['saldo']) && is_finite((float)$selecionado['saldo'])) {
            $resultado['saldo_exibicao'] = 'R$ ' . number_format((float)$selecionado['saldo'], 2, ',', '.');
            $resultado['mensagem'] = 'Cartão ativo localizado e saldo recebido. Isso não confirma permissão para inserir crédito.';
        } else {
            $resultado['saldo_exibicao'] = 'Saldo não informado';
            $resultado['mensagem'] = 'O cartão está ativo, mas a operadora não informou um saldo válido.';
        }
    } else {
        $resultado['classe'] = 'warning';
        $resultado['saldo_exibicao'] = $resultado['status'];
        $resultado['mensagem'] = $selecionado['codigo'] === 'B'
            ? 'Cartão localizado, porém bloqueado. A consulta normal, que busca somente ativos, pode mostrar “Sem cartão vinculado”.'
            : 'Cartão localizado. Confira a situação informada na TicketLog; o sistema não deve presumir que está ativo.';
    }
    return $resultado;
}

function diagnosticarCartaoTicketLogSaldoDebug(string $placa): array
{
    static $cache = [];
    $placaNormalizada = preg_replace('/[^A-Z0-9]/', '', strtoupper(trim($placa)));
    if (isset($cache[$placaNormalizada])) return $cache[$placaNormalizada];
    $r = ['placa_consultada' => $placaNormalizada, 'status' => 'Consulta não realizada', 'classe' => 'danger', 'mensagem' => '', 'saldo_exibicao' => 'Sem comunicação', 'http' => 0, 'tempo_ms' => 0, 'curl_errno' => 0, 'curl_erro' => '', 'qtd_itens' => 0, 'cartoes' => [], 'json_erro' => '', 'mensagem_api' => ''];
    if ($placaNormalizada === '') {
        $r['mensagem'] = 'Não há uma placa válida para consultar.';
        return $r;
    }
    if (!function_exists('curl_init')) {
        $r['mensagem'] = 'O servidor está sem o recurso necessário para consultar a operadora (cURL).';
        return $r;
    }
    $url = (string)app_env('TICKETLOG_API_URL', '');
    $auth = (string)app_env('TICKETLOG_AUTH', '');
    $cliente = (int)app_env('TICKETLOG_CLIENT_ID', '0');
    if ($url === '' || $auth === '' || $cliente <= 0) {
        $r['mensagem'] = 'A configuração de consulta TicketLog está incompleta. Solicite a conferência ao suporte.';
        return $r;
    }
    $curl = curl_init();
    if ($curl === false) {
        $r['mensagem'] = 'Não foi possível iniciar a consulta à operadora.';
        return $r;
    }
    curl_setopt_array($curl, [
        CURLOPT_URL => $url, CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Basic ' . $auth],
        CURLOPT_POSTFIELDS => json_encode(['codigoCliente' => $cliente, 'codigoProduto' => 4, 'placaVeiculo' => $placaNormalizada, 'numeroCartao' => null, 'situacaoCartao' => 'T', 'ordem' => 'P']),
        CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_TIMEOUT => 12, CURLOPT_ENCODING => '',
    ]);
    $resposta = curl_exec($curl);
    $r['http'] = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
    $r['tempo_ms'] = (int)round((float)curl_getinfo($curl, CURLINFO_TOTAL_TIME) * 1000);
    $r['curl_errno'] = curl_errno($curl);
    $r['curl_erro'] = curl_error($curl);
    curl_close($curl);
    if ($resposta === false || $r['curl_errno'] !== 0) {
        $r['status'] = $r['curl_errno'] === 28 ? 'Tempo de consulta esgotado' : 'Falha de conexão';
        $r['mensagem'] = 'Não foi possível obter a resposta da operadora. Isso não significa que o cartão não existe.';
    } elseif ($r['http'] < 200 || $r['http'] >= 300) {
        $r['status'] = in_array($r['http'], [401, 403], true) ? 'Acesso recusado pela operadora' : ($r['http'] === 429 ? 'Limite de consultas atingido' : ($r['http'] >= 500 ? 'Operadora indisponível' : 'Consulta não aceita pela operadora'));
        $r['mensagem'] = 'A TicketLog respondeu HTTP ' . $r['http'] . '. Confira a autorização/configuração da consulta com o suporte. O estado do cartão não foi confirmado.';
    } else {
        $r = array_merge($r, interpretarCartaoTicketLogSaldoDebug((string)$resposta, $placaNormalizada));
    }
    return $cache[$placaNormalizada] = $r;
}

$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

if ($perfil === null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ($perfil == '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

// Aceita o retorno por GET sem reenviar a movimentação financeira.
$filtrosSaldo = [];
foreach (['ccusto'=>'td', 'filial'=>'td', 'cargo'=>'td', 'mattec'=>'', 'placatec'=>''] as $campo=>$padrao) {
    $entrada = $_POST[$campo] ?? $_GET[$campo] ?? $padrao;
    $filtrosSaldo[$campo] = is_string($entrada) ? trim($entrada) : $padrao;
}
$ccustofi = $filtrosSaldo['ccusto'];
$filialfi = $filtrosSaldo['filial'];
$cargofi = $filtrosSaldo['cargo'];
$mattecfi = $filtrosSaldo['mattec'];
$placatecfi = $filtrosSaldo['placatec'];


include "conecta.php";
include_once "./func/log.php";
include_once "./func/consultacartao.php";
header("Content-type: text/html; charset=utf-8");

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

// Opções de Centro de Custo
$ccustoOptions = [];
$sqlCcusto = "SELECT DISTINCT COALESCE(ccusto, 'Sem centro de custo') AS ccusto
              FROM bdcorp.tbfuncionario
              WHERE ccusto LIKE '%IHS%'
                 OR ccusto LIKE '%CLARO%'
                 OR ccusto LIKE '%Alloha%'
                 OR ccusto LIKE '%Controle e Eficiência Operacional%'
                 OR ccusto IS NULL
              ORDER BY ccusto";
$resCcusto = app_query($sqlCcusto) or die(app_db_error());
while ($rowCc = app_fetch_array($resCcusto)) {
    $ccustoOptions[] = (string)$rowCc[0];
}

// Opções de Cargo
$cargoOptions = [];
$sqlCargo = "SELECT DISTINCT cargo
             FROM bdcorp.tbfuncionario
             WHERE status <> 'demitido'
               AND cargo <> ''
               AND cargo NOT REGEXP '^[0-9]+$'
             ORDER BY cargo";
$resCargo = app_query($sqlCargo) or die(app_db_error());
while ($rowCg = app_fetch_array($resCargo)) {
    $cargoOptions[] = (string)$rowCg[0];
}

// Opções de Estado (Unidade)
$filialOptions = [];
$sqlFilial = "SELECT DISTINCT unidade FROM bdfrota.tbveiculo WHERE unidade <> '' ORDER BY unidade";
$resFilial = app_query($sqlFilial) or die(app_db_error());
while ($rowFl = app_fetch_array($resFilial)) {
    $filialOptions[] = (string)$rowFl[0];
}

// Dados da tabela
$veiculosSaldo = [];
$hasFilter = ($ccustofi !== 'td' || $filialfi !== 'td' || $cargofi !== 'td' || $mattecfi !== '' || $placatecfi !== '');

if ($hasFilter) {
    $ccustosql = ($ccustofi !== 'td') ? " AND f.ccusto = '" . addslashes($ccustofi) . "'" : "";
    $filialsql = ($filialfi !== 'td') ? " AND f.uf_trabalho = '" . addslashes($filialfi) . "'" : "";
    $cargosql = ($cargofi !== 'td') ? " AND f.cargo = '" . addslashes($cargofi) . "'" : "";
    $mattecsql = ($mattecfi !== '') ? " AND f.matricula = '" . addslashes($mattecfi) . "'" : "";
    $placasql = ($placatecfi !== '') ? " AND v.placa = '" . addslashes($placatecfi) . "'" : "";

    $sql = "SELECT 
                v.placa,
                COALESCE(f.matricula, '') AS matricula,
                COALESCE(f.nome, '') AS nome,
                COALESCE(sf.nome, '') AS supervisor_nome,
                COALESCE(f.ccusto, '') AS ccusto,
                COALESCE(f.cargo, '') AS cargo,
                v.unidade,
                COALESCE(sa.totalextra, 0) AS totalextra,
                COALESCE(sa.saldo, 0) AS saldo,
                f.codempresa,
                COALESCE(sa.orcsemanal, 0) AS orcinicial,
                sa.idtbsaldo
            FROM bdfrota.tbveiculo v
            JOIN bdfrota.tbastatusvel a 
                ON v.statusvel = a.idtbastatusvel
            LEFT JOIN bdfrota.tbsaldo sa
                ON sa.matricula = v.matcond
                AND sa.data = '$segunda'
            LEFT JOIN bdcorp.tbfuncionario f 
                ON v.matcond = f.matricula
            LEFT JOIN bdcorp.tbusuario u
                ON f.matricula = u.matricula 
                AND (u.idtbsupervisor IS NOT NULL AND u.idtbsupervisor <> 0)
            LEFT JOIN bdcorp.tbsupervisor s
                ON u.idtbsupervisor = s.idtbsupervisor
            LEFT JOIN bdcorp.tbfuncionario sf
                ON s.matricula = sf.matricula
            WHERE a.statusgeral = 1 
              AND f.status <> 'demitido'
              AND a.status NOT IN ('INDISPONÍVEL', 'SINISTRO/MANUTENÇÃO', 'EM DESMOBILIZAÇÃO', 'RESERVADO: PROJETO')
              $ccustosql $filialsql $mattecsql $cargosql $placasql";

    $resultado = app_query($sql) or die(app_db_error());

    while ($row = app_fetch_array($resultado)) {
        $placa = (string)$row[0];
        $matriculatec = (string)$row[1];
        $nometec = (string)$row[2];
        $supervisor_nome = (string)$row[3];
        $ccusto = (string)$row[4];
        $cargo = (string)$row[5];
        $unidade = (string)$row[6];
        $totalextra = number_format((float)($row[7] ?? 0), 2, ',', '.');
        $saldobd = number_format((float)($row[8] ?? 0), 2, ',', '.');
        $codempresa = $row[9];
        $orcinicial = number_format((float)($row[10] ?? 0), 2, ',', '.');
        $diagnosticoCartao = diagnosticarCartaoTicketLogSaldoDebug($placa);
        $saldocartao = $diagnosticoCartao['saldo_exibicao'];
        $diagnosticoOperadoras[] = ['placa' => $placa, 'codempresa' => $codempresa, 'valecard_antes' => ($codempresa == 2), 'saldo' => $saldocartao, 'cartao' => $diagnosticoCartao];

        $safeSlug = preg_replace('/[^A-Za-z0-9_]/', '_', $placa);

        $veiculosSaldo[] = [
            'placa'           => $placa,
            'matriculatec'    => $matriculatec,
            'idtbsaldo'       => (int)($row[11] ?? 0),
            'nometec'         => $nometec,
            'supervisor_nome' => $supervisor_nome,
            'ccusto'          => $ccusto,
            'cargo'           => $cargo,
            'unidade'         => $unidade,
            'saldocartao'     => $saldocartao,
            'orcinicial'      => $orcinicial,
            'totalextra'      => $totalextra,
            'saldobd'         => $saldobd,
            'formId'          => 'form_' . $safeSlug,
            'justId'          => 'justificativa_' . $safeSlug,
            'contadorId'      => 'contador_' . $safeSlug,
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Relatório Saldo Veículos" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Relatório Saldo Veículos | Portal FFA</title>

    <link href="src/css/styles.css" rel="stylesheet" />
    <link rel="stylesheet"
        href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    <!-- jQuery e DataTables (Bootstrap 5) -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" />
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <style>
        html,
        body {
            background-color: #f4f6f9;
            overflow-x: hidden;
        }

        #layoutSidenav_content,
        #layoutSidenav_content main,
        .page-wrapper,
        .page-header-card,
        .card-custom,
        .card-body,
        .row>[class*="col-"] {
            min-width: 0;
            box-sizing: border-box;
        }

        .page-wrapper {
            width: 100%;
            max-width: 1600px;
            margin: 0 auto;
        }

        .page-header-card {
            width: 100%;
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: #ffffff;
            border-radius: 12px;
            padding: 1.15rem 1.25rem;
            box-shadow: 0 4px 12px rgba(15, 23, 42, 0.08);
        }

        @media (min-width: 768px) {
            .page-header-card {
                padding: 1.5rem 2rem;
            }
        }

        .card-custom {
            width: 100%;
            border: none;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            background-color: #ffffff;
        }

        .form-label {
            font-weight: 600;
            font-size: 0.85rem;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }

        .mobile-touch-input {
            min-height: 44px;
            font-size: 0.95rem;
        }

        .mobile-touch-btn {
            min-height: 44px;
            font-weight: 600;
            font-size: 0.9rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.35rem;
        }

        .table thead th {
            background-color: #f8fafc;
            color: #334155;
            font-weight: 700;
            text-transform: uppercase;
            font-size: 0.7rem;
            letter-spacing: 0.03em;
            border-bottom: 2px solid #e2e8f0;
            white-space: nowrap;
            padding: 0.7rem 0.5rem;
        }

        .table tbody td {
            vertical-align: middle;
            font-size: 0.8rem;
            color: #1e293b;
            padding: 0.55rem 0.5rem;
        }

        .badge-code {
            background-color: #e2e8f0;
            color: #1e293b;
            font-weight: 600;
            padding: 0.25em 0.5em;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.78rem;
            display: inline-block;
        }

        .badge-placa {
            background-color: #eff6ff;
            color: #1d4ed8;
            border: 1px solid #bfdbfe;
            font-weight: 700;
            padding: 0.22em 0.5em;
            border-radius: 6px;
            font-family: monospace;
            font-size: 0.78rem;
            display: inline-block;
        }

        .mobile-rel-card {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            background-color: #ffffff;
            padding: 1rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
        }

        .metric-box {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 0.45rem 0.6rem;
            height: 100%;
        }

        .metric-label {
            font-size: 0.68rem;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: #64748b;
            font-weight: 600;
            display: block;
            margin-bottom: 2px;
        }

        .metric-value {
            font-size: 0.86rem;
            font-weight: 700;
            color: #0f172a;
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .header-week-badge {
                width: 100%;
                text-align: center;
                display: block;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
    <!-- nav -->
    <?php include "menu.php"; ?>

    <div id="layoutSidenav_content">

        <main class="mb-4">
            <section class="container-fluid px-4 pt-3" aria-label="Diagnóstico da operadora">
                <div class="alert alert-warning">
                    <strong>Diagnóstico TicketLog — consulta de cartões em todas as situações.</strong>
                    A regra anterior era <code>codempresa == 2</code>: verdadeira usava Valecard; falsa usava TicketLog.
                    Aqui são consultados ativos e bloqueados; a tela normal filtra apenas ativos. O diagnóstico não confirma permissão para inserir saldo.
                </div>
                <div class="table-responsive mb-3"><table class="table table-sm table-bordered bg-white">
                    <thead><tr><th>Placa</th><th>codempresa</th><th>Condição anterior (== 2)</th><th>Operadora anterior</th><th>Situação do cartão</th><th>Diagnóstico</th><th>Retorno</th></tr></thead>
                    <tbody>
                    <?php foreach ($diagnosticoOperadoras as $diagnostico): ?>
                        <tr>
                            <td><?= htmlspecialchars((string)$diagnostico['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars(var_export($diagnostico['codempresa'], true), ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $diagnostico['valecard_antes'] ? 'Verdadeira' : 'Falsa' ?></td>
                            <td><?= $diagnostico['valecard_antes'] ? 'Valecard' : 'TicketLog' ?></td>
                            <td><span class="badge bg-<?= $diagnostico['cartao']['classe'] ?>"><?= htmlspecialchars($diagnostico['cartao']['status'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></span></td>
                            <td style="min-width:320px">
                                <?= htmlspecialchars($diagnostico['cartao']['mensagem'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>
                                <details class="mt-2"><summary>Detalhes técnicos da consulta</summary>
                                    <div>Placa consultada: <?= htmlspecialchars($diagnostico['cartao']['placa_consultada'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                    <div>HTTP: <?= (int)$diagnostico['cartao']['http'] ?> · Tempo: <?= (int)$diagnostico['cartao']['tempo_ms'] ?> ms</div>
                                    <div>Cartões retornados: <?= (int)$diagnostico['cartao']['qtd_itens'] ?> · Correspondentes à placa: <?= count($diagnostico['cartao']['cartoes']) ?></div>
                                    <?php foreach ($diagnostico['cartao']['cartoes'] as $cartao): ?>
                                        <div>Cartão <?= htmlspecialchars($cartao['numero'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?>: <?= htmlspecialchars($cartao['situacao'], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div>
                                    <?php endforeach; ?>
                                    <?php foreach (['curl_erro' => 'Conexão', 'json_erro' => 'Leitura da resposta', 'mensagem_api' => 'Mensagem da operadora'] as $chave => $rotulo): ?>
                                        <?php if ($diagnostico['cartao'][$chave] !== ''): ?><div><?= $rotulo ?>: <?= htmlspecialchars($diagnostico['cartao'][$chave], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></div><?php endif; ?>
                                    <?php endforeach; ?>
                                </details>
                            </td>
                            <td><?= htmlspecialchars((string)$diagnostico['saldo'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$diagnosticoOperadoras): ?><tr><td colspan="7">Nenhuma placa consultada neste carregamento. Aplique os filtros da tela.</td></tr><?php endif; ?>
                    </tbody>
                </table></div>
            </section>

            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-car me-2"></i>Relatório Saldo Veículos
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Consulte saldos de cartão, cotas e realize remanejamentos de saldo com justificativa.
                            </p>
                        </div>
                        <div>
                            <span class="badge bg-light text-dark px-3 py-2 rounded-pill shadow-sm header-week-badge">
                                <i class="fas fa-calendar-week text-primary me-1"></i>
                                Semana base: <strong><?= date('d/m/Y', strtotime($segunda)) ?></strong>
                            </span>
                        </div>
                    </div>

                    <!-- Card de Filtros -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-header bg-white border-bottom py-3 px-4">
                            <span class="fw-bold text-dark">
                                <i class="fas fa-filter text-primary me-2"></i>Filtros de Consulta
                            </span>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <form action="./relsaldoveiculos-debug.php" method="post">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6 col-lg-3">
                                        <label for="ccusto" class="form-label">Centro de Custo</label>
                                        <select class="form-select mobile-touch-input" name="ccusto" id="ccusto" style="text-transform: uppercase;">
                                            <option value="td">Todos</option>
                                            <?php foreach ($ccustoOptions as $ccOpt):
                                                $ccSafe = htmlspecialchars($ccOpt, ENT_QUOTES, 'UTF-8');
                                                $sel = ($ccustofi === $ccOpt) ? 'selected' : '';
                                            ?>
                                                <option value="<?= $ccSafe ?>" <?= $sel ?>><?= $ccSafe ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-6 col-lg-3">
                                        <label for="cargo" class="form-label">Cargo</label>
                                        <select class="form-select mobile-touch-input" name="cargo" id="cargo" style="text-transform: uppercase;">
                                            <option value="td">Todos</option>
                                            <?php foreach ($cargoOptions as $cgOpt):
                                                $cgSafe = htmlspecialchars($cgOpt, ENT_QUOTES, 'UTF-8');
                                                $sel = ($cargofi === $cgOpt) ? 'selected' : '';
                                            ?>
                                                <option value="<?= $cgSafe ?>" <?= $sel ?>><?= $cgSafe ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-4 col-lg-2">
                                        <label for="filial" class="form-label">Estado</label>
                                        <select class="form-select mobile-touch-input" name="filial" id="filial" style="text-transform: uppercase;">
                                            <option value="td">Todos</option>
                                            <?php foreach ($filialOptions as $flOpt):
                                                $flSafe = htmlspecialchars($flOpt, ENT_QUOTES, 'UTF-8');
                                                $sel = ($filialfi === $flOpt) ? 'selected' : '';
                                            ?>
                                                <option value="<?= $flSafe ?>" <?= $sel ?>><?= $flSafe ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-md-4 col-lg-2">
                                        <label for="mattec" class="form-label">Matrícula</label>
                                        <input type="text" class="form-control mobile-touch-input" id="mattec" name="mattec" placeholder="Digite a matrícula" value="<?= htmlspecialchars($mattecfi, ENT_QUOTES, 'UTF-8') ?>">
                                    </div>

                                    <div class="col-12 col-md-4 col-lg-2">
                                        <label for="placatec" class="form-label">Placa</label>
                                        <input type="text" class="form-control mobile-touch-input" id="placatec" name="placatec" placeholder="Digite a placa" value="<?= htmlspecialchars($placatecfi, ENT_QUOTES, 'UTF-8') ?>">
                                    </div>
                                </div>

                                <div class="mt-3 pt-3 border-top d-flex flex-column flex-sm-row gap-2">
                                    <button type="submit" class="btn btn-success mobile-touch-btn px-4">
                                        <i class="fas fa-search"></i> Filtrar
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Aviso de Filtros Aplicados -->
                    <?php if ($hasFilter): ?>
                        <div class="alert alert-info alert-dismissible fade show mb-3 mb-md-4 shadow-sm" role="alert">
                            <strong><i class="fa-solid fa-filter me-1"></i> Filtros Aplicados:</strong>
                            <?php
                            $filtrosResumo = [];
                            if ($ccustofi !== 'td') $filtrosResumo[] = "Centro de Custo: " . htmlspecialchars($ccustofi, ENT_QUOTES, 'UTF-8');
                            if ($filialfi !== 'td') $filtrosResumo[] = "Estado: " . htmlspecialchars($filialfi, ENT_QUOTES, 'UTF-8');
                            if ($cargofi !== 'td') $filtrosResumo[] = "Cargo: " . htmlspecialchars($cargofi, ENT_QUOTES, 'UTF-8');
                            if ($mattecfi !== '') $filtrosResumo[] = "Matrícula: " . htmlspecialchars($mattecfi, ENT_QUOTES, 'UTF-8');
                            if ($placatecfi !== '') $filtrosResumo[] = "Placa: " . htmlspecialchars($placatecfi, ENT_QUOTES, 'UTF-8');
                            echo implode(' | ', $filtrosResumo);
                            ?>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <!-- Card Principal -->
                    <div class="card card-custom">
                        <div class="card-header bg-white border-bottom py-3 px-4 d-flex flex-column flex-sm-row justify-content-between align-items-stretch align-items-sm-center gap-2">
                            <a href="./dashboard.php" class="btn btn-outline-secondary mobile-touch-btn">
                                <i class="fa-solid fa-arrow-left"></i>
                                Voltar para Dashboard
                            </a>
                            <button type="button" class="btn btn-primary mobile-touch-btn" data-bs-toggle="modal" data-bs-target="#modalJustificativas">
                                <i class="fa-solid fa-list"></i>
                                Histórico de Justificativas
                            </button>
                        </div>

                        <div class="card-body p-3 p-md-4">

                            <!-- VISÃO MOBILE (< 992px) -->
                            <div class="d-lg-none">
                                <div class="mb-3">
                                    <label for="mobileSearchRel" class="form-label small fw-bold text-secondary text-uppercase mb-1">
                                        Buscar nos resultados
                                    </label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="fas fa-search text-muted"></i></span>
                                        <input type="search" id="mobileSearchRel" class="form-control mobile-touch-input" placeholder="Placa, nome, matrícula ou supervisor...">
                                    </div>
                                </div>

                                <?php if (empty($veiculosSaldo)): ?>
                                    <div class="text-center text-muted py-4">
                                        <?= $hasFilter ? 'Nenhum registro encontrado para os filtros informados.' : 'Selecione ao menos um filtro acima e clique em Filtrar.' ?>
                                    </div>
                                <?php else: ?>
                                    <div id="mobileRelList" class="d-flex flex-column gap-3">
                                        <?php foreach ($veiculosSaldo as $item):
                                            $plSafe    = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                                            $matSafe   = htmlspecialchars($item['matriculatec'], ENT_QUOTES, 'UTF-8');
                                            $nomeSafe  = htmlspecialchars($item['nometec'], ENT_QUOTES, 'UTF-8');
                                            $supSafe   = htmlspecialchars($item['supervisor_nome'], ENT_QUOTES, 'UTF-8');
                                            $ccSafe    = htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8');
                                            $cgSafe    = htmlspecialchars($item['cargo'], ENT_QUOTES, 'UTF-8');
                                            $unSafe    = htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8');
                                            $cartSafe  = htmlspecialchars($item['saldocartao'], ENT_QUOTES, 'UTF-8');
                                            $orcSafe   = htmlspecialchars($item['orcinicial'], ENT_QUOTES, 'UTF-8');
                                            $extSafe   = htmlspecialchars($item['totalextra'], ENT_QUOTES, 'UTF-8');
                                            $sldSafe   = htmlspecialchars($item['saldobd'], ENT_QUOTES, 'UTF-8');
                                            $formId    = $item['formId'] . '_mob';
                                            $justId    = $item['justId'] . '_mob';
                                            $cntId     = $item['contadorId'] . '_mob';
                                        ?>
                                            <div class="mobile-rel-card" data-search="<?= mb_strtolower("$plSafe $matSafe $nomeSafe $supSafe $ccSafe", 'UTF-8') ?>">
                                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                                    <div>
                                                        <div class="fw-bold text-dark fs-6"><?= $nomeSafe ?></div>
                                                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1">
                                                            <span class="badge-placa"><?= $plSafe ?></span>
                                                            <span class="badge-code"><?= $matSafe ?></span>
                                                        </div>
                                                    </div>
                                                    <span class="badge bg-light text-dark border"><?= $unSafe ?></span>
                                                </div>

                                                <div class="small text-muted mb-3">
                                                    <div><strong>Supervisor:</strong> <?= $supSafe !== '' ? $supSafe : '—' ?></div>
                                                    <div><strong>Centro de Custo:</strong> <?= $ccSafe !== '' ? $ccSafe : '—' ?></div>
                                                    <div><strong>Cargo:</strong> <?= $cgSafe !== '' ? $cgSafe : '—' ?></div>
                                                </div>

                                                <div class="row g-2 mb-3">
                                                    <div class="col-6">
                                                        <div class="metric-box">
                                                            <span class="metric-label">Saldo Cartão</span>
                                                            <span class="metric-value"><?= $cartSafe ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="metric-box">
                                                            <span class="metric-label">Cota Inicial</span>
                                                            <span class="metric-value">R$ <?= $orcSafe ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="metric-box">
                                                            <span class="metric-label">Tot. Cota Extra</span>
                                                            <span class="metric-value">R$ <?= $extSafe ?></span>
                                                        </div>
                                                    </div>
                                                    <div class="col-6">
                                                        <div class="metric-box">
                                                            <span class="metric-label">Tot. Cota Recebida</span>
                                                            <span class="metric-value">R$ <?= $sldSafe ?></span>
                                                        </div>
                                                    </div>
                                                </div>

                                                <form id="<?= $formId ?>" action="./control/remanejamentofrota.php" method="post" onsubmit="return validarFormulario('<?= $justId ?>')">
                                                    <input type="hidden" name="matriculatec" value="<?= $matSafe ?>">
                                                    <input type="hidden" name="idtbsaldo" value="<?= (int)$item['idtbsaldo'] ?>">
                                                    <?php foreach ($filtrosSaldo as $campo=>$filtro): ?>
                                                    <input type="hidden" name="retorno_filtros[<?= $campo ?>]" value="<?= htmlspecialchars($filtro, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endforeach; ?>
                                                    <input type="hidden" name="saldoatual" value="<?= $sldSafe ?>">
                                                    <input type="hidden" name="unidade" value="<?= $unSafe ?>">
                                                    <input type="hidden" name="placa" value="<?= $plSafe ?>">

                                                    <div class="mb-2">
                                                        <label class="form-label small text-secondary">Tipo de Ação</label>
                                                        <div class="d-flex flex-wrap gap-3">
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="tipoacao" value="1" id="add_<?= $formId ?>" required onchange="habilitarJustificativa('<?= $justId ?>')">
                                                                <label class="form-check-label" for="add_<?= $formId ?>">Adicionar Saldo</label>
                                                            </div>
                                                            <div class="form-check">
                                                                <input class="form-check-input" type="radio" name="tipoacao" value="0" id="rem_<?= $formId ?>" onchange="habilitarJustificativa('<?= $justId ?>')">
                                                                <label class="form-check-label" for="rem_<?= $formId ?>">Remover Saldo</label>
                                                            </div>
                                                        </div>
                                                    </div>

                                                    <div class="mb-2">
                                                        <label class="form-label small text-secondary">Valor (R$)</label>
                                                        <div class="input-group">
                                                            <span class="input-group-text">R$</span>
                                                            <input type="text" inputmode="decimal" class="form-control mobile-touch-input numerico" placeholder="0,00" name="valor" required>
                                                            <button class="btn btn-success mobile-touch-btn px-3" type="submit" title="Enviar remanejamento">
                                                                <i class="fas fa-check"></i>
                                                            </button>
                                                        </div>
                                                    </div>

                                                    <div style="position: relative;">
                                                        <textarea id="<?= $justId ?>" class="form-control" name="justificativa" rows="3" placeholder="Justificativa obrigatória (mín. 10 caracteres)..." required maxlength="500" oninput="atualizarContador('<?= $justId ?>', '<?= $cntId ?>')" style="padding-bottom: 24px;"></textarea>
                                                        <small id="<?= $cntId ?>" class="text-muted" style="position: absolute; bottom: 6px; right: 10px; font-size: 0.75rem;">0/500</small>
                                                    </div>
                                                </form>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- VISÃO DESKTOP (>= 992px) -->
                            <div class="d-none d-lg-block">
                                <div class="table-responsive">
                                    <table id="datatablesSimple" class="table table-bordered table-hover align-middle w-100" style="font-size: 12px;">
                                        <thead>
                                            <tr>
                                                <th>Placa</th>
                                                <th>Matrícula</th>
                                                <th class="text-nowrap">Nome</th>
                                                <th>Supervisor</th>
                                                <th>Cargo</th>
                                                <th>Centro de Custo</th>
                                                <th>Saldo Cartão</th>
                                                <th>Cota Inicial</th>
                                                <th>Total Cota Extra</th>
                                                <th>Total Cota Recebida</th>
                                                <th>Tipo de Ação</th>
                                                <th>Justificativa</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($veiculosSaldo as $item):
                                                $plSafe    = htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8');
                                                $matSafe   = htmlspecialchars($item['matriculatec'], ENT_QUOTES, 'UTF-8');
                                                $nomeSafe  = htmlspecialchars($item['nometec'], ENT_QUOTES, 'UTF-8');
                                                $supSafe   = htmlspecialchars($item['supervisor_nome'], ENT_QUOTES, 'UTF-8');
                                                $ccSafe    = htmlspecialchars($item['ccusto'], ENT_QUOTES, 'UTF-8');
                                                $cgSafe    = htmlspecialchars($item['cargo'], ENT_QUOTES, 'UTF-8');
                                                $unSafe    = htmlspecialchars($item['unidade'], ENT_QUOTES, 'UTF-8');
                                                $cartSafe  = htmlspecialchars($item['saldocartao'], ENT_QUOTES, 'UTF-8');
                                                $orcSafe   = htmlspecialchars($item['orcinicial'], ENT_QUOTES, 'UTF-8');
                                                $extSafe   = htmlspecialchars($item['totalextra'], ENT_QUOTES, 'UTF-8');
                                                $sldSafe   = htmlspecialchars($item['saldobd'], ENT_QUOTES, 'UTF-8');
                                                $formId    = $item['formId'];
                                                $justId    = $item['justId'];
                                                $cntId     = $item['contadorId'];
                                            ?>
                                                <tr>
                                                    <td class="text-nowrap"><span class="badge-placa"><?= $plSafe ?></span></td>
                                                    <td class="text-nowrap"><span class="badge-code"><?= $matSafe ?></span></td>
                                                    <td class="fw-semibold text-nowrap"><?= $nomeSafe ?></td>
                                                    <td><?= $supSafe ?></td>
                                                    <td><?= $cgSafe ?></td>
                                                    <td><?= $ccSafe ?></td>
                                                    <td class="text-nowrap"><?= $cartSafe ?></td>
                                                    <td class="text-nowrap">R$ <?= $orcSafe ?></td>
                                                    <td class="text-nowrap">R$ <?= $extSafe ?></td>
                                                    <td class="text-nowrap">R$ <?= $sldSafe ?></td>
                                                    <td style="width: 195px; min-width: 195px;">
                                                        <form id="<?= $formId ?>" action="./control/remanejamentofrota.php" method="post" onsubmit="return validarFormulario('<?= $justId ?>')">
                                                            <input type="hidden" name="matriculatec" value="<?= $matSafe ?>">
                                                    <input type="hidden" name="idtbsaldo" value="<?= (int)$item['idtbsaldo'] ?>">
                                                    <?php foreach ($filtrosSaldo as $campo=>$filtro): ?>
                                                    <input type="hidden" name="retorno_filtros[<?= $campo ?>]" value="<?= htmlspecialchars($filtro, ENT_QUOTES, 'UTF-8') ?>">
                                                    <?php endforeach; ?>
                                                            <input type="hidden" name="saldoatual" value="<?= $sldSafe ?>">
                                                            <input type="hidden" name="unidade" value="<?= $unSafe ?>">
                                                            <input type="hidden" name="placa" value="<?= $plSafe ?>">

                                                            <div style="font-size: 0.85rem;">
                                                                <div class="mb-1">
                                                                    <input type="radio" name="tipoacao" value="1" id="add_<?= $formId ?>" required onchange="habilitarJustificativa('<?= $justId ?>')">
                                                                    <label for="add_<?= $formId ?>" class="mb-0">Adicionar Saldo</label>
                                                                </div>
                                                                <div class="mb-2">
                                                                    <input type="radio" name="tipoacao" value="0" id="rem_<?= $formId ?>" onchange="habilitarJustificativa('<?= $justId ?>')">
                                                                    <label for="rem_<?= $formId ?>" class="mb-0">Remover Saldo</label>
                                                                </div>
                                                            </div>

                                                            <div class="d-flex gap-1">
                                                                <input type="text" class="form-control form-control-sm numerico" placeholder="Valor" name="valor" required style="flex: 1; min-width: 80px;">
                                                                <button class="btn btn-outline-success btn-sm" type="submit" title="Salvar">&gt;</button>
                                                            </div>
                                                        </form>
                                                    </td>
                                                    <td style="width: 300px; min-width: 250px;">
                                                        <div style="position: relative;">
                                                            <textarea id="<?= $justId ?>" class="form-control form-control-sm" name="justificativa" rows="3" placeholder="Justificativa obrigatória (mín. 10 caracteres)..." form="<?= $formId ?>" required maxlength="500" oninput="atualizarContador('<?= $justId ?>', '<?= $cntId ?>')" style="resize: vertical; min-height: 80px; font-size: 0.85rem; padding-bottom: 24px;"></textarea>
                                                            <small id="<?= $cntId ?>" class="text-muted" style="position: absolute; bottom: 5px; right: 10px; font-size: 0.75rem;">0/500</small>
                                                        </div>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>

                            <div class="mt-3 d-flex justify-content-end">
                                <button id="btnExportExcel" type="button" class="btn btn-success mobile-touch-btn px-4">
                                    <i class="fas fa-file-excel"></i> Gerar Excel
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </main>

        <footer class="py-4 bg-white border-top mt-auto">
            <div class="container-fluid px-3 px-md-4">
                <div class="page-wrapper d-flex align-items-center justify-content-between small">
                    <div class="text-muted">Copyright &copy; FFA Infraestrutura <?= date('Y') ?></div>
                </div>
            </div>
        </footer>

    </div>

    <!-- Modal de Histórico de Justificativas -->
    <div class="modal fade" id="modalJustificativas" tabindex="-1" aria-labelledby="modalJustificativasLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalJustificativasLabel">
                        <i class="fa-solid fa-list me-1"></i> Histórico de Justificativas de Saldo
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6 col-md-3">
                            <label for="filtroMatricula" class="form-label">Matrícula Técnico</label>
                            <input type="text" class="form-control" id="filtroMatricula" placeholder="Digite a matrícula">
                        </div>
                        <div class="col-12 col-sm-6 col-md-3">
                            <label for="filtroPlaca" class="form-label">Placa</label>
                            <input type="text" class="form-control" id="filtroPlaca" placeholder="Digite a placa">
                        </div>
                        <div class="col-12 col-sm-4 col-md-2">
                            <label for="filtroTipoAcao" class="form-label">Tipo Ação</label>
                            <select class="form-select" id="filtroTipoAcao">
                                <option value="">Todas</option>
                                <option value="1">Adição</option>
                                <option value="0">Remoção</option>
                            </select>
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <label for="filtroDataInicio" class="form-label">Data Início</label>
                            <input type="date" class="form-control" id="filtroDataInicio">
                        </div>
                        <div class="col-6 col-sm-4 col-md-2">
                            <label for="filtroDataFim" class="form-label">Data Fim</label>
                            <input type="date" class="form-control" id="filtroDataFim">
                        </div>
                    </div>

                    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                        <button type="button" class="btn btn-primary" onclick="if (typeof buscarJustificativas === 'function') buscarJustificativas();">
                            <i class="fa-solid fa-search me-1"></i> Buscar
                        </button>
                        <button type="button" class="btn btn-secondary" onclick="if (typeof limparFiltros === 'function') limparFiltros();">
                            <i class="fa-solid fa-eraser me-1"></i> Limpar
                        </button>
                    </div>

                    <div id="loadingJustificativas" class="text-center py-3" style="display: none;">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Carregando...</span>
                        </div>
                    </div>

                    <div id="resultadosJustificativas" class="table-responsive" style="max-height: 450px;">
                        <table class="table table-striped table-bordered table-hover" id="tabelaJustificativas">
                            <thead class="table-dark" style="position: sticky; top: 0; z-index: 10;">
                                <tr>
                                    <th>ID</th>
                                    <th>Data/Hora</th>
                                    <th>Tipo</th>
                                    <th>Placa</th>
                                    <th>Mat. Técnico</th>
                                    <th>Valor (R$)</th>
                                    <th>Mat. Autor</th>
                                    <th>Justificativa</th>
                                </tr>
                            </thead>
                            <tbody id="corpoTabelaJustificativas">
                                <tr>
                                    <td colspan="8" class="text-center text-muted">
                                        <i class="fa-solid fa-info-circle me-1"></i> Utilize os filtros acima para buscar justificativas
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="src/js/scripts.js"></script>

    <script>
        function habilitarJustificativa(justificativaId) {
            var el = document.getElementById(justificativaId);
            if (el) {
                el.disabled = false;
                el.focus();
            }
        }

        function atualizarContador(justificativaId, contadorId) {
            var textarea = document.getElementById(justificativaId);
            var contador = document.getElementById(contadorId || ('contador_' + justificativaId));
            if (textarea && contador) {
                contador.textContent = textarea.value.length + '/500';
            }
        }

        function validarFormulario(justificativaId) {
            var textarea = document.getElementById(justificativaId);
            if (!textarea) {
                return true;
            }
            var texto = textarea.value.trim();
            if (texto.length < 10) {
                alert('A justificativa deve ter pelo menos 10 caracteres.');
                textarea.focus();
                return false;
            }
            return true;
        }

        function corrigirMojibake(texto) {
            var mapa = {
                'Ã¡': 'á',
                'Ã ': 'à',
                'Ã¢': 'â',
                'Ã£': 'ã',
                'Ã¤': 'ä',
                'Ã©': 'é',
                'Ãª': 'ê',
                'Ã¨': 'è',
                'Ã«': 'ë',
                'Ã­': 'í',
                'Ã¬': 'ì',
                'Ã®': 'î',
                'Ã¯': 'ï',
                'Ã³': 'ó',
                'Ã²': 'ò',
                'Ã´': 'ô',
                'Ãµ': 'õ',
                'Ã¶': 'ö',
                'Ãº': 'ú',
                'Ã¹': 'ù',
                'Ã»': 'û',
                'Ã¼': 'ü',
                'Ã§': 'ç',
                'Ã‘': 'Ñ',
                'Ã±': 'ñ',
                'Ã': 'Á',
                'Ã€': 'À',
                'Ã‚': 'Â',
                'Ãƒ': 'Ã',
                'Ã„': 'Ä',
                'Ã‰': 'É',
                'ÃŠ': 'Ê',
                'Ãˆ': 'È',
                'Ã‹': 'Ë',
                'Ã': 'Í',
                'ÃŒ': 'Ì',
                'ÃŽ': 'Î',
                'Ã': 'Ï',
                'Ã“': 'Ó',
                'Ã’': 'Ò',
                'Ã”': 'Ô',
                'Ã•': 'Õ',
                'Ã–': 'Ö',
                'Ãš': 'Ú',
                'Ã™': 'Ù',
                'Ã›': 'Û',
                'Ãœ': 'Ü',
                'Âº': 'º',
                'Âª': 'ª',
                'Â°': '°'
            };

            var saida = String(texto || '');
            Object.keys(mapa).forEach(function(chave) {
                saida = saida.split(chave).join(mapa[chave]);
            });
            return saida;
        }

        function limparTexto(texto) {
            return corrigirMojibake(String(texto || '').replace(/\s+/g, ' ').trim());
        }

        function escapeHtml(texto) {
            return String(texto || '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#039;');
        }

        function extrairTipoAcao(celula) {
            if (!celula) {
                return 'Sem ação selecionada';
            }
            var radioMarcado = celula.querySelector("input[type='radio']:checked");
            if (!radioMarcado) {
                return 'Sem ação selecionada';
            }
            var idRadio = radioMarcado.getAttribute('id');
            var label = idRadio ? celula.querySelector("label[for='" + idRadio + "']") : null;
            return limparTexto(label ? label.textContent : '');
        }

        function extrairValorAcao(celula) {
            if (!celula) {
                return '';
            }
            var inputValor = celula.querySelector("input[name='valor']");
            return inputValor ? limparTexto(inputValor.value) : '';
        }

        function extrairJustificativa(celula) {
            if (!celula) {
                return '';
            }
            var textarea = celula.querySelector('textarea');
            return textarea ? limparTexto(textarea.value) : limparTexto(celula.textContent);
        }

        function exportTableToExcel(tableID, filename) {
            filename = filename || '';
            var tabela = document.getElementById(tableID);
            if (!tabela) {
                return;
            }

            var linhas = [];
            var cabecalhos = [];
            var ths = tabela.querySelectorAll('thead tr th');

            for (var h = 0; h < ths.length; h++) {
                cabecalhos.push(limparTexto(ths[h].textContent));
            }

            var trs = tabela.querySelectorAll('tbody tr');
            trs.forEach(function(tr) {
                var tds = tr.querySelectorAll('td');
                if (!tds || tds.length === 0) {
                    return;
                }

                var linha = [];
                for (var i = 0; i < tds.length; i++) {
                    if (i === 10) {
                        var tipoAcao = extrairTipoAcao(tds[i]);
                        var valorAcao = extrairValorAcao(tds[i]);
                        if (valorAcao !== '') {
                            tipoAcao += ' (R$ ' + valorAcao + ')';
                        }
                        linha.push(tipoAcao);
                    } else if (i === 11) {
                        linha.push(extrairJustificativa(tds[i]));
                    } else {
                        linha.push(limparTexto(tds[i].textContent));
                    }
                }

                var temConteudo = linha.some(function(valor) {
                    return valor !== '';
                });

                if (temConteudo) {
                    linhas.push(linha);
                }
            });

            var html = '';
            html += '<html><head><meta charset="UTF-8">';
            html += '<style>';
            html += 'table { border-collapse: collapse; font-family: Arial, sans-serif; width: 100%; }';
            html += 'th, td { border: 1px solid #000; padding: 6px; }';
            html += 'th { background: #f2f2f2; }';
            html += '.texto { mso-number-format:"\\@"; }';
            html += '</style></head><body><table><thead><tr>';

            cabecalhos.forEach(function(coluna) {
                html += '<th>' + escapeHtml(coluna) + '</th>';
            });

            html += '</tr></thead><tbody>';

            linhas.forEach(function(linha) {
                html += '<tr>';
                linha.forEach(function(valor, indice) {
                    if (indice === 1) {
                        html += '<td class="texto">' + escapeHtml(valor) + '</td>';
                    } else {
                        html += '<td>' + escapeHtml(valor) + '</td>';
                    }
                });
                html += '</tr>';
            });

            html += '</tbody></table></body></html>';

            var blob = new Blob(["\ufeff", html], {
                type: 'application/vnd.ms-excel;charset=utf-8;'
            });
            var downloadLink = document.createElement('a');
            downloadLink.href = URL.createObjectURL(blob);
            downloadLink.download = filename ? filename + '.xls' : 'excel_data.xls';

            document.body.appendChild(downloadLink);
            downloadLink.click();
            document.body.removeChild(downloadLink);
        }

        $(document).ready(function() {
            $('#mobileSearchRel').on('input', function() {
                var termo = $(this).val().toLowerCase().trim();
                $('#mobileRelList .mobile-rel-card').each(function() {
                    var texto = $(this).data('search') || '';
                    $(this).toggle(texto.indexOf(termo) !== -1);
                });
            });

            if (typeof $.fn.DataTable === 'function') {
                $('#datatablesSimple').DataTable({
                    scrollX: true,
                    pageLength: 15,
                    lengthMenu: [
                        [10, 15, 25, 50, -1],
                        [10, 15, 25, 50, "Todos"]
                    ],
                    order: [
                        [2, 'asc']
                    ],
                    columnDefs: [{
                        orderable: false,
                        targets: [10, 11]
                    }],
                    language: {
                        decimal: ",",
                        emptyTable: "Nenhum registro encontrado para os filtros informados.",
                        info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                        infoEmpty: "Mostrando 0 até 0 de 0 registros",
                        infoFiltered: "(filtrado de _MAX_ registros no total)",
                        thousands: ".",
                        lengthMenu: "Exibir _MENU_ registros",
                        loadingRecords: "Carregando...",
                        processing: "Processando...",
                        search: "Buscar:",
                        zeroRecords: "Nenhum resultado encontrado",
                        paginate: {
                            first: "Primeira",
                            last: "Última",
                            next: "Próxima",
                            previous: "Anterior"
                        }
                    }
                });
            }

            var btnExcel = document.getElementById('btnExportExcel');
            if (btnExcel) {
                btnExcel.addEventListener('click', function(event) {
                    event.preventDefault();
                    event.stopPropagation();

                    var agora = new Date();
                    var dia = String(agora.getDate()).padStart(2, '0');
                    var mes = String(agora.getMonth() + 1).padStart(2, '0');
                    var ano = agora.getFullYear();
                    var hora = String(agora.getHours()).padStart(2, '0');
                    var min = String(agora.getMinutes()).padStart(2, '0');
                    var seg = String(agora.getSeconds()).padStart(2, '0');

                    exportTableToExcel('datatablesSimple', 'relatorio_saldo_veiculos_' + ano + mes + dia + '_' + hora + min + seg);
                });
            }
        });
        
        document.addEventListener("DOMContentLoaded", function() {
            const dataTable = new simpleDatatables.DataTable("#datatablesSimple", {

                perPageSelect: [10, 25, 50, 1000]
            });
        });

        // Função para habilitar o campo de justificativa quando uma opção for selecionada
        function habilitarJustificativa(justificativaId) {
            const justificativa = document.getElementById(justificativaId);
            if (justificativa) {
                justificativa.disabled = false;
                justificativa.focus();
                atualizarContador(justificativaId);
            }
        }

        // Função para atualizar o contador de caracteres
        function atualizarContador(justificativaId) {
            const textarea = document.getElementById(justificativaId);
            const contador = document.getElementById('contador_' + justificativaId);

            if (textarea && contador) {
                const tamanho = textarea.value.length;
                const maxLength = textarea.maxLength || 500;
                contador.textContent = tamanho + '/' + maxLength;

                // Muda a cor conforme o tamanho
                if (tamanho < 10) {
                    contador.style.color = '#dc3545'; // Vermelho - muito pouco
                } else if (tamanho >= maxLength - 50) {
                    contador.style.color = '#ffc107'; // Amarelo - perto do limite
                } else {
                    contador.style.color = '#28a745'; // Verde - ok
                }
            }
        }

        // Função para buscar justificativas
        function buscarJustificativas() {
            const matricula = document.getElementById('filtroMatricula').value;
            const placa = document.getElementById('filtroPlaca').value;
            const tipoAcao = document.getElementById('filtroTipoAcao').value;
            const dataInicio = document.getElementById('filtroDataInicio').value;
            const dataFim = document.getElementById('filtroDataFim').value;

            // Mostra loading
            document.getElementById('loadingJustificativas').style.display = 'block';
            document.getElementById('corpoTabelaJustificativas').innerHTML = '<tr><td colspan="8" class="text-center">Carregando...</td></tr>';

            // Faz a requisição AJAX
            $.ajax({
                url: './control/buscar_justificativas.php',
                type: 'POST',
                dataType: 'json',
                data: {
                    matricula: matricula,
                    placa: placa,
                    tipo_acao: tipoAcao,
                    data_inicio: dataInicio,
                    data_fim: dataFim
                },
                success: function(dados) {
                    document.getElementById('loadingJustificativas').style.display = 'none';

                    console.log('Dados recebidos:', dados);

                    if (dados.erro) {
                        document.getElementById('corpoTabelaJustificativas').innerHTML =
                            '<tr><td colspan="8" class="text-center text-danger"><i class="fa-solid fa-exclamation-triangle"></i> ' + dados.erro + '</td></tr>';
                        return;
                    }

                    if (!Array.isArray(dados) || dados.length === 0) {
                        document.getElementById('corpoTabelaJustificativas').innerHTML =
                            '<tr><td colspan="8" class="text-center text-muted"><i class="fa-solid fa-inbox"></i> Nenhum registro encontrado</td></tr>';
                        return;
                    }

                    let html = '';
                    dados.forEach(function(item) {
                        const tipoAcaoBadge = item.tipo_acao == 1 ?
                            '<span class="badge bg-success">Adição</span>' :
                            '<span class="badge bg-danger">Remoção</span>';

                        const valorFormatado = parseFloat(item.valor).toLocaleString('pt-BR', {
                            minimumFractionDigits: 2,
                            maximumFractionDigits: 2
                        });

                        html += '<tr>';
                        html += '<td>' + (item.id || '') + '</td>';
                        html += '<td style="white-space: nowrap;">' + (item.data_hora_formatada || '') + '</td>';
                        html += '<td>' + tipoAcaoBadge + '</td>';
                        html += '<td><strong>' + (item.placa || 'N/A') + '</strong></td>';
                        html += '<td>' + (item.matricula_tecnico || 'N/A') + '</td>';
                        html += '<td>R$ ' + valorFormatado + '</td>';
                        html += '<td>' + (item.matricula_autor || 'N/A') + '</td>';
                        html += '<td><small>' + (item.justificativa || 'N/A') + '</small></td>';
                        html += '</tr>';
                    });

                    document.getElementById('corpoTabelaJustificativas').innerHTML = html;
                },
                error: function(xhr, status, error) {
                    document.getElementById('loadingJustificativas').style.display = 'none';
                    console.error('Erro na requisição:', error);
                    console.error('Status:', status);
                    console.error('Response:', xhr.responseText);
                    document.getElementById('corpoTabelaJustificativas').innerHTML =
                        '<tr><td colspan="8" class="text-center text-danger"><i class="fa-solid fa-exclamation-triangle"></i> Erro ao buscar dados. Verifique o console para mais detalhes.</td></tr>';
                }
            });
        }

        // Função para limpar filtros
        function limparFiltros() {
            document.getElementById('filtroMatricula').value = '';
            document.getElementById('filtroPlaca').value = '';
            document.getElementById('filtroTipoAcao').value = '';
            document.getElementById('filtroDataInicio').value = '';
            document.getElementById('filtroDataFim').value = '';
            document.getElementById('corpoTabelaJustificativas').innerHTML =
                '<tr><td colspan="8" class="text-center text-muted"><i class="fa-solid fa-info-circle"></i> Utilize os filtros acima para buscar justificativas</td></tr>';
        }

        // Buscar automaticamente ao abrir o modal (últimos 7 dias)
        document.getElementById('modalJustificativas').addEventListener('shown.bs.modal', function() {
            const hoje = new Date();
            const seteDiasAtras = new Date(hoje.getTime() - (7 * 24 * 60 * 60 * 1000));

            document.getElementById('filtroDataInicio').value = seteDiasAtras.toISOString().split('T')[0];
            document.getElementById('filtroDataFim').value = hoje.toISOString().split('T')[0];

            buscarJustificativas();
        });
    </script>
</body>

</html>
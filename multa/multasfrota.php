<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

function normalizarTextoMultasAutoFrota($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = (string)$valor;
    if ($texto === '') {
        return '';
    }

    // Se a string não é UTF-8 válido, converte de Windows-1252/ISO-8859-1 para UTF-8
    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'Windows-1252,ISO-8859-1');
        }
    }

    // Corrige casos clássicos de dupla codificação UTF-8 -> Latin1 -> UTF-8 (ex: "InstalaÃ§Ã£o" ou "EfiÃªncia")
    if (function_exists('mb_convert_encoding') && preg_match('/[\xC2\xC3][\x80-\xBF]/', $texto)) {
        $candidato = @mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8');
        if (is_string($candidato) && $candidato !== '' && mb_detect_encoding($candidato, 'UTF-8', true)) {
            $texto = $candidato;
        }
    }

    return $texto;
}

function escapeSqlAutoFrota($connRecurso, $valor)
{
    $str = (string)$valor;
    if (function_exists('app_escape_string')) {
        $params = (new ReflectionFunction('app_escape_string'))->getNumberOfParameters();
        if ($params >= 2 && $connRecurso !== null) {
            return app_escape_string($connRecurso, $str);
        }
        return app_escape_string($str);
    }
    return addslashes($str);
}

function executarQueryAutoFrota($connRecurso, $sql)
{
    $params = (new ReflectionFunction('app_query'))->getNumberOfParameters();
    if ($params >= 2 && $connRecurso !== null) {
        return app_query($connRecurso, $sql);
    }
    return app_query($sql);
}

function buscarLinhaAutoFrota($resultado, $modo = null)
{
    if (!$resultado) {
        return null;
    }
    $params = (new ReflectionFunction('app_fetch_array'))->getNumberOfParameters();
    if ($params >= 2 && $modo !== null) {
        return app_fetch_array($resultado, $modo);
    }
    return app_fetch_array($resultado);
}

function buscarTodasLinhasAutoFrota($connRecurso, string $sql, array $params = []): array
{
    if ($connRecurso instanceof PDO) {
        $stmt = $connRecurso->prepare($sql);
        if (!$stmt) {
            return [];
        }
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        return is_array($rows) ? $rows : [];
    }

    $sqlFinal = $sql;
    foreach ($params as $key => $val) {
        $escVal = escapeSqlAutoFrota($connRecurso, (string)$val);
        $sqlFinal = str_replace($key, "'{$escVal}'", $sqlFinal);
    }

    $res = executarQueryAutoFrota($connRecurso, $sqlFinal);
    $linhas = [];
    if ($res) {
        while ($row = buscarLinhaAutoFrota($res, defined('PDO::FETCH_ASSOC') ? PDO::FETCH_ASSOC : null)) {
            if (is_array($row)) {
                $linhas[] = $row;
            }
        }
    }
    return $linhas;
}

function esc(?string $valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}

function formatarData(?string $valor, string $formato = 'd/m/Y'): string
{
    if (empty($valor) || $valor === '0000-00-00' || $valor === '0000-00-00 00:00:00') {
        return '';
    }
    $data = date_create($valor);
    return $data ? date_format($data, $formato) : (string)$valor;
}

function buscarNomeFuncionario($conn, string $matricula): string
{
    if (!$conn || $matricula === '') {
        return '';
    }
    $rows = buscarTodasLinhasAutoFrota(
        $conn,
        'SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1',
        [':matricula' => $matricula]
    );
    return trim(normalizarTextoMultasAutoFrota($rows[0]['nome'] ?? ''));
}

function buscarDadosVeiculo($conn, string $placa): array
{
    if (!$conn || $placa === '') {
        return ['unidade' => '', 'aplicacao' => ''];
    }
    $rows = buscarTodasLinhasAutoFrota(
        $conn,
        "SELECT v.unidade, ap.aplicacao
         FROM bdfrota.tbveiculo v
         LEFT JOIN bdfrota.tbaplicacaoveic ap ON ap.idtbaplicacaoveic = v.aplicacao
         WHERE v.placa = :placa
         LIMIT 1",
        [':placa' => $placa]
    );
    return [
        'unidade'   => trim(normalizarTextoMultasAutoFrota($rows[0]['unidade'] ?? '')),
        'aplicacao' => trim(normalizarTextoMultasAutoFrota($rows[0]['aplicacao'] ?? '')),
    ];
}

function buscarLocadora($conn, string $placa): string
{
    if (!$conn || trim($placa) === '') {
        return '';
    }
    $rows = buscarTodasLinhasAutoFrota(
        $conn,
        "SELECT f.fantasia
         FROM bdfrota.tbveiculo v
         LEFT JOIN bdfrota.tbfornecedor f ON f.idtbfornecedor = v.idlocador
         WHERE v.placa = :placa
         LIMIT 1",
        [':placa' => trim($placa)]
    );
    return trim(normalizarTextoMultasAutoFrota($rows[0]['fantasia'] ?? ''));
}

function calcularSituacaoCondutor(string $tramite, string $dataLimiteCondutor, DateTimeImmutable $hoje): string
{
    if ($tramite === 'Finalizado Frota') {
        return 'CONDUTOR INDICADO';
    }
    if (
        $dataLimiteCondutor === '' ||
        $dataLimiteCondutor === '0000-00-00' ||
        $dataLimiteCondutor === '0000-00-00 00:00:00'
    ) {
        return 'Prazo indeterminado.';
    }
    $dataLimite = date_create($dataLimiteCondutor);
    if (!$dataLimite) {
        return 'Prazo indeterminado.';
    }
    $dtLimImm = DateTimeImmutable::createFromMutable($dataLimite);
    if ($hoje > $dtLimImm) {
        return 'Prazo vencido.';
    }
    $intervalo = $hoje->diff($dtLimImm);
    return 'Prazo em aberto: ' . $intervalo->format('%a dia(s).');
}

$hoje = new DateTimeImmutable('now');
$etapaf = trim(normalizarTextoMultasAutoFrota((string)($_POST['etapaf'] ?? $_GET['etapaf'] ?? 'TODAS')));
$dataInicial = trim((string)($_POST['data_inicial'] ?? $_GET['data_inicial'] ?? ''));
$dataFinal = trim((string)($_POST['data_final'] ?? $_GET['data_final'] ?? ''));
$colaboradorf = trim(normalizarTextoMultasAutoFrota((string)($_POST['colaboradorf'] ?? $_GET['colaboradorf'] ?? '')));

$perfil = $_SESSION['perfil'] ?? null;
$nomeUsuario = normalizarTextoMultasAutoFrota($_SESSION['nome'] ?? '');
$usuario = normalizarTextoMultasAutoFrota($_SESSION['usuario'] ?? '');
$matricula = trim((string)($_SESSION['matricula'] ?? ''));
$tipo = trim((string)($_SESSION['tipo'] ?? ''));

if ($dataInicial === '' || $dataFinal === '') {
    $dataInicial = $hoje->modify('monday this week')->format('Y-m-d');
    $dataFinal = $hoje->modify('sunday this week')->format('Y-m-d');
}

$tramiteEtapa = [
    'Inserir infrator'   => 'editar_infrator.php',
    'Finalizado Frota'   => 'finalizado_frota.php',
    'Imprimir Recibo DP' => 'imprimir_recibo.php',
    'Finalizado DP'      => 'finalizado_frota.php',
];

include_once __DIR__ . '/../conecta.php';
if (file_exists(__DIR__ . '/../func/log.php')) {
    include_once __DIR__ . '/../func/log.php';
}
header("Content-type: text/html; charset=utf-8");

$dbConn = $conn ?? ($conexao ?? ($con ?? null));
if ($dbConn instanceof PDO) {
    $dbConn->exec("SET NAMES utf8mb4");
}

$opcoesEtapa = [];
$linhasMultas = [];
$opcoesColaboradores = [];

if ($dbConn !== null) {
    $opcoesColaboradores = buscarTodasLinhasAutoFrota(
        $dbConn,
        "SELECT DISTINCT matricula, nome FROM bdcorp.tbfuncionario
         WHERE TRIM(matricula) <> '' AND TRIM(nome) <> '' ORDER BY nome, matricula"
    );
    $rowsEtapas = buscarTodasLinhasAutoFrota(
        $dbConn,
        "SELECT DISTINCT etapa FROM bdfrota.tbaetapamulta WHERE etapa <> '' ORDER BY etapa"
    );
    foreach ($rowsEtapas as $rowEtapa) {
        $etVal = trim(normalizarTextoMultasAutoFrota($rowEtapa['etapa'] ?? ''));
        if ($etVal !== '') {
            $opcoesEtapa[] = $etVal;
        }
    }

    if ($dataInicial !== '' && $dataFinal !== '') {
        $sql = "
            SELECT
                m.placa,
                m.autoinfracao,
                m.codigom,
                m.descricaoinfra,
                m.etapa,
                m.orgao,
                m.datalimitecond,
                m.valtotal,
                m.valor AS valor_infracao,
                m.valdesconto,
                m.taxaadm,
                m.datalimiteloc,
                m.endereco,
                m.municipio,
                m.ufinfra,
                m.datahoracadastro,
                m.pontos,
                t.cpf,
                t.descontocol,
                (SELECT l.data_e_hora FROM bdfrota.tblog l
                 WHERE l.placa = m.placa AND l.tipo = 'multa'
                   AND l.acao LIKE CONCAT('%', m.autoinfracao, '-Imprimir Recibo DP%')
                 ORDER BY l.data_e_hora DESC LIMIT 1) AS data_envio,
                t.nome,
                t.matricula,
                t.gravidade,
                t.tramite,
                t.locadora,
                t.dtcons,
                t.dtinfra,
                t.parecer,
                t.parecerpor,
                t.parecerdp,
                t.parecerpordp,
                t.dtdesconto,
                t.idtbmovidatramite,
                f.status,
                f.ccusto
            FROM tbmulta m
            LEFT JOIN tbmovidatramite t
                ON t.placa = m.placa
               AND t.autoinfra = m.autoinfracao
            LEFT JOIN bdcorp.tbfuncionario f ON f.matricula = t.matricula
            WHERE t.dtcons BETWEEN :data_inicial AND :data_final
        ";

        $params = [
            ':data_inicial' => $dataInicial . ' 00:00:00',
            ':data_final'   => $dataFinal . ' 23:59:59',
        ];

        if ($etapaf !== '' && $etapaf !== 'TODAS') {
            $sql .= ' AND m.etapa = :etapa';
            $params[':etapa'] = $etapaf;
        }

        if ($colaboradorf !== '' && strtoupper($colaboradorf) !== 'TODOS') {
            $sql .= ' AND (t.matricula = :colaborador_matricula OR t.nome = :colaborador_nome)';
            $params[':colaborador_matricula'] = $colaboradorf;
            $params[':colaborador_nome'] = $colaboradorf;
        }

        $sql .= ' ORDER BY m.datahoracadastro DESC, m.idtbmulta DESC';

        $rows = buscarTodasLinhasAutoFrota($dbConn, $sql, $params);

        foreach ($rows as $row) {
            $placa = trim(normalizarTextoMultasAutoFrota($row['placa'] ?? ''));
            $dadosVeiculo = buscarDadosVeiculo($dbConn, $placa);
            $tramite = trim(normalizarTextoMultasAutoFrota($row['tramite'] ?? ''));
            $datalimiteCondutor = trim((string)($row['datalimitecond'] ?? ''));

            $matriculaCondutor = trim(normalizarTextoMultasAutoFrota($row['matricula'] ?? ''));
            $statusCondutor = trim(normalizarTextoMultasAutoFrota($row['status'] ?? ''));
            $centroCustoCondutor = trim(normalizarTextoMultasAutoFrota($row['ccusto'] ?? ''));
            $situacaoCondutor = calcularSituacaoCondutor($tramite, $datalimiteCondutor, $hoje);

            $matriculaParecer = trim(normalizarTextoMultasAutoFrota($row['parecerpor'] ?? ''));
            $nomeParecer = buscarNomeFuncionario($dbConn, $matriculaParecer);

            $idMov = trim((string)($row['idtbmovidatramite'] ?? ''));
            $autoInfracao = trim(normalizarTextoMultasAutoFrota($row['autoinfracao'] ?? ''));
            $nomeCondutor = trim(normalizarTextoMultasAutoFrota($row['nome'] ?? ''));

            $arquivoPdf = $autoInfracao . '-' . $nomeCondutor . '-' . $matriculaCondutor . '.pdf';
            $caminhoArquivo = __DIR__ . '/docs/' . $arquivoPdf;

            $linkVisualizar = '';
            $linkEditar = '';
            if ($idMov !== '' && $arquivoPdf !== '-.pdf' && is_file($caminhoArquivo)) {
                $linkVisualizar = '<a href="./docs/' . esc($arquivoPdf) . '" class="btn btn-primary btn-sm d-block mb-1" target="_blank"><i class="fa fa-eye"></i> Visualizar</a>';
                $linkEditar = '<a href="./editarMulta.php?id=' . esc($idMov) . '" class="btn btn-warning btn-sm d-block mb-1"><i class="fa fa-pen"></i> Editar</a>';
            }

            $tramiteLink = $tramiteEtapa[$tramite] ?? '';
            $botaoTramite = '';

            if ($idMov !== '') {
                if ($tramite === 'Finalizado DP' || $tramite === 'Finalizado Frota') {
                    $botaoTramite = '<span class="badge bg-secondary w-100 p-2" style="font-size: 12px; font-weight: normal; opacity: 0.85;">' . esc($tramite) . '</span>';
                } elseif ($tramiteLink !== '') {
                    $botaoTramite = '<a target="_blank" rel="noopener" onclick="return abrirOperacaoMulta(this);" class="btn btn-success btn-sm w-100" href="' . esc($tramiteLink) . '?id=' . esc($idMov) . '">' . esc($tramite) . '</a>';
                }
            }

            $botaoEditarInfrator = '';
            if ($idMov !== '' && $tramite === 'Imprimir Recibo DP') {
                $botaoEditarInfrator = '<a href="./editar_infrator.php?id=' . esc($idMov) . '" class="btn btn-info btn-sm w-100 d-block mb-1"><i class="fa fa-pen"></i> Editar Infrator</a>';
            }

            $htmlTramite = '<div class="d-flex flex-column gap-1" style="min-width:120px;">' . $linkVisualizar . $linkEditar . $botaoTramite . $botaoEditarInfrator . '</div>';

            $situacaoClasse = '';
            if ($situacaoCondutor === 'Prazo vencido.') {
                $situacaoClasse = 'situacao-vencido';
            } elseif (str_starts_with($situacaoCondutor, 'Prazo em aberto:')) {
                $situacaoClasse = 'situacao-aberto';
            }
            $htmlSituacaoCondutor = '<span class="situacao-condutor ' . $situacaoClasse . '">' . esc($situacaoCondutor) . '</span>';

            $infoPlaca = '
                <form method="post" action="../gestao/dadosplaca.php" target="_blank" class="info-inline-form">
                    <input type="hidden" name="placa" value="' . esc($placa) . '">
                    <input type="hidden" name="autoinfra" value="' . esc($autoInfracao) . '">
                    <button type="submit" title="Histórico da placa" aria-label="Histórico da placa">
                        <i class="fa-solid fa-circle-exclamation"></i>
                    </button>
                </form>';

            $infoCondutor = '';
            if ($matriculaCondutor !== '') {
                $infoCondutor = '
                    <form method="post" action="../gestao/dadoscondutor.php" target="_blank" class="info-inline-form">
                        <input type="hidden" name="matcond" value="' . esc($matriculaCondutor) . '">
                        <button type="submit" title="Histórico do condutor" aria-label="Histórico do condutor">
                            <i class="fa-solid fa-circle-exclamation"></i>
                        </button>
                    </form>';
            }

            $htmlUltimoParecer = $idMov !== ''
                ? '<div class="d-flex justify-content-center align-items-center"><a target="_blank" rel="noopener" onclick="return abrirOperacaoMulta(this);" href="detalhes_multa.php?id=' . esc($idMov) . '" class="fs-5 text-primary" title="Ver Detalhes"><i class="fa-regular fa-eye"></i></a></div>'
                : '';

            $htmlAdicionarParecer = $idMov !== ''
                ? '<form method="post" action="./parecermulta.php" target="_blank" rel="noopener" onsubmit="return abrirOperacaoMulta(this);" class="d-flex justify-content-center m-0"><input type="hidden" name="idtbmovidatramite" value="' . esc($idMov) . '"><button title="Adicionar Parecer" style="border:none;background:transparent;" type="submit"><i class="fa-solid fa-pen-to-square"></i></button></form>'
                : '';

            $linhasMultas[] = [
                'placa'             => esc($placa) . $infoPlaca,
                'aplicacao'         => $dadosVeiculo['aplicacao'],
                'condutor'          => esc($nomeCondutor) . $infoCondutor,
                'status_condutor'   => $statusCondutor,
                'centro_custo'      => $centroCustoCondutor,
                'unidade'           => $dadosVeiculo['unidade'],
                'locadora'          => buscarLocadora($dbConn, $placa),
                'gravidade'         => trim(normalizarTextoMultasAutoFrota($row['gravidade'] ?? '')),
                'auto'              => $autoInfracao,
                'cod_multa'         => trim(normalizarTextoMultasAutoFrota($row['codigom'] ?? '')),
                'desc_multa'        => trim(normalizarTextoMultasAutoFrota($row['descricaoinfra'] ?? '')),
                'data_infracao'     => formatarData((string)($row['dtinfra'] ?? '')),
                'data_cadastro'     => formatarData((string)($row['dtcons'] ?? ''), 'd/m/Y H:i:s'),
                'orgao'             => trim(normalizarTextoMultasAutoFrota($row['orgao'] ?? '')),
                'apresentar_condutor' => formatarData($datalimiteCondutor),
                'situacao_condutor' => $htmlSituacaoCondutor,
                'etapa'             => trim(normalizarTextoMultasAutoFrota($row['etapa'] ?? '')),
                'valor'             => (string)($row['valtotal'] ?? ''),
                'tramite'           => $htmlTramite,
                'ult_parecer'       => $htmlUltimoParecer,
                'adicionar_parecer' => $htmlAdicionarParecer,
                // Dados adicionais exclusivos da exportação; a tabela da tela permanece igual.
                'valor_infracao_excel' => (string)($row['valor_infracao'] ?? ''),
                'valor_desconto_excel' => (string)($row['valdesconto'] ?? ''),
                'taxa_administrativa_excel' => (string)($row['taxaadm'] ?? ''),
                'apresentar_locadora_excel' => formatarData((string)($row['datalimiteloc'] ?? '')),
                'endereco_infracao_excel' => normalizarTextoMultasAutoFrota($row['endereco'] ?? ''),
                'cidade_infracao_excel' => normalizarTextoMultasAutoFrota($row['municipio'] ?? ''),
                'estado_infracao_excel' => normalizarTextoMultasAutoFrota($row['ufinfra'] ?? ''),
                'matricula_indicado_excel' => $matriculaCondutor,
                'cpf_indicado_excel' => normalizarTextoMultasAutoFrota($row['cpf'] ?? ''),
                'descontado_condutor_excel' => normalizarTextoMultasAutoFrota($row['descontocol'] ?? ''),
                'desconto_apartir_excel' => formatarData((string)($row['dtdesconto'] ?? '')),
                'tramite_excel' => $tramite,
                'parecer_excel' => normalizarTextoMultasAutoFrota($row['parecer'] ?? ''),
                'parecer_por_excel' => $nomeParecer,
                'data_cadastro_excel' => formatarData((string)($row['dtcons'] ?? ''), 'd/m/Y H:i:s'),
                'pontos_excel' => (string)($row['pontos'] ?? ''),
                'data_envio_excel' => (string)($row['data_envio'] ?? ''),
            ];
        }
    }
}

$jsonLinhas = json_encode($linhasMultas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if ($jsonLinhas === false) {
    $jsonLinhas = '[]';
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Gerenciar Multas" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="../src/images/favicon.png" />

    <title>Gerenciar Multas | Portal FFA</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" />
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet" />
    <link href="../src/css/styles.css" rel="stylesheet" />

    <style>
        html,
        body {
            background-color: #f4f6f9;
            color: #1e293b;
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
            max-width: 1580px;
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
            font-size: 0.9rem;
            color: #1e293b;
            margin-bottom: 0.35rem;
        }

        .mobile-touch-input {
            min-height: 44px;
            font-size: 0.92rem;
        }

        .mobile-touch-btn {
            min-height: 44px;
            font-weight: 600;
            font-size: 0.88rem;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.4rem;
        }

        .info-inline-form {
            display: inline;
            margin-left: 5px;
        }

        .info-inline-form button {
            border: none;
            background: transparent;
            padding: 0;
            color: #0dcaf0;
            cursor: pointer;
            line-height: 1;
            vertical-align: middle;
        }

        .info-inline-form button:hover {
            color: #087990;
        }

        #tabelaMultas {
            width: 100% !important;
            font-size: 0.8rem;
        }

        #tabelaMultas thead th {
            color: #1e293b;
            font-size: 0.82rem;
            white-space: nowrap;
            vertical-align: middle;
        }

        #tabelaMultas tbody td {
            font-size: 0.8rem;
            padding: 8px 6px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .situacao-condutor {
            display: inline-block;
            padding: 3px 7px;
            border-radius: 6px;
            font-weight: 600;
            font-size: 0.76rem;
        }

        .situacao-vencido {
            color: #ffffff;
            background-color: #dc3545;
        }

        .situacao-aberto {
            color: #ffffff;
            background-color: #0d6efd;
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }

            .mobile-touch-btn {
                width: 100%;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
    <?php include __DIR__ . '/../menu.php'; ?>

    <div id="layoutSidenav_content">
        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-file-signature me-2"></i>Gerenciar Multas
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Usuário: <strong><?= esc($nomeUsuario !== '' ? $nomeUsuario : $usuario) ?></strong>
                                · Registros: <strong><?= count($linhasMultas) ?></strong>
                            </p>
                        </div>
                        <div class="d-flex flex-column flex-sm-row gap-2">
                            <button type="button" class="btn btn-success mobile-touch-btn px-4" onclick="exportarAutoFrotaExcel()">
                                <i class="fas fa-file-excel"></i>
                                <span>Exportar Excel</span>
                            </button>
                            <a href="../dashboard.php" class="btn btn-light mobile-touch-btn px-4">
                                <i class="fa-solid fa-arrow-left"></i>
                                <span>Voltar</span>
                            </a>
                        </div>
                    </div>

                    <!-- Card Filtros -->
                    <div class="card card-custom mb-3 mb-md-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 fw-semibold text-dark">
                            <i class="fas fa-filter me-2 text-primary"></i>Filtros de Pesquisa
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <form method="post" action="">
                                <div class="row g-3 align-items-end">
                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label" for="etapaf">Etapa <span class="text-danger">*</span></label>
                                        <select class="form-select mobile-touch-input" name="etapaf" id="etapaf" required>
                                            <option value="TODAS" <?= $etapaf === 'TODAS' ? 'selected' : '' ?>>TODAS</option>
                                            <?php foreach ($opcoesEtapa as $opcaoEtapa): ?>
                                                <option value="<?= esc($opcaoEtapa) ?>" <?= $etapaf === $opcaoEtapa ? 'selected' : '' ?>>
                                                    <?= esc($opcaoEtapa) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-3">
                                        <label class="form-label" for="buscarColaborador">Colaborador</label>
                                        <input class="form-control mobile-touch-input" type="text" id="buscarColaborador" name="colaboradorf" list="listaColaboradores" placeholder="Buscar nome ou matrícula" value="<?= esc(strtoupper($colaboradorf) === 'TODOS' ? '' : $colaboradorf) ?>" />
                                        <datalist id="listaColaboradores">
                                            <option value="TODOS">Todos</option>
                                            <?php foreach ($opcoesColaboradores as $colaborador): ?>
                                                <option value="<?= esc(trim((string)$colaborador['matricula'])) ?>"><?= esc(trim((string)$colaborador['matricula']) . ' - ' . normalizarTextoMultasAutoFrota($colaborador['nome'])) ?></option>
                                            <?php endforeach; ?>
                                        </datalist>
                                    </div>
                                    <div class="col-12 col-sm-6 col-md-2">
                                        <label class="form-label" for="data_inicial">Data inicial <span class="text-danger">*</span></label>
                                        <input class="form-control mobile-touch-input" type="date" name="data_inicial" id="data_inicial" value="<?= esc($dataInicial) ?>" required />
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-2">
                                        <label class="form-label" for="data_final">Data final <span class="text-danger">*</span></label>
                                        <input class="form-control mobile-touch-input" type="date" name="data_final" id="data_final" value="<?= esc($dataFinal) ?>" required />
                                    </div>

                                    <div class="col-12 col-sm-6 col-md-2">
                                        <button class="btn btn-success mobile-touch-btn w-100" type="submit">
                                            <i class="fas fa-search"></i>
                                            <span>Filtrar</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-2 small text-danger fw-semibold">
                                    * Campos obrigatórios.
                                </div>
                            </form>

                            <?php if ($etapaf !== '' && $dataInicial !== '' && $dataFinal !== ''): ?>
                                <?php
                                $dataInicialFormatada = DateTime::createFromFormat('Y-m-d', $dataInicial);
                                $dataFinalFormatada = DateTime::createFromFormat('Y-m-d', $dataFinal);
                                ?>
                                <div class="alert alert-info mt-3 mb-0 py-2 px-3 small" role="alert">
                                    <strong>Filtros aplicados:</strong>
                                    <span class="d-block mt-1"><strong>Etapa:</strong> <?= esc($etapaf) ?></span>
                                    <span class="d-block"><strong>Colaborador:</strong> <?= esc($colaboradorf !== '' ? $colaboradorf : 'TODOS') ?></span>
                                    <span class="d-block">
                                        <strong>Data de cadastro do trâmite (usada no filtro):</strong>
                                        <?= $dataInicialFormatada ? $dataInicialFormatada->format('d/m/Y') : esc($dataInicial) ?>
                                        até
                                        <?= $dataFinalFormatada ? $dataFinalFormatada->format('d/m/Y') : esc($dataFinal) ?>
                                    </span>
                                    <span class="d-block">O período considera a data de cadastro do trâmite.</span>
                                    <span class="d-block mt-1"><strong>Registros encontrados:</strong> <?= count($linhasMultas) ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Card Tabela -->
                    <div class="card card-custom mb-4">
                        <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                            <span class="fw-semibold text-dark">
                                <i class="fas fa-table me-2 text-primary"></i>Multas e Assinaturas
                            </span>
                            <span class="badge bg-primary rounded-pill px-3 py-2">
                                <?= count($linhasMultas) ?> registro(s)
                            </span>
                        </div>

                        <div class="card-body p-3 p-md-4">
                            <div class="table-responsive">
                                <table id="tabelaMultas" class="table table-striped table-bordered table-hover align-middle mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th>Placa</th>
                                            <th>Aplicação</th>
                                            <th>Condutor</th>
                                            <th>Status do Condutor</th>
                                            <th>Centro de Custo</th>
                                            <th>Unidade</th>
                                            <th>Locadora</th>
                                            <th>Gravidade</th>
                                            <th>Nº do Auto</th>
                                            <th>Cód. Multa</th>
                                            <th>Desc. Multa</th>
                                            <th>Data Infração</th>
                                            <th title="Data usada no filtro de período">Data de cadastro</th>
                                            <th>Órgão Autuador</th>
                                            <th>Apresentar condutor em</th>
                                            <th>Situação (apresentar condutor)</th>
                                            <th>Etapa</th>
                                            <th class="text-end">Valor</th>
                                            <th>Trâmite</th>
                                            <th>Histórico Parecer</th>
                                            <th>Adicionar Parecer</th>
                                        </tr>
                                    </thead>
                                </table>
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

    <!-- Modais -->
    <div class="modal fade" id="modalDetalhesCondutor" tabindex="-1" aria-labelledby="modalDetalhesCondutorLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title" id="modalDetalhesCondutorLabel">Detalhes da atualização</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <dl class="mb-0">
                        <dt>Atualizado em</dt>
                        <dd id="modalAtualizadoEm">-</dd>
                        <dt>Última atualização</dt>
                        <dd id="modalUltimaAtualizacao">-</dd>
                        <dt>Realizado por</dt>
                        <dd id="modalRealizadaPor" class="mb-0">-</dd>
                    </dl>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary mobile-touch-btn px-4" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalParecer" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">Último Parecer</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <label class="form-label">Parecer</label>
                    <textarea id="modalParecerTexto" class="form-control" rows="5" disabled></textarea>
                    <label class="form-label mt-2">Autor</label>
                    <input id="modalParecerAutor" type="text" class="form-control mobile-touch-input" disabled />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary mobile-touch-btn px-4" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="modal fade" id="modalDataEnvio" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title">Data Envio para Desconto</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
                </div>
                <div class="modal-body p-3 p-md-4">
                    <label class="form-label">Auto de Infração</label>
                    <input id="modalEnvioAuto" type="text" class="form-control mobile-touch-input" disabled />
                    <label class="form-label mt-2">Data de Envio</label>
                    <input id="modalEnvioData" type="text" class="form-control mobile-touch-input" disabled />
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary mobile-touch-btn px-4" data-bs-dismiss="modal">Fechar</button>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
    <script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
    <script src="../src/js/scripts.js"></script>

    <script>
        const DADOS_MULTAS_AUTOFROTA = <?= $jsonLinhas ?>;

        // Abre por ação do usuário, permitindo que a operação encerre a própria aba.
        function abrirOperacaoMulta(elemento) {
            const nomeAba = 'operacao_multa_' + Date.now();
            const aba = window.open('', nomeAba);
            if (!aba) return true; // Mantém target=_blank se a abertura por script for bloqueada.
            aba.opener = null;
            if (elemento.tagName === 'FORM') {
                elemento.removeAttribute('rel');
                elemento.target = nomeAba;
                return true;
            }
            aba.location.href = elemento.href;
            return false;
        }

        function extrairTextoLimpo(htmlOrText) {
            if (htmlOrText === null || htmlOrText === undefined) return '';
            return $('<div>').html(String(htmlOrText)).text().replace(/\s+/g, ' ').trim();
        }

        function formatarMoedaPtBr(valor) {
            if (valor === null || valor === undefined || valor === '') return '';
            const num = parseFloat(String(valor).replace(',', '.'));
            if (Number.isNaN(num)) return String(valor);
            return 'R$ ' + num.toFixed(2).replace('.', ',');
        }

        function exportarAutoFrotaExcel() {
            if (typeof XLSX === 'undefined') {
                alert('Biblioteca de exportação Excel indisponível no momento.');
                return;
            }

            if (!Array.isArray(DADOS_MULTAS_AUTOFROTA) || DADOS_MULTAS_AUTOFROTA.length === 0) {
                alert('Não há dados para exportar.');
                return;
            }

            const linhasFormatadas = DADOS_MULTAS_AUTOFROTA.map(function(item) {
                return {
                    'Placa': extrairTextoLimpo(item.placa),
                    'Aplicação': extrairTextoLimpo(item.aplicacao),
                    'Condutor': extrairTextoLimpo(item.condutor),
                    'Status do Condutor': extrairTextoLimpo(item.status_condutor),
                    'Centro de Custo': extrairTextoLimpo(item.centro_custo),
                    'Unidade': extrairTextoLimpo(item.unidade),
                    'Locadora': extrairTextoLimpo(item.locadora),
                    'Gravidade': extrairTextoLimpo(item.gravidade),
                    'Nº do Auto': extrairTextoLimpo(item.auto),
                    'Cód. Multa': extrairTextoLimpo(item.cod_multa),
                    'Desc. Multa': extrairTextoLimpo(item.desc_multa),
                    'Data Infração': extrairTextoLimpo(item.data_infracao),
                    'Órgão Autuador': extrairTextoLimpo(item.orgao),
                    'Apresentar condutor em': extrairTextoLimpo(item.apresentar_condutor),
                    'Situação (apresentar condutor)': extrairTextoLimpo(item.situacao_condutor),
                    'Etapa': extrairTextoLimpo(item.etapa),
                    'Valor': formatarMoedaPtBr(item.valor_infracao_excel),
                    'Apresentar condutor a locadora em': item.apresentar_locadora_excel || '',
                    'Valor do Desconto': formatarMoedaPtBr(item.valor_desconto_excel),
                    'Taxa Administrativa': formatarMoedaPtBr(item.taxa_administrativa_excel),
                    'Valor Total': formatarMoedaPtBr(item.valor),
                    'Tramite': item.tramite_excel || '',
                    'Endereco da Infracao': item.endereco_infracao_excel || '',
                    'Cidade da Infracao': item.cidade_infracao_excel || '',
                    'Estado da Infracao': item.estado_infracao_excel || '',
                    'Matricula Indicado': item.matricula_indicado_excel || '',
                    'CPF Indicado': item.cpf_indicado_excel || '',
                    'Descontado do condutor': item.descontado_condutor_excel || '',
                    'Desconto a partir': item.desconto_apartir_excel || '',
                    'Parecer': item.parecer_excel || '',
                    'Parecer por': item.parecer_por_excel || '',
                    'Data Hora de Cadastro': item.data_cadastro_excel || '',
                    'Pontos': item.pontos_excel || '',
                    'Data de Envio': item.data_envio_excel || ''
                };
            });

            const worksheet = XLSX.utils.json_to_sheet(linhasFormatadas);
            const workbook = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(workbook, worksheet, 'Rel Multas Todas');

            const dataAtual = new Date();
            const nomeArquivo = `rel-multas-todas_${dataAtual.getFullYear()}-${String(dataAtual.getMonth() + 1).padStart(2, '0')}-${String(dataAtual.getDate()).padStart(2, '0')}.xlsx`;

            const xlsxFile = XLSX.write(workbook, {
                bookType: 'xlsx',
                type: 'array'
            });
            const blob = new Blob([xlsxFile], {
                type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            });
            const url = URL.createObjectURL(blob);

            const link = document.createElement('a');
            link.href = url;
            link.download = nomeArquivo;
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);

            setTimeout(function() {
                URL.revokeObjectURL(url);
            }, 1000);
        }

        $(document).ready(function() {
            if ($.fn && $.fn.DataTable) {
                $('#tabelaMultas').DataTable({
                    data: DADOS_MULTAS_AUTOFROTA,
                    autoWidth: false,
                    columns: [{
                            data: 'placa',
                            defaultContent: '',
                            render: function(data, type) {
                                if (type !== 'display') {
                                    return extrairTextoLimpo(data);
                                }
                                return data || '';
                            }
                        },
                        {
                            data: 'aplicacao',
                            defaultContent: ''
                        },
                        {
                            data: 'condutor',
                            defaultContent: '',
                            render: function(data, type) {
                                if (type !== 'display') {
                                    return extrairTextoLimpo(data);
                                }
                                return data || '';
                            }
                        },
                        {
                            data: 'status_condutor',
                            defaultContent: ''
                        },
                        {
                            data: 'centro_custo',
                            defaultContent: ''
                        },
                        {
                            data: 'unidade',
                            defaultContent: ''
                        },
                        {
                            data: 'locadora',
                            defaultContent: ''
                        },
                        {
                            data: 'gravidade',
                            defaultContent: ''
                        },
                        {
                            data: 'auto',
                            defaultContent: ''
                        },
                        {
                            data: 'cod_multa',
                            defaultContent: ''
                        },
                        {
                            data: 'desc_multa',
                            defaultContent: ''
                        },
                        {
                            data: 'data_infracao',
                            defaultContent: ''
                        },
                        {
                            data: 'data_cadastro',
                            defaultContent: ''
                        },
                        {
                            data: 'orgao',
                            defaultContent: ''
                        },
                        {
                            data: 'apresentar_condutor',
                            defaultContent: ''
                        },
                        {
                            data: 'situacao_condutor',
                            defaultContent: ''
                        },
                        {
                            data: 'etapa',
                            defaultContent: ''
                        },
                        {
                            data: 'valor',
                            defaultContent: '',
                            className: 'text-end',
                            render: function(data, type) {
                                if (type !== 'display') {
                                    return data || '';
                                }
                                return formatarMoedaPtBr(data);
                            }
                        },
                        {
                            data: 'tramite',
                            defaultContent: '',
                            orderable: false
                        },
                        {
                            data: 'ult_parecer',
                            defaultContent: '',
                            orderable: false
                        },
                        {
                            data: 'adicionar_parecer',
                            defaultContent: '',
                            orderable: false
                        }
                    ],
                    order: [],
                    drawCallback: function() {
                        this.api().columns.adjust();
                    },
                    language: {
                        emptyTable: 'Nenhum registro encontrado',
                        zeroRecords: 'Nenhum registro encontrado',
                        lengthMenu: 'Exibir _MENU_ resultados por página',
                        search: 'Pesquisar',
                        searchPlaceholder: 'Buscar registros',
                        info: 'Mostrando de _START_ até _END_ de _TOTAL_ registros',
                        infoEmpty: 'Exibindo página 0 de 0 de 0 registros',
                        infoFiltered: '(filtrado do total de _MAX_ registros)',
                        paginate: {
                            first: 'Primeiro',
                            last: 'Último',
                            next: 'Próximo',
                            previous: 'Anterior'
                        }
                    }
                });
            }

            $(document).on('click', '.js-ver-parecer', function() {
                $('#modalParecerTexto').val($(this).data('parecer') || '');
                $('#modalParecerAutor').val($(this).data('autor') || '');
                new bootstrap.Modal(document.getElementById('modalParecer')).show();
            });

            $(document).on('click', '.js-ver-envio', function() {
                const auto = $(this).data('auto') || '';
                const placa = $(this).data('placa') || '';
                $('#modalEnvioAuto').val(auto);
                $('#modalEnvioData').val($(this).data('data-envio') || '');

                $.ajax({
                    method: 'POST',
                    url: './func/consultarenvio.php',
                    contentType: 'application/json; charset=utf-8',
                    dataType: 'json',
                    data: JSON.stringify({
                        autoinfracao: auto,
                        placa: placa
                    }),
                    success: function(resposta) {
                        if (resposta && resposta.data_log) {
                            $('#modalEnvioData').val(resposta.data_log);
                        }
                    }
                });

                new bootstrap.Modal(document.getElementById('modalDataEnvio')).show();
            });
        });
    </script>
</body>

</html>
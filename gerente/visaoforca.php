<?php
date_default_timezone_set('America/Sao_Paulo');
header("Content-Type: text/html; charset=utf-8");

include_once "./controleacesso.php";
include_once "../conecta.php";
include_once "../func/log.php";

function normalizarTextoVisaoForca($valor)
{
    if ($valor === null) {
        return '';
    }

    $texto = function_exists('')
        ? ((string)$valor)
        : (string)$valor;

    if (function_exists('mb_detect_encoding') && function_exists('mb_convert_encoding')) {
        if (!mb_detect_encoding($texto, 'UTF-8', true)) {
            $texto = mb_convert_encoding($texto, 'UTF-8', 'ISO-8859-1,Windows-1252,UTF-8');
        }
    }

    return $texto;
}

$matriculaLimpa = isset($matricula) ? app_escape_string($conn, trim((string)$matricula)) : '';

function buscarSaldoCartao($unidade, $placa)
{
    $unidadeNorm = strtoupper(trim((string)$unidade));
    $placaNorm = strtoupper(trim((string)$placa));

    if ($placaNorm === '' || !function_exists('curl_init')) {
        return '0,00';
    }

    $isRJ = ($unidadeNorm === 'RJ');
    $url = $isRJ
        ? 'https://srv1.ticketlog.com.br/ticketlog-servicos/ebs/relatorioExtratoSimplificado/search'
        : 'https://kissapi.valecard.com.br/core/services/frotaCliente/buscarBasedeCartoes';

    $headers = [
        'Content-Type: application/json',
        'Authorization: ' . ($isRJ
            ? 'Basic W09wZXJhZG9yV2ViXWFwcDE4MzA2MjQyNDc6RFhYSm5WejA='
            : 'Basic NTI0MDczQHdlYlNlcnZpY2U6MDY5NDc=')
    ];

    $payload = $isRJ
        ? [
            "codigoCliente" => 183062,
            "codigoProduto" => 4,
            "placaVeiculo" => $placaNorm,
            "situacaoCartao" => "T",
            "ordem" => "C"
        ]
        : [
            "contratoCliente" => "524073",
            "placa" => $placaNorm
        ];

    $body = json_encode($payload);
    if ($body === false) {
        return '0,00';
    }

    $curl = curl_init($url);
    if ($curl === false) {
        return '0,00';
    }

    curl_setopt_array($curl, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 5,
    ]);

    $rawResponse = curl_exec($curl);
    $curlErrNo = curl_errno($curl);
    curl_close($curl);

    if ($curlErrNo !== 0 || !is_string($rawResponse) || $rawResponse === '') {
        return '0,00';
    }

    $result = json_decode($rawResponse);
    if ($result === null) {
        return '0,00';
    }

    $itens = $isRJ
        ? (is_object($result) && isset($result->itens) && (is_array($result->itens) || is_object($result->itens)) ? $result->itens : [])
        : (is_array($result) || is_object($result) ? $result : []);

    foreach ($itens as $item) {
        if (!is_object($item)) {
            continue;
        }
        $situacao = $item->statusCartao ?? ($item->situacao ?? '');
        if ((string)$situacao === 'A') {
            $valorSaldo = isset($item->saldo) && is_numeric($item->saldo) ? (float)$item->saldo : 0.0;
            return number_format($valorSaldo, 2, ',', '.');
        }
    }

    return '0,00';
}

$saldoGerente = 0.0;
if ($matriculaLimpa !== '') {
    $resGerente = app_query($conn, "
        SELECT valor
        FROM bdcorp.tbgerente
        WHERE matricula = '$matriculaLimpa'
        LIMIT 1
    ");
    if ($resGerente) {
        $rowGerente = app_fetch_row($resGerente);
        if (is_array($rowGerente) && isset($rowGerente[0]) && is_numeric($rowGerente[0])) {
            $saldoGerente = (float)$rowGerente[0];
        }
    }
}

$sql = "
WITH coordenador AS (
    SELECT tc.idtbcoordenador AS id, tc.matricula, tc.totcotaextra AS cotaextra, 'coordenador' AS hierarquia
    FROM bdcorp.tbcoord tc
    JOIN bdcorp.tbgerente tg ON tg.idtbgerente = tc.idtbgerente
    WHERE tg.matricula = '$matriculaLimpa'
),
supervisor AS (
    SELECT ts.idtbsupervisor AS id, ts.matricula, ts.totcotaextra AS cotaextra, 'supervisor' AS hierarquia
    FROM bdcorp.tbsupervisor ts
    JOIN coordenador c ON ts.idtbcoordenador = c.id
),
ultimo_saldo AS (
    SELECT t1.* FROM bdfrota.tbsaldo t1
    JOIN (
        SELECT matricula, MAX(idtbsaldo) AS max_id
        FROM bdfrota.tbsaldo GROUP BY matricula
    ) t2 ON t1.matricula = t2.matricula AND t1.idtbsaldo = t2.max_id
),
tecnico AS (
    SELECT tt.id_usuario AS id, tt.matricula, us.totalextra AS cotaextra, 'tecnico' AS hierarquia
    FROM bdcorp.tbusuario tt
    JOIN supervisor s ON s.id = tt.idtbsupervisor
    JOIN ultimo_saldo us ON us.matricula = tt.matricula
)
SELECT tbf.id, tbf.matricula, tbf.hierarquia, tbf.cotaextra, tf.nome, tv.placa, tv.unidade
FROM (
    SELECT * FROM coordenador
    UNION ALL
    SELECT * FROM supervisor
    UNION ALL
    SELECT * FROM tecnico
) tbf
JOIN bdcorp.tbfuncionario tf ON tf.matricula = tbf.matricula
JOIN bdfrota.tbveiculo tv ON tf.matricula = tv.matcond
WHERE tf.status = 'ATIVO';
";

$dados = [
    'coordenador' => [],
    'supervisor'  => [],
    'tecnico'     => [],
];

$result = app_query($conn, $sql);
if ($result) {
    while ($row = app_fetch_assoc($result)) {
        if (!is_array($row)) {
            continue;
        }
        $hierarquia = strtolower(trim((string)($row['hierarquia'] ?? '')));
        if (array_key_exists($hierarquia, $dados)) {
            $dados[$hierarquia][] = [
                'matricula' => trim((string)($row['matricula'] ?? '')),
                'nome'      => trim(normalizarTextoVisaoForca($row['nome'] ?? '')),
                'placa'     => strtoupper(trim((string)($row['placa'] ?? ''))),
                'unidade'   => strtoupper(trim((string)($row['unidade'] ?? ''))),
                'cotaextra' => isset($row['cotaextra']) && is_numeric($row['cotaextra']) ? (float)$row['cotaextra'] : 0.0,
            ];
        }
    }
}

$titulosHierarquia = [
    'coordenador' => 'Coordenadores',
    'supervisor'  => 'Supervisores',
    'tecnico'     => 'Técnicos',
];
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA Infraestrutura - Visão Força" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="../src/images/favicon.png" />
    <title>Visão Força | Portal FFA</title>
    <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
    <link href="../src/css/styles.css" rel="stylesheet" />
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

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
            max-width: 1360px;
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

        .table-visao-forca {
            font-size: 0.88rem;
        }

        .table-visao-forca th,
        .table-visao-forca td {
            vertical-align: middle;
        }

        @media (max-width: 575.98px) {
            .page-header-card h1 {
                font-size: 1.25rem;
            }
        }
    </style>
</head>

<body class="sb-nav-fixed vsc-initialized">
    <?php include "../menu.php"; ?>

    <div id="layoutSidenav_content">
        <main class="mb-4">
            <div class="container-fluid px-3 px-md-4 mt-3 mt-md-4">
                <div class="page-wrapper">

                    <!-- Cabeçalho -->
                    <div class="page-header-card mb-3 mb-md-4 d-flex flex-column flex-md-row justify-content-between align-items-stretch align-items-md-center gap-2 gap-md-3">
                        <div>
                            <h1 class="h3 mb-1 fw-bold">
                                <i class="fas fa-sitemap me-2"></i>Visão Força
                            </h1>
                            <p class="mb-0 text-light opacity-75 small">
                                Acompanhamento de saldo em cartão e orçamento extra por nível hierárquico
                            </p>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <span class="badge bg-success text-white px-3 py-2 rounded-pill shadow-sm fs-6">
                                <i class="fas fa-wallet me-1"></i>
                                Saldo Gerente: <strong>R$ <?= htmlspecialchars(number_format($saldoGerente, 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></strong>
                            </span>
                        </div>
                    </div>

                    <?php foreach (['coordenador', 'supervisor', 'tecnico'] as $tipo): ?>
                        <?php $listaTipo = $dados[$tipo] ?? []; ?>
                        <div class="card card-custom mb-4">
                            <div class="card-header bg-white border-bottom py-3 px-3 px-md-4 d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-semibold text-dark">
                                    <i class="fas fa-table me-2 text-primary"></i>Visão Força - <?= htmlspecialchars($titulosHierarquia[$tipo] ?? ucfirst($tipo), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <span class="badge bg-secondary rounded-pill px-3 py-2">
                                    <?= count($listaTipo) ?>
                                </span>
                            </div>
                            <div class="card-body p-3 p-md-4">
                                <div class="table-responsive">
                                    <table class="table table-bordered table-hover table-visao-forca align-middle mb-0 datatable">
                                        <thead class="table-light">
                                            <tr>
                                                <th class="text-nowrap">Matrícula</th>
                                                <th class="text-nowrap">Nome</th>
                                                <th class="text-nowrap">Placa</th>
                                                <th class="text-nowrap text-end">Saldo</th>
                                                <th class="text-nowrap text-end">Total Orçamento</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($listaTipo as $item): ?>
                                                <?php $saldoCartao = buscarSaldoCartao($item['unidade'], $item['placa']); ?>
                                                <tr>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['matricula'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['nome'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap"><?= htmlspecialchars($item['placa'], ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end">R$ <?= htmlspecialchars($saldoCartao, ENT_QUOTES, 'UTF-8') ?></td>
                                                    <td class="text-nowrap text-end">R$ <?= htmlspecialchars(number_format($item['cotaextra'], 2, ',', '.'), ENT_QUOTES, 'UTF-8') ?></td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>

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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="../src/js/scripts.js"></script>
    <script src="../src/js/simple-datatable.js" crossorigin="anonymous"></script>
    <script src="../src/js/datatables-simple-demo.js"></script>
</body>

</html>
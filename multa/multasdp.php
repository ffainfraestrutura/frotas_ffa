<?php
session_start();
include "../conecta.php";

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

$dataInicial = trim((string) ($_POST['data_inicial'] ?? ''));
$dataFinal = trim((string) ($_POST['data_final'] ?? ''));
$incluirFinalizadas = trim((string) ($_POST['incluir_finalizadas'] ?? 'nao'));
$hoje = new DateTimeImmutable('now');

$linhasMultas = [];

function esc(?string $valor): string
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

function formatarData(?string $valor): string
{
    if (empty($valor) || $valor === '0000-00-00' || $valor === '0000-00-00 00:00:00') {
        return '-';
    }
    $data = date_create($valor);
    return $data ? date_format($data, 'd/m/Y') : (string) $valor;
}

function formatarDataHora(?string $valor): string
{
    if (empty($valor) || $valor === '0000-00-00 00:00:00') {
        return '-';
    }
    $data = date_create($valor);
    return $data ? date_format($data, 'd/m/Y H:i:s') : (string) $valor;
}

function calcularDiasVencimento(string $dataVencimento, DateTimeImmutable $hoje): array
{
    if (empty($dataVencimento) || $dataVencimento === '0000-00-00' || $dataVencimento === '0000-00-00 00:00:00') {
        return ['texto' => 'Indeterminado', 'classe' => ''];
    }
    $dtVenc = date_create($dataVencimento);
    if (!$dtVenc) {
        return ['texto' => 'Indeterminado', 'classe' => ''];
    }
    $dtVencImmutable = DateTimeImmutable::createFromMutable($dtVenc);

    if ($hoje > $dtVencImmutable) {
        $intervalo = $hoje->diff($dtVencImmutable);
        return ['texto' => 'Venceu há ' . $intervalo->format('%a') . ' dia(s)', 'classe' => 'situacao-vencido'];
    }
    $intervalo = $hoje->diff($dtVencImmutable);
    return ['texto' => 'Vence em ' . $intervalo->format('%a') . ' dia(s)', 'classe' => 'situacao-aberto'];
}

function buscarStatusFuncionario(?PDO $conn, string $matricula): string
{
    if (!$conn || $matricula === '') {
        return '';
    }
    try {
        $stmt = $conn->prepare('SELECT status FROM bdcorp.tbfuncionario WHERE matricula = :matricula LIMIT 1');
        $stmt->execute([':matricula' => $matricula]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (string) ($row['status'] ?? '');
    } catch (Throwable $e) {
        error_log('listarMultasDP status: ' . $e->getMessage());
        return '';
    }
}

function buscarDataEnvioRecibo(?PDO $conn, string $placa, string $autoinfra): string
{
    if (!$conn || $placa === '' || $autoinfra === '') {
        return '-';
    }
    try {
        $sql = "SELECT data_e_hora
                FROM bdfrota.tblog
                WHERE placa = :placa
                  AND tipo = 'multa'
                  AND acao LIKE :likePattern
                ORDER BY data_e_hora DESC
                LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':placa' => $placa,
            ':likePattern' => "%{$autoinfra}-Imprimir Recibo DP%",
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ? formatarData((string) ($row['data_e_hora'] ?? '')) : '-';
    } catch (Throwable $e) {
        error_log('listarMultasDP tblog: ' . $e->getMessage());
        return '-';
    }
}

if ($conn instanceof PDO) {
    // Condição do filtro DP Finalizado (string fixa, sem input do usuário)
    $filtroDp = ($incluirFinalizadas === 'sim')
        ? "1=1"
        : "tdp <> 'DP Finalizado'";

    try {
        if (!empty($dataInicial) && !empty($dataFinal)) {
            $sql = "
                SELECT 
                    mt.idtbmovidatramite,
                    mt.idmovida,
                    mt.placa,
                    mt.autoinfra,
                    mt.dtinfra,
                    mt.dtvenc,
                    mt.valor,
                    mt.tdp,
                    mt.gravidade,
                    mt.recibo,
                    m.datahoracadastro,
                    f.nome,
                    f.matricula
                FROM
                    bdfrota.tbmovidatramite mt
                JOIN
                    bdfrota.tbmulta m ON m.idtbmulta = mt.idmulta
                JOIN
                    bdcorp.tbfuncionario f ON f.matricula = mt.matricula
                WHERE
                    {$filtroDp}
                    AND mt.placa <> ''
                    AND mt.placa <> 'ABC1234'
                    AND mt.placa <> 'ABC1245'
                    AND mt.recibo <> ''
                    AND YEAR(m.datahoracadastro) = YEAR(CURDATE())
                    AND m.datahoracadastro BETWEEN :data_inicial AND :data_final
                ORDER BY m.datahoracadastro DESC
            ";
            $stmt = $conn->prepare($sql);
            $stmt->execute([
                ':data_inicial' => $dataInicial . ' 00:00:00',
                ':data_final' => $dataFinal . ' 23:59:59',
            ]);
        } else {
            $sql = "
                SELECT 
                    mt.idtbmovidatramite,
                    mt.idmovida,
                    mt.placa,
                    mt.autoinfra,
                    mt.dtinfra,
                    mt.dtvenc,
                    mt.valor,
                    mt.tdp,
                    mt.gravidade,
                    mt.recibo,
                    f.nome,
                    f.matricula
                FROM
                    bdfrota.tbmovidatramite mt
                JOIN
                    bdfrota.tbmulta m ON m.idtbmulta = mt.idmulta
                JOIN
                    bdcorp.tbfuncionario f ON f.matricula = mt.matricula
                WHERE
                    {$filtroDp}
                    AND f.status <> 'demitido'
                    AND mt.placa <> ''
                    AND mt.placa <> 'ABC1234'
                    AND mt.placa <> 'ABC1245'
                    AND mt.recibo <> ''
            ";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
        }

        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $id = (string) ($row['idtbmovidatramite'] ?? '');
            $placa = (string) ($row['placa'] ?? '');
            $gravidade = (string) ($row['gravidade'] ?? '');
            $autoinfra = (string) ($row['autoinfra'] ?? '');
            $datainfra = (string) ($row['dtinfra'] ?? '');
            $dtvenc = (string) ($row['dtvenc'] ?? '');
            $valor = (string) ($row['valor'] ?? '');
            $tdp = (string) ($row['tdp'] ?? 'Validar Recibo');
            $nomecond = (string) ($row['nome'] ?? '');
            $matcond = (string) ($row['matricula'] ?? '');
            $recibo = (string) ($row['recibo'] ?? '');

            if ($tdp === 'Validar recibo' || $tdp == '') {
                $tdp = 'Validar Recibo';
            }

            $valorFormatado = 'R$ ' . number_format((float) str_replace(',', '.', $valor), 2, ',', '.');

            $datainfraFormatada = formatarData($datainfra);
            $dtvencFormatada = formatarData($dtvenc);
            $situacaoVencimento = calcularDiasVencimento($dtvenc, $hoje);

            $statusCondutor = buscarStatusFuncionario($conn, $matcond);
            $dataRecibo = buscarDataEnvioRecibo($conn, $placa, $autoinfra);

            $botaoTramite = '';
            if ($id !== '') {
                $classeBotao = $tdp === 'Validar Recibo' ? 'btn-success' : 'btn-secondary';
                $botaoTramite = sprintf(
                    '<form method="post" action="./validar_recibo.php" class="d-inline">
                        <input type="hidden" name="id" value="%s">
                        <button type="submit" class="btn %s btn-sm w-100">%s</button>
                    </form>',
                    esc($id),
                    $classeBotao,
                    esc($tdp)
                );
            }

            $linhasMultas[] = [
                'matricula' => $matcond,
                'nome_condutor' => $nomecond,
                'status_condutor' => $statusCondutor,
                'placa' => $placa,
                'gravidade' => $gravidade,
                'auto_infracao' => $autoinfra,
                'data_infracao' => $datainfraFormatada,
                'data_vencimento' => $dtvencFormatada,
                'situacao_vencimento' => $situacaoVencimento['texto'],
                'classe_vencimento' => $situacaoVencimento['classe'],
                'data_recibo' => $dataRecibo,
                'valor' => $valorFormatado,
                'tramite' => $botaoTramite,
            ];
        }
    } catch (Throwable $e) {
        error_log('listarMultasDP query: ' . $e->getMessage());
        echo '<div class="alert alert-danger">Erro: ' . esc($e->getMessage()) . '</div>';
        $linhasMultas = [];
    }
}

// Departamento pela sessão
$perfil = $_SESSION['perfil'] ?? '';
$tipo = $_SESSION['tipo'] ?? '';

if ($perfil == '5') {
    $depart = 'Administrador';
} elseif ($tipo == '1') {
    $depart = 'Supervisor';
} elseif ($tipo == '4') {
    $depart = 'Frotas';
} elseif ($tipo == '6') {
    $depart = 'DP';
} elseif ($tipo == '7') {
    $depart = 'Financeiro';
} elseif ($tipo == '8') {
    $depart = 'Controladoria';
} else {
    $depart = '';
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Listar Multas DP</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/2.2.2/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <link href="../src/css/styles.css" rel="stylesheet">

    <style>
        body {
            background: #ffffff;
            color: #000000;
            font-size: 12px;
        }

        .page-wrapper {
            max-width: 100%;
            overflow-x: auto;
            padding: 20px;
        }

        .page-title {
            font-size: 24px;
            font-weight: 600;
            margin: 0 0 5px;
        }

        .notice {
            font-style: italic;
            font-size: 11px;
            margin-bottom: 14px;
        }

        .filter-area {
            border-bottom: 1px solid #212529;
            padding-bottom: 18px;
            margin-bottom: 16px;
        }

        .filter-controls {
            display: flex;
            flex-wrap: wrap;
            align-items: flex-end;
            gap: 12px 18px;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
        }

        .form-label {
            margin-bottom: 6px;
            font-size: 12px;
        }

        .form-control,
        .form-select,
        .form-check-input {
            font-size: 12px;
        }

        .btn {
            font-size: 12px;
            border-radius: 3px;
            padding: 6px 12px;
        }

        .btn-excel {
            background-color: #1F724C;
            color: white;
            margin-left: 10px;
        }

        .btn-excel:hover {
            background-color: #145a3c;
            color: white;
        }

        .table-responsive-wrapper {
            width: 100%;
            overflow-x: auto;
            margin-bottom: 20px;
        }

        #tabelaMultas {
            width: 100%;
            min-width: 1400px;
        }

        #tabelaMultas thead th {
            color: #000000;
            font-size: 12px;
            vertical-align: bottom;
            white-space: nowrap;
            padding: 8px 6px;
        }

        #tabelaMultas tbody td {
            font-size: 11px;
            padding: 8px 6px;
            vertical-align: middle;
            white-space: nowrap;
        }

        .dataTables_wrapper .dataTables_length,
        .dataTables_wrapper .dataTables_filter,
        .dataTables_wrapper .dataTables_info,
        .dataTables_wrapper .dataTables_paginate {
            font-size: 12px;
        }

        .situacao-vencido {
            color: #fff;
            background-color: #733030;
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
        }

        .situacao-aberto {
            color: #fff;
            background-color: #255573;
            display: inline-block;
            padding: 3px 6px;
            border-radius: 3px;
        }

        .alert-info {
            font-size: 12px;
            padding: 10px;
        }
    </style>
</head>

<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../menu.php'; ?>

    <div id="layoutSidenav_content">
        <main class="page-wrapper py-3">
            <h1 class="page-title">Multas</h1>
            <?php if ($depart !== ''): ?>
                <h6 class="h6 pt-0 pb-2 mb-3"><?= esc($depart) ?></h6>
            <?php endif; ?>

            <section class="filter-area">
                <form method="post" action="#" class="col-12">
                    <div class="row align-items-end">
                        <div class="col-md-4">
                            <label class="form-label" for="data_inicial">Data Inicial:</label>
                            <input class="form-control" type="date" name="data_inicial" id="data_inicial"
                                value="<?= esc($dataInicial) ?>">
                        </div>

                        <div class="col-md-4">
                            <label class="form-label" for="data_final">Data Final:</label>
                            <input class="form-control" type="date" name="data_final" id="data_final"
                                value="<?= esc($dataFinal) ?>">
                        </div>

                        <div class="col-md-4">
                            <div class="form-check mt-4">
                                <input class="form-check-input" type="checkbox" name="incluir_finalizadas"
                                    id="incluir_finalizadas" value="sim" <?= $incluirFinalizadas === 'sim' ? 'checked' : '' ?>>
                                <label class="form-check-label" for="incluir_finalizadas">
                                    Incluir multas finalizadas
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3">
                        <button class="btn btn-success" type="submit">Filtrar</button>
                        <button class="btn btn-danger" type="button" onclick="limparFiltro()">Limpar Filtro</button>
                        <!-- <button class="btn btn-excel" type="button" onclick="exportarExcel()">
                            <i class="fas fa-file-excel"></i> Exportar para Excel
                        </button> -->
                    </div>
                </form>
            </section>

            <?php if (!empty($dataInicial) && !empty($dataFinal)):
                $dataInicialFmt = DateTime::createFromFormat('Y-m-d', $dataInicial);
                $dataFinalFmt = DateTime::createFromFormat('Y-m-d', $dataFinal);
                $msgFinalizadas = ($incluirFinalizadas === 'sim') ? ' | Incluindo multas DP Finalizado' : '';
                ?>
                <div class="alert alert-info mt-3" role="alert">
                    <strong>✓ Filtro Aplicado:</strong> Período de
                    <strong><?= $dataInicialFmt ? $dataInicialFmt->format('d/m/Y') : esc($dataInicial) ?></strong> a
                    <strong><?= $dataFinalFmt ? $dataFinalFmt->format('d/m/Y') : esc($dataFinal) ?></strong><?= $msgFinalizadas ?>
                </div>
            <?php endif; ?>

            <div class="table-responsive-wrapper">
                <table id="tabelaMultas" class="table table-striped">
                    <thead>
                        <tr>
                            <th>Matrícula condutor</th>
                            <th>Nome condutor</th>
                            <th>Situação condutor</th>
                            <th>Placa</th>
                            <th>Gravidade</th>
                            <th>Nº do Auto</th>
                            <th>Data Infração</th>
                            <th>Data Vencimento</th>
                            <th>Situação</th>
                            <th>Recibo Enviado em</th>
                            <th>Valor</th>
                            <th>Trâmite</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </main>

        <footer class="py-4 bg-light mt-auto">
            <div class="container-fluid px-4">
                <div class="d-flex align-items-center justify-content-between small">
                    <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
                </div>
            </div>
        </footer>
    </div>

    <!-- ============================
         SCRIPTS (ORDEM IMPORTA)
         ============================ -->
    <!-- 1) Bootstrap -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <!-- 2) jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

    <!-- 3) DataTables (necessário para construir a tabela) -->
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/2.2.2/js/dataTables.bootstrap5.min.js"></script>

    <!-- 4) Plugins de máscara -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>

    <!-- 5) Select2 (JS + i18n) -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>

    <!-- 6) Scripts do template -->
    <script src="../src/js/scripts.js"></script>

    <script>
        <?php if (!empty($linhasMultas)): ?>
            const dadosMultas = <?= json_encode($linhasMultas, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
        <?php else: ?>
            const dadosMultas = [];
        <?php endif; ?>

        function limparFiltro() {
            $("#data_inicial").val("");
            $("#data_final").val("");
            $("#incluir_finalizadas").prop("checked", false);
            window.location.href = window.location.pathname;
        }

        function exportarExcel() {
            try {
                if (typeof XLSX === 'undefined') {
                    alert('Biblioteca XLSX não carregada. Tente novamente.');
                    return;
                }
                if (dadosMultas.length === 0) {
                    alert('Nenhum dado para exportar!');
                    return;
                }

                const cabecalhos = [
                    'Matrícula condutor', 'Nome condutor', 'Situação condutor', 'Placa',
                    'Gravidade', 'Nº do Auto', 'Data Infração', 'Data Vencimento',
                    'Situação', 'Recibo Enviado em', 'Valor'
                ];

                const dadosExportacao = dadosMultas.map(item => [
                    item.matricula || '',
                    item.nome_condutor || '',
                    item.status_condutor || '',
                    item.placa || '',
                    item.gravidade || '',
                    item.auto_infracao || '',
                    item.data_infracao || '',
                    item.data_vencimento || '',
                    item.situacao_vencimento || '',
                    item.data_recibo || '',
                    item.valor || ''
                ]);

                const ws_data = [cabecalhos, ...dadosExportacao];
                const ws = XLSX.utils.aoa_to_sheet(ws_data);
                ws['!cols'] = cabecalhos.map(() => ({ wch: 20 }));

                for (let i = 0; i < cabecalhos.length; i++) {
                    const cellAddress = XLSX.utils.encode_col(i) + '1';
                    if (!ws[cellAddress]) ws[cellAddress] = {};
                    ws[cellAddress].s = {
                        font: { bold: true, color: { rgb: "FFFFFF" } },
                        fill: { fgColor: { rgb: "4472C4" } },
                        alignment: { horizontal: "center", vertical: "center" }
                    };
                }

                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "Multas DP");

                const dataAtual = new Date();
                const nomeArquivo = `multas_dp_${dataAtual.getFullYear()}-${String(dataAtual.getMonth() + 1).padStart(2, '0')}-${String(dataAtual.getDate()).padStart(2, '0')}.xlsx`;

                XLSX.writeFile(wb, nomeArquivo);
                alert(`Arquivo exportado com sucesso: ${nomeArquivo}\n(${dadosMultas.length} linhas)`);
            } catch (error) {
                console.error('Erro na exportação:', error);
                alert('Erro ao exportar: ' + error.message);
            }
        }

        $(document).ready(function () {
            console.log('DataTables disponível:', typeof $.fn.DataTable === 'function');
            console.log('Registros de multas:', dadosMultas.length);

            if (typeof $.fn.DataTable !== 'function') {
                console.error('DataTables não carregado. Confira os scripts CDN.');
                $('#tabelaMultas tbody').html('<tr><td colspan="12" class="text-center text-danger">Erro: DataTables não foi carregado.</td></tr>');
                return;
            }

            $('#tabelaMultas').DataTable({
                data: dadosMultas,
                autoWidth: false,
                columns: [
                    { data: 'matricula', defaultContent: '' },
                    { data: 'nome_condutor', defaultContent: '' },
                    { data: 'status_condutor', defaultContent: '' },
                    { data: 'placa', defaultContent: '' },
                    { data: 'gravidade', defaultContent: '' },
                    { data: 'auto_infracao', defaultContent: '' },
                    { data: 'data_infracao', defaultContent: '' },
                    { data: 'data_vencimento', defaultContent: '' },
                    {
                        data: 'situacao_vencimento',
                        defaultContent: '',
                        render: function (data, type, row) {
                            if (type !== 'display') return data;
                            const classe = row.classe_vencimento || '';
                            return `<span class="${classe}">${escaped(data)}</span>`;
                        }
                    },
                    { data: 'data_recibo', defaultContent: '' },
                    { data: 'valor', defaultContent: '' },
                    { data: 'tramite', defaultContent: '', orderable: false }
                ],
                order: [[7, 'asc']],
                language: {
                    decimal: "",
                    emptyTable: "Nada para exibir",
                    info: "Mostrando de _START_ até _END_ de _TOTAL_ registros",
                    infoEmpty: "Exibindo página 0 de 0 de 0 registros",
                    infoFiltered: "(filtrado do total de _MAX_ registros)",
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
        });

        function escaped(str) {
            if (str === null || str === undefined) return '';
            str = String(str);
            return str.replace(/[&<>]/g, function (m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
    </script>
</body>

</html>
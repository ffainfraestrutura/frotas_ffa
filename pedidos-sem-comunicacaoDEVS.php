<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$perfil = (string)($_SESSION['perfil'] ?? '');
$matricula = (string)($_SESSION['matricula'] ?? '');
if ($perfil === '' || $matricula === '') {
    header('Location: index.php');
    exit;
}
if ($perfil !== '4') {
    http_response_code(403);
    exit('Você não tem permissão.');
}
require_once __DIR__ . '/conecta2.php';
$pdo = $conexao;
header('Content-Type: text/html; charset=utf-8');

function comunicacaoEsc($valor): string
{
    return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8');
}
function comunicacaoDataValida($valor): bool
{
    if (!is_string($valor)) return false;
    $data = DateTimeImmutable::createFromFormat('!Y-m-d', $valor);
    return $data !== false && $data->format('Y-m-d') === $valor;
}
function comunicacaoData($valor): string
{
    if (!$valor) return '—';
    try {
        return (new DateTimeImmutable((string)$valor))->format('d/m/Y H:i:s');
    } catch (Exception $e) {
        return '—';
    }
}

$erro = '';
$aviso = $_SESSION['comunicacao_aviso'] ?? '';
unset($_SESSION['comunicacao_aviso']);
$_SESSION['csrf_comunicacao'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erro === '') {
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    $emLote = ($_POST['acao'] ?? '') === 'tratar_lote';
    $selecionados = $emLote ? ($_POST['ocorrencias'] ?? []) : [$_POST['ocorrencia'] ?? null];
    $ids = [];
    $selecaoValida = is_array($selecionados) && count($selecionados) > 0 && count($selecionados) <= 1000;
    if ($selecaoValida) {
        foreach ($selecionados as $selecionado) {
            $id = is_scalar($selecionado) ? filter_var($selecionado, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
            if (!$id) { $selecaoValida = false; break; }
            $ids[] = $id;
        }
        $ids = array_values(array_unique($ids));
    }
    if (!hash_equals($_SESSION['csrf_comunicacao'], $token)) {
        http_response_code(403);
        $erro = 'Formulário expirado. Recarregue a página e tente novamente.';
    } elseif (!$selecaoValida || !in_array($_POST['acao'] ?? '', ['tratar', 'tratar_lote'], true)) {
        http_response_code(400);
        $erro = 'Selecione uma ocorrência válida para tratar.';
    } else {
        try {
            $pdo->beginTransaction();
            $stmt = $pdo->prepare('SELECT alvo.id_ocorrencia, alvo.matricula, alvo.placa FROM bdfrota.tbpedidos_sem_comunicacao AS alvo
                WHERE tratado = 0 AND NOT EXISTS (
                    SELECT 1 FROM bdfrota.tbpedidos_sem_comunicacao tratada
                    WHERE tratada.matricula = alvo.matricula AND tratada.tratado = 1
                      AND DATE(tratada.data_identificacao) = DATE(alvo.data_identificacao)
                ) AND EXISTS (
                    SELECT 1 FROM (SELECT DISTINCT matricula, DATE(data_identificacao) AS dia
                        FROM bdfrota.tbpedidos_sem_comunicacao WHERE id_ocorrencia IN (' . implode(',', array_fill(0, count($ids), '?')) . ')) AS grupos
                    WHERE grupos.matricula = alvo.matricula AND grupos.dia = DATE(alvo.data_identificacao))');
            $stmt->execute($ids);
            $ocorrencias = $stmt->fetchAll(PDO::FETCH_ASSOC);
            $atualizar = $pdo->prepare('UPDATE bdfrota.tbpedidos_sem_comunicacao SET tratado = 1, data_conclusao = CURRENT_TIMESTAMP WHERE id_ocorrencia = ? AND tratado = 0');
            $log = $pdo->prepare('INSERT INTO bdfrota.tblog (data_e_hora, acao, matricula, mat_autor, valor_ant, valor_novo, tipo, placa) VALUES (CURRENT_TIMESTAMP, ?, ?, ?, 0, 1, ?, ?)');
            $quantidadeTratada = 0;
            foreach ($ocorrencias as $ocorrencia) {
                $atualizar->execute([$ocorrencia['id_ocorrencia']]);
                if ($atualizar->rowCount() === 0) continue;
                $log->execute(['Tratou ocorrencia #' . $ocorrencia['id_ocorrencia'], $ocorrencia['matricula'], $matricula, 'sem_comunicacao', $ocorrencia['placa']]);
                $quantidadeTratada++;
            }
            $pdo->commit();
            $_SESSION['comunicacao_aviso'] = $emLote
                ? $quantidadeTratada . ' ocorrência(s) marcada(s) como tratada(s).'
                : ($quantidadeTratada > 0
                ? 'Ocorrências pendentes do grupo marcadas como tratadas.'
                : 'A ocorrência já estava tratada ou não foi encontrada.');
            header('Location: pedidos-sem-comunicacao.php', true, 303);
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            error_log('Erro ao tratar ocorrência sem comunicação: ' . $e->getMessage());
            $erro = 'Não foi possível concluir o tratamento. Tente novamente.';
        }
    }
}

$registros = [];
$colaboradores = [];
$total = 0;
if ($erro === '') {
    try {
        $params = [];
        $agrupamento = ' FROM bdfrota.tbpedidos_sem_comunicacao GROUP BY matricula, DATE(data_identificacao) HAVING MAX(tratado) = 0';
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM (SELECT 1' . $agrupamento . ') AS grupos');
        foreach ($params as $chave => $valor) $stmt->bindValue($chave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->execute();
        $total = (int)$stmt->fetchColumn();
        $sqlGrupos = 'SELECT matricula, DATE(data_identificacao) AS dia' . $agrupamento;
        $stmt = $pdo->prepare("SELECT recente.id_ocorrencia, recente.matricula, recente.placa,
                recente.valor AS valor_recente, recente.origem, recente.tratado, recente.data_identificacao
            FROM (" . $sqlGrupos . ") AS grupos
            JOIN bdfrota.tbpedidos_sem_comunicacao recente ON recente.id_ocorrencia = (
                SELECT ultima.id_ocorrencia FROM bdfrota.tbpedidos_sem_comunicacao ultima
                WHERE ultima.matricula = grupos.matricula AND DATE(ultima.data_identificacao) = grupos.dia
                ORDER BY ultima.data_identificacao DESC, ultima.id_ocorrencia DESC LIMIT 1
            ) ORDER BY recente.data_identificacao DESC, recente.id_ocorrencia DESC");
        foreach ($params as $chave => $valor) $stmt->bindValue($chave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->execute();
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($registros) {
            $matriculas = array_values(array_unique(array_column($registros, 'matricula')));
            $stmt = $pdo->prepare("SELECT f.matricula, f.nome, f.uf_trabalho, f.codempresa,
                    uc.nome AS nome_coordenador, ug.nome AS nome_gerente
                FROM bdcorp.tbfuncionario f
                LEFT JOIN bdcorp.tbusuario u ON u.matricula = f.matricula
                LEFT JOIN bdcorp.tbsupervisor sup ON u.idtbsupervisor = sup.idtbsupervisor
                LEFT JOIN bdcorp.tbcoord coord ON sup.idtbcoordenador = coord.idtbcoordenador
                LEFT JOIN bdcorp.tbgerente ger ON coord.idtbgerente = ger.idtbgerente
                LEFT JOIN bdcorp.tbusuario uc ON uc.matricula = coord.matricula
                LEFT JOIN bdcorp.tbusuario ug ON ug.matricula = ger.matricula
                WHERE f.matricula IN ("
                . implode(',', array_fill(0, count($matriculas), '?'))
                . ") ORDER BY (LOWER(TRIM(f.status)) = 'ativo') DESC, f.idtbfuncionario DESC");
            $stmt->execute($matriculas);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $colaborador) {
                $colaboradores[$colaborador['matricula']] ??= $colaborador;
            }
        }
    } catch (PDOException $e) {
        error_log('Erro ao listar pedidos sem comunicação: ' . $e->getMessage());
        $erro = 'Não foi possível carregar as ocorrências. Tente novamente.';
    }
}

?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pedidos sem comunicação — FFA Frotas</title>
    <link rel="icon" type="image/png" href="src/images/favicon.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="src/css/styles.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">
<?php include __DIR__ . '/menu.php'; ?>
<div id="layoutSidenav_content">
    <main class="container-fluid px-3 px-md-4 py-4">
        <h1 class="h3">Pedidos sem comunicação</h1>
        <!-- <p class="text-muted">Uma ocorrência por matrícula e dia: a mais recente, somente quando nenhuma ocorrência dessa matrícula foi tratada no dia. Tratar um grupo conclui todas as suas ocorrências pendentes do dia.</p> -->
        <?php if ($aviso): ?><div class="alert alert-success" role="status"><?= comunicacaoEsc($aviso) ?></div><?php endif; ?>
        <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= comunicacaoEsc($erro) ?></div><?php endif; ?>
        <div id="atalhosComunicacao" class="d-flex flex-wrap gap-2">
            <a href="relsaldoveiculos.php" class="btn btn-success">Inserir saldo</a>
            <a href="gestao/listagemcnh.php" class="btn btn-primary">Listagem de CNHs</a>
            <button type="button" id="exportarExcel" class="btn btn-outline-success">Exportar Excel</button>
        </div>
        <div class="card">
            <div class="card-header">Grupos encontrados: <?= $total ?></div>
            <form id="tratar-lote" method="post" action="pedidos-sem-comunicacao.php" class="p-3" onsubmit="if (!document.querySelector('.selecionar-ocorrencia:checked')) { alert('Selecione ao menos uma ocorrência.'); return false; } return confirm('Marcar todas as ocorrências pendentes dos grupos selecionados como tratadas?');">
                <input type="hidden" name="csrf" value="<?= comunicacaoEsc($_SESSION['csrf_comunicacao']) ?>">
                <input type="hidden" name="acao" value="tratar_lote">
                <button type="submit" class="btn btn-success">Marcar selecionados como tratados</button>
                <!-- <small class="text-muted ms-2">Seleção nesta página.</small> -->
            </form>
            <div class="table-responsive">
                <table id="tabelaComunicacao" class="table table-striped table-hover align-middle mb-0">
                    <thead><tr><th><input type="checkbox" class="form-check-input" aria-label="Selecionar todas as pendentes desta página" onclick="document.querySelectorAll('.selecionar-ocorrencia').forEach(item => item.checked = this.checked);"></th><th>Nome</th><th>Matrícula</th><th>UF trabalho</th><th>Operadora</th><th>Placa</th><th>Valor solicitado</th><th>Origem</th><th>Identificação</th></tr></thead>
                    <tbody>
                    <?php foreach ($registros as $registro): ?>
                        <tr>
                            <td><?php if ((int)$registro['tratado'] === 0): ?><input type="checkbox" form="tratar-lote" name="ocorrencias[]" value="<?= comunicacaoEsc($registro['id_ocorrencia']) ?>" class="form-check-input selecionar-ocorrencia" aria-label="Selecionar ocorrência <?= comunicacaoEsc($registro['id_ocorrencia']) ?>"><?php endif; ?></td>
                            <td><?= comunicacaoEsc($colaboradores[$registro['matricula']]['nome'] ?? '—') ?></td>
                            <td><?= comunicacaoEsc($registro['matricula']) ?></td>
                            <td><?= comunicacaoEsc($colaboradores[$registro['matricula']]['uf_trabalho'] ?? '—') ?></td>
                            <td><?= comunicacaoEsc(['1' => 'Ticket Log', '2' => 'Valecard'][(string)($colaboradores[$registro['matricula']]['codempresa'] ?? '')] ?? '—') ?></td>
                            <td class="text-nowrap"><?= comunicacaoEsc($registro['placa']) ?></td>
                            <td><?= $registro['valor_recente'] !== null ? 'R$ ' . number_format((float)$registro['valor_recente'], 2, ',', '.') : '—' ?></td>
                            <td><?= comunicacaoEsc((int)$registro['origem'] === 1 ? 'Coordenador: ' . ($colaboradores[$registro['matricula']]['nome_coordenador'] ?? 'Não identificado') : 'Gerente: ' . ($colaboradores[$registro['matricula']]['nome_gerente'] ?? 'Não identificado')) ?></td>
                            <td class="text-nowrap" data-order="<?= comunicacaoEsc($registro['data_identificacao']) ?>"><?= comunicacaoEsc(comunicacaoData($registro['data_identificacao'])) ?></td>

                        </tr>
                    <?php endforeach; ?>

                    </tbody>
                </table>
            </div>

        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="src/js/scripts.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
<script src="https://cdn.sheetjs.com/xlsx-0.20.2/package/dist/xlsx.full.min.js" crossorigin="anonymous"></script>
<script>
$(function () {
    const tabela = $('#tabelaComunicacao').DataTable({
        order: [], pageLength: 50, stateSave: true, stateDuration: -1,
        columnDefs: [{targets: 0, orderable: false, searchable: false}],
        dom: '<"d-flex flex-wrap align-items-center justify-content-between gap-2 p-3"<"atalhos-comunicacao">f>rt<"d-flex flex-wrap justify-content-between gap-2 p-3"lip>',
        language: {search: 'Buscar:', searchPlaceholder: 'Nome, matrícula ou placa', lengthMenu: 'Exibir _MENU_', info: '_START_ a _END_ de _TOTAL_', infoEmpty: 'Nenhuma ocorrência', infoFiltered: '(de _MAX_ registros)', zeroRecords: 'Nenhuma ocorrência encontrada', emptyTable: 'Nenhuma ocorrência encontrada', paginate: {previous: 'Anterior', next: 'Próxima'}},
        initComplete: function () {
            this.api().table().container().querySelector('.atalhos-comunicacao').appendChild(document.getElementById('atalhosComunicacao'));
        }
    });
    document.getElementById('exportarExcel').addEventListener('click', function () {
        if (typeof XLSX === 'undefined') {
            alert('Não foi possível carregar a exportação Excel. Atualize a página e tente novamente.');
            return;
        }
        const linhas = tabela.rows({search: 'applied', order: 'applied'}).nodes().toArray();
        if (linhas.length === 0) {
            alert('Nenhuma ocorrência para exportar.');
            return;
        }
        const cabecalho = Array.from(document.querySelectorAll('#tabelaComunicacao thead th')).slice(1).map(celula => celula.textContent.trim());
        const dados = [cabecalho, ...linhas.map(linha => Array.from(linha.cells).slice(1).map(celula => celula.textContent.trim()))];
        const planilha = XLSX.utils.aoa_to_sheet(dados);
        const arquivo = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(arquivo, planilha, 'Ocorrências');
        XLSX.writeFile(arquivo, 'pedidos-sem-comunicacao_' + new Date().toISOString().slice(0, 10) + '.xlsx');
    });
    let tratando = false;
    document.getElementById('tratar-lote').addEventListener('submit', function (evento) {
        if (!evento.defaultPrevented) tratando = true;
    });
    setInterval(function () {
        const selecionadas = $(tabela.rows().nodes()).find('.selecionar-ocorrencia:checked').length;
        if (!tratando && selecionadas === 0) window.location.reload();
    }, 5 * 60 * 1000);
});
</script>
</body>
</html>
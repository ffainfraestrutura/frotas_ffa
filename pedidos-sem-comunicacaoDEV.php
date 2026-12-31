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

$hoje = new DateTimeImmutable('today');
$inicioPadrao = $hoje->modify('-' . ((int)$hoje->format('N') - 1) . ' days')->format('Y-m-d');
$tratado = is_string($_GET['tratado'] ?? null) ? $_GET['tratado'] : '0';
$inicio = $_GET['inicio'] ?? $inicioPadrao;
$fim = $_GET['fim'] ?? $hoje->format('Y-m-d');
$busca = is_string($_GET['busca'] ?? null) ? trim($_GET['busca']) : '';
$erro = '';
$aviso = $_SESSION['comunicacao_aviso'] ?? '';
unset($_SESSION['comunicacao_aviso']);
if (!in_array($tratado, ['0', '1', 'todos'], true) || !comunicacaoDataValida($inicio) || !comunicacaoDataValida($fim) || $inicio > $fim) {
    http_response_code(400);
    $erro = 'Informe um período válido, com a data inicial anterior ou igual à final.';
}
$filtros = ['tratado' => $tratado, 'inicio' => is_string($inicio) ? $inicio : '', 'fim' => is_string($fim) ? $fim : '', 'busca' => $busca];
$pagina = filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1;
$_SESSION['csrf_comunicacao'] ??= bin2hex(random_bytes(32));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $erro === '') {
    $token = is_string($_POST['csrf'] ?? null) ? $_POST['csrf'] : '';
    $emLote = ($_POST['acao'] ?? '') === 'tratar_lote';
    $selecionados = $emLote ? ($_POST['ocorrencias'] ?? []) : [$_POST['ocorrencia'] ?? null];
    $ids = [];
    $selecaoValida = is_array($selecionados) && count($selecionados) > 0 && count($selecionados) <= 50;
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
            $stmt = $pdo->prepare('UPDATE bdfrota.tbpedidos_sem_comunicacao AS alvo SET tratado = 1, data_conclusao = CURRENT_TIMESTAMP
                WHERE tratado = 0 AND EXISTS (
                    SELECT 1 FROM (SELECT DISTINCT matricula, DATE(data_identificacao) AS dia, origem
                        FROM bdfrota.tbpedidos_sem_comunicacao WHERE id_ocorrencia IN (' . implode(',', array_fill(0, count($ids), '?')) . ')) AS grupos
                    WHERE grupos.matricula = alvo.matricula AND grupos.dia = DATE(alvo.data_identificacao) AND grupos.origem = alvo.origem)');
            $stmt->execute($ids);
            $_SESSION['comunicacao_aviso'] = $emLote
                ? $stmt->rowCount() . ' ocorrência(s) marcada(s) como tratada(s).'
                : ($stmt->rowCount() > 0
                ? 'Ocorrências pendentes do grupo marcadas como tratadas.'
                : 'A ocorrência já estava tratada ou não foi encontrada.');
            header('Location: pedidos-sem-comunicacao.php?' . http_build_query($filtros + ['pagina' => $pagina]), true, 303);
            exit;
        } catch (PDOException $e) {
            error_log('Erro ao tratar ocorrência sem comunicação: ' . $e->getMessage());
            $erro = 'Não foi possível concluir o tratamento. Tente novamente.';
        }
    }
}

$registros = [];
$colaboradores = [];
$total = 0;
$ultimaPagina = 1;
$limite = 50;
if ($erro === '') {
    try {
        $where = 'data_identificacao >= :inicio AND data_identificacao < :fim';
        $params = [':inicio' => $inicio . ' 00:00:00', ':fim' => (new DateTimeImmutable($fim))->modify('+1 day')->format('Y-m-d H:i:s')];
        $having = '';
        if ($tratado !== 'todos') {
            $having = ' HAVING MIN(tratado) = :tratado';
            $params[':tratado'] = (int)$tratado;
        }
        if ($busca !== '') {
            $having .= ($having === '' ? ' HAVING ' : ' AND ') . "MAX(matricula LIKE :busca_matricula ESCAPE '!' OR placa LIKE :busca_placa ESCAPE '!') = 1";
            $termoBusca = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $busca) . '%';
            $params[':busca_matricula'] = $termoBusca;
            $params[':busca_placa'] = $termoBusca;
        }
        $agrupamento = ' FROM bdfrota.tbpedidos_sem_comunicacao WHERE ' . $where
            . ' GROUP BY matricula, DATE(data_identificacao), origem' . $having;
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM (SELECT 1' . $agrupamento . ') AS grupos');
        foreach ($params as $chave => $valor) $stmt->bindValue($chave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->execute();
        $total = (int)$stmt->fetchColumn();
        $ultimaPagina = max(1, (int)ceil($total / $limite));
        $pagina = min($pagina, $ultimaPagina);
        $stmt = $pdo->prepare("SELECT MIN(id_ocorrencia) AS id_ocorrencia, GROUP_CONCAT(DISTINCT tipo_pedido) AS tipo_pedido, GROUP_CONCAT(DISTINCT id_pedido) AS id_pedido, matricula, GROUP_CONCAT(DISTINCT placa) AS placa, GROUP_CONCAT(DISTINCT valor) AS valores, origem, MIN(tratado) AS tratado, MIN(data_identificacao) AS data_identificacao, CASE WHEN MIN(tratado) = 1 THEN MAX(data_conclusao) ELSE NULL END AS data_conclusao, COUNT(*) AS quantidade" . $agrupamento . ' ORDER BY data_identificacao DESC, id_ocorrencia DESC LIMIT :limite OFFSET :offset');
        foreach ($params as $chave => $valor) $stmt->bindValue($chave, $valor, is_int($valor) ? PDO::PARAM_INT : PDO::PARAM_STR);
        $stmt->bindValue(':limite', $limite, PDO::PARAM_INT);
        $stmt->bindValue(':offset', ($pagina - 1) * $limite, PDO::PARAM_INT);
        $stmt->execute();
        $registros = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($registros) {
            $matriculas = array_values(array_unique(array_column($registros, 'matricula')));
            $stmt = $pdo->prepare("SELECT matricula, uf_trabalho, codempresa FROM bdcorp.tbfuncionario WHERE matricula IN ("
                . implode(',', array_fill(0, count($matriculas), '?'))
                . ") ORDER BY (LOWER(TRIM(status)) = 'ativo') DESC, idtbfuncionario DESC");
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
$linkPagina = static fn($numero) => 'pedidos-sem-comunicacao.php?' . http_build_query($filtros + ['pagina' => $numero]);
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
    <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
</head>
<body class="sb-nav-fixed">
<?php include __DIR__ . '/menu.php'; ?>
<div id="layoutSidenav_content">
    <main class="container-fluid px-3 px-md-4 py-4">
        <h1 class="h3">Pedidos sem comunicação</h1>
        <p class="text-muted">O período considera a data de identificação.</p>
        <?php if ($aviso): ?><div class="alert alert-success" role="status"><?= comunicacaoEsc($aviso) ?></div><?php endif; ?>
        <?php if ($erro): ?><div class="alert alert-danger" role="alert"><?= comunicacaoEsc($erro) ?></div><?php endif; ?>
        <form method="get" class="card card-body mb-4">
            <div class="row g-3 align-items-end">
                <div class="col-12">
                    <label for="busca" class="form-label">Buscar</label>
                    <input type="search" name="busca" id="busca" value="<?= comunicacaoEsc($busca) ?>" class="form-control" placeholder="Matrícula ou placa">
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="tratado" class="form-label">Tratado</label>
                    <select name="tratado" id="tratado" class="form-select">
                        <option value="0" <?= $tratado === '0' ? 'selected' : '' ?>>Não</option>
                        <option value="1" <?= $tratado === '1' ? 'selected' : '' ?>>Sim</option>
                        <option value="todos" <?= $tratado === 'todos' ? 'selected' : '' ?>>Todos</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="inicio" class="form-label">Data inicial</label>
                    <input type="date" name="inicio" id="inicio" value="<?= comunicacaoEsc($filtros['inicio']) ?>" class="form-control" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <label for="fim" class="form-label">Data final</label>
                    <input type="date" name="fim" id="fim" value="<?= comunicacaoEsc($filtros['fim']) ?>" class="form-control" required>
                </div>
                <div class="col-12 col-sm-6 col-lg-3 d-flex gap-2">
                    <button type="submit" class="btn btn-success">Filtrar</button>
                    <a href="pedidos-sem-comunicacao.php" class="btn btn-outline-secondary">Limpar</a>
                </div>
            </div>
        </form>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <a href="relsaldoveiculos.php" class="btn btn-success">Inserir saldo</a>
            <a href="gestao/listagemcnh.php" class="btn btn-primary">Listagem de CNHs</a>
        </div>
        <div class="card">
            <div class="card-header">Colaboradores: <?= $total ?></div>
            <form id="tratar-lote" method="post" action="<?= comunicacaoEsc($linkPagina($pagina)) ?>" class="p-3" onsubmit="if (!document.querySelector('.selecionar-ocorrencia:checked')) { alert('Selecione ao menos uma ocorrência.'); return false; } return confirm('Gostaria de marcar a ocorrência selecionada como tratada?');">
                <input type="hidden" name="csrf" value="<?= comunicacaoEsc($_SESSION['csrf_comunicacao']) ?>">
                <input type="hidden" name="acao" value="tratar_lote">
                <button type="submit" class="btn btn-success">Marcar selecionados como tratados</button>
                <!-- <small class="text-muted ms-2">Seleção nesta página.</small> -->
            </form>
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead><tr><th><input type="checkbox" class="form-check-input" aria-label="Selecionar todas as pendentes desta página" onclick="document.querySelectorAll('.selecionar-ocorrencia').forEach(item => item.checked = this.checked);"></th><th>Ocorrências</th><th>Pedido</th><th>Tipo</th><th>Matrícula</th><th>UF trabalho</th><th>Operadora</th><th>Placa</th><th>Valor solicitado</th><th>Origem</th><th>Identificação</th><th>Tratado</th><th>Conclusão</th></tr></thead>
                    <tbody>
                    <?php foreach ($registros as $registro): ?>
                        <tr>
                            <td><?php if ((int)$registro['tratado'] === 0): ?><input type="checkbox" form="tratar-lote" name="ocorrencias[]" value="<?= comunicacaoEsc($registro['id_ocorrencia']) ?>" class="form-check-input selecionar-ocorrencia" aria-label="Selecionar ocorrência <?= comunicacaoEsc($registro['id_ocorrencia']) ?>"><?php endif; ?></td>
                            <td><?= (int)$registro['quantidade'] ?></td>
                            <td><?= comunicacaoEsc($registro['id_pedido']) ?></td>
                            <td><?= comunicacaoEsc(['tecnico' => 'Técnico', 'supervisor' => 'Supervisor'][$registro['tipo_pedido']] ?? $registro['tipo_pedido']) ?></td>
                            <td><?= comunicacaoEsc($registro['matricula']) ?></td>
                            <td><?= comunicacaoEsc($colaboradores[$registro['matricula']]['uf_trabalho'] ?? '—') ?></td>
                            <td><?= comunicacaoEsc(['1' => 'Ticket Log', '2' => 'Valecard'][(string)($colaboradores[$registro['matricula']]['codempresa'] ?? '')] ?? '—') ?></td>
                            <td class="text-nowrap"><?= comunicacaoEsc($registro['placa']) ?></td>
                            <td><?= comunicacaoEsc(implode(' / ', array_map(static fn($valor) => 'R$ ' . number_format((float)$valor, 2, ',', '.'), array_filter(explode(',', (string)($registro['valores'] ?? '')), static fn($valor) => $valor !== '')))) ?: '—' ?></td>
                            <td><?= comunicacaoEsc([1 => 'Coordenador', 2 => 'Gerente'][(int)$registro['origem']] ?? '—') ?></td>
                            <td class="text-nowrap"><?= comunicacaoEsc(comunicacaoData($registro['data_identificacao'])) ?></td>
                            <td><span class="badge bg-<?= (int)$registro['tratado'] === 1 ? 'success' : 'warning text-dark' ?>"><?= (int)$registro['tratado'] === 1 ? 'Sim' : 'Não' ?></span></td>
                            <td class="text-nowrap"><?= comunicacaoEsc(comunicacaoData($registro['data_conclusao'])) ?></td>

                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$registros): ?><tr><td colspan="13" class="text-center py-4">Nenhuma ocorrência para os filtros selecionados.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span>Página <?= $pagina ?> de <?= $ultimaPagina ?> · <?= $total ?> grupo(s)</span>
                <div class="d-flex gap-2">
                    <?php if ($pagina > 1): ?><a class="btn btn-sm btn-outline-primary" href="<?= comunicacaoEsc($linkPagina($pagina - 1)) ?>">Anterior</a><?php endif; ?>
                    <?php if ($pagina < $ultimaPagina): ?><a class="btn btn-sm btn-outline-primary" href="<?= comunicacaoEsc($linkPagina($pagina + 1)) ?>">Próxima</a><?php endif; ?>
                </div>
            </div>
        </div>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="src/js/scripts.js"></script>
</body>
</html>
<?php
require_once __DIR__ . '/database.php';

/** Centraliza as consultas PDO dos pedidos de cota, logs e notificações. */
function app_query_create_quota_request(PDO $pdo, string $origin, array $data): bool
{
    $tables = [
        'supervisor' => 'bdfrota.tbpedidossupcota',
        'coordenador' => 'bdfrota.tbpedidoscoordcota',
    ];
    if (!isset($tables[$origin])) {
        throw new InvalidArgumentException('Origem de solicitação inválida.');
    }

    $sql = 'INSERT INTO ' . $tables[$origin] . ' (matricula, valor, justificativa, data) '
        . 'VALUES (:matricula, :valor, :justificativa, :data)';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':matricula' => $data['matricula'],
        ':valor' => $data['valor'],
        ':justificativa' => $data['justificativa'],
        ':data' => $data['data'],
    ]);
}

function app_query_create_director_budget_request(PDO $pdo, array $data): bool
{
    $statement = $pdo->prepare(
        'INSERT INTO bdfrota.tbpedidosdiretor (matricula, valor, justificativa, data) '
        . 'VALUES (:matricula, :valor, :justificativa, :data)'
    );
    return $statement->execute([
        ':matricula' => $data['matricula'],
        ':valor' => $data['valor'],
        ':justificativa' => $data['justificativa'],
        ':data' => $data['data'],
    ]);
}

function app_query_insert_log(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO bdfrota.tblog '
        . '(data_e_hora, acao, flag, matricula, mat_autor, valor_ant, valor_novo) '
        . 'VALUES (:datahora, :acao, :flag, :matricula, :mat_autor, :valor_ant, :valor_novo)'
    );

    return $stmt->execute([
        ':datahora' => $data['datahora'],
        ':acao' => $data['acao'],
        ':flag' => $data['flag'],
        ':matricula' => $data['matricula'],
        ':mat_autor' => $data['mat_autor'] ?: null,
        ':valor_ant' => ($data['valor_ant'] === '' || $data['valor_ant'] === null)
            ? null
            : $data['valor_ant'],
        ':valor_novo' => ($data['valor_novo'] === '' || $data['valor_novo'] === null)
            ? null
            : $data['valor_novo'],
    ]);
}

function app_query_insert_log_new(PDO $pdo, array $data): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO bdfrota.tblog (data_e_hora, acao, matricula, mat_autor, tipo, placa) '
        . 'VALUES (:datahora, :acao, :matricula, :mat_autor, :tipo, :placa)'
    );
    return $stmt->execute([
        ':datahora' => $data['datahora'],
        ':acao' => $data['acao'],
        ':matricula' => $data['matricula'],
        ':mat_autor' => $data['mat_autor'],
        ':tipo' => $data['tipo'],
        ':placa' => $data['placa'],
    ]);
}

function app_query_mark_notification_viewed(PDO $pdo, string $matricula, int $referenceId): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO bdfrota.tbnotificacoes_visualizadas '
        . '(matricula, tipo_notificacao, referencia_id, data_visualizacao) '
        . "VALUES (:matricula, 'manutencao', :referencia_id, NOW()) "
        . 'ON DUPLICATE KEY UPDATE data_visualizacao = NOW()'
    );
    return $stmt->execute([
        ':matricula' => $matricula,
        ':referencia_id' => $referenceId,
    ]);
}

/** Seleciona a conexão PDO já exposta pelo conector carregado pela página. */
function app_default_connection(): PDO
{
    foreach (['conexao', 'conn', 'con', 'db', 'conexao05', 'connBdPonto'] as $name) {
        if (($GLOBALS[$name] ?? null) instanceof PDO) {
            return $GLOBALS[$name];
        }
    }
    return app_db('FROTAS');
}

/** Executa SQL pela camada PDO centralizada; aceita a forma ($sql) ou ($pdo, $sql). */
function app_query($connectionOrSql, $sqlOrConnection = null, array $params = [])
{
    if ($connectionOrSql instanceof PDO) {
        $pdo = $connectionOrSql;
        $sql = (string) $sqlOrConnection;
    } else {
        $sql = (string) $connectionOrSql;
        $pdo = $sqlOrConnection instanceof PDO ? $sqlOrConnection : app_default_connection();
        if (is_array($sqlOrConnection)) {
            $params = $sqlOrConnection;
        }
    }
    try {
        $statement = $pdo->prepare($sql);
        $statement->execute($params ?: []);
        $GLOBALS['app_db_last_statement'] = $statement;
        $GLOBALS['app_db_last_error'] = '';
        return $statement;
    } catch (PDOException $exception) {
        $GLOBALS['app_db_last_error'] = $exception->getMessage();
        return false;
    }
}

/** Caminho central para consultas PDO que mantêm as exceções nativas do driver. */
function app_query_strict(PDO $pdo, string $sql, array $params = []): PDOStatement
{
    $statement = $pdo->prepare($sql);
    $statement->execute($params);
    $GLOBALS['app_db_last_statement'] = $statement;
    $GLOBALS['app_db_last_error'] = '';
    return $statement;
}

function app_prepare_strict(PDO $pdo, string $sql): PDOStatement
{
    return $pdo->prepare($sql);
}

function app_exec_strict(PDO $pdo, string $sql)
{
    return $pdo->exec($sql);
}

function app_db_error($connection = null): string
{
    if (!empty($GLOBALS['app_db_last_error'])) {
        return (string) $GLOBALS['app_db_last_error'];
    }
    if ($connection instanceof PDO) {
        $info = $connection->errorInfo();
        return (string) ($info[2] ?? '');
    }
    return '';
}

function app_fetch_array($statement, $mode = PDO::FETCH_BOTH)
{
    return $statement instanceof PDOStatement ? $statement->fetch($mode) : false;
}

function app_fetch_assoc($statement)
{
    return $statement instanceof PDOStatement ? $statement->fetch(PDO::FETCH_ASSOC) : false;
}

function app_fetch_row($statement)
{
    return $statement instanceof PDOStatement ? $statement->fetch(PDO::FETCH_NUM) : false;
}

function app_fetch_object($statement)
{
    return $statement instanceof PDOStatement ? $statement->fetch(PDO::FETCH_OBJ) : false;
}

function app_fetch_all($statement, $mode = PDO::FETCH_ASSOC): array
{
    return $statement instanceof PDOStatement ? $statement->fetchAll($mode) : [];
}

function app_num_rows($statement): int
{
    return $statement instanceof PDOStatement ? $statement->rowCount() : 0;
}

function app_insert_id($connection = null)
{
    $pdo = $connection instanceof PDO ? $connection : app_default_connection();
    return $pdo->lastInsertId();
}

function app_affected_rows($statement = null): int
{
    if ($statement instanceof PDOStatement) {
        return $statement->rowCount();
    }
    $last = $GLOBALS['app_db_last_statement'] ?? null;
    return $last instanceof PDOStatement ? $last->rowCount() : 0;
}

/** Mantém compatibilidade temporária com pontos que interpolam valores em SQL antigo. */
function app_escape_string($connectionOrValue, $value = null): string
{
    $pdo = $connectionOrValue instanceof PDO ? $connectionOrValue : app_default_connection();
    $raw = $connectionOrValue instanceof PDO ? (string) $value : (string) $connectionOrValue;
    $quoted = $pdo->quote($raw, PDO::PARAM_STR);
    return $quoted === false ? '' : substr($quoted, 1, -1);
}

function app_db_close($connection = null): bool
{
    return true;
}

function app_db_ping(PDO $connection): bool
{
    try {
        return $connection->query('SELECT 1') !== false;
    } catch (PDOException $exception) {
        $GLOBALS['app_db_last_error'] = $exception->getMessage();
        return false;
    }
}

function app_db_set_charset(PDO $connection, string $charset): bool
{
    return true; // charset is fixed in the PDO DSN by app_db().
}

function app_db_report(...$flags): bool
{
    return true; // PDO connections already use exception mode.
}

function app_db_errno(PDO $connection = null): int
{
    $pdo = $connection instanceof PDO ? $connection : app_default_connection();
    $info = $pdo->errorInfo();
    return (int) ($info[1] ?? 0);
}

function app_db_free_result($statement): bool
{
    return $statement instanceof PDOStatement ? $statement->closeCursor() : false;
}

/** Cria um statement PDO para consultas legadas migradas para a camada comum. */
function app_prepare(PDO $pdo, string $sql)
{
    try {
        return $pdo->prepare($sql);
    } catch (PDOException $exception) {
        $GLOBALS['app_db_last_error'] = $exception->getMessage();
        return false;
    }
}

/** Liga variáveis por posição, preservando a semântica de bind_param. */
function app_stmt_bind_param(PDOStatement $statement, string $types, &...$values): bool
{
    try {
        foreach ($values as $index => &$value) {
            $type = $types[$index] ?? 's';
            $pdoType = $type === 'i' ? PDO::PARAM_INT : ($type === 'b' ? PDO::PARAM_LOB : PDO::PARAM_STR);
            $statement->bindParam($index + 1, $value, $pdoType);
        }
        unset($value);
        return true;
    } catch (Throwable $exception) {
        $GLOBALS['app_db_last_error'] = $exception->getMessage();
        return false;
    }
}

function app_stmt_bind_result(PDOStatement $statement, &...$values): bool
{
    $GLOBALS['app_stmt_result_bindings'][spl_object_id($statement)] = [];
    foreach ($values as &$value) {
        $GLOBALS['app_stmt_result_bindings'][spl_object_id($statement)][] =& $value;
    }
    unset($value);
    return true;
}

function app_stmt_fetch(PDOStatement $statement): bool
{
    $row = $statement->fetch(PDO::FETCH_NUM);
    if ($row === false) {
        return false;
    }
    $bindings = $GLOBALS['app_stmt_result_bindings'][spl_object_id($statement)] ?? [];
    foreach ($bindings as $index => &$binding) {
        $binding = $row[$index] ?? null;
    }
    unset($binding);
    return true;
}

function app_stmt_store_result(PDOStatement $statement): bool
{
    return true;
}

function app_stmt_num_rows(PDOStatement $statement): int
{
    return $statement->rowCount();
}

function app_stmt_execute(PDOStatement $statement, ?array $params = null): bool
{
    return $params === null ? $statement->execute() : $statement->execute($params);
}

function app_stmt_get_result($statement)
{
    return $statement instanceof PDOStatement ? $statement : false;
}

function app_stmt_close($statement): bool
{
    if (!$statement instanceof PDOStatement) {
        return false;
    }
    unset($GLOBALS['app_stmt_result_bindings'][spl_object_id($statement)]);
    return $statement->closeCursor();
}

function app_stmt_affected_rows($statement): int
{
    return $statement instanceof PDOStatement ? $statement->rowCount() : 0;
}

function app_stmt_error($statement = null): string
{
    return app_db_error();
}

function app_transaction_begin(PDO $pdo): bool
{
    return $pdo->beginTransaction();
}

function app_transaction_commit(PDO $pdo): bool
{
    return $pdo->commit();
}

function app_transaction_rollback(PDO $pdo): bool
{
    return $pdo->rollBack();
}

function app_query_update_queue_processed(PDO $pdo, int $messageId): int
{
    $stmt = $pdo->prepare(
        'UPDATE queue_ocorrencia_resposta '
        . 'SET processed_at = NOW() WHERE id = :id AND processed_at IS NULL'
    );
    $stmt->execute([':id' => $messageId]);
    return $stmt->rowCount();
}

function app_query_list_queue_messages(PDO $pdo, string $status, string $startDate, string $endDate): array
{
    $conditions = [
        "TRIM(COALESCE(q.resposta, '')) <> ''",
        "q.telefone IS NOT NULL AND TRIM(COALESCE(q.telefone, '')) <> ''",
    ];
    $params = [];
    if ($status === 'pendentes') {
        $conditions[] = 'q.processed_at IS NULL';
    } elseif ($status === 'processados') {
        $conditions[] = 'q.processed_at IS NOT NULL';
    }
    if ($startDate !== '') {
        $conditions[] = 'DATE(q.created_at) >= :data_inicio';
        $params[':data_inicio'] = $startDate;
    }
    if ($endDate !== '') {
        $conditions[] = 'DATE(q.created_at) <= :data_fim';
        $params[':data_fim'] = $endDate;
    }
    $sql = 'SELECT q.*, o.tipodechamado, o.observacao, o.data_fech '
        . 'FROM queue_ocorrencia_resposta q '
        . 'LEFT JOIN tbchamados o ON o.idtbchamados = q.idtbchamados '
        . 'WHERE ' . implode(' AND ', $conditions) . ' ORDER BY q.id DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_find_employee(PDO $pdo, string $matricula)
{
    $stmt = $pdo->prepare('SELECT * FROM bdcorp.tbfuncionario WHERE matricula = :matricula');
    $stmt->execute([':matricula' => $matricula]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

function app_query_remanejamento_saldo_between(PDO $pdo, string $start, string $end): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM bdfrota.tbremanejamentosaldo '
        . 'WHERE data_hora_transferencia BETWEEN :inicio AND :fim'
    );
    $stmt->execute([':inicio' => $start, ':fim' => $end]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_historico_uso_indevido(PDO $pdo, string $matricula): array
{
    $stmt = $pdo->prepare(
        'SELECT f.matricula, f.nome, dui.data_ocorrencia, dui.placa, dui.kmtotal, '
        . 'f.ccusto, dui.tipo_uso_indevido, dui.valor_desconto '
        . 'FROM bdfrota.tbdescontousoindevido dui '
        . 'JOIN bdcorp.tbfuncionario f ON f.matricula = dui.matricula '
        . 'WHERE f.matricula = :matricula '
        . 'AND DATE(data_ocorrencia) BETWEEN CURDATE() - INTERVAL 180 DAY AND CURDATE() '
        . 'AND aval_coordenador = 1 ORDER BY data_ocorrencia DESC'
    );
    $stmt->execute([':matricula' => $matricula]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_historico_pedidos_frota(PDO $pdo): array
{
    $stmt = $pdo->query(
        'SELECT p.idtbpedidosgerente AS id_pedido, p.matricula, p.valor, '
        . 'p.justificativa, p.data, p.flag, COALESCE(f.nome, p.matricula) AS solicitante '
        . 'FROM bdfrota.tbpedidosgerente p '
        . 'LEFT JOIN bdcorp.tbfuncionario f ON f.matricula = p.matricula '
        . 'WHERE p.flag IN (1, 2) ORDER BY p.data DESC'
    );
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_historico_pedidos_orcamento(PDO $pdo, string $kind, ?string $matricula = null): array
{
    $selectManager = 'SELECT p.idtbpedidosgerente AS id_pedido, p.matricula, p.valor, '
        . 'p.justificativa, p.data, p.flag, COALESCE(f.nome, p.matricula) AS solicitante '
        . 'FROM bdfrota.tbpedidosgerente p LEFT JOIN bdcorp.tbfuncionario f ON f.matricula = p.matricula';
    $selectDirector = 'SELECT p.idtbpedidosdiretor AS id_pedido, p.matricula, p.valor, '
        . 'p.justificativa, p.data, p.flag, COALESCE(f.nome, p.matricula) AS solicitante '
        . 'FROM bdfrota.tbpedidosdiretor p LEFT JOIN bdcorp.tbfuncionario f ON f.matricula = p.matricula';
    if ($kind === 'manager_all') {
        $sql = $selectManager;
    } elseif ($kind === 'manager_by_matricula') {
        $sql = $selectManager . ' WHERE p.matricula = :matricula';
    } elseif ($kind === 'director_by_matricula') {
        $sql = $selectDirector . ' WHERE p.matricula = :matricula';
    } elseif ($kind === 'director_managers') {
        $sql = $selectDirector
            . ' INNER JOIN bdcorp.tbgerente g ON g.matricula = p.matricula'
            . ' INNER JOIN bdcorp.tbdiretor d ON d.id = g.idtbdiretor'
            . ' WHERE d.matricula = :matricula';
    } else {
        throw new InvalidArgumentException('Tipo de histórico inválido.');
    }
    $stmt = $pdo->prepare($sql);
    $params = $matricula === null ? [] : [':matricula' => $matricula];
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_insert_operadora_clarotim(PDO $pdo, string $matricula, string $data, string $operadora): bool
{
    $stmt = $pdo->prepare(
        'INSERT INTO bdfrota.tbclarotim (matricula, data, operadora) '
        . 'VALUES (:matricula, :data, :operadora)'
    );
    return $stmt->execute([
        ':matricula' => $matricula,
        ':data' => $data,
        ':operadora' => $operadora,
    ]);
}

function app_query_detalhes_toaqui_pendentes(PDO $pdo, string $matricula): array
{
    $stmt = $pdo->prepare(
        'SELECT motivo, obs, hora, endereco, idtbtoaqui, latitude, longitude '
        . 'FROM bdfrota.tbtoaqui WHERE matricula = :matricula AND aceite = 0 ORDER BY data'
    );
    $stmt->execute([':matricula' => $matricula]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_gps_records(PDO $pdo, string $type, string $matricula, string $startDate, string $endDate, string $order = 'ASC'): array
{
    $tables = [
        'folga' => 'bdfrota.tbrelatoriogpsfalta',
        'hora' => 'bdfrota.tbrelatoriogpsmovind',
    ];
    if (!isset($tables[$type])) {
        throw new InvalidArgumentException('Tipo de relatório GPS inválido.');
    }
    $order = strtoupper($order) === 'DESC' ? 'DESC' : 'ASC';
    $stmt = $pdo->prepare(
        'SELECT endereco, kmtotal, data FROM ' . $tables[$type]
        . ' WHERE matricula = :matricula AND data > :inicio AND data < :fim'
        . ' ORDER BY data ' . $order
    );
    $stmt->execute([
        ':matricula' => $matricula,
        ':inicio' => $startDate,
        ':fim' => $endDate,
    ]);
    return $stmt->fetchAll(PDO::FETCH_NUM);
}

function app_query_presence_for_day(PDO $pdo, string $matricula, string $dateTime): ?array
{
    $statement = $pdo->prepare(
        "SELECT situacau, datahora, `data` FROM tbpresenca "
        . "WHERE matricula = :matricula AND UPPER(TRIM(situacau)) = 'PRESENTE' "
        . "AND `data` = :data ORDER BY idtbpresenca DESC LIMIT 1"
    );
    $statement->execute([':matricula' => $matricula, ':data' => $dateTime]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);
    return $row === false ? null : $row;
}

function app_query_log_report(PDO $pdo, array $filters): PDOStatement
{
    $sql = 'SELECT l.acao, l.data_e_hora, l.matricula, l.mat_autor, l.valor_novo, '
        . '(SELECT f.nome FROM bdcorp.tbfuncionario f WHERE f.matricula = l.matricula LIMIT 1) AS nome_funcionario, '
        . '(SELECT a.nome FROM bdcorp.tbfuncionario a WHERE a.matricula = l.mat_autor LIMIT 1) AS nome_autor '
        . 'FROM bdfrota.tblog l WHERE l.data_e_hora >= :data_inicio AND l.data_e_hora <= :data_fim';
    $params = [
        ':data_inicio' => (string) ($filters['datai'] ?? '') . ' 00:00:00',
        ':data_fim' => (string) ($filters['dataf'] ?? '') . ' 23:59:59',
    ];
    $columns = [
        'acao' => 'l.acao',
        'matricula' => 'l.matricula',
        'mat_autor' => 'l.mat_autor',
        'placa' => 'l.placa',
    ];
    foreach ($columns as $filter => $column) {
        $value = trim((string) ($filters[$filter] ?? ''));
        if ($value !== '') {
            $key = ':filtro_' . $filter;
            $sql .= " AND {$column} LIKE {$key}";
            $params[$key] = '%' . $value . '%';
        }
    }
    $tipo = trim((string) ($filters['tipo'] ?? ''));
    if ($tipo !== '') {
        $sql .= ' AND l.tipo = :tipo';
        $params[':tipo'] = $tipo;
    }
    $statement = $pdo->prepare($sql . ' ORDER BY l.data_e_hora DESC');
    $statement->execute($params);
    return $statement;
}

function app_query_cota_indevida_pendente(PDO $pdo, string $matricula): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM bdfrota.tbcotaextraindevida WHERE matricula = :matricula AND actec = '0'"
    );
    $stmt->execute([':matricula' => $matricula]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function app_query_supervisor_id(PDO $pdo, string $matricula)
{
    $stmt = $pdo->prepare('SELECT idtbsupervisor FROM bdcorp.tbsupervisor WHERE matricula = :matricula');
    $stmt->execute([':matricula' => $matricula]);
    return $stmt->fetch(PDO::FETCH_NUM);
}

function app_query_cotas_indevidas_da_equipe(PDO $pdo, string $supervisorId): array
{
    $stmt = $pdo->prepare(
        'SELECT * FROM bdfrota.tbcotaextraindevida '
        . 'WHERE matricula IN (SELECT matricula FROM bdcorp.tbusuario WHERE idtbsupervisor = :supervisor_id) '
        . 'ORDER BY dataac DESC'
    );
    $stmt->execute([':supervisor_id' => $supervisorId]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/** Carrega referências em lotes, sem executar consultas dentro do loop de veículos. */
function referenciasVeiculos(PDO $db, string $table, string $key, array $values, string $extra = ''): array
{
    $values = array_values(array_unique(array_filter(array_map('strval', $values), static fn($v) => trim($v) !== '')));
    $map = [];
    foreach (array_chunk($values, 500) as $chunk) {
        $marks = implode(',', array_fill(0, count($chunk), '?'));
        $stmt = $db->prepare("SELECT * FROM $table WHERE $key IN ($marks) $extra");
        $stmt->execute($chunk);
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            // Mesmo comportamento das consultas anteriores com LIMIT 1.
            $map[(string)$row[$key]] ??= $row;
        }
    }
    return $map;
}

function carregarReferenciasVeiculos(PDO $db, array $vehicles, bool $historico = false): array
{
    foreach ($vehicles as &$vehicle) {
        foreach (['placa', 'matcond', 'statusvel', 'aplicacao', 'modelo', 'idlocador', 'marca', 'tipovel'] as $column) {
            $vehicle[$column] = trim((string)($vehicle[$column] ?? ''));
        }
        if ($vehicle['statusvel'] === '') $vehicle['statusvel'] = '1';
    }
    unset($vehicle);
    $maps = [];
    foreach ([
        ['status', 'bdfrota.tbastatusvel', 'idtbastatusvel', 'statusvel'],
        ['aplicacoes', 'bdfrota.tbaplicacaoveic', 'idtbaplicacaoveic', 'aplicacao'],
        ['modelos', 'bdfrota.tbmodeloveic', 'idtbmodeloveic', 'modelo'],
        ['fornecedores', 'bdfrota.tbfornecedor', 'idtbfornecedor', 'idlocador'],
    ] as [$name, $table, $key, $column]) {
        $maps[$name] = referenciasVeiculos($db, $table, $key, array_column($vehicles, $column));
    }
    $maps['funcionarios'] = referenciasVeiculos($db, 'bdcorp.tbfuncionario', 'matricula', array_column($vehicles, 'matcond'));
    $maps['logs'] = [];
    if ($historico) {
        $maps['manutencoes'] = referenciasVeiculos($db, 'bdfrota.tbmanprev', 'placa', array_column($vehicles, 'placa'), "AND status = 'ABERTO'");
        $plates = array_values(array_unique(array_filter(array_column($vehicles, 'placa'))));
        foreach (array_chunk($plates, 500) as $chunk) {
            $marks = implode(',', array_fill(0, count($chunk), '?'));
            $stmt = $db->prepare("SELECT l.* FROM bdfrota.tblog l INNER JOIN (
                SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog
                WHERE placa IN ($marks) AND tipo IN ('cadastro', 'edição', 'checklist') GROUP BY placa
            ) ultimo ON ultimo.idtblog = l.idtblog");
            $stmt->execute($chunk);
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $maps['logs'][(string)$row['placa']] = $row;
            }
        }
        $authors = referenciasVeiculos($db, 'bdcorp.tbfuncionario', 'matricula', array_column($maps['logs'], 'mat_autor'));
        $maps['funcionarios'] += $authors;
    } else {
        $maps['marcas'] = referenciasVeiculos($db, 'bdfrota.tbmarcaveic', 'idtbmarcaveic', array_column($vehicles, 'marca'));
        $maps['tipos'] = referenciasVeiculos($db, 'bdfrota.tbatipovel', 'idtbatipovel', array_column($vehicles, 'tipovel'));
    }
    return $maps;
}

// 
/** Registra cada identificação de falta de comunicação como uma nova ocorrência. */
function app_registrar_pedidos_sem_comunicacao(PDO $pdo, array $casos): bool
{
    $linhas = [];
    foreach ($casos as $caso) {
        $tipo = (string)($caso['tipo_pedido'] ?? '');
        $id = filter_var($caso['id_pedido'] ?? null, FILTER_VALIDATE_INT);
        $matricula = trim((string)($caso['matricula'] ?? ''));
        $placa = strtoupper(trim((string)($caso['placa'] ?? '')));
        $origem = (int)($caso['origem'] ?? 0);
        if (!in_array($tipo, ['tecnico', 'supervisor'], true) || !$id || $id < 1 || $matricula === '' || !in_array($origem, [1, 2], true)) {
            error_log('Ocorrência sem comunicação não registrada: identificação do pedido incompleta.');
            return false;
        }
        $linhas[] = [$tipo, $id, $matricula, $placa, $origem];
    }
    try {
        foreach (array_chunk($linhas, 500) as $lote) {
            $valores = implode(',', array_fill(0, count($lote), '(?,?,?,?,?,0,CURRENT_TIMESTAMP,NULL)'));
            $params = [];
            foreach ($lote as $linha) array_push($params, ...$linha);
            $stmt = $pdo->prepare('INSERT INTO bdfrota.tbpedidos_sem_comunicacao '
                . '(tipo_pedido, id_pedido, matricula, placa, origem, tratado, data_identificacao, data_conclusao) VALUES ' . $valores);
            $stmt->execute($params);
        }
        return true;
    } catch (PDOException $e) {
        error_log('Falha ao registrar pedido sem comunicação: ' . $e->getMessage());
        return false;
    }
}
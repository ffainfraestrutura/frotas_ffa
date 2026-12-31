<?php
require_once __DIR__ . '/../../config/session.php';
if (!in_array((string)($_SESSION['perfil'] ?? ''), ['4', '5', '11'], true)) {
    header('Location: ../../index.php');
    exit;
}
require __DIR__ . '/../../conecta2.php';

// Mesmos critérios da listagem; os valores dos filtros são parâmetros.
$where = ["visivel = 1", "idtbveiculo NOT IN ('1241','1767','1764','1765','1893','1894','1895','1896')"];
$params = [];
$unit = trim((string)($_POST['unidades'] ?? 'TODOS'));
if ($unit !== '' && $unit !== 'TODOS') {
    $where[] = 'unidade = ?';
    $params[] = $unit;
}
$uf = strtoupper(trim((string)($_POST['uf'] ?? '')));
if (in_array($uf, ['AC','AL','AP','AM','BA','CE','DF','ES','GO','MA','MT','MS','MG','PA','PB','PR','PE','PI','RJ','RN','RS','RO','RR','SC','SP','SE','TO'], true)) {
    $where[] = 'uf = ?';
    $params[] = $uf;
}
$bases = json_decode((string)($_POST['bases_selecionadas'] ?? '[]'), true);
if (is_array($bases) && $bases !== []) {
    $bases = array_values(array_filter($bases, 'is_string'));
    if ($bases !== []) {
        $where[] = 'basegestao IN (' . implode(',', array_fill(0, count($bases), '?')) . ')';
        $params = array_merge($params, $bases);
    }
}
$statuses = [];
if (($_POST['statusa'] ?? '') === '1') $statuses[] = '1';
if (($_POST['statusi'] ?? '') === '0') $statuses[] = '0';
if ($statuses !== []) {
    $where[] = 'status IN (' . implode(',', array_fill(0, count($statuses), '?')) . ')';
    $params = array_merge($params, $statuses);
}
$anoMovimentacao = (string)($_POST['ano_movimentacao'] ?? '');
if (preg_match('/^[0-9]{4}$/', $anoMovimentacao) && (int)$anoMovimentacao >= 1000 && (int)$anoMovimentacao <= 9998) {
    $where[] = 'datamovimentacao >= ? AND datamovimentacao < ?';
    $params[] = $anoMovimentacao . '-01-01';
    $params[] = ((int)$anoMovimentacao + 1) . '-01-01';
}
$vinculoCondutor = (string)($_POST['vinculo_condutor'] ?? '');
if (in_array($vinculoCondutor, ['com', 'sem'], true)) {
    $where[] = "TRIM(COALESCE(matcond, '')) " . ($vinculoCondutor === 'com' ? 'NOT IN' : 'IN') . " ('', '0')";
}
$stmt = $conexao->prepare('SELECT * FROM bdfrota.tbveiculo WHERE ' . implode(' AND ', $where));
$stmt->execute($params);
$vehicles = $stmt->fetchAll(PDO::FETCH_ASSOC);
$refs = carregarReferenciasVeiculos($conexao, $vehicles);
$headers = ['Placa', 'Condutor', 'Cargo', 'Matrícula', 'Status do Funcionário', 'Centro Custo',
    'Status Veículo', 'Status', 'Marca', 'Modelo', 'Hodometro', 'Propriedade', 'Tipo Frota', 'Unidade',
    'Ano Fabricação', 'Ano Modelo', 'GPS', 'TAG Pedágio', 'Locadora', 'Data Disponibilização Locadora',
    'Data Devolução Locadora', 'Valor Aquisição', 'Data de Desmobilização', 'Cor', 'Combustível',
    'Chassi', 'Renavam', 'Nº Contrato Locação (Pedido)', 'Qtde Eixos', 'Contrato', 'Base Gestão'];
$html = '<html><head><meta charset="utf-8"></head><body><table border="1"><tr>';
foreach ($headers as $header) $html .= '<th>' . htmlspecialchars($header, ENT_QUOTES, 'UTF-8') . '</th>';
$html .= '</tr>';
$yesNo = static fn($v) => (string)$v === '1' ? 'SIM' : ((string)$v === '0' ? 'NÃO' : (string)$v);
foreach ($vehicles as $v) {
    $employee = $refs['funcionarios'][(string)($v['matcond'] ?? '')] ?? [];
    $cells = [
        $v['placa'] ?? '', $employee['nome'] ?? '', $employee['cargo'] ?? '', $v['matcond'] ?? '',
        $employee['status'] ?? '', $v['ccusto'] ?? '',
        $refs['status'][(string)($v['statusvel'] ?? '')]['status'] ?? '',
        (string)($v['status'] ?? '') === '1' ? 'ATIVO' : ((string)($v['status'] ?? '') === '0' ? 'INATIVO' : ($v['status'] ?? '')),
        $refs['marcas'][(string)($v['marca'] ?? '')]['marca'] ?? '',
        $refs['modelos'][(string)($v['modelo'] ?? '')]['modelo'] ?? '',
        $v['hodometro'] ?? '', $v['tipoposse'] ?? '',
        $refs['tipos'][(string)($v['tipovel'] ?? '')]['tipo'] ?? '', $v['unidade'] ?? '',
        $v['anofabr'] ?? '', $v['anomodelo'] ?? '', $yesNo($v['gps'] ?? ''), $yesNo($v['tagpedagio'] ?? ''),
        $refs['fornecedores'][(string)($v['idlocador'] ?? '')]['fantasia'] ?? '',
        $v['dtdisponivelloc'] ?? '', $v['dtdevolucaoloc'] ?? '', $v['valaquisicao'] ?? '',
        $v['dtdesmobilizacao'] ?? '', $v['cor'] ?? '', $v['combustivel'] ?? '', $v['chassi'] ?? '',
        $v['renavam'] ?? '', $v['ncontloc'] ?? '', $v['qtdeixos'] ?? '', $v['contrato'] ?? '', $v['basegestao'] ?? '',
    ];
    $html .= '<tr>';
    foreach ($cells as $index => $cell) {
        $text = in_array($index, [0, 3, 25, 26, 27], true) ? ' style=\'mso-number-format:"\\@"\'' : '';
        $html .= '<td' . $text . '>' . htmlspecialchars((string)$cell, ENT_QUOTES, 'UTF-8') . '</td>';
    }
    $html .= '</tr>';
}
$html .= '</table></body></html>';
header('Content-Type: application/vnd.ms-excel; charset=utf-8');
header('Content-Disposition: attachment; filename="relatorio-veiculos.xls"');
header('Cache-Control: no-store');
echo $html;
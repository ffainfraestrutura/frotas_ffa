<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/session.php';

$perfil = $_SESSION['perfil'];

// Validação de acesso
if ($perfil === null || $perfil != 2) {
    echo json_encode(['error' => 'Acesso negado']);
    exit;
}

require_once __DIR__ . '/config/database.php';

$idCoordenador = isset($_GET['coordenador']) ? intval($_GET['coordenador']) : 0;

if($idCoordenador <= 0) {
    echo json_encode([]);
    exit;
}

$sql_supervisores = "SELECT s.idtbsupervisor AS id, f.nome, f.matricula
                     FROM bdcorp.tbsupervisor s
                     INNER JOIN bdcorp.tbfuncionario f ON s.matricula = f.matricula
                     WHERE s.idtbcoordenador = :id_coordenador
                       AND f.status = 'Ativo'
                     ORDER BY f.nome";

$pdo = app_db('FROTAS');
$stmt = app_prepare_strict($pdo, $sql_supervisores);
$stmt->bindValue(':id_coordenador', $idCoordenador, PDO::PARAM_INT);
app_stmt_execute($stmt);
$supervisores = $stmt->fetchAll(PDO::FETCH_ASSOC);
echo json_encode($supervisores);
?>

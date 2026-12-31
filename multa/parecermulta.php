<?php
session_start();
include "../conecta.php";
include "../func/funcoes.php";
$perfil = $_SESSION['perfil'];

$id = trim((string) ($_POST['idtbmovidatramite'] ?? $_GET['idtbmovidatramite'] ?? ''));

function esc($v)
{
    return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
}

function fdata($v)
{
    if (!$v || $v === '0000-00-00 00:00:00') {
        return '-';
    }
    $d = date_create($v);
    return $d ? $d->format('d/m/Y H:i:s') : $v;
}

$dados = [];
$etapas = [];

if (!($conn instanceof PDO)) {
    error_log('parecermulta: $conn não é PDO (é ' . (is_object($conn) ? get_class($conn) : gettype($conn)) . ')');
}

if ($conn instanceof PDO && $id !== '') {
    $conn->exec("SET NAMES utf8mb4");

    // -----------------------------------------------------------
    // 1) Dados do trâmite
    // -----------------------------------------------------------
    try {
        $sql = "SELECT * FROM bdfrota.tbmovidatramite WHERE idtbmovidatramite = :id LIMIT 1";
        $st = $conn->prepare($sql);
        if ($st) {
            $st->execute([':id' => $id]);
            $dados = $st->fetch(PDO::FETCH_ASSOC) ?: [];
        }
    } catch (Throwable $e) {
        error_log('parecermulta trâmite: ' . $e->getMessage());
    }

    // -----------------------------------------------------------
    // 2) Etapas disponíveis
    // -----------------------------------------------------------
    try {
        $resEt = $conn->query("SELECT DISTINCT etapa FROM bdfrota.tbaetapamulta WHERE etapa <> '' ORDER BY etapa");
        if ($resEt) {
            while ($r = $resEt->fetch(PDO::FETCH_ASSOC)) {
                $etapas[] = (string) ($r['etapa'] ?? '');
            }
        }
    } catch (Throwable $e) {
        error_log('parecermulta etapas: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------
// 3) Último parecer
// ---------------------------------------------------------------
// Usa os mesmos campos gravados pelo controle, sem depender de outra tabela.
$ultimoParecer = trim((string)($dados['parecerdp'] ?? ''));
if ($ultimoParecer === '') $ultimoParecer = (string)($dados['parecer'] ?? '');
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inserir Parecer</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../src/css/styles.css" rel="stylesheet">

</head>

<body>
    <?php include __DIR__ . '/../menu.php'; ?>
    <main class="container py-4" style="max-width: 1100px;">
        <h1 class="h3 mb-4">Inserir Parecer</h1>
        <form method="post" action="./control/parecermulta.php">
            <input type="hidden" name="idtbmovidatramite" value="<?= esc($id) ?>">
            <div class="card mb-3">
                <div class="card-header">Informações da Multa</div>
                <div class="card-body">
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label">Status</label>
                            <input class="form-control" disabled value="<?= esc($dados['tramite'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Placa</label>
                            <input class="form-control" disabled value="<?= esc($dados['placa'] ?? '') ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Nº Auto</label>
                            <input class="form-control" disabled value="<?= esc($dados['autoinfra'] ?? '') ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Data Infração</label>
                            <input class="form-control" disabled value="<?= esc(fdata($dados['dtinfra'] ?? '')) ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label">Valor</label>
                            <input class="form-control" disabled value="<?= esc($dados['valor'] ?? '') ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card mb-3">
                <div class="card-body">
                    <label class="form-label">Atualizar trâmite por etapa (opcional)</label>
                    <select class="form-select mb-3" name="etapa1">
                        <option value="">Selecione...</option>
                        <?php foreach ($etapas as $e): ?>
                            <option value="<?= esc($e) ?>"><?= esc($e) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <label class="form-label">Último Parecer</label>
                    <textarea class="form-control mb-3" rows="3" disabled><?= esc($ultimoParecer) ?></textarea>
                    <label class="form-label">Novo Parecer <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="parecer" maxlength="200" rows="4" required></textarea>
                    <button class="btn btn-success mt-3" type="submit">Enviar Parecer</button>
                    <a class="btn btn-secondary mt-3" href="./multasfrota.php">Voltar</a>
                </div>
            </div>
        </form>
    </main>
</body>

</html>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

<script src="../src/js/scripts.js"></script>>
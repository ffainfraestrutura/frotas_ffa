<?php
session_start();
include "../func/funcoes.php";
include "../conecta.php";

$perfil = $_SESSION['perfil'] ?? '';

// ---------------------------------------------------------------
// Helpers PDO
// ---------------------------------------------------------------
function dbQuery(PDO $conn, string $sql, array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $info = $conn->errorInfo();
        die('Erro ao preparar consulta: ' . ($info[2] ?? 'desconhecido'));
    }
    $stmt->execute($params);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: [];
}

function dbQueryAll(PDO $conn, string $sql, array $params = []): array
{
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $info = $conn->errorInfo();
        die('Erro ao preparar consulta: ' . ($info[2] ?? 'desconhecido'));
    }
    $stmt->execute($params);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$idmulta = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if (empty($idmulta)) {
    die("<div class='alert alert-danger'>ID não informado!</div>");
}

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");

// ---------------------------------------------------------------
// Consulta principal — troca {$databaseName} por bdfrota.
// ---------------------------------------------------------------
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
        t.nome,
        t.matricula,
        t.cpf,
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
        t.idtbmovidatramite
    FROM bdfrota.tbmulta m
    LEFT JOIN bdfrota.tbmovidatramite t
        ON t.placa = m.placa
       AND t.autoinfra = m.autoinfracao
    WHERE t.idtbmovidatramite = :id
    LIMIT 1
";

$dados = dbQuery($conn, $sql, [':id' => $idmulta]);

if (!$dados) {
    echo "<div class='alert alert-danger'>Registro não encontrado!</div>";
    exit;
}

// ---------------------------------------------------------------
// Variáveis para preencher o formulário
// ---------------------------------------------------------------
$nome_infrator = htmlspecialchars($dados['nome'] ?? '');
$matricula_infrator = htmlspecialchars($dados['matricula'] ?? '');
$cpf_infrator = htmlspecialchars($dados['cpf'] ?? '');
$placa = htmlspecialchars($dados['placa'] ?? '');
$id = htmlspecialchars($idmulta ?? '');
$usuariof = $_SESSION['matricula'] ?? '';

// ---------------------------------------------------------------
// Colaboradores ativos (tbcondutor + tbfuncionario)
// ---------------------------------------------------------------
$sqlColab = "
SELECT DISTINCT
    c.matricula,
    c.nome,
    f.cpf
FROM bdfrota.tbcondutor c
LEFT JOIN bdcorp.tbfuncionario f
    ON c.matricula COLLATE utf8mb4_unicode_ci = f.matricula
WHERE (
        f.status = 'Ativo' AND c.ativo = 1
    )
    OR (
        f.status = 'Demitido'
        AND f.dtdemissao BETWEEN DATE_SUB(CURDATE(), INTERVAL 14 DAY) AND CURDATE()
    )
ORDER BY c.nome;
";

$colaboradores = [];
try {
    $colaboradores = dbQueryAll($conn, $sqlColab);
} catch (Throwable $e) {
    error_log('Erro ao carregar colaboradores: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Editar Infrator</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../src/css/styles.css" rel="stylesheet">


</head>

<body class="sb-nav-fixed">
    <?php include __DIR__ . '/../menu.php'; ?>
    <div id="layoutSidenav_content">
        <main class="page-wrapper py-3">
            <h1 class="h3 mb-4">Editar Infrator</h1>

            <form method="POST" action="./control/editarinfrator.php">
                <section class="card shadow-sm mb-4">
                    <div class="card-body">
                        <p>Caso o infrator indicado abaixo não esteja correto, corrija os dados.</p>

                        <input type="hidden" name="id" value="<?php echo $id; ?>">
                        <input type="hidden" name="placa" value="<?php echo $placa; ?>">
                        <input type="hidden" name="mat_autor" value="<?php echo htmlspecialchars($usuariof); ?>">

                        <div class="row g-3">
                            <div class="col-12 col-md-6 col-lg-5">
                                <label class="form-label" for="nome_colaborador">Nome do colaborador <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" name="nome_colaborador" id="nome_colaborador" required>
                                    <option value="">Selecione o colaborador...</option>
                                    <?php foreach ($colaboradores as $colaborador): ?>
                                        <option value="<?= htmlspecialchars($colaborador['nome'] ?? '') ?>"
                                            data-matricula="<?= htmlspecialchars($colaborador['matricula'] ?? '') ?>"
                                            data-cpf="<?= htmlspecialchars($colaborador['cpf'] ?? '') ?>"
                                            <?= (strcasecmp(trim($colaborador['nome'] ?? ''), trim($nome_infrator)) == 0) ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($colaborador['nome'] ?? '') ?>
                                            (
                                            <?= htmlspecialchars($colaborador['matricula'] ?? '') ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="col-md-3">
                                <label class="form-label">Matrícula</label>
                                <input type="text" class="form-control" name="matricula" id="matricula"
                                    value="<?php echo $matricula_infrator; ?>" readonly>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label">CPF <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="cpf" id="cpf"
                                    value="<?php echo $cpf_infrator; ?>" required readonly>
                            </div>

                            <div class="mt-3 d-flex gap-2 flex-wrap">
                                <button type="submit" name="acao" value="confirmar" class="btn btn-success">Confirmar
                                    Infrator</button>
                                <!-- <a class='btn btn-primary'
                                    href="../control/editarinfrator.php?terceiro=True&id=<?= $idmulta ?>">
                                    Alterar Infrator Para Terceiro
                                </a> -->
                            </div>
                        </div>
                    </div>
                </section>
            </form>

            <p class="text-danger small">* Campos obrigatórios.</p>
            <a type="button" class="btn btn-secondary" href="multasfrota.php">Voltar para página inicial</a>
        </main>

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <script>
        $(document).ready(function () {
            $('#nome_colaborador').select2({
                theme: 'bootstrap-5',
                placeholder: 'Digite para buscar o colaborador...',
                allowClear: true,
                language: {
                    noResults: function () { return "Nenhum colaborador encontrado"; },
                    searching: function () { return "Buscando..."; }
                }
            });

            $('#nome_colaborador').on('change', function () {
                var selectedOption = $(this).find('option:selected');
                if (selectedOption.val()) {
                    $('#matricula').val(selectedOption.data('matricula'));
                    $('#cpf').val(selectedOption.data('cpf'));
                } else {
                    $('#matricula').val('');
                    $('#cpf').val('');
                }
            });
        });
    </script>
</body>

</html>
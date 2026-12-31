<?php
session_start();
include "../conecta.php";
include "../func/funcoes.php";
ini_set('display_errors', '1');
ini_set('display_startup_errors', '1');
error_reporting(E_ALL);

$perfil = $_SESSION['perfil'] ?? '';
$mensagemRg = '';
$tipoMensagemRg = 'danger';
if (!isset($_SESSION['csrf_editar_rg'])) $_SESSION['csrf_editar_rg'] = bin2hex(random_bytes(32));
if (isset($_GET['rg_atualizado'])) {
    $mensagemRg = 'RG editado com sucesso!';
    $tipoMensagemRg = 'success';
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;

try {
    if (!($conn instanceof PDO)) {
        throw new Exception("Conexão com o banco não é PDO. Verifique o conecta.php.");
    }

    // Garante charset (mesmo que já venha no DSN)
    $conn->exec("SET NAMES utf8mb4");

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
            f.ccusto,
            f.rg,
            f.matricula AS matricula_funcionario,
            c.numcnh AS cnh,
            f.cpf
        FROM bdfrota.tbmulta m
        LEFT JOIN bdfrota.tbmovidatramite t
            ON t.placa = m.placa
           AND t.autoinfra = m.autoinfracao
        LEFT JOIN bdcorp.tbfuncionario f ON f.matricula = t.matricula
        LEFT JOIN bdfrota.tbcnh c ON c.matricula = t.matricula
        WHERE t.idtbmovidatramite = :id
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        $info = $conn->errorInfo();
        throw new Exception("Erro ao preparar statement: " . ($info[2] ?? 'desconhecido'));
    }


    $stmt->execute([':id' => $id]);

    $dados = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$dados) {
        throw new Exception("Nenhum dado encontrado para o ID: $id. Verifique se existe registro em tbmovidatramite com este ID.");
    }

    // Edita o RG do condutor desta multa, como no formulário antigo.
    if (($_POST['acao'] ?? '') === 'editar_rg') {
        $rgnovo = trim((string)($_POST['rgnovo'] ?? ''));
        $autorRg = trim((string)($_SESSION['matricula'] ?? ''));
        if ($perfil === '' || $autorRg === '') {
            $mensagemRg = 'Sua sessão expirou. Entre novamente para editar o RG.';
        } elseif (!hash_equals($_SESSION['csrf_editar_rg'], (string)($_POST['csrf'] ?? ''))) {
            $mensagemRg = 'Formulário expirado. Recarregue a página e tente novamente.';
        } elseif (!preg_match('/^.{1,45}$/us', $rgnovo)) {
            $mensagemRg = 'Informe um RG com até 45 caracteres.';
        } elseif (empty($dados['matricula_funcionario'])) {
            $mensagemRg = 'Condutor não encontrado no cadastro de funcionários.';
        } else {
            try {
                $conn->beginTransaction();
                $atualizarRg = $conn->prepare('UPDATE bdcorp.tbfuncionario SET rg = ? WHERE matricula = ?');
                $atualizarRg->execute([$rgnovo, $dados['matricula_funcionario']]);
                $logRg = $conn->prepare('INSERT INTO bdfrota.tblog (data_e_hora, acao, matricula, mat_autor, tipo, placa) VALUES (?, ?, ?, ?, ?, ?)');
                $logRg->execute([(new DateTimeImmutable('now', new DateTimeZone('America/Sao_Paulo')))->format('Y-m-d H:i:s'), 'editou rg', $dados['matricula_funcionario'], $autorRg, 'multa', '']);
                $conn->commit();
                header('Location: imprimir_recibo.php?' . http_build_query(['id' => $id, 'rg_atualizado' => 1]), true, 303);
                exit;
            } catch (Throwable $e) {
                if ($conn->inTransaction()) $conn->rollBack();
                error_log('Erro ao editar RG da multa: ' . $e->getMessage());
                $mensagemRg = 'Não foi possível salvar o RG e registrar o log. Tente novamente.';
            }
        }
    }

    $valorTotal = floatval($dados['valtotal']);
    $quantidadeParcelas = 1;
    $valorParcela = $quantidadeParcelas > 0 ? $valorTotal / $quantidadeParcelas : $valorTotal;


} catch (Exception $e) {

    error_log($e->getMessage());
    $dados = null;
    $erro = $e->getMessage();
}

function formatarData($data)
{
    if ($data && $data != '0000-00-00' && $data != '0000-00-00 00:00:00') {
        try {
            return date('d/m/Y', strtotime($data));
        } catch (Exception $e) {
            return 'Data inválida';
        }
    }
    return 'Não informada';
}

function formatarValor($valor)
{
    return 'R$ ' . number_format(floatval($valor), 2, ',', '.');
}

$placa = $dados['placa'] ?? '';

$row2 = null;
if ($placa && $conn instanceof PDO) {
    $sql2 = "SELECT idlocador, tipoposse FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1";

    try {
        $stmt2 = $conn->prepare($sql2);
        if ($stmt2) {
            $stmt2->execute([':placa' => $placa]);
            $row2 = $stmt2->fetch(PDO::FETCH_ASSOC);
        } else {
            $info = $conn->errorInfo();
        }
    } catch (Throwable $e) {
    }
} else {
}

$locadora = $row2['idlocador'] ?? null;
$tipoposse = $row2['tipoposse'] ?? '';


if ($locadora == '2' || $locadora == '9' || $locadora == '16' || $locadora == '17' || $locadora == '19') {
    $recibo = 'recibomovida';
    $recibos = 'recibomovida2';
} elseif ($locadora == '3' || $locadora == '4' || $locadora == '14' || $locadora == '15') {
    $recibo = 'recibolocaliza';
    $recibos = 'recibolocaliza2';
} elseif ($locadora == '8') {
    $recibo = 'recibounidas';
    $recibos = 'recibounidas2';
} elseif ($locadora == '6') {
    $recibo = 'reciboleven';
    $recibos = 'reciboleven2';
} else {
    $recibo = 'semrecibo';
    $recibos = 'recibopdf2';
}


// Matrícula do autor logado (sessão)
$mat_autor = $_SESSION['matricula'] ?? '';


// Verifica mensagem de upload
$uploadMensagem = '';
$uploadTipo = '';
if (isset($_GET['upload'])) {
    if ($_GET['upload'] == 'sucesso') {
        $uploadMensagem = 'Arquivo enviado com sucesso!';
        $uploadTipo = 'success';
    } elseif ($_GET['upload'] == 'erro') {
        $uploadMensagem = isset($_GET['msg']) ? urldecode($_GET['msg']) : 'Erro ao enviar o arquivo.';
        $uploadTipo = 'danger';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <title>Trâmite 02 - Imprimir Recibo DP</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" rel="stylesheet" />
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="../src/css/styles.css" rel="stylesheet">

    <style>
        @media print {
            .no-print { display: none !important; }
            .card { break-inside: avoid; page-break-inside: avoid; }
            .btn { display: none !important; }
            body { padding: 0; margin: 0; }
            .container { max-width: 100% !important; padding: 0 !important; }
        }

        a { text-decoration: none; color: black; }
        .fa-arrow-left { background-color: #fff; border-radius: 50%; }
        .recibo-item { margin-bottom: 20px; border: 1px solid #dee2e6; border-radius: 8px; padding: 20px; }
        .assinatura { margin-top: 50px; padding-top: 20px; border-top: 1px solid #000; width: 300px; text-align: center; }

        .debug-panel {
            background: #f8f9fa;
            border: 1px solid #dee2e6;
            border-radius: 5px;
            padding: 10px;
            margin-bottom: 20px;
            font-family: monospace;
            font-size: 12px;
            display: none;
        }
        .debug-panel.visible { display: block; }

        .btn-upload { background-color: #28a745; transition: all 0.3s ease; }
        .btn-upload:hover { background-color: #218838; transform: translateY(-1px); }
        .upload-card { border-left: 4px solid #28a745; }
    </style>
</head>

<body>
    <?php include __DIR__ . '/../menu.php'; ?>
    <main class="container py-4" style="max-width: 1100px;">

        <?php if ($uploadMensagem): ?>
            <div class="alert alert-<?= $uploadTipo ?> alert-dismissible fade show mb-3" role="alert">
                <i class="fa-solid fa-<?= $uploadTipo == 'success' ? 'check-circle' : 'exclamation-circle' ?> me-2"></i>
                <?= htmlspecialchars($uploadMensagem) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['debug']) && $_GET['debug'] == 1): ?>
            <div class="debug-panel visible">
                <h6>Debug Information:</h6>
                <pre><?php
                echo "ID: $id\n";
                echo "Erro: " . ($erro ?? 'Nenhum') . "\n";
                echo "Dados: " . print_r($dados, true) . "\n";
                echo "Placa: $placa\n";
                echo "Locadora: " . var_export($locadora, true) . "\n";
                echo "Tipoposse: $tipoposse\n";
                echo "Recibo: $recibo\n";
                echo "Recibos: $recibos\n";
                ?></pre>
            </div>
        <?php endif; ?>

        <h1 class="h3 mb-1 d-flex align-items-center">
            <a href="./multasfrota.php" class="text-decoration-none me-2">
                <i class="fa-solid fa-arrow-left p-1"></i>
            </a>
            Imprimir Recibos
        </h1>

        <?php if (isset($erro)): ?>
            <div class="alert alert-danger">
                <strong>Erro:</strong> <?php echo htmlspecialchars($erro); ?>
                <?php if (isset($_GET['debug'])): ?>
                    <br><small>Verifique o arquivo de log em ../debug_editar_multa_*.log para mais detalhes.</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($dados): ?>
            <section class="card shadow-sm mb-4 no-print">
                <div class="card-body text-center">
                    <p class="mb-3">Para imprimir o recibo de desconto, clique no botão abaixo.</p>
                    <a class="btn btn-primary" target="_blank" href="pdf/fpdf/<?= $recibo ?>2.php?id=<?= $id ?>">Imprimir
                        recibos</a>
                </div>
            </section>

            <div id="reciboImpressao">
                <section class="card shadow-sm mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">Dados da Multa - Recibo de Desconto</h5>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Trâmite</th>
                                    <th>Placa do Veículo</th>
                                    <th>Tipo</th>
                                    <th>Nº do Auto</th>
                                    <th>Data da Infração</th>
                                    <th>Vencimento</th>
                                    <th>Valor Total</th>
                                    <th>Qtd Parcelas</th>
                                    <th>Valor das Parcelas</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php echo htmlspecialchars($dados['tramite'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($dados['placa']); ?></td>
                                    <td><?php echo htmlspecialchars($dados['gravidade'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($dados['autoinfracao']); ?></td>
                                    <td><?php echo formatarData($dados['dtinfra']); ?></td>
                                    <td><?php echo formatarData($dados['datalimitecond']); ?></td>
                                    <td class="fw-bold"><?php echo formatarValor($dados['valtotal']); ?></td>
                                    <td><?php echo $quantidadeParcelas; ?></td>
                                    <td><?php echo formatarValor($valorParcela); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="card shadow-sm mb-4">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">Informações Complementares</h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-6">
                                <p><strong>Órgão Autuador:</strong>
                                    <?php echo htmlspecialchars($dados['orgao'] ?? 'N/A'); ?></p>
                                <p><strong>Código da Multa:</strong>
                                    <?php echo htmlspecialchars($dados['codigom'] ?? 'N/A'); ?></p>
                                <p><strong>Gravidade:</strong> <?php echo htmlspecialchars($dados['gravidade'] ?? 'N/A'); ?></p>
                            </div>
                            <div class="col-md-6">
                                <p><strong>Data do Desconto:</strong>
                                    <?php echo ($dados['dtdesconto'] == '0000-00-00 00:00:00') ? 'N/A' : formatarData($dados['dtdesconto']); ?>
                                </p>
                                <p><strong>Centro de Custo:</strong>
                                    <?php echo htmlspecialchars($dados['ccusto'] ?? 'N/A'); ?></p>
                            </div>
                        </div>
                    </div>
                </section>

                <div class="mt-3 d-flex justify-content-around align-items-start flex-wrap gap-3">
                    <div>
                        <a href="multasfrota.php">
                            <button class="btn btn-secondary">Voltar para página inicial</button>
                        </a>
                    </div>

                    <?php
                    if ($locadora != '1' && $tipoposse != 'PRÓPRIO') {
                        echo "<div>
                            <a class='btn btn-primary' href='pdf/fpdf/{$recibo}.php?id={$id}'>Imprimir Recibo Locadora</a>
                        </div>";
                    } elseif ($tipoposse == 'PRÓPRIO') {
                        echo "<div><a class='btn btn-primary'>Imprimir Termo PRF</a></div>
                              <div><a class='btn btn-primary'>Imprimir Termo DETRAN</a></div>";
                    } else {
                        echo "<div><a class='btn btn-primary'>Imprimir Termo PRF</a></div>
                              <div><a class='btn btn-primary'>Imprimir Termo DETRAN</a></div>";
                    }
                    ?>

                    <div class="upload-card">
                        <form method="post" action="./control/reciboUpload.php" enctype="multipart/form-data"
                            class="card shadow-sm p-3">
                            <input type="hidden" name="id" value="<?= $id ?>">
                            <input type="hidden" name="placa" value="<?= htmlspecialchars($dados['placa'] ?? '') ?>">
                            <input type="hidden" name="autoinfra"
                                value="<?= htmlspecialchars($dados['autoinfracao'] ?? '') ?>">
                            <input type="hidden" name="mat_autor" value="<?= htmlspecialchars($mat_autor) ?>">

                            <h6 class="mb-3">
                                <i class="fa-solid fa-upload me-2 text-success"></i>
                                Enviar Arquivo Assinado
                            </h6>

                            <div class="mb-3">
                                <input type="file" name="arquivo" id="arquivo" class="form-control"
                                    accept=".jpg,.jpeg,.png,.gif,.pdf" required>
                                <small class="text-muted mt-1 d-block">
                                    <i class="fa-solid fa-info-circle me-1"></i>
                                    Formatos permitidos: JPG, PNG, GIF, PDF. Máximo: 32MB
                                </small>
                            </div>

                            <button type="submit" class="btn btn-success btn-upload w-100">
                                <i class="fa-solid fa-cloud-arrow-up me-2"></i> Enviar Arquivo
                            </button>
                        </form>
                    </div>
                </div>

                <hr class="my-4">

                <div class="row mt-2">
                    <div class="col-md-12 text-center">
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            Certifique-se de que todos os documentos foram assinados antes de enviar.
                        </small>
                    </div>
                </div>

                <?php if ($mensagemRg !== ''): ?>
                    <div class="alert alert-<?= $tipoMensagemRg ?>" role="alert"><?= htmlspecialchars($mensagemRg, ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <section class="card shadow-sm mt-3">
                    <div class="card-header bg-secondary text-white">
                        <h5 class="mb-0">Dados do Condutor</h5>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-bordered align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Nome do Condutor</th>
                                    <th>Matrícula</th>
                                    <th>Status na Empresa</th>
                                    <th>CNH</th>
                                    <th>RG</th>
                                    <th>CPF</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <td><?php echo htmlspecialchars($dados['nome'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($dados['matricula'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($dados['status'] ?? 'N/A'); ?></td>
                                    <td><?php echo htmlspecialchars($dados['cnh'] ?? 'N/A'); ?></td>
                                    <td>
                                        <?php echo htmlspecialchars($dados['rg'] ?? 'N/A'); ?>
                                        <?php if ($perfil !== '' && !empty($_SESSION['matricula']) && !empty($dados['matricula_funcionario'])): ?>
                                            <details class="mt-1">
                                                <summary class="text-primary" title="Editar RG"><i class="fa-solid fa-pen me-1"></i></summary>
                                                <form method="post" action="imprimir_recibo.php?id=<?= (int)$id ?>" class="mt-2">
                                                    <input type="hidden" name="acao" value="editar_rg">
                                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf_editar_rg'], ENT_QUOTES, 'UTF-8') ?>">
                                                    <label class="form-label" for="rgnovo">Novo RG</label>
                                                    <input type="text" id="rgnovo" name="rgnovo" class="form-control" maxlength="45" required value="<?= htmlspecialchars((string)($dados['rg'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                    <button type="submit" class="btn btn-primary btn-sm mt-2">Salvar RG</button>
                                                </form>
                                            </details>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo htmlspecialchars($dados['cpf'] ?? 'N/A'); ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

        <?php else: ?>
            <div class="alert alert-warning">
                Nenhum dado encontrado para o ID informado.
                <?php if (isset($_GET['debug'])): ?>
                    <br><small>Verifique se o ID <?php echo $id; ?> existe na tabela tbmovidatramite.</small>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>

    <script src="../src/js/scripts.js"></script>

    <script>
        $(document).ready(function () {
            setTimeout(function () {
                $('.alert').fadeOut('slow');
            }, 5000);
        });
    </script>
</body>

</html>
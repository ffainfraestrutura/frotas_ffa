<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
session_start();

$nome = (string) ($_SESSION['nome'] ?? '');
$usuariof = (string) ($_SESSION['usuario'] ?? '');
$matricula = (string) ($_SESSION['matricula'] ?? '');
$perfil = $_SESSION['perfil'] ?? null;

if ($perfil == null) {
    echo "<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
    exit;
} elseif ($perfil == '0') {
    echo "<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
    exit;
}
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$diai = trim((string) ($_GET['diai'] ?? $_POST['diai'] ?? ''));
$diaf = trim((string) ($_GET['diaf'] ?? $_POST['diaf'] ?? ''));
$situacaoFiltro = trim((string) ($_GET['situacao'] ?? $_POST['situacao'] ?? ''));
$matsup = trim((string) ($_GET['matsupf'] ?? $_POST['matsupf'] ?? ''));

$filtrosAplicados = [];
if ($matsup !== '')
    $filtrosAplicados[] = "Supervisor selecionado";
if ($diai !== '')
    $filtrosAplicados[] = "Início: " . date("d/m/Y", strtotime($diai));
if ($diaf !== '')
    $filtrosAplicados[] = "Fim: " . date("d/m/Y", strtotime($diaf));
if ($situacaoFiltro !== '')
    $filtrosAplicados[] = "Situação: " . $situacaoFiltro;
$mostrarAvisoFiltro = count($filtrosAplicados) > 0;

include "../conecta.php";
include_once "../func/log.php";
header("Content-type: text/html; charset=utf-8");

if (!($conn instanceof PDO)) {
    die('Conexão não é PDO. Verifique o conecta.php.');
}
$conn->exec("SET NAMES utf8mb4");
$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// API de preços (com fallback se falhar)
$precos = ['gasolina' => 0, 'diesel' => 0];
try {
    $curl = curl_init();
    curl_setopt($curl, CURLOPT_URL, "https://combustivelapi.com.br/api/precos/");
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1);
    curl_setopt($curl, CURLOPT_HEADER, 0);
    curl_setopt($curl, CURLOPT_TIMEOUT, 5);
    $apiResult = curl_exec($curl);
    curl_close($curl);
    if ($apiResult) {
        $resultado = json_decode($apiResult, true);
        $precos = [
            'gasolina' => (float) ($resultado['precos']['gasolina']['br'] ?? 0),
            'diesel' => (float) ($resultado['precos']['diesel']['br'] ?? 0),
        ];
    }
} catch (Throwable $e) {
    error_log('usoindevido preços: ' . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=edge" />
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
    <meta name="description" content="FFA" />
    <meta name="author" content="FFA" />
    <link rel="icon" type="image/png" href="src/images/favicon.png" />
    <title>Portal FFA</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css"
        rel="stylesheet" />
    <link href="../src/css/styles.css" rel="stylesheet">

</head>

<body class="sb-nav-fixed vsc-initialized">
    <?php include "../menu.php"; ?>

    <div id="layoutSidenav_content">
        <div class="modal fade" id="modalJustificativa" tabindex="-1" role="dialog"
            aria-labelledby="modalJustificativaLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="modalJustificativaLabel">Justificativa</h5>
                        <button type="button" class="close bg-transparent border-0" data-dismiss="modal"
                            aria-label="Close">
                            <span class="h2" aria-hidden="true" onclick="cancel()">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <textarea class="form-control" name="justificativa" id="justificativaText" rows="4"
                            placeholder="Digite a justificativa..."></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal"
                            onclick="cancel()">Cancelar</button>
                        <button type="button" class="btn btn-primary" onclick="confirm()">Confirmar</button>
                    </div>
                </div>
            </div>
        </div>
        <main>
            <div class="container-fluid px-4">
                <h1 class="h1 mt-2">Relatório de uso indevido de veículos</h1>
                <form method="get">
                    <div class="row" style="width: 100%;">
                        <h5><b>Selecione o periodo:</b></h5>
                        <div class="col-md-3">
                            <label for="diai">
                                <h5>Início:</h5>
                            </label>
                            <input type="date" class="form-control form-control-md mb-3" name="diai"
                                value="<?php echo htmlspecialchars($diai, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label for="diaf">
                                <h5>Fim:</h5>
                            </label>
                            <input type="date" class="form-control form-control-md mb-3" name="diaf"
                                value="<?php echo htmlspecialchars($diaf, ENT_QUOTES, 'UTF-8'); ?>" required>
                        </div>
                    </div>
                    <div class="row" style="width: 100%;">
                        <h5><b>Selecione o status</b></h5>
                        <div class="col-md-3">
                            <select class="form-control form-control-md mb-3" name="situacao" id="Situacao">
                                <option value="" <?php echo $situacaoFiltro === "" ? "selected" : ""; ?>>Todos</option>
                                <?php
                                try {
                                    $stmtSit = $conn->query("SELECT DISTINCT situacao FROM bdfrota.tbdescontousoindevido");
                                    while ($row = $stmtSit->fetch(PDO::FETCH_ASSOC)) {
                                        $sitVal = (string) $row['situacao'];
                                        $selected = ($sitVal === $situacaoFiltro) ? "selected" : "";
                                        print "<option value='" . htmlspecialchars($sitVal, ENT_QUOTES, 'UTF-8') . "' $selected>" . htmlspecialchars($sitVal, ENT_QUOTES, 'UTF-8') . "</option>";
                                    }
                                } catch (Throwable $e) {
                                    error_log('usoindevido situacoes: ' . $e->getMessage());
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class='mt-2' style="width: 50%;">
                        <div class="mt-4">
                            <input type="submit" class="btn btn-success" value="Filtrar">
                        </div>
                    </div>
                </form>

                <?php if ($mostrarAvisoFiltro) { ?>
                    <div class="alert alert-warning mt-4 mb-0 py-2 d-flex align-items-center gap-2" role="alert"
                        style="white-space: nowrap; overflow-x: auto;">
                        <strong>Filtros aplicados:</strong>
                        <span><?php echo htmlspecialchars(implode(' | ', $filtrosAplicados), ENT_QUOTES, 'UTF-8'); ?></span>
                    </div>
                <?php } ?>

                <div class="card mt-4 mb-4">
                    <div class="card-body">
                        <table id='datatablesSimple' class='table table-bordered'>
                            <thead>
                                <tr>
                                    <th>Matricula</th>
                                    <th>Nome</th>
                                    <th>Data</th>
                                    <th>Placa</th>
                                    <th>KM Rodados</th>
                                    <th>Tipo de Uso Indevido</th>
                                    <th>Custo</th>
                                    <th>Situação</th>
                                    <th>Detalhes Trajeto</th>
                                    <th>Histórico de Uso Indevido</th>
                                    <th>Ações</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                if ($diai != "") {
                                    try {
                                        $params = [
                                            ':diai' => $diai,
                                            ':diaf' => $diaf,
                                            ':matricula_a' => $matricula,
                                            ':matricula_b' => $matricula,
                                        ];

                                        $situacaoSql = '';
                                        if ($situacaoFiltro !== '') {
                                            $situacaoSql = "td.situacao = :situacao AND ";
                                            $params[':situacao'] = $situacaoFiltro;
                                        }

                                        $matsupSqlA = '';
                                        $matsupSqlB = '';
                                        if ($matsup !== '') {
                                            $matsupSqlA = " AND a.matricula = :matsup_a";
                                            $matsupSqlB = " AND a.matricula = :matsup_b";
                                            $params[':matsup_a'] = $matsup;
                                            $params[':matsup_b'] = $matsup;
                                        }

                                        $sql = "
                                            SELECT td.*, tc.tipocombustivel, tc.consumo_litro
                                            FROM bdfrota.tbdescontousoindevido td
                                            JOIN bdfrota.tbveiculo tv ON td.placa = tv.placa
                                            JOIN bdfrota.tbconsumocombustivel tc ON tv.tipovel = tc.idtbconsumocombustivel
                                            WHERE {$situacaoSql}data_ocorrencia >= :diai
                                              AND data_ocorrencia <= :diaf
                                              AND td.matricula IN (
                                                  SELECT b.matricula
                                                  FROM bdcorp.tbsupervisor a
                                                  JOIN bdcorp.tbfuncionario b ON a.matricula = b.matricula
                                                  JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
                                                  WHERE c.matricula = :matricula_a{$matsupSqlA}
                                                    AND b.status != 'demitido'

                                                  UNION

                                                  SELECT t.matricula
                                                  FROM bdcorp.tbusuario t
                                                  JOIN bdcorp.tbsupervisor a ON t.idtbsupervisor = a.idtbsupervisor
                                                  JOIN bdcorp.tbcoord c ON a.idtbcoordenador = c.idtbcoordenador
                                                  WHERE c.matricula = :matricula_b{$matsupSqlB}
                                              )
                                        ";

                                        $stmt = $conn->prepare($sql);
                                        $stmt->execute($params);

                                        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                            if ($row['valor_desconto'] == null) {
                                                $consumoLitro = (float) ($row['consumo_litro'] ?? 0);
                                                $tipoCombustivel = (string) ($row['tipocombustivel'] ?? '');

                                                if ($consumoLitro <= 0) {
                                                    $custoTotal = 0;
                                                } else {
                                                    if (strpos(strtolower($tipoCombustivel), 'gasolina') !== false) {
                                                        $custoKM = $precos['gasolina'] / $consumoLitro;
                                                    } else {
                                                        $custoKM = $precos['diesel'] / $consumoLitro;
                                                    }
                                                    $custoTotal = round(((float) $row['kmtotal'] * $custoKM), 2, PHP_ROUND_HALF_UP);
                                                }
                                            } else {
                                                $custoTotal = (float) $row['valor_desconto'];
                                            }

                                            // Regra original: só exibe se > 15
                                            if ($custoTotal > 15) {
                                                try {
                                                    $stmtFunc = $conn->prepare("SELECT nome FROM bdcorp.tbfuncionario WHERE matricula = :mat LIMIT 1");
                                                    $stmtFunc->execute([':mat' => $row['matricula']]);
                                                    $funcionario = $stmtFunc->fetch(PDO::FETCH_ASSOC);
                                                    if (!$funcionario) {
                                                        $funcionario = ['nome' => ''];
                                                    }
                                                } catch (Throwable $e) {
                                                    error_log('usoindevido nome funcionario: ' . $e->getMessage());
                                                    $funcionario = ['nome' => ''];
                                                }

                                                $situacaoLinha = (string) ($row['situacao'] ?? '');

                                                // Escapes para segurança no HTML
                                                $matHtml = htmlspecialchars((string) $row['matricula'], ENT_QUOTES, 'UTF-8');
                                                $nomeHtml = htmlspecialchars((string) $funcionario['nome'], ENT_QUOTES, 'UTF-8');
                                                $dataHtml = htmlspecialchars((string) $row['data_ocorrencia'], ENT_QUOTES, 'UTF-8');
                                                $placaHtml = htmlspecialchars((string) $row['placa'], ENT_QUOTES, 'UTF-8');
                                                $kmHtml = htmlspecialchars((string) $row['kmtotal'], ENT_QUOTES, 'UTF-8');
                                                $tipoHtml = htmlspecialchars((string) $row['tipo_uso_indevido'], ENT_QUOTES, 'UTF-8');
                                                $sitHtml = htmlspecialchars($situacaoLinha, ENT_QUOTES, 'UTF-8');
                                                $custoHtml = htmlspecialchars((string) $custoTotal, ENT_QUOTES, 'UTF-8');

                                                echo "<tr>
                                                        <td>{$matHtml}</td>
                                                        <td>{$nomeHtml}</td>
                                                        <td>{$dataHtml}</td>
                                                        <td>{$placaHtml}</td>
                                                        <td>{$kmHtml}</td>
                                                        <td>{$tipoHtml}</td>
                                                        <td>R$ {$custoHtml}</td>
                                                        <td>{$sitHtml}</td>
                                                        <td>
                                                            <form action='./detalhes-gpsxfolga.php' method='post'>
                                                                <input type='hidden' name='matriculatec' value='{$matHtml}'>
                                                                <input type='hidden' name='nometec' value='{$nomeHtml}'>
                                                                <input type='hidden' name='placatec' value='{$placaHtml}'>
                                                                <input type='hidden' name='diaf' value='{$dataHtml}'>
                                                                <input type='hidden' name='diai' value='{$dataHtml}'>
                                                                <input type='hidden' name='matsupf' value='" . htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') . "'>
                                                                <input type='submit' class='btn btn-sm btn-success' value='detalhes'>
                                                            </form>
                                                        </td>
                                                        <td><a href='historico_uso_indevido.php?matricula={$matHtml}'><i class='fa-solid fa-eye'></i></a></td>
                                                        <td><div class='d-flex gap-4'>";

                                                $dataOcorrencia = new DateTime($row['data_ocorrencia']);
                                                $dataAtual = new DateTime();
                                                $diferencaDias = $dataAtual->diff($dataOcorrencia)->days;
                                                $maisDe5Dias = $diferencaDias > 5;

                                                if ($situacaoLinha == "Aguardando Avaliação do Gestor") {
                                                    $rowIdJs = htmlspecialchars((string) $row['id'], ENT_QUOTES, 'UTF-8');
                                                    if ($maisDe5Dias) {
                                                        echo "<button class='btn btn-primary' disabled onclick='descontar(\"{$rowIdJs}\",\"{$custoHtml}\")'>Enviar para Desconto</button>
                                                              <button class='btn btn-primary' disabled onclick='justificar(\"{$rowIdJs}\",\"{$custoHtml}\")'>Justificar</button>";
                                                    } else {
                                                        echo "<button class='btn btn-primary' onclick='descontar(\"{$rowIdJs}\",\"{$custoHtml}\")'>Enviar para Desconto</button>
                                                              <button class='btn btn-primary' onclick='justificar(\"{$rowIdJs}\",\"{$custoHtml}\")'>Justificar</button>";
                                                    }
                                                }
                                                echo "</div></td></tr>";
                                            }
                                        }
                                    } catch (Throwable $e) {
                                        error_log('usoindevido query principal: ' . $e->getMessage());
                                        echo "<tr><td colspan='11' class='text-center text-danger'>Erro ao consultar dados. Veja o log do servidor.</td></tr>";
                                    }
                                } else {
                                    print "<tr>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td>Sem Dados</td>
                                            <td></td>
                                            <td></td>
                                            <td></td>
                                            </tr>";
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>

        <footer class="py-4 bg-light mt-auto" style="bottom: 0; start: 0; width: 100%;">
            <div class="container-fluid px-4">
                <div class="d-flex align-items-center justify-content-between small">
                    <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
                </div>
            </div>
        </footer>
    </div>
</body>

<!-- ============================
         SCRIPTS (ORDEM IMPORTA)
         ============================ -->
<!-- 1) Bootstrap -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<!-- 2) jQuery (3.x, exigido pelo Select2 4.1) -->
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>

<!-- 3) Plugins de máscara -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.16/jquery.mask.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-maskmoney/3.0.2/jquery.maskMoney.min.js"></script>

<!-- 4) Select2 (JS + i18n) -->
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/i18n/pt-BR.js"></script>

<!-- 5) Scripts do template -->
<script src="../src/js/scripts.js"></script>

<script>
    var action = null;
    var id = null;
    var custoTotal = null;

    $(document).ready(function () {
        $('#datatablesSimple').DataTable();
    });

    function justificar(itemId, valorCusto) {
        $('#modalJustificativa').modal('show');
        $('#modalJustificativaLabel').text("Justifique o motivo do não desconto");
        action = 0;
        id = itemId;
        custoTotal = valorCusto;
    }

    function descontar(itemId, valorCusto) {
        $('#modalJustificativa').modal('show');
        $('#modalJustificativaLabel').text("Justifique o desconto");
        action = 1;
        id = itemId;
        custoTotal = valorCusto;
    }

    function confirm() {
        if (action != null) {
            id = id;
            matricula = '<?php echo htmlspecialchars($matricula, ENT_QUOTES, 'UTF-8') ?>';
            valor = custoTotal;
            justificativa = $('#justificativaText').val();
            aval = action;
            data = {
                id: id,
                matricula: matricula,
                valor: valor,
                justificativa: justificativa,
                aval: aval
            };
            fetch("./control/decisaousoindevido.php", {
                method: "POST",
                headers: { "Content-Type": "application/json" },
                body: JSON.stringify(data)
            })
                .then(response => {
                    if (!response.ok) throw new Error(`Erro HTTP ${response.status}`);
                    return response.json();
                })
                .then(result => {
                    console.log("Resposta:", result);
                    alert(result.message);
                    window.location.reload();
                })
                .catch(error => {
                    console.error("Erro na requisição:", error);
                    alert("Ocorreu um erro ao enviar a justificativa. Tente novamente.");
                });
        }
    }

    function cancel() {
        $('#justificativaText').val('');
        $('#modalJustificativa').modal('hide');
        action = null;
        id = null;
        custoTotal = null;
    }
</script>

</html>
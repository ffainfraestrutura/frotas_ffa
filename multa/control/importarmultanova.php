<?php
// A biblioteca Excel legada utiliza funções depreciadas no PHP 8.
error_reporting(E_ALL & ~E_DEPRECATED);
ini_set('display_errors', 1);

setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

session_start();

/* selecionar hoje */
$hoje  = date('Y-m-d H:i:s');
$hoje1 = str_replace([" ", "-", ":"], "", $hoje);

$brasil = array("AC", "AL", "AP", "AM", "BA", "CE", "DF", "ES", "GO", "MA", "MT", "MS", "MG", "PA", "PB", "PR", "PE", "PI", "RJ", "RN", "RS", "RO", "RR", "SC", "SP", "SE", "TO");
$gravs = array("LEVE", "MEDIA", "GRAVE", "GRAVISSIMA", "leve", "media", "grave", "gravissima", "Leve", "Media", "Grave", "Gravissima", "-");
$etapas = array("EM ABERTO", "AGUARDANDO ASSINATURA CONDUTOR", "CONCLUIDO", "MULTA INDEVIDA", "COLABORADOR DEMITIDO", "MULTA ASSINADA", "ENVIADO PARA DESCONTO");
$tramites = array('Inserir infrator', 'Imprimir Recibo DP', 'Confirmar Desconto', 'Fazer Pagamento', 'Finalizado Frota', 'DP Finalizado', 'Finalizado Financeiro', 'EM ABERTO');
$pontosarray = array(0, 3, 4, 5, 7);

$nome_base_arquivo = "multas";

$_UP['pasta'] = dirname(__DIR__, 2) . '/docs/multas/';

$matr_autor = $_POST['matr_autor'] ?? '';

require_once __DIR__ . '/../../config/dependencies.php';
include_once __DIR__ . '/../../func/log3.php';
require_once __DIR__ . "/../../conecta.php";

if (!($conn instanceof PDO)) {
    die("Conexão não é PDO. Verifique o conecta.php.");
}

$con = $conn;
$databaseName = 'bdfrota';

$con->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$con->exec("SET NAMES utf8mb4");

use PhpOffice\PhpSpreadsheet\IOFactory;

// ---------------------------------------------------------------
// Helpers PDO
// ---------------------------------------------------------------
/**
 * Executa uma query PDO.
 * Retorna [sucesso, PDOStatement|null, mensagem_de_erro|null].
 */
function consultar(PDO $con, string $sql, array $params = []): array
{
    try {
        $stmt = $con->prepare($sql);
        $stmt->execute($params);
        return [true, $stmt, null];
    } catch (PDOException $e) {
        return [false, null, $e->getMessage()];
    }
}

function converterParaFloat($valor)
{
    $valorLimpo = str_replace(['R$', ' '], '', (string) $valor);
    $valorLimpo = str_replace(',', '.', $valorLimpo);
    return (float) $valorLimpo;
}

function validarENormalizarData($dataString, &$erro)
{
    if (empty($dataString) || trim($dataString) == '' || $dataString == '--') {
        $erro = "vazio";
        return false;
    }
    $dataString = str_replace("'", "", trim($dataString));
    $parts = explode(' ', $dataString);
    if (count($parts) < 2) {
        $erro = "formato inválido (falta hora)";
        return false;
    }
    $datePart = $parts[0];
    $timePart = $parts[1];
    $timeComponents = explode(':', $timePart);
    if (count($timeComponents) == 2) {
        $timePart .= ':00';
    } elseif (count($timeComponents) != 3) {
        $erro = "formato de hora inválido";
        return false;
    }
    $dateComponents = explode('/', $datePart);
    if (count($dateComponents) != 3) {
        $erro = "formato de data inválido (use DD/MM/AAAA)";
        return false;
    }
    $part1 = intval($dateComponents[0]);
    $part2 = intval($dateComponents[1]);
    $year  = intval($dateComponents[2]);

    if ($part2 > 12) {
        $month = $part1;
        $day   = $part2;
    } else if ($part1 > 12) {
        $day   = $part1;
        $month = $part2;
    } else {
        $day   = $part1;
        $month = $part2;
    }
    if (!checkdate($month, $day, $year)) {
        $erro = "data inválida ($day/$month/$year)";
        return false;
    }
    $day   = str_pad($day, 2, '0', STR_PAD_LEFT);
    $month = str_pad($month, 2, '0', STR_PAD_LEFT);
    return "$year-$month-$day $timePart";
}

// ---------------------------------------------------------------
// Upload
// ---------------------------------------------------------------
if (isset($_FILES["arquivo"]) && $_FILES["arquivo"]["name"] != '') {
    $allowed_extension = array('xls', 'xlsx');
    $file_array = explode(".", $_FILES["arquivo"]["name"]);
    $file_extension = strtolower(end($file_array));

    if (in_array($file_extension, $allowed_extension)) {
        try {
            $reader = IOFactory::createReader($file_extension === 'xls' ? 'Xls' : 'Xlsx');
            $spreadsheet = $reader->load($_FILES['arquivo']['tmp_name']);
            $arquivo_nome_final = "$nome_base_arquivo-$hoje1.$file_extension";
            $data = $spreadsheet->getActiveSheet()->toArray();
        } catch (\PhpOffice\PhpSpreadsheet\Reader\Exception $e) {
            die("Error loading file: " . $e->getMessage());
        }

        $respostageral    = "";
        $totalLinhas      = 0;
        $totalImportados  = 0;
        $totalErros       = 0;

        foreach ($data as $rowIndex => $row) {
            if ($rowIndex == 0 && strtoupper(trim((string)($row[0] ?? ''))) == 'PLACA') {
                continue;
            }
            if (empty(array_filter($row))) {
                continue;
            }

            $totalLinhas++;
            $gravar   = true;
            $resposta = "";

            $placa             = isset($row[0])  ? trim((string) $row[0])  : null;
            $datahoracadastro  = isset($row[1])  ? trim((string) $row[1])  : null;
            $datahorainfracao  = isset($row[2])  ? trim((string) $row[2])  : null;
            $autoinfracao      = isset($row[3])  ? trim((string) $row[3])  : null;
            $autoinfracao2     = isset($row[4])  ? trim((string) $row[4])  : null;
            $originario        = isset($row[5])  ? trim((string) $row[5])  : null;
            $orgao             = isset($row[6])  ? trim((string) $row[6])  : null;
            $endereco          = isset($row[7])  ? trim((string) $row[7])  : null;
            $municipio         = isset($row[8])  ? trim((string) $row[8])  : null;
            $uf                = isset($row[9])  ? trim(strtoupper((string) $row[9]))  : null;
            $codigom           = isset($row[10]) ? trim((string) $row[10]) : null;
            $descricaoinfra    = isset($row[11]) ? trim((string) $row[11]) : null;
            $valor_excel       = isset($row[12]) ? trim((string) $row[12]) : null;
            $datalimitecond    = isset($row[13]) ? trim((string) $row[13]) : null;
            $nomecond          = isset($row[14]) ? trim((string) $row[14]) : null;
            $pontos            = isset($row[15]) ? trim((string) $row[15]) : null;
            $gravidade_excel   = isset($row[16]) ? trim((string) $row[16]) : null;
            $etapa             = isset($row[17]) ? trim(strtoupper((string) $row[17])) : null;
            $tramite           = isset($row[18]) ? trim((string) $row[18]) : null;
            $ccustoplan        = isset($row[19]) ? trim((string) $row[19]) : null;

            // -----------------------------------------------
            // VALIDAÇÕES (cada uma com try/catch via helper)
            // -----------------------------------------------

            // Placa
            [$ok, $stmt, $err] = consultar($con, "SELECT placa FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1", [':placa' => $placa]);
            if (!$ok) {
                $resposta .= "- Erro DB Placa: $err;\n";
                $gravar = false;
            } elseif (!$stmt->fetch()) {
                $gravar = false;
                $resposta .= "- Placa não encontrada no sistema ($placa);\n";
            }

            // Data cadastro
            $erro_data_cadastro = "";
            $datahoracadastrof_temp = validarENormalizarData($datahoracadastro, $erro_data_cadastro);
            if ($datahoracadastrof_temp === false) {
                $gravar = false;
                if ($erro_data_cadastro != "vazio") {
                    $resposta .= "- Data e hora de cadastro $erro_data_cadastro (valor informado: '$datahoracadastro');\n";
                } else {
                    $resposta .= "- Data e hora de cadastro não informada;\n";
                }
            }

            // Data infração
            $erro_data_infracao = "";
            $datahorainfracaof_temp = validarENormalizarData($datahorainfracao, $erro_data_infracao);
            if ($datahorainfracaof_temp === false) {
                $gravar = false;
                if ($erro_data_infracao != "vazio") {
                    $resposta .= "- Data e hora da infração $erro_data_infracao (valor informado: '$datahorainfracao');\n";
                } else {
                    $resposta .= "- Data e hora da infração não informada;\n";
                }
            }

            // Auto infração
            if (strlen((string) $autoinfracao) < 8) {
                $gravar = false;
                if (!empty($autoinfracao)) {
                    $resposta .= "- Auto de infração com formato incorreto (mín 8 caracteres);\n";
                } else {
                    $resposta .= "- Auto de infração não informado;\n";
                }
            }

            if (!empty($autoinfracao2) && strlen($autoinfracao2) < 8) {
                $gravar = false;
                $resposta .= "- Auto de infração 2 com formato incorreto (mín 8 caracteres);\n";
            }

            if (!empty($originario) && strlen($originario) < 8) {
                $gravar = false;
                $resposta .= "- AIT ORIGINÁRIA com formato incorreto (mín 8 caracteres);\n";
            }

            if (!in_array($uf, $brasil, true)) {
                $gravar = false;
                $resposta .= "- UF inválido ($uf);\n";
            }

            // Código infração
            if (!empty($codigom)) {
                $codigom = str_replace(["'", "-"], "", $codigom);
                if (strlen($codigom) != 5) {
                    $gravar = false;
                    $resposta .= "- CÓDIGO INFRAÇÃO com formato incorreto (deve ter 5 caracteres);\n";
                }
            } else {
                $gravar = false;
                $resposta .= "- CÓDIGO INFRAÇÃO precisa ser informado;\n";
            }

            // Valor
            $valor = 0;
            if (!empty($valor_excel)) {
                $temp_valor = str_replace(',', '.', $valor_excel);
                if (!is_numeric($temp_valor)) {
                    $gravar = false;
                    $resposta .= "- VALOR não é numérico; $valor_excel\n";
                } else {
                    $valor = (float) $temp_valor;
                }
            }

            // Data limite condutor
            $datalimitecondf_temp = null;
            if (!empty($datalimitecond)) {
                $erro_data_limite = "";
                $datalimitecondf_temp = validarENormalizarData($datalimitecond, $erro_data_limite);
                if ($datalimitecondf_temp === false && $erro_data_limite != "vazio") {
                    $gravar = false;
                    $resposta .= "- AP CONDUTOR DATA VENCIMENTO $erro_data_limite (valor informado: '$datalimitecond');\n";
                }
            }

            // Nome condutor
            if (!empty($nomecond)) {
                [$ok, $stmt, $err] = consultar($con, "SELECT nome FROM bdcorp.tbfuncionario WHERE nome = :nome LIMIT 1", [':nome' => $nomecond]);
                if (!$ok) {
                    $resposta .= "- Erro DB Nome Cond: $err;\n";
                    $gravar = false;
                } elseif (!$stmt->fetch()) {
                    $gravar = false;
                    $resposta .= "- Nome do condutor não encontrado no sistema. Confira a grafia ($nomecond);\n";
                }
            }

            // Pontos
            $pontos_int = null;
            if (isset($pontos) && $pontos !== '') {
                if (is_numeric($pontos)) {
                    $pontos_int = intval($pontos);
                    if (!in_array($pontos_int, $pontosarray, true)) {
                        $gravar = false;
                        $resposta .= "- Valor de pontuação incorreto ($pontos);\n";
                    }
                } else {
                    $gravar = false;
                    $resposta .= "- Valor de pontuação não é numérico ($pontos);\n";
                }
            }
            $pontos = $pontos_int;

            // Gravidade
            $gravidade_input_upper = strtoupper((string) $gravidade_excel);
            $valid_gravs_upper = array_map('strtoupper', $gravs);
            if (!empty($gravidade_excel)) {
                if (!in_array($gravidade_input_upper, $valid_gravs_upper, true) && $gravidade_excel !== '-') {
                    $gravar = false;
                    $resposta .= "- Valor de gravidade incorreto ($gravidade_excel). Lembre-se de enviar esses valores sem acentos;\n";
                }
            }

            // Etapa
            if (!empty($etapa)) {
                if (!in_array($etapa, $etapas, true)) {
                    $gravar = false;
                    $resposta .= "- Etapa inválida ($etapa);\n";
                }
            } else {
                $gravar = false;
                $resposta .= "- Etapa não informada;\n";
            }

            // Trâmite
            if (!empty($tramite) && !in_array($tramite, $tramites, true)) {
                $gravar = false;
                $resposta .= "- Trâmite inválido ($tramite);\n";
            }

            // CCusto plano
            if (!empty($ccustoplan)) {
                [$ok, $stmt, $err] = consultar($con, "SELECT ccusto FROM bdcorp.tbfuncionario WHERE ccusto = :ccusto LIMIT 1", [':ccusto' => $ccustoplan]);
                if (!$ok) {
                    $resposta .= "- Erro DB CCusto: $err;\n";
                    $gravar = false;
                }
                // Se não encontrado, original deixava passar (não é fatal)
            }

            // -----------------------------------------------
            // GRAVAÇÃO
            // -----------------------------------------------
            if (!$gravar) {
                $totalErros++;
                $respostageral .= ">>> NAO IMPORTADO - Auto de infracao $autoinfracao (Placa: $placa)\nMotivos:\n" . $resposta . "\n";
                continue;
            }

            // Formatando órgão
            if (!empty($orgao)) {
                $orgao = str_replace("'", "", $orgao);
            }

            $datahoracadastrof = $datahoracadastrof_temp ?: '0000-00-00 00:00:00';
            $datahorainfracaof = $datahorainfracaof_temp ?: '0000-00-00 00:00:00';

            if ($datalimitecondf_temp) {
                $datalimitecondf = $datalimitecondf_temp;
            } else {
                $datalimitecondf = date("Y-m-d H:i:s", strtotime($datahorainfracaof . " +30 days"));
            }

            $vencimentof     = date("Y-m-d H:i:s", strtotime($datahorainfracaof . " +20 days"));
            $datalimiteloc   = date("Y-m-d H:i:s", strtotime($datahorainfracaof . " +25 days"));

            // Etapas/trâmites
            $tdp = ''; $tfin = ''; $tsup = ''; $status = 0;
            switch ($etapa) {
                case 'EM ABERTO':
                case 'AGUARDANDO ASSINATURA CONDUTOR':
                case 'MULTA ASSINADA':
                    $status = 1;
                    break;
                case 'CONCLUIDO':
                case 'MULTA INDEVIDA':
                case 'COLABORADOR DEMITIDO':
                    $tdp = 'DP Finalizado';
                    $tfin = 'Finalizado Financeiro';
                    $status = 5;
                    break;
                case 'ENVIADO PARA DESCONTO':
                    $tdp = 'Confirmar Desconto';
                    $tfin = 'Fazer Pagamento';
                    $status = 2;
                    break;
            }
            if (empty($tramite) && $etapa === 'EM ABERTO') {
                $tramite = 'EM ABERTO';
            }

            $idfunc = null; $nomec = null; $codfilial = null; $codempresa = null; $cpf = null; $ccustocond = null; $matriculac = null;

            // ------------------------------------------------
            // CONDUTOR POR NOME INFORMADO OU VISTORIA AUTOMÁTICA
            // ------------------------------------------------

            if (!empty($nomecond)) {

                // Se a planilha informou o condutor, mantém a busca pelo nome.
                [$ok, $stmt, $err] = consultar($con, "
                    SELECT
                        idtbfuncionario,
                        nome,
                        codfilial,
                        codempresa,
                        cpf,
                        ccusto,
                        matricula
                    FROM bdcorp.tbfuncionario
                    WHERE nome = :nome
                    ORDER BY
                        CASE
                            WHEN dtdemissao = '0000-00-00' THEN 1
                            ELSE 2
                        END,
                        dtdemissao DESC
                    LIMIT 1
                ", [
                    ':nome' => $nomecond
                ]);

                if (!$ok) {
                    $respostageral .= "Erro ao buscar condutor por nome ($autoinfracao): $err\n";
                    $totalErros++;
                    continue;
                }

                if ($rowa = $stmt->fetch(PDO::FETCH_ASSOC)) {
                    $idfunc     = $rowa['idtbfuncionario'];
                    $nomec      = $rowa['nome'];
                    $codfilial  = $rowa['codfilial'];
                    $codempresa = $rowa['codempresa'];
                    $cpf        = $rowa['cpf'];
                    $ccustocond = $rowa['ccusto'];
                    $matriculac = $rowa['matricula'];
                }

            } else {

                // Sem condutor informado na planilha:
                // procura a última vistoria válida da placa
                // realizada até a data da infração.

                $dataInfraConsulta = substr(
                    (string) $datahorainfracaof_temp,
                    0,
                    10
                );

                [$ok, $stmt, $err] = consultar($con, "
                    SELECT
                        idtbvistoria,
                        nome,
                        matricula,
                        datavistoria
                    FROM bdfrota.tbvistoria
                    WHERE UPPER(TRIM(placa)) = :placa
                      AND DATE(datavistoria) <= :data
                      AND (statusreg = '1' OR statusreg IS NULL)
                    ORDER BY
                        datavistoria DESC,
                        idtbvistoria DESC
                    LIMIT 1
                ", [
                    ':placa' => strtoupper(trim((string) $placa)),
                    ':data'  => $dataInfraConsulta
                ]);

                if (!$ok) {
                    $respostageral .= "Erro ao buscar vistoria do condutor ($autoinfracao): $err\n";
                    $totalErros++;
                    continue;
                }

                $row_cond = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($row_cond) {

                    // Dados encontrados na vistoria.
                    $nomec = trim((string) $row_cond['nome']);
                    $matriculac = trim((string) $row_cond['matricula']);

                    // Busca os dados complementares do funcionário
                    // utilizando a matrícula encontrada na vistoria.
                    if (!empty($matriculac)) {

                        [$ok, $stmt, $err] = consultar($con, "
                            SELECT
                                idtbfuncionario,
                                nome,
                                codfilial,
                                codempresa,
                                cpf,
                                ccusto
                            FROM bdcorp.tbfuncionario
                            WHERE matricula = :matricula
                            ORDER BY idtbfuncionario DESC
                            LIMIT 1
                        ", [
                            ':matricula' => $matriculac
                        ]);

                        if (!$ok) {
                            $respostageral .= "Erro ao buscar cadastro do condutor ($autoinfracao): $err\n";
                            $totalErros++;
                            continue;
                        }

                        if ($row_func = $stmt->fetch(PDO::FETCH_ASSOC)) {
                            if (empty($nomec)) {
                                $nomec = $row_func['nome'];
                            }

                            $idfunc     = $row_func['idtbfuncionario'];
                            $codfilial  = $row_func['codfilial'];
                            $codempresa = $row_func['codempresa'];
                            $cpf        = $row_func['cpf'];
                            $ccustocond = $row_func['ccusto'];
                        }
                    }

                    $origemCondutor =
                        substr((string) $row_cond['datavistoria'], 0, 10) === $dataInfraConsulta
                            ? 'DIA'
                            : 'ANTERIOR';

                    $respostageral .= "Condutor localizado pela vistoria ($origemCondutor): "
                        . "$nomec - Matrícula: $matriculac - "
                        . "Vistoria: {$row_cond['datavistoria']} - "
                        . "Auto: $autoinfracao\n";

                } else {
                    $respostageral .= "Aviso: nenhuma vistoria válida encontrada para o auto "
                        . "$autoinfracao (placa $placa, infração $datahorainfracaof). "
                        . "Condutor não identificado automaticamente.\n";
                }
            }

            // Aviso caso não tenha sido possível identificar a matrícula.
            if (empty($matriculac)) {
                $respostageral .= "Aviso: matrícula do condutor não localizada para o auto "
                    . "$autoinfracao (placa $placa).\n";
            }

            // Filial
            $filial = null;
            if ($codempresa && $codfilial) {
                [$ok, $stmt, $err] = consultar($con,
                    "SELECT nome FROM bdcorp.tbfilial WHERE codempresa = :codempresa AND codfilial = :codfilial LIMIT 1",
                    [':codempresa' => $codempresa, ':codfilial' => $codfilial]
                );
                if ($ok && ($row3 = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    $filial = $row3['nome'];
                }
            }

            // Descrição infração
            if (empty($descricaoinfra) && !empty($codigom)) {
                [$ok, $stmt, $err] = consultar($con,
                    "SELECT descricao FROM bdfrota.tbacodmulta WHERE codigomulta = :cod LIMIT 1",
                    [':cod' => $codigom]
                );
                if ($ok && ($row4 = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    $descricaoinfra = $row4['descricao'];
                }
            }

            // Pontos
            if (empty($pontos) && $pontos !== 0 && !empty($codigom)) {
                [$ok, $stmt, $err] = consultar($con,
                    "SELECT pontos FROM bdfrota.tbacodmulta WHERE codigomulta = :cod LIMIT 1",
                    [':cod' => $codigom]
                );
                if ($ok && ($row4 = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    $pontos = (int) $row4['pontos'];
                }
            }

            // Gravidade
            $gravidade = $gravidade_excel;
            if ((empty($gravidade) || $gravidade == '-') && !empty($codigom)) {
                [$ok, $stmt, $err] = consultar($con,
                    "SELECT gravidade FROM bdfrota.tbacodmulta WHERE codigomulta = :cod LIMIT 1",
                    [':cod' => $codigom]
                );
                if ($ok && ($row4 = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    $gravidade = $row4['gravidade'];
                }
            }

            // Valor
            if (empty($valor) && !empty($codigom)) {
                [$ok, $stmt, $err] = consultar($con,
                    "SELECT valor FROM bdfrota.tbacodmulta WHERE codigomulta = :cod LIMIT 1",
                    [':cod' => $codigom]
                );
                if ($ok && ($row5 = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    $valor = (float) str_replace(',', '.', (string) $row5['valor']);
                }
            }

            // Apostrofo no autoinfracao (mantendo a lógica original)
            if (strpos((string) $autoinfracao, "'") !== false) {
                $autoinfracao = substr($autoinfracao, 1);
            }

            // Veículo (locador + ccusto)
            $idlocador = null; $ccustoveic = null;
            [$ok, $stmt, $err] = consultar($con,
                "SELECT idlocador, ccusto FROM bdfrota.tbveiculo WHERE placa = :placa LIMIT 1",
                [':placa' => $placa]
            );
            if ($ok && ($row5_veic = $stmt->fetch(PDO::FETCH_ASSOC))) {
                $idlocador  = $row5_veic['idlocador'];
                $ccustoveic = $row5_veic['ccusto'];
            }

            // CCusto final
            $ccustofinal = null;
            if (!empty($ccustoplan)) {
                $ccustofinal = $ccustoplan;
            } elseif (!empty($ccustocond)) {
                $ccustofinal = $ccustocond;
            } elseif (!empty($ccustoveic)) {
                $ccustofinal = $ccustoveic;
            }

            // Taxa adm
            $taxaadm = 0.0;
            if ($idlocador) {
                [$ok, $stmt, $err] = consultar($con,
                    "SELECT taxaadm FROM bdfrota.tbfornecedor WHERE idtbfornecedor = :id LIMIT 1",
                    [':id' => $idlocador]
                );
                if ($ok && ($row6 = $stmt->fetch(PDO::FETCH_ASSOC))) {
                    if (!empty($row6['taxaadm'])) {
                        $taxaadm = (float) str_replace(',', '.', (string) $row6['taxaadm']);
                    }
                }
            }
            if ($taxaadm == 0.0 && $idlocador) {
                if (in_array($idlocador, ['2', '9', '16', '17', '19'], true)) {
                    $taxaadm = round(0.15 * $valor, 2);
                } elseif (in_array($idlocador, ['3', '4', '14', '15'], true)) {
                    $taxaadm = 25.00;
                } elseif (in_array($idlocador, ['6', '8'], true)) {
                    $taxaadm = round(0.20 * $valor, 2);
                }
            }

            $valtotal = $valor + $taxaadm;
            $valorMulta = $valtotal > 0 ? $valtotal : $valor;
            $numparcelas = $valorMulta > 0 ? ceil($valorMulta / 200) : 1;
            if ($numparcelas == 0) $numparcelas = 1;
            $valparcelas = $valorMulta > 0 ? ceil(($valorMulta / $numparcelas) * 100) / 100 : 0.0;

            // Limites dos textos descritivos de tbmulta, conforme o DDL.
            $limitesTexto = [
                'orgao' => ['orgao', 45], 'endereco' => ['endereco', 45],
                'municipio' => ['municipio', 45], 'nomec' => ['nomec', 45],
                'ccusto' => ['ccustofinal', 45], 'filial' => ['filial', 45],
                'descricaoinfra' => ['descricaoinfra', 200],
            ];
            foreach ($limitesTexto as $campo => [$variavel, $limite]) {
                if (mb_strlen((string)$$variavel, 'UTF-8') > $limite) {
                    $$variavel = mb_substr((string)$$variavel, 0, $limite, 'UTF-8');
                    $respostageral .= "Aviso: campo $campo do auto $autoinfracao limitado a $limite caracteres. Confira o conteúdo completo na planilha enviada.\n";
                }
            }

            // Identificadores não podem ser abreviados para evitar associações incorretas.
            $identificadorInvalido = false;
            foreach (['placa' => [$placa, 45], 'autoinfracao' => [$autoinfracao, 45],
                      'autoinfracao2' => [$autoinfracao2, 100], 'originario' => [$originario, 90],
                      'matriculac' => [$matriculac, 45]] as $campo => [$conteudo, $limite]) {
                if (mb_strlen((string)$conteudo, 'UTF-8') > $limite) {
                    $respostageral .= "Erro: identificador $campo do auto $autoinfracao excede $limite caracteres; registro não gravado.\n";
                    $identificadorInvalido = true;
                }
            }
            if ($identificadorInvalido) {
                $totalErros++;
                continue;
            }

            // Verifica duplicidade
            [$ok, $stmt, $err] = consultar($con,
                "SELECT idtbmulta, placa FROM bdfrota.tbmulta WHERE autoinfracao = :auto LIMIT 1",
                [':auto' => $autoinfracao]
            );
            if (!$ok) {
                $respostageral .= "Erro ao verificar duplicidade ($autoinfracao): $err\n";
                $totalErros++;
                continue;
            }
            $multaExistente = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($multaExistente) {
                if (strtoupper(trim((string)$multaExistente['placa'])) !== strtoupper(trim((string)$placa))) {
                    $respostageral .= "Auto $autoinfracao já cadastrado para outra placa; dados preservados.\n";
                    $totalErros++;
                    continue;
                }
                try {
                    $con->beginTransaction();
                    $stmtAtualizar = $con->prepare("
                        UPDATE bdfrota.tbmulta SET
                            nomec = COALESCE(NULLIF(:nome, ''), nomec),
                            matriculac = COALESCE(NULLIF(:matricula, ''), matriculac),
                            ccusto = COALESCE(NULLIF(:ccusto, ''), ccusto)
                        WHERE idtbmulta = :id
                    ");
                    $stmtAtualizar->execute([
                        ':nome' => (string)$nomec, ':matricula' => (string)$matriculac,
                        ':ccusto' => (string)$ccustofinal, ':id' => $multaExistente['idtbmulta'],
                    ]);
                    $stmtAtualizarMov = $con->prepare("
                        UPDATE bdfrota.tbmovidatramite SET
                            nome = COALESCE(NULLIF(:nome, ''), nome),
                            matricula = COALESCE(NULLIF(:matricula, ''), matricula),
                            cpf = COALESCE(NULLIF(:cpf, ''), cpf)
                        WHERE idmulta = :id OR (autoinfra = :auto AND placa = :placa)
                    ");
                    $stmtAtualizarMov->execute([
                        ':nome' => (string)$nomec, ':matricula' => (string)$matriculac,
                        ':cpf' => (string)$cpf, ':id' => $multaExistente['idtbmulta'],
                        ':auto' => $autoinfracao, ':placa' => $placa,
                    ]);
                    $con->commit();
                    $totalImportados++;
                } catch (PDOException $e) {
                    if ($con->inTransaction()) $con->rollBack();
                    $respostageral .= "Erro ao atualizar condutor da multa $autoinfracao: " . $e->getMessage() . "\n";
                    $totalErros++;
                }
                continue;
            }

            // -----------------------------------------------
            // INSERT tbmulta + tbmovidatramite
            // -----------------------------------------------
            try {
                $sqlInsertMulta = "
                    INSERT INTO bdfrota.tbmulta (
                        placa, filial, ccusto, fornecedor, autoinfracao, datainfracao, datalimiteloc,
                        vencimento, codigom, pontos, gravidade, valor, taxaadm, valtotal, orgao,
                        endereco, municipio, matriculac, nomec, datalimitecond, descricaoinfra,
                        ufinfra, originario, datahoracadastro, autoinfracao2, etapa, numparcelas, valparcelas
                    ) VALUES (
                        :placa, :filial, :ccusto, :fornecedor, :autoinfracao, :datainfracao, :datalimiteloc,
                        :vencimento, :codigom, :pontos, :gravidade, :valor, :taxaadm, :valtotal, :orgao,
                        :endereco, :municipio, :matriculac, :nomec, :datalimitecond, :descricaoinfra,
                        :ufinfra, :originario, :datahoracadastro, :autoinfracao2, :etapa, :numparcelas, :valparcelas
                    )
                ";

                $stmtIns = $con->prepare($sqlInsertMulta);
                $stmtIns->execute([
                    ':placa'            => $placa,
                    ':filial'           => (string) $filial,
                    ':ccusto'           => (string) $ccustofinal,
                    ':fornecedor'       => (string) $idlocador,
                    ':autoinfracao'     => $autoinfracao,
                    ':datainfracao'     => $datahorainfracaof,
                    ':datalimiteloc'    => $datalimiteloc,
                    ':vencimento'       => $vencimentof,
                    ':codigom'          => (string) $codigom,
                    ':pontos'           => $pontos,
                    ':gravidade'        => (string) $gravidade,
                    ':valor'            => $valor,
                    ':taxaadm'          => $taxaadm,
                    ':valtotal'         => $valtotal,
                    ':orgao'            => (string) $orgao,
                    ':endereco'         => (string) $endereco,
                    ':municipio'        => (string) $municipio,
                    ':matriculac'       => (string) $matriculac,
                    ':nomec'            => (string) $nomec,
                    ':datalimitecond'   => $datalimitecondf,
                    ':descricaoinfra'   => (string) $descricaoinfra,
                    ':ufinfra'          => (string) $uf,
                    ':originario'       => (string) $originario,
                    ':datahoracadastro' => $datahoracadastrof,
                    ':autoinfracao2'    => (string) $autoinfracao2,
                    ':etapa'            => (string) $etapa,
                    ':numparcelas'      => (int) $numparcelas,
                    ':valparcelas'      => $valparcelas,
                ]);

                $idtbmulta = (int) $con->lastInsertId();

                [$ok, $stmt10, $err10] = consultar($con,
                    "SELECT autoinfra FROM bdfrota.tbmovidatramite WHERE idmulta = :id OR autoinfra = :auto LIMIT 1",
                    [':id' => $idtbmulta, ':auto' => $autoinfracao]
                );
                $linhas10 = ($ok && $stmt10->fetch()) ? 1 : 0;

                if ($linhas10 <= 0) {
                    $stmtMov = $con->prepare("
                        INSERT INTO bdfrota.tbmovidatramite (
                            placa, autoinfra, pontuacao, gravidade, apCondDV, dtinfra, dtvenc,
                            valor, nome, matricula, cpf, dtcons, idmulta, tramite, tdp, tfin, tsup, status
                        ) VALUES (
                            :placa, :autoinfra, :pontuacao, :gravidade, :apCondDV, :dtinfra, :dtvenc,
                            :valor, :nome, :matricula, :cpf, :dtcons, :idmulta, :tramite, :tdp, :tfin, :status
                        )
                    ");
                    $stmtMov->execute([
                        ':placa'      => $placa,
                        ':autoinfra'  => $autoinfracao,
                        ':pontuacao'  => $pontos,
                        ':gravidade'  => (string) $gravidade,
                        ':apCondDV'   => $datalimitecondf,
                        ':dtinfra'    => $datahorainfracaof,
                        ':dtvenc'     => $vencimentof,
                        ':valor'      => $valtotal,
                        ':nome'       => (string) $nomec,
                        ':matricula'  => (string) $matriculac,
                        ':cpf'        => (string) $cpf,
                        ':dtcons'     => $hoje,
                        ':idmulta'    => $idtbmulta,
                        ':tramite'    => (string) $tramite,
                        ':tdp'        => (string) $tdp,
                        ':tfin'       => (string) $tfin,
                        ':tsup'       => (string) $tsup,
                        ':status'     => (int) $status,
                    ]);
                }

                $totalImportados++;

            } catch (PDOException $e) {
                error_log("Erro no banco ao processar multa $autoinfracao: " . $e->getMessage());
                $respostageral .= "Erro ao gravar multa $autoinfracao: " . $e->getMessage() . "\n";
                $totalErros++;
            }
        } // end foreach

        // ---------------------------------------------------
        // Log
        // ---------------------------------------------------
        try {
            if (class_exists('Log')) {
                $log = new Log($con);
                $acao = 'Importou/atualizou multas';
                $tipo = 'cadastro';
                $logresult = $log->enviarlognovo($hoje, $acao, '', $matr_autor, $tipo, '');
            }
        } catch (Throwable $e) {
            error_log("Erro ao registrar log da importação: " . $e->getMessage());
        }

        // ---------------------------------------------------
        // Resumo
        // ---------------------------------------------------
        $resumo  = "========================================\n";
        $resumo .= "     RESUMO DA IMPORTACAO DE MULTAS\n";
        $resumo .= "========================================\n\n";
        $resumo .= "Total de linhas processadas: $totalLinhas\n";
        $resumo .= "Registros importados/atualizados com sucesso: $totalImportados\n";
        $resumo .= "Registros com erro: $totalErros\n";
        $resumo .= "========================================\n\n";

        $mensagemFinal = $resumo;
        if (!empty($respostageral)) {
            $mensagemFinal .= "DETALHES / AVISOS:\n" . $respostageral . "\n";
        } else {
            $mensagemFinal .= "Todos os registros foram importados/atualizados com sucesso!\n\n";
        }

        $pastaDisponivel = is_dir($_UP['pasta']) || @mkdir($_UP['pasta'], 0775, true);
        if ($pastaDisponivel && @move_uploaded_file($_FILES['arquivo']['tmp_name'], $_UP['pasta'] . $arquivo_nome_final)) {
            $mensagemFinal .= "Arquivo Excel salvo com sucesso como: " . $arquivo_nome_final;
        } else {
            $upload_error = error_get_last();
            $mensagemFinal .= "ATENCAO: Nao foi possivel salvar o arquivo no servidor.";
            if ($upload_error) {
                $mensagemFinal .= "\nDetalhe: " . $upload_error['message'];
            }
        }
        echo "<script language='javascript' type='text/javascript'>alert(" . json_encode($mensagemFinal, JSON_HEX_APOS | JSON_HEX_QUOT) . "); window.location.href = '../importarmultasnovas.php';</script>";

    } else {
        echo "<script language='javascript' type='text/javascript'>alert('Extensão de arquivo não permitida. Use XLS ou XLSX.'); window.history.back();</script>";
    }
} else {
    echo "<script language='javascript' type='text/javascript'>alert('Nenhum arquivo selecionado para importação.'); window.history.back();</script>";
}

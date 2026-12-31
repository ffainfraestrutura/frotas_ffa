<?php
require_once __DIR__ . '/../../config/bootstrap.php';

// Aumenta limites de execução
set_time_limit(300); // 5 minutos
ini_set('memory_limit', '512M');

include("../../conecta03.php");
include_once "../../func/log3.php";

// Define charset UTF-8 para a conexão
app_db_set_charset($con, "utf8mb4");

$hoje = date('Y-m-d H:i:s');

$etapaf = $_POST['etapaf'];
$data_inicial = $_POST['data_inicialf'];
$data_final = $_POST['data_finalf'];

// Define nome do arquivo
$arquivo = "rel-multas-$etapaf-$data_inicial-$data_final.xls";

// Limpa qualquer saída anterior
if (ob_get_level()) {
    ob_end_clean();
}

// Envia headers ANTES de qualquer HTML
header("Expires: Mon, 07 Jul 2016 05:00:00 GMT");
header("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
header("Cache-Control: no-cache, must-revalidate");
header("Pragma: no-cache");
header("Content-type: application/x-msexcel; charset=utf-8");
header("Content-Disposition: attachment; filename=\"{$arquivo}\"");
header("Content-Description: PHP Generated Data");

// Inicia tabela Excel - IMPRIME DIRETO (modelo antigo com 31 colunas)
echo "<table border='1'>";
echo "<tr>
    <th>Placa</th>
    <th>Locadora</th>
    <th>Unidade</th>
    <th>Gravidade</th>
    <th>Numero Auto</th>
    <th>Data Infracao</th>
    <th>Apresentar condutor em</th>
    <th>Apresentar condutor a locadora em</th>
    <th>Situacao</th>
    <th>Valor</th>
    <th>Valor do Desconto</th>
    <th>Taxa Administrativa</th>
    <th>Valor Total</th>
    <th>Tramite</th>
    <th>Etapa</th>
    <th>Endereco da Infracao</th>
    <th>Cidade da Infracao</th>
    <th>Estado da Infracao</th>
    <th>Orgao Emissor</th>
    <th>Descricao da Infracao</th>
    <th>Condutor Indicado</th>
    <th>Matricula Indicado</th>
    <th>CPF Indicado</th>
    <th>Centro de Custo do Indicado</th>
    <th>Descontado do condutor</th>
    <th>Desconto a partir</th>
    <th>Parecer</th>
    <th>Parecer por</th>
    <th>Codigo da Infracao</th>
    <th>Data Hora de Cadastro</th>
    <th>Pontos</th>
    <th>Data de Envio</th>
</tr>";

// Força envio do cabeçalho
flush();

// Query modelo antigo - com todas as colunas necessárias
if ($etapaf == 'TODAS') {
    $sql = "SELECT a.idtbmulta, a.etapa, a.datalimitecond, a.placa, a.autoinfracao, a.descricaoinfra, a.codigom, a.orgao, a.datalimiteloc, a.valor, a.valdesconto, a.taxaadm, a.valtotal, a.endereco, a.municipio, a.ufinfra, a.pontos, b.idtbmovidatramite, b.placa, b.autoinfra, b.dtinfra, b.dtvenc, b.tramite, b.gravidade, b.apCondDV, b.status, DATEDIFF(b.apCondDV, CURDATE()) as diferenca, b.idmulta, b.locadora, b.dtcons, b.nome, b.matricula, b.parecer, b.parecerpor, b.descontocol, b.dtdesconto 
        FROM bdfrota.tbmulta a
        LEFT JOIN bdfrota.tbmovidatramite b ON a.placa = b.placa AND a.autoinfracao = b.autoinfra
        WHERE a.placa <> 'ABC1234' AND a.placa <> 'ABC1245' 
        AND b.dtcons BETWEEN '$data_inicial 00:00:00' AND '$data_final 23:59:59'
        GROUP BY a.autoinfracao;";
} else {
    $sql = "SELECT a.idtbmulta, a.etapa, a.datalimitecond, a.placa, a.autoinfracao, a.descricaoinfra, a.codigom, a.orgao, a.datalimiteloc, a.valor, a.valdesconto, a.taxaadm, a.valtotal, a.endereco, a.municipio, a.ufinfra, a.pontos, b.idtbmovidatramite, b.placa, b.autoinfra, b.dtinfra, b.dtvenc, b.tramite, b.gravidade, b.apCondDV, b.status, DATEDIFF(b.apCondDV, CURDATE()) as diferenca, b.idmulta, b.locadora, b.dtcons, b.nome, b.matricula, b.parecer, b.parecerpor, b.descontocol, b.dtdesconto 
        FROM bdfrota.tbmulta a
        LEFT JOIN bdfrota.tbmovidatramite b ON a.placa = b.placa AND a.autoinfracao = b.autoinfra
        WHERE a.placa <> 'ABC1234' AND a.placa <> 'ABC1245' 
        AND a.etapa = '$etapaf'
        AND b.dtcons BETWEEN '$data_inicial 00:00:00' AND '$data_final 23:59:59'
        GROUP BY a.autoinfracao;";
}

$resultado = app_query($con, $sql) or die(app_db_error($con));

$contador = 0;

// Loop - IMPRIME CADA LINHA DIRETAMENTE (streaming)
while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)) {
    $idtbmulta = $row['idtbmulta'];
    $etapa1 = app_utf8_to_latin1($row['etapa']);
    $datalimitecond = $row['datalimitecond'];
    $placa = $row['placa'];
    $autoinfracao = $row['autoinfracao'];
    $descricaoinfra = app_utf8_to_latin1($row['descricaoinfra']);
    $codigom = $row['codigom'];
    $orgao = app_utf8_to_latin1($row['orgao']);
    $datalimiteloc = $row['datalimiteloc'];

    $valor = $row['valor'];
    $valdesconto = $row['valdesconto'];
    $taxaadm = $row['taxaadm'];
    $valor_total = $row['valtotal'];

    $endereco = app_utf8_to_latin1($row['endereco']);
    $municipio = app_utf8_to_latin1($row['municipio']);
    $ufinfra = $row['ufinfra'];
    $pontos = $row['pontos'];

    $idtbmovidatramite = $row['idtbmovidatramite'];
    $gravidade = app_utf8_to_latin1($row['gravidade']);
    $apCondDV = $row['apCondDV'];
    $datainfra = $row['dtinfra'];
    $dtvenc = $row['dtvenc'];
    $tramite = app_utf8_to_latin1($row['tramite']);
    $status = $row['status'];

    $idlocador = $row['locadora'];
    $dtcons = $row['dtcons'];
    $nomecond = app_utf8_to_latin1($row['nome']);
    $matriculacond = $row['matricula'];

    $parecerf = app_utf8_to_latin1($row['parecer']);
    $parecerpor = $row['parecerpor'];
    $dtdesconto = $row['dtdesconto'];
    $descontocol = app_utf8_to_latin1($row['descontocol']);

    $dataEnvio = '';
    $stmtEnvio = app_prepare($con, "SELECT data_e_hora FROM bdfrota.tblog WHERE placa = ? AND tipo = 'multa' AND acao LIKE ? ORDER BY data_e_hora DESC LIMIT 1");
    if ($stmtEnvio) {
        $likeEnvio = '%' . $autoinfracao . '-Imprimir Recibo DP%';
        app_stmt_bind_param($stmtEnvio, 'ss', $placa, $likeEnvio);
        app_stmt_execute($stmtEnvio);
        $resultadoEnvio = app_stmt_get_result($stmtEnvio);
        $rowEnvio = $resultadoEnvio ? app_fetch_assoc($resultadoEnvio) : null;
        $dataEnvio = (string) ($rowEnvio['data_e_hora'] ?? '');
        app_stmt_close($stmtEnvio);
    }

    if (!empty($dataEnvio)) {
        try {
            $dataEnvio_view = DateTime::createFromFormat('Y-m-d H:i:s', $dataEnvio)->format('d/m/Y H:i:s');
        } catch (Exception $e) {
            $dataEnvio_view = '';
        }
    } else {
        $dataEnvio_view = '';
    }

    // Buscar CPF e Centro de Custo do condutor
    $sql_func = "SELECT ccusto, cpf FROM bdcorp.tbfuncionario WHERE matricula='$matriculacond';";
    $resultado_func = app_query($con, $sql_func);
    if ($resultado_func) {
        $row_func = app_fetch_array($resultado_func, PDO::FETCH_BOTH);
        $ccustocond = app_utf8_to_latin1($row_func['ccusto'] ?? '');
        // Preserva CPF como string para evitar perder zeros
        $cpfcond = app_utf8_to_latin1($row_func['cpf'] ?? '');
    } else {
        $ccustocond = '';
        $cpfcond = '';
    }

    // Buscar Locadora (fantasia) se não encontrada
    if ($idlocador == "") {
        $sql_veiculo = "SELECT idlocador, unidade FROM bdfrota.tbveiculo WHERE placa ='$placa';";
        $resultado_veiculo = app_query($con, $sql_veiculo);
        if ($resultado_veiculo) {
            $row_veiculo = app_fetch_array($resultado_veiculo, PDO::FETCH_BOTH);
            $idlocador = $row_veiculo['idlocador'] ?? '';
            $unidade = app_utf8_to_latin1($row_veiculo['unidade'] ?? '');
        } else {
            $idlocador = '';
            $unidade = '';
        }
    } else {
        $sql_unidade = "SELECT unidade FROM bdfrota.tbveiculo WHERE placa ='$placa';";
        $resultado_unidade = app_query($con, $sql_unidade);
        if ($resultado_unidade) {
            $row_unidade = app_fetch_array($resultado_unidade, PDO::FETCH_BOTH);
            $unidade = app_utf8_to_latin1($row_unidade['unidade'] ?? '');
        } else {
            $unidade = '';
        }
    }

    // Buscar fantasia da locadora
    $sql_fornecedor = "SELECT fantasia FROM bdfrota.tbfornecedor WHERE idtbfornecedor='$idlocador' ";
    $resultado_fornecedor = app_query($con, $sql_fornecedor);
    if ($resultado_fornecedor) {
        $row_fornecedor = app_fetch_array($resultado_fornecedor, PDO::FETCH_BOTH);
        $fantasia = app_utf8_to_latin1($row_fornecedor['fantasia'] ?? 'PRÓPRIO');
    } else {
        $fantasia = 'PRÓPRIO';
    }

    // Buscar nome de quem fez o parecer
    $sql_parecer = "SELECT nome FROM bdcorp.tbfuncionario WHERE matricula='$parecerpor';";
    $resultado_parecer = app_query($con, $sql_parecer);
    if ($resultado_parecer) {
        $row_parecer = app_fetch_array($resultado_parecer, PDO::FETCH_BOTH);
        $nomeparecer = ($row_parecer['nome'] ?? '');
    } else {
        $nomeparecer = '';
    }

    // Formatar datas
    if (!empty($datainfra)) {
        try {
            $datainfra_view = DateTime::createFromFormat('Y-m-d H:i:s', $datainfra)->format('d/m/Y H:i:s');
        } catch (Exception $e) {
            $datainfra_view = '';
        }
    } else {
        $datainfra_view = '';
    }

    if (!empty($datalimitecond)) {
        try {
            $datalimitecond_view = DateTime::createFromFormat('Y-m-d H:i:s', $datalimitecond)->format('d/m/Y');
        } catch (Exception $e) {
            $datalimitecond_view = '00/00/0000';
        }
    } else {
        $datalimitecond_view = '00/00/0000';
    }

    if (!empty($datalimiteloc)) {
        try {
            $datalimiteloc_view = DateTime::createFromFormat('Y-m-d H:i:s', $datalimiteloc)->format('d/m/Y H:i:s');
        } catch (Exception $e) {
            $datalimiteloc_view = '';
        }
    } else {
        $datalimiteloc_view = '';
    }

    if (!empty($dtcons)) {
        try {
            $datahoracadastro = DateTime::createFromFormat('Y-m-d H:i:s', $dtcons)->format('d/m/Y H:i:s');
        } catch (Exception $e) {
            $datahoracadastro = '';
        }
    } else {
        $datahoracadastro = '';
    }

    // Calcular situação do prazo
    try {
        $inicio = new DateTime($hoje);
        if (!empty($datalimitecond)) {
            $apCondDV1 = new DateTime($datalimitecond);
        } else {
            $apCondDV1 = new DateTime('0001-01-01');
        }

        $dateInterval = $inicio->diff($apCondDV1);
        $intervalo = $dateInterval->format('%a dia(s)');
    } catch (Exception $e) {
        $intervalo = '0 dia(s)';
    }

    if ($datalimitecond_view == '00/00/0000' || empty($datalimitecond)) {
        $situacao = "Indeterminado";
    } elseif ($hoje > $datalimitecond) {
        $situacao = app_utf8_to_latin1("Prazo vencido ha " . $intervalo);
    } else {
        $situacao = app_utf8_to_latin1("Prazo vence em " . $intervalo);
    }

    // Montando a linha do Excel - EXATAMENTE AS 31 COLUNAS DO MODELO ANTIGO
    if ($placa <> '') {
        // IMPRIME LINHA DIRETAMENTE (streaming)
        echo "<tr>
            <td>$placa</td>
            <td>$fantasia</td>
            <td>$unidade</td>
            <td>$gravidade</td>
            <td>$autoinfracao</td>
            <td>$datainfra_view</td>
            <td>$datalimitecond_view</td>
            <td>$datalimiteloc_view</td>
            <td>$situacao</td>
            <td>$valor</td>
            <td>$valdesconto</td>
            <td>$taxaadm</td>
            <td>$valor_total</td>
            <td>$tramite</td>
            <td>$etapa1</td>
            <td>$endereco</td>
            <td>$municipio</td>
            <td>$ufinfra</td>
            <td>$orgao</td>
            <td>$descricaoinfra</td>
            <td>$nomecond</td>
            <td>'$matriculacond</td>
            <td>'$cpfcond</td>
            <td>$ccustocond</td>
            <td>$descontocol</td>
            <td>$dtdesconto</td>
            <td>$parecerf</td>
            <td>$nomeparecer</td>
            <td>$codigom</td>
            <td>$datahoracadastro</td>
            <td>$pontos</td>
            <td>$dataEnvio_view</td>
        </tr>";
        
        // Flush a cada 50 registros para evitar timeout
        $contador++;
        if ($contador % 50 == 0) {
            flush();
        }
    }
}

// Fecha tabela
echo "</table>";

// Libera recursos
app_db_free_result($resultado);
app_db_close($con);
exit();
?>

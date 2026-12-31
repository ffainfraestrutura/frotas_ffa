<?php
require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['matricula'])) {
    header('Location: ../../index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Envie o formulario de vistoria multicondutor.');
}

date_default_timezone_set('America/Sao_Paulo');
header('Content-type: text/html; charset=ISO-8859-1');
//include("../conecta.php");
include_once __DIR__ . '/../../func/log.php';
include_once __DIR__ . '/../../conecta.php';

/*$servidor="10.27.0.100";
$usuario="blvp";
$senha=app_env('DB_PASSWORD', '');
$db="bdfrota";

$con=mysqlI_connect($servidor,$usuario,$senha,$db) or die (app_db_error());*/

$hoje = date('Y-m-d H:i:s');
$agora = date("H:i:s");

$usuarioLogado = trim((string) ($_SESSION['nome'] ?? ''));
if ($usuarioLogado === '') {
    $usuarioLogado = trim((string) ($_SESSION['usuario'] ?? $_SESSION['matricula']));
}
$nome = 'FROTA ' . $usuarioLogado;
$matricula = $_POST['matricula'] ?? '';
$cpf = $_POST['cpf'] ?? '';

if (strpos($cpf, ".") !== false) {
    $cpf = str_replace(".", "", $cpf);

    if (strpos($cpf, "-") !== false) {
        $cpf = str_replace("-", "", $cpf);
    }
} else {
    $cpf = $cpf;
}

$cnh = $_POST['cnh'] ?? '';
$categoriacnh = $_POST['categoriacnh'] ?? '';
$validadecnh = $_POST['validadecnh'] ?? '';

/*$cnh2 = $_POST['cnh2'] ?? '';
$categoriacnh2 = $_POST['categoriacnh2'] ?? '';
$validadecnh2 = $_POST['validadecnh2'] ?? '';

if($cnh == ''){
    $cnhfim = $cnh2;
    $categoriacnhfim = $categoriacnh2;
    $validadecnhfim = $validadecnh2;

    $validadecnhfim =  str_replace('/', '-', $validadecnhfim);
    $validadecnhfim = date("Y-m-d", strtotime($validadecnhfim));
} else {
    $cnhfim = $cnh;
    $categoriacnhfim = $categoriacnh;
    $validadecnhfim = $validadecnh;
}*/

$placa = $_POST['placa'] ?? '';

if (strpos($placa, "-") !== false) {
    $placa = str_replace("-", "", $placa);
} elseif (strpos($placa, " ") !== false) {
    $placa = str_replace(" ", "", $placa);
} else {
    $placa = $placa;
}

$modelo = $_POST['modelo'] ?? '';
$anofabricacao = $_POST['anofabricacao'] ?? '';

$unidade = $_POST['unidade'] ?? '';
//$basegestao = $unidade;

$centrocusto = $_POST['centrocusto'] ?? '';
$tipo = $_POST['tipo'] ?? '';
$vistoriador = $_POST['vistoriador'] ?? '';

$datavistoria = $_POST['datavistoria'] ?? '';
$horavistoria = $_POST['horavistoria'] ?? '';
$estado = $_POST['estado'] ?? '';
$avaria = $_POST['avaria'] ?? '';
$hodometro = $_POST['hodometro'] ?? '';
$niveltanque = $_POST['niveltanque'] ?? '';
$observacao = $_POST['observacao'] ?? '';
$documentacao = $_POST['documentacao'] ?? '';
$matrvistoriador = $_POST['matrvistoriador'] ?? '';
$statusveic = $_POST['statusveic'] ?? '';
//echo"<script language='javascript' type='text/javascript'>alert('STATUS = $statusveic');</script>";
$teto = $_POST['teto'] ?? '';
$tetoesp = $_POST['tetoesp'] ?? '';
$tetoesq = $_POST['tetoesq'] ?? '';
$tetodir = $_POST['tetodir'] ?? '';
$frente = $_POST['frente'] ?? '';
$capo = $_POST['capo'] ?? '';
$parabrisa = $_POST['parabrisa'] ?? '';
$farolesq = $_POST['farolesq'] ?? '';
$faroldir = $_POST['faroldir'] ?? '';
$parachoque = $_POST['parachoque'] ?? '';
$grade = $_POST['grade'] ?? '';
$latesq = $_POST['latesq'] ?? '';
$paralamaesq = $_POST['paralamaesq'] ?? '';
$retrovesq = $_POST['retrovesq'] ?? '';
$cxaresq = $_POST['cxaresq'] ?? '';
$ptdiantesq = $_POST['ptdiantesq'] ?? '';
$pttrasesq = $_POST['pttrasesq'] ?? '';
$latdir = $_POST['latdir'] ?? '';
$paralamadir = $_POST['paralamadir'] ?? '';
$retrovdir = $_POST['retrovdir'] ?? '';
$cxardir = $_POST['cxardir'] ?? '';
$ptdiantdir = $_POST['ptdiantdir'] ?? '';
$pttrasdir = $_POST['pttrasdir'] ?? '';
$traseira = $_POST['traseira'] ?? '';
$lantesq = $_POST['lantesq'] ?? '';
$lantdir = $_POST['lantdir'] ?? '';
$tmpmala = $_POST['tmpmala'] ?? '';
$parachoquet = $_POST['parachoquet'] ?? '';
$itinterno = $_POST['itinterno'] ?? '';
$painel = $_POST['painel'] ?? '';
$som = $_POST['som'] ?? '';
$bancos = $_POST['bancos'] ?? '';
$ilumint = $_POST['ilumint'] ?? '';
$tmpbag = $_POST['tmpbag'] ?? '';
$retrovint = $_POST['retrovint'] ?? '';
$tapetes = $_POST['tapetes'] ?? '';
$pneus = $_POST['pneus'] ?? '';
$step = $_POST['step'] ?? '';
$marcapneus = $_POST['marcapneus'] ?? '';
$kitstep = $_POST['kitstep'] ?? '';
$calotas = $_POST['calotas'] ?? '';
$bateria = $_POST['bateria'] ?? '';
$safecar = $_POST['safecar'] ?? '';
$limpint = $_POST['limpint'] ?? '';
$limpext = $_POST['limpext'] ?? '';
$cnpj_multicondutor = $_POST['cnpj_multicondutor'] ?? '';
$descricao_multicondutor = $_POST['descricao_multicondutor'] ?? '';
$cotafixa_multicondutor = $_POST['cotafixa_multicondutor'] ?? '';
$datavistoriaf = $datavistoria . " " . $agora;
//$datavistoriaf = $datavistoria." ".$horavistoria;


if ($unidade == 'CAMPOS' || $unidade == 'LAGOS' || $unidade == 'MACAE' || $unidade == 'NITEROI' || $unidade == 'NITERÓI' || $unidade == 'NOVA FRIBURGO' || $unidade == 'OLARIA' || $unidade == 'PETROPOLIS' || $unidade == 'TERESOPOLIS' || $unidade == 'TRES RIOS' || $unidade == 'VASSOURAS') {
    $unidadef = 'RJ';
} elseif ($unidade == 'CASCAVEL' || $unidade == 'CURITIBA' || $unidade == 'PONTA GROSSA') {
    $unidadef = 'PR';
} elseif ($unidade == 'SAO MATEUS' || $unidade == 'SAO MATHEUS') {
    $unidadef = 'SP';
} elseif ($unidade == 'SERRA') {
    $unidadef = 'ES';
} elseif ($unidade == 'BELO HORIZONTE' || $unidade == 'GOVERNADOR VALADARES' || $unidade == 'JUIZ DE FORA' || $unidade == 'MINAS GERAIS' || $unidade == 'UBERLANDIA' || $unidade == 'VARGINHA') {
    $unidadef = 'MG';
}

if ($statusveic == '3' || $statusveic == '23' || $statusveic == '44') {
    $status = '0';
} else {
    $status = '1';
}



if ($validadecnh !== '') {
    $formatoCnh = strpos($validadecnh, '/') !== false ? '!d/m/Y' : '!Y-m-d';
    $dataCnh = DateTimeImmutable::createFromFormat($formatoCnh, $validadecnh);
    if (!$dataCnh || $dataCnh->format(substr($formatoCnh, 1)) !== $validadecnh) {
        http_response_code(400);
        exit('Validade da CNH invalida.');
    }
    $validadecnh = $dataCnh->format('Y-m-d');
}
$dataVistoria = DateTimeImmutable::createFromFormat('!Y-m-d', $datavistoria);
if ($placa === '' || !$dataVistoria || $dataVistoria->format('Y-m-d') !== $datavistoria) {
    http_response_code(400);
    exit('Informe a placa e uma data valida para a vistoria.');
}

try {
    $con->beginTransaction();
    $sql = 'INSERT INTO bdfrota.tbvistoria (nome, matricula, cpf, cnh, categoriacnh, validadecnh, placa, modelo, anofabricacao, unidade, centrocusto, tipo, vistoriador, matrvistoriador, datavistoria, estado, avaria, hodometro, niveltanque, observacao, documentacao, teto, tetoesp, tetoesq, tetodir, frente, capo, parabrisa, farolesq, faroldir, parachoque, grade, latesq, paralamaesq, retrovesq, cxaresq, ptdiantesq, latdir, paralamadir, assinadocond, statusveic, retrovdir, cxardir, ptdiantdir, pttrasdir, traseira, lantesq, lantdir, tmpmala, parachoquet, itinterno, painel, som, bancos, ilumint, tmpbag, retrovint, tapetes, pneus, step, marcapneus, kitstep, calotas, bateria, safecar, limpint, limpext, assinadovist, pttrasesq, statusreg) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
    app_query($con, $sql, [
        $nome, $matricula, $cpf, $cnh, $categoriacnh, $validadecnh,
        $placa, $modelo, $anofabricacao, $unidade, $centrocusto, $tipo,
        $vistoriador, $matrvistoriador, $datavistoriaf, $estado, $avaria, $hodometro,
        $niveltanque, $observacao, $documentacao, $teto, $tetoesp, $tetoesq,
        $tetodir, $frente, $capo, $parabrisa, $farolesq, $faroldir,
        $parachoque, $grade, $latesq, $paralamaesq, $retrovesq, $cxaresq,
        $ptdiantesq, $latdir, $paralamadir, '0', $statusveic, $retrovdir,
        $cxardir, $ptdiantdir, $pttrasdir, $traseira, $lantesq, $lantdir,
        $tmpmala, $parachoquet, $itinterno, $painel, $som, $bancos,
        $ilumint, $tmpbag, $retrovint, $tapetes, $pneus, $step,
        $marcapneus, $kitstep, $calotas, $bateria, $safecar, $limpint,
        $limpext, '0', $pttrasesq, 0
    ]);
    $id_inserido = app_insert_id($con);
    $sqlFotos = "INSERT INTO bdfrota.tbvistoriafotos (placa, datavistoriaf, idtbvistoria, frontal, traseira, direita, esquerda, bateria, selfie, cnh, extra1, extra2, extra3, extra4, extra5, painel) VALUES (?, ?, ?, '', '', '', '', '', '', '', '', '', '', '', '', '')";
    app_query($con, $sqlFotos, [$placa, $datavistoriaf, $id_inserido]);
    $con->commit();
} catch (Throwable $e) {
    if ($con->inTransaction()) $con->rollBack();
    error_log('Falha ao salvar checklist MC: ' . $e->getMessage());
    http_response_code(500);
    exit('Nao foi possivel salvar a vistoria MC. Confira a estrutura das tabelas de vistoria.');
}
header('Location: ../checklistp2.php?' . http_build_query([
    'placa' => $placa, 'datavistoria' => $datavistoria,
    'matricula' => $matricula, 'idinserido' => $id_inserido,
]));
exit;
/*$sql2 = "UPDATE bdfrota.tbveiculo SET hodometro = '$hodometro', statusvel='$statusveic', matcond='$matricula', ccusto='$centrocusto', datamovimentacao='$datavistoriaf' WHERE placa ='$placa' ";
$resultado2 = app_query($con, $sql2) or die(app_db_error($con));*/
//print "$sql <br> $sql2";

//maximo idtbcondutor do condutor ativo
/*$sqla="SELECT MAX(idtbcondutor) FROM bdfrota.tbcondutor WHERE matricula='$matricula' /*AND placaassoc='$placa' AND ativo=1; ";
$resultadoa= app_query($con, $sqla) or die(app_db_error($con));
$rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
	$idtbcondutor = $rowa[0];*/

if ($tipo == 2) {
    //recebimento/associação do veículo

    //atualizando tbveiculo
    $sql3 = "UPDATE bdfrota.tbveiculo SET  matcond='$matricula', statusvel='$statusveic', status='$status', datamovimentacao='$datavistoriaf', ccusto='$centrocusto', unidade='$unidadef', basegestao='$unidade' WHERE placa ='$placa' ";//datamovimentacao='$hoje',
    $resultado3 = app_query($con, $sql3) or die(app_db_error($con));

    //pegar maximo registro do condutor como ativo
    $sqla = "SELECT idtbcondutor, placaassoc FROM bdfrota.tbcondutor WHERE matricula='$matricula' AND ativo=1 ORDER BY idtbcondutor DESC";
    $resultadoa = app_query($con, $sqla) or die(app_db_error($con));
    $linhasa = app_num_rows($resultadoa);

    //pegar maximo registro da placa como ativo
    $sqlb = "SELECT idtbcondutor, placaassoc, matricula FROM bdfrota.tbcondutor WHERE placaassoc='$placa' AND ativo=1 ORDER BY idtbcondutor DESC";
    $resultadob = app_query($con, $sqlb) or die(app_db_error($con));
    $linhasb = app_num_rows($resultadob);

    if ($linhasa > 0) {// "se o registro ativo existe, conferir placa<br>";
        $rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
        $idtbcondutor = $rowa['idtbcondutor'];
        $placaassoc1 = $rowa['placaassoc'];


        //se a placa for diferente, tenho que desvincular e vincular na nova
        if ($placaassoc1 != $placa) {
            //desvincula a antiga
            $sql4 = "UPDATE bdfrota.tbcondutor SET datadissoc ='$datavistoriaf', ativo = 0, statuscond='' WHERE idtbcondutor='$idtbcondutor'; ";
            $resultado4 = app_query($con, $sql4) or die(app_db_error($con));

            $sql4 = "UPDATE bdfrota.tbveiculo SET datamovimentacao='$datavistoriaf', matcond = '', statusvel='2' WHERE placa='$placaassoc1'; ";
            $resultado4 = app_query($con, $sql4) or die(app_db_error($con));

            //print "$idtbcondutor;$placaassoc1; $placa<br> ";

            //vincula a nova
            $sql4 = "INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc, statuscond) VALUES ('$nome', '$matricula', 1, '$placa','$hoje', 'COM VEICULO VINCULADO'); ";
            $resultado4 = app_query($con, $sql4) or die(app_db_error($con));
        }

    } else {// "se não há registro ativo, basta incluir novo registro";

        $sql5 = "INSERT INTO bdfrota.tbcondutor (nome, matricula, ativo, placaassoc, dataassoc, statuscond) VALUES ('$nome', '$matricula', 1, '$placa','$hoje', 'COM VEICULO VINCULADO'); ";
        $resultado5 = app_query($con, $sql5) or die(app_db_error($con));

    }

    if ($linhasb > 0) {//print "se a placa já está ativa, conferir se é com o mesmo condutor<br>";
        $rowb = app_fetch_array($resultadob, PDO::FETCH_BOTH);
        $idtbcondutorpl = $rowb['idtbcondutor'];
        $mat_assoc1 = $rowb['matricula'];

        //se a placa for diferente, tenho que desvincular e vincular na nova
        if ($mat_assoc1 != $matricula) {
            //print "desvincula a antiga";
            $sql4 = "UPDATE bdfrota.tbcondutor SET datadissoc ='$datavistoriaf', ativo = 0, statuscond='' WHERE idtbcondutor='$idtbcondutorpl'; ";
            $resultado4 = app_query($con, $sql4) or die(app_db_error($con));

        }
        $sql6 = "INSERT INTO bdfrota.tbcotafixa(placa, valor) values ('$placa', '$cotafixa_multicondutor')";
        $resultado6 = app_query($con, $sql6) or die(app_db_error($con));
        $nomeMulticondutor = $cnpj_multicondutor . "-" . $descricao_multicondutor;
        $sql7 = "INSERT INTO bdcombustivel.tbcotafixa(nome, placa, valor ) values ('$nomeMulticondutor', '$placa', '$cotafixa_multicondutor')";
        $resultado5 = app_query($con, $sql7) or die(app_db_error($con));

    } else {//"placa nao esta ativa,";

    }


    //print "<BR> $sql3 <br> $sql4";
} elseif ($tipo == 1) {
    //recebimento/associação do veículo

    //atualizando tbveiculo
    $sql3 = "UPDATE bdfrota.tbveiculo SET  matcond='$matricula', statusvel='$statusveic', status='$status', datamovimentacao='$datavistoriaf', ccusto='$centrocusto', unidade='$unidadef', basegestao='$unidade' WHERE placa ='$placa' ";//datamovimentacao='$hoje',
    $resultado3 = app_query($con, $sql3) or die(app_db_error($con));
    $sql4 = "INSERT INTO bdfrota.tbcotafixa(placa, valor) values ('$placa', '$cotafixa_multicondutor')";
    $resultado4 = app_query($con, $sql4) or die(app_db_error($con));
    $nomeMulticondutor = $cnpj_multicondutor . "-" . $descricao_multicondutor;
    $sql5 = "INSERT INTO bdcombustivel.tbcotafixa(nome, placa, valor ) values ('$nomeMulticondutor', '$placa', '$cotafixa_multicondutor')";
    $resultado5 = app_query($con, $sql5) or die(app_db_error($con));


} elseif ($tipo == 3) {
    //devolução/desvinculação do veículo

    //pegar maximo registro do condutor como ativo
    $sqla = "SELECT idtbcondutor, placaassoc FROM bdfrota.tbcondutor WHERE matricula='$matricula' AND ativo=1 ORDER BY idtbcondutor DESC";
    $resultadoa = app_query($con, $sqla) or die(app_db_error($con));
    $linhasa = app_num_rows($resultadoa);

    if ($linhasa > 0) {// "se o registro ativo existe";
        $rowa = app_fetch_array($resultadoa, PDO::FETCH_BOTH);
        $idtbcondutor = $rowa['idtbcondutor'];
    }

    $sql3 = "UPDATE bdfrota.tbcondutor SET datadissoc ='$datavistoriaf', ativo = 0, statuscond='' WHERE idtbcondutor='$idtbcondutor'; ";
    $resultado3 = app_query($con, $sql3) or die(app_db_error($con));

    //ccusto='$centrocusto',

    $sql4 = "UPDATE bdfrota.tbveiculo SET datamovimentacao='$datavistoriaf', status='$status', statusvel='$statusveic', matcond='', unidade='$unidadef', basegestao='$unidade', hodometro = '$hodometro' WHERE placa ='$placa' ";
    $resultado4 = app_query($con, $sql4) or die(app_db_error($con));

    $sql5 = "DELETE FROM bdcombustivel.tbcotafixa WHERE placa = '$placa'";
    $resultado5 = app_query($con, $sql5) or die(app_db_error($con));

    $sql6 = "DELETE FROM bdfrota.tbcotafixa WHERE placa = '$placa'";
    $resultado6 = app_query($con, $sql6) or die(app_db_error($con));
}

	/*
	 * TIPOS DE VISTORIA/CHECKLIST MULTICONDUTOR - SIGNIFICADO DOS LOGS:
	 * 
	 * Tipo 1: MULTICONDUTOR
	 *   - Log gerado: "Realizou vistoria/checklistp1mc - MULTICONDUTOR"
	 *   - Ação: Cadastro de veículo para múltiplos condutores
	 *   - Sistema configura cota fixa e não vincula matrícula específica
	 * 
	 * Tipo 2: RECEBIMENTO/ASSOCIAÇÃO DO VEÍCULO
	 *   - Log gerado: "Realizou vistoria/checklistp1mc - PEGANDO/RECEBENDO"
	 *   - Ação: Funcionário está PEGANDO/RECEBENDO um veículo da empresa
	 *   - Sistema vincula a matrícula do condutor à placa do veículo
	 *   - Atualiza status do veículo para "EM USO"
	 *   - Configura base de gestão e unidade
	 * 
	 * Tipo 3: DEVOLUÇÃO/DESVINCULAÇÃO DO VEÍCULO  
	 *   - Log gerado: "Realizou vistoria/checklistp1mc - DEVOLVENDO"
	 *   - Ação: Funcionário está DEVOLVENDO um veículo para a empresa
	 *   - Sistema remove a vinculação da matrícula com a placa
	 *   - Remove registros de cota fixa
	 *   - Atualiza status do veículo conforme condições encontradas na vistoria
	 * 
	 * Importante: Este log é registrado no PASSO 1 (preenchimento do formulário)
	 * Um segundo log será gerado no PASSO 2 (finalização com fotos): "Realizou vistoria/checklist"
	 */

//enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
$tipo_original = $tipo; // Preserva o valor original antes de alterar para o log

if($tipo_original == '1'){
	$acao='Realizou vistoria/checklistp1mc - MULTICONDUTOR';
} elseif($tipo_original == '2'){
	$acao='Realizou vistoria/checklistp1mc - PEGANDO/RECEBENDO';
} elseif($tipo_original == '3'){
	$acao='Realizou vistoria/checklistp1mc - DEVOLVENDO';
} else {
	$acao='Realizou vistoria/checklistp1mc comum-'.$tipo_original;
}
$tipo = 'checklistp1mc';
$logresult = enviarlognovo($hoje, $acao, $matricula, $matrvistoriador, $tipo, $placa);

echo "
<script language='javascript' type='text/javascript'> window.location=\"../checklistp2.php?placa=$placa&datavistoria=$datavistoria&matricula=$matricula&idinserido=$id_inserido\"	</script>";

//app_db_close($con);*/

?>
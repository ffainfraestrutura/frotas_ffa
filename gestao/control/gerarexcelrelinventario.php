<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../func/log.php';
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');


require __DIR__ . "/../../conecta2.php";



$matricula = (string)($_SESSION['matricula'] ?? '');
if ($matricula === '') {
    header('Location: ../../index.php');
    exit;
}

$unidadef = ($_POST['unidade'] ?? '');
$tpossef = ($_POST['tp'] ?? '');
$statusa = ($_POST['statusa'] ?? '');
    // Definimos o nome do arquivo que será exportado
    $arquivo = "rel-inventario-veiculos.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "
    <table border='1' class='table table-bordered'>
        <tr>            
            <th>Placa</th>
            <th>Condutor</th>
            <th>Matricula</th>
            <th>CPF</th>
            <th>Status Veículo</th>
            <th>Centro de Custo</th>            
            <th>Status</th>

            <th>Marca</th>
            <th>Modelo</th>
            <th>Hodometro</th>
            <th>Propriedade</th>               
            
            <th>Oficina</th>
            
            <th>CNH</th>
            <th>Vencimento CNH</th>
            <th>Dias p/ Vencimento</th>
            
            <th>Cargo</th>
            <th>Data Entrega</th>
            <th>Data Devolução</th>
            <th>Tipo Frota</th>
            <th>Base Gestão</th>            
            <th>Unidade</th>
            
            <th>Ano Fabricação</th>
            <th>Ano Modelo</th>
            <th>GPS</th>
            <th>TAG</th>
            <th>Locadora</th>
            <th>Data Disp Locadora</th>
            <th>Data Dev Locadora</th>
            <th>Valor Aquisição</th>                
            
            <th>Data Últ. Vistoria</th>
            <th>Últ. Movimentação</th>
            <th>Data Últ. Movimentação</th>
            <th>Realizada Por</th>
            <th>Observação</th>
        </tr>";
    
 /*$sql = "SELECT a.placa, b.marca, c.modelo, a.hodometro AS hodometro, a.tipoposse,  a.oficina, e.nome as nomecol, f.numcnh, f.validade, DATEDIFF(f.validade, CURDATE()) AS dias_vencimento,
 a.matcond, e.cargo, a.dtentrega,  g.nome as nomeund, e.ccusto, a.anofabr, a.anomodelo, a.gpsemp, a.tagpedagio, h.fantasia, d.status, i.tipo AS tipovel
FROM bdfrota.tbveiculo a, bdfrota.tbmarcaveic b, bdfrota.tbmodeloveic c, bdfrota.tbastatusvel d, bdcorp.tbfuncionario e, bdfrota.tbcnh f, bdcorp.tbfilial g, bdfrota.tbfornecedor h, bdfrota.tbatipovel i
WHERE a.marca = b.idtbmarcaveic and a.modelo = c.idtbmodeloveic and a.matcond = e.matricula and a.matcond = f.matricula and e.codempresa = g.codempresa
 and e.codfilial = g.codfilial and a.idlocador = h.idtbfornecedor AND a.statusvel=d.idtbastatusvel AND a.tipovel = i.idtbatipovel";*/
//$sql="SELECT * FROM bdfrota.tbveiculo WHERE idtbveiculo<>'1241';";

if($tpossef<>'' && $unidadef<>'' && $statusa<>''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241' AND tipoposse='$tpossef' AND unidade='$unidadef' AND status='$statusa' ;";
}elseif($tpossef<>'' && $unidadef<>'' && $statusa==''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241' AND tipoposse='$tpossef' AND unidade='$unidadef' ;";
}elseif($tpossef<>'' && $unidadef=='' && $statusa==''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241' AND tipoposse='$tpossef';";
}elseif($tpossef=='' && $unidadef<>'' && $statusa<>''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241'  AND unidade='$unidadef' AND status='$statusa' ;";
}elseif($tpossef=='' && $unidadef<>'' && $statusa==''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241'  AND unidade='$unidadef'";
}elseif($tpossef<>'' && $unidadef=='' && $statusa<>''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241'  AND tipoposse='$tpossef' AND status='$statusa';";
}elseif($tpossef=='' && $unidadef=='' && $statusa<>''){
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241'  AND status='$statusa'";
}else{
    $sql="SELECT * FROM bdfrota.tbveiculo WHERE  idtbveiculo<>'1241';";
}

$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)){
        
$aplaca = ($row['placa'] ?? '');
$bmarca = ($row['marca'] ?? '');
$cmodelo = (($row['modelo'] ?? ''));
$ahodometro = ($row['hodometro'] ?? '');
$atipoposse = (($row['tipoposse'] ?? ''));
$status = (($row['status'] ?? ''));

$dstatus = (($row['statusvel'] ?? ''));
$aoficina = (($row['oficina'] ?? ''));
$enome = ('');
$fnumcnh = '';
$fvalidade = '';
$dias_vencimento = '';
$amatcond = ($row['matcond'] ?? '');
$ecargo = ('');
$adtentrega = ($row['dtentrega'] ?? '');
$adtdevolucao = ($row['dtdevolucao'] ?? '');

//$atipovel = ($row['tipovel'] ?? '');
$atipovel = (($row['tipovel'] ?? ''));
$gnome = (($row['unidade'] ?? ''));
$eccusto = (($row['ccusto'] ?? ''));
$aanofabr = ($row['anofabr'] ?? '');
$aanomodelo = ($row['anomodelo'] ?? '');
$agpsemp = ($row['gpsemp'] ?? '');
$atagpedagio = ($row['tagpedagio'] ?? '');
$hfantasia = (($row['idlocador'] ?? ''));

$adtdisponivelloc = ($row['dtdisponivelloc'] ?? '');
$adtdevolucaoloc = ($row['dtdevolucaoloc'] ?? '');
$avalaquisicao = ($row['valaquisicao'] ?? '');
$aobsveiculo = (($row['obsveiculo'] ?? ''));
$adatamovimentacao = ($row['datamovimentacao'] ?? '');

$basegestao = (($row['basegestao'] ?? ''));

$avalaquisicaof = str_replace(".", ",", $avalaquisicao);

if($atagpedagio == '1'){
$atagpedagio = 'SIM';
} elseif($atagpedagio == '0'){
$atagpedagio = 'NÃO';
}

$statusf = '';
 if($status == '0'){
    $statusf = 'INATIVO';
 }elseif($status == '1'){
    $statusf = 'ATIVO';
 }

 $sql1="SELECT status FROM bdfrota.tbastatusvel WHERE  idtbastatusvel ='$dstatus' ";
     $resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));
    $row1 = app_fetch_array($resultado1, PDO::FETCH_BOTH);
        $dstatus= (($row1['status'] ?? ''));

    //idtbmarcaveic, marca
    $sql2="SELECT marca FROM bdfrota.tbmarcaveic WHERE  idtbmarcaveic ='$bmarca' ";
     $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
        $bmarca=($row2['marca'] ?? '');

    //idtbmodeloveic, modelo, marca
    $sql3="SELECT modelo FROM bdfrota.tbmodeloveic WHERE  idtbmodeloveic ='$cmodelo' ";
    $resultado3 = app_query($conexao, $sql3) or die(app_db_error($conexao));
    $row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
        $cmodelo=($row3['modelo'] ?? '');

    //nomecol
    $sql4="SELECT nome, cargo, codfilial, codempresa, cpf FROM bdcorp.tbfuncionario WHERE  matricula ='$amatcond' ";
    $resultado4 = app_query($conexao, $sql4) or die(app_db_error($conexao));
    $row4 = app_fetch_array($resultado4, PDO::FETCH_BOTH);
        $enome=(($row4['nome'] ?? ''));
        $ecargo= (($row4['cargo'] ?? ''));
        $codfilial = ($row4['codfilial'] ?? '');
        $codempresa  = ($row4['codempresa'] ?? '');
        $cpf  = ($row4['cpf'] ?? '');


    // , uf, categoria, matricula, pontos, consulta, suspensa
    $sql5="SELECT numcnh,validade,DATEDIFF(validade, CURDATE()) AS dias_vencimento FROM bdfrota.tbcnh WHERE  matricula ='$amatcond' ";
    $resultado5 = app_query($conexao, $sql5) or die(app_db_error($conexao));
    $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
        $fnumcnh=($row5['numcnh'] ?? '');
        $fvalidade= ($row5['validade'] ?? '');
        $dias_vencimento= ($row5['dias_vencimento'] ?? '');


    //$atipovel idtbatipovel, tipo
    $sql6="SELECT tipo FROM bdfrota.tbatipovel WHERE  idtbatipovel ='$atipovel' ";
    $resultado6 = app_query($conexao, $sql6) or die(app_db_error($conexao));
    $row6 = app_fetch_array($resultado6, PDO::FETCH_BOTH);
        $atipovel=(($row6['tipo'] ?? ''));

    //$gnome bdcorp.tbfilial g
    /*$sql7="SELECT nome FROM bdcorp.tbfilial WHERE  codempresa ='$codempresa' AND codfilial = '$codfilial' ";
    $resultado7 = app_query($conexao, $sql7) or die(app_db_error($conexao));
    $row7 = app_fetch_array($resultado7, PDO::FETCH_BOTH);
        $gnome=($row7['nome'] ?? '');*/
     
    //$hfantasia idtbfornecedor fantasia,
    $sql8="SELECT fantasia FROM bdfrota.tbfornecedor WHERE  idtbfornecedor ='$hfantasia'";
    $resultado8 = app_query($conexao, $sql8) or die(app_db_error($conexao));
    $row8 = app_fetch_array($resultado8, PDO::FETCH_BOTH);
        $hfantasia=(($row8['fantasia'] ?? ''));

    $sql9="SELECT MAX(idtbvistoria) AS idtbvistoria FROM bdfrota.tbvistoria WHERE  placa ='$aplaca'";
    $resultado9 = app_query($conexao, $sql9) or die(app_db_error($conexao));
    $row9 = app_fetch_array($resultado9, PDO::FETCH_BOTH);
        $maxidtbvistoria= (($row9['idtbvistoria'] ?? ''));

    $sql10="SELECT datavistoria FROM bdfrota.tbvistoria WHERE  idtbvistoria ='$maxidtbvistoria'";
    $resultado10 = app_query($conexao, $sql10) or die(app_db_error($conexao));
    $row10 = app_fetch_array($resultado10, PDO::FETCH_BOTH);
        $datavistoria= (($row10['datavistoria'] ?? ''));

    //ult movimentação
    $sql7="SELECT MAX(idtblog) AS idtblog FROM bdfrota.tblog WHERE placa='$aplaca' AND (tipo='cadastro' OR tipo='edição') ";
    $resultado7 = app_query($conexao, $sql7) or die(app_db_error($conexao));
    $row7 = app_fetch_array($resultado7, PDO::FETCH_BOTH);
      $idtblog=($row7['idtblog'] ?? '');

    $sql8="SELECT acao, mat_autor, data_e_hora FROM bdfrota.tblog WHERE idtblog='$idtblog' ";
    $resultado8 = app_query($conexao, $sql8) or die(app_db_error($conexao));
    $row8 = app_fetch_array($resultado8, PDO::FETCH_BOTH);
      $acao=($row8['acao'] ?? '');
      $autor=($row8['mat_autor'] ?? '');
      $datamov=($row8['data_e_hora'] ?? '');

    //autor ult movimentacao
    if($autor=='003535' || $autor=='003427'){
        $autor='EQUIPE TI';
    }else{
        $sql9="SELECT nome FROM bdcorp.tbfuncionario WHERE matricula='$autor'; ";
        $resultado9 = app_query($conexao, $sql9) or die(app_db_error($conexao));
        $row9 = app_fetch_array($resultado9, PDO::FETCH_BOTH);
          $autor=($row9['nome'] ?? '');
    }

$html .="
    <tr>
        <td>$aplaca</td>
        <td>$enome</td>
        <td>'$amatcond</td>
        <td>'$cpf</td>
        <td>$dstatus</td>
        <td>$eccusto</td>
        <td>$statusf</td>

        <td>$bmarca</td>
        <td>$cmodelo</td>
        <td>'$ahodometro</td>
        <td>$atipoposse</td> 
        <td>$aoficina</td>
        
        <td>'$fnumcnh</td>
        <td>$fvalidade</td>
        <td>'$dias_vencimento</td>
        
        <td>$ecargo</td>

        <td>$adtentrega</td>
        <td>$adtdevolucao</td>

        <td>$atipovel</td>
        <td>$basegestao</td>
        <td>$gnome</td>        

        <td>$aanofabr</td>
        <td>$aanomodelo</td>
        <td>$agpsemp</td>
        <td>$atagpedagio</td>
        <td>$hfantasia</td>

        <td>$adtdisponivelloc</td>
        <td>$adtdevolucaoloc</td>
        <td>R$ $avalaquisicaof</td>
        
        <td>$datavistoria</td>

        <td>$acao</td>
        <td>$datamov</td>
        <td>$autor</td>
        
        <td>$aobsveiculo</td>
    </tr>";

}
              
$html .= "</table>";

    
// Registra a exportação antes de enviar os cabeçalhos e o conteúdo do arquivo.
$acao = 'extraiu relatorio';
enviarlog($hoje, $acao, null, '', $matricula, '', '');

    // Configurações header para forçar o download
    header ("Expires: Mon, 07 Jul 2016 05:00:00 GMT");
    header ("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
    header ("Cache-Control: no-cache, must-revalidate");
    header ("Pragma: no-cache");
    header ("Content-type: application/vnd.ms-excel; charset=utf-8");
    header ("Content-Disposition: attachment; filename=\"{$arquivo}\"" );
    header ("Content-Description: PHP Generated Data" );
echo '<html><head><meta charset="utf-8"></head><body>', $html, '</body></html>';
exit;
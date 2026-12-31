<?php
require_once __DIR__ . '/../config/session.php';
include("../conecta.php");
$usuariof = $_SESSION['usuario'];
$data = $_POST["data"];
header("Content-type: text/html; charset=utf-8");
?>
<!--**
  * gera excel
 *-->
 <!DOCTYPE html>
<html lang="pt-br">
  <head>
    <meta charset="utf-8">
    <title>Detalhes Km Proj - KM Os</title>
  <head>
  <body>
    <?php

    // Definimos o nome do arquivo que será exportado
    $arquivo = "Detalhes-kms.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "<table border='1' class='table table-bordered'>
                <tr>
                  <th>Nome</th>
                  <th>Supervisor</th>
                  <th>Orc. Semanal</th>
                  <th>KM Proj.</th>
                  <th>Cota Extra</th>
                  <th>Valor Total</th>
                  
                  <th>KM Proj. Total</th>
                  <th>KM OS</th>
                  <th>Diferença</th>
                  <th>KM GPS</th>
            </tr>";

                            
if (date('t') >= 21) {

    $mesini = date('m');
    $anoini = date('y');
    if (date('m') == 12) {
        $mesfim = 1;
        $anofim = date('y', strtotime('next year'));
    } else {
        $mesfim = date('m', strtotime('next month'));
        $anofim = date('y');
    }

} else {

    $mesfim = date('m');
    $anofim = date('y');
    if (date('m') == 1) {
        $mesini = 12;
        $anoini = date('y', strtotime('last year'));
    } else {
        $mesini = date('m', strtotime('last month'));
        $anoini = date('y');
    }

}

$diah = date('t');
$ontem = $diah - 1;

$dataini = "$anoini-$mesini-21";
$datafim = "$anofim-$mesfim-$ontem";

//$datam1 = date("Y-m-d", strtotime("-1 day"));
$datam1 = date("Y-m-d");
//$useg = date("Y-m-d", strtotime($datam1 . "last monday"));
$useg = date("Y-m-d");

if (app_strftime('%A') == "segunda") {

    $sql = "SELECT matricula, kmproj, kmosatual, orcsemanal, totalextra, kmproj-kmosatual as diferenca, valoraplicado, kmorcsem FROM bdfrota.tbsaldo where data >= '$useg' and data <= '$datam1' group by matricula order by diferenca desc";
    $resultado = app_query($sql) or die (app_db_error());

while ($row = app_fetch_array($resultado)) {
        
        $mattec = $row[0];
        $kmproj = $row[1];
        $kmos = $row[2];
        $diff = $kmproj - $kmos;
        $orcsem = $row[3];
        $totcot = $row[4];
        $valortotal = $row[6];
        $kmorcsem = $row[7];


        $sql2 = "SELECT ds_placa FROM bdfrota.tbcarrosxcolaborador where id_colaborador = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $placa = $row2[0];
        $db5 = "bdfrota";
        $conexao5=app_db_for_name($db5);

        $sql5 = "SELECT ROUND((max(kmtotal) - min(kmtotal)),2) as kmsem FROM bdfrota.tbgps where placa = '$placa' and datagps >= '$datam1' and datagps <= '$datam1' group by placa";
        $resultado5 = app_query($conexao5, $sql5) or die(app_db_error($conexao5));
        $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
        $kmgps = $row5[0];

        $sql2 = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nometec = $row2[0];

        $sql2 = "SELECT idtbsupervisor FROM bdcorp.tbusuario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $idsup = $row2[0];

        $sql2 = "SELECT b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = '$idsup'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = $row2[0];
        if ($nomesup <> '') {
                  $html .="<tr><td>$nometec</td>
              <td>$nomesup</td>
              <td style='white-space:  nowrap;'>R$ $orcsem</td>
                            <td style='white-space:  nowrap;'>$kmproj</td>
              <td style='white-space:  nowrap;'>R$ $totcot</td>
              <td style='white-space:  nowrap;'>R$ $valortotal</td>

              <td style='white-space:  nowrap;'>$kmproj</td>
              <td style='white-space:  nowrap;'>$kmos</td>
              <td style='white-space:  nowrap;'>$diff</td>
              <td style='white-space:  nowrap;'>$kmgps</td>
              </tr> ";
          }
                }
} else {

    $domingo = date('Y-m-d', strtotime('last sunday'));
    $hoje = date('Y-m-d');

    $datetime1 = new DateTime($domingo);
    $datetime2 = new DateTime($hoje);
    $interval = $datetime1->diff($datetime2);
    $differenceInDays = $interval->format('%a');

    $useg = date('Y-m-d', strtotime('last sunday'));
    $datam1 = date("Y-m-d", strtotime("-1 day"));

    $sql = "SELECT matricula, kmproj, kmosatual, orcsemanal, totalextra, kmproj-kmosatual as diferenca, valoraplicado, kmorcsem FROM bdfrota.tbsaldo where data >= '$useg' and data <= '$datam1' group by matricula order by diferenca desc";
    $resultado = app_query($sql) or die (app_db_error());

    while ($row = app_fetch_array($resultado)) {
        
        $mattec = $row[0];
        $kmproj = $row[1];
        $kmos = $row[2];
        $diff = $kmproj - $kmos;
        $orcsem = $row[3];
        $totcot = $row[4];
        $valortotal = $row[6];
        $kmorcsem = $row[7];


        $sql2 = "SELECT ds_placa FROM bdfrota.tbcarrosxcolaborador where id_colaborador = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $placa = $row2[0];
        $db5 = "bdfrota";
        $conexao5=app_db_for_name($db5);

        $sql5 = "SELECT ROUND((max(kmtotal) - min(kmtotal)),2) as kmsem FROM bdfrota.tbgps where placa = '$placa' and datagps >= '$useg' and datagps <= '$datam1' group by placa";
        $resultado5 = app_query($conexao5, $sql5) or die(app_db_error($conexao5));
        $row5 = app_fetch_array($resultado5, PDO::FETCH_BOTH);
        $kmgps = $row5[0];

        $sql2 = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nometec = $row2[0];

        $sql2 = "SELECT idtbsupervisor FROM bdcorp.tbusuario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $idsup = $row2[0];

        $sql2 = "SELECT b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = '$idsup'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = $row2[0];
        $html .="<tr><td>$nometec</td>
              <td>$nomesup</td>
              <td style='white-space:  nowrap;'>R$ $orcsem</td>
              <td style='white-space:  nowrap;'>$kmorcsem</td>
              <td style='white-space:  nowrap;'>R$ $totcot</td>
              <td style='white-space:  nowrap;'>R$ $valortotal</td>
              
              <td style='white-space:  nowrap;'>$kmproj</td>
              <td style='white-space:  nowrap;'>$kmos</td>
              <td style='white-space:  nowrap;'>$diff</td>
              <td style='white-space:  nowrap;'>$kmgps</td>
              </tr> ";
    }

}

    $html .= "</table>";

    
    // Configurações header para forçar o download
    header ("Expires: Mon, 07 Jul 2016 05:00:00 GMT");
    header ("Last-Modified: " . gmdate("D,d M YH:i:s") . " GMT");
    header ("Cache-Control: no-cache, must-revalidate");
    header ("Pragma: no-cache");
    header ("Content-type: application/x-msexcel");
    header ("Content-Disposition: attachment; filename=\"{$arquivo}\"" );
    header ("Content-Description: PHP Generated Data" );
    // Envia o conteúdo do arquivo
    echo $html;
    ?>
  </body>
</html>
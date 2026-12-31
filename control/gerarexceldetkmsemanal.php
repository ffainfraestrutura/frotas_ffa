<?php
require_once __DIR__ . '/../config/session.php';
include("../conecta.php");
$idsup = $_POST["idtbsup"];
header("Content-type: text/html; charset=utf-8");
?>
<!--**
  * gera excel
 *-->
 <!DOCTYPE html>
<html lang="pt-br">
  <head>
    <meta charset="utf-8">
    <title>Detalhes Km Semanal</title>
  <head>
  <body>
    <?php

    // Definimos o nome do arquivo que será exportado
    $arquivo = "Detalhes-km-semanal.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "<table border='1' class='table table-bordered'>
                <tr>
                  <th>Nome</th>
                <th>Supervisor</th>
                  <th>Centro de Custo</th>
                <th colspan='3' >Média</th>";
  if ($idsup == 'td' or $idcoord == 'td') {
$sql = "SELECT distinct(data) FROM bdfrota.tbkmsemanal order by data desc LIMIT 8";
    $resultado = app_query($sql) or die (app_db_error());
$nsem = 4;
while ($row = app_fetch_array($resultado)) {
$dataa = $row[0];
$datas = explode(" ", $dataa);
$datasb = explode("-", $datas[0]);
$html .= "<th colspan='3' >Semana $datasb[2]/$datasb[1]</th>";

$nsem = $nsem - 1;
}
$html .= "</tr>
<tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th>KM Proj.</th>
                            <th>KM Rod.</th>
                            <th>KM Cota Ex.</th>";

$nsema = 4;

while ($nsema > $nsem) { 

    $html .= "<th>KM Proj.</th>
                            <th>KM OS</th>
                            <th>KM Cota Ex.</th>";  
    $nsema = $nsema - 1;
}

  } else {
    $sql = "SELECT distinct(data) FROM bdfrota.tbkmsemanal order by data desc LIMIT 8";
    $resultado = app_query($sql) or die (app_db_error());
$nsem = 4;
while ($row = app_fetch_array($resultado)) {
$dataa = $row[0];
$datas = explode(" ", $dataa);
$datasb = explode("-", $datas[0]);
$html .= "<th colspan='3' >Semana $datasb[2]/$datasb[1]</th>";

$nsem = $nsem - 1;
}
$html .= "</tr>
<tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th>KM Proj.</th>
                            <th>KM Rod.</th>
                            <th>KM Cota Ex.</th>";

$nsema = 4;

while ($nsema > $nsem) { 

    $html .= "<th>KM Proj.</th>
                            <th>KM OS</th>
                            <th>KM Cota Ex.</th>";  
    $nsema = $nsema - 1;
}
  }         
    
$html .= "</tr>";


if ($idsup == 'td' or $idcoord == 'td') {

  $sql = "SELECT matricula, ROUND(AVG(kmproj),2), ROUND(AVG(kmrod),2), ROUND(AVG(kmcota),2), ROUND(AVG(kmgps),2) FROM bdfrota.tbkmsemanal group by matricula; ";
  
    $resultado = app_query($sql) or die (app_db_error());


while ($row = app_fetch_array($resultado)) {
        
       $mattec = $row[0];
        $medkmproj = $row[1];
        $medkmos = $row[2];
        $medkmce = $row[3];
        $medkmgps = $row[4];

        $sql2 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nometec = $row2[0];
        $ccusto = ($row2[1]);

        $sql2 = "SELECT idtbsupervisor FROM bdcorp.tbusuario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $idtbsupa = $row2[0];

        $sql2 = "SELECT b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = '$idtbsupa'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = $row2[0];
        

            $html .= "<tr><td>$nometec</td>
              <td>$nomesup</td>
              <td>$ccusto</td>
              <td style='white-space:  nowrap;'>$medkmproj</td>
              <td style='white-space:  nowrap;'>$medkmos</td>
              <td style='white-space:  nowrap;'>$medkmce</td>";

         $sql2 = "SELECT data FROM bdfrota.tbkmsemanal group by data order by data desc";
    $resultado2 = app_query($sql2) or die (app_db_error());


while ($row2 = app_fetch_array($resultado2)) {

    $sqla = "SELECT kmproj, kmrod, data, kmcota FROM bdfrota.tbkmsemanal where matricula = '$mattec' and data = '".$row2['data']."' and data >= '2023-04-24' LIMIT 8";
    $resultadoa = app_query($sqla) or die (app_db_error());
    $rowa = app_fetch_array($resultadoa);
        $html .= "<td style='white-space:  nowrap;'>$rowa[0]</td>
              <td style='white-space:  nowrap;'>$rowa[1]</td>
              <td style='white-space:  nowrap;'>$rowa[3]</td>";


}
 print"</tr>";            
                
    }


} else {
                          
$sql = "SELECT matricula, ROUND(AVG(kmproj),2), ROUND(AVG(kmrod),2), ROUND(AVG(kmcota),2), ROUND(AVG(kmgps),2) FROM bdfrota.tbkmsemanal where matricula in (SELECT matricula FROM bdcorp.tbusuario where idtbsupervisor = '$idsup') group by matricula";
    $resultado = app_query($sql) or die (app_db_error());


while ($row = app_fetch_array($resultado)) {
        
       $mattec = $row[0];
        $medkmproj = $row[1];
        $medkmos = $row[2];
        $medkmce = $row[3];
        $medkmgps = $row[4];

        $sql2 = "SELECT nome FROM bdcorp.tbusuario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nometec = $row2[0];

        $sql2 = "SELECT b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = '$idsup'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = $row2[0];
        

            $html .= "<tr><td>$nometec</td>
              <td>$nomesup</td>
              <td>$ccusto</td>
              <td style='white-space:  nowrap;'>$medkmproj</td>
              <td style='white-space:  nowrap;'>$medkmos</td>
              <td style='white-space:  nowrap;'>$medkmce</td>";

            $sql2 = "SELECT data FROM bdfrota.tbkmsemanal group by data order by data desc";
    $resultado2 = app_query($sql2) or die (app_db_error());


while ($row2 = app_fetch_array($resultado2)) {

    $sqla = "SELECT kmproj, kmrod, data, kmcota FROM bdfrota.tbkmsemanal where matricula = '$mattec' and data = '".$row2['data']."'";
    $resultadoa = app_query($sqla) or die (app_db_error());
    $rowa = app_fetch_array($resultadoa);
        $html .= "<td style='white-space:  nowrap;'>$rowa[0]</td>
              <td style='white-space:  nowrap;'>$rowa[1]</td>
              <td style='white-space:  nowrap;'>$rowa[3]</td>";


}
 print"</tr>";            
                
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
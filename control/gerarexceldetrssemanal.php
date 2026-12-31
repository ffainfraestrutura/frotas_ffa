<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';
include("../conecta.php");
$idsup = $_POST["idtbsup"];
$idcoord = $_POST["coordenador"];
$hoje = new DateTime();

// Se hoje for segunda-feira, use a data de hoje
if ($hoje->format('N') == 1) {
    $dataUltimaSegunda = $hoje->format('Y-m-d');
} else {
    // Caso contrário, subtrair o número de dias desde a última segunda-feira
    $diasParaSubtrair = $hoje->format('N') - 1;
    $dataUltimaSegunda = $hoje->sub(new DateInterval('P' . $diasParaSubtrair . 'D'))->format('Y-m-d');
}

header("Content-type: text/html; charset=utf-8");
?>
<!--**
  * gera excel
 *-->
 <!DOCTYPE html>
<html lang="pt-br">
  <head>
    <meta charset="utf-8">
    <title>Detalhes Gasto Semanal</title>
  <head>
  <body>
    <?php

    // Definimos o nome do arquivo que será exportado
    $arquivo = "Detalhes-gasto-semanal.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "<table border='1' class='table table-bordered'>
                <tr>
                  <th>Nome</th>
                <th>Supervisor</th>
                <th>Centro de Custo</th>
                <th colspan='3' >Semana Atual</th>";
  if ($idsup == 'td' or $idcoord == 'td') {
$sql = "SELECT distinct(data) FROM bdfrota.tbrssemanal order by data desc LIMIT 8";
    $resultado = app_query($sql) or die (app_db_error());
$nsem = 4;
while ($row = app_fetch_array($resultado)) {
$dataa = $row[0];
$datas = explode(" ", $dataa);
$datasb = explode("-", $datas[0]);
$html .= "<th colspan='5' >Semana $datasb[2]/$datasb[1]</th>";

$nsem = $nsem - 1;
}
$html .= "</tr>
<tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th>Orçamento Semanal</th>
                            <th>KM Projetado</th>
                            <th>Valor Descontado</th>";

$nsema = 4;

while ($nsema > $nsem) { 

    $html .= "                            <th>R$ Proj.</th>
                            <th>R$ Rod.</th>
                            <th>R$ Cota Ex.</th>
                            <th>R$ Total</th>
                            <th>R$ Diferença</th>";  
    $nsema = $nsema - 1;
}

  } else {
    $sql = "SELECT distinct(data) FROM bdfrota.tbrssemanal order by data desc LIMIT 8";
    $resultado = app_query($sql) or die (app_db_error());
$nsem = 4;
while ($row = app_fetch_array($resultado)) {
$dataa = $row[0];
$datas = explode(" ", $dataa);
$datasb = explode("-", $datas[0]);
$html .= "<th colspan='5' >Semana $datasb[2]/$datasb[1]</th>";

$nsem = $nsem - 1;
}
$html .= "</tr>
<tr>
                            <th></th>
                            <th></th>
                            <th></th>
                            <th>Orçamento Semanal</th>
                            <th>KM Projetado</th>
                            <th>Valor Descontado</th>";

$nsema = 4;

while ($nsema > $nsem) { 

    $html .= "                            <th>R$ Proj.</th>
                            <th>R$ Rod.</th>
                            <th>R$ Cota Ex.</th>
                            <th>R$ Total</th>
                            <th>R$ Diferença</th>";  
    $nsema = $nsema - 1;
}
  }         
    
$html .= "</tr>";


if ($idsup == 'td' or $idcoord == 'td') {

   $sql = "SELECT matricula, ROUND(orcsemanal,2), ROUND(kmorcsem,2), slddscnt FROM bdfrota.tbsaldo where data = '$dataUltimaSegunda'";
  
    $resultado = app_query($sql) or die (app_db_error());


while ($row = app_fetch_array($resultado)) {
        
        $mattec = $row[0];
        $orcsem = $row[1];
        $kmproj = $row[2];
        $valdesc = $row[3];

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
              <td style='white-space:  nowrap;'>$orcsem</td>
              <td style='white-space:  nowrap;'>$kmproj</td>
              <td>R$ $valdesc</td>";

         $sql2 = "SELECT data FROM bdfrota.tbrssemanal group by data order by data desc";
    $resultado2 = app_query($sql2) or die (app_db_error());


while ($row2 = app_fetch_array($resultado2)) {
$datasem = $row2['data'];

    $sqla = "SELECT rsproj, rsrod, data, rscota, ROUND(rsproj + rscota, 2) as tot, ROUND(rsproj + rscota - rsrod ,2) as diff FROM bdfrota.tbrssemanal where matricula = '$mattec' and data = '".$datasem."' and data >= '2023-04-24' LIMIT 8";
    $resultadoa = app_query($sqla) or die (app_db_error());
    $rowa = app_fetch_array($resultadoa);


    if ($rowa[5] < 0) {
           $resultdiff = 0;
        } else {
            $resultdiff = $rowa[5];
        }

        $html .= "<td style='white-space:  nowrap;'>$rowa[0]</td>
              <td style='white-space:  nowrap;'>$rowa[1]</td>
              <td style='white-space:  nowrap;'>$rowa[3]</td>
              <td style='white-space:  nowrap;'>$rowa[4]</td>
              <td style='white-space:  nowrap;'>$resultdiff</td>";


}
 print"</tr>";            
                
    }


} else {
                          
$sql = "SELECT matricula, ROUND(orcsemanal,2), ROUND(kmorcsem,2) FROM bdfrota.tbsaldo where data = '$dataUltimaSegunda' and matricula in (SELECT matricula FROM bdcorp.tbusuario where idtbsupervisor = '$idsup') order by data desc limit 1";
    $resultado = app_query($sql) or die (app_db_error());


while ($row = app_fetch_array($resultado)) {
        
       $mattec = $row[0];
        $orcsem = $row[1];
        $kmproj = $row[2];

        if ($medrsdiff < 0) {
           $medrsdiff = 0;
        }

        $sql2 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario where matricula = '$mattec'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nometec = $row2[0];
        $ccusto = ($row2[1]);

        $sql2 = "SELECT b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b where a.matricula = b.matricula and a.idtbsupervisor = '$idsup'";
        $resultado2 = app_query($sql2) or die (app_db_error());
        $row2 = app_fetch_array($resultado2);
        $nomesup = $row2[0];
        

            $html .= "<tr><td>$nometec</td>
              <td>$nomesup</td>
              <td>$ccusto</td>
              <td style='white-space:  nowrap;'>$orcsem</td>
              <td style='white-space:  nowrap;'>$kmproj</td>";

           $sql2 = "SELECT data FROM bdfrota.tbrssemanal group by data order by data desc";
    $resultado2 = app_query($sql2) or die (app_db_error());


while ($row2 = app_fetch_array($resultado2)) {
    $datasem = $row2['data'];

    $sqla = "SELECT rsproj, rsrod, data, rscota, ROUND(rsproj + rscota, 2) as tot, ROUND(rsproj + rscota - rsrod ,2) as diff FROM bdfrota.tbrssemanal where matricula = '$mattec' and data = '".$datasem."'";
    $resultadoa = app_query($sqla) or die (app_db_error());
    $rowa = app_fetch_array($resultadoa);

if ($rowa[5] < 0) {
           $resultdiff = 0;
        } else {
            $resultdiff = $rowa[5];
        }

        $html .= "<td style='white-space:  nowrap;'>$rowa[0]</td>
              <td style='white-space:  nowrap;'>$rowa[1]</td>
              <td style='white-space:  nowrap;'>$rowa[3]</td>
              <td style='white-space:  nowrap;'>$rowa[4]</td>
              <td style='white-space:  nowrap;'>$resultdiff</td>";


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
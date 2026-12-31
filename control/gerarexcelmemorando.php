<?php
require_once __DIR__ . '/../config/session.php';
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
include("../conecta.php");


$matsup = $_POST["matsupf"];
$tiporelat = $_POST["tiporelat"];
$mattec = $_POST["mattecf"];

if (app_strftime('%A') == "domingo" ){
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d');
} elseif (app_strftime('%A') == "segunda") {
    $segunda = date('Y-m-d');
    $domingo = date('Y-m-d', strtotime('next sunday'));
} else {
    $segunda = date('Y-m-d', strtotime('last monday'));
    $domingo = date('Y-m-d', strtotime('next sunday'));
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
    <title>Relatório Memorando</title>
  <head>
  <body>
    <?php

    // Definimos o nome do arquivo que será exportado
    $arquivo = "Relatorio-memorando.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "<table border='1' class='table table-bordered'>
                <tr>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Centro de Custo</th>
                            <th>Data Aceite</th>
                            <th>Assinado</th>
            </tr>";

 $sql = "SELECT matricula FROM bdcorp.tbusuario where perfil in ('0', '1', '2')";
   
  
    $resultado = app_query($sql) or die (app_db_error());


while ($row = app_fetch_array($resultado)) {
        
       $mattec = $row[0];

       $sql2 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario where matricula = '$mattec'";
       $resultado2 = app_query($sql2) or die (app_db_error());
       $row2 = app_fetch_array($resultado2);
        $nometec = ($row2[0]);
        $ccusto = ($row2[1]);

       $sql2 = "SELECT dataaceite, doc, idtbmemorando FROM bdfrota.tbmemorando where matricula = '$mattec'";
       $resultado2 = app_query($sql2) or die (app_db_error());
       if (app_num_rows($resultado2)<=0)
      {
        $assinado = 'Não';
        $dataaceite = '';
        $doc = '';
      } else {
       $row2 = app_fetch_array($resultado2);
       $assinado = 'Sim';
        $dataaceite = $row2[0];
        $doc = $row2[1];
        $idmemorando = $row2[2];

        }

        $html .="<tr><td>$mattec</td>
              <td>$nometec</td>
              <td>$ccusto</td>
              <td>$dataaceite</td>
              <td>$assinado</td>
               </tr>";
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
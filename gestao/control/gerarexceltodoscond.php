<?php
require_once __DIR__ . '/../../config/bootstrap.php';



require __DIR__ . "/../../conecta03.php";



$unidadef = ($_POST['unidadef'] ?? 'TODOS');

    // Definimos o nome do arquivo que será exportado
    $arquivo = "rel-todos-condutores-$unidadef.xls";


    // Criamos uma tabela HTML com o formato da planilha
    $html = "
    <table border='1' class='table table-bordered'>
        <tr>
          <th>Matrícula </th>
          <th>Nome </th>
          <th>Situação do Funcionário </th>
          <th>Centro de Custo </th>                
          <th>Status como condutor </th>
          <th>Placa</th>
          <th>Data de associação</th>
          <th>Data dissociação</th>             
        </tr>";

    if($unidadef ==='TODOS'){
      //$sql="SELECT DISTINCT(matricula) FROM bdfrota.tbcondutor WHERE placaassoc<>'ABC1234' AND matricula<>'003535' /*AND matricula IN (SELECT matricula FROM bdcorp.tbfuncionario WHERE status<>'Demitido')*/;";
     
      $sql="SELECT DISTINCT(matricula) FROM bdfrota.tbcondutor WHERE placaassoc<>'ABC1234' AND matricula<>'003535' AND placaassoc<>'ABC1245' /*AND matricula IN (SELECT matricula FROM bdcorp.tbfuncionario WHERE status<>'Demitido')*/;";

    }else{
      //$sql="SELECT DISTINCT(matricula) FROM bdfrota.tbcondutor WHERE matricula<>'003535' AND placaassoc<>'ABC1234' AND placaassoc IN (SELECT placa FROM bdfrota.tbveiculo WHERE unidade='$unidadef') /*AND matricula IN (SELECT matricula FROM bdcorp.tbfuncionario WHERE status<>'Demitido')*/; ";

      $sql="SELECT DISTINCT(matricula) FROM bdfrota.tbcondutor WHERE matricula<>'003535' AND placaassoc<>'ABC1234' AND placaassoc<>'ABC1245'  AND placaassoc IN (SELECT placa FROM bdfrota.tbveiculo WHERE unidade='$unidadef')  /*AND matricula IN (SELECT matricula FROM bdcorp.tbfuncionario WHERE status<>'Demitido')*/; ";
    }

    $resultado = app_query($con, $sql) or die(app_db_error($con));

    while ($row = app_fetch_array($resultado, PDO::FETCH_BOTH)){
      $matcond = $row['matricula'];

      $sql2="SELECT MAX(idtbcondutor) AS id FROM bdfrota.tbcondutor WHERE matricula='$matcond' /*AND ativo=1*/; ";
      $resultado2 = app_query($con, $sql2) or die(app_db_error($con));
      $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
        $id = ($row2['id'] ?? '');
                
      //pegando os dados do ultimo id ativo
      $sql3 = "SELECT * FROM bdfrota.tbcondutor WHERE  idtbcondutor = '$id' ";
      $resultado3 = app_query($con, $sql3) or die(app_db_error($con));
      $row3 = app_fetch_array($resultado3, PDO::FETCH_BOTH);
        $idtbcondutor = ($row3['idtbcondutor'] ?? '');
        //$nomecond = (($row3['nome'] ?? ''));
        $datadissoc = ($row3['datadissoc'] ?? '');
        $dataassoc = ($row3['dataassoc'] ?? '');

        $placaassoc = ($row3['placaassoc'] ?? '');
        $ativo = ($row3['ativo'] ?? '');

      $sql4 = "SELECT nome, status, ccusto FROM bdcorp.tbfuncionario WHERE  matricula = '$matcond' ";
      $resultado4 = app_query($con, $sql4) or die(app_db_error($con));
      $row4 = app_fetch_array($resultado4, PDO::FETCH_BOTH);
        /*$nomecond = (($row4['nome'] ?? ''));
        $statusfunc = (($row4['status'] ?? ''));
        $ccusto= (($row4['ccusto'] ?? ''));*/
        $nomecond = ($row4['nome'] ?? '');
        $statusfunc = ($row4['status'] ?? '');
        $ccusto= ($row4['ccusto'] ?? '');

      $ativo1 = '';
      //tratando ativo
      if($ativo == 1){
        $ativo1='Ativo';
      } elseif($ativo==0){
        $ativo1= 'Não ativo';
      }

      if($matcond !='' && $nomecond !=''){
        $html .="
          <tr>
            <td> '$matcond </td>
            <td> $nomecond </td>
            <td> $statusfunc </td>
            <td> $ccusto </td>
            <td> $ativo1 </td>
            <td> $placaassoc </td>
            <td> $dataassoc </td>
            <td> $datadissoc </td>
          </tr>";
      }

    }

              
    $html .= "</table>";

    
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
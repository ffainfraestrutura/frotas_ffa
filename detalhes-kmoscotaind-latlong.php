<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$hoje = date('Y-m-d H:i:s');
$hoje = date('Y-m-d H:i:s', strtotime('-1 day', strtotime($hoje)));
//$hoje = '2023-11-12';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
/*if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} elseif ($perfil == '0'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}*/
include"conecta.php";
include_once"./func/log.php";

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

// Aceita mattec tanto de GET (link direto) quanto de POST (formulário de filtro)
$mattec = isset($_GET["mattec"]) ? $_GET["mattec"] : (isset($_POST["mattec"]) ? $_POST["mattec"] : "");
$coordenador = isset($_GET["coordenador"]) ? $_GET["coordenador"] : (isset($_POST["coordenador"]) ? $_POST["coordenador"] : "");
$supervisor = isset($_GET["supervisor"]) ? $_GET["supervisor"] : (isset($_POST["supervisor"]) ? $_POST["supervisor"] : "");
$dataac = $hoje;


// Data de referência (pode ser qualquer data)
$data_referencia = new DateTime($dataac); // Substitua essa data pela sua data de referência

// Verifique se hoje é uma segunda-feira (1 é segunda-feira no PHP)
if ($data_referencia->format('N') == 1) {
    // Hoje é uma segunda-feira
    $usegunda = $data_referencia->format('Y-m-d');
} else {
    // Hoje não é uma segunda-feira
    $data_referencia->modify('last monday');
    $usegunda = $data_referencia->format('Y-m-d');
}


$nomesDiasDaSemana = array(
    1 => 'Segunda-feira',
    2 => 'Terça-feira',
    3 => 'Quarta-feira',
    4 => 'Quinta-feira',
    5 => 'Sexta-feira',
    6 => 'Sábado',
    7 => 'Domingo'
);

header("Content-type: text/html; charset=utf-8");
?>

<!DOCTYPE html>
<html lang="pt-br">
    <head>
        <meta charset="utf-8" />
        <meta http-equiv="X-UA-Compatible" content="IE=edge" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="FFA" />
        <meta name="author" content="FFA" />
        <link rel="icon" type="image/png" href="src/images/favicon.png"/>
        <title> Detalhes de KM | Frotas </title>
        <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
        <link href="src/css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
    </head>
<script type="text/javascript">
  function popmodalagt(dataDia, mattec){

    $('#mattec')[0].value = mattec;
    $('#datadia')[0].value = dataDia;

}

</script>
  <style>
    /* Estilo para ocultar o elemento inicialmente */
    .numeric-input {
      display: none;
    }
  </style>
    <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
        <!--nav-->
        <?php include"menu.php";
        include"popupgercol.php"; ?>

<div id="layoutSidenav_content">

    <main>
    <div class="container-fluid px-4">
        <h1 class="h1 mt-2"> Relatório Deslocamento OS</h1>


<div id="collapseExample4" >
<div class="alert alert-info alert-dismissible fade show" role="alert">
  <strong>Instruções:</strong> Selecione o coordenador (A), depois o supervisor (B) e finalmente o técnico (C). Clique em "Filtrar" para visualizar os dados.
  <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<form action="./detalhes-kmoscotaind-latlong.php" method="get">


 <h5><b>Selecione o Técnico:</b></h5>
 <div class="row align-items-center">
        <!-- div select coordenador -->
        <div class="col-sm-4 text-center">
            <select class="form-select mb-3" name="coordenador" id="selectcoordenador">
                <option value=" "> Selecione o coordenador </option>

            <?php
            $i=0;

            $sql = "SELECT DISTINCT (a.idtbcoordenador), b.nome FROM bdcorp.tbcoord a, bdcorp.tbfuncionario b where a.matricula = b.matricula AND b.status = 'ativo' ORDER BY b.nome;";
            $resultado = app_query($sql) or die(app_db_error());
            while($row = app_fetch_array($resultado)){
                $idcoord = $row[0];
                $nomecoord = $row[1];

                $addmatriz = array($idcoord => $i );
                foreach($addmatriz as $key => $value)
                {
                    $idselect[$key] = $value;
                }
                $i++;
                $selected = ($idcoord == $coordenador) ? 'selected' : '';
                print"<option id='$idselect[$idcoord]' value='$idcoord' $selected>$nomecoord</option>";
            }

            ?>

            </select>
        </div>

        <!-- div select supervisor -->
        <div class="col-sm-4 text-center">
            <select class="form-select mb-3" name="supervisor" id="selectsupervisor">
                <option value=" "> Selecione o supervisor </option>

            <?php
            $i=0;
            $idselect;

            $sql2 ="SELECT DISTINCT (a.matricula), c.idtbcoordenador, b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b, bdcorp.tbcoord c where a.matricula = b.matricula and a.idtbcoordenador = c.idtbcoordenador AND b.status = 'ativo' ORDER BY b.nome;";
             
            $resultado2 = app_query($sql2) or die(app_db_error());
            while($row2 = app_fetch_array($resultado2)){
                $matsup = $row2[0];
                $idcoord = $row2[1];
                $nomesup = $row2[2];

                $addmatriz = array($matsup => $i );
                foreach($addmatriz as $key => $value)
                {
                    $idselect[$key] = $value;
                }
                $i++;
                $selected = ($matsup == $supervisor) ? 'selected' : '';
                print"<option id='$idselect[$idcoord]-$idselect[$matsup]' value='$matsup' $selected>$nomesup </option>";
            }

            ?>

            </select>
        </div>

        <!-- div select tecnico -->
        <div class="col-sm-4 text-center">
            <select class="form-select mb-3" name="mattec" id="selecttecnico">
                <option value=" "> Selecione o técnico </option>

            <?php
            $i=0;

            $sql3 ="SELECT DISTINCT (a.matricula), b.nome, c.matricula, d.idtbcoordenador FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b, bdcorp.tbsupervisor c, bdcorp.tbcoord d where a.matricula = b.matricula AND a.idtbsupervisor = c.idtbsupervisor AND c.idtbcoordenador = d.idtbcoordenador AND a.perfil = 0 AND b.status = 'ativo' ORDER BY b.nome;";
             
            $resultado3 = app_query($sql3) or die(app_db_error());
            while($row3 = app_fetch_array($resultado3)){
                $mattecf = $row3[0];
                $nometec = $row3[1];
                $matsup = $row3[2];
                $idcoord = $row3[3];

                $selected = ($mattecf == $mattec) ? 'selected' : '';
                print"<option id='$idselect[$idcoord]-$idselect[$matsup]-$i' value='$mattecf' $selected>$nometec </option>";
            }
            $i++;

            ?>

            </select>
        </div>
    </div>

      <input type="submit" class="btn btn-success"  value="Filtrar">




</form>
</div>




    <?php   
if ($mattec <> '') {

    // Buscar nome do técnico selecionado
    $sqlTecnico = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$mattec'";
    $resultTecnico = app_query($sqlTecnico) or die(app_db_error());
    $rowTecnico = app_fetch_array($resultTecnico);
    $nomeTecnico = $rowTecnico[0];

    // Buscar nome do coordenador e supervisor selecionados
    $nomeCoordenador = '';
    $nomeSupervisor = '';
    
    if ($coordenador <> '') {
        $sqlCoord = "SELECT b.nome FROM bdcorp.tbcoord a, bdcorp.tbfuncionario b where a.matricula = b.matricula AND a.idtbcoordenador = '$coordenador'";
        $resultCoord = app_query($sqlCoord) or die(app_db_error());
        $rowCoord = app_fetch_array($resultCoord);
        $nomeCoordenador = $rowCoord[0];
    }
    
    if ($supervisor <> '') {
        $sqlSup = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$supervisor'";
        $resultSup = app_query($sqlSup) or die(app_db_error());
        $rowSup = app_fetch_array($resultSup);
        $nomeSupervisor = $rowSup[0];
    }

    // Data inicial (segunda-feira)
    $dataInicial = new DateTime($usegunda); // Substitua com a data da segunda-feira desejada
    $dataInicial->modify('next sunday');
    $pdomingo = $dataInicial->format('Y-m-d');
    // Data final (domingo)
    $dataFinal = new DateTime($pdomingo); // Substitua com a data do domingo desejado
    $dataInicial = new DateTime($usegunda);
    
    // Exibir período da semana
    $dataInicialFormatada = date('d/m/Y', strtotime($usegunda));
    $dataFinalFormatada = date('d/m/Y', strtotime($pdomingo));
    
    print "<div class='alert alert-primary' role='alert'>
        <strong>Período:</strong> $dataInicialFormatada até $dataFinalFormatada<br>
        <strong>Técnico:</strong> $nomeTecnico";
    
    if ($nomeCoordenador <> '') {
        print "<br><strong>Coordenador:</strong> $nomeCoordenador";
    }
    if ($nomeSupervisor <> '') {
        print "<br><strong>Supervisor:</strong> $nomeSupervisor";
    }
    
    print "</div>";

while ($dataInicial <= $dataFinal) {
        $dataDia = $dataInicial->format('Y-m-d');
        $timestamp = strtotime($dataDia);
        $diaSemanaNumero = date('N', $timestamp);
        $nomeDiaSemana = $nomesDiasDaSemana[$diaSemanaNumero];
        print"<div class='card mt-4 mb-4'>
            <div class='card-header'>
                 $dataDia - $nomeDiaSemana <button type='button' class='btn btn-primary btn-sm float-end' data-bs-toggle='modal' data-bs-target='#cadastromodalgestcol' onclick=\"popmodalagt('$dataDia', '$mattec')\">Alterar Kms  <i class='fa fa-pen'></i></button>
            </div>
             <div class='card-body'>
                <!--tabela para entrada de dados-->
                <table class='table table-bordered'>
                    <thead>
                        <tr>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Endereço</th>
                            <th>Dia</th>
                            <th>Hora</th>
                            <th>OS</th>
                            <th>latitude</th>
                            <th>longitude</th>
                            <th>Origem</th>
                            <th>KM</th>
                        </tr>
                    </thead>
                    <tbody>";
                          
        $sql = "SELECT nome, ccusto FROM bdcorp.tbfuncionario where matricula = '$mattec'";
      $resultado = app_query($sql) or die (app_db_error());
      $row = app_fetch_array($resultado);
      $nome = $row[0];
      $ccusto = $row[1];

      // Verifica qual tabela usar baseado no ccusto
      // Primeiro tenta verificar se existe registro em tbosrotalatlong
      $sqlCheck = "SELECT COUNT(*) as qtd FROM bdfrota.tbosrotalatlong WHERE matricula = '$mattec' AND data = '$dataDia'";
      $resultCheck = app_query($sqlCheck) or die(app_db_error());
      $rowCheck = app_fetch_array($resultCheck);
      $qtdLatLong = $rowCheck[0];
      
      // Se encontrar em tbosrotalatlong, usa essa. Senão usa tbosrota
      if ($qtdLatLong > 0) {
            $tabela = "bdfrota.tbosrotalatlong";
            $id = 'idtbosrotalatlong';
      } else {
            // Verifica no ccusto como fallback
            if (strpos($ccusto, 'CLARO') !== false) {
                $tabela = "bdfrota.tbosrotalatlong";
                $id = 'idtbosrotalatlong';
            } else {
                $tabela = "bdfrota.tbosrota";
                $id = 'idtbosrota';
            }
      }



        $sql = "SELECT endereco, bairro, cidade, data, eta, numero_de_ordem, ROUND(kmrota,1), motivo, foratoa, latitude, longitude, $id FROM $tabela where matricula = '$mattec' and data = '$dataDia' order by eta";
      $resultado = app_query($sql) or die (app_db_error());
      
              
      while ($row = app_fetch_array($resultado)){

        $data = $row[3];
        $datac = explode(" ", $data);
        $datat = $datac[0];

        $endereco = $row[0];
        $bairro = $row[1];
        $cidade = $row[2];
        $eta = $row[4];
        $os = $row[5];
        if ($os == '') {
            $os = $row[7];
        }
        $kmrota = $row[6];
        if ($kmrota == '') {
            $kmrota = 0;
        }

        $foratoa = $row[8];
        if ($foratoa == 1) {
            $origem = 'MANUAL';
        } elseif ($os == 'CASA') {
            $origem = 'ANIEL';
        } else {
            $origem = 'TOA';
        }
        $latitude = $row[9];
        $longitude = $row[10];
        $idtbos = $row[11];

        $endcomp = "$endereco $bairro $cidade";

if (mb_detect_encoding($endcomp, 'UTF-8', true)) {
    $endcomp = "$endereco $bairro $cidade";
} else {
    $endcomp = ("$endereco $bairro $cidade");
}
        


        $kmsrodados = $row2[0];

        print "<tr>
                <td>$mattec</td>
                <td>$nome</td>
                <td>$endcomp</td>
                 <td class='text-nowrap'>$datat</td>
                <td>$eta</td>
                <td class='text-nowrap'>$os</td>
                <td><form action='./control/alterarlatlong.php' method='post'><input type='text' class='form-control' name='latitude' value='$latitude'></td>
                <td class='d-flex'> <input type='text' class='form-control' name='longitude' value='$longitude'>
                <input type='hidden' name='mattec' value='$mattec'>
                <input type='hidden' name='idtbos' value='$idtbos'>
                <input type='hidden' name='id' value='$id'>
                <input type='hidden' name='tabela' value='$tabela'>
                 <input type='submit' class='btn btn-success ms-2' value='>'></form></td>
                <td>$origem</td>
                <td>$kmrota</td>
               </tr>";

        


      }
      
            

            $sql = "SELECT ROUND(kmsrodados,1) FROM bdfrota.tbkmrodadosdia where matricula = '$mattec' and dia = '$dataDia'";
        
            $resultado = app_query($sql) or die (app_db_error()); 
            $row = app_fetch_array($resultado);

            $kmsrodados = $row[0];

            if ($kmsrodados > 0) {
                print "<tr>
                <td>$mattec</td>
                <td>$nome</td>
                <td>-</td>
                 <td class='text-nowrap'>$datat</td>
                <td>-</td>
                <td>ALMOÇO</td>
                <td>-</td>
                <td>-</td>
                <td>ALMOÇO</td>
                <td>5.0</td>
               </tr>";
            }
            

                

            $sql = "SELECT kmsedit, posneg, matop, motivo FROM bdfrota.tbkmdiarioedit where matricula = '$mattec' and dataedit = '$dataDia'";
        
            $resultado = app_query($sql) or die (app_db_error()); 
            if (app_num_rows($resultado)>=1)
      {
            $row = app_fetch_array($resultado);

            $kmsedit = $row[0];
            $posneg = $row[1];
            if ($posneg == 1) {
                $sinal = '-';
                $kmsrodados = $kmsrodados - $kmsedit;
            } else {
                $kmsrodados = $kmsrodados + $kmsedit;
                $sinal = '+';
            }
            $matup = $row[2];
            $motivo = $row[3];
                print "<tr>
                <td colspan = '1'><b>Mat. Operador</b></td>
                <td colspan = '8'><b>Motivo</b></td>
                <td colspan = '1'><b>KMs</b></td>
               </tr>";
            
                print "<tr>
                <td colspan = '1'>$matup</td>
                <td colspan = '8'>$motivo</td>
                <td colspan = '1'>$sinal $kmsedit</td>
               </tr>";

            }

            print"<tr>
            <td colspan = '8'></td>
                <td colspan = '1'><b>Total</b></td>
                <td colspan = '1'><b>$kmsrodados</b></td>
            </tr>"; 

                   print"</tbody>
                </table>
            
            </div>
        </div>";
        $dataInicial->add(new DateInterval('P1D'));
    }}
        ?>


    </div>

</main>

<footer class="py-4 bg-light mt-auto" style="bottom: 0; start: 0; width: 100%;">
    <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
            <!--<div>
                <a href="#">Privacy Policy</a>
                                &middot;
                <a href="#">Terms &amp; Conditions</a>
            </div>!-->
        </div>
    </div>
</footer>

</div>
</body>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="src/js/scripts.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
<script src="assets/demo/chart-area-demo.js"></script>
<script src="assets/demo/chart-bar-demo.js"></script>
<script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
<script src="src/js/datatables-simple-demo.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>
  <script>
    // Seleciona os radios
    const radioAdicionar = document.getElementById("decisaoscol");
    const radioDiminuir = document.getElementById("decisaoncol");

    // Seleciona a div do campo de entrada numérica
    const numericInputDiv = document.querySelector(".numeric-input");

    // Adiciona um ouvinte de evento para os radios
    radioAdicionar.addEventListener("change", function() {
      // Mostra a div quando o radio "Adicionar" é selecionado
      numericInputDiv.style.display = "block";
    });

    radioDiminuir.addEventListener("change", function() {
      // Mostra a div quando o radio "Diminuir" é selecionado
      numericInputDiv.style.display = "block";
    });
  </script>
<!--script para criar data table-->
<script>
    //função iniciar data table 
    $(document).ready( function () {
        $('#datatablesSimple').DataTable();
    });
</script>
<script>
        
       $("#selectcoordenador").change(function() {

          var selectcoordenador = document.getElementById('selectcoordenador');
          var idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
          var selectsupervisor = document.getElementById('selectsupervisor');
          var selecttecnico = document.getElementById('selecttecnico');
          
          for (var i = 0; i < selectsupervisor.length; i++) {
            var idsupervisor = selectsupervisor.options[i].id;
            if (!idsupervisor.startsWith(idcoordenador)) {
              $(selectsupervisor.options[i]).attr('disabled', 'disabled').hide();
            } else {
              $(selectsupervisor.options[i]).removeAttr('disabled').show();
            }
          }
          
          for (var i = 0; i < selecttecnico.length; i++) {
            var idtecnico = selecttecnico.options[i].id;
            if (!idtecnico.startsWith(idcoordenador)) {
              $(selecttecnico.options[i]).attr('disabled', 'disabled').hide();
            } else {
              $(selecttecnico.options[i]).removeAttr('disabled').show();
            }
          }
        });

         $("#selectsupervisor").change(function() {
          var selectcoordenador = document.getElementById('selectcoordenador');
          var idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
          var selectsupervisor = document.getElementById('selectsupervisor');
          var idsupervisor = selectsupervisor[selectsupervisor.selectedIndex].id;
          var selecttecnico = document.getElementById('selecttecnico');
          for (var i = 0; i < selecttecnico.length; i++) {
            var idtecnico = selecttecnico.options[i].id;
            if (!idtecnico.startsWith(idsupervisor)) {
              $(selecttecnico.options[i]).attr('disabled', 'disabled').hide();
            } else {
              $(selecttecnico.options[i]).removeAttr('disabled').show();
            }
          }
          const id = idsupervisor.split('-');
          const [coordenador, supervisor] = id;
          for (var i = 0; i < selectcoordenador.length; i++) {
            if (selectcoordenador[i].id == coordenador) {
              selectcoordenador[i].selected = true;
            }else{
              selectcoordenador[i].selected = false;
            }
          }
        });

        $("#selecttecnico").change(function() {
          var selectcoordenador = document.getElementById('selectcoordenador');
          var idcoordenador = selectcoordenador[selectcoordenador.selectedIndex].id;
          var selectsupervisor = document.getElementById('selectsupervisor');
          var idsupervisor = selectsupervisor[selectsupervisor.selectedIndex].id;
          var selecttecnico = document.getElementById('selecttecnico');
          var idtecnico = selecttecnico[selecttecnico.selectedIndex].id;
          const id = idtecnico.split('-');
          const [coordenador, supervisor, tecnico] = id;
          for (var i = 0; i < selectcoordenador.length; i++) {
            if (selectcoordenador[i].id == coordenador) {
              selectcoordenador[i].selected = true;
            }else{
              selectcoordenador[i].selected = false;
            }
          }
          for (var i = 0; i < selectsupervisor.length; i++) {
            if (selectsupervisor[i].id == coordenador+'-'+supervisor) {
              selectsupervisor[i].selected = true;
            }else{
              selectsupervisor[i].selected = false;
            }
          }
        });
        </script>
</html>
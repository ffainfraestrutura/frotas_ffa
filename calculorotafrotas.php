<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
$filial = $_SESSION['filial'];
if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} elseif ($perfil <> '1' and $perfil <> '2' and $perfil <> '3' and $perfil <> '4' and $perfil <> '5'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
$_SESSION['filial'] = $filial;
$origem = $_POST['origem'];
$destino = $_POST['destino'];
$volta = $_POST['volta'];
$tipoveiculof = $_POST['tipoveiculo'];
$mattec = $_POST['tecnico'];

include"conecta.php";
include_once"./func/log.php";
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
        <title>Portal FFA</title>
        <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
        <!--link style bootstrap 5 -->
        <link href="src/css/styles.css" rel="stylesheet" />

        <!--link Material Symbols - simbolos do input-->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />

        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

        <!-- vendor jquery js -->
        <script type='text/javascript' src='src/vendor/jquery/jquery-3.2.1.min.js'></script>
        <script type='text/javascript' src='src/vendor/jquery/jquery.min.js'></script>

        <!--data tables - css e js-->
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css">
        <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

        
    </head>

    <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

        <!--nav-->
        <?php include"menu.php"; ?>

<div id="layoutSidenav_content">

<main class="m-auto mt-5" style="width: 100%;">

<div class="container-fluid px-4" style="width: 100%;">

    <h1 class="h1 pb-2"> Cálculo Rota</h1>
    <p class="text-danger"><b>Padrão de escrita: Rua Tanagra, 42 - Rio de Janeiro, RJ</b></p>

    <form action='./calculorotafrotas.php' method='post'> <!--editar arq action-->

        <div class="row align-items-center">
        <!-- div select coordenador -->
        <div class="col-4 text-center">
            <select class="form-select mb-3" name="coordenador" id="selectcoordenador">
                <option value=" "> Selecione o coordenador </option>

            <?php
            $i=0;

            $sql = "SELECT DISTINCT (a.idtbcoordenador), b.nome FROM bdcorp.tbcoord a, bdcorp.tbfuncionario b where a.matricula = b.matricula;";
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
                print"<option id='$idselect[$idcoord]' value='$idcoord'>$nomecoord</option>";
            }

            ?>

            </select>
        </div>

        <!-- div select supervisor -->
        <div class="col-4 text-center">
            <select class="form-select mb-3" name="supervisor" id="selectsupervisor">
                <option value=" "> Selecione o supervisor </option>

            <?php
            $i=0;
            $idselect;

            $sql2 ="SELECT DISTINCT (a.matricula), c.idtbcoordenador, b.nome FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b, bdcorp.tbcoord c where a.matricula = b.matricula and a.idtbcoordenador = c.idtbcoordenador;";
             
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
                print"<option id='$idselect[$idcoord]-$idselect[$matsup]' value='$matsup'>$nomesup </option>";
            }

            ?>

            </select>
        </div>

        <!-- div select tecnico -->
        <div class="col-4 text-center">
            <select class="form-select mb-3" name="tecnico" id="selecttecnico">
                <option value=" "> Selecione o técnico </option>

            <?php
            $i=0;

            $sql3 ="SELECT DISTINCT (a.matricula), b.nome, c.matricula, d.idtbcoordenador FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b, bdcorp.tbsupervisor c, bdcorp.tbcoord d where a.matricula = b.matricula AND a.idtbsupervisor = c.idtbsupervisor AND c.idtbcoordenador = d.idtbcoordenador AND a.perfil = 0;";
             
            $resultado3 = app_query($sql3) or die(app_db_error());
            while($row3 = app_fetch_array($resultado3)){
                $mattecf = $row3[0];
                $nometec = $row3[1];
                $matsup = $row3[2];
                $idcoord = $row3[3];

                print"<option id='$idselect[$idcoord]-$idselect[$matsup]-$i' value='$mattecf'>$nometec </option>";
            }
            $i++;

            ?>

            </select>
        </div>
    </div>


    <hr />

	<br />


        <!-- div inputs -->
        
        <!-- Depois procurar com que a pessoa escreva o endereço pelo cep -->
            <!--input origem-->
            <div class="ms-0 mt-2 d-flex input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="origem">Origem: </label>
                <input class="ms-1 form-control" style= "width: 80%;" type="text" name="origem" id="origem" required> 
            </div>
            
            <!--input destino-->
            <div class="ms-0 mt-2 d-flex input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="destino">Destino: </label>
                <input class="ms-1 form-control" style= "width: 80%;" type="text" name="destino" id="destino" required> 
            </div>

            <!--input volta-->
            <div class="ms-0 mt-2 d-flex input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="volta">Destino: </label>
                <input class="ms-1 form-control" style= "width: 80%;" type="text" name="volta" id="volta"> 
            </div>

          

            <!--div botão confirmar-->
            <div class='ms-0 mt-2'>
                <button class='btn btn-success mb-1' type='subimt'> Confirmar </button>
            </div>

        
    </form>


<br />

 <hr />

	<br />



<?php
if ($origem <> '') {

$sql = "SELECT nome FROM bdcorp.tbfuncionario where matricula = '$mattec'";
$resultado = app_query($sql) or die (app_db_error());
$row = app_fetch_array($resultado);
$nometec = $row[0];

echo "<b>Nome Técnico = $nometec </b> <br> Origem = $origem <br> Destino 1 = $destino <br> Destino 2 = $volta <br><br> ";

$accessToken = "pk.eyJ1IjoiZnJhbmNhY2ZhYmlvIiwiYSI6ImNsbGNuNHdzcTAyZGYzc28wOTBweTYxaDQifQ.rNTUHVPlUEITsHMYOZvxMA"; 

// URL da API de geocodificação do Mapbox
$apiUrllxl = "https://api.mapbox.com/geocoding/v5/mapbox.places/" . urlencode($origem) . ".json?access_token=" . $accessToken;

//echo "$apiUrllxl <br> <hr> <br>";

// Fazer a requisição à API de geocodificação
$response = file_get_contents($apiUrllxl);

$geocodeData = json_decode($response, true);

// Verificar se a resposta é válida e se há resultados
if (!empty($geocodeData['features']) && isset($geocodeData['features'][0]['geometry']['coordinates'])) {
    $latorigem = $geocodeData['features'][0]['geometry']['coordinates'][1];
    $longorigem = $geocodeData['features'][0]['geometry']['coordinates'][0];

    $apiUrllxl = "https://api.mapbox.com/geocoding/v5/mapbox.places/" . urlencode($destino) . ".json?access_token=" . $accessToken;

	//echo "$apiUrllxl <br> <hr> <br>";

	// Fazer a requisição à API de geocodificação
	$response = file_get_contents($apiUrllxl);

	$geocodeData = json_decode($response, true);

	// Verificar se a resposta é válida e se há resultados
	if (!empty($geocodeData['features']) && isset($geocodeData['features'][0]['geometry']['coordinates'])) {
	    $latdestino = $geocodeData['features'][0]['geometry']['coordinates'][1];
	    $longdestino = $geocodeData['features'][0]['geometry']['coordinates'][0];

	    $apiUrllxl = "https://api.mapbox.com/geocoding/v5/mapbox.places/" . urlencode($volta) . ".json?access_token=" . $accessToken;

		//echo "$apiUrllxl <br> <hr> <br>";

		// Fazer a requisição à API de geocodificação
		$response = file_get_contents($apiUrllxl);

		$geocodeData = json_decode($response, true);

		// Verificar se a resposta é válida e se há resultados
		if (!empty($geocodeData['features']) && isset($geocodeData['features'][0]['geometry']['coordinates'])) {
		    $latvolta = $geocodeData['features'][0]['geometry']['coordinates'][1];
		    $longvolta = $geocodeData['features'][0]['geometry']['coordinates'][0];

		}


	}

}

$origemr = "$longorigem,$latorigem";
//echo "$origemr <br>";
$destinor = "$longdestino,$latdestino";
//echo "$destinor <br>";
$voltar = "$longvolta,$latvolta";
//echo "$voltar <br>";

$apiUrl = "https://router.project-osrm.org/route/v1/driving/";

$requestUrl = $apiUrl . $origemr . ";" . $destinor . "?steps=true&alternatives=false";
//echo "$requestUrl <br>";
$response = file_get_contents($requestUrl);

$routeData = json_decode($response, true);

// Verificar se a rota foi encontrada
if ($routeData['code'] === 'Ok') {
    // Obter a distância da rota (em metros)
    $distance1 = $routeData['routes'][0]['distance'];
    // Converter para quilômetros
    $km1=round($distance1/1000, 2);

}

if ($volta <> '') {
	$requestUrl = $apiUrl . $destinor . ";" . $voltar . "?steps=true&alternatives=false";
//echo "$requestUrl <br>";
$response = file_get_contents($requestUrl);

$routeData = json_decode($response, true);

// Verificar se a rota foi encontrada
if ($routeData['code'] === 'Ok') {
    // Obter a distância da rota (em metros)
    $distance2 = $routeData['routes'][0]['distance'];
    // Converter para quilômetros
    $km2=round($distance2/1000, 2);

}
} else {
	$km2 = 0;
}



$km = $km1 + $km2;

$sql = "SELECT valorlitro FROM bdfrota.tbabastecimento where matricula = '$mattec' and valorlitro > 5 order by data desc limit 1";

$resultado = app_query($sql) or die (app_db_error());
$row = app_fetch_array($resultado);
$numLinhas = app_num_rows($resultado);
if ($numLinhas <= 0) {
	$valorlitro = 5.60;
} else {
	$valorlitro = $row2[0];
}
$consumo_litro = 11;

$litros = round($km / $consumo_litro, 2);

$valor = round($litros * $valorlitro, 2);


    print"<!--div tabela - entrar dados do sistema-->
    <div id='containertab' style='
    margin-bottom: 100px;'>
        <table class='table table-striped table-bordered'>
            <thead>
                <tr>
                    <th style='white-space: nowrap;'>Km</th>
                    <th style='white-space: nowrap;'>Litro</th>
                    <th style='white-space: nowrap;'>Valor R$</th>
                    <th style='white-space: nowrap;'>Enviar</th>
                </tr>
            </thead>

            <tbody>
                <tr>
                    <td style='white-space: nowrap;'>$km</td>
                    <td style='white-space: nowrap;'>$litros</td>
                    <td style='white-space: nowrap;'>R$ $valor</td>
                    <td style='white-space: nowrap;'>
                            <form action='./control/cotarotafrotas.php' method='post'>
                                        <button class='btn btn-outline-success btn-sm'>
                                        <span class='material-symbols-outlined'>done</span>
                                    </button> 
                            <input type='hidden' name='matriculatec' value='$mattec'>
                            <input type='hidden' name='valor' value='$valor'>
                            <input type='hidden' name='kms' value='$km'>
                            <input class='tipocota' type='hidden' name='tipocota' value ='rota'>
                            </form>
                    </td>
                </tr>

            </tbody>
        </table>
    </div>";
}
    
?>



</div>
</main>

        
<footer class="py-4 bg-light mt-auto" style="position: fixed; bottom: 0; start: 0; width: 100%;">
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
            
<script>
    //função iniciar data table 
    $(document).ready( function () {
        $('#datatablesSimple').DataTable();
    });
</script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="src/js/scripts.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
<script src="assets/demo/chart-area-demo.js"></script>
<script src="assets/demo/chart-bar-demo.js"></script>
<script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
<script src="src/js/datatables-simple-demo.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>   
        
<script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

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

</body>

</html>
<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} 
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$matriculatec = $_POST['matriculatec'];
$idtbsaldo = $_POST['idtbsaldo'];
$valor = $_POST["valor"];
$tipocota = $_POST["tipocota"];
$saldocartao = $_POST["saldocartao"];
$foraescala = $_POST["foraescala"];
$forahorario = $_POST["forahorario"];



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
        <link href="src/css/styles.css" rel="stylesheet" />
        <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.3.1/jquery.min.js"></script>
        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

    </head>

    <body class="sb-nav-fixed vsc-initialized">
    	<!--nav-->
    	<?php include"menu.php"; ?>

<div id="layoutSidenav_content">
    <main>

        <div class="container-fluid px-4">

    	
    		<h1 class="h1 pt-1"> Cota Indevida </h1>

    		<p class="fs-5 fw-bold">KM Projetado é maior que KM OS</p>

<?php
$useg = date('Y-m-d', strtotime('last monday'));
$hoje = date('Y-m-d');
$sql = "SELECT * FROM bdfrota.tbrelatoriogpsfalta where matricula = '$matriculaf' and data >= '$useg' and data <= '$hoje'";
$resultado = app_query($sql) or die (app_db_error());
if (app_num_rows($resultado)<=0){

print"
<form action='./gpsxfolga-sup.php' method='post' target = '_blank'>
                                        
                            <input type='hidden' name='matriculatec' value='$matriculatec'>
                            <input type='hidden' name='diaf' value='$hoje'>
                            <input type='hidden' name='diai' value='$useg'>
                            <input type='hidden' name='detcota' value='sim'>
                            
                            
Existe deslocamento fora da escala para esse funcionário <input type='submit' class='btn btn-sm btn-success' value='DETALHES'> </form>
";

}
?>




    		<form action="./control/emergencial.php" method="post" enctype='multipart/form-data'>
                <!--div solicitação-->






                <!--div justificativa-->
    			<div class="mb-3">
    				<label class="form-label mb-0 fs-5" for="ijust">Justificativa:</label>
    				<textarea step="0.01" rows="10" class="form-control" name="justificativa" placeholder="Escreva a justificativa" required="true"></textarea>
    			</div>
<?php
print"                                                  <input type='hidden' name='saldocartao' value='$saldocartao'>
                            <input type='hidden' name='matriculatec' value='$matriculatec'>
                            <input type='hidden' name='idtbsaldo' value='$idtbsaldo'>
                            <input type='hidden' name='valor' value='$valor'>
                            <input type='hidden' name='foraescala' value='$foraescala'>
                            <input type='hidden' name='forahorario' value='$forahorario'>
                            <input class='tipocota' type='hidden' name='tipocota' value ='emergencial'>";
?>
 
                <!--div botão confirmar-->
    			<div class="mt-4" id='inputGroupFileAddon04'>
    				  <button class='btn btn-success' type='submit'>Confirmar</button>
    			</div>
    			
    		</form>
        </div>
    </main>

                
    <footer class="py-4 bg-light mt-auto">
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
            //função para formatar
    		function formatarMoeda() {
        	var elemento = document.getElementById('ivalor');
       		var valor = elemento.value;
        

        	valor = valor + '';
        	valor = parseInt(valor.replace(/[\D]+/g, ''));
        	valor = valor + '';
        	valor = valor.replace(/([0-9]{2})$/g, ",$1");

        	if (valor.length > 6) {
            	valor = valor.replace(/([0-9]{3}),([0-9]{2}$)/g, ".$1,$2");
        	}

        	elemento.value = valor;
        	if(valor == 'NaN') elemento.value = '';
        
    		}
    	</script>

    	<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
        <script src="src/js/scripts.js"></script>
        <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
        <script src="assets/demo/chart-area-demo.js"></script>
        <script src="assets/demo/chart-bar-demo.js"></script>
        <script src="src/js/simple-datatable.js" crossorigin="anonymous"></script>
        <script src="src/js/datatables-simple-demo.js"></script>
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/2.2.0/jquery.min.js"></script>
    </body>

</html>
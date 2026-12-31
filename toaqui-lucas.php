<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
/*if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} elseif ($perfil <> '0'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}*/
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;




$latitude = isset($_GET["latitude"]) ? $_GET["latitude"] : "N/A";
$longitude = isset($_GET["longitude"]) ? $_GET["longitude"] : "N/A";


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
<?php
// Consulta o centro de custo do funcionário com base na matrícula
$sqlaux = "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matricula'";
$resultadoaux = app_query($sqlaux) or die(app_db_error());
$rowaux = app_fetch_array($resultadoaux);
$ccusto = $rowaux[0];

// Define os centros de custo específicos
$centrosExatos = ['1', '2', '31', '44', '57', '60', '62', '64', '67', '76', '77'];

// Verifica se o ccusto corresponde aos critérios
$mostrarOptionAtividade = false;
// Remove espaços extras e faz a verificação case-insensitive
if (
    stripos(trim($ccusto), 'rede externa') !== false || 
    stripos(trim($ccusto), 'implanta') !== false || 
    stripos(trim($ccusto), 'obra') !== false ||
    in_array(trim($ccusto), $centrosExatos) // Verifica se está na lista dos valores exatos
) {
    $mostrarOptionAtividade = true;
}

//echo "<br><br><br><br><br>";
//echo "<p>Centro de Custo: " . htmlspecialchars($ccusto) . "</p>";


// Verifica a distância do usuário para as bases
function haversine($lat1, $lon1, $lat2, $lon2) {
    $R = 6371; // Raio da Terra em km
    $lat1 = deg2rad($lat1);
    $lon1 = deg2rad($lon1);
    $lat2 = deg2rad($lat2);
    $lon2 = deg2rad($lon2);

    $dLat = $lat2 - $lat1;
    $dLon = $lon2 - $lon1;

    $a = sin($dLat / 2) * sin($dLat / 2) +
         cos($lat1) * cos($lat2) *
         sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $R * $c * 1000; // Retorna a distância em metros
}

// Coordenadas do usuário
$latitudeUsuario = $latitude; // Valor vindo do form
$longitudeUsuario = $longitude;

// Consulta ao banco de dados
$sqlBases = "SELECT latitude, longitude, codempresa, codfilial FROM bdcorp.tbfilial";
$resultadoBases = app_query($sqlBases) or die(app_db_error());

$mostrarOptionBase = false;
$mostrarOptionMatriz = false;
    //echo "<br><br><br><br><br>";
while ($row = app_fetch_assoc($resultadoBases)) {
    $latitudeBase = $row['latitude'];
    $longitudeBase = $row['longitude'];
    $codempresa = $row['codempresa'];
    $codfilial = $row['codfilial'];

    // Mostrar dados na tela para depuração

    //echo "<p>Base: Latitude=$latitudeBase, Longitude=$longitudeBase, CodEmpresa=$codempresa, CodFilial=$codfilial</p>";

    // Calcula a distância
    $distancia = haversine($latitudeUsuario, $longitudeUsuario, $latitudeBase, $longitudeBase);

    // Mostrar distância calculada
    //echo "<p>Distância para base: $distancia metros</p>";

    // Verifica se está dentro do raio de 100 metros
    if ($distancia <= 330) {
        $mostrarOptionBase = true;
        //echo "<p>Base dentro do raio: Latitude=$latitudeBase, Longitude=$longitudeBase</p>";

        // Verifica se é matriz (codempresa e codfilial = 1)
        if ((int)$codempresa === 1 && (int)$codfilial === 1) {
            $mostrarOptionMatriz = true;
            //echo "<p>Matriz detectada: CodEmpresa=$codempresa, CodFilial=$codfilial</p>";
        }
    }
}

// Verifica elegibilidade do usuário
$mostrarMensagemNaoElegivel = !$mostrarOptionBase && !$mostrarOptionMatriz && !$mostrarOptionAtividade;
?>
    <body class="sb-nav-fixed vsc-initialized">
        <!--nav-->
        <?php include"menu.php"; ?>

<div id="layoutSidenav_content">
<main>
    <div class="container-fluid px-4">
        <h1 class="h1 pt-1"> Tô aqui! </h1>

        <p class="fs-5 fw-bold">Técnico: <?php echo $nome; ?></p>

        <?php if ($mostrarMensagemNaoElegivel): ?>
            <div class="alert alert-danger" role="alert">
                Você não está elegível para nenhuma das opções disponíveis.
            </div>
            <div class="mt-4">
                <a href="./tecnico.php" class="btn btn-primary">Voltar</a>
            </div>
        <?php else: ?>
            <form action="./control/toaqui.php" method="post" enctype='multipart/form-data' onsubmit="return validarMotivo();">
                <!-- div solicitação -->
                <div>
                    <label class="form-label mb-0 fs-5" for="motivo">Motivo:</label>
                    <div class="input-group mb-3">
                        <span class="input-group-text">Motivo</span>
                        <select class="form-select" name="motivo" id="motivo" required>
                            <option value="">Selecione o motivo</option>
                            <?php if ($mostrarOptionBase): ?>
                                <option value="base">Base</option>
                            <?php endif; ?>
                            <?php if ($mostrarOptionMatriz): ?>
                                <option value="matriz">Matriz</option>
                            <?php endif; ?>
                            <?php if ($mostrarOptionAtividade): ?>
                                <option value="atividade">Atividade</option>
                            <?php endif; ?>
                        </select>
                    </div>
                </div>

                <input type="hidden" value="<?php echo $latitude; ?>" name="latitude" />
                <input type="hidden" value="<?php echo $longitude; ?>" name="longitude" />

                <!-- div justificativa -->
                <div class="mb-3">
                    <label class="form-label mb-0 fs-5" for="ijust">Observação:</label>
                    <textarea step="0.01" rows="10" class="form-control" name="justificativa" placeholder="Escreva a justificativa"></textarea>
                </div>

                <?php echo "<input type='hidden' name='matricula' value='$matricula'>"; ?>

                <!-- div botão confirmar -->
                <div class="mt-4" id='inputGroupFileAddon04'>
                    <button class='btn btn-success' type='submit'>Confirmar</button>
                </div>
            </form>
        <?php endif; ?>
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
function validarMotivo() {
    const motivo = document.getElementById('motivo').value;
    if (motivo === "") {
        alert("Por favor, selecione um motivo antes de enviar.");
        return false;
    }
    return true;
}
</script>          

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
<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];
if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"index.php\"</script>";
} elseif ($perfil == '0'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"index.php\"</script>";
}
$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;

$dataInicialfi = isset($_POST["datai"]) ? $_POST["datai"] : '';
$dataFinalfi = isset($_POST["dataf"]) ? $_POST["dataf"] : '';
$ccustofi = isset($_POST["ccusto"]) ? $_POST["ccusto"] : '';
$filialfi = isset($_POST["filial"]) ? $_POST["filial"] : '';
$empresafi = isset($_POST["empresa"]) ? $_POST["empresa"] : '';
$coordenadorfi = isset($_POST["coordenador"]) ? $_POST["coordenador"] : '';
$matsupfi = isset($_POST["matsupf"]) ? $_POST["matsupf"] : '';
$mattecfi = isset($_POST["mattecf"]) ? $_POST["mattecf"] : '';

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
        <link href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" rel="stylesheet" />
        <link href="src/css/styles.css" rel="stylesheet" />
        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>
    </head>

    <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">
        <!--nav-->
        <?php include"menu.php"; ?>

<div id="layoutSidenav_content">

    <main>
    <div class="container-fluid px-4">
        <h1 class="h1 mt-2"> Relatório Abastecimento </h1>
<form action="./relabastecimento.php" method="post">
 <h5><b>Selecione o Periodo:</b></h5>

     <div class="row">


     <div class="col-md-3">
   <label for="exampleInputDate1"><h5>Data Inicial:</h5></label>
<input type="date" class="form-control" id="exampleInputDate1" name="datai" required>
    </div>     
    <div class="col-md-3">
   <label for="exampleInputDate2"><h5>Data Final:</h5></label>
<input type="date" class="form-control" id="exampleInputDate2" name="dataf" required>
    </div>

     <div class="col-md-3">
   <label for="exampleInputDate1"><h5>Centro de Custo:</h5></label>
<select class="form-select mb-3" name="ccusto" id="ccusto">
<option value="td"> Todos </option>

<?php

$sql = "SELECT DISTINCT COALESCE(ccusto, 'Sem centro de custo') AS ccusto
FROM bdcorp.tbfuncionario where ccusto like '%TIM%' or ccusto like '%CLARO%' or ccusto like '%LIGGA%' or ccusto is null ORDER BY ccusto;";
$resultado = app_query($sql) or die(app_db_error());
while($row = app_fetch_array($resultado)){
    $ccusto = ($row[0]);
    print"<option value='$ccusto'>$ccusto</option>";

}


?>

</select>
    </div>     
    <div class="col-md-3">
   <label for="exampleInputDate2"><h5>Filial:</h5></label>
<select class="form-select mb-3" name="filial" id="filial">
<option value="td"> Todos </option>
<?php

$sql = "SELECT codempresa, codfilial, nome FROM bdcorp.tbfilial order by codfilial, codempresa";
$resultado = app_query($sql) or die(app_db_error());
while($row = app_fetch_array($resultado)){
    $codempresa = $row[0];
    $codfilial = $row[1];
    $nome = ($row[2]);
    if ($nome <> 'FFA SP') {
        print"<option value='$codempresa-$codfilial'>$nome</option>";
    }
    

}


?>
</select>
    </div>
</div>

     <div class="row mt-2">


        <div class="col-md-3">
   <label for="exampleInputDate2"><h5>Empresa:</h5></label>
<select class="form-select mb-3" name="empresa" id="empresa">
    <option value="td"> Todos </option>
    <?php

$sql = "SELECT distinct(nome) FROM bdcorp.tbaempresa ";
$resultado = app_query($sql) or die(app_db_error());
while($row = app_fetch_array($resultado)){
    $empresa = $row[0];
    print"<option value='$empresa'>$empresa</option>";
    
    

}


?>
</select>
    </div>

 <div class="col-md-3">
   <label for="exampleInputDate1"><h5>Coordenador:</h5></label>
<select class="form-select mb-3" name="coordenador" id="selectcoordenador">
                <option value="td"> Todos </option>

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
</select>
    </div>     
    <div class="col-md-3">
   <label for="exampleInputDate2"><h5>Supervisor:</h5></label>
<select class="form-select mb-3" name="matsupf" id="selectsupervisor">
               <option value="td"> Todos </option>

            <?php
            $i=0;
            $idselect;

            $sql2 ="SELECT DISTINCT (a.matricula), c.idtbcoordenador, b.nome, a.idtbsupervisor FROM bdcorp.tbsupervisor a, bdcorp.tbfuncionario b, bdcorp.tbcoord c where a.matricula = b.matricula and a.idtbcoordenador = c.idtbcoordenador;";
             
            $resultado2 = app_query($sql2) or die(app_db_error());
            while($row2 = app_fetch_array($resultado2)){
                $matsupf = $row2[0];
                $idcoord = $row2[1];
                $nomesup = $row2[2];
                $idtbsupervisor = $row2[3];

                $addmatriz = array($matsup => $i );
                foreach($addmatriz as $key => $value)
                {
                    $idselect[$key] = $value;
                }
                $i++;
                print"<option id='$idselect[$idcoord]-$idselect[$matsupf]' value='$idtbsupervisor'>$nomesup</option>";
            }

            ?>

            </select>
</select>
    </div>
        <div class="col-md-3">
   <label for="exampleInputDate2"><h5>Técnico:</h5></label>
<select class="form-select mb-3" name="mattecf" id="selecttecnico">
                <option value="td"> Todos </option>

            <?php
            $i=0;

            $sql3 ="SELECT DISTINCT (a.matricula), b.nome, c.matricula, d.idtbcoordenador FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b, bdcorp.tbsupervisor c, bdcorp.tbcoord d where a.matricula = b.matricula AND a.idtbsupervisor = c.idtbsupervisor AND c.idtbcoordenador = d.idtbcoordenador;";
             
            $resultado3 = app_query($sql3) or die(app_db_error());
            while($row3 = app_fetch_array($resultado3)){
                $mattecf = $row3[0];
                $nometec = $row3[1];
                $matsupf = $row3[2];
                $idcoord = $row3[3];
                
                print"<option id='$idselect[$idcoord]-$idselect[$matsupf]-$i' value='$mattecf'>$nometec </option>";
            }
            $i++;

            ?>

            </select>
    </div>

</div>




<div class='mt-2'>
   

        <div class="mt-4">
            <input type="submit" class="btn btn-success"  value="Filtrar">
        </div>


        <!--</form>
    </div>-->
</div>
      </form>      

        <div class="card mt-4 mb-4">
            <div class="card-header">
                <a href="./dashboard.php" class="btn btn-secondary">
                    <i class="fa-solid fa-arrow-left"></i>
                    Voltar para Dashboard
                </a href="./dashboard.php">
            </div>
             <div class="card-body">
                <!--tabela para entrada de dados-->
                <table id='datatablesSimple' class='table table-bordered'>
                    <thead>
                        <tr>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Centro de Custo</th>
                            <th>Placa</th>
                            <th>Valor</th>
                            <th>Litros</th>
                            <th>Val. Litro</th>
                            <th>Hodometro</th>
                            <th>Data</th>
                        </tr>
                        <tr>
                            <th>Matricula</th>
                            <th>Nome</th>
                            <th>Centro de Custo</th>
                            <th>Placa</th>
                            <th>Valor</th>
                            <th>Litros</th>
                            <th>Val. Litro</th>
                            <th>Hodometro</th>
                            <th>Data</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php     
if ($dataInicialfi == '' or $dataFinalfi == '') {
    
print "<tr>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
                <td>Sem Dados</td>
               </tr>";


} else {

if ($ccustofi <> 'td') {
    $ccustosql = "and b.ccusto = '$ccustofi'";
} 
if ($filialfi <> 'td') {
    $filialsp = explode("-", $filialfi);
    $filialsql = "and b.codempresa = $filialsp[0] and b.codfilial = $filialsp[1]";
} 
if ($empresafi <> 'td') {
    $empresasql = "and b.ccusto like '%$empresafi%'";
} 
if ($coordenadorfi <> 'td' and $coordenadorfi <> '') {
    $coordenadorsql = "and a.idtbsupervisor in (SELECT idtbsupervisor FROM bdcorp.tbsupervisor where idtbcoordenador = '$coordenadorfi')";
} 
if ($matsupfi <> 'td' and $matsupfi <> '') {
    $supervisorsql = "and a.idtbsupervisor = '$matsupfi'";
} 
if ($mattecfi <> 'td' and $mattecfi <> '') {
    $tecnicosql = "and a.matricula = '$mattecfi'";
} 



    $sql = "SELECT a.matricula, b.nome, b.codempresa, b.ccusto, c.placa, c.valor, DATE(c.data) as data, c.litros, c.valorlitro, c.hodometro FROM bdcorp.tbusuario a, bdcorp.tbfuncionario b, bdfrota.tbabastecimento c where a.matricula = b.matricula and a.matricula = c.matricula and c.matricula <> '' and c.data >= '$dataInicialfi' and c.data <= '$dataFinalfi' and a.idtbsupervisor <> '0' and a.idtbsupervisor is not null $ccustosql $filialsql $empresasql $coordenadorsql $supervisorsql $tecnicosql";
      
                    $resultado = app_query($sql) or die (app_db_error());
                    while($row = app_fetch_array($resultado)){
                        $matriculatec = $row[0];
                        $nometec = $row[1];
                        $codempresa = $row[2];
                        $ccusto = ($row[3]);
                        $placa = $row[4];
                        $valor = $row[5];
                        $data = $row[6];
                        $litros = $row[7];
                        $vallitro = $row[8];
                        $hodometro = $row[9];



        print "<tr>
                            <td>$matriculatec</td>
                            <td style=\"white-space: nowrap;\">$nometec</td>
                            <td>$ccusto</td>
                            <td>$placa</td>
                            <td>R$ $valor</td>
                            <td>$litros L</td>
                            <td>R$ $vallitro</td>
                            <td>$hodometro KM</td>
                            <td>$data</td>
               </tr>";



      }

} 
      ?>
                        
                    </tbody>
                </table>
                <form action="./control/gerarexcelrelabastecimento.php" method="post">
                <input type="hidden" name="datai" value="<?php echo htmlspecialchars($dataInicialfi); ?>">
                <input type="hidden" name="dataf" value="<?php echo htmlspecialchars($dataFinalfi); ?>">
                <input type="hidden" name="ccusto" value="<?php echo htmlspecialchars($ccustofi); ?>">
                <input type="hidden" name="filial" value="<?php echo htmlspecialchars($filialfi); ?>">
                <input type="hidden" name="empresa" value="<?php echo htmlspecialchars($empresafi); ?>">
                <input type="hidden" name="coordenador" value="<?php echo htmlspecialchars($coordenadorfi); ?>">
                <input type="hidden" name="matsupf" value="<?php echo htmlspecialchars($matsupfi); ?>">
                <input type="hidden" name="mattecf" value="<?php echo htmlspecialchars($mattecfi); ?>">
                
              
              <div class="form-group col-md-2">
                <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                <input type="submit" class="form-control form-control-md btn btn-success" value="GERAR EXCEL">
              </div></form>
            </div>
        </div>
    </div>

</main>

<footer class="py-4 bg-light mt-auto" style=" bottom: 0; start: 0; width: 100%;">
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
<script src="https://code.jquery.com/jquery-3.7.0.js"></script>
<script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js"></script>

<script>
    //função iniciar data table 
new DataTable('#datatablesSimple', {
    "lengthMenu": [[10, 50, 100, -1], [10, 50, 100, "Tudo"]],
    "pageLength": 50,
    initComplete: function () {
        this.api()
            .columns()
            .every(function () {
                let column = this;
 
                // Create select element
                let select = document.createElement('select');
                select.add(new Option(''));
                column.header().replaceChildren(select);
 
                // Apply listener for user change in value
                select.addEventListener('change', function () {
                    var val = DataTable.util.escapeRegex(select.value);
 
                    column
                        .search(val ? '^' + val + '$' : '', true, false)
                        .draw();
                });
 
                // Add list of options
                column
                    .data()
                    .unique()
                    .sort()
                    .each(function (d, j) {
                        select.add(new Option(d));
                    });
            });
    }
});
</script>
</html>
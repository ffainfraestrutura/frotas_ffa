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

$inicio = $_POST['inicio'];
$fim = $_POST['fim'];
$empresa = $_POST['empresa'];


include"conecta.php";
include"conecta2.php";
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
        <!--link Material Symbols - simbolos do input-->
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />
        <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

        <!-- vendor jquery js -->
        <!--<script type='text/javascript' src='src/vendor/jquery/jquery-3.2.1.min.js'></script>
        <script type='text/javascript' src='src/vendor/jquery/jquery.min.js'></script>-->

        <!--data tables - css e js-->
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css">
        <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

        <script language="javascript">   
function moeda(a, e, r, t) {
    let n = ""
      , h = j = 0
      , u = tamanho2 = 0
      , l = ajd2 = ""
      , o = window.Event ? t.which : t.keyCode;
    if (13 == o || 8 == o)
        return !0;
    if (n = String.fromCharCode(o),
    -1 == "0123456789".indexOf(n))
        return !1;
    for (u = a.value.length,
    h = 0; h < u && ("0" == a.value.charAt(h) || a.value.charAt(h) == r); h++)
        ;
    for (l = ""; h < u; h++)
        -1 != "0123456789".indexOf(a.value.charAt(h)) && (l += a.value.charAt(h));
    if (l += n,
    0 == (u = l.length) && (a.value = ""),
    1 == u && (a.value = "0" + r + "0" + l),
    2 == u && (a.value = "0" + r + l),
    u > 2) {
        for (ajd2 = "",
        j = 0,
        h = u - 3; h >= 0; h--)
            3 == j && (ajd2 += e,
            j = 0),
            ajd2 += l.charAt(h),
            j++;
        for (a.value = "",
        tamanho2 = ajd2.length,
        h = tamanho2 - 1; h >= 0; h--)
            a.value += ajd2.charAt(h);
        a.value += r + l.substr(u - 2, u)
    }
    return !1
}
 </script>  
        
    </head>


    <body class="sb-nav-fixed vsc-initialized sb-sidenav-toggled">

    	<!--nav-->
    	<?php include"menu.php"; ?>

<div id="layoutSidenav_content">

<main style="width: 100%;">

<div class="container-fluid px-4" style="width: 100%;">

    	
    	<h1 class="h1 pt-2 pb-2 mt-4"> Atividades Complementares </h1>

        <form action='./atvforatoa.php' method='post'> <!--editar arq action-->
            <!--action='./control/atividadecomplementar.php'-->
       

        <!-- div inputs -->
        <div class="row mb-3 pb-3 justify-content-start border-bottom align-items-center">
            <h5>Selecione o peíodo</h5>
        <!-- Depois procurar com que a pessoa escreva o endereço pelo cep -->
            <!--input data-->
            <div class="ms-0 mb-1 me-1 d-flex col-sm-2 input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="data">Inicio: </label>
                <input class="ms-1 form-control" style= "width: 200px;" type="date" name="inicio" id="inicio" required> 
            </div>
            
            <div class="ms-0 mb-1 me-1 d-flex col-sm-2 input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="data">Fim: </label>
                <input class="ms-1 form-control" style= "width: 200px;" type="date" name="fim" id="fim" required> 
            </div>
            <div class="ms-0 mb-1 me-1 d-flex col-sm-2 input-group-sm" style='height: 100%;'>
                <label class="fw-bolder form-label mt-2" for="data">Empresa: </label>
                <select class="ms-1 form-select" name="empresa" id="empresa">
                    <option value="">Todas</option>
                     <option value="claro">Claro</option>
                     <option value="tim">Tim</option>
                 </select>
            </div>

            <!--div botão confirmar-->
            <div class='ms-2 col-sm-2'>
                <button class='btn btn-success mb-1' type='submit'> Confirmar </button>
            </div>
        </div>
    </form>    	

</div>


    <div class="container-fluid px-4">
      <div class="card mb-4">
        <div class="card-header">
          <i class="fas fa-table"></i>
          Tabela
        </div>
        <div class="card-body">
            <table id='datatablesSimple' class='table table-bordered'>
                <thead>
                    <tr>
                        <th> Data </th>
                        <th> Operador </th>
                        <th> Nome OP </th>
                        <th> Centro de Custo OP </th>
                        <th> Técnico </th>
                        <th> Motivo </th>
                        <th> Endereço </th>
                        <th> Hora </th>
                    </tr>
                </thead>

                <tbody>
                <?php //print $coordenador."<br>".$supervisor."<br>".$tecnico."<br>".$data."<br>".$hora."<br>".$endereco1;

                if ($empresa == 'tim') {
                    $sql = "SELECT data, provedor, operador, motivo, endereco, eta FROM bdfrota.tbosrota WHERE data >= '$inicio' and data <= '$fim' and foratoa = 1 order by data, eta";
                } elseif ($empresa == 'claro') {
                    $sql = "SELECT data, provedor, operador, motivo, endereco, eta FROM bdfrota.tbosrotalatlong WHERE data >= '$inicio' and data <= '$fim' and foratoa = 1 order by data, eta";
                } else {
                    $sql = "SELECT data, provedor, operador, motivo, endereco, eta FROM bdfrota.tbosrota WHERE data >= '$inicio' and data <= '$fim' and foratoa = 1 order by data, eta";
                    $todas = 1;
                }

                
                $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
                while($row=app_fetch_array($resultado, PDO::FETCH_BOTH)){
                    $dataf = $row['data'];
                    $provedor = $row['provedor'];
                    $operador = $row['operador'];
                    $motivo = $row['motivo'];
                    $enderecof = $row['endereco'];
                    $eta = $row['eta'];

                    $dataf1 = explode(" ", $dataf);
                    $dataf2 = explode("-", $dataf1[0]);
                    $datafinal= $dataf2[2]."/".$dataf2[1]."/".$dataf2[0];

                    $sql2 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$operador'";
                    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
                    $row2=app_fetch_array($resultado2, PDO::FETCH_BOTH);

                    $nomeop = $row2['nome'];
                    $ccusto = $row2['ccusto'];

                    print"<tr>
                            <td>$datafinal</td>
                            
                            <td>$operador</td>
                            <td>$nomeop</td>
                            <td>$ccusto</td>
                            <td>$provedor</td>
                            <td>$motivo</td>
                            <td>$enderecof</td>
                            <td>$eta</td>
                        </tr>";
                } if ($todas == 1) {
                    $sql = "SELECT data, provedor, operador, motivo, endereco, eta FROM bdfrota.tbosrotalatlong WHERE data >= '$inicio' and data <= '$fim' and foratoa = 1 order by data, eta";
                    $resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
                while($row=app_fetch_array($resultado, PDO::FETCH_BOTH)){
                    $dataf = $row['data'];
                    $provedor = $row['provedor'];
                    $operador = $row['operador'];
                    $motivo = $row['motivo'];
                    $enderecof = $row['endereco'];
                    $eta = $row['eta'];

                    $dataf1 = explode(" ", $dataf);
                    $dataf2 = explode("-", $dataf1[0]);
                    $datafinal= $dataf2[2]."/".$dataf2[1]."/".$dataf2[0];

                    $sql2 = "SELECT nome, ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$operador'";
                    $resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
                    $row2=app_fetch_array($resultado2, PDO::FETCH_BOTH);

                    $nomeop = $row2['nome'];
                    $ccusto = $row2['ccusto'];

                    print"<tr>
                            <td>$datafinal</td>
                            <td>$operador</td>
                            <td>$nomeop</td>
                            <td>$ccusto</td>
                            <td>$provedor</td>
                            <td>$motivo</td>
                            <td>$enderecof</td>
                            <td>$eta</td>
                        </tr>";
                }
                }

                

                ?>
                </tbody>
                
            </table>
            <form action="./control/gerarexcelatvforatoa.php" method="post">
              <?php 
              print "<input type='hidden' name='inicio' value='$inicio'>";
              print "<input type='hidden' name='fim' value='$fim'>";
              print "<input type='hidden' name='empresa' value='$empresa'>"; ?>
              <div class="form-group col-md-2">
                <label for="exampleInputEmail1"><b style="color: white">.</b></label>
                <input type="submit" class="form-control form-control-md btn btn-success" value="GERAR EXCEL">
              </div></form>
        </div>
      </div>


    
</div>


</main>

                <footer class="py-4 bg-light">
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
            
        </div>

        <script>
            //função data table para criar barra de rolagem
            $(document).ready(function () {
                $('#datatablesSimple').DataTable({
                scrollX: true,
                });
            });

            //função para formatar valor do input - moeda
            function formatarMoeda(i) {
                var v = i.value.replace(/\D/g,'');
                v = (v/100).toFixed(2) + '';
                v = v.replace(".", ",");
                v = v.replace(/(\d)(?=(\d{3})+(?!\d))/g, '$1.');
                i.value = v;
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
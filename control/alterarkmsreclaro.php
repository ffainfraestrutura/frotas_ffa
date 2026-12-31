<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
require_once __DIR__ . '/../config/session.php';
$nome = $_SESSION['nome'];
$usuariof = $_SESSION['usuario'];
$matricula = $_SESSION['matricula'];
$_SESSION['matricula'] = $matricula;
$_SESSION['nome'] = $nome;
$_SESSION['usuario'] = $usuariof;
include("../conecta.php");


function obterUltimaSegunda($data) {
    $dataAtual = new DateTime($data);

    // Se a data atual for uma segunda-feira, retornar a própria data
    if ($dataAtual->format('N') == 1) {
        return $dataAtual->format('Y-m-d');
    }

    // Caso contrário, calcular a última segunda-feira
    $dataAtual->modify('last monday');
    return $dataAtual->format('Y-m-d');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recupere os valores enviados pelo formulário
    $mattec = $_POST['mattec'];
    $datadia = $_POST['datadia'];
    $matop = $_POST['matop'];
    $dataagora = $_POST['dataagora'];
    $decisaocol = $_POST['decisaocol'];
    $numericInput = $_POST['numericInput'];
    $justificativacol = $_POST['jutificativacol'];

    $datauseg = obterUltimaSegunda($datadia);

    $sql = "SELECT kmsedit, posneg FROM bdfrota.tbkmdiarioedit where matricula = '$mattec' and dataedit = '$datadia'";
        
    $resultado = app_query($sql) or die (app_db_error()); 
    if (app_num_rows($resultado)<=0){

        $sql = "INSERT INTO bdfrota.tbkmdiarioedit (matricula, dataedit, kmsedit, posneg, matop, datamud, motivo) VALUES ('$mattec', '$datadia', '$numericInput', '$decisaocol', '$matop', '$dataagora', '$justificativacol')";
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error()); 
        $valor = $numericInput;
        if ($decisaocol == 1) {
                $sinal = '-';
                
            } else {
                $sinal = '+';
            }
         $sql = "UPDATE bdfrota.tbkmrodadosdia  SET kmsrodados = kmsrodados $sinal $valor where matricula = '$mattec' and dia = '$datadia'";
        
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error()); 

        $sql = "UPDATE bdfrota.tbsaldo SET kmosatual = kmosatual $sinal $valor where matricula = '$mattec' and data = '$datauseg'";
        
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error()); 
    } else {

        $row = app_fetch_array($resultado);
        $kmsedit = $row[0];
        $posneg = $row[1];
        if ($posneg == 1) {
                $sinal = '+';
                
            } else {
                $sinal = '-';
            }

           $sql = "UPDATE bdfrota.tbkmrodadosdia  SET kmsrodados = kmsrodados $sinal $kmsedit where matricula = '$mattec' and dia = '$datadia'";
        
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error());   

        $sql = "UPDATE bdfrota.tbsaldo SET kmosatual = kmosatual $sinal $valor where matricula = '$mattec' and data = '$datauseg'";
        
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error()); 

        $valor = $numericInput;
        if ($decisaocol == 1) {
                $sinal = '-';
                
            } else {
                $sinal = '+';
            }
         $sql = "UPDATE bdfrota.tbkmrodadosdia  SET kmsrodados = kmsrodados $sinal $valor where matricula = '$mattec' and dia = '$datadia'";
        
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error()); 

        $sql = "UPDATE bdfrota.tbsaldo SET kmosatual = kmosatual $sinal $valor where matricula = '$mattec' and data = '$datauseg'";
        
        //echo "$sql";
        $resultado = app_query($sql) or die (app_db_error()); 

        $sql = "UPDATE bdfrota.tbkmdiarioedit SET motivo = '$justificativacol', kmsedit = $numericInput, posneg = '$decisaocol', matop = '$matop' where matricula = '$mattec' and dataedit = '$datadia'";
        
        //echo "$sql <br>";
        $resultado = app_query($sql) or die (app_db_error()); 

    }


    echo"<script language='javascript' type='text/javascript'>alert('Inserido com sucesso');window.location=\"../detalhes-kmoscotaind-edit.php\"</script>";

} else {
    echo"<script language='javascript' type='text/javascript'>alert('Erro no formulário');window.location=\"../detalhes-kmoscotaind-edit.php\"</script>";
}
?>

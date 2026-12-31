<?php
require_once __DIR__ . '/../../config/bootstrap.php';

//header("Content-Type: application/json; charset=utf-8;");
// db settings
$con = app_db('FROTAS');

//query que puxa o nome e o id de todos os funcionarios que estão cadastrados na tabela cnh, lista apenas os que tem cnh cadastrada
$sql = "SELECT idtbmulta, placa, vencimento FROM bdfrota.tbmulta;";

$resultado = app_query($con, $sql) or die(app_db_error($con));


while($row = app_fetch_array($resultado)) {
    $array[] = $row;
}

$dataset = array(
    "echo" => 1,
    "totalrecords" => count($array),
    "totaldisplayrecords" => count($array),
    "data" => $array
);

echo json_encode($dataset, JSON_PRETTY_PRINT);

app_db_close($con);
?>

<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

include"conecta.php";

$cpf = $_GET["cpf"];
$sql = "SELECT a.nome AS condutor, a.matricula AS matrcond, a.cpf AS cpf, c.numcnh AS cnh, c.validade AS vencimento, c.categoria AS categoria
FROM bdcorp.tbfuncionario a, bdfrota.tbveiculo b, bdfrota.tbcnh c,
WHERE a.cpf='$cpf' AND a.matricula = b.matcond AND a.matricula = c.matricula LIMIT 1";

$resultado= app_query($con, $sql) or die(app_db_error($con));

$linhas = app_num_rows($resultado);

if($linhas) {
    $row = app_fetch_array($resultado, PDO::FETCH_BOTH); 
    $retorno["condutor"] = $row["condutor"];
    $retorno["matrcond"] = $row["matrcond"];
    $retorno["cpf"] = $row["cpf"];
    $retorno["cnh"] = $row["cnh"];
    $retorno["vencimento"] = $row["vencimento"];
    $retorno["categoria"] = $row["categoria"];
  } else {
    
    $retorno["condutor"] = false;
    $retorno["matrcond"] = false;
    $retorno["cpf"] = false;
    $retorno["cnh"] = false;
    $retorno["vencimento"] = false;
    $retorno["categoria"] = false;
}

/*app_query("SELECT * FROM tabela_lojas WHERE operador = '".$operador."' LIMIT 1");
if(app_num_rows($q)) {
    $a = app_fetch_assoc($q);
    $retorno["lojaNome"] = $a["lojaNome"];
} else {
    $retorno["lojaNome"] = false;
}*/

header("Content-Type: application/json");
echo json_encode($retorno);

?>
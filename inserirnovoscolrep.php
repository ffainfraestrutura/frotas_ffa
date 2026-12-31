<?php


include"conecta.php";

$sql = "SELECT matricula, placa, valor FROM bdfrota.tbplacaxvalor";
$resultado = app_query($sql) or die (app_db_error());
while($row = app_fetch_array($resultado)){

	$matricula = $row[0];
	$saldo = $row[2];

	$kmproj = Round($saldo * 5.01 * 11,2);


	$sql2 = "INSERT INTO bdfrota.tbsaldo (matricula, data, sldprjtd, saldo, valoraplicado, orcsemanal, kmproj) VALUES ('$matricula', '2023-02-13', '$saldo', '$saldo', '$saldo', '$saldo', '$kmproj')";
	echo "$sql2 <br>";
	$resultado2 = app_query($sql2) or die (app_db_error());

}



?>
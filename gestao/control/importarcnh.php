<?php
require_once __DIR__ . '/../../config/bootstrap.php';
error_reporting(E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED);
//importar os itens de excel para o BD
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

/*selecionar hoje*/
$hoje = date('Y-m-d H:i:s');

require_once __DIR__ . '/../../config/dependencies.php';

include("../../conecta2.php");

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

$nome = "cnh";
// Nome do diretório para onde mover
$_UP['pasta'] = '../docs/';

//print $tipoposse."<br>".$locador."<br>".$arquivo."<br>".$dirfinal;

if ($_FILES["arquivo"]["name"] != '') {
	$allowed_extension = array('xls', 'xlsx');
	$file_array = explode(".", $_FILES["arquivo"]["name"]);
	$file_extension = end($file_array);

	if (in_array($file_extension, $allowed_extension)) {
		$reader = IOFactory::createReaderForFile($_FILES['arquivo']['tmp_name']);
		$spreadsheet = $reader->load($_FILES['arquivo']['tmp_name']);
		$data = $spreadsheet->getActiveSheet()->toArray();
		$arquivo = "$nome-$hoje.$file_extension";
		$spreadsheet = $reader->load($_FILES['arquivo']['tmp_name']);
		$data = $spreadsheet->getActiveSheet()->toArray();

		foreach ($data as $row) {

			if ($row[0] <> 'Matrícula') { //print "oi";
				$matricula = $row[0];
				$numCNH = $row[1];
				$catCNH = $row[2];
				$validadeCNH = app_utf8_to_latin1($row[3]);
				$ufCNH = app_utf8_to_latin1($row[4]);
				$pontosCNH = app_utf8_to_latin1($row[5]);
				$consultaCNH = app_utf8_to_latin1($row[6]);
				$suspensa = app_utf8_to_latin1($row[7]);

				$matricula = substr($matricula, 1);
				$numCNH = substr($numCNH, 1);

				//tratando data
				$validadeCNH3 = null;

				if (!empty($validadeCNH)) {

					$validadeCNH = trim($validadeCNH);

					// Data no formato d/m/yyyy ou dd/mm/yyyy
					if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $validadeCNH, $matches)) {

						$validadeCNH3 = $matches[3] . '-' .
							str_pad($matches[2], 2, '0', STR_PAD_LEFT) . '-' .
							str_pad($matches[1], 2, '0', STR_PAD_LEFT);

						// Data no formato d/m/yyyy hh:mm:ss ou dd/mm/yyyy hh:mm:ss
					} elseif (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})\s+(\d{2}:\d{2}:\d{2})$/', $validadeCNH, $matches)) {

						$validadeCNH3 = $matches[3] . '-' .
							str_pad($matches[2], 2, '0', STR_PAD_LEFT) . '-' .
							str_pad($matches[1], 2, '0', STR_PAD_LEFT) . ' ' .
							$matches[4];
					} else {
						echo "Formato de validade inválido: " . htmlspecialchars($validadeCNH);
						exit;
					}
				}

				//tratando suspensa
				if (($suspensa) == 'NÃO' || ($suspensa) == 'não') {
					$suspensa = '0';
				} elseif ($suspensa == 'NAO' || $suspensa == 'nao') {
					$suspensa = '0';
				} elseif ($suspensa == 'SIM' || $suspensa == 'sim') {
					$suspensa = '1';
				}
				print $numCNH . " - " . $matricula . "<br>";
				if ($numCNH != '' && $matricula != '') {
					$sql = "SELECT matricula FROM bdcorp.tbfuncionario WHERE matricula = '$matricula'; ";
					$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));
					
					if (app_num_rows($resultado) <= 0) {
						print " $matricula <hr>";
					} /*else{
     					$row=app_fetch_array($resultado, PDO::FETCH_BOTH);
     						$mataniel=$row['matricula'];

     					if($matricula == $mataniel){
     						print "PESSOA $matricula; $numCNH ;  $catCNH ; $validadeCNH3 ; $ufCNH; $pontosCNH ; $consultaCNH; $suspensa  <hr>";

     						/*$sql2="INSERT INTO bdfrota.tbcnh(numcnh, validade, uf, categoria, matricula, pontos, consulta, suspensa) VALUES ('$numCNH', '$validadeCNH3', '$ufCNH', '$catCNH', '$mataniel', '$pontosCNH', '$consultaCNH', '$suspensa') ";              
              				$resultado2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
     					}

					/*$sql="INSERT INTO bdfrota.tbcnh(numcnh, validade, uf, categoria, matricula, pontos, consulta, suspensa) VALUES ($numCNH, $validadeCNH3, $) ";              
              		$resultado = app_query($conexao, $sql) or die(app_db_error($conexao));*/
					//print "PESSOA $matricula; $numCNH ;  $catCNH ; $validadeCNH3 ; $ufCNH; $pontosCNH ; $consultaCNH;  <hr>";
					//}
				}
				//break;
			}
		}
	}
}

// Depois verifica se é possível mover o arquivo para a pasta escolhida
/*if (move_uploaded_file($_FILES['arquivo']['tmp_name'], $_UP['pasta'] . $arquivo)) {
	// Upload efetuado com sucesso, exibe uma mensagem e um link para o arquivo
	print "<script language='javascript' type='text/javascript'>alert('Importado com sucesso sucesso!!!');window.location=\"../listagemmultas.php\"</script>";

} else {
	// Não foi possível fazer o upload, provavelmente a pasta está incorreta
	echo "Não foi possível enviar o arquivo, tente novamente";
}*/

<?php
require_once __DIR__ . '/config/queries.php';
require_once __DIR__ . '/config/bootstrap.php';

setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
$datat = '2022-12-21';
$hoje = date('Y-m-d H:i:s',strtotime("$datat"));
$mes = date('m',strtotime("$datat"));
$ano = date('Y',strtotime("$datat"));
$diasmes = date('t',strtotime("$datat"));
$mesesc = app_strftime('%B',strtotime("$datat"));

$comAcentos = array('à', 'á', 'â', 'ã', 'ä', 'å', 'ç', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ñ', 'ò', 'ó', 'ô', 'õ', 'ö', 'ù', 'ü', 'ú', 'ÿ', 'À', 'Á', 'Â', 'Ã', 'Ä', 'Å', 'Ç', 'È', 'É', 'Ê', 'Ë', 'Ì', 'Í', 'Î', 'Ï', 'Ñ', 'Ò', 'Ó', 'Ô', 'Õ', 'Ö', 'O', 'Ù', 'Ü', 'Ú');

$semAcentos = array('a', 'a', 'a', 'a', 'a', 'a', 'c', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'n', 'o', 'o', 'o', 'o', 'o', 'u', 'u', 'u', 'y', 'A', 'A', 'A', 'A', 'A', 'A', 'C', 'E', 'E', 'E', 'E', 'I', 'I', 'I', 'I', 'N', 'O', 'O', 'O', 'O', 'O', '0', 'U', 'U', 'U');

require_once __DIR__ . '/config/dependencies.php';

$connect = app_db('INDICADOR');


include "conecta.php";


use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

if($_FILES["import_excel"]["name"] != '')
{
	$allowed_extension = array('xls', 'xlsx');
	$file_array = explode(".", $_FILES["import_excel"]["name"]);
	$file_extension = end($file_array);
	if(in_array($file_extension, $allowed_extension))
	{
		$reader = IOFactory::createReader('Xlsx');
		$spreadsheet = $reader->load($_FILES['import_excel']['tmp_name']);
//$sql = "truncate table bdcorp.tbescala";
		//$resultado = app_query($sql) or die(app_db_error());
		$data = $spreadsheet->getActiveSheet()->toArray();

		foreach($data as $row)
		{
			if ($row[0] <> 'DADOS FUNCIONÁRIO' and $row[0] <> 'NOME' and $row[0] <> 'REPARO_RJ' and $row[0] <> '') {
				$nome = str_replace($comAcentos, $semAcentos, $row[0]);
				$nome = str_replace('0', 'O', $nome);
				/*$sql = "SELECT matricula FROM bdcorp.tbfuncionario where nome like '%$nome%' and status <> 'demitido'";
				$resultado = app_query($sql) or die(app_db_error());
				$rowsql = app_fetch_array($resultado);
				$matricula = $rowsql[0];*/
				$matricula = $row[1];
				$nomecoord = $row[2];
				$matcoord = $row[3];
				$nomesup = $row[4];
				$matsup = $row[5];
				
				$sql = "insert into bdcorp.tbhcgeralclaro(nomeaniel, matfunc, coordenador, matcoord, supervisor, matsup)  
						values('$nome', '$matricula', '$nomecoord', '$matcoord', '$nomesup', '$matsup')";
				$resultado = app_query($sql) or die(app_db_error());

				$i = 1;
				$coltrab = 6;
				$dia = 21;
				$mesi = $mes;
				$anoi = $ano;
				while ($i <= $diasmes) {
					$data = "$anoi-$mesi-$dia";
					$trabalho = $row["$coltrab"];
					$semesc = app_strftime('%a', strtotime("$data"));
					$i = $i + 1;
					$coltrab = $coltrab + 1;
					$dia = $dia + 1;
					if ($dia > $diasmes) {
						$dia = 1;
						if ($mes = 12){
							$mesi = 1;
							$anoi = $ano + 1;
						} else {
							$mesi = $mes + 1;
						}
					}
					
						echo "$nome - $matricula - $data - $trabalho - $semesc <br>";
						$sql = "insert into bdcorp.tbescalaclaro(nome, matricula, mes, ano, dia, status, semana)  
								values('$nome', '$matricula', '$mes', '$ano', '$data', '$trabalho', '$semesc')";
						$resultado = app_query($sql) or die(app_db_error());
											
				}
				
			}

		}	
		$message = '<div class="alert alert-success">Importado com sucesso</div>';

	}
	else
	{
		$message = '<div class="alert alert-danger">Only .xls or .xlsx file allowed</div>';
	}
}
else
{
	$message = '<div class="alert alert-danger">Please Select File</div>';
}

echo $message;

?>	
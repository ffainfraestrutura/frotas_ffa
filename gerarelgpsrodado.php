
<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');

include "./conecta2.php";

$idtbpedidostec = $_POST["idtbpedido"] ?? "";

// Consulta inicial
$sql = "SELECT matricula, dataaceite
        FROM bdfrota.tbcotaextraac
        WHERE id = '$idtbpedidostec'";

$result = app_query($conexao, $sql) or die(app_db_error($conexao));
$row = app_fetch_array($result, PDO::FETCH_ASSOC);

$mattec = $row['matricula'] ?? '';
$dataac = $row['dataaceite'] ?? '';

// Data de referência
$data_referencia = new DateTime($dataac);

if ($data_referencia->format('N') == 1) {
    $usegunda = $data_referencia->format('Y-m-d');
} else {
    $data_referencia->modify('last monday');
    $usegunda = $data_referencia->format('Y-m-d');
}

$data_referenciad = new DateTime($usegunda);
$data_referenciad->modify('next sunday');

$pdomingo = $data_referenciad->format('Y-m-d');

$diai = $usegunda;
$diaf = $pdomingo;

$matriculaf = $mattec;

$i = 1;

$ontem = date("Y-m-d", strtotime("$diai"));
$udia = date("Y-m-d", strtotime($diaf . "+$i days"));

while ($ontem != $udia) {

    // Consulta do veículo do colaborador
    $sql2 = "SELECT ds_placa
             FROM bdfrota.tbcarrosxcolaborador
             WHERE id_colaborador = '$mattec'";

    $result2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
    $row2 = app_fetch_array($result2, PDO::FETCH_ASSOC);

    if (app_num_rows($result2) > 0) {

        $placa = $row2['ds_placa'];

        // Verifica se existe endereço GPS
        $sql2 = "SELECT endereco
                 FROM bdfrota.tbgps
                 WHERE placa = '$placa'
                 ORDER BY idtbgps DESC
                 LIMIT 1";

        $result2 = app_query($conexao, $sql2) or die(app_db_error($conexao));
        $row2 = app_fetch_array($result2, PDO::FETCH_ASSOC);

        $ukm = 0;

        if (isset($row2['endereco'])) {

            // Consulta dos registros GPS com endereço
            $sql2 = "SELECT kmtotal, latitude, longitude, endereco, datagps
                     FROM (
                         SELECT
                             kmtotal,
                             latitude,
                             longitude,
                             endereco,
                             datagps,
                             LAG(kmtotal) OVER (ORDER BY datagps) AS prev_kmtotal
                         FROM bdfrota.tbgps0723
                         WHERE placa = '$placa'
                           AND datagps > '$ontem 00:00:00'
                           AND datagps < '$ontem 23:59:59'
                           AND endereco IS NOT NULL
                     ) t
                     WHERE kmtotal != prev_kmtotal
                        OR prev_kmtotal IS NULL";

            $result2 = app_query($conexao, $sql2) or die(app_db_error($conexao));

            // Exclui registros anteriores do dia
            $delete_sql = "DELETE FROM bdfrota.tbrelatoriogpsrodados
                           WHERE placa = '$placa'
                             AND datagps > '$ontem 00:00:00'
                             AND datagps < '$ontem 23:59:59'";

            app_query($conexao, $delete_sql) or die(app_db_error($conexao));

            if (app_num_rows($result2) > 0) {

                while ($row2 = app_fetch_array($result2, PDO::FETCH_ASSOC)) {

                    $endereco = $row2['endereco'];
                    $kmtotal = $row2['kmtotal'];
                    $datagps = $row2['datagps'];

                    $insert_sql = "INSERT INTO bdfrota.tbrelatoriogpsrodados
                                   (matricula, placa, data, endereco, kmtotal)
                                   VALUES
                                   ('$mattec', '$placa', '$datagps', '$endereco', '$kmtotal')";

                    app_query($conexao, $insert_sql) or die(app_db_error($conexao));

                    $ukm = $kmtotal;
                }
            }

        } else {

            // Consulta dos registros GPS sem endereço
            $sql2 = "SELECT kmtotal, latitude, longitude, datagps
                     FROM (
                         SELECT
                             kmtotal,
                             latitude,
                             longitude,
                             datagps,
                             LAG(kmtotal) OVER (ORDER BY datagps) AS prev_kmtotal
                         FROM bdfrota.tbgps0723
                         WHERE placa = '$placa'
                           AND datagps > '$ontem 00:00:00'
                           AND datagps < '$ontem 23:59:59'
                     ) t
                     WHERE kmtotal != prev_kmtotal
                        OR prev_kmtotal IS NULL";

            $result2 = app_query($conexao, $sql2) or die(app_db_error($conexao));

            // Exclui registros anteriores do dia
            $delete_sql = "DELETE FROM bdfrota.tbrelatoriogpsrodados
                           WHERE placa = '$placa'
                             AND datagps > '$ontem 00:00:00'
                             AND datagps < '$ontem 23:59:59'";

            app_query($conexao, $delete_sql) or die(app_db_error($conexao));

            if (app_num_rows($result2) > 0) {

                while ($row2 = app_fetch_array($result2, PDO::FETCH_ASSOC)) {

                    $lat = $row2['latitude'];
                    $lng = $row2['longitude'];
                    $datagps = $row2['datagps'];

                    $kmtotal = $row2['kmtotal'];
                    $kmtotal = $kmtotal / 1000;
                    $kmtotal = round($kmtotal, 2);

                    $apiUrlReverseGeocode = "https://api.mapbox.com/geocoding/v5/mapbox.places/$longitude,$latitude.json?access_token=$accessToken";

                    $response = file_get_contents($apiUrlReverseGeocode);

                    if ($response !== false) {

                        $data = json_decode($response, true);

                        if (!empty($data['features'])) {
                            $endereco = $data['features'][0]['place_name'];
                        } else {
                            $endereco = 'sem endereco';
                        }

                    } else {
                        $endereco = 'sem endereco';
                    }

                    $endereco = 'sem endereco';

                    $insert_sql = "INSERT INTO bdfrota.tbrelatoriogpsrodados
                                   (matricula, placa, data, endereco, kmtotal, latitude, longitude)
                                   VALUES
                                   ('$mattec', '$placa', '$datagps', '$endereco', '$kmtotal', '$lat', '$lng')";

                    app_query($conexao, $insert_sql) or die(app_db_error($conexao));

                    $ukm = $kmtotal;
                }
            }
        }
    }

    $ontem = date("Y-m-d", strtotime($ontem . "+1 days"));
}

echo "<br> Dados GPS adicionados";

// Encerramento
echo "<script language='javascript' type='text/javascript'>
    alert('Endereços adicionados com sucesso');
    window.location='./detalhes-rotagpsrelind.php?mattec=$mattec&diai=$diai&diaf=$udia';
</script>";

?>

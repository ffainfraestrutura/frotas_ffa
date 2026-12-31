<?php
setlocale(LC_ALL, 'pt_BR.utf8');
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');

$matricula = $_POST['matricula'];
$fotoTempPath = $_FILES['arquivo']['tmp_name'];
$fotoDestPath = "../docs/memorando/{$matricula}-memorando.jpg";
$fotoOldPath  = "../docs/memorando/{$matricula}-memorando-old.jpg";

include("../conecta.php");
include_once "../func/log.php";

// Verifica se já existe uma foto para a matrícula
if (file_exists($fotoDestPath)) {
    if (file_exists($fotoOldPath)) {
        unlink($fotoOldPath);
    }

    rename($fotoDestPath, $fotoOldPath);
}

// Move a nova foto para o diretório
if (move_uploaded_file($fotoTempPath, $fotoDestPath)) {

    // Atualiza ou insere o registro no banco de dados
    $sqlCheck = "SELECT * FROM bdfrota.tbmemorando WHERE matricula = '$matricula'";
    $resultadoCheck = app_query($sqlCheck) or die(app_db_error());

    if (app_num_rows($resultadoCheck) > 0) {

        // Se já existe um registro, atualiza
        $sqlUpdate = "UPDATE bdfrota.tbmemorando 
                      SET dataaceite = '$hoje', doc = '$fotoDestPath' 
                      WHERE matricula = '$matricula'";

        app_query($sqlUpdate) or die(app_db_error());

    } else {

        // Caso contrário, insere um novo registro
        $sqlInsert = "INSERT INTO bdfrota.tbmemorando (matricula, dataaceite, doc) 
                      VALUES ('$matricula', '$hoje', '$fotoDestPath')";

        app_query($sqlInsert) or die(app_db_error());
    }

    echo "<script>alert('Aceito com sucesso');</script>";
    echo "<script>window.location='../tecnico.php?matricula=$matricula';</script>";

} else {
    echo "<script>alert('Erro no envio da foto, tente novamente.');</script>";
    echo "<script>window.location='../tecnico.php?matricula=$matricula';</script>";
}
?>
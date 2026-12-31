
<?php
$hoje = date('Y-m-d H:i:s');

include_once "../../func/log.php";
include_once "../../conecta.php";


// Configuração do PDO
if (!($conn instanceof PDO)) {
    die("Erro: conexão PDO não encontrada.");
}

$conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Dados recebidos
$dif1 = $_POST['dif1'] ?? '';
$id = $_POST['id'] ?? '';
$mat_autor = $_POST['mat_autor'] ?? '';

try {
    // Busca os dados da multa
    $sql = "
        SELECT idmulta, autoinfra, placa, matricula
        FROM tbmovidatramite
        WHERE idtbmovidatramite = :id
    ";

    $stmt = $conn->prepare($sql);
    $stmt->execute([':id' => $id]);

    $rowa = $stmt->fetch();

    if (!$rowa) {
        throw new Exception("Registro da multa não encontrado.");
    }

    $idmulta = $rowa['idmulta'];
    $placa = $rowa['placa'];
    $autoinfra = $rowa['autoinfra'];
    $matcond = $rowa['matricula'];

    if ($dif1 == 'nao') {

        $sql = "
            UPDATE tbmovidatramite
            SET tdp = 'Motivo Não Desconto',
                dtdesconto = NOW()
            WHERE idtbmovidatramite = :id
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([':id' => $id]);

        if ($idmulta != '') {
            $sql2 = "
                UPDATE tbmulta
                SET etapa = 'NÃO DESCONTADO'
                WHERE idtbmulta = :idmulta
            ";

            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute([':idmulta' => $idmulta]);

        } else {
            $sql2 = "
                UPDATE tbmulta
                SET etapa = 'NÃO DESCONTADO'
                WHERE placa = :placa
                  AND autoinfracao = :autoinfra
            ";

            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute([
                ':placa' => $placa,
                ':autoinfra' => $autoinfra
            ]);
        }

        $datahora = $hoje;
        $acao = "Atualizou multa-$autoinfra-DP";
        $tipo = 'multa';

        $logresult = enviarlognovo(
            $datahora,
            $acao,
            $matcond,
            $mat_autor,
            $tipo,
            $placa
        );
        ?>
        <!DOCTYPE html>
        <html lang="pt-br">
        <head>
            <meta charset="UTF-8">
            <title>Processando...</title>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        </head>
        <body>
            <script>
                Swal.fire({
                    title: 'Não Descontado!',
                    html: `Multa não será descontada!<br>
                        Auto de Infração: <?= htmlspecialchars($autoinfra, ENT_QUOTES, 'UTF-8'); ?><br>
                        Placa: <?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8'); ?>`,
                    icon: 'warning',
                    confirmButtonText: 'OK',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '../multa/multasdp.php';
                    }
                });
            </script>
        </body>
        </html>
        <?php
        exit;

    } elseif ($dif1 == 'sim') {

        $sqlaux = "
            SELECT status
            FROM tbmovidatramite
            WHERE idtbmovidatramite = :id
        ";

        $stmtaux = $conn->prepare($sqlaux);
        $stmtaux->execute([':id' => $id]);

        $rowaux = $stmtaux->fetch();

        if (!$rowaux) {
            throw new Exception("Status da multa não encontrado.");
        }

        $status = $rowaux['status'];

        if ($status > 3) {
            $novoStatus = 5;
        } else {
            $novoStatus = 3;
        }

        $sql = "
            UPDATE tbmovidatramite
            SET descontocol = 'sim',
                tdp = 'DP Finalizado',
                dtdesconto = NOW(),
                status = :status
            WHERE idtbmovidatramite = :id
        ";

        $stmt = $conn->prepare($sql);
        $stmt->execute([
            ':status' => $novoStatus,
            ':id' => $id
        ]);

        if ($idmulta != '') {
            $sql2 = "
                UPDATE tbmulta
                SET etapa = 'Finalizado DP'
                WHERE idtbmulta = :idmulta
            ";

            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute([':idmulta' => $idmulta]);

        } else {
            $sql2 = "
                UPDATE tbmulta
                SET etapa = 'Finalizado DP'
                WHERE placa = :placa
                  AND autoinfracao = :autoinfra
            ";

            $stmt2 = $conn->prepare($sql2);
            $stmt2->execute([
                ':placa' => $placa,
                ':autoinfra' => $autoinfra
            ]);
        }

        $datahora = $hoje;
        $acao = "Atualizou multa-$autoinfra-DP";
        $tipo = 'multa';

        $logresult = enviarlognovo(
            $datahora,
            $acao,
            $matcond,
            $mat_autor,
            $tipo,
            $placa
        );
        ?>
        <!DOCTYPE html>
        <html lang="pt-br">
        <head>
            <meta charset="UTF-8">
            <title>Processando...</title>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
        </head>
        <body>
            <script>
                Swal.fire({
                    title: 'Sucesso!',
                    html: `Desconto confirmado com sucesso!<br>
                        Auto de Infração: <?= htmlspecialchars($autoinfra, ENT_QUOTES, 'UTF-8'); ?><br>
                        Placa: <?= htmlspecialchars($placa, ENT_QUOTES, 'UTF-8'); ?>`,
                    icon: 'success',
                    confirmButtonText: 'OK',
                    allowOutsideClick: false,
                    allowEscapeKey: false
                }).then((result) => {
                    if (result.isConfirmed) {
                        window.location.href = '../multasdp.php';
                    }
                });
            </script>
        </body>
        </html>
        <?php
        exit;
    }

} catch (PDOException $e) {
    error_log("Erro PDO ao finalizar multa: " . $e->getMessage());

    die(
        "Erro PDO: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );

} catch (PDOException $e) {
    error_log("Erro PDO ao finalizar multa: " . $e->getMessage());

    die(
        "Erro PDO: " .
        htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8')
    );
}
?>

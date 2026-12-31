<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../conecta.php';

if (!($conn instanceof PDO)) {
    header('Location: ../multasfrota.php');
    exit;
}

$usuario = (string) ($_SESSION['matricula'] ?? '');
if ($usuario === '') {
    header('Location: ../../index.php');
    exit;
}
$idMov   = trim((string) ($_POST['idtbmovidatramite'] ?? ''));
$etapa   = trim((string) ($_POST['etapa1'] ?? ''));
$parecer = trim((string) ($_POST['parecer'] ?? ''));

if ($idMov === '' || $parecer === '') {
    header('Location: ../multasfrota.php');
    exit;
}

$mapaEtapa = [
    'RECIBO ENVIADO PARA O DP'       => ['Finalizado Frota', 'Validar Recibo', '', '', 2],
    'AGUARDANDO ASSINATURA CONDUTOR' => ['Imprimir Recibo DP', '', '', '', 1],
    'ABERTO'                          => ['Finalizado Frota', '', '', '', 1],
    'COLABORADOR DEMITIDO'            => ['Finalizado Frota', '', '', '', 0],
    'AGUARDANDO DESCONTO'             => ['Finalizado Frota', 'Confirmar Desconto', 'Fazer Pagamento', '', 2],
    'CONCLUÍDO'                       => ['Finalizado Frota', 'DP Finalizado', 'Finalizado Financeiro', '', 5],
    'EM ANÁLISE'                      => ['Finalizado Frota', 'Validar recibo', '', '', 2],
    'MULTA INDEVIDA'                  => ['Finalizado Frota', 'DP Finalizado', 'Finalizado Financeiro', '', 5],
    'RECUSA'                          => ['', '', '', '', 0],
    'COLABORADOR NÃO COMPARECEU'      => ['', '', '', '', 0],
    'MULTA ASSINADA'                  => ['Finalizado Frota', 'DP Finalizado', 'Finalizado Financeiro', '', 5],
    'FINALIZADO FINANCEIRO'           => ['Finalizado Frota', 'DP Finalizado', 'Finalizado Financeiro', '', 5],
];

try {
    $conn->exec("SET NAMES utf8mb4");
    $conn->beginTransaction();

    // -----------------------------------------------------------
    // 1) Carrega o trâmite
    // -----------------------------------------------------------
    $stmt = $conn->prepare("
        SELECT idmulta, placa, autoinfra, parecer
        FROM bdfrota.tbmovidatramite
        WHERE idtbmovidatramite = :id
        LIMIT 1
    ");
    $stmt->execute([':id' => $idMov]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$row) throw new RuntimeException('Trâmite não encontrado.');

    $idtbmulta    = (string) ($row['idmulta'] ?? '');
    $placa        = (string) ($row['placa'] ?? '');
    $autoinfracao = (string) ($row['autoinfra'] ?? '');
    $parecerAtual = (string) ($row['parecer'] ?? '');

    // -----------------------------------------------------------
    // 2) Atualiza etapa (opcional)
    // -----------------------------------------------------------
    if ($etapa !== '') {
        [$tramite, $tdp, $tfin, $tsup, $status] = $mapaEtapa[$etapa] ?? ['Finalizado Frota', '', '', '', 1];

        if ($idtbmulta !== '') {
            $stmt = $conn->prepare("UPDATE bdfrota.tbmulta SET etapa = :etapa WHERE idtbmulta = :id");
            $stmt->execute([':etapa' => $etapa, ':id' => $idtbmulta]);
        } else {
            $stmt = $conn->prepare("UPDATE bdfrota.tbmulta SET etapa = :etapa WHERE placa = :placa AND autoinfracao = :autoinfra");
            $stmt->execute([
                ':etapa'      => $etapa,
                ':placa'      => $placa,
                ':autoinfra'  => $autoinfracao,
            ]);
        }

        $stmt = $conn->prepare("
            UPDATE bdfrota.tbmovidatramite
            SET tramite = :tramite, tdp = :tdp, tfin = :tfin, tsup = :tsup, status = :status
            WHERE idtbmovidatramite = :id
        ");
        $stmt->execute([
            ':tramite' => $tramite,
            ':tdp'     => $tdp,
            ':tfin'    => $tfin,
            ':tsup'    => $tsup,
            ':status'  => $status,
            ':id'      => $idMov,
        ]);
    }

    // -----------------------------------------------------------
    // 3) Grava o parecer (parecer inicial ou parecer DP)
    // -----------------------------------------------------------
    if ($parecerAtual === '') {
        $stmt = $conn->prepare("
            UPDATE bdfrota.tbmovidatramite
            SET parecer = :parecer, parecerpor = :usuario
            WHERE idtbmovidatramite = :id
        ");
    } else {
        $stmt = $conn->prepare("
            UPDATE bdfrota.tbmovidatramite
            SET parecerdp = :parecer, parecerpordp = :usuario
            WHERE idtbmovidatramite = :id
        ");
    }
    $stmt->execute([
        ':parecer' => $parecer,
        ':usuario' => $usuario,
        ':id'      => $idMov,
    ]);

    $conn->commit();
    echo '<meta charset="utf-8"><script>alert("Parecer salvo com sucesso.");window.close();</script><p>Parecer salvo. Você pode fechar esta aba.</p>';
    exit;
} catch (Throwable $e) {
    if ($conn->inTransaction()) $conn->rollBack();
    error_log('parecermulta (POST): ' . $e->getMessage());
    echo '<meta charset="utf-8"><script>alert("Não foi possível salvar o parecer. Tente novamente.");window.history.back();</script>';
    exit;
}

header('Location: ../multasfrota.php');
exit;
// 
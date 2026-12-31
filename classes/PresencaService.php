<?php
require_once __DIR__ . '/../config/queries.php';

class PresencaService
{
    private $connBdPonto;

    public function __construct($connBdPonto)
    {
        $this->connBdPonto = $connBdPonto;
    }

    public function buscarUltimaPresencaDoDia($matricula, $dataReferencia = null)
    {
        $matricula = trim((string) $matricula);
        $dataReferencia = $dataReferencia ?: new DateTime('now');
        $dataHoje = $dataReferencia->format('Y-m-d');
        $dataDoDia = $dataReferencia->format('Y-m-d 00:00:00');

        if (!($this->connBdPonto instanceof PDO)) {
            return null;
        }

        $row = app_query_presence_for_day($this->connBdPonto, $matricula, $dataDoDia);
        if ($row !== null) {
            $datahoraRegistro = trim((string) $row['datahora']) !== '' ? (string) $row['datahora'] : (string) $row['data'];
            $registro = array(
                'situacau' => trim((string) $row['situacau']),
                'datahora' => $datahoraRegistro,
                'classificacao' => $this->classificarHorario($datahoraRegistro, $dataHoje),
            );
        } else {
            $registro = null;
        }

        return $registro;
    }

    private function classificarHorario($datahora, $dataHoje)
    {
        $timestampRegistro = strtotime($datahora);
        if ($timestampRegistro === false) {
            return 'sem horario';
        }

        $limiteSeisHoras = strtotime($dataHoje . ' 06:00:00');
        if ($timestampRegistro <= $limiteSeisHoras) {
            return 'antes ou igual 6h';
        }

        return 'depois de 6h';
    }
}

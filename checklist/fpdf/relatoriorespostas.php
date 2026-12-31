<?php
require_once __DIR__ . '/../../config/bootstrap.php';

require_once dirname(__DIR__, 2) . '/config/dependencies.php';
app_load_fpdf();

header("Content-type: text/html; charset=utf-8");

// Função para conectar ao banco de dados
function conectarBD() {
    return app_db('PONTO');
}

// Função para obter as respostas do formulário
function obterRespostas($id) {
    $conexao = conectarBD();

    $query = 'SELECT matricula, datahora, msgresposta FROM bdcorp.tbresultado WHERE idtbresultado = :id';
    $resultado = app_query($conexao, $query, [':id' => $id]);

    return app_fetch_assoc($resultado);
}

function obterPerguntasERespostas($matricula, $datahora) {
    $conexao = conectarBD();

    $query = "SELECT p.pergunta, r.resposta 
              FROM bdcorp.tbperguntas p
              JOIN bdcorp.tbrespostas r ON p.id = r.idpergunta
              WHERE r.matricula = :matricula AND r.datahora = :datahora";

    $resultado = app_query($conexao, $query, [':matricula' => $matricula, ':datahora' => $datahora]);

    $perguntasERespostas = array();

    while ($linha = app_fetch_assoc($resultado)) {
        $perguntasERespostas[] = $linha;
    }

    return $perguntasERespostas;
}

// Criação do PDF
class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Relatório de Respostas do Formulário', 0, 1, 'C');
        $this->Ln(10);
    }

    function ChapterTitle($num, $label) {
        $this->SetFont('Arial', 'B', 12);
        $this->Cell(0, 10, 'Pergunta ' . $num . ': ' . $label, 0, 1);
        $this->Ln(4);
    }

    function ChapterBody($body) {
        $this->SetFont('Arial', '', 12);
        $this->Write(10, $this->UTF8ToISO8859($body)); // Corrige a codificação
        $this->Ln();
    }

    function UTF8ToISO8859($text) {
        return app_utf8_to_latin1($text);
    }
}

$id = 25; // Substitua pelo seu ID de resultado

$respostas = obterRespostas($id);

if ($respostas) {
    $matricula = $respostas['matricula'];
    $datahora = $respostas['datahora'];
    $msgresposta = $respostas['msgresposta'];

    $perguntasERespostas = obterPerguntasERespostas($matricula, $datahora);

    $pdf = new PDF();
    $pdf->AddPage();

    // Título principal
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->Cell(0, 10, 'Respostas do Formulário', 0, 1, 'C');
    $pdf->Ln(10);

    // Resumo do resultado
    $pdf->SetFont('Arial', '', 12);
    $pdf->Cell(0, 10, 'Matrícula: ' . $matricula, 0, 1);
    $pdf->Cell(0, 10, 'Data e Hora: ' . $datahora, 0, 1);
    $pdf->Cell(0, 10, 'Mensagem de Resposta: ' . $msgresposta, 0, 1);
    $pdf->Ln(10);

    // Perguntas e Respostas
    foreach ($perguntasERespostas as $indice => $perguntaEResposta) {
        $pdf->ChapterTitle($indice + 1, $perguntaEResposta['pergunta']);
        $pdf->ChapterBody('Resposta: ' . $perguntaEResposta['resposta']);
    }

    $pdf->Output();
} else {
    echo "Não foram encontrados resultados para o ID especificado.";
}
?>

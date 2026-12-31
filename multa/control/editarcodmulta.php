<?php

date_default_timezone_set('America/Sao_Paulo');

include_once "../../func/log.php";
include "../../conecta2.php";

$hoje = date('Y-m-d H:i:s');

// Dados recebidos
$idtbacodmulta = $_POST['idtbacodmulta'] ?? null;
$matr_autor = $_POST['matr_autor'] ?? null;
$codigo = $_POST['codigo'] ?? null;

$descricao = $_POST['descricao'] ?? '';
$pontos = trim($_POST['pontos'] ?? '0');
$valor = $_POST['valor'] ?? '';
$infrator = $_POST['infrator'] ?? '';

$gravidade = $_POST['gravidade'] ?? '';

$valorcdesc = $_POST['valorcdesc'] ?? '';
$valorsdesc = $_POST['valorsdesc'] ?? '';
$valorjuros = $_POST['valorjuros'] ?? '';

// Não converter gravidade, descrição e infrator para Latin1.
// A conexão e as colunas utilizam UTF-8.

// Tratamento dos valores monetários
function tratarValorMonetario($valor)
{
    // Se estiver vazio ou nulo, retorna zero
    if ($valor === null || trim($valor) === '') {
        return '0.00';
    }

    // Remove prefixo R$ e espaços
    $valor = str_replace('R$', '', $valor);
    $valor = trim($valor);

    // Remove separador de milhar e converte vírgula decimal
    $valor = str_replace('.', '', $valor);
    $valor = str_replace(',', '.', $valor);

    return is_numeric($valor) ? $valor : '0.00';
}

// Aplicando tratamento monetário
$valor = tratarValorMonetario($valor);
$valorcdesc = tratarValorMonetario($valorcdesc);
$valorsdesc = tratarValorMonetario($valorsdesc);
$valorjuros = tratarValorMonetario($valorjuros);

// Garantir conexão UTF-8
$conexao->exec("SET NAMES utf8mb4");

// Atualização
$sql1 = "
    UPDATE bdfrota.tbacodmulta
    SET
        codigomulta = '$codigo',
        descricao = '$descricao',
        pontos = '$pontos',
        valor = '$valor',
        infrator = '$infrator',
        gravidade = '$gravidade',
        valorcdesc = '$valorcdesc',
        valorsdesc = '$valorsdesc',
        valorjuros = '$valorjuros'
    WHERE idtbacodmulta = '$idtbacodmulta';
";

$resultado1 = app_query($conexao, $sql1) or die(app_db_error($conexao));

// Redirecionamento
echo "
<script>
    alert('Cadastro de código de multa editado com sucesso.');
    window.location = '../listagemcodmulta.php';
</script>
";

?>
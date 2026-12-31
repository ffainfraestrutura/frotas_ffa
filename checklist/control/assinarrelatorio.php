<?php 
date_default_timezone_set('America/Sao_Paulo');
header("Content-type: text/html; charset=utf-8");

require_once __DIR__ . '/../../config/session.php';
if (empty($_SESSION['matricula']) || !isset($_SESSION['perfil'])) {
    header('Location: ../../index.php');
    exit;
}
$matr_autor = $_SESSION['matricula'];
require_once __DIR__ . '/../../func/log3.php';

require __DIR__ . '/../../conecta03.php';

$idtbvistoria = filter_var($_POST['idtbvistoria'] ?? null, FILTER_VALIDATE_INT);
if (!$idtbvistoria || $idtbvistoria < 1) { http_response_code(400); exit('Informe uma vistoria válida.'); }
$consulta = app_query($con, 'SELECT matricula, placa, datavistoria FROM bdfrota.tbvistoria WHERE idtbvistoria = ?', [$idtbvistoria]);
$vistoria = $consulta ? app_fetch_array($consulta, PDO::FETCH_ASSOC) : false;
if (!$vistoria) { http_response_code(404); exit('Vistoria não encontrada.'); }
$matricula = (string)($vistoria['matricula'] ?? '');
$placa = (string)($vistoria['placa'] ?? '');
$datavistoria = (string)($vistoria['datavistoria'] ?? '');
$hoje = date('Y-m-d H:i:s');
$hoje1= str_replace(" ", "", $hoje);
$hoje1= str_replace("-", "", $hoje1);
$hojecerto = str_replace(":", "", $hoje1);

//DEFINIÇÕES GERAIS
// Nome do diretório para salvar
$dir1 = '/docs/checklist/';
$_UP['pasta'] = __DIR__ . '/../../docs/checklist/';
if (!is_dir($_UP['pasta']) || !is_writable($_UP['pasta'])) {
    http_response_code(500);
    exit('A pasta docs/checklist precisa existir e permitir escrita pelo PHP.');
}

// Tamanho máximo do arquivo (em Bytes)
$_UP['tamanho'] = 1024 * 1024 * 32; // 32Mb
 
// Array com as extensões permitidas
$_UP['extensoes'] = array('jpg', 'jpeg', 'png', 'gif', 'pdf');
 
// Renomeia o arquivo? (Se true, o arquivo será salvo como .jpg e um nome único)
$_UP['renomeia'] = false;
 
// Array com os tipos de erros de upload do PHP
$_UP['erros'][0] = 'Não houve erro';
$_UP['erros'][1] = 'O arquivo no upload é maior do que o limite do PHP';
$_UP['erros'][2] = 'O arquivo ultrapassa o limite de tamanho especifiado no HTML';
$_UP['erros'][3] = 'O upload do arquivo foi feito parcialmente';
$_UP['erros'][4] = 'Não foi feito o upload do arquivo';

if (($_FILES['frontal']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    exit('Envie uma foto ou arquivo válido para assinar o relatório.');
}
if (is_uploaded_file($_FILES['frontal']['tmp_name'])) {
    
    // Verifica se houve algum erro com o upload. Se sim, exibe a mensagem do erro
    if ($_FILES['frontal']['error'] != 0) {
        die("Não foi possível fazer o upload, erro:<br />" . $_UP['erros'][$_FILES['frontal']['error']]);
        exit; // Para a execução do script
    }
 
    // Caso script chegue a esse ponto, não houve erro com o upload e o PHP pode continuar
 
    // Faz a verificação da extensão do arquivo
    $extensao = strtolower(pathinfo($_FILES['frontal']['name'], PATHINFO_EXTENSION));
    if (array_search($extensao, $_UP['extensoes']) === false) {
        echo "Por favor, envie arquivos com as seguintes extensões: jpg, png, pdf ou gif";
    } // Faz a verificação do tamanho do arquivo
    else if ($_UP['tamanho'] < $_FILES['frontal']['size']) {
        echo "O arquivo enviado é muito grande, envie arquivos de até 32Mb.";
    } // O arquivo passou em todas as verificações, hora de tentar movê-lo para a pasta
    else { // Primeiro verifica se deve trocar o nome do arquivo
        
        if ($_UP['renomeia'] == true) {
            // Cria um nome baseado no UNIX TIMESTAMP atual e com extensão .jpg
            $nome_final = time().'.jpg';
        } else {  // Mantém o nome original do arquivo
            $prefixo = preg_replace('/[^A-Za-z0-9_-]/', '', $matricula) ?: 'condutor';
            $nome_final = $prefixo."-".$hojecerto."-assinatura-".bin2hex(random_bytes(4)).".".$extensao;
            $foto = $dir1.$nome_final;
        }

        //Depois verifica se é possível mover o arquivo para a pasta escolhida
        if (move_uploaded_file($_FILES['frontal']['tmp_name'], $_UP['pasta'].$nome_final)) {
            
            //echo "Upload efetuado com sucesso!";
            //echo $nome_final;
            
            //control de assinado(para marcar assinar)
            $sql = 'UPDATE bdfrota.tbvistoria SET assinadocond=1, dir = ? WHERE idtbvistoria = ?';
            $resultado = app_query($con, $sql, [$foto, $idtbvistoria]) or die(app_db_error($con));
            
            //enviarlognovo($datahora, $acao, $matricula, $mat_autor, $tipo, $placa)
            $log = new Log($con);
            $acao= 'Assinou relatorio';
            $tipo = 'checklist';
            $logresult = $log->enviarlognovo($hoje, $acao, $matricula, $matr_autor, $tipo, $placa);

            $retorno = '../visualizarrelatorio.php?' . http_build_query(['idtbvistoria'=>$idtbvistoria, 'placa'=>$placa, 'datavistoria'=>$datavistoria, 'matricula'=>$matricula]);
            //print $hoje;
            print "<script language='javascript' type='text/javascript'> 
                    window.alert('Relatório assinado com sucesso.');
                    window.location=\"$retorno\";    </script>";

        } else {
            // Não foi possível fazer o upload, provavelmente a pasta está incorreta
            echo "Não foi possível enviar o arquivo, tente novamente";
            //echo $nome_final;
        }
    }
}

?>
<?php
date_default_timezone_set('America/Sao_Paulo');

// Defina o tempo de vida da sessão para 1 hora
$lifetime = 3600; // 1 hora em segundos

// Configurar os parâmetros do cookie da sessão
session_set_cookie_params($lifetime);

// Iniciar a sessão
require_once __DIR__ . '/../config/session.php';

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'] ?? '';
$perfil = $_SESSION['perfil'] ?? '';

if ($perfil === '') {
  header('Location: ../index.php');
  exit;
}

/*if ($perfil === null){
  echo"<script language='javascript' type='text/javascript'>alert('Você deve logar para ter acesso');window.location=\"../index.php\"</script>";
} /*elseif ($perfil <> '0'){
  echo"<script language='javascript' type='text/javascript'>alert('Você não tem permissão');window.location=\"../index.php\"</script>";
}*/

$_SESSION['perfil'] = $perfil;
$_SESSION['matricula'] = $matricula1;
$_SESSION['nome'] = $nome1;
$_SESSION['usuario'] = $usuariof;

$data = date('d/m/Y h:i:s');

$idtbvistoria = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
if (!$idtbvistoria || $idtbvistoria < 1) {
  http_response_code(400);
  exit('Informe uma vistoria válida para visualizar o relatório.');
}
// Os mesmos diretórios usados pelo PDF, convertidos em URLs para o navegador.
function imagemRelatorioChecklist($valor, $matricula = '')
{
  $valor = trim((string)$valor);
  $arquivo = basename(str_replace('\\', '/', $valor));
  $raiz = dirname(__DIR__);
  if ($valor !== '' && $arquivo !== '' && $arquivo !== '.' && $arquivo !== '..') {
    $pastas = ['/docs/checklist/', '/docs/', '/docs_old/', '/docs/uploads/', '/docs_old/uploads/', '/checklist/docs_old/', '/assinaturas/docs/colass/'];
    if (strpos($valor, '/docs_old/ass/') !== false) array_unshift($pastas, '/docs_old/ass/');
    foreach ($pastas as $pasta) {
      if (is_file($raiz . $pasta . $arquivo) && is_readable($raiz . $pasta . $arquivo)) {
        return $pasta . rawurlencode($arquivo);
      }
    }
    if ($matricula !== '') {
      $colass = '/assinaturas/docs/colass/' . rawurlencode($arquivo);
      if (is_file('/var/www/html' . $colass)) return $colass;
    }
    if (strpos($valor, 'https://files.painel-telecom.com/') === 0) return $valor;
  }
  if ($matricula !== '') {
    return 'https://files.painel-telecom.com/assinaturas/' . rawurlencode(trim((string)$matricula)) . '.png';
  }
  return '';
}

include"../conecta03.php";
//include_once"./func/log.php";
$consultaVistoria = $con->prepare('SELECT * FROM bdfrota.tbvistoria WHERE idtbvistoria = ?');
$consultaVistoria->execute([$idtbvistoria]);
$dadosVistoria = $consultaVistoria->fetch(PDO::FETCH_ASSOC);
if (!$dadosVistoria) {
  http_response_code(404);
  exit('Vistoria não encontrada.');
}
header("Content-type: text/html; charset=utf-8");
?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, , shrink-to-fit=no" />
  <meta name="description" content="FFA" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png"/>

  <title> Relatório de Vistoria </title>

  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="../src/css/styles.css" rel="stylesheet" />
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

  <!-- Vendor CSS
  <link href="src/vendor/select2/select2.min.css" rel="stylesheet" media="all">
  <link href="src/vendor/datepicker/daterangepicker.css" rel="stylesheet" media="all">-->

  <!-- Bootstrap core CSS 
  <link href="src/index_files/bootstrap.css" rel="stylesheet">-->

  <!-- Custom styles for this template -->
  <!--<script src="src/index_files/ie-emulation-modes-warning.js.download"></script>
  <script type='text/javascript' src='src/vendor/jquery/jquery-3.2.1.min.js'></script>
  <script type='text/javascript' src='src/vendor/jquery/jquery.min.js'></script>-->

  <!--link Material Symbols - simbolos do input-->
  <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@48,400,0,0" />

  <!--data tables - css e js-->
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  <link href="../src/css/styles.css" rel="stylesheet" />
  <script type="text/javascript" src='https://code.jquery.com/jquery-3.5.1.js'></script>
  <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.1/css/jquery.dataTables.css">
  <script type="text/javascript" charset="utf8" src="https://cdn.datatables.net/1.13.1/js/jquery.dataTables.js"></script>

  <!-- jquery e masks -->
  <script src='https://code.jquery.com/jquery-3.6.0.min.js' integrity='sha256-/xUj+3OJU5yExlq6GSYGSHk7tPXikynS7ogEvDej/m4=' crossorigin='anonymous'></script>

  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

  <style type="text/css">
    @media print{
      *{
        margin: 0;
        padding: 0;
        /*width: 2480px;
        height: 3508px;*/
      }

      p{
        font-size: 12px;
        margin-bottom: 0;
      }

      h1{
        font-size: 14px;
      }

      h6{
        font-size: 13px;
      }

      nav {
        display: none;
      }

      #noprint {
        display: none;
      }

      div#fotos>div>div>p{
        font-size: 12px;
      }

      #assinatura{
        width: 80%;
      }

      footer{
        /*display: none;*/
        color: black;
        background-color: white;
        text-align: center;
      }
    }
  </style>

</head>
<body class="sb-nav-fixed">

  <!--nav-->
  <?php //include "./menu.php"; ?>

  <div id="layoutSidenav_content">

    <main style="width: 100%;" class="mb-2">

      <div class="container-fluid px-4" style="width: 80%;">
        <div class="col-12 pt-3 text-center"> <!--d-flex align-items-center-->
          <img src="../src/images/logoredonda.png" style="width: 80px; height: 80px;">
          <h1 class="h1 text-center"> Relatório de Vistoria </h1> <!--style="margin-left: 305px;"-->
        </div>

        <h2 class="h2 pb-2 col-12 text-center"> Checklist do Veículo </h2>

        <!--http://ffasip.ddns.net:4242/frotas-teste/checklist/-->
        <form action="assinarrelatoriovist.php" method="post">
        <!-- div tabela informações do condutor-->
        <div>
        <?php        
        foreach ([$dadosVistoria] as $row) {
          $nome = ($row['nome']);
          $matricula = $row['matricula'];
          $cpf = $row['cpf'];
          $cnh = $row['cnh'];
          $categoriacnh = ($row['categoriacnh']);
          $validadecnh = $row['validadecnh'];
          $statusveic= ($row['statusveic']);

          $placa = $row['placa'];
          $modelo = ($row['modelo']);
          $anofabricacao = $row['anofabricacao'];
          $unidade = ($row['unidade']);
          //$centrocusto = ($row['centrocusto']);
          $centrocusto = ($row['centrocusto']);

          $tipo = ($row['tipo']);
          $vistoriador = ($row['vistoriador']);
          $matrvistoriador = $row['matrvistoriador'];
          $assinadovist = (int)($row['assinadovist'] ?? 0);
          $assinadocond = (int)($row['assinadocond'] ?? 0);
          $assinaturaVist = $assinadovist === 1 ? imagemRelatorioChecklist($row['dirassvist'] ?? '', $matrvistoriador) : '';
          $assinaturaCond = $assinadocond === 1 ? imagemRelatorioChecklist($row['dir'] ?? '', $matricula) : '';
          $datavistoria = $row['datavistoria'];
          $estado = strtoupper(($row['estado']));
          $avaria = $row['avaria'];
          $hodometro = $row['hodometro'];
          $niveltanque = $row['niveltanque'];
          $observacao = ($row['observacao']);

          $teto= strtoupper($row['teto']);
          $tetoesp= strtoupper($row['tetoesp']);
          $tetoesq= strtoupper($row['tetoesq']);
          $tetodir= strtoupper($row['tetodir']);
          $frente= strtoupper($row['frente']);
          $capo= strtoupper($row['capo']);
          $parabrisa= strtoupper($row['parabrisa']);
          $farolesq= strtoupper($row['farolesq']);
          $faroldir= strtoupper($row['faroldir']);
          $parachoque= strtoupper($row['parachoque']);
          $grade= strtoupper($row['grade']);
          $latesq= strtoupper($row['latesq']);
          $paralamaesq= strtoupper($row['paralamaesq']);
          $retrovesq= strtoupper($row['retrovesq']);
          $cxaresq= strtoupper($row['cxaresq']);
          $ptdiantesq= strtoupper($row['ptdiantesq']);
          $pttrasesq= strtoupper($row['pttrasesq']);
          $latdir= strtoupper($row['latdir']);
          $paralamadir= strtoupper($row['paralamadir']);
          $retrovdir = strtoupper($row['retrovdir']);
          $cxardir = strtoupper($row['cxardir']);
          $ptdiantdir = strtoupper($row['ptdiantdir']);
          $pttrasdir = strtoupper($row['pttrasdir']);
          $traseira =  strtoupper($row['traseira']);
          $lantesq = strtoupper($row['lantesq']);
          $lantdir = strtoupper($row['lantdir']);
          $tmpmala = strtoupper($row['tmpmala']);
          $parachoquet = strtoupper($row['parachoquet']);
          $itinterno = strtoupper($row['itinterno']);
          $painel = strtoupper($row['painel']);
          $som = strtoupper($row['som']);
          $bancos = strtoupper($row['bancos']);
          $ilumint = strtoupper($row['ilumint']);
          $tmpbag = strtoupper($row['tmpbag']);
          $retrovint = strtoupper($row['retrovint']);
          $tapetes = strtoupper($row['tapetes']);
          $pneus = strtoupper($row['pneus']);
          $step = strtoupper($row['step']);
          $marcapneus = strtoupper($row['marcapneus']);
          $kitstep = strtoupper($row['kitstep']);
          $calotas = strtoupper($row['calotas']);
          $bateria = strtoupper($row['bateria']);
          $safecar = strtoupper($row['safecar']);
          $limpint = strtoupper($row['limpint']);
          $limpext = strtoupper($row['limpext']);

          $datavistoria1 = explode(" ",$datavistoria);
          $datavistoria2 = explode("-",$datavistoria1[0]);
          $datavistoriareal = $datavistoria2[2] . "/" .$datavistoria2[1] . "/" .$datavistoria2[0];
          

          $validadecnhreal = '';
          $validadeISO = substr(trim((string) ($validadecnh ?? '')), 0, 10);
          $dataValidade = DateTimeImmutable::createFromFormat('!Y-m-d', $validadeISO);
          if ($dataValidade && $dataValidade->format('Y-m-d') === $validadeISO) {
            $validadecnhreal = $dataValidade->format('d/m/Y');
          }


          //tratando status do veiculo
          $sql5="SELECT status FROM bdfrota.tbastatusvel WHERE idtbastatusvel='$statusveic';";
          $resultado5 = app_query($con, $sql5) or die(app_db_error($con));
          $row5=app_fetch_array($resultado5, PDO::FETCH_BOTH);
            $statusveic = ($row5[0]);

          //tratando NAOOK
          if($frente == 'NAOOK'){
            $frente = 'NÃO OK';
          } 
          if($teto == 'NAOOK'){
            $teto = 'NÃO OK'; 
          } 

          if($latesq == 'NAOOK'){
            $latesq = 'NÃO OK';
          } 

          if($latdir == 'NAOOK'){
            $latdir = 'NÃO OK';
          } 
          if($traseira == 'NAOOK'){
            $traseira = 'NÃO OK';
          } 

          if($itinterno == 'NAOOK'){
            $itinterno = 'NÃO OK';
          } 

          if($painel == 'NAOOK'){
            $painel = 'NÃO OK';
          } 

          if($som == 'NAOOK'){
            $som = 'NÃO OK';
          } 

          if($bancos == 'NAOOK'){
            $bancos = 'NÃO OK';
          } 

          if($ilumint == 'NAOOK'){
            $ilumint = 'NÃO OK';
          } 

          if($pneus == 'NAOOK'){
            $pneus = 'NÃO OK';
          } 

          if($step == 'NAOOK'){
            $step = 'NÃO OK';
          } 

          if($kitstep == 'NAOOK'){
            $kitstep = 'NÃO OK';
          } 

          if($calotas == 'NAOOK'){
            $calotas = 'NÃO OK';
          }

        }

        print "
          <input type='hidden' name='matricula' value='$matricula'>
          <input type='hidden' name='idtbvistoria' value='$idtbvistoria'>
          <input type='hidden' name='vistoriador' value='$matricula1'>
            
          <!--div informações do condutor-->
            <div class='border-top border-dark pt-2 pb-3'>
              <h6> Informações do condutor </h6>

              <table class='table table-bordered border-dark'>
                <tr>
                  <th> Nome: </th>
                  <td> $nome </td>
                </tr>

                <tr>
                  <th> Matrícula: </th>
                  <td> $matricula </td>
                </tr>

                <tr>
                  <th> CPF: </th>
                  <td> $cpf </td>
                </tr>

                <tr>
                  <th> CNH: </th>
                  <td> $cnh </td>
                </tr>     

                <tr>
                  <th> CNH categoria: </th>
                  <td> $categoriacnh </td>
                </tr>               

                <tr>
                  <th> CNH vencimento: </th>
                  <td> $validadecnhreal </td>
                </tr>                
              </table>
            </div>";
        ?>

        <?php
        print "
        <input type='hidden' name='placa' value='$placa'>
              <!--div informações do veículo -->
              <div class='border-top border-dark pt-2 pb-3'>
                <h6> Informações do veículo </h6>

                <table class='table table-bordered border-dark'>
                  <tr>
                    <th> Placa: </th>
                    <td> $placa </td>
                  </tr>

                  <tr>
                    <th> Modelo: </th>
                    <td> $modelo </td>
                  </tr>

                  <tr>
                    <th> Status do veículo: </th>
                    <td> $statusveic </td>
                  </tr>

                  <tr>
                    <th> Unidade: </th>
                    <td> $unidade </td>
                  </tr>                 

                  
                  <tr>
                    <th> Centro Custo: </th>
                    <td> $centrocusto </td>
                  </tr>

                  <tr>
                    <th> Ano: </th>
                    <td> $anofabricacao </td>
                  <tr>
                </table>
              </div>";
        ?>

        <?php       
        if($avaria == 0){
          $avaria = 'NÃO';
        } elseif($avaria == 1){
          $avaria = 'SIM';
        }

        //TRATANDO TIPO
        $sql6="SELECT tipo FROM bdfrota.tbatipovist WHERE idtbatipovist='$tipo' ";
        $resultado6= app_query($con, $sql6) or die(app_db_error($con));
        $row6 = app_fetch_array($resultado6, PDO::FETCH_BOTH);
          $tipo= ($row6[0]);


        print "
              <input type='hidden' name='datavistoria' value='$datavistoria'>
              <!--div informações da vistoriador -->
              <div class='border-top border-dark pt-2 pb-3'>
                <h6> Informações da vistoria </h6>

                <table class='table table-bordered border-dark'>
                  <tr>
                    <th> Tipo: </th>
                    <td colspan='3'> $tipo </td>
                  </tr>

                  <tr>
                    <th> Realizada por: </th>
                    <td> $vistoriador (Matrícula: $matrvistoriador) </td>
                  </tr>
              
                  <tr>
                    <th> Data: </th>
                    <td> $datavistoriareal </td>
                  </tr>

                  <tr>
                    <th> Estado Geral: </th>
                    <td> $estado </td>
                  </tr>
                  <tr>
                    <th> Possui avaria: </th>
                    <td> $avaria </td>
                  </tr>

                  <tr>
                    <th> Hodômetro: </th>
                    <td> $hodometro </td>
                  </tr>
                  <tr>
                    <th> Nível do tanque: </th>
                    <td> $niveltanque </td>
                  </tr>

                  <tr>
                    <th> Observação: </th>
                    <td colspan='3'> $observacao </td>
                  </tr>
                </table>
              </div>";
            ?>

            <?php
        print "
              <!--div itens personalizados do checklist -->
              <div class='border-top border-dark pt-2 pb-3'>
                <h6> Itens personalizados da vistoria </h6>

                <table class='table table-bordered border-dark'>
                  <tr>
                    <th> Item: </th>
                    <th> Estado: </th>                 
                  </tr>

                  <tr>
                    <td> Teto do veículo - Estado Geral </td>
                    <td> $teto </td>
                  </tr>

                  <tr>
                    <td> Teto geral </td>
                    <td> $tetoesp </td>
                  </tr>
                  <tr>
                    <td> Coluna do teto - lado esquerdo </td>
                    <td> $tetoesq </td>
                  </tr>

                  <tr>
                    <td> Coluna do teto - lado direito </td>
                    <td> $tetodir </td>                  
                  </tr>                  

                  <tr>
                    <td> Frente do veículo - Estado Geral </td>
                    <td> $frente </td>
                  </tr>

                  <tr>
                    <td> Capô </td>
                    <td> $capo </td>
                  </tr>
                  <tr>
                    <td> Para-brisa </td>
                    <td> $parabrisa </td>
                  </tr>

                  <tr>
                    <td> Farol esquerdo </td>
                    <td> $farolesq </td>
                  </tr>
                  <tr>
                    <td> Farol direito </td>
                    <td> $faroldir </td>
                  </tr>

                  <tr>
                    <td> Para-choque dianteiro </td>
                    <td> $parachoque </td>
                  </tr>
                  
                  <tr>
                    <td> Grade frontal </td>
                    <td> $grade </td>
                  </tr><!--11itens-->

                  <tr>
                    <td> Lateral Esquerda </td>
                    <td> $latesq </td>
                  </tr>

                  <tr>
                    <td> Para-lama esquerdo </td>
                    <td> $paralamaesq </td>
                  </tr>

                  <tr>
                    <td> Retrovisor Lado Esquerdo </td>
                    <td> $retrovesq </td>
                  </tr>

                  <tr>
                    <td> Caixa de Ar Lado Esquerdo </td>
                    <td> $cxaresq </td>
                  </tr>

                  <tr>
                    <td> Porta Dianteira Esquerda </td>
                    <td> $ptdiantesq </td>
                  </tr>

                  <tr>
                    <td> Porta Traseira Esquerda </td>
                    <td> $pttrasesq </td>
                  </tr>

                  <tr>
                    <td> Lateral Direita </td>
                    <td> $latdir </td>
                  </tr>
                  
                  <tr>
                    <td> Para-lama direito </td>
                    <td> $paralamadir </td>
                  </tr>                  
                  
                  <tr>
                    <td> Retrovisor Lado Direito </td>
                    <td> $retrovdir </td>
                  </tr>                  
                  
                  <tr>
                    <td> Caixa de Ar Lado Direito </td>
                    <td> $cxardir </td>
                  </tr>                 
                  
                  <tr>
                    <td> Porta Dianteira Direita </td>
                    <td> $ptdiantdir </td>
                  </tr>                  
                  
                  <tr>
                    <td> Porta Traseira Direita </td>
                    <td> $pttrasdir </td>
                  </tr>
                
                  <tr>
                    <td> Traseira do Veículo - Estado Geral </td>
                    <td> $traseira </td>
                  </tr>

                  <tr>
                    <td> Lanterna Esquerda </td>
                    <td> $lantesq </td>
                  </tr>

                  <tr>
                    <td> Lanterna Direita </td>
                    <td> $lantdir </td>
                  </tr>

                  <tr>
                    <td> Para-choque Traseiro </td>
                    <td> $parachoquet </td>
                  </tr>
                  
                  <tr>
                    <td> Itens Internos - Estado Geral</td>
                    <td> $itinterno </td>
                  </tr>                  
                  
                  <tr>
                    <td> Painel </td>
                    <td> $painel </td>
                  </tr>                  
                  
                  <tr>
                    <td> Som </td>
                    <td> $som </td>
                  </tr>
                  
                  <tr>
                    <td> Tampa da Mala </td>
                    <td> $tmpmala </td>
                  </tr>
                  
                  <tr>
                    <td> Bancos </td>
                    <td> $bancos </td>
                  </tr>                  
                  
                  <tr>
                    <td> Iluminação Interna </td>
                    <td> $ilumint </td>
                  </tr>

                  <tr>
                    <td> Pneus </td>
                    <td> $pneus </td>
                  </tr>
                  
                  <tr>
                    <td> Tampa do Bagagito </td>
                    <td> $tmpbag </td>
                  </tr>

                  <tr>
                    <td> Step </td>
                    <td> $step </td>
                  </tr>
                  
                  <tr>
                    <td> Retrovisor interno </td>
                    <td> $retrovint </td>
                  </tr>

                  <tr>
                    <td> Marca dos Pneus </td>
                    <td> $marcapneus </td>
                  </tr>
                  
                  <tr>
                    <td> Tapetes </td>
                    <td> $tapetes </td>
                  </tr>

                  <tr>
                    <td> Kit Step </td>
                    <td> $kitstep </td>
                  </tr>
                  
                  <tr>
                    <td> Calotas </td>
                    <td> $calotas </td>
                  </tr>
                  
                  <tr>
                    <td> Marca da bateria </td>
                    <td> $bateria </td>
                  </tr>

                  <tr>
                    <td> SafeCar </td>
                    <td> $safecar </td>
                  </tr>
                  
                  <tr>
                    <td> Limpeza interna </td>
                    <td> $limpint </td>
                  </tr>

                  <tr>
                    <td> Limpeza externa </td>
                    <td> $limpext </td>
                  </tr>

                </table>
              </div>";
            ?>

          <!-- div termo de concordância 
          <div class="mt-4 pt-2 col-12 border-top border-dark" style="text-align: justify;">
            <p class="fw-bolder"> Ciente que: </p>
            <p> No exercício da função ao qual fui contratado, estou ciente de que necessitarei de deslocamento em via pública e que, para tanto, a empresa disponibilizará veículo próprio para esse fim. Declaro-me possuidor de Carteira Nacional de Habilitação (CNH), a qual se encontra em pleno vigor, e conhecedor do atual Código Nacional de Trânsito, estando ciente que as penalidades advindas de eventuais transgressões (Multas e/ou Avarias) são de minha responsabilidade, podendo a empresa efetuar descontos. </p>
            <p> Comprometo-me neste ato a zelar pelo mesmo, e responsabilizando-me por qualquer avaria ou dano causado, inclusive a terceiro, desde que devidamente comprovada a minha responsabilidade. Obrigo-me também, na hipótese de ocorrer qualquer acidente, a providenciar o Registro de Ocorrência (R.O.) junto a delegacia e prestar o auxílio necessário e pronto atendimento no caso de possível (eis) vítima (s), eximindo a empresa de problemas jurídicos que possam ocorrer, tanto criminalmente, como civilmente. Declaro estar recebendo/devolvendo (vide tipo checklist) o veículo anteriormente identificado com documento e chave nas condições descritas. </p>
          </div>-->

          <!-- div fotos -->
          <div class="mt-4 pt-2 col-12 border-top border-dark" id='fotos'>
          <?php
          $resultado4 = app_query($con, "SELECT * FROM bdfrota.tbvistoriafotos WHERE idtbvistoria = '$idtbvistoria'");
          $camposFotos = ['frontal' => 'FRONTAL', 'traseira' => 'TRASEIRA', 'painel' => 'PAINEL',
            'direita' => 'LATERAL DIREITA', 'esquerda' => 'LATERAL ESQUERDA', 'bateria' => 'BATERIA',
            'selfie' => 'SELFIE VISTORIADOR', 'cnh' => 'CNH', 'extra1' => 'EXTRA 1',
            'extra2' => 'EXTRA 2', 'extra3' => 'EXTRA 3', 'extra4' => 'EXTRA 4', 'extra5' => 'EXTRA 5'];
          echo '<h6>Fotos da vistoria:</h6>';
          $fotosExibidas = [];
          while ($foto = app_fetch_array($resultado4, PDO::FETCH_ASSOC)) {
            foreach ($camposFotos as $campo => $titulo) {
              $url = imagemRelatorioChecklist($foto[$campo] ?? '');
              if ($url === '' || isset($fotosExibidas[$campo . $url])) continue;
              $fotosExibidas[$campo . $url] = true;
              echo '<div class="col-12 column"><p class="fw-bolder mb-0">' . $titulo . '</p><img style="width:90%" src="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8') . '" alt="' . $titulo . '"></div>';
            }
          }
          if (!$fotosExibidas) echo '<p>Nenhuma foto disponível para esta vistoria.</p>';
          ?>
          </div>

          <?php foreach ([
            ['Vistoriador', $vistoriador, $matrvistoriador, $assinadovist, $assinaturaVist],
            ['Condutor', $nome, $matricula, $assinadocond, $assinaturaCond],
          ] as [$papel, $signatario, $matSignatario, $assinado, $imagemAssinatura]): ?>
          <div class="mt-5 pt-3 col-12 text-center">
            <?php if ($assinado === 1): ?>
              <?php if ($imagemAssinatura !== ''): ?>
                <img style="max-width:250px;max-height:150px" src="<?= htmlspecialchars($imagemAssinatura, ENT_QUOTES, 'UTF-8') ?>" alt="Assinatura <?= $papel ?>">
              <?php endif; ?>
              <p class="border-top border-dark">Assinado por: <?= htmlspecialchars((string)$signatario, ENT_QUOTES, 'UTF-8') ?> — Matrícula: <?= htmlspecialchars((string)$matSignatario, ENT_QUOTES, 'UTF-8') ?> (<?= $papel ?>)</p>
            <?php else: ?>
              <p class="border-top border-dark"><?= $papel ?>: <?= htmlspecialchars((string)$signatario, ENT_QUOTES, 'UTF-8') ?> — Assinatura pendente.</p>
            <?php endif; ?>
          </div>
          <?php endforeach; ?>

          <!-- div botão imprimir 
          <div class="mt-3 pt-3 col-12 text-center border-top border-dark" id="noprint">
            <button class="col-3 btn btn-success" onclick="window.print()"> Imprimir relatório </button>
          </div>-->

          <!-- div botão assinar -->
          <div class='mt-3 pt-3 row col-12 text-center border-top border-dark d-flex justify-content-evenly' id='noprint'>
            <div class="col-12 col-md-6 mt-1">
              <button class='btn btn-success'>  Assinar relatório </button>
            </div>

            <!-- div botão voltar -->
            <div class="col-12 col-md-6 mt-1 text-center">
              <?php if($perfil =='4'){
                print "<a href='https://ffa.frotas.painel-telecom.com/checklist/checklistinicio.php' class='btn btn-danger'> Voltar para página inicial </a>";
              }else{
                print"<a href='https://ffa.frotas.painel-telecom.com/checklist/condutorinicial.php' class='btn btn-danger'> Voltar para página inicial </a>";

              }
              ?>
            </div>
          </div>
        </form>
          
        </div>   
      </div>
    </main>

    <footer class="py-4 bg-light mt-auto">
      <div class="container-fluid px-4">
        <div class="flex-column align-items-center justify-content-start small">
          <?php  
            //print "<p class='text-muted mb-0'> Checklist impresso em $data. </p>";
          ?>
          <p class="text-muted mb-0">Copyright &copy; FFA Infraestrutura - Todos direitos reservados. </p>
        </div>
      </div>
    </footer>
  </div>
  </div><!--div para fechar a div que fica aberta no menu.php-->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script src="../src/js/scripts.js"></script>

<!--<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/2.8.0/Chart.min.js" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" crossorigin="anonymous"></script>-->

<script>window.jQuery || document.write('<script src="src/vendor/jquery/jquery.min.js"><\/script>')</script>

  <script type="text/javascript">
    $(document).ready(function () {
      //$('#tabela1').DataTable();

      //mascara de placa
      $('#placa').mask('AAA0U00', {
        translation: {
            'A': {
                pattern: /[A-Za-z]/
            },
            'U': {
                pattern: /[A-Za-z0-9]/
            },
        },
        onKeyPress: function (value, e, field, options) {
            // Convert to uppercase
            e.currentTarget.value = value.toUpperCase();

            // Get only valid characters
            let val = value.replace(/[^\w]/g, '');

            // Detect plate format
            let isNumeric = !isNaN(parseFloat(val[4])) && isFinite(val[4]);
            let mask = 'AAA 0U00';
            if(val.length > 4 && isNumeric) {
                mask = 'AAA-0000';
            }
            $(field).mask(mask, options);
        }
      });
    });

    /*function imprimir(){

    }*/
  </script>

</body>
</html>
<!--  -->
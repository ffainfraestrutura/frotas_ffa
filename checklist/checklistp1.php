<?php
date_default_timezone_set('America/Sao_Paulo');
require_once __DIR__ . '/../config/session.php';

if (empty($_SESSION['matricula']) || !isset($_SESSION['perfil']) || $_SESSION['perfil'] === '') {
    $_SESSION = [];
    session_destroy();
    header('Location: ../index.php');
    exit;
}

$nome1 = $_SESSION['nome'] ?? '';
$usuariof = $_SESSION['usuario'] ?? '';
$matricula1 = $_SESSION['matricula'];
$perfil = $_SESSION['perfil'];

$placaveic = $_POST['placa'] ?? '';

if(strpos($placaveic, "-") !== false){
  $placacorreta = str_replace("-", "", $placaveic);
} else {
  $placacorreta = str_replace(" ", "", $placaveic);
}

$cpf1 = $_POST['cpf1'] ?? '';
$cpf2 = $_POST['cpf'] ?? '';

$data = date('Y-m-d');

include"../conecta03.php";
//include_once"./func/log.php";
header("Content-type: text/html; charset=utf-8");

/*if(file_exists("https://files.painel-telecom.com/assinaturas//$matricula1.png") == false){
  print "
  <script language='javascript' type='text/javascript'> 
    window.alert('Você não possui assinatura cadastrada. Por favor, procure o DP.$matricula1');
    window.location=\"http://ffasip.ddns.net:4242/frotas-teste/checklist/checklistinicio.php\";    
  </script>";
}*/

// Retoma a vistoria salva no passo 1 e ainda nao concluida nas fotos.
$resultadoPendente = app_query($con,
    'SELECT idtbvistoria, matricula, datavistoria FROM bdfrota.tbvistoria WHERE placa = ? AND statusreg = 0 ORDER BY idtbvistoria DESC LIMIT 1',
    [$placacorreta]
);
$vistoriaPendente = app_fetch_array($resultadoPendente, PDO::FETCH_ASSOC);
if ($vistoriaPendente) {
    $destinoFotos = './checklistp2.php?' . http_build_query([
        'placa' => $placacorreta,
        'datavistoria' => $vistoriaPendente['datavistoria'],
        'matricula' => $vistoriaPendente['matricula'],
        'idinserido' => $vistoriaPendente['idtbvistoria'],
    ]);
    header('Location: ' . $destinoFotos);
    exit;
}

$sqla= "SELECT placa FROM bdfrota.tbveiculo WHERE placa ='".$placacorreta."'; ";
$resultadoa= app_query($con, $sqla);
$linha = app_num_rows($resultadoa);
if($linha == 0){
  echo"<script language='javascript' type='text/javascript'>alert('Placa não encontrada no sistema.');window.location=\"./checklistinicio.php\"</script>";
  exit;
}

$sqla1 = "SELECT * FROM bdfrota.tbmanprev WHERE placa ='$placacorreta'";
$resultadoa1= app_query($con, $sqla1) or die(app_db_error($con));
$linhasa1 = app_num_rows($resultadoa1);

if($linhasa1>0){
  //SELECT idtbmanprev, status, placa FROM bdfrota.tbmanprev where idtbmanprev=(select max(idtbmanprev) FROM bdfrota.tbmanprev WHERE placa ='$placacorreta')
  $sqla2= "SELECT max(idtbmanprev) FROM bdfrota.tbmanprev WHERE placa ='$placacorreta'";
  $resultadoa2= app_query($con, $sqla2) or die(app_db_error($con));
  $rowa2=app_fetch_array($resultadoa2, PDO::FETCH_BOTH);
    $maxidtbmanprev = ($rowa2[0]);//|| $statusman <> null

  $sqla3= "SELECT status FROM bdfrota.tbmanprev WHERE idtbmanprev ='$maxidtbmanprev'";
  $resultadoa3= app_query($con, $sqla3) or die(app_db_error($con));
  $rowa3=app_fetch_array($resultadoa3, PDO::FETCH_BOTH);
    $statusman = ($rowa3[0]);

  if($statusman == 'ABERTO'){
    
    echo"<script language='javascript' type='text/javascript'>alert('Veículo em manutenção. Vistoria não autorizada. Status da Manutenção: $statusman');window.location=\"./checklistinicio.php\"</script>";
  }
}

?>

<!DOCTYPE html>
<html lang="pt-br">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, , shrink-to-fit=no" />
  <meta name="description" content="FFA" />
  <meta name="author" content="FFA" />
  <link rel="icon" type="image/png" href="../src/images/favicon.png"/>

  <title> Checklist - Passo 1 </title>

  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" />
  
  <script src="https://use.fontawesome.com/releases/v6.1.0/js/all.js" crossorigin="anonymous"></script>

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

  <script src="https://code.jquery.com/jquery-3.3.1.min.js"></script>

  <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.15/jquery.mask.min.js"></script>

  <style type="text/css">
    @media only screen and (max-width: 567px) {
      input[type="date"]::-webkit-inner-spin-button,
      input[type="date"]::-webkit-calendar-picker-indicator {
          display: none;
          -webkit-appearance: none;
      }
    }
  </style>
</head>

<body class="sb-nav-fixed">

  <!--nav-->
  <?php include "./menu.php";  ?>

  <div id="layoutSidenav_content" >

    <main style="width: 100%;" class="mb-2">

      <div class="container-fluid px-4 col-sm-12">
        <h1 class="h1 pt-3 pb-2 col-12 text-center"> Vistoria do Veículo </h1>
        <!-- div form-->
        <div id='div1'>

        <?php
        
          $sql2 = 'SELECT * FROM bdfrota.tbvistoria WHERE placa = ? ORDER BY idtbvistoria DESC LIMIT 1';
          $resultado2 = app_query($con, $sql2, [$placacorreta]) or die(app_db_error($con));
          $row2 = app_fetch_array($resultado2, PDO::FETCH_BOTH);
          $idtbvistoria = (int) ($row2['idtbvistoria'] ?? 0);
          if ($row2 === false) {
            // Primeira vistoria: não há dados anteriores para preencher o formulário.
            $row2 = array_fill_keys([
                'datavistoria', 'estado', 'avaria', 'hodometro', 'documentacao', 'niveltanque',
                'teto', 'tetoesp', 'tetoesq', 'tetodir', 'frente', 'capo',
                'parabrisa', 'farolesq', 'faroldir', 'parachoque', 'grade', 'latesq',
                'paralamaesq', 'retrovesq', 'cxaresq', 'ptdiantesq', 'pttrasesq', 'latdir',
                'paralamadir', 'retrovdir', 'cxardir', 'ptdiantdir', 'pttrasdir', 'traseira',
                'lantesq', 'lantdir', 'tmpmala', 'parachoquet', 'itinterno', 'painel',
                'som', 'bancos', 'ilumint', 'tmpbag', 'retrovint', 'tapetes',
                'pneus', 'step', 'marcapneus', 'kitstep', 'calotas', 'bateria',
                'safecar', 'limpint', 'limpext', 'idnextfleet',
            ], '');
            echo '<div class="alert alert-info" role="alert">Não há vistoria anterior cadastrada para esta placa. Preencha os dados da nova vistoria.</div>';
          }
            $datavistoria=$row2['datavistoria'];
            $estado=$row2['estado'];
            $avaria=$row2['avaria'];
            $hodometro=$row2['hodometro'];
            $documentacao=$row2['documentacao'];
            $niveltanque = $row2['niveltanque'];

            $teto=$row2['teto'];
            $tetoesp=$row2['tetoesp'];
            $tetoesq=$row2['tetoesq'];
            $tetodir=$row2['tetodir'];
            $frente=$row2['frente'];
            $capo=$row2['capo'];
            $parabrisa=$row2['parabrisa'];
            $farolesq=$row2['farolesq'];
            $faroldir=$row2['faroldir'];
            $parachoque=$row2['parachoque'];
            $grade=$row2['grade'];
            $latesq=$row2['latesq'];
            $paralamaesq=$row2['paralamaesq'];
            $retrovesq=$row2['retrovesq'];
            $cxaresq=$row2['cxaresq'];
            $ptdiantesq=$row2['ptdiantesq'];
            $pttrasesq=$row2['pttrasesq'];
            $latdir=$row2['latdir'];
            $paralamadir= $row2['paralamadir'];
            $retrovdir = $row2['retrovdir'];
            $cxardir = $row2['cxardir'];
            $ptdiantdir = $row2['ptdiantdir'];
            $pttrasdir = $row2['pttrasdir'];
            $traseira =  $row2['traseira'];
            $lantesq = $row2['lantesq'];
            $lantdir = $row2['lantdir'];
            $tmpmala = $row2['tmpmala'];
            $parachoquet = $row2['parachoquet'];
            $itinterno = $row2['itinterno'];
            $painel = $row2['painel'];
            $som = $row2['som'];
            $bancos = $row2['bancos'];
            $ilumint = $row2['ilumint'];
            $tmpbag = $row2['tmpbag'];
            $retrovint = $row2['retrovint'];
            $tapetes = $row2['tapetes'];
            $pneus = $row2['pneus'];
            $step = $row2['step'];
            $marcapneus = $row2['marcapneus'];
            $kitstep = $row2['kitstep'];
            $calotas = $row2['calotas'];
            $bateria = $row2['bateria'];
            $safecar = $row2['safecar'];
            $limpint = $row2['limpint'];
            $limpext = $row2['limpext'];
            $idnextfleet = $row2['idnextfleet'];
            //$idnextfleet = '1505';

          $pdf = 'https://ffa.frotas.painel-telecom.com/checklist/nextfleet/checklist_ID_'.$idnextfleet.'_'.$placacorreta.'.pdf';

          if($avaria=='1'){
            $avaria= 'SIM';
          } elseif($avaria=='0'){
            $avaria= 'NÃO';
          }

          $sql3 = "SELECT matcond, placa, modelo, anofabr, statusvel, unidade FROM bdfrota.tbveiculo WHERE placa='$placacorreta';";
          $resultado3 = app_query($con, $sql3) or die(app_db_error($con));
          $row3 = app_fetch_array($resultado3, PDO::FETCH_ASSOC);
            $matrcond = $row3['matcond'];
            $placa = $row3['placa'];
            $idmodelo = $row3['modelo'];
            $anofabricacao = $row3['anofabr'];
            $unidade = $row3['unidade'];
            //$centrocusto = ($row3['ccusto']);
            //$codfilial= $row3['codfilial'];
            //$codempresa=$row3['codempresa'];
          
          $sql4="SELECT modelo FROM bdfrota.tbmodeloveic WHERE idtbmodeloveic='".$idmodelo."' ";
          $res4= app_query($con, $sql4) or die(app_db_error($con));
          $row4= app_fetch_array($res4, PDO::FETCH_BOTH);
            $modelo = ($row4['modelo']);

          $filial = '';
          if (!empty($codfilial) && !empty($codempresa)) {
            $sql5="SELECT * FROM bdfrota.tbfilial WHERE codfilial='$codfilial' AND codempresa='$codempresa' ";
            $res5= app_query($con, $sql5) or die(app_db_error($con));
            $row5= app_fetch_array($res5, PDO::FETCH_BOTH);
              $filial = ($row5['nome'] ?? '');
          }
          
          $d = '';
          $dd = '';
          if($cpf1=='' && $cpf2==''){
            $d = 'd-none';
          }elseif($cpf2<>''){
            $d = 'd-none';
          }else{
            $dd = 'd-none';
            
          }
          
          if(!empty($matrcond)){
            include "checlistcommatricula.php";
            
            
          }else{
            include "checlistsemmatricula.php";
            
          }
          
         
        ?>


        </div>

      </div>


    
    </main>

    <footer class="py-4 bg-light mt-auto">
      <div class="container-fluid px-4">
        <div class="d-flex align-items-center justify-content-between small">
            <div class="text-muted">Copyright &copy; FFA Infraestrutura</div>
            <!--<div>
                <a href="#">Privacy Policy</a>
                &middot;
                <a href="#">Terms &amp; Conditions</a>
            </div>-->
        </div>
      </div>
    </footer>
  </div>
  </div><!--div para fechar a div que fica aberta no menu.php-->

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
  <script src="../src/js/scripts.js"></script>

  <script>window.jQuery || document.write('<script src="src/vendor/jquery/jquery.min.js"><\/script>')</script>

  <script>
    function avancarChecklist() {
      try {
        const etapa = document.getElementById('div1');
        const formulario = document.getElementById('primeiroform');
        if (!etapa || !formulario) {
          alert('Não foi possível localizar as etapas do checklist. Recarregue a página.');
          return false;
        }
        const pendencias = new Map();
        const labels = Array.from(etapa.querySelectorAll('label'));
        etapa.querySelectorAll('[required]').forEach(function(campo) {
          if (campo.disabled || campo.type === 'hidden' || campo.closest('#cpfachar') || campo.closest('[hidden], .d-none')) return;
          const nome = campo.name || campo.id;
          if (!nome) return;
          let valido;
          if (campo.type === 'radio') {
            valido = Array.from(etapa.querySelectorAll('input[type="radio"]')).some(function(radio) {
              return radio.name === nome && radio.checked && !radio.disabled;
            });
          } else if (campo.type === 'checkbox') {
            valido = campo.checked;
          } else {
            valido = String(campo.value || '').trim() !== '' && campo.checkValidity();
          }
          if (!valido) {
            const label = labels.find(function(item) { return item.htmlFor === nome; })
              || labels.find(function(item) { return item.htmlFor === campo.id; });
            const titulo = (label ? label.textContent : campo.placeholder || nome).replace(/[*:]/g, '').trim();
            pendencias.set(nome, {titulo: titulo, campo: campo});
          }
        });
        if (pendencias.size) {
          alert('Não é possível avançar. Preencha ou selecione:\n\n' + Array.from(pendencias.values()).map(function(item) { return '• ' + item.titulo; }).join('\n'));
          const primeiro = pendencias.values().next().value.campo;
          primeiro.scrollIntoView({behavior: 'smooth', block: 'center'});
          primeiro.focus();
          return false;
        }
        // Primeiro grava a vistoria; o controle redireciona para checklistp2.php com o ID.
        HTMLFormElement.prototype.submit.call(formulario);
      } catch (erro) {
        alert('Não foi possível avançar no checklist: ' + erro.message);
      }
      return false;
    }
  </script>

  <script type="text/javascript">
    $(document).ready(function () {
      //$('#tabela1').DataTable();

      // Data da vistoria usa input type="date": o navegador controla o formato.
      $('#validadecnh').mask("00/00/0000");
      $('#validadecnh2').mask("00/00/0000");

      $(".data").mask("00/00/0000",{placeholder:"00/00/0000"});      

      $('#cnh').mask('00000000000', {reverse: true});
      //$('#cpf').mask('000.000.000-00', {reverse: true});

      $('#hodometro').mask('000000000');
      $('#niveltanque').mask('0/0');

      $('#validadecnh').mask('0000-00-00');
      $('#anofabricacao').mask('0000');

      //formatação do texto no input
      $("#categoriacnh").on("input", function(){
        $(this).val($(this).val().toUpperCase());
      });

      /*$("#unidade").on("input", function(){
        $(this).val($(this).val().toUpperCase());
      });*/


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

      /*$("#cpfachar").submit(function() {
        $("#divnome").removeClass('d-none');
        console.log('certo');
      });*/

      // quando for alterado
      $("#cpf").change(function() {      
      $("#nome").val('');
      $("#cnh").val('');
      $("#matricula").val('');
      $("#categoriacnh").val('');
      $("#validadecnh").val('');
      $("#centrocusto").val('');
      });

      $('input:radio[name="teto"]').change(function() {
        if ($(this).val() == 'ok') {        
          $("#tetonaook").attr("hidden", true);

          $("#oktetoesp").attr("required", false);
          $("#oktetoesq").attr("required", false);
          $("#oktetodir").attr("required", false);

          $("#oktetoesp").attr("checked", true);
          $("#oktetoesq").attr("checked", true);
          $("#oktetodir").attr("checked", true);

          $(this).attr("checked", true);
          
        } else if ($(this).val() == 'naook') {
          $("#tetonaook").attr("hidden", false);
          /*$('#tetonaook').css('display', 'flex');*/

          $("#oktetoesp").attr("required", true);       
          $("#oktetoesq").attr("required", true);
          $("#oktetodir").attr("required", true);

          $("#oktetoesp").attr("checked", false);
          $("#oktetoesq").attr("checked", false);
          $("#oktetodir").attr("checked", false);

          $(this).attr("checked", true);
        }
      });

      $('input:radio[name="frente"]').change(function() {
        if ($(this).val() == 'ok') {        
          $("#frentenaook").attr("hidden", true);

          $("#okcapo").attr("required", false);
          $("#okparabrisa").attr("required", false);
          $("#okfesq").attr("required", false);
          $("#okfdir").attr("required", false);
          $("#okpc").attr("required", false);
          $("#okgrade").attr("required", false);

          $(this).attr("checked", true);

          $("#okcapo").attr("checked", true);
          $("#okparabrisa").attr("checked", true);
          $("#okfesq").attr("checked", true);
          $("#okfdir").attr("checked", true);
          $("#okpc").attr("checked", true);
          $("#okgrade").attr("checked", true);
          
        } else if ($(this).val() == 'naook') {
          $("#frentenaook").attr("hidden", false);
          /*$('#tetonaook').css('display', 'flex');*/

          $("#okcapo").attr("required", true);       
          $("#okparabrisa").attr("required", true);
          $("#okfesq").attr("required", true);
          $("#okfdir").attr("required", true);
          $("#okpc").attr("required", true);
          $("#okgrade").attr("required", true);

          $("#okcapo").attr("checked", false);
          $("#okparabrisa").attr("checked", false);
          $("#okfesq").attr("checked", false);
          $("#okfdir").attr("checked", false);
          $("#okpc").attr("checked", false);
          $("#okgrade").attr("checked", false);

          $(this).attr("checked", true);
        }
      });

      $('input:radio[name="latesq"]').change(function() {
        if ($(this).val() == 'ok') {        
          $("#latesqnaook").attr("hidden", true);
          
          $("#okplesq").attr("required", false);
          $("#okrtesq").attr("required", false);
          $("#okcxesq").attr("required", false);
          $("#okpdesq").attr("required", false);
          $("#okptesq").attr("required", false);

          $("#okplesq").attr("checked", true);
          $("#okrtesq").attr("checked", true);
          $("#okcxesq").attr("checked", true);
          $("#okpdesq").attr("checked", true);
          $("#okptesq").attr("checked", true);

          $(this).attr("checked", true);
          
        } else if ($(this).val() == 'naook') {
          $("#latesqnaook").attr("hidden", false);
          /*$('#tetonaook').css('display', 'flex');*/
          
          $("#okplesq").attr("required", true);       
          $("#okrtesq").attr("required", true);
          $("#okcxesq").attr("required", true);
          $("#okpdesq").attr("required", true);
          $("#okptesq").attr("required", true);

          $("#okplesq").attr("checked", false);
          $("#okrtesq").attr("checked", false);
          $("#okcxesq").attr("checked", false);
          $("#okpdesq").attr("checked", false);
          $("#okptesq").attr("checked", false);

          $(this).attr("checked", true);
        }
      });

      $('input:radio[name="latdir"]').change(function() {
        if ($(this).val() == 'ok') {        
          $("#latdirnaook").attr("hidden", true);

          $("#okpldir").attr("required", false);
          $("#okrtdir").attr("required", false);
          $("#okcxdir").attr("required", false);
          $("#okpddir").attr("required", false);
          $("#okptdir").attr("required", false);
          
          $(this).attr("checked", true);

          $("#okpldir").attr("checked", true);
          $("#okrtdir").attr("checked", true);
          $("#okcxdir").attr("checked", true);
          $("#okpddir").attr("checked", true);
          $("#okptdir").attr("checked", true);
          
        } else if ($(this).val() == 'naook') {
          $("#latdirnaook").attr("hidden", false);
          /*$('#tetonaook').css('display', 'flex');*/
          
          $("#okpldir").attr("required", true);
          $("#okrtdir").attr("required", true);
          $("#okcxdir").attr("required", true);
          $("#okpddir").attr("required", true);
          $("#okptdir").attr("required", true);

          $("#okpldir").attr("checked", false);
          $("#okrtdir").attr("checked", false);
          $("#okcxdir").attr("checked", false);
          $("#okpddir").attr("checked", false);
          $("#okptdir").attr("checked", false);

          $(this).attr("checked", true);
        }
      });

      $('input:radio[name="traseira"]').change(function() {
        if ($(this).val() == 'ok') {        
          $("#traseiranaook").attr("hidden", true);
          
          $("#oklteq").attr("required", false);
          $("#okltdr").attr("required", false);
          $("#oktm").attr("required", false);
          $("#okpct").attr("required", false);

          $("#oklteq").attr("checked", true);
          $("#okltdr").attr("checked", true);
          $("#oktm").attr("checked", true);
          $("#okpct").attr("checked", true);

          $(this).attr("checked", true);
          
        } else if ($(this).val() == 'naook') {
          $("#traseiranaook").attr("hidden", false);
          
          $("#oklteq").attr("required", true);
          $("#okltdr").attr("required", true);
          $("#oktm").attr("required", true);
          $("#okpct").attr("required", true);

          $("#oklteq").attr("checked", false);
          $("#okltdr").attr("checked", false);
          $("#oktm").attr("checked", false);
          $("#okpct").attr("checked", false);        
          
          $(this).attr("checked", false);
        }
      });

      $('input:radio[name="itinterno"]').change(function() {
        if ($(this).val() == 'ok') {        
          $("#itinternonaook").attr("hidden", true);
          
          $("#okpainel").attr("required", false);
          $("#oksom").attr("required", false);
          $("#okbancos").attr("required", false);
          $("#okilumint").attr("required", false);
          $("#oktmpbag").attr("required", false);
          $("#okretrovint").attr("required", false);
          $("#oktapetes").attr("required", false);

          $("#okpainel").attr("checked", true);
          $("#oksom").attr("checked", true);
          $("#okbancos").attr("checked", true);
          $("#okilumint").attr("checked", true);
          $("#oktmpbag").attr("checked", true);
          $("#okretrovint").attr("checked", true);
          $("#oktapetes").attr("checked", true);

          $(this).attr("checked", true);
          
        } else if ($(this).val() == 'naook') {
          $("#itinternonaook").attr("hidden", false);
          
          $("#okpainel").attr("required", true);
          $("#oksom").attr("required", true);
          $("#okbancos").attr("required", true);
          $("#okilumint").attr("required", true);
          $("#oktmpbag").attr("required", true);
          $("#okretrovint").attr("required", true);
          $("#oktapetes").attr("required", true);

          $("#okpainel").attr("checked", false);
          $("#oksom").attr("checked", false);
          $("#okbancos").attr("checked", false);
          $("#okilumint").attr("checked", false);
          $("#oktmpbag").attr("checked", false);
          $("#okretrovint").attr("checked", false);
          $("#oktapetes").attr("checked", false);
          
          $(this).attr("checked", false);
        }
      });

      $('#tipo').change(function() {        
        if($("#tipo").val() == '2'){

          $("#statusveic").val('1');
          $("#statusveic option[value='1']").show();        
          $("#statusveic option[value!='1']").hide();

            
        } else if($("#tipo").val() == '3'){
          
          $("#statusveic").val('2');
          $("#statusveic option[value!='1']").show();
          $("#statusveic option[value='1']").hide();
          /*$("#statusveic option[value='2']").show();        
          $("#statusveic option[value!='2']").hide();*/
        }       
      });

      /*$("#primeiroform").on( "submit", function( event ) {
        $('#div1').attr('hidden', true);
        $('#div2').attr('hidden', false);
      }); */
      

    });

  </script>

</body>
</html>
<!--  -->
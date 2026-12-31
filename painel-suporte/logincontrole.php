<?php
date_default_timezone_set('America/Sao_Paulo');
$hoje = date('Y-m-d H:i:s');
require_once __DIR__ . '/../config/session.php';
include("../conecta.php");
include_once"../func/log.php";
$usuariof = $_POST['login'];
$pass = $_POST['pass'];
    $sql = "SELECT nome, matricula, perfil, pacesso, tipo, filial FROM bdcorp.tbusuario WHERE usuario = '$usuariof' AND senha = '$pass'";
    $resultado = app_query($sql) or die (app_db_error());
      if (app_num_rows($resultado)<=0)
      {
        $sql = "SELECT matricula FROM bdcorp.tbusuario WHERE usuario = '$usuariof'";
        $resultado = app_query($sql) or die (app_db_error());
        if (app_num_rows($resultado)<=0)
        {
          $sql = "SELECT idtbfuncionario FROM bdcorp.tbfuncionario where matricula = '$usuariof'";
          $resultado = app_query($sql) or die (app_db_error());
          if (app_num_rows($resultado)>=1)
          {
            $_SESSION['matricula'] = $usuariof;
            echo"<script language='javascript' type='text/javascript'>alert('PRIMEIRO ACESSO: Criar usuário');window.location=\"../cadastro.php\"</script>";
            die();
          } else 
          {
            echo"<script language='javascript' type='text/javascript'>alert('matricula não existe');window.location=\"./index.php\"</script>";
          } 
        } else
        {
          echo"<script language='javascript' type='text/javascript'>alert('Senha incorreta');window.location=\"./index.php\"</script>";
          die();
        }
      } else {

        $row = app_fetch_array($resultado);
        $pacesso = $row['pacesso'];
        if ($pacesso == 0) {
          echo"<script language='javascript' type='text/javascript'>alert('PRIMEIRO ACESSO. É necessário alterar a sua senha para acesso ao sistema.');window.location=\"../altsenha.php\"</script>";
        }
        $nome = $row['nome'];
        $matricula = $row['matricula'];
        $perfil = $row['perfil'];
        $tipo = $row['tipo'];
        $filial = $row['filial'];
        $sql = "SELECT ccusto FROM bdcorp.tbfuncionario WHERE matricula = '$matricula'";
        $resultado = app_query($sql) or die (app_db_error());
        $row = app_fetch_array($resultado);
        $ccusto = $row['ccusto'];
        if (stripos($ccusto , "claro") !== false) {
          $ccusto = 'claro';
        } 

        if (stripos($ccusto , "tim") !== false) {
            $ccusto = 'tim';
        }

        if (stripos($ccusto , "ligga") !== false) {
           $ccusto = 'ligga';
        }

        $_SESSION['filial'] = $filial;
        $_SESSION['nome'] = $nome;
        $_SESSION['usuario'] = $usuariof;
        $_SESSION['matricula'] = $matricula;
        $_SESSION['perfil'] = $perfil;
        $_SESSION['tipo']=$tipo;
        $_SESSION['ccusto']=$ccusto;
        
        if ($perfil == '0') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
          echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";

        } elseif ($perfil == '1') {
                    $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
          echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        } elseif ($perfil == '2') {
                    $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
          echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        } elseif ($perfil == '3') {
                    $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
          echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        } elseif ($perfil == '4') {
                    $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
          echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        } elseif ($perfil == '5') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');

          if($matricula=='002625'){
            echo"<script language='javascript' type='text/javascript'>window.location=\"../gestao/relinventario.php\"</script>";

            //echo"<script language='javascript' type='text/javascript'>window.location=\"http://ffasip.ddns.net:4545/frotas/gestao/relinventario.php\"</script>";
          }else{
            echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
          }
          
        } elseif ($perfil == '6') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');

          if ($ccusto == 'tim') {
            echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
          } elseif ($ccusto == 'claro') {
             echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
          } elseif ($ccusto == 'ligga') {
             echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
          } else { echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
          }

          
        }elseif ($perfil == '7') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
           echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        }elseif ($perfil == '8') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
           echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        } elseif ($perfil == '10') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
           echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        }elseif ($perfil == '11') {
                    $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
           echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        }elseif ($perfil == '12') {
          $datahora = $hoje;
          $acao = 'logou no suporte';
          $flag = '0';
          $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
           echo"<script language='javascript' type='text/javascript'>window.location=\"./addnovosup.php\"</script>";
        }  else {
                  $datahora = $hoje;
        $acao = 'erro login';
        $flag = '0';
        $logresult = enviarlog($datahora, $acao, $flag, $matricula, '', '', '');
        echo"<script language='javascript' type='text/javascript'>alert('Erro no perfil do usuário');window.location=\"./index.php\"</script>";
        }


        }
?>

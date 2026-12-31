<form method='post' action='./control/checklistp1-manual.php'  enctype='multipart/form-data' id='primeiroform'>

<?php
require_once __DIR__ . '/../config/bootstrap.php';

$sql4="SELECT nome, cpf, ccusto FROM bdcorp.tbfuncionario WHERE matricula='$matrcond'; ";
$resultado4 = app_query($con, $sql4) or die(app_db_error($con));
$row4 = app_fetch_array($resultado4, PDO::FETCH_ASSOC);
  $condutor = $row4['nome'];
  $cpf2 = $row4['cpf'];
  $ccusto = ($row4['ccusto']);

$sql5="SELECT numcnh, validade, categoria FROM bdfrota.tbcnh WHERE matricula='$matrcond'; ";
$resultado5 = app_query($con, $sql5) or die(app_db_error($con));
$row5 = app_fetch_array($resultado5, PDO::FETCH_ASSOC);
  $cnh = $row5['numcnh'] ?? '';
  $validade = $row5['validade'] ?? '';
  $categoria = $row5['categoria'] ?? '';

$validadeISO = substr((string) $validade, 0, 10);
$dataValidade = DateTimeImmutable::createFromFormat('!Y-m-d', $validadeISO);
$validade1f = $dataValidade && $dataValidade->format('Y-m-d') === $validadeISO
  ? $dataValidade->format('d/m/Y') : '';

if ($row5 === false) {
  echo '<div class="alert alert-info" role="alert">CNH não cadastrada para este condutor. Preencha a CNH, a categoria e a validade para continuar.</div>';
}

print "
  <!--div informações do condutor-->    
  <div class='mt-4 border-top border-dark pt-2'>
    <h6> Informações do condutor </h6>

    <!--div cpf-->
    <div class='row mt-2 col-12'>
      <input type='hidden' name='placa' value='$placacorreta'>
          
      <label class='col-3 col-form-label' for='cpf'> CPF:<span style='color: red;'>*</span> </label>
      <div class='col-7'>
        <input type='text' name='cpf' id='cpf' class='form-control' placeholder='CPF do Condutor' required value='$cpf2'>
      </div>
    </div>

    <!--div nome--> 
    <div class='row mt-2 col-12'>
      <label class='col-2 col-form-label' for='nome'> Nome:<span style='color: red;'>*</span> </label>
      <div class='col-10'>
        <input type='text' name='nome' id='nome' class='form-control' placeholder='Nome do Condutor' required value='$condutor'>
      </div>
    </div>

    <!--div matricula-->
    <div class='row mt-2 col-12'>
      <label class='col-3 col-form-label' for='matricula'> Matrícula:<span style='color: red;'>*</span> </label>
      <div class='col-9'>
        <input type='text' name='matricula' id='matricula' class='form-control' placeholder='Matricula do Condutor' required value='$matrcond'>
      </div>
    </div>                

    <!--div numero cnh-->
    <div class='row mt-2 col-12'>
      <label class='col-3 col-form-label' for='cnh'> CNH:<span style='color: red;'>*</span> </label>
      <div class='col-9'>
        <input type='text' name='cnh' id='cnh2' class='form-control' placeholder='CNH do Condutor' required value='$cnh'>
      </div>
    </div>

    <!--div categoria cnh-->
    <div class='row mt-2 col-12'>
      <label class='col-7 col-form-label' for='categoriacnh'> Categoria CNH:<span style='color: red;'>*</span> </label>
      <div class='col-5'>
        <input type='text' name='categoriacnh' id='categoriacnh2' class='form-control' placeholder='Categoria' required value='$categoria'>
      </div>
    </div>

    <!--div validade cnh-->
    <div class='row mt-2'>
      <label class='col-5 col-form-label' for='validadecnh'> Vencimento CNH:<span style='color: red;'>*</span> </label>
      <div class='col-6'><!--type='text' $validade1f-->
        <input type='date' name='validadecnh' id='validadecnh2' value='$validade1[0]' class='data form-control' required>
      </div>
    </div>
        

    <div class='row mt-2'>
      <label class='col-5 col-form-label' for='centrocusto'> Centro de Custo: <span style='color: red;'>*</span> </label>
      <div class='col-6'>
        <input type='text' name='centrocusto' id='centrocusto' class='form-control' placeholder='Centro Custo' required value='$ccusto'>
      </div>
    </div>                       
  </div>";

?>
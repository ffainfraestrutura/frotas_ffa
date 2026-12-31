<?php
if (!isset($conexao)) {
    include_once __DIR__ . "/../conecta2.php";
}

$matriculaAutor = trim((string)($matricula ?? ($_SESSION['matricula'] ?? '')));
?>

<div class="modal fade" id="apagaros" tabindex="-1" role="dialog" aria-labelledby="apagarosModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered modal-fullscreen-sm-down" role="document">
    <div class="modal-content border-0 shadow">
      <div class="modal-header bg-dark text-white">
        <h5 class="modal-title fw-bold" id="apagarosModalLabel">
          <i class="fas fa-trash-alt text-danger me-2"></i>Apagar Registro
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>

      <div class="p-3 p-md-4 modal-body">
        <form id="formApagarOS" method="post" action="https://ffa.frotas.painel-telecom.com/gestao/control/apagaros.php" target="_blank">
          <input type="hidden" name="idtbmanprev" id="inputform" value="">
          <input type="hidden" name="matr_autor" value="<?= htmlspecialchars($matriculaAutor, ENT_QUOTES, 'UTF-8') ?>">
          <input type="hidden" name="placa" id="inputplaca" value="">

          <div class="alert alert-warning d-flex align-items-center gap-2 py-2 px-3 small mb-3" role="alert">
            <i class="fas fa-exclamation-triangle flex-shrink-0"></i>
            <div>
              Placa selecionada: <strong id="labelPlacaApagar">—</strong>
              <span class="text-muted" id="labelIdApagar"></span>
            </div>
          </div>

          <p class="mb-2 form-label fw-semibold text-dark">
            Deseja apagar este registro de manutenção? <span class="text-danger">*</span>
          </p>

          <div class="d-flex flex-column gap-2 mb-3">
            <div class="form-check">
              <input class="form-check-input" type="radio" id="sim" name="escolha" value="1" required>
              <label class="form-check-label fw-semibold" for="sim">Sim</label>
            </div>
            <div class="form-check">
              <input class="form-check-input" type="radio" id="nao" name="escolha" value="0" required>
              <label class="form-check-label fw-semibold" for="nao">Não</label>
            </div>
          </div>

          <div class="d-flex flex-column flex-sm-row justify-content-end gap-2 mt-3">
            <button type="button" class="btn btn-outline-secondary" style="min-height: 44px;" data-bs-dismiss="modal">
              Cancelar
            </button>
            <button type="submit" class="btn btn-success fw-semibold px-4" style="min-height: 44px;">
              <i class="fas fa-check me-1"></i> Confirmar
            </button>
          </div>
        </form>
      </div>

      <div class="modal-footer justify-content-center" id="modal-includejust"></div>
    </div>
  </div>
</div>

<script>
  function popupApagarOS(idtbmanprev, placa) {
    var idVal = idtbmanprev !== undefined && idtbmanprev !== null ? String(idtbmanprev) : '';
    var placaVal = placa !== undefined && placa !== null ? String(placa) : '';
    console.log('popupApagarOS called with idtbmanprev:', idVal, 'placa:', placaVal);
    $('#inputform').val(idVal);
    $('#inputplaca').val(placaVal);

    $('#labelPlacaApagar').text(placaVal !== '' ? placaVal : '—');
    $('#labelIdApagar').text(idVal !== '' ? ' (Registro #' + idVal + ')' : '');

    $('input[name="escolha"]').prop('checked', false);
  }
</script>
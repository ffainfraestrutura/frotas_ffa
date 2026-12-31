<?php
require_once __DIR__ . '/config/bootstrap.php';
$menuAppBase = htmlspecialchars(app_url(), ENT_QUOTES, 'UTF-8');
$menuPanel4545 = htmlspecialchars(app_required_url('MENU_PANEL_4545_URL'), ENT_QUOTES, 'UTF-8');
$menuPanel4242 = htmlspecialchars(app_required_url('MENU_PANEL_4242_URL'), ENT_QUOTES, 'UTF-8');
$menuInfra = htmlspecialchars(app_required_url('MENU_INFRA_URL'), ENT_QUOTES, 'UTF-8');
$menuPatrimonio = htmlspecialchars(app_required_url('MENU_PATRIMONIO_URL'), ENT_QUOTES, 'UTF-8');
$hoje = date('Y-m-d');
$nome = htmlspecialchars((string)($_SESSION['nome'] ?? 'Usuário'), ENT_QUOTES, 'UTF-8');
?>
<style>
    /* Busca centralizada no navbar */
    .ffa-nav-search {
        width: 100%;
        max-width: 650px;
        flex: 1 1 650px;
        margin-left: auto !important;
        margin-right: auto !important;
    }

    /* Grupo da busca */
    .ffa-search-group {
        height: 44px;
        border-radius: 12px;
        overflow: hidden;
        background: #f1f3f5;
        border: 1px solid #d9dee3;
        transition: all .2s ease;
    }

    /* Ícone */
    .ffa-search-icon {
        background: #f1f3f5;
        color: #6c757d;
        border: none;
        padding-left: 15px;
    }

    /* Input */
    .ffa-search-input {
        background: #f1f3f5 !important;
        color: #212529 !important;
        border: none !important;
        box-shadow: none !important;
        font-size: 14px;
        padding-left: 5px;
    }

    .ffa-search-input::placeholder {
        color: #6c757d !important;
        opacity: 1;
    }

    /* Botão */
    .ffa-search-btn {
        background: #e2e6ea;
        color: #343a40;
        border: none;
        font-weight: 600;
        padding: 0 18px;
        transition: .2s;
    }

    .ffa-search-btn:hover {
        background: #d1d7dc;
        color: #212529;
    }

    /* Foco */
    .ffa-search-group:focus-within {
        background: #fff;
        border-color: #adb5bd;
        box-shadow: 0 0 0 3px rgba(255, 255, 255, .12);
    }

    .ffa-search-group:focus-within .ffa-search-input,
    .ffa-search-group:focus-within .ffa-search-icon {
        background: #fff !important;
    }

    /* Resultados */
    .ffa-search-results {
        position: absolute;
        top: calc(100% + 8px);
        left: 0;
        right: 0;
        z-index: 1050;
        background: #fff;
        border-radius: 12px;
        border: 1px solid #dee2e6;
        overflow: hidden;
        display: none;
    }

    .ffa-search-results.is-open {
        display: block;
    }

    .ffa-search-group-title {
        font-size: 0.7rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        color: rgba(255, 255, 255, 0.55);
        padding: 0.45rem 0.75rem 0.2rem;
        font-weight: 700;
    }

    /* Item da busca */
    .ffa-search-item {
        width: 100%;
        border: 0;
        background: transparent;
        color: #212529;
        text-align: left;
        padding: 0.65rem 0.85rem;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.75rem;
        font-size: 0.88rem;
        cursor: pointer;
        transition: background-color .15s ease;
    }

    /* Hover e navegação pelo teclado */
    .ffa-search-item:hover,
    .ffa-search-item.is-active {
        background-color: #f1f3f5;
    }

    /* Conteúdo principal */
    .ffa-search-item-main {
        display: flex;
        flex-direction: column;
        min-width: 0;
    }

    /* Título */
    .ffa-search-item-title {
        font-weight: 600;
        color: #212529;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Subtítulo */
    .ffa-search-item-sub {
        font-size: 0.76rem;
        color: #6c757d;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    /* Badge */
    .ffa-search-badge {
        font-size: 0.68rem;
        font-weight: 600;
        padding: 0.25rem 0.55rem;
        border-radius: 6px;
        background-color: #e9ecef;
        color: #495057;
        flex-shrink: 0;
    }

    /* Mensagem vazia */
    .ffa-search-empty {
        padding: 1rem;
        font-size: 0.85rem;
        color: #6c757d;
        text-align: center;
        background-color: #fff;
    }

    /* Títulos dos grupos: Veículos / Condutores */
    .ffa-search-group-title {
        padding: 0.6rem 0.85rem 0.45rem;
        font-size: 0.75rem;
        font-weight: 700;
        color: #6c757d;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        background-color: #f8f9fa;
        border-bottom: 1px solid #e9ecef;
    }

    /* Separação entre resultados */
    .ffa-search-item+.ffa-search-item {
        border-top: 1px solid #f1f3f5;
    }

    /* Resultados */
    .ffa-search-results {
        background: #fff;
        border: 1px solid #dee2e6;
        border-radius: 12px;
        overflow: hidden;
    }
</style>
<nav class="sb-topnav navbar navbar-expand navbar-dark bg-dark ffa-topnav">
    <!-- Navbar Brand-->
    <a class="navbar-brand ps-3 ffa-brand" href="<?php echo $menuAppBase; ?>/telainicio.php" aria-label="Página inicial do sistema de frotas">
        <img class="imgicon mr-mn"
            src="<?php echo app_asset_url('images/logoredonda.png'); ?>"
            width="45" height="45" alt="Frotas">
        <span class="ffa-brand-copy"><strong>Frotas</strong><small>Gestão de frota</small></span>
    </a>
    <!-- Sidebar Toggle-->
    <button class="btn btn-link btn-sm order-1 order-lg-0 me-4 me-lg-0 ffa-sidebar-toggle" id="sidebarToggle" type="button" aria-label="Abrir ou fechar menu"><i
            class="fas fa-bars"></i></button>

    <!-- Busca rápida com prévia visual antes de confirmar -->
    <?php if (in_array($perfil, ['4', '5', '11'])): ?>
        <form class="ffa-nav-search ms-auto me-auto my-1 position-relative"
            action="<?php echo $menuAppBase; ?>/control/buscar_frota.php"
            method="post"
            autocomplete="off"
            id="formBuscaFrota">

            <input type="hidden" name="destino" id="destinoBuscaFrota" value="">
            <input type="hidden" name="chave" id="chaveBuscaFrota" value="">

            <div class="input-group ffa-search-group">
                <span class="input-group-text ffa-search-icon">
                    <i class="fas fa-search"></i>
                </span>

                <input class="form-control ffa-search-input"
                    type="search"
                    name="termo"
                    id="inputBuscaFrota"
                    placeholder="Buscar placa, veículo ou condutor..."
                    aria-label="Buscar veículo por placa ou condutor por nome ou matrícula"
                    required>

                <button class="btn ffa-search-btn" type="submit" aria-label="Buscar">
                    Buscar
                </button>
            </div>

            <div class="ffa-search-results shadow-lg"
                id="resultadosBuscaFrota"
                role="listbox"
                aria-label="Resultados encontrados">
            </div>
        </form>
    <?php endif; ?>

    <!-- Navbar-->
    <ul class="navbar-nav <?php echo in_array($perfil, ['4', '5', '11']) ? 'ms-auto ms-sm-0' : 'ms-auto'; ?> me-3 me-lg-4">
        <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle ffa-user-toggle" id="navbarDropdown" href="#" role="button" data-bs-toggle="dropdown"
                aria-expanded="false"><i class="fas fa-user-circle fa-fw"></i><span><?php echo htmlspecialchars((string) ($nome ?? 'Usuário'), ENT_QUOTES, 'UTF-8'); ?></span></a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
                <li><a class="dropdown-item"
                        href="<?php echo $menuAppBase; ?>/index.php">Logout</a>
                </li>
                <li><a class="dropdown-item"
                        href="<?php echo $menuAppBase; ?>/altsenha.php">Alterar
                        senha</a></li>
            </ul>
        </li>
    </ul>
</nav>
<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        <nav class="sb-sidenav accordion sb-sidenav-dark" id="sidenavAccordion">
            <div class="sb-sidenav-menu">
                <div class="nav">
                    <!--<a class="nav-link collapsed" href="#" data-bs-toggle="collapse" data-bs-target="#collapseLayouts" aria-expanded="false" aria-controls="collapseLayouts">
                                <div class="sb-nav-link-icon"><i class="fas fa-fw fa-chart-area"></i></div>
                                Bonificação
                                <div class="sb-sidenav-collapse-arrow"><i class="fas fa-angle-down"></i></div>
                            </a>
                            <div class="collapse" id="collapseLayouts" aria-labelledby="headingOne" data-bs-parent="#sidenavAccordion">
                                <nav class="sb-sidenav-menu-nested nav">
                                    <a class="nav-link" href="./bonificacao.php">Produção</a>
                                </nav>
                            </div>!-->

                    <?php
                    $matricula = $_SESSION['matricula'];
                    $_SESSION['matricula'] = $matricula;
                    if ($perfil == '0') {
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages000' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Memorando
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages000' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/memorando.php'>Memorando
                                    </a>
                                    </nav>
                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages00' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Solicitações
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/tecnico.php'>Pedir Cota Extra
                                    </a>
                                    <a class='nav-link' href='{$menuPanel4545}/toaqui.php'>Tô Aqui!
                                    </a>
                                </nav>
                                    
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages01' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistorias
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages01' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistp1-condutor.php'>Realizar Vistoria de Auditoria</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicial.php'>Visualizar Relatórios A Assinar</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicialtodos.php'>Visualizar Todos Relatórios</a>
                                    </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                        Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus chamados</a>
                                    </nav>
                                </div>
                                
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Documentos do veículo
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrvl.php'>CRVL</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrv.php'>CRV</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculoipva.php'>Cert IPVA</a>
                                    </nav>
                                </div>    ";
                    } elseif ($perfil == '1') {
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages000' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Memorando
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages000' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/memorando.php'>Memorando
                                    </a>
                                    </nav>
                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages00' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Solicitações
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/supervisor/retiradadesaldosup.php'>Retirada de Saldo
                                    </a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/supervisor/solicitarcotaextra.php'>Pedir Cota Extra
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/visaoforca.php'>Visão Força
                                    </a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/transferirtec.php'>Transferir Técnico
                                    </a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/toaquisup.php'>Fazer Tô Aqui!
                                    </a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/aceitetoaqui.php'>Aceitar Tô Aqui!
                                    </a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/calculorotasup.php'>Calculo de Rota
                                    </a>
                                </nav>";
                        $ccusto = $_SESSION['ccusto'];
                        $_SESSION['ccusto'] = $ccusto;
                        if ($ccusto == 'tim') {
                            print "<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atividadecomplementartimsup.php'>Atividade Complementar
                                        </a>
                                    </nav>";
                        } elseif ($ccusto == 'claro') {

                            print "<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atividadecomplementarclarosup.php'>Atividade Complementar
                                        </a>
                                    </nav>";
                        } elseif ($ccusto == 'ligga') {

                            print "<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atividadecomplementarliggasup.php'>Atividade Complementar
                                        </a>
                                    </nav>";
                        }

                        print "</div>

                                
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Relatórios
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>

                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmoscotaind-rel.php'>Relatório Deslocamento
                                    </a>
                                    </nav>-->
                                
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual-sup.php'>Rel. Saldo Semanal
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga-sup.php'>Rel. Deslocamento Fora de Escala
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxhora-sup.php'>Rel. Deslocamento Fora do Horário
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas-sup.php'>Rel. Cotas Extras Aprovadas
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                                    </nav>->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-endaniel.php'>Endereços Casa Aniel
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-descontadaac.php'>Relatório Cotas Extra Indevidas Aceitas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-ofensores-gpsxos.php'>Relatório Rotas GPS x OS
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaqui.php'>Rel Tô Aqui!
                                    </a>
                                    </nav> <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaquisup.php'>Rel Tô Aqui! Sup
                                    </a>
                                    </nav>  <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/rel-log.php'>Relatório de Log
                                    </a>
                                    </nav> 
                                    
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-memorando.php'>Relatório Memorando Aceitas
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorioremanejamento.php'>Relatório de remanejamento
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas
                                    </a>
                                    </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus chamados</a>
                                    </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages04' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistorias
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages04' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistp1-condutor.php'>Realizar Vistoria de Auditoria</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicial.php'>Visualizar Relatórios A Assinar</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicialtodos.php'>Visualizar Todos Relatórios</a>
                                    </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages05' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Documentos do veículo
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages05' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrvl.php'>CRVL</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrv.php'>CRV</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculoipva.php'>Cert IPVA</a>
                                    </nav>
                                </div>";
                    } elseif ($perfil == '2') {
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages000' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Memorando
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages000' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/memorando.php'>Memorando
                                    </a>
                                    </nav>
                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages00' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Solicitações
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/visaoforcacoord.php'>Visão Força
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/coordenador/retiradadesaldo.php'>Retirada de Saldo
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/coordenador/status-saldo-combustivel.php'>Aprovar Cotas Extras
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/coordenador/solicitarcotaextra.php'>Solicitar Cota Extra
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/coordenador/solicitarorcamentocomplementar.php'>Solicitar Orçamento Complementar
                                    </a>
                                    </nav>
                                                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatoriodescontousoindevido.php'>Avaliação de Desconto por Uso Indevido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/coordenador/previsaomanutencao.php'>Previsão de Manutenção
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/transferirfuncionario.php' 
                                       title='Puxe supervisores para sua força e verifique seus coordenadores' 
                                       data-bs-toggle='tooltip' 
                                       data-bs-placement='right'>Transferir Supervisor
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gerenciar-equipe-coord.php' 
                                       title='Gerencie supervisores e técnicos puxando para sua força aqui' 
                                       data-bs-toggle='tooltip' 
                                       data-bs-placement='right'>Gerenciar Equipe</a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescalatecnicos.php' 
                                       title='Gerencie a Escala de técnicos da sua força aqui' 
                                       data-bs-toggle='tooltip' 
                                       data-bs-placement='right'>Gerenciar Escala</a>
                                    </nav> 
                                            <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescalatecnicosferiado.php' 
                                       title='Gerencie a Escala de Feriado de técnicos da sua força aqui' 
                                       data-bs-toggle='tooltip' 
                                       data-bs-placement='right'>Gerenciar Escala Feriado</a>
                                    </nav>                                              
                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Relatórios
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmoscotaind-rel.php'>Relatório Deslocamento
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmproj-kmos.php'>Orçamento Semanal
                                    </a>
                                    </nav>
                                    
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmsem.php'>KMs Semanais
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmshodometro.php'>Rel. Hodometros</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-rssem.php'>Gastos Semanais
                                    </a>
                                    </nav>-->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual.php'>Rel. Rel. Saldo Semanal
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldodiario.php'>Rel. Saldo Diário
                                    </a>
                                    </nav><nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-saldo-supxcoord.php'>Rel. Rel. Saldo do Sup por Período
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga.php'>Rel. Deslocamento Fora de Escala
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxhora.php'>Rel. Deslocamento Fora do Horário
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas.php'>Rel. Cotas Extras Aprovadas
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                                    </nav>->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-endaniel.php'>Endereços Casa Aniel
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-descontadaac.php'>Relatório Cotas Extra Indevidas Aceitas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-ofensores-gpsxos.php'>Relatório Rotas GPS x OS
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaqui.php'>Rel Tô Aqui!
                                    </a>
                                    </nav> <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaquisup.php'>Rel Tô Aqui! Sup
                                    </a>
                                    </nav>  <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/rel-log.php'>Relatório de Log
                                    </a>
                                    </nav> 
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-memorando.php'>Relatório Memorando Aceitas
                                    </a>
                                    </nav>
                                                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorioremanejamento.php'>Relatório de remanejamento
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/ranking-uso-indevido.php'>Relatório de Ranking Uso Indevido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorio-uso-indevido.php'>Relatório de Uso Indevido por Tempo Decorrido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas
                                    </a>
                                    </nav>      
                                </div>
                        

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus chamados</a>
                                    </nav>
                                </div>



                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages04' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistorias
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages04' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistp1-condutor.php'>Realizar Vistoria de Auditoria</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicial.php'>Visualizar Relatórios A Assinar</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicialtodos.php'>Visualizar Todos Relatórios</a>
                                    </nav>
                                </div> 
                                
                            <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages05' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Documentos do veículo
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                            </a>
                            <div class='collapse' id='collapsePages05' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                               <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrvl.php'>CRVL</a>

                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrv.php'>CRV</a>

                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculoipva.php'>Cert IPVA</a>
                                </nav>
                            </div>";
                    } elseif ($perfil == '3') {
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages00' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Painel
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerenciar-equipe-adm.php' 
                                           title='Gerencie equipes puxando coordenadores, supervisores e técnicos para força ou equipe' 
                                           data-bs-toggle='tooltip' 
                                           data-bs-placement='right'>Gerenciar Equipe
                                        </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/visaoforca.php'>Visão Força SUP
                                        </a>
                                    </nav> 

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapmat.php'>Deslocamento por Funcionário
                                        </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapccusto.php'>Deslocamento por Centro De Custo
                                        </a>
                                    </nav>

                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#solicitacoesGerente' aria-expanded='false' aria-controls='solicitacoesGerente'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Solicitações
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='solicitacoesGerente' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/solicitacao_orcamento_diretor.php'>Solicitação Orçamento Diretor</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/aprovarcota.php'>Aprovar Cota</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/aprovarcotaescalonada.php'>Aprovar Cota Escalonada</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/aprovarorcamentocomplementar.php'>Aprovar Orçamento Complementar</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/distribuirorcamento.php'>Distribuir Orçamento</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/remanejarorcamento.php'>Remanejar Orçamento</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/visaoforca.php'>Visão Força</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/retiradadesaldo.php'>Retirada de Saldo</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/transferirfuncionario.php'>Transferir Coordenador</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerenciar_equipe.php'>Gerenciar Equipe</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerente/previsaomanutencao.php'>Previsão de Manutenção</a>
                                    </nav>
                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Relatórios
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-
                                
                                parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmproj-kmos.php'>Orçamento Semanal
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='{$menuPanel4242}/relatorio_condutores_pontos.php'>Relatório Condutores Inativos no Pontos
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatoriosaldocalculado.php'>Calculo Cota
                                    </a>
                                    </nav>
                                      <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapmat.php'>Deslocamento por Funcionário
                                        </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapccusto.php'>Deslocamento por Centro De Custo
                                        </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmoscotaind-rel.php'>Relatório Deslocamento
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmsem.php'>KMs Semanais
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-rssem.php'>Gastos Semanais
                                    </a>
                                    </nav>-->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual.php'>Rel. Saldo Semanal
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatualnovo.php'>Apuração Semanal
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldodiario.php'>Saldo Diário
                                    </a>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatoriodescontousoindevidofrota.php' target='_blank'>Relatório Desconto por Uso Indevido

                                    </nav><nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-saldo-supxcoord.php'>Rel. Saldo do Sup por Período
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga.php'>Rel. Deslocamento Fora de Escala
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxhora.php'>Rel. Deslocamento Fora do Horário
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas.php'>Rel. Cotas Extras Aprovadas
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                                    </nav>->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-endaniel.php'>Endereços Casa Aniel
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-descontadaac.php'>Relatório Cotas Extra Indevidas Aceitas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-ofensores-gpsxos.php'>Relatório Rotas GPS x OS
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaqui.php'>Rel Tô Aqui!
                                    </a>
                                    </nav> <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaquisup.php'>Rel Tô Aqui! Sup
                                    </a>
                                    </nav>  <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/rel-log.php'>Relatório de Log
                                    </a>
                                    </nav> 
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-memorando.php'>Relatório Memorando Aceitas
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorioremanejamento.php'>Relatório de remanejamento
                                    </a>
                                    </nav> 
                                     <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/ranking-uso-indevido.php'>Relatório de Ranking Uso Indevido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorio-uso-indevido.php'>Relatório de Uso Indevido por Tempo Decorrido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas
                                    </a>
                                    </nav>  
                                </div>
                                

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus Chamados</a>
                                    </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages04' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistorias
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages04' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='../checklist/checklistp1-condutor.php'>Realizar Vistoria de Auditoria</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicial.php'>Visualizar Relatórios A Assinar</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicialtodos.php'>Visualizar Todos Relatórios</a>
                                    </nav>
                                </div>
                                
                                
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages05' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Documentos do veículo
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages05' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrvl.php'>CRVL</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculocrv.php'>CRV</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/docsveiculoipva.php'>Cert IPVA</a>
                                    </nav>
                                </div>";
                    } elseif ($perfil == '4') {
                        print "

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages00' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Painel
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/aprovacaocotafrotas.php'>Aprovar Cota Coordenador
                                    </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/frotaorccoord.php'>Aprovar Orçamento Gerente e Diretor
                                    </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/orcamento.php'>Orçamento Coordenador
                                    </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/orcamentogerente.php'>Orçamento Gerente
                                    </a>
                                    </nav>
                                    
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerenciarsaldofrota.php'>Gerenciar Saldo da Frota
                                    </a>
                                    </nav>
                    

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/visaoforcafrotas.php'>Visão Força SUP
                                    </a>
                                    </nav> 

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/aprovacaocotatecfrota.php'>Aprovar Cota Técnico</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/relsaldoveiculos.php'>Inserir Saldo Veiculos
                                        </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gerenciar-equipe-adm.php' 
                                           title='Gerencie equipes puxando coordenadores, supervisores e técnicos para força ou equipe' 
                                           data-bs-toggle='tooltip' 
                                           data-bs-placement='right'>Gerenciar Equipe
                                        </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescalatecnicos.php' 
                                       title='Gerencie a Escala de técnicos da sua força aqui' 
                                       data-bs-toggle='tooltip' 
                                       data-bs-placement='right'>Gerenciar Escala</a>
                                    </nav>  
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/cotafixa.php'>Gerenciar Cotas Fixas
                                        </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listar_condutorespj.php'>Cadastrar Condutor PJ
                                        </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/relatorio_condutores_pontos.php'>Condutores x Ponto
                                        </a>
                                    </nav>
                                    ";

                        // <nav class='sb-sidenav-menu-nested nav'>
                        //     <a class='nav-link' href='".$menuAppOrigin."/fundofrota.php'>Fundo Frota - Superiores</a>
                        // </nav>

                        // <nav class='sb-sidenav-menu-nested nav'>
                        //     <a class='nav-link' href='".$menuAppOrigin."/fundofrota-tecnico.php'>Fundo Frota - Técnicos</a>
                        // </nav>

                        // <nav class='sb-sidenav-menu-nested nav'>
                        //     <a class='nav-link' href='".$menuAppOrigin."/fundofrota-extrato.php'>Fundo Frota - Extrato</a>
                        // </nav>

                        echo "</div>
                               
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Relatórios
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmproj-kmos.php'>Orçamento Semanal
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/extratoorcamentogerente.php'>Extrato Transações Gerente
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatoriosaldocalculado.php'>Calculo Cota
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmoscotaind-rel.php'>Relatório Deslocamento por OS
                                    </a>
                                    </nav>-->
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/relorcsemanalsup.php'>Rel. Orc. Semanal Sup.
                                    </a>
                                    </nav>-->
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmsem.php'>KMs Semanais
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-rssem.php'>Gastos Semanais
                                    </a>
                                    </nav>-->
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual.php'>Rel. Saldo Semanal
                                    </a>
                                    </nav>-->
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatualnovo.php'>Apuração Semanal
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-saldo-supxcoord.php'>Rel. Saldo do Sup por Período
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga.php'>Rel. Deslocamento Fora de Escala
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxhora.php'>Rel. Deslocamento Fora do Horário
                                    </a>
                                    </nav>-->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas.php'>Rel. Cotas Extras Aprovadas
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                                    </nav>-->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-endaniel.php'>Endereços Casa Aniel
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-descontadaac.php'>Relatório Cotas Extra Indevidas Aceitas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-ofensores-gpsxos.php'>Relatório Rotas GPS x OS
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaqui.php'>Rel Tô Aqui!
                                    </a>
                                    </nav> <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaquisup.php'>Rel Tô Aqui! Sup
                                    </a>
                                    </nav>  <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/rel-log.php'>Relatório de Log
                                    </a>
                                    </nav> 
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-memorando.php'>Relatório Memorando Aceitas
                                    </a>
                                    </nav>
<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatoriodescontousoindevidofrota.php' target='_blank'>Relatório Desconto por Uso Indevido
                                    </a>
                                    </nav>
                                                                        <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorioremanejamento.php'>Relatório de remanejamento
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/ranking-uso-indevido.php'>Relatório de Ranking Uso Indevido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorio-uso-indevido.php'>Relatório de Uso Indevido por Tempo Decorrido
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapmat.php'>Rel Deslocamento por Funcionário
                                        </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapccusto.php'>Rel Deslocamento por Centro De Custo
                                        </a>
                                    </nav>      
                                </div>

                               

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages07' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages07' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus Chamados</a>
                                    
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamados.php'>Chamados</a>

                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamados-periodo.php'>Chamados do dia</a>

                                        
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/relatoriochamados.php'>Relatório de Chamados</a>
                                    </nav>                            
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistoria
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistinicio.php'>Iniciar vistoria</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistmc.php'>Iniciar vistoria frota</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistinicio-manual.php'>Iniciar vistoria manual</a>
                                </nav>

                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/gerarrelatorio.php'>Relatório de Vistoria por Placa</a>
                                </nav>-->

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='{$menuPanel4545}/checklist/gerarrelatorio.php' target='_blank'>Relatório de Vistoria por Placa</a>
                                </nav>

                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/gerarrelatorioperiodo.php'>Relatório de Vistoria por Período</a>
                                </nav>-->

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='{$menuPanel4545}/checklist/gerarrelatorioperiodo.php' target='_blank'>Relatório de Vistoria por Período</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/vistoriadorpendentes.php'>Relatórios Pendentes de Assinatura</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/checklist/assinaturaspendentes.php'>Relatórios Condutores Pendentes de Assinatura</a>
                                </nav>

                                </div>

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages003' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Dano ao Patrimônio
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages003' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPatrimonio}' target='_blank'>Dano ao Patrimônio</a>
                                    </nav>                            
                                </div>-->

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages04' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Multas
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages04' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuAppBase}/multa/multasfrota.php'>Listar Multas</a>

                                        <a class='nav-link' href='https://ffasip.ddns.net:4747/assinatura-termos/login'>Acompanhar Assinaturas</a>
                                    </nav>                                

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuAppBase}/multa/cadastromulta.php'>Cadastrar Multa</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuAppBase}/multa/importarmultasnovas.php?mat=$matricula&perfil=$perfil'> Importar Multas Novas </a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuAppBase}/multa/listagemcodmulta.php'>Códigos de Multa</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuAppBase}/multa/relatoriomultasetapa.php'>Relatório Multa por Etapa</a>
                                    </nav>                           
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages06' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Gestão
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <!--<div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfornecedores.php'>Fornecedores
                                    </a>
                                    </nav>                            
                                </div>
                                <div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfiliais.php'>Filiais
                                    </a>
                                    </nav>                            
                                </div>-->
                                <div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemcondutores.php'>Condutores Ativos</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemgeralcondutores.php'>Listagem Geral de Condutores</a>
                                </nav> 

                                </div><div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemveiculos.php'>Veículos
                                    </a>
                                    </nav>                            
                                </div><div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoaberta.php'>Manutenções em Aberto</a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoconc.php'>Manutenções Concluídas</a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/previsaomanutencao.php'>Previsão de Manutenção
                                    </a>
                                </nav>         
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencao.php'>Todas Manutenções
                                    </a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/farolmanutencaopreventiva.php'>Farol Manutenção
                                    </a>
                                </nav>
                                 <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagem-formularios-conserto-pneu.php'>Borracheiro
                                    </a>
                                </nav>                                                          
                                </div>
                                    ";
                    } elseif ($perfil == '5') {
                        print "

                                <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>                         
                                </div>
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Relatórios
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmoscotaind-rel.php'>Relatório Deslocamento
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmsem.php'>KMs Semanais
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-rssem.php'>Gastos Semanais
                                    </a>
                                    </nav>-->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual.php'>Rel. Saldo Semanal
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldoatualnovo.php'>Apuração Semanal
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relsaldodiario.php'>Saldo Diário
                                    </a>
                                    </nav><nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-saldo-supxcoord.php'>Rel. Saldo do Sup por Período
                                    </a>
                                    </nav>
                                <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga.php'>Rel. Deslocamento Fora de Escala
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gpsxhora.php'>Rel. Deslocamento Fora do Horário
                                    </a>
                                    </nav>-->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas.php'>Rel. Cotas Extras Aprovadas
                                    </a>
                                    </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                                    </nav>->
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-endaniel.php'>Endereços Casa Aniel
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-descontadaac.php'>Relatório Cotas Extra Indevidas Aceitas
                                    </a>
                                    </nav>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-ofensores-gpsxos.php'>Relatório Rotas GPS x OS
                                    </a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaqui.php'>Rel Tô Aqui!
                                    </a>
                                    </nav> <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/reltoaquisup.php'>Rel Tô Aqui! Sup
                                    </a>
                                    </nav>  <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/rel-log.php'>Relatório de Log
                                    </a>
                                    </nav> 
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/detalhes-memorando.php'>Relatório Memorando Aceitas
                                    </a>
                                    </nav>
                                                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/relatorioremanejamento.php'>Relatório de remanejamento
                                    </a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas
                                    </a>
                                    </nav>
                                </div>

                                
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages07' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages07' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus Chamados</a>
                                        
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/relatoriochamados.php'>Relatório de Chamados</a>
                                    </nav>                            
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages05' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistoria
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages05' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/gerarrelatorio.php'>Relatório de Vistoria por Placa</a>
                                    </nav>-->

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPanel4545}/checklist/gerarrelatorio.php' target='_blank'>Relatório de Vistoria por Placa</a>
                                    </nav>

                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/gerarrelatorioperiodo.php'>Relatório de Vistoria por Período</a>
                                    </nav>-->

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPanel4545}/checklist/gerarrelatorioperiodo.php' target='_blank'>Relatório de Vistoria por Período</a>
                                    </nav>

                                </div>

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages003' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Dano ao Patrimônio
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages003' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPatrimonio}' target='_blank'>Dano ao Patrimônio</a>
                                    </nav>                            
                                </div>-->";

                        if ($perfil == 5) {
                            print "

                            <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Multas
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                            </a>
                            <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='.{$menuAppBase}/multa/multasfinanceiro.php'>Multas a pagar</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='{$menuAppBase}/multa/multascontroladoria.php'>Multas Controladoria</a>
                                </nav>
                            </div>";
                        }
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages06' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Gestão
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfornecedores.php'>Fornecedores</a>
                                    </nav>
                                                                 
                                    
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfiliais.php'>Filiais</a>
                                    </nav> 
                                    
                                   <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemcondutores.php'>Condutores Ativos</a>
                                </nav>-->

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemgeralcondutores.php'>Listagem Geral de Condutores</a>
                                </nav>     
                                    
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemveiculos.php'>Veículos</a>
                                    </nav>
                                    
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/relinventario.php'>Inventário de Veículos</a>
                                    </nav> 

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoaberta.php'>Manutenções em Aberto</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoconc.php'>Manutenções Concluídas</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencao.php'>Todas Manutenções</a>
                                    </nav>                            
                                </div>
                                    ";
                    } elseif ($perfil == '6') {
                        print "                           
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages01' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Rotas
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                
                                <div class='collapse' id='collapsePages01' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/atividadecomplementar.php'>Atividade Complementar
                                    </a>
                                    </nav>
                                </div>

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages07' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages07' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamados.php'>Chamados</a>
                                        
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/relatoriochamados.php'>Relatório de Chamados</a>
                                    </nav>                            
                                </div>

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistoria
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistinicio.php'>Iniciar vistoria</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/gerarrelatorio.php'>Relatório de Vistoria por Placa</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPanel4545}/checklist/gerarrelatorio.php'>Relatório de Vistoria por Placa</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/gerarrelatorioperiodo.php'>Relatório de Vistoria por Período</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPanel4545}/checklist/gerarrelatorioperiodo.php'>Relatório de Vistoria por Período</a>
                                    </nav>
                                </div>-->

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages003' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Dano ao Patrimônio
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages003' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='{$menuPatrimonio}' target='_blank'>Dano ao Patrimônio</a>
                                    </nav>                            
                                </div>-->

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages04' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Multas
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages04' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='../multas/multasfrota.php'>Listar Multas</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/cadastromulta.php'>Cadastrar Multa</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmultas.php'>Editar Multa</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemcodmulta.php'>Códigos de Multa</a>
                                    </nav>
                                </div>-->

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages05' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Outras Multas
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages05' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmultas.php'>Listagem de Multas
                                    </a>
                                    </nav>                            
                                </div>
                                <div class='collapse' id='collapsePages05' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/cadastromulta.php'>Cadastro de Multa
                                    </a>
                                    </nav>                            
                                </div>-->

                                <!--<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages06' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Gestão
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                 <!--<div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                               <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfornecedores.php'>Fornecedores
                                    </a>
                                    </nav>                            
                                </div>
                                <div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfiliais.php'>Filiais
                                    </a>
                                    </nav>                            
                                </div>-->
                                <div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemcondutores.php'>Condutores Ativos</a>
                                </nav>

                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemgeralcondutores.php'>Listagem Geral de Condutores</a>
                                </nav>                            
                                </div><div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemveiculos.php'>Veículos
                                    </a>
                                    </nav>                            
                                </div><div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoaberta.php'>Manutenções em Aberto</a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoconc.php'>Manutenções Concluídas</a>
                                </nav>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencao.php'>Todas Manutenções
                                    </a>
                                    </nav>                            
                                </div>-->";
                    } elseif ($perfil == '7') {
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages01' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Vistorias
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages01' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/checklistp1-condutor.php'>Realizar Vistoria de Auditoria</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicial.php'>Visualizar Relatórios A Assinar</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/checklist/condutorinicialtodos.php'>Visualizar Todos Relatórios</a>
                                    </nav>
                                </div>";
                    } elseif ($perfil == '10') {
                        print "

                        <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages00' aria-expanded='false' aria-controls='collapsePages'>
                            <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                            Solicitações
                            <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                        </a>
                        <div class='collapse' id='collapsePages00' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                            <nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/diretor/pedirorcamento.php'>Pedir Orçamento Extra</a>
                                <a class='nav-link' href='{$menuPanel4242}/diretor/aprovarorcamentocomplementar.php'>Aprovar Orçamento Complementar</a>
                            </nav>
                        </div>

                        <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePagesPainel' aria-expanded='false' aria-controls='collapsePages'>
                            <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                            Painel
                            <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                        </a>
                        <div class='collapse' id='collapsePagesPainel' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                            <nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/gerenciar-equipe-adm.php' 
                                   title='Gerencie equipes puxando coordenadores, supervisores e técnicos para força ou equipe' 
                                   data-bs-toggle='tooltip' 
                                   data-bs-placement='right'>Gerenciar Equipe
                                </a>
                            </nav>

                            <nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/visaoforcafrotas.php'>Visão Força SUP
                                </a>
                            </nav> 

                            <nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapmat.php'>Deslocamento por Funcionário
                                </a>
                            </nav>

                            <nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/painel-suporte/rotapccusto.php'>Deslocamento por Centro De Custo
                                </a>
                            </nav>
                        </div>

                        <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                            <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                            Relatórios
                            <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                        </a>
                        <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmproj-kmos.php'>Orçamento Semanal
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/extratoorcamentogerente.php'>Extrato Transações Gerente
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/relatoriosaldocalculado.php'>Calculo Cota
                            </a>
                            </nav>
                        <!--<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmoscotaind-rel.php'>Relatório Deslocamento por OS
                            </a>
                            </nav>-->
                        <!--<nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/relorcsemanalsup.php'>Rel. Orc. Semanal Sup.
                            </a>
                            </nav>-->
                        <!--<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmsem.php'>KMs Semanais
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-rssem.php'>Gastos Semanais
                            </a>
                            </nav>-->
                        <!--<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual.php'>Rel. Saldo Semanal
                            </a>
                            </nav>-->
                        <!--<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/relsaldoatualnovo.php'>Apuração Semanal
                            </a>
                            </nav>-->
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-saldo-supxcoord.php'>Rel. Saldo do Sup por Período
                            </a>
                            </nav>
                        <!--<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga.php'>Rel. Deslocamento Fora de Escala
                            </a>
                            </nav>
                        <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/gpsxhora.php'>Rel. Deslocamento Fora do Horário
                            </a>
                            </nav>-->
                        <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas.php'>Rel. Cotas Extras Aprovadas
                            </a>
                            </nav>
                        <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas
                            </a>
                            </nav>
                            <!--<nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                            </nav>-->
                        <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-endaniel.php'>Endereços Casa Aniel
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-descontadaac.php'>Relatório Cotas Extra Indevidas Aceitas
                            </a>
                            </nav>
                            <!--<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-ofensores-gpsxos.php'>Relatório Rotas GPS x OS
                            </a>
                            </nav>-->
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/reltoaqui.php'>Rel Tô Aqui!
                            </a>
                            </nav> <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/reltoaquisup.php'>Rel Tô Aqui! Sup
                            </a>
                            </nav>  <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/rel-log.php'>Relatório de Log
                            </a>
                            </nav> 
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/detalhes-memorando.php'>Relatório Memorando Aceitas
                            </a>
                            </nav>
<nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/relatoriodescontousoindevidofrota.php' target='_blank'>Relatório Desconto por Uso Indevido
                            </a>
                            </nav>
                                                                <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/relatorioremanejamento.php'>Relatório de remanejamento
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/ranking-uso-indevido.php'>Relatório de Ranking Uso Indevido
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/relatorio-uso-indevido.php'>Relatório de Uso Indevido por Tempo Decorrido
                            </a>
                            </nav>
                            <nav class='sb-sidenav-menu-nested nav'>
                            <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas
                            </a>
                            </nav>      
                        </div>

                        <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages07' aria-expanded='false' aria-controls='collapsePages'>
                            <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                            Chamados
                            <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                        </a>
                        <div class='collapse' id='collapsePages07' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                            <nav class='sb-sidenav-menu-nested nav'>
                                <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus Chamados</a>
                                <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamados.php'>Chamados</a>
                                <a class='nav-link' href='" . $menuAppBase . "/chamados/relatoriochamados.php'>Relatório de Chamados</a>
                            </nav>                            
                        </div>";
                    } elseif ($perfil == '11') {
                        print "
                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages02' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Relatórios
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages02' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/detalhes-kmsem.php'>KMs</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/relsaldoatual.php'>Rel. Saldo Semanal</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/detalhes-saldo-supxcoord.php'>Rel. Saldo do Sup por Período</a>
                                    </nav>
                                    
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gpsxfolga.php'>Rel. Deslocamento Fora de Escala</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gpsxhora.php'>Rel. Deslocamento Fora do Horário</a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-aprovadas.php'>Rel. Cotas Extras Aprovadas</a>
                                    </nav>
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/detalhes-cota-extra-indevidas.php'>Rel. Cotas Extras Indevidas</a>
                                    </nav>

                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/atvforatoa.php'>Atividades Fora TOA</a>
                                    </nav>-->
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/gerenciarescala_tecnicos.php'>Relatório de Escalas</a>
                                    </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Chamados
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                   <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/abrirchamado.php'>Abrir Chamado</a>
                                        <a class='nav-link' href='" . $menuAppBase . "/chamados/listagemchamadoscliente.php'>Meus chamados</a>
                                   </nav>
                                </div>

                                <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages06' aria-expanded='false' aria-controls='collapsePages'>
                                    <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                    Gestão
                                    <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                                </a>
                                    <div class='collapse' id='collapsePages06' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                    <!--<nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfornecedores.php'>Fornecedores</a>
                                    </nav>                            
                                
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemfiliais.php'>Filiais</a>
                                    </nav>-->              
                                
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemcondutores.php'>Condutores Ativos</a>
                                    </nav> 

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/listagemgeralcondutores.php'>Listagem Geral de Condutores</a>
                                    </nav>                            
                                
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemveiculos.php'>Veículos</a>
                                    </nav>                            
                                
                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/listagemmanutencaoaberta.php'>Manutenções em Aberto</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencaoconc.php'>Manutenções Concluídas</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/listagemmanutencao.php'>Todas Manutenções</a>
                                    </nav>

                                    <nav class='sb-sidenav-menu-nested nav'>
                                        <a class='nav-link' href='" . $menuAppBase . "/gestao/farolmanutencaopreventiva.php'>Farol Manutenção
                                        </a>
                                    </nav>                            
                                </div>
                            ";
                    }
                    if ($perfil == 12) {
                        print"<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages03' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Multas
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                            </a>
                            <div class='collapse' id='collapsePages03' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='{$menuAppBase}/multa/multasdp.php'>Listar Multas</a>
                                    <a class='nav-link' href='{$menuAppBase}/multa/relatoriomultasetapa.php'>Relatorio de Multas por Etapa</a>
                                </nav>
                            </div>
                            <a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages04' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Desconto Por Uso Indevido
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                            </a>
                            <div class='collapse' id='collapsePages04' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='{$menuAppBase}/multa/relatoriodescontousoindevidodp.php'>Listar Descontos</a>
                                </nav>  
                            </div>";
                    }
                    print "<a class='nav-link collapsed' href='#' data-bs-toggle='collapse' data-bs-target='#collapsePages100' aria-expanded='false' aria-controls='collapsePages'>
                                <div class='sb-nav-link-icon'><i class='fas fa-columns'></i></div>
                                Ajuda
                                <div class='sb-sidenav-collapse-arrow'><i class='fas fa-angle-down'></i></div>
                            </a>
                            <div class='collapse' id='collapsePages100' aria-labelledby='headingTwo' data-bs-parent='#sidenavAccordion'>
                                <nav class='sb-sidenav-menu-nested nav'>
                                    <a class='nav-link' href='" . $menuAppBase . "/ajuda/index.php'>Manuais do sistema</a>
                                </nav>
                            </div>";
                    ?>
                </div>
            </div>
            <div class="sb-sidenav-footer ffa-sidenav-footer">
                <div class="small">Usuário:</div>
                <?php echo htmlspecialchars((string) ($nome ?? ''), ENT_QUOTES, 'UTF-8'); ?>
            </div>
        </nav>
    </div>
    <script>
        (function() {
            var menuIcons = [
                [/memorando/i, 'fa-file-signature'],
                [/solicita|pedido|cota/i, 'fa-clipboard-list'],
                [/relat[oó]rio/i, 'fa-chart-line'],
                [/vistoria/i, 'fa-clipboard-check'],
                [/chamado/i, 'fa-ticket-alt'],
                [/documento/i, 'fa-file-alt'],
                [/ajuda|manual/i, 'fa-circle-question'],
                [/cadastro|usu[aá]rio|condutor|funcion[aá]rio/i, 'fa-users'],
                [/ve[ií]culo|frota/i, 'fa-car'],
                [/abastecimento|combust[ií]vel/i, 'fa-gas-pump'],
                [/multa|infra[cç][aã]o/i, 'fa-triangle-exclamation'],
                [/manuten[cç][aã]o|oficina/i, 'fa-screwdriver-wrench'],
                [/patrim[oô]nio/i, 'fa-boxes-stacked'],
                [/rota|localiza[cç][aã]o/i, 'fa-route'],
                [/memorando/i, 'fa-file-signature']
            ];

            function iconFor(label) {
                for (var i = 0; i < menuIcons.length; i++) {
                    if (menuIcons[i][0].test(label)) return menuIcons[i][1];
                }
                return 'fa-circle';
            }
            document.querySelectorAll('#sidenavAccordion .sb-sidenav-menu > .nav > a.nav-link.collapsed').forEach(function(link) {
                var label = link.textContent.trim().toLocaleLowerCase('pt-BR');
                var icon = link.querySelector('.sb-nav-link-icon i');
                if (icon) icon.className = 'fas ' + iconFor(label);
            });
            document.querySelectorAll('#sidenavAccordion .sb-sidenav-menu-nested .nav-link').forEach(function(link) {
                if (link.querySelector('i')) return;
                var icon = document.createElement('i');
                icon.className = 'fas ' + iconFor(link.textContent.trim().toLocaleLowerCase('pt-BR')) + ' ffa-submenu-icon';
                icon.setAttribute('aria-hidden', 'true');
                link.prepend(icon);
            });
        })();
        (function() {
            const input = document.getElementById('inputBuscaFrota');
            const box = document.getElementById('resultadosBuscaFrota');
            const form = document.getElementById('formBuscaFrota');
            const destinoInput = document.getElementById('destinoBuscaFrota');
            const chaveInput = document.getElementById('chaveBuscaFrota');
            if (!input || !box || !form || !destinoInput || !chaveInput) return;

            const endpoint = form.getAttribute('action');
            let timer = null;
            let activeIdx = -1;

            function escapeHtml(str) {
                return String(str ?? '')
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;');
            }

            function fecharBox() {
                box.classList.remove('is-open');
                box.innerHTML = '';
                activeIdx = -1;
            }

            function confirmarItem(el) {
                if (!el) return;
                destinoInput.value = el.getAttribute('data-tipo') || '';
                chaveInput.value = el.getAttribute('data-chave') || '';
                input.value = el.getAttribute('data-titulo') || input.value;
                form.submit();
            }

            function renderPrevia(data) {
                const veiculos = Array.isArray(data?.veiculos) ? data.veiculos : [];
                const condutores = Array.isArray(data?.condutores) ? data.condutores : [];

                if (!veiculos.length && !condutores.length) {
                    box.innerHTML = '<div class="ffa-search-empty">Nenhum veículo ou condutor encontrado</div>';
                    box.classList.add('is-open');
                    activeIdx = -1;
                    return;
                }

                let html = '';

                if (veiculos.length) {
                    html += '<div class="ffa-search-group-title"><i class="fas fa-car me-1"></i>Veículos</div>';
                    veiculos.forEach(function(v) {
                        html += '<button type="button" class="ffa-search-item" role="option"' +
                            ' data-tipo="veiculo"' +
                            ' data-chave="' + escapeHtml(v.chave) + '"' +
                            ' data-titulo="' + escapeHtml(v.titulo) + '">' +
                            '<span class="ffa-search-item-main">' +
                            '<span class="ffa-search-item-title">' + escapeHtml(v.titulo) + '</span>' +
                            '<span class="ffa-search-item-sub">' + escapeHtml(v.subtitulo) + '</span>' +
                            '</span>' +
                            '<span class="ffa-search-badge">Veículo</span>' +
                            '</button>';
                    });
                }

                if (condutores.length) {
                    html += '<div class="ffa-search-group-title"><i class="fas fa-user me-1"></i>Condutores</div>';
                    condutores.forEach(function(c) {
                        html += '<button type="button" class="ffa-search-item" role="option"' +
                            ' data-tipo="condutor"' +
                            ' data-chave="' + escapeHtml(c.chave) + '"' +
                            ' data-titulo="' + escapeHtml(c.titulo) + '">' +
                            '<span class="ffa-search-item-main">' +
                            '<span class="ffa-search-item-title">' + escapeHtml(c.titulo) + '</span>' +
                            '<span class="ffa-search-item-sub">' + escapeHtml(c.subtitulo) + '</span>' +
                            '</span>' +
                            '<span class="ffa-search-badge">Condutor</span>' +
                            '</button>';
                    });
                }

                box.innerHTML = html;
                box.classList.add('is-open');
                activeIdx = -1;

                box.querySelectorAll('.ffa-search-item').forEach(function(btn, idx) {
                    btn.addEventListener('mouseenter', function() {
                        activeIdx = idx;
                        atualizarAtivo();
                    });
                    btn.addEventListener('click', function() {
                        confirmarItem(btn);
                    });
                });
            }

            function atualizarAtivo() {
                const items = box.querySelectorAll('.ffa-search-item');
                items.forEach(function(el, idx) {
                    el.classList.toggle('is-active', idx === activeIdx);
                });
            }

            input.addEventListener('input', function() {
                destinoInput.value = '';
                chaveInput.value = '';
                const q = input.value.trim();
                clearTimeout(timer);

                if (q.length < 2) {
                    fecharBox();
                    return;
                }

                timer = setTimeout(function() {
                    fetch(endpoint + '?acao=sugestoes&q=' + encodeURIComponent(q), {
                            credentials: 'same-origin'
                        })
                        .then(function(r) {
                            return r.ok ? r.json() : {
                                veiculos: [],
                                condutores: []
                            };
                        })
                        .then(renderPrevia)
                        .catch(fecharBox);
                }, 180);
            });

            input.addEventListener('keydown', function(e) {
                const items = box.querySelectorAll('.ffa-search-item');
                if (!box.classList.contains('is-open') || !items.length) return;

                if (e.key === 'ArrowDown') {
                    e.preventDefault();
                    activeIdx = (activeIdx + 1) % items.length;
                    atualizarAtivo();
                } else if (e.key === 'ArrowUp') {
                    e.preventDefault();
                    activeIdx = (activeIdx - 1 + items.length) % items.length;
                    atualizarAtivo();
                } else if (e.key === 'Enter' && activeIdx >= 0) {
                    e.preventDefault();
                    confirmarItem(items[activeIdx]);
                } else if (e.key === 'Escape') {
                    fecharBox();
                }
            });

            document.addEventListener('click', function(e) {
                if (!form.contains(e.target)) {
                    fecharBox();
                }
            });
        })();
    </script>
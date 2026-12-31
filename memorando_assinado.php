<?php
require_once __DIR__ . '/config/dependencies.php';
app_load_fpdf();
require('./conecta.php');

$matricula = $_GET['matricula'] ?? '';
if ($matricula === '') {
    $matricula = $_POST['mattec'] ?? '';
}
if (!is_string($matricula) || trim($matricula) === '') {
    http_response_code(400);
    exit('Informe a matrícula para gerar o memorando.');
}
$matricula = trim($matricula);


// Consulta para buscar informações do funcionário e do aceite
$sql = "
    SELECT b.nome, b.cpf, a.dataaceite, b.matricula, b.codfilial, a.doc, b.dtadmissao
    FROM bdcorp.tbfuncionario b
    LEFT JOIN bdfrota.tbmemorando a ON a.matricula = b.matricula
    WHERE b.matricula = :matricula
";
$resultado = app_query($sql, [':matricula' => $matricula]) or die(app_db_error());
$row = app_fetch_array($resultado);
if (!$row) {
    http_response_code(404);
    exit('Colaborador não encontrado para gerar o memorando.');
}

// Atribuindo variáveis a partir da consulta
$nome = mb_convert_encoding((string) $row[0], 'UTF-8', 'ISO-8859-1');
$cpf = $row[1];
$dataAceite = $row[2];
$matricula = $row[3];
$codempresa = $row[4];
$docactec = $row[5];
$dtadmissao = $row[6];
$dataAdmissao = substr((string) $dtadmissao, 0, 10);
$data = DateTimeImmutable::createFromFormat('!Y-m-d', $dataAdmissao);
$dtadf = $data && $data->format('Y-m-d') === $dataAdmissao ? $data->format('d/m/Y') : '';

// A filial pode não estar cadastrada; nesse caso, o memorando segue sem CNPJ.
$sql = 'SELECT cnpj FROM bdcorp.tbfilial WHERE idtbfilial = :filial';
$resultado = app_query($sql, [':filial' => $codempresa]) or die(app_db_error());
$row = app_fetch_array($resultado);
$cnpj = $row ? (string) ($row[0] ?? '') : '';

function resolveImagePath($rawPath)
{
    $rawPath = trim((string)$rawPath);
    if ($rawPath === '') {
        return '';
    }

    if (preg_match('/^https?:\/\//i', $rawPath)) {
        return $rawPath;
    }

    $normalized = str_replace('\\', '/', $rawPath);
    $withoutRoot = ltrim($normalized, '/');
    $baseDir = __DIR__;

    $candidates = array(
        $normalized,
        $baseDir . '/' . $normalized,
        $baseDir . '/../' . $normalized,
        $baseDir . '/../../' . $normalized,
        $baseDir . '/../../../' . $normalized,
        $baseDir . '/' . $withoutRoot,
        $baseDir . '/../' . $withoutRoot,
        $baseDir . '/' . str_replace('../', './', $withoutRoot)
    );

    $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
    if ($ext === '') {
        $withExt = array();
        foreach ($candidates as $candidate) {
            $withExt[] = $candidate . '.jpg';
            $withExt[] = $candidate . '.jpeg';
            $withExt[] = $candidate . '.png';
        }
        $candidates = array_merge($candidates, $withExt);
    }

    foreach ($candidates as $candidate) {
        if (@is_file($candidate) && @is_readable($candidate)) {
            $info = @getimagesize($candidate);
            if ($info !== false && isset($info['mime'])) {
                if ($info['mime'] === 'image/jpeg' || $info['mime'] === 'image/png') {
                    return $candidate;
                }
            }
        }
    }

    return '';
}

// Converte textos UTF-8 para a codificacao esperada pelo FPDF classico (ISO-8859-1).
function pdfText($text)
{
    $text = (string)$text;
    $converted = iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);
    return ($converted === false) ? $text : $converted;
}

// Classe personalizada para o PDF
class PDF extends FPDF
{
    function Header()
    {
        $this->Image('./src/images/logoredonda.png', 10, 6, 20);
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 10, pdfText('POLÍTICA DE USO DE VEÍCULOS DA FROTA'), 0, 1, 'C');
        $this->Ln(10);
    }

    function Footer()
    {
        $this->SetY(-30);
        $this->SetFont('Arial', 'I', 6);
        $this->Cell(0, 10, pdfText('FFA INFRAESTRUTURA E SERVIÇOS LTDA'), 0, 1, 'C');
        $this->Cell(0, 10, pdfText('Rua Tanagra, 42 - Olaria - Rio de Janeiro/RJ - CEP 21031-560 - Tel.: 021 3836-2323'), 0, 1, 'C');
        $this->Cell(0, 10, pdfText('www.ffainfraestrutura.com.br - E-mail: ffa@ffainfraestrutura.com.br'), 0, 0, 'C');
    }

    function TitleSection($title)
    {
        $this->SetFont('Arial', 'B', 10);
        $this->Cell(0, 10, pdfText($title), 0, 1, 'L');
        $this->Ln(5);
    }

    function BodyText($text)
    {
        $this->SetFont('Arial', '', 8);
        $this->MultiCell(0, 5, pdfText($text));
        $this->Ln(5);
    }

    function EmployeeInfo($nome, $cpf, $matricula, $cnpj)
    {
        $this->SetFont('Arial', '', 8);
        $this->Cell(0, 10, pdfText("Nome: $nome"), 0, 1);
        $this->Cell(0, 10, pdfText("CPF: $cpf"), 0, 1);
        $this->Cell(0, 10, pdfText("Matrícula: $matricula"), 0, 1);
        $this->Cell(0, 10, pdfText("CNPJ Empresa: $cnpj"), 0, 1);
        $this->Ln(2);
    }

    function AcceptanceLink($url)
    {
        $this->SetFont('Arial', 'B', 8);
        $this->SetTextColor(0, 0, 255);
        $this->Cell(0, 10, pdfText('Clique aqui para aceitar e assinar o documento'), 0, 1, 'C', false, $url);
        $this->SetTextColor(0, 0, 0);
        $this->Ln(10);
    }

    function AddSignature($signPath, $photoPath, $dtadmissao)
    {
        $this->SetFont('Arial', 'B', 8);
        $this->Cell(40, 10, pdfText('Assinatura do Colaborador:'), 0, 1);
        $this->Image($signPath, 10, $this->GetY(), 30);  // Ajusta a assinatura ao tamanho desejado
        $this->Ln(5);  // Espaço para a foto

        $this->Cell(40, 10, pdfText('Foto do Colaborador:'), 0, 1);
        $photoInfo = @getimagesize($photoPath);
        if ($photoInfo !== false && isset($photoInfo['mime']) && ($photoInfo['mime'] === 'image/jpeg' || $photoInfo['mime'] === 'image/png')) {
            $photoType = ($photoInfo['mime'] === 'image/png') ? 'PNG' : 'JPG';
            $this->Image($photoPath, 10, $this->GetY(), 20, 0, $photoType);  // Ajusta a foto ao tamanho desejado
        } else {
            $this->SetFont('Arial', 'I', 7);
            $this->Cell(0, 5, pdfText('Foto do colaborador indisponível ou inválida.'), 0, 1);
            $this->SetFont('Arial', 'B', 8);
        }
        $this->Ln(5);  // Espaço para a foto
        $this->Cell(0, 53, pdfText("$dtadmissao"), 0, 1);
        $this->Ln(10);
    }
}

// Criando e configurando o PDF inicial
$pdf = new PDF();
$pdf->AddPage();

// Adicionando informações do funcionário
$pdf->EmployeeInfo($nome, $cpf, $matricula, $cnpj);

// Verifica se o documento já foi aceito
if ($dataAceite == '') {
    $aceiteUrl = "./captura_foto.php?matricula=$matricula"; // Página de captura de foto e aceite
    $pdf->AcceptanceLink($aceiteUrl);
}

// Conteúdo completo do documento
$pdf->TitleSection('1. OBJETIVO');
$pdf->BodyText("Estabelecer critérios e diretrizes a fim de disciplinar à utilização da frota de veículos por colaboradores da FFA INFRAESTRUTURA E SERVIÇOS e prestadores de serviços visando assegurar a sua correta utilização.");

$pdf->TitleSection('2. CAMPO DE APLICAÇÃO');
$pdf->BodyText("Essa política se aplica a todos os colaboradores e prestadores de serviço da FFA INFRAESTRUTURA E SERVIÇOS que utilizam a frota de veículos da empresa.");

$pdf->TitleSection('3. DEFINIÇÕES');
$pdf->BodyText("Frota de Veículos: é o conjunto de veículos próprios e/ou contratados pela FFA INFRAESTRUTURA E SERVIÇOS, utilizados para atendimento às necessidades da empresa.");
$pdf->BodyText("Veículos Locados: são os veículos locados junto a empresas especializadas em locação de veículos.");
$pdf->BodyText("Veículos Agregados: são os veículos locados de pessoa física, normalmente o próprio colaborador e utilizado por este para execução de suas atividades laborais.");

$pdf->TitleSection('3.1. Símbolos e Abreviaturas');
$pdf->BodyText("CNH - Carteira Nacional de Habilitação\nDETRAN - Departamento Estadual de Trânsito");

$pdf->TitleSection('4. FISCALIZAÇÃO');
$pdf->BodyText("A área de Frota deve fiscalizar, aleatoriamente, o uso da frota de veículos da empresa seja através de vistorias presenciais ou fazendo uso de relatórios e ferramentas de monitoramento remoto. ");
$pdf->BodyText("Sempre que for constatado alguma irregularidade, a área de Frota notificará o gestor responsável a fim de que sejam tomadas as medidas administrativas cabíveis.");


$pdf->TitleSection('5. NORMAS DE UTILIZAÇÃO DOS VEÍCULOS');

$pdf->TitleSection('5.1. Uso Exclusivo em Serviço');
$pdf->BodyText("Os veículos devem ser utilizados exclusivamente para o desempenho de atividades laborais, dentro dos horários e locais autorizados.");
$pdf->BodyText("É terminantemente proibido o uso dos veículos para fins pessoais ou quaisquer outras finalidades não autorizadas pela FFA INFRAESTRUTURA E SERVIÇOS.");
$pdf->BodyText("Qualquer desvio de uso, seja para fins pessoais ou não autorizados, será considerado falta gravíssima, acarretando em medidas disciplinares cabíveis, incluindo demissão por justa causa para os casos mais graves.");


$pdf->TitleSection('5.2. Autorização para Conduzir Veículos');
$pdf->BodyText("Apenas pessoas autorizadas pela área de Frota podem dirigir os veículos da frota da FFA INFRAESTRUTURA E SERVIÇOS, não sendo permitido transportar pessoas que não tenham relação direta com a empresa ou com a atividade laboral executada pelo colaborador.");
$pdf->BodyText("O colaborador ou prestador de serviços somente obterá autorização para conduzir veículos quando atender aos requisitos obrigatórios especificados a seguir:");

$pdf->BodyText("1. Situação da Carteira Nacional de Habilitação (CNH):\n    Para Categoria A e AB => Possuir CNH em situação permanente, expedida pelo DETRAN;\n    Para Categoria B => Possuir CNH em situação provisória, expedida pelo DETRAN, com emissão mínima de 06 (seis) meses;\n    Para Categoria C, D e E => Possuir CNH em situação permanente, expedida pelo DETRAN, com emissão mínima de 02 (dois) anos.");
$pdf->BodyText("2. Não ter nenhuma multa grave e/ou gravíssima nos últimos 06 (seis) meses.");
$pdf->BodyText("3. Não possuir pontuação de multas acumulada superior a 20 pontos nos últimos 12 (doze) meses.");
$pdf->BodyText("4. Aprovação em teste de direção prático realizada pela área de Frota, para condutores com menos de 1 (um) ano de expedição da CNH ou sempre que a área de Frota entender necessário.");

$pdf->BodyText("Caso o colaborador não cumpra em sua totalidade, os requisitos descritos acima, ficará o mesmo inapto para conduzir veículos. Quando do processo de contratação de um novo colaborador pela FFA INFRAESTRUTURA E SERVIÇOS, o candidato deverá apresentar sua Certidão de Prontuário de CNH e após contratado também deverá apresentar sua Certidão de Prontuário de CNH sempre se solicitado pela área de Frota.");
$pdf->BodyText("Além das situações acima mencionadas, a autorização para conduzir veículos poderá a qualquer tempo ser cancelada, perdendo o colaborador sua condição de condutor, mediante avaliação e decisão da área de Frota, sem que resulte para ele qualquer direito, sempre que:");

$pdf->BodyText("    Utilizar indevidamente de forma reiterada o veículo da empresa;\n    Quando comprovadamente for constatada burla e/ou fraude no abastecimento do veículo;\n    Quando o colaborador não apresentar cópia da renovação da sua CNH;\n    Quando o colaborador não apresentar cópia da Certidão de Prontuário da CNH quando solicitado pela área de Frota da Empresa;\n   Quando o colaborador reiteradamente exceder o limite de velocidade através de comprovação dos meios de monitoramento do veículo disponíveis;\n   Quando o colaborador se envolver em 2 (dois) acidentes de trânsito nos últimos 06 (seis) meses.");
$pdf->BodyText("Poderá ser concedida a qualquer época pela área de Frota da empresa uma nova autorização para o colaborador ou prestador de serviço que teve sua autorização cancelada mediante a regularização da situação que deu causa a suspensão e/ou comprovação da realização de treinamento de reciclagem e direção defensiva e liberação formal da área de Segurança do Trabalho para os casos em que houver relação de risco a segurança (multas relacionadas ou envolvimento em acidentes de trânsito).");
$pdf->BodyText("O cancelamento ou suspensão da carteira de habilitação deve ser comunicado imediatamente pelo colaborador ou prestador de serviços à área de Frota da empresa sendo a missão desta comunicação considerada falta grave.");


$pdf->TitleSection('5.3. Comunicação de Danos');
$pdf->BodyText("Qualquer dano no veículo, seja decorrente de acidente ou falha mecânica, deve ser comunicado imediatamente a área de Frota da empresa pelo condutor ou gestor deste na sua incapacidade.");
$pdf->BodyText("Em caso de acidente, roubo ou furto, o usuário deve registrar um Boletim de Ocorrência na polícia imediatamente após o evento, coletar todos os dados possíveis do terceiro (quando houver envolvimento de terceiro) tais como placa, modelo do veículo, nome, telefone, fazer registro fotográfico do local e informar a área de Frota da empresa comparecendo de imediato ou no dia subsequente ao fato para prestar esclarecimentos e preenchimento de toda documentação necessária para acionamento do seguro. O não cumprimento dessa obrigação poderá resultar na cobrança por parte da empresa dos custos decorrentes da perda de proteção do seguro ao colaborador.");
$pdf->BodyText("O veículo acidentado deve permanecer no local do acidente até liberação oficial, só podendo ser retirado, após para prestar socorro imediato à (s) vítima (s), conforme o Código de Trânsito Brasileiro.");
$pdf->BodyText("Ciente o colaborador e prestadores de serviços, que a empresa procederá ao desconto do valor correspondente aos custos de quaisquer danos causados ao veículo por imperícia, negligência, imprudência e mal uso.");


$pdf->TitleSection('5.4. Apuração de Responsabilidade de Acidente');
$pdf->BodyText("A responsabilidade pelo acidente é imputada ao condutor do veículo e/ou terceiros quando estiver definida em laudo pericial ou Boletim de Ocorrência, emitido por órgão oficial competente.");
$pdf->BodyText("Não havendo apuração da responsabilidade por órgão oficial a definição da responsabilidade é realizada pela área de Frota da empresa a partir da análise dos fatos e submetida ao parecer do gestor da área do colaborador ou prestador de serviços e deliberação da direção da empresa.");
$pdf->BodyText("Ficando caracterizada a culpabilidade do condutor, por motivo de imperícia, negligência, imprudência, embriaguez, etc..., a área de Frota, de posse dos relatórios técnicos e orçamentos de reparo do veículo estabelece a punição pecuniária ao condutor para ressarcimento dos prejuízos advindos do acidente. ");
$pdf->BodyText("Quando o acidente envolver outro veículo, por culpa da outra parte, a área de Frota deve encaminhar para área de seguro das locadoras contratadas toda documentação pertinente para que estas possam buscar o ressarcimento do prejuízo e em se tratando de veículo próprio, quando não houver entendimento com o terceiro para ressarcimento dos prejuízos, deverá acionar a sua área Jurídica da empresa para buscar judicialmente a reparação devida.");


$pdf->TitleSection('5.5. Multas de Trânsito');
$pdf->BodyText("O colaborador que receber qualquer multa de trânsito deve informar imediatamente ao seu gestor direto e a área de Frota da empresa.");
$pdf->BodyText("Será de responsabilidade do condutor do veículo, a infração de trânsito decorrente de atos ou omissão por ele praticados na condução do veículo enquanto este estiver sob sua responsabilidade.");
$pdf->BodyText("A empresa se reserva o direito de descontar do colaborador e prestadores de serviços o valor correspondente aos custos de quaisquer multas de trânsito registradas por qualquer meio (foto ou agente de trânsito) acrescido dos custos de taxa administrativa, se for o caso.");
$pdf->BodyText("O colaborador ou prestador de serviço responsável pela infração que originou a multa de trânsito, além de ressarcir a empresa do custo da infração deverá assinar o Termo de Indicação do Real Infrator que deverá ser encaminhado para o órgão emissor da multa para anotação da pontuação correspondente na CNH. Caso haja recusa na assinatura deste termo pelo condutor será acrescida ao valor da cobrança o custo da multa de não indicação do Infrator (multa NIC) cujo valor é equivalente ao dobro da multa originária.");
$pdf->BodyText("Independente do pagamento da multa, o responsável pela infração poderá sofrer sanções disciplinares de acordo com a gravidade da situação.");


$pdf->TitleSection('5.6. Verificação e Manutenção');
$pdf->BodyText("O colaborador é responsável pelas verificações de manutenção de primeiro nível que devem ser realizadas diariamente, incluindo acessórios obrigatórios, níveis de água, óleo e combustível.");
$pdf->BodyText("    Acessórios obrigatórios (extintor, macaco, chave de roda, triângulo e estepe);\n    Níveis de água, óleo e combustível;\n    Vazamentos;\n    Freios;\n    Pneus (estado e pressão);\n    Luzes, instrumentos de painel e retrovisores; e\n    Aparência externa.");
$pdf->BodyText("Qualquer anomalia deve resultar na parada imediata do veículo e ser comunicada a área de Frota da empresa que providenciará o reboque para uma oficina credenciada. A não observância dessa orientação poderá resultar na responsabilidade pelos custos do reparo que foi agravado por negligência do condutor.");
$pdf->BodyText("O colaborador deve atender as convocações para realização das manutenções preventivas rotineiras e reportar quaisquer sinais de problemas mecânicos ou técnicos a área de Frota.");


$pdf->TitleSection('5.7. Direção Defensiva');
$pdf->BodyText("Os motoristas devem adotar práticas de direção defensiva, incluindo manter uma distância segura do veículo à frente, obedecer aos limites de velocidade e estar sempre atentos às condições do trânsito.");
$pdf->BodyText("É obrigatório o uso do cinto de segurança por todos os ocupantes do veículo, a não observância da utilização deste item de segurança obrigatório além de sujeitar o condutor a uma notificação por infração das regras de trânsito poderá acarretar na aplicação de medidas administrativas pela empresa.");
$pdf->BodyText("Os motoristas devem estar atentos às regras de trânsito e às condições das vias. Qualquer situação de risco, como condições meteorológicas adversas ou obstáculos na estrada, deve ser considerada para garantir a segurança. A distração ao volante, como o uso de celulares, é estritamente proibida.");


$pdf->TitleSection('5.8. Diretrizes de Velocidade');
$pdf->BodyText("Todos os motoristas devem respeitar os limites de velocidade estabelecidos pelas autoridades de trânsito em cada via em que circulam.");
$pdf->BodyText("Em situações onde não há sinalização específica, os motoristas devem seguir os limites de velocidade padrão para cada tipo de via, conforme as normas locais.");
$pdf->BodyText("Em vias urbanas e áreas residenciais, o limite de velocidade deve ser mantido conforme sinalização local, que pode ser inferior ao limite máximo permitido em rodovias.");
$pdf->BodyText("Sistemas de rastreamento e monitoramento de veículos serão utilizados para garantir que os limites de velocidade sejam respeitados. As violações dos limites de velocidade serão registradas e reportadas periodicamente pela área de Frota da empresa para os gestores dos condutores.");


$pdf->TitleSection('5.9. Diretrizes de Utilização do Cartão de Combustível');
$pdf->BodyText("O cartão combustível é destinado exclusivamente para abastecimento dos veículos fornecidos pela empresa e/ou veículos agregados, para atividades laborativas relacionadas aos interesses da empresa. 
Qualquer uso fora dessas condições é estritamente proibido e estará sujeito as sanções disciplinares cabíveis.
Quando do abastecimento do veículo da frota o condutor deverá:
-	Informar a quilometragem real do veículo no momento do abastecimento;
-	Verificar se o frentista digitou corretamente a quantidade de litros, o valor do combustível e a quilometragem real do veículo;
-	Informar o número da matrícula e digitar a sua senha pessoal; e
-	Conferir os dados impressos no cupom de recibo (quilometragem, litros e valor).
Caso os dados no cupom de recibo estejam incorretos, solicitar de imediato o cancelamento e a realização de uma nova transação com os dados corretos. É proibida a retenção do cartão pelo posto de combustível.
Todos os dados inseridos no sistema de abastecimento serão registrados em tempo real e analisados pela área de Frota da empresa. O cartão deve ser utilizado exclusivamente no veículo designado. Qualquer utilização em outro veículo ou uso indevido será considerado tentativa de fraude.
Em caso de extravio ou danos que resultem na perda total ou parcial do cartão, o usuário é obrigado a ressarcir a empresa com o custo de reposição. O usuário deve informar imediatamente esta situação a área de Frota da empresa.
Ciente o colaborador e prestadores de serviços, que a empresa procederá ao desconto do valor correspondente aos custos de combustível de uso indevido do veículo. 
");

// Adicionando assinatura e foto, caso já tenha sido aceito
if ($dataAceite <> '') {
    // Caminho local
    $resolvedPhotoPath = resolveImagePath($docactec);

    // Caminho remoto
    $remoteSignPath = "https://files.painel-telecom.com/assinaturas/$matricula.png";

    // Verifica se o arquivo local existe
    if (@file_get_contents($remoteSignPath)) {
        // Se não existir local, verifica se existe remotamente
        $pdf->AddSignature($remoteSignPath, $resolvedPhotoPath, $dtadf);
    } else {
        error_log("Assinatura não encontrada para matrícula: $matricula");
        // Opcional: continuar sem assinatura ou tratar erro
    }
}

// Exibe o PDF
$pdf->Output();
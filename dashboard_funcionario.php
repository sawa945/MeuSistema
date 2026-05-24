<?php
session_start();
require_once 'conexao.php'; // Usa o arquivo que você mandou
$conn = getConnection();    // Ativa a conexão corretamente

error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Verificação de Segurança e Sessão
$funcionario_id = $_SESSION['funcionario_id'] ?? $_SESSION['admin_id'] ?? null;

if (!$funcionario_id) {
    $_SESSION['erro'] = "Você precisa estar logado para acessar esta página.";
    header("Location: login.php");
    exit();
}

// 2. Inicialização de Variáveis (Evita os erros de "Undefined")
$is_aniversariante = false;
$mensagens_niver = null;
$aniversariante_do_dia = null;
$ja_celebrou_php = false;
$dia_hoje = date('d');
$mes_hoje = date('m');


// 1. Identificação do utilizador logado
$id_logado = $_SESSION['funcionario_id'] ?? $_SESSION['admin_id']; 
$dia_atual = date('d');
$mes_atual = date('m');

// --- PAPEL A: EU SOU O ANIVERSARIANTE? ---
// Verificamos se hoje é o MEU aniversário
$sql_eu = "SELECT id FROM funcionarios WHERE id = ? AND DAY(data_nascimento) = ? AND MONTH(data_nascimento) = ?";
$stmt_eu = $conn->prepare($sql_eu);
$stmt_eu->bind_param("iss", $id_logado, $dia_atual, $mes_atual);
$stmt_eu->execute();
$is_aniversariante = ($stmt_eu->get_result()->num_rows > 0);

if ($is_aniversariante) {
    // Se eu sou o aniversariante, procuro as mensagens que me enviaram
    $sql_msg = "SELECT m.id, m.mensagem, f.nome as remetente 
                FROM mensagens_aniversario m
                JOIN funcionarios f ON m.id_remetente = f.id
                WHERE m.id_destinatario = ? AND m.lida_em IS NULL";
    $stmt_msg = $conn->prepare($sql_msg);
    $stmt_msg->bind_param("i", $id_logado);
    $stmt_msg->execute();
    $mensagens_niver = $stmt_msg->get_result();
}

// --- PAPEL B: UM COLEGA É O ANIVERSARIANTE? ---
// Verificamos se existe ALGUÉM que faz anos hoje e que NÃO seja eu
$sql_outro = "SELECT id, nome, foto FROM funcionarios 
              WHERE DAY(data_nascimento) = ? AND MONTH(data_nascimento) = ? AND id != ? 
              LIMIT 1";
$stmt_outro = $conn->prepare($sql_outro);
$stmt_outro->bind_param("ssi", $dia_atual, $mes_atual, $id_logado);
$stmt_outro->execute();
$aniversariante_do_dia = $stmt_outro->get_result()->fetch_assoc();

if ($aniversariante_do_dia) {
    // Verificamos se eu já enviei parabéns para este colega hoje
    $sql_check = "SELECT id FROM mensagens_aniversario 
                  WHERE id_remetente = ? AND id_destinatario = ? 
                  AND DATE(data_envio) = CURDATE()";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ii", $id_logado, $aniversariante_do_dia['id']);
    $stmt_check->execute();
    $ja_celebrou_php = ($stmt_check->get_result()->num_rows > 0);
}
// O restante do seu código (atividades, ponto, etc) continua abaixo...

// Buscar informações do funcionário
$funcionario_id = $_SESSION["funcionario_id"];
$sql_funcionario = "SELECT id, nome, funcao, senha FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();

if ($result_funcionario->num_rows === 0) {
    session_destroy();
    header("Location: index.php");
    exit();
}

$funcionario = $result_funcionario->fetch_assoc();

// 2. BUSCA DE DADOS PARA EDIÇÃO (Substituindo o código que lia o JSON)
$id_edicao_get = $_GET['editar'] ?? '';
$rel_edit = null;

// ... logo abaixo da parte do $rel_edit ...

// 2.5 BUSCA TODOS OS RELATÓRIOS DO FUNCIONÁRIO PARA A TABELA
$atividades = []; // Inicializa como array vazio
$sql_lista = "SELECT * FROM atividades WHERE funcionario_id = ? AND enviado_mensal=0 ORDER BY data_inicio DESC";
$stmt_lista = $conn->prepare($sql_lista);
$stmt_lista->bind_param("i", $funcionario_id);
$stmt_lista->execute();
$result_lista = $stmt_lista->get_result();

while ($row = $result_lista->fetch_assoc()) {
    $atividades[] = $row;
}

if (!empty($id_edicao_get)) {
    // Buscamos o relatório diretamente no MySQL pelo ID e ID do funcionário (segurança)
    $query_edit = "SELECT * FROM atividades WHERE id = ? AND funcionario_id = ?";
    $stmt_edit = $conn->prepare($query_edit);
    $stmt_edit->bind_param("ii", $id_edicao_get, $_SESSION['funcionario_id']);
    $stmt_edit->execute();
    $resultado_edit = $stmt_edit->get_result();
    $rel_edit = $resultado_edit->fetch_assoc();
}

// Prepara as linhas da tabela de detalhes (decodificando o JSON que vem do banco)
if ($rel_edit && !empty($rel_edit['detalhes'])) {
    $linhas = json_decode($rel_edit['detalhes'], true);
} else {
    $linhas = [['atividade' => '', 'resultado' => '']];
}

// ---------------------------------------------------------
// 3. SALVAR OU ATUALIZAR REGISTRO (MANTENDO O SEU CÓDIGO MYSQL)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['registrar_atividade'])) {
    
    $id_edicao = $_POST['id_edicao'] ?? '';
    $objetivo = $_POST['rel_objetivo'] ?? '';
    $data_inicio = $_POST['rel_data_inicio'] ?? '';
    $data_fim = $_POST['rel_data_fim'] ?? '';
    $participantes = $_POST['rel_participantes'] ?? '';
    $constrangimentos = $_POST['rel_constrangimentos'] ?? '';
    $id_funcionario = $_SESSION['funcionario_id'];

    $atividades_vindas = $_POST['rel_atividades'] ?? [];
    $resultados_vindos = $_POST['rel_resultados'] ?? [];
    $detalhes_json = [];

    foreach ($atividades_vindas as $index => $texto_atv) {
        if (!empty(trim($texto_atv))) {
            $detalhes_json[] = [
                'atividade' => $texto_atv,
                'resultado' => $resultados_obtidos[$index] ?? ''
            ];
        }
    }
    $detalhes_formatados = json_encode($detalhes_json, JSON_UNESCAPED_UNICODE);

    // 1. Capturamos os valores (pegando o primeiro item dos arrays do formulário)
$atividade_texto = isset($_POST['rel_atividades'][0]) ? trim($_POST['rel_atividades'][0]) : '';
$resultado_texto = isset($_POST['rel_resultados'][0]) ? trim($_POST['rel_resultados'][0]) : '';

if (!empty($id_edicao)) {
    // UPDATE - Agora sem a coluna 'detalhes'
    $sql = "UPDATE atividades SET 
            objetivo = ?, data_inicio = ?, data_fim = ?, 
            participantes = ?, constrangimentos = ?, 
            atividade = ?, resultados_obtidos = ? 
            WHERE id = ? AND funcionario_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sssssssii", 
        $objetivo, $data_inicio, $data_fim, 
        $participantes, $constrangimentos, 
        $atividade_texto, $resultado_texto,
        $id_edicao, $id_funcionario
    );
    $msg = "atualizado";
} else {
    // INSERT - Agora sem a coluna 'detalhes'
    $sql = "INSERT INTO atividades 
            (funcionario_id, objetivo, data_inicio, data_fim, participantes, constrangimentos, atividade, resultados_obtidos, enviado_mensal) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, 0)";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("isssssss", 
        $id_funcionario, $objetivo, $data_inicio, $data_fim, 
        $participantes, $constrangimentos, 
        $atividade_texto, $resultado_texto
    );
    $msg = "1";
}

    if ($stmt->execute()) {
        header("Location: dashboard_funcionario.php?sucesso=" . $msg);
    } else {
        die("Erro ao salvar: " . $conn->error);
    }
    exit();
}

// ---------------------------------------------------------
// 4. ELIMINAR REGISTRO (MIGRADO DO JSON PARA MYSQL)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao_eliminar'])) {
    $id_para_eliminar = $_POST['id_para_eliminar'];
    $id_funcionario = $_SESSION['funcionario_id'];

    $sql_del = "DELETE FROM atividades WHERE id = ? AND funcionario_id = ?";
    $stmt_del = $conn->prepare($sql_del);
    $stmt_del->bind_param("ii", $id_para_eliminar, $id_funcionario);

    if ($stmt_del->execute()) {
        header("Location: dashboard_funcionario.php?sucesso=apagado");
    } else {
        die("Erro ao eliminar: " . $conn->error);
    }
    exit();
}

if (isset($_POST['enviar_semanal'])) {
    $id_relatorio = $_POST['id_relatorio'];
    $usuario_id = $_SESSION['funcionario_id'];
    
    // Pegamos o mês e ano ATUAIS para a verificação
    $mes_v = date('m');
    $ano_v = date('Y');

    // 1. CONSULTA DE CONTROLO: Conta quantos já foram marcados como 1 (Enviado) neste mês
    $sql_check = "SELECT COUNT(*) as total FROM atividades 
                  WHERE funcionario_id = ? 
                  AND enviado_mensal = 1 
                  AND MONTH(data_envio_semanal) = ? 
                  AND YEAR(data_envio_semanal) = ?";
    
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("iss", $usuario_id, $mes_v, $ano_v);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result()->fetch_assoc();

    // 2. BLOQUEIO: Se o total já for 4, ele não deixa passar daqui
    if ($res_check['total'] >= 4) {
        header("Location: dashboard_funcionario.php?status=limite");
        exit(); // CRÍTICO: Para a execução aqui!
    }

    // 3. SE PASSOU NO BLOQUEIO: Faz o envio normal
    $data_atual = date('Y-m-d H:i:s');
    $sql = "UPDATE atividades SET enviado_mensal = 1, data_envio_semanal = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $data_atual, $id_relatorio);
    
    if ($stmt->execute()) {
        header("Location: dashboard_funcionario.php?status=sucesso");
    } else {
        header("Location: dashboard_funcionario.php?status=erro");
    }
    exit();
}
// --- LÓGICA DE SEGURANÇA ---
$mostrar_modal_seguranca = false;
$mensagem_swal = "";

if (password_verify('123456', $funcionario['senha'])) {
    $mostrar_modal_seguranca = true;
}

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['acao_seguranca'])) {
    $nova_senha = $_POST['nova_senha'];
    $confirmar = $_POST['confirmar_senha'];
    $regex = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';

    if (!preg_match($regex, $nova_senha)) {
        $mensagem_swal = "Swal.fire({ title: 'Senha Fraca!', text: 'Use maiúsculas, minúsculas, números e símbolos.', icon: 'warning', confirmButtonColor: '#2563eb' });";
    } elseif ($nova_senha !== $confirmar) {
        $mensagem_swal = "Swal.fire({ title: 'Erro!', text: 'As senhas não coincidem.', icon: 'error', confirmButtonColor: '#2563eb' });";
    } else {
        $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $upd = $conn->prepare("UPDATE funcionarios SET senha = ? WHERE id = ?");
        $upd->bind_param("si", $hash, $funcionario_id);
        if ($upd->execute()) {
            $mostrar_modal_seguranca = false;
            $mensagem_swal = "Swal.fire({ title: 'Sucesso!', text: 'Senha atualizada!', icon: 'success', timer: 2000, showConfirmButton: false });";
        }
    }
}

// --- BUSCAS DO DASHBOARD ---
$hoje = date('Y-m-d');
$sql_registros = "SELECT tipo, data_hora FROM registros_ponto WHERE funcionario_id = ? AND DATE(data_hora) = ? ORDER BY data_hora ASC";
$stmt = $conn->prepare($sql_registros);
$stmt->bind_param("is", $funcionario_id, $hoje);
$stmt->execute();
$registros = $stmt->get_result();

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Página Inicial - GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.6.0/dist/confetti.browser.min.js"></script>
    
    <style>
        body { font-family: 'Poppins', sans-serif; transition: background-color 0.3s ease; }
        .blur-bg { filter: blur(4px) grayscale(20%); pointer-events: none; }

        /* Animação Carregada com Cores FAS */
     /* Animação com Espectro de Cores FAS Expandido */
    @keyframes festaCoresCarregadas {
        0%   { background-color: rgba(37, 99, 235, 0.5); }  /* Azul Principal */
        20%  { background-color: rgba(249, 115, 22, 0.5); }  /* Laranja FAS */
        40%  { background-color: rgba(251, 191, 36, 0.5); }  /* Amarelo Ouro */
        60%  { background-color: rgba(29, 78, 216, 0.5); }   /* Azul Escuro */
        80%  { background-color: rgba(234, 88, 12, 0.5); }   /* Laranja Vivo */
        100% { background-color: rgba(37, 99, 235, 0.5); }  /* Volta ao Azul */
    }

    .animar-festa { 
        /* Aumentei levemente a velocidade para 0.8s para as cores fluírem melhor */
        animation: festaCoresCarregadas 0.8s infinite alternate ease-in-out; 
        transition: background-color 0.4s ease;
    }

        .modal-login-overlay {
            position: fixed; top: 0; left: 0; width: 100%; height: 100%;
            background: rgba(243, 244, 246, 0.85); display: flex;
            justify-content: center; align-items: center; z-index: 9999;
        }
        .login-card {
            background: #fff; padding: 2.5rem; border-radius: 12px;
            width: 100%; max-width: 380px; border-top: 6px solid #f97316;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        .form-control {
            width: 100%; padding: 0.75rem; border: 1px solid #d1d5db;
            border-radius: 0.5rem; margin-top: 0.5rem;
        }
        .btn-submit {
            width: 100%; background: #2563eb; color: #fff; padding: 0.875rem;
            border-radius: 0.5rem; font-weight: 600; margin-top: 1.5rem;
        }
        .login-logo {
    display: flex;
    justify-content: center;
    margin-bottom: 1.5rem; /* Espaço entre o logo e o título */
}

.logo {
    width: 130px;      /* Ajuste este valor (ex: 60px, 80px ou 100px) conforme preferir */
    height: 130px;     /* Deve ser igual ao width para manter o círculo perfeito */
    object-fit: cover; /* Garante que a imagem não fique esticada */
    border-radius: 50%; /* Mantém o logo arredondado se for o caso */
    box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); /* Um toque de sombra profissional */
}
        #submenu-relatorios {
    transition: all 0.3s ease-in-out;
    border-left: 2px solid rgba(255, 255, 255, 0.2);
}

#submenu-relatorios a:hover {
    padding-left: 1rem; /* Efeito de deslize ao passar o mouse */
    transition: padding 0.2s;
}
    </style>
</head>
<body class="bg-gray-100">

    <?php if ($mostrar_modal_seguranca): ?>
    <div class="modal-login-overlay">
    <div class="login-card">
        <div class="login-logo">
            <img src="imagens/fasbranco.jpg" alt="Logotipo FAS" class="logo">
        </div>

        
        <p class="text-center text-gray-600 text-sm mb-6" style="margin-bottom: 2rem; margin-top: -1.5rem;">
            Identificamos que você ainda usa a senha padrão. <br>
            <strong>Crie uma nova senha segura para continuar.</strong>
        </p>

        <form method="POST">
            <input type="hidden" name="acao_seguranca" value="1">
            
            <div class="form-group">
                <label for="nova_senha">Nova Senha</label>
                <input type="password" id="nova_senha" name="nova_senha" required 
                       placeholder="Por favor, insira a sua nova senha"
                       class="form-control">
            </div>
            <div class="form-group">
                <label for="confirmar_senha">Confirmar Nova Senha</label>
                <input type="password" id="confirmar_senha" name="confirmar_senha" required 
                       placeholder="Repita a sua nova senha"
                       class="form-control">
            </div>

            <button type="submit" class="btn-submit transition duration-300">
                Confirmar
            </button>
        </form>
        </div>
    </div>
    <?php endif; ?>

    <div class="<?php echo $mostrar_modal_seguranca ? 'blur-bg' : ''; ?>">
        <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

        <main class="container mx-auto py-6 px-4">
            <?php if ($is_aniversariante && $mensagens_niver->num_rows > 0): ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                    <?php while($msg = $mensagens_niver->fetch_assoc()): ?>
                        <div id="msg-card-<?php echo $msg['id']; ?>" 
                             class="relative bg-white p-4 rounded-lg shadow border-l-4 border-blue-500 cursor-pointer transition hover:bg-gray-50"
                             onclick="abrirMensagem(<?php echo $msg['id']; ?>)">

                            <div id="conteudo-<?php echo $msg['id']; ?>" class="hidden">
                                <p class="text-gray-800 italic">"<?php echo htmlspecialchars($msg['mensagem']); ?>"</p>
                                <p class="text-xs text-blue-600 mt-2 font-bold">— <?php echo htmlspecialchars($msg['remetente']); ?></p>
                                <span class="text-[10px] text-red-500 font-bold animate-pulse">Desaparecerá em 20s...</span>
                            </div>

                            <div id="capa-<?php echo $msg['id']; ?>" class="flex items-center justify-between">
                                <span class="text-sm font-medium text-gray-600">📩 Nova mensagem de <?php echo htmlspecialchars($msg['remetente']); ?></span>
                                <span class="text-xs bg-blue-100 text-blue-800 px-2 py-1 rounded">Abrir</span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                </div>

                <script>
                function abrirMensagem(id) {
                    // 1. Mostra o conteúdo e esconde a capa
                    document.getElementById('capa-' + id).classList.add('hidden');
                    document.getElementById('conteudo-' + id).classList.remove('hidden');

                    // 2. Avisa o PHP para gravar o 'lida_em' AGORA
                    const fd = new FormData();
                    fd.append('id_mensagem', id);

                    fetch('marcar_lida.php', {
                        method: 'POST',
                        body: fd
                    });

                    // 3. Efeito visual: após 30 segundos, remove o card da tela
                    setTimeout(() => {
                        const card = document.getElementById('msg-card-' + id);
                        card.style.opacity = '0';
                        setTimeout(() => card.remove(), 200);
                    }, 20000);
                }
                </script>
                <?php endif; ?>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-800">Bem-vindo, <?php echo htmlspecialchars($funcionario['nome']); ?></h3>
                    <p class="text-gray-600 mt-2"><?php echo htmlspecialchars($funcionario['funcao']); ?></p>
                </div>
                <div class="bg-white rounded-lg shadow-md p-6">
                    <h3 class="text-lg font-semibold text-gray-800 mb-4">Ponto de Hoje</h3>
                    <?php if ($registros->num_rows > 0): ?>
                        <div class="space-y-2">
                            <?php while($reg = $registros->fetch_assoc()): ?>
                                <div class="flex justify-between p-2 bg-gray-50 rounded text-sm border border-gray-100">
                                    <span class="font-medium"><?php echo ucfirst($reg['tipo']); ?></span>
                                    <span><?php echo date('H:i:s', strtotime($reg['data_hora'])); ?></span>
                                </div>
                            <?php endwhile; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 italic text-sm text-center py-4">Nenhum registro encontrado para hoje.</p>
                    <?php endif; ?>
                </div>
            </div>
            <div class="mt-8">
                <a href="livro_ponto.php" class="inline-block bg-blue-600 text-white font-semibold py-2.5 px-6 rounded-lg shadow-md">Registrar Ponto</a>
            </div>
        </main>
        
       <main class="container mx-auto py-6 px-4">
        <div id="aba_dashboard" class="secao-principal">
            </div>

        <div id="relatorios_geral" class="secao-principal" style="display:none;">
            <div class="mb-6 border-b border-gray-200">
                <ul class="flex flex-wrap -mb-px text-sm font-medium text-center">
                    <li class="mr-2">
                        <button class="tab-secundaria px-4 py-2 bg-blue-500 text-white rounded-t-lg" 
                                onclick="mudarSubAba(event, 'ver_relatorios')">
                            📂 Ver Relatórios
                        </button>
                    </li>
                    <li class="mr-2">
                        <button class="tab-secundaria px-4 py-2 bg-gray-200 text-gray-700 rounded-t-lg" 
                               onclick="mudarSubAba(event, 'elaborar_relatorio')">
                            📝 Elaborar Relatório
                        </button>
                    </li>
                </ul>
            </div>

        <div id="ver_relatorios" class="sub-secao">
            <div class="space-y-4">
                <?php if (empty($atividades)): ?>
                    <div class="text-center py-10">
                        <p class="text-gray-500 italic">Nenhum relatório registrado até o momento.</p>
                    </div>
                <?php else: ?>
                    <?php foreach (array_reverse($atividades) as $a): ?>
                        <div class="bg-white p-5 border-l-4 border-blue-600 rounded-lg shadow-sm mb-4">
                            <div class="flex justify-between items-start mb-3">
                                <h5 class="font-bold text-lg text-blue-900 uppercase"><?= htmlspecialchars($a['objetivo'] ?? 'Sem Objetivo') ?></h5>
                                <span class="text-[10px] bg-gray-100 px-2 py-1 rounded text-gray-500">ID: <?= $a['id'] ?></span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs mb-4">
                                <p><strong>📅 Período:</strong> 
                                    <?= isset($a['data_inicio']) ? date('d/m/Y', strtotime($a['data_inicio'])) : 'N/A' ?> à 
                                    <?= isset($a['data_fim']) ? date('d/m/Y', strtotime($a['data_fim'])) : 'N/A' ?>
                                </p>
                                <p><strong>👥 Participantes:</strong> <?= htmlspecialchars($a['participantes'] ?? 'N/A') ?></p>
                            </div>

                            <div class="space-y-4">
                                <div class="space-y-4">
                                    <p class="text-sm">
                                        <strong>📝 Actividade:</strong>
                                        <?= nl2br(htmlspecialchars($a['atividade'] ?? '')) ?>
                                    </p>
                                    <p class="text-sm">
                                        <strong>✅ Resultado:</strong>
                                        <?= nl2br(htmlspecialchars($a['resultados_obtidos'] ?? '')) ?>
                                    </p>
                                </div>
                                                            </div>

                            <?php if(!empty($a['constrangimentos'])): ?>
                                <p class="mt-4 text-sm text-red-700 italic border-t pt-2"><strong>⚠️ Constrangimentos:</strong> <?= htmlspecialchars($a['constrangimentos']) ?></p>
                            <?php endif; ?>

                            <div class="mt-4 pt-3 border-t text-[10px] text-gray-400 flex justify-between">
                                <div class="mt-4 pt-3 border-t flex items-center justify-between w-full">

                                    <div class="flex-1 text-[10px] text-gray-400 italic">
                                        Registrado por: <?= htmlspecialchars($a['autor'] ?? 'Desconhecido') ?>
                                    </div>

                                    <div class="flex items-center space-x-4">
                                        <form method="POST" action="processar_envio_semanal.php" class="m-0 p-0" onsubmit="return confirmarEnvioSemanal(event, this);">
                                            <input type="hidden" name="id_relatorio" value="<?= $a['id'] ?>">
                                            <button type="submit" 
                                                    class="text-green-600 hover:text-green-800 text-[11px] font-bold flex items-center transition-colors">
                                                <span class="mr-1">📤</span> ENVIAR SEMANAL
                                            </button>
                                        </form>

                                        <a href="?editar=<?= $a['id'] ?>#elaborar_relatorio" 
                                           onclick="mudarSubAba('elaborar_relatorio')" 
                                           class="text-blue-600 hover:text-blue-800 text-[11px] font-bold flex items-center transition-colors">
                                            <span class="mr-1">✏️</span> EDITAR
                                        </a>

                                        <form id="form-delete-<?= $a['id'] ?>" method="POST" class="m-0 p-0 flex items-center">
                                            <input type="hidden" name="id_para_eliminar" value="<?= $a['id'] ?>">
                                            <input type="hidden" name="acao_eliminar" value="1">
                                            <button type="button" 
                                                    onclick="confirmarExclusao('<?= $a['id'] ?>')"
                                                    class="text-red-500 hover:text-red-700 text-[11px] font-bold flex items-center transition-colors">
                                                <span class="mr-1 ml-4">🗑️</span> APAGAR
                                            </button>
                                        </form>
                                    </div>
                                </div>
                                
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
        </div>

            <div id="elaborar_relatorio" class="sub-secao" style="display:none;">
       

                <form id="formRelatorio" method="POST" class="bg-gray-50 p-6 rounded-lg border border-gray-200 space-y-4">

                    <input type="hidden" name="id_edicao" value="<?= $rel_edit['id'] ?? '' ?>">

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div class="md:col-span-2">
                            <label class="block text-sm font-medium text-gray-700">Objectivo Geral</label>
                            <input type="text" name="rel_objetivo" 
                                   value="<?= htmlspecialchars($rel_edit['objetivo'] ?? '') ?>" 
                                   class="w-full mt-1 p-2 border rounded-md" 
                                   placeholder="Qual é o teu objectivo, o que é que pretendes alcançar?" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Data de Início</label>
                            <input type="date" name="rel_data_inicio" 
                                   value="<?= $rel_edit['data_inicio'] ?? date('Y-m-d') ?>" 
                                   class="w-full mt-1 p-2 border rounded-md" required>
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Data de Fim</label>
                            <input type="date" name="rel_data_fim" 
                                   value="<?= $rel_edit['data_fim'] ?? date('Y-m-d') ?>" 
                                   class="w-full mt-1 p-2 border rounded-md" required>
                        </div>
                    </div>

                    <div id="container-atividades" class="space-y-4 border-t pt-4">
                        <?php 
                        // Se estiver a editar, carrega as linhas existentes. Se não, carrega uma vazia.
                        $linhas = $rel_edit['detalhes'] ?? [['atividade' => '', 'resultado' => '']];
                        foreach ($linhas as $index => $item): 
                        ?>
                        
                        <div class="item-atividade bg-white p-4 border rounded shadow-sm relative">
                            <?php if ($index > 0): ?>
                                <button type="button" 
                                        onclick="this.closest('.item-atividade').remove()" 
                                        class="absolute top-2 right-2 bg-red-100 hover:bg-red-200 text-red-600 text-[10px] font-bold px-2 py-1 rounded z-10 border border-red-200">
                                    ✕ Remover
                                </button>
                            <?php endif; ?>
                            
                            <div class="grid grid-cols-1 gap-3">
                                <div>
                                    <label class="block text-xs font-bold text-blue-600 uppercase">Actividade</label>
                                    <textarea name="rel_atividades[]" rows="2" class="w-full mt-1 p-2 border rounded-md" required><?= htmlspecialchars($item['atividade'] ?? '') ?></textarea>
                                </div>
                                
                                <div>
                                    <label class="block text-xs font-bold text-green-600 uppercase">Resultados Alcançados</label>
                                    <textarea name="rel_resultados[]" rows="2" class="w-full mt-1 p-2 border rounded-md" required><?= htmlspecialchars($item['resultado'] ?? '') ?></textarea>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <button type="button" onclick="adicionarLinhaAtividade()" class="text-sm text-blue-600 hover:text-blue-800 font-medium flex items-center">
                        ➕ Adicionar outra actividade e resultado
                    </button>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Participantes</label>
                        <input type="text" name="rel_participantes" 
                               value="<?= htmlspecialchars($rel_edit['participantes'] ?? '') ?>" 
                               class="w-full mt-1 p-2 border rounded-md" required>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-gray-700">Constrangimentos (Gerais)</label>
                        <textarea name="rel_constrangimentos" rows="2" class="w-full mt-1 p-2 border rounded-md" 
                                  placeholder="Quais foram os principais constragimentos?"><?= htmlspecialchars($rel_edit['constrangimentos'] ?? '') ?></textarea>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" name="registrar_atividade" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-6 rounded-md shadow-sm">
                            <?= isset($rel_edit['id']) ? 'Atualizar Relatório' : 'Guardar Relatório' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
</main>

        <footer class="bg-gray-800 text-white py-4 mt-12 text-center text-sm">
            <p>© <?php echo date('Y'); ?> FAS Namibe. GEREFASN 1.0</p>
        </footer>
    </div>

    <script>
    <?php if ($mensagem_swal): ?>
        window.onload = () => { <?php echo $mensagem_swal; ?> };
    <?php endif; ?>

    // --- LÓGICA DE CELEBRAÇÃO AVANÇADA ---
    <?php if ($aniversariante_do_dia && $aniversariante_do_dia['id'] != $funcionario_id && !$ja_celebrou_php): ?>
    (function() {
        // Substitua: const STORAGE_KEY = 'gerefasn_niver_visto';
		const STORAGE_KEY = 'gerefasn_niver_visto_<?php echo $funcionario_id; ?>';
        
        function iniciarFesta() {
            // Verifica agendamento no LocalStorage
            const agendamento = localStorage.getItem(STORAGE_KEY);
            if (agendamento) {
                const agora = new Date();
                const horaAgendada = new Date(agendamento);
                if (agora < horaAgendada) return; // Ainda não chegou a hora
            }

            if (<?php echo $mostrar_modal_seguranca ? 'true' : 'false'; ?>) return;

            document.body.classList.add('animar-festa');

            const dispararConfetes = () => {
                confetti({ particleCount: 30, angle: 60, spread: 80, origin: { x: 0, y: 0.65 }, colors: ['#2563eb', '#f97316', '#ffffff'] });
                confetti({ particleCount: 30, angle: 120, spread: 80, origin: { x: 1, y: 0.65 }, colors: ['#2563eb', '#f97316', '#fbbf24'] });
                confetti({ particleCount: 15, gravity: 0.8, origin: { x: Math.random(), y: 0 }, colors: ['#f97316', '#fbbf24'] });
            };

            const intervaloFesta = setInterval(dispararConfetes, 1200);
            const timerPiscar = setTimeout(() => document.body.classList.remove('animar-festa'), 15000);

            function pararEfeitos() {
                document.body.classList.remove('animar-festa');
                clearInterval(intervaloFesta);
                clearTimeout(timerPiscar);
            }

            function abrirModalPrincipal() {
                Swal.fire({
                    title: '🎉 Aniversário no FAS!',
                    text: 'Hoje é o dia de <?php echo $aniversariante_do_dia['nome']; ?>!',
                    imageUrl: '<?php echo $aniversariante_do_dia['foto'] ?: "imagens/default-user.png"; ?>',
                    imageWidth: 110, imageHeight: 110,
                    input: 'text',
                    inputPlaceholder: 'Escreva sua mensagem aqui...',
                    showCancelButton: true,
                    confirmButtonText: 'Enviar Parabéns 🚀',
                    cancelButtonText: 'Fechar',
                    confirmButtonColor: '#2563eb',
                    allowOutsideClick: false,
                    didOpen: () => confetti({ particleCount: 100, spread: 90, origin: { y: 0.6 } })
                }).then((result) => {
                    if (result.isConfirmed) {
                        processarEnvio(result.value);
                    } else {
                        confirmarSaida();
                    }
                });
            }

            function confirmarSaida() {
                Swal.fire({
                    title: 'Deseja mesmo fechar?',
                    text: "Pode parabenizar agora ou agendar para mais tarde.",
                    icon: 'warning',
                    showDenyButton: true,
                    showCancelButton: true,
                    confirmButtonText: 'Enviar mais tarde ⏰',
                    denyButtonText: 'Não quero enviar',
                    cancelButtonText: 'Voltar',
                    confirmButtonColor: '#f97316'
                }).then((res) => {
                    if (res.isConfirmed) {
                        agendarHorario();
                    } else if (res.isDenied) {
                        finalizarSessaoFesta();
                    } else {
                        abrirModalPrincipal();
                    }
                });
            }

            function agendarHorario() {
                Swal.fire({
                    title: 'Escolha o horário',
                    html: '<input type="time" id="agendar_hora" class="swal2-input">',
                    confirmButtonText: 'Agendar',
                    preConfirm: () => {
                        const hora = document.getElementById('agendar_hora').value;
                        if (!hora) return Swal.showValidationMessage('Selecione uma hora');
                        return hora;
                    }
                }).then((res) => {
                    if (res.isConfirmed) {
                        const [h, m] = res.value.split(':');
                        const data = new Date();
                        data.setHours(h, m, 0);
                        localStorage.setItem(STORAGE_KEY, data.toString());
                        pararEfeitos();
                        Swal.fire('Agendado!', `Aparecerá novamente às ${res.value}.`, 'success');
                    }
                });
            }

            function processarEnvio(msg) {
                const fd = new FormData();
                fd.append('id_destinatario', '<?php echo $aniversariante_do_dia['id']; ?>');
                fd.append('mensagem', msg || "Muitos parabéns!");
                
                fetch('enviar_parabens.php', { method: 'POST', body: fd })
                .then(() => {
                    finalizarSessaoFesta();
                    Swal.fire({ title: 'Sucesso', text:"A sua mensagem de felicitação foi enviada com sucesso!", icon: 'success', timer: 1500, showConfirmButton: false });
                });
            }

            function finalizarSessaoFesta() {
                pararEfeitos();
                localStorage.removeItem(STORAGE_KEY);
                // Chama o próprio ficheiro com parâmetro para matar a sessão PHP
                fetch('?finalizar_festa=1').then(() => {
                    // Impede que mostre novamente nesta navegação sem refresh
                    window.festaFinalizadaLocal = true;
                });
            }

            abrirModalPrincipal();
        }

        window.onload = () => {
            if (!window.festaFinalizadaLocal) iniciarFesta();
        };
    })();
    <?php endif; ?>
        
 // Função para alternar as telas principais (Dashboard vs Relatórios)
function openTab(evt, tabName) {
    // 1. Esconde TODAS as seções principais
    const secoes = document.querySelectorAll('.secao-principal');
    secoes.forEach(s => {
        s.style.display = 'none';
    });

    // 2. Mostra a seção que você escolheu
    const alvo = document.getElementById(tabName);
    if (alvo) {
        alvo.style.display = 'block';
    } else {
        console.error("ERRO: Não encontrei nenhuma div com o ID: " + tabName);
    }
}

// Função para alternar as sub-abas dentro de Relatórios (Ver vs Elaborar)
// 1. Função para trocar entre Dashboard e Relatórios Geral
function openTab(evt, tabName) {
    if (evt && evt.preventDefault) {
        evt.preventDefault();
    }
    // Esconde o submenu azul do topo assim que clicas
    const submenu = document.getElementById('submenu-relatorios');
    if (submenu) submenu.classList.add('hidden');

    // ADICIONADO: Reseta a rotação da seta para a posição inicial
    const seta = document.getElementById('seta-relatorios');
    if (seta) seta.style.transform = 'rotate(0deg)';

    // Esconde todas as seções principais (Dashboard, Relatorios_geral, etc)
    const secoes = document.querySelectorAll('.secao-principal');
    secoes.forEach(s => s.style.display = 'none');
    
    // Mostra a seção principal escolhida
    const alvo = document.getElementById(tabName);
    if(alvo) alvo.style.display = 'block';
}

// 2. Função para trocar dentro de relatórios (Ver vs Elaborar)
function mudarSubAba(evt, idSub) {
    if (evt && evt.preventDefault) {
        evt.preventDefault();
    }
    // Esconde todas as sub-seções (.sub-secao)
    const subSecoes = document.querySelectorAll('.sub-secao');
    subSecoes.forEach(s => s.style.display = 'none');
    
    // Mostra a sub-aba desejada
    const subAlvo = document.getElementById(idSub);
    if(subAlvo) subAlvo.style.display = 'block';

    // ATUALIZAÇÃO DE CORES DOS BOTÕES (Abas cinzas/azuis)
    const botoes = document.querySelectorAll('.tab-secundaria');
    botoes.forEach(btn => {
        btn.classList.remove('bg-blue-500', 'text-white');
        btn.classList.add('bg-gray-200', 'text-gray-700');
    });

    // Pinta de azul o botão correspondente na página, mesmo vindo do menu superior
    const botaoCorrespondente = document.querySelector(`button[onclick*="${idSub}"]`);
    if (botaoCorrespondente) {
        botaoCorrespondente.classList.remove('bg-gray-200', 'text-gray-700');
        botaoCorrespondente.classList.add('bg-blue-500', 'text-white');
    }
}

// 3. Função para abrir/fechar o submenu no menu lateral (Toggle)
function toggleSubmenu(id) {
    const menu = document.getElementById(id);
    const seta = document.getElementById('seta-relatorios');
    
    if (menu) {
        menu.classList.toggle('hidden');
        // Gira a seta 180 graus se o menu estiver aberto
        if (seta) {
            seta.style.transform = menu.classList.contains('hidden') ? 'rotate(0deg)' : 'rotate(180deg)';
        }
    }
}
     document.getElementById('formRelatorio').addEventListener('submit', function(e) {
    e.preventDefault();
    const form = this;
    const isEdit = form.querySelector('input[name="id_edicao"]').value !== "";

    Swal.fire({
        title: isEdit ? 'Atualizar Alterações?' : 'Guardar Relatório?',
        text: isEdit ? "As informações antigas serão substituídas." : "Confirma o registo desta actividade?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#16a34a',
        cancelButtonColor: '#d33',
        confirmButtonText: 'Sim, confirmar!',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            // Adiciona o campo que o PHP valida no isset
            const hiddenInput = document.createElement('input');
            hiddenInput.type = 'hidden';
            hiddenInput.name = 'registrar_atividade';
            hiddenInput.value = '1';
            form.appendChild(hiddenInput);
            
            form.submit();
        }
    });
});
        
        // Script para detectar o sucesso vindo do PHP após o recarregamento
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const sucesso = urlParams.get('sucesso');

    if (sucesso) {
        let config = {
            icon: 'success',
            confirmButtonColor: '#16a34a',
            timer: 3000,
            timerProgressBar: true
        };

        if (sucesso === '1') {
            config.title = 'Guardado!';
            config.text = 'A sua actividade foi registada com sucesso.';
        } else if (sucesso === 'atualizado') {
            config.title = 'Atualizado!';
            config.text = 'As alterações foram gravadas com sucesso.';
        } else if (sucesso === 'apagado') {
            config.title = 'Eliminado!';
            config.text = 'O registo foi removido do sistema.';
            config.icon = 'warning';
        }

        Swal.fire(config).then(() => {
            // Limpa a URL para o alerta não repetir ao fazer F5
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
});
        
        function adicionarLinhaAtividade() {
    const container = document.getElementById('container-atividades');
    const div = document.createElement('div');
    div.className = "item-atividade bg-white p-4 border rounded shadow-sm relative mt-4";
    
    div.innerHTML = `
        <button type="button" 
                onclick="this.closest('.item-atividade').remove()" 
                class="absolute top-2 right-2 bg-red-100 hover:bg-red-200 text-red-600 text-[10px] font-bold px-2 py-1 rounded z-10 border border-red-200">
            ✕ Remover
        </button>
        <div class="grid grid-cols-1 gap-3">
            <div>
                <label class="block text-xs font-bold text-blue-600 uppercase">Actividade</label>
                <textarea name="rel_atividades[]" rows="2" class="w-full mt-1 p-2 border rounded-md" required></textarea>
            </div>
            <div>
                <label class="block text-xs font-bold text-green-600 uppercase">Resultados Alcançados</label>
                <textarea name="rel_resultados[]" rows="2" class="w-full mt-1 p-2 border rounded-md" required></textarea>
            </div>
        </div>
    `;
    container.appendChild(div);
}
        
        function confirmarExclusao(id) {
    Swal.fire({
        title: 'Tem certeza?',
        text: "Esta ação não poderá ser revertida!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#3085d6', // Azul
        cancelButtonColor: '#d33',    // Vermelho
        confirmButtonText: 'Sim, apagar!',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Se confirmado, submete o formulário específico pelo ID
            document.getElementById('form-delete-' + id).submit();
        }
    })
}
        
        // Verifica se existe o parâmetro sucesso=apagado na URL
const urlParams = new URLSearchParams(window.location.search);
if (urlParams.get('sucesso') === 'apagado') {
    Swal.fire({
        title: 'Eliminado!',
        text: 'O relatório foi removido com sucesso.',
        icon: 'success',
        timer: 2000,
        showConfirmButton: false
    });
}
        window.onload = function() {
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('editar')) {
        // Força a abertura da aba de elaborar relatório se houver um ID de edição na URL
        document.getElementById('botao-aba-elaborar').click(); 
    }
}
        
        
 // O seu código original de confirmação (antes de enviar)
function confirmarEnvioSemanal(event, form) {
    event.preventDefault(); 
    
    Swal.fire({
        title: 'Enviar para o Relatório Mensal?',
        text: "Este relatório será contabilizado como um dos 4 semanais do mês.",
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#059669',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Sim, enviar!',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            form.submit();
        }
    });
}

// --- PARTE QUE FALTA: ALERTA DE SUCESSO APÓS O RECARREGAMENTO ---
document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(window.location.search);
    if (params.get('sucesso') === 'enviado') {
        Swal.fire({
            title: 'Enviado com Sucesso!',
            text: 'O relatório semanal foi enviado para o consolidado mensal.',
            icon: 'success',
            timer:2000,
            confirmButtonColor: '#059669'
        }).then(() => {
            // Remove o "sucesso=enviado" da URL para não repetir o alerta no F5
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }
});
        
        // Adicione isto junto aos outros tratamentos de status (sucesso/erro)
if (urlParams.get('status') === 'limite') {
    Swal.fire({
        title: 'Limite Atingido!',
        text: 'Você já enviou os 4 relatórios semanais deste mês. Por favor, gere o Relatório Mensal para limpar o sistema.',
        icon: 'warning',
        confirmButtonColor: '#1e3a8a', // Azul FAS
        confirmButtonText: 'Entendido'
    });
}
        

    document.addEventListener("DOMContentLoaded", function() {
        const urlParams = new URLSearchParams(window.location.search);

        // Captura tanto 'secao' quanto 'aba' para garantir compatibilidade
        const secaoAlvo = urlParams.get('secao') || urlParams.get('aba');

        if (secaoAlvo) {
            setTimeout(() => {
                // Verifica se as funções existem antes de chamar
                const temOpenTab = typeof openTab === "function";
                const temMudarSubAba = typeof mudarSubAba === "function";

                if (temOpenTab) {
                    openTab(null, 'relatorios_geral');
                }

                if (temMudarSubAba) {
                    mudarSubAba(null, secaoAlvo);
                }

                // Scroll suave até a seção de relatórios
                const areaRelatorios = document.getElementById('relatorios_geral');
                if (areaRelatorios) {
                    areaRelatorios.scrollIntoView({ behavior: 'smooth' });
                }
            }, 300); // 300ms é o tempo ideal para o DOM renderizar
        }
    });
        
        
    </script>
</body>
</html>
<?php $conn->close(); ?>
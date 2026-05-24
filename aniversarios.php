<?php
session_start();

if (!isset($_SESSION["funcionario_id"]) && !isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}



// 1. BUSCAR ANIVERSARIANTE(S) DE HOJE
$dia_atual = date('d');
$mes_atual = date('m');
$sql_hoje = "SELECT id, nome, funcao, foto FROM funcionarios 
             WHERE DAY(data_nascimento) = ? AND MONTH(data_nascimento) = ?";
$stmt_hoje = $conn->prepare($sql_hoje);
$stmt_hoje->bind_param("ss", $dia_atual, $mes_atual);
$stmt_hoje->execute();
$result_hoje = $stmt_hoje->get_result();

// --- NOVO BLOCO PARA O SISTEMA DE MENSAGENS ---

// Pegar o ID do funcionário logado
$id_logado = $_SESSION["funcionario_id"] ?? null;

// Inicializar variáveis para o HTML não dar erro
$is_aniversariante = false;
$mensagens_niver = null;

if ($id_logado) {
    // Verificar se o logado está na lista de aniversariantes de hoje
    $check_niver = "SELECT id FROM funcionarios WHERE id = ? AND DAY(data_nascimento) = ? AND MONTH(data_nascimento) = ?";
    $stmt_check = $conn->prepare($check_niver);
    $stmt_check->bind_param("iss", $id_logado, $dia_atual, $mes_atual);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();

    if ($res_check->num_rows > 0) {
        $is_aniversariante = true;

        // Agora sim, buscar as mensagens destinadas a ele que ainda não foram lidas
        // Nota: Certifique-se que a tabela 'mensagens_aniversario' existe
        $sql_msg = "SELECT id, mensagem, remetente FROM mensagens_aniversario 
                    WHERE id_destinatario = ? AND lida_em IS NULL";
        $stmt_msg = $conn->prepare($sql_msg);
        $stmt_msg->bind_param("i", $id_logado);
        $stmt_msg->execute();
        $mensagens_niver = $stmt_msg->get_result();
    }
}

// 2. BUSCAR ANIVERSARIANTE(S) DO MÊS
$sql_aniversariantes = "SELECT id, nome, funcao, foto, data_nascimento 
                       FROM funcionarios 
                       WHERE MONTH(data_nascimento) = ? 
                       ORDER BY DAY(data_nascimento)";
$stmt_mes = $conn->prepare($sql_aniversariantes);
$stmt_mes->bind_param("s", $mes_atual);
$stmt_mes->execute();
$result_aniversariantes = $stmt_mes->get_result();

// 3. BUSCAR PRÓXIMOS 7 DIAS
$sql_proximos = "SELECT id, nome, funcao, foto, data_nascimento,
                DATEDIFF(DATE_ADD(data_nascimento, INTERVAL TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) + 1 YEAR), CURDATE()) % 365 as dias_restantes
                FROM funcionarios 
                HAVING dias_restantes BETWEEN 1 AND 7
                ORDER BY dias_restantes";
$result_proximos = $conn->query($sql_proximos);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Aniversários - GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .birthday-card { transition: transform 0.3s ease; }
        .birthday-card:hover { transform: translateY(-5px); }
        .celebration-bg {
            background: linear-gradient(135deg, #3b82f6 0%, #2563eb 100%);
            position: relative;
            overflow: hidden;
        }
        .celebration-bg::before {
            content: "🎉";
            position: absolute;
            font-size: 5rem;
            opacity: 0.1;
            right: 10px;
            bottom: -10px;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php 
    require_once 'header.php';
    isset($_SESSION["admin_id"]) ? mostrarHeader('admin') : mostrarHeader('funcionario');
    ?>

    <main class="container mx-auto py-6 px-4">
        
        <?php if ($result_hoje->num_rows > 0): ?>
            <?php while($hoje = $result_hoje->fetch_assoc()): ?>
            <div class="mb-10 celebration-bg rounded-2xl p-8 text-white shadow-xl flex flex-col md:flex-row items-center gap-8 border-4 border-yellow-400">
                <div class="w-48 h-48 md:w-56 md:h-56 rounded-full border-8 border-white/30 overflow-hidden shadow-2xl bg-white">
                    <?php if ($hoje['foto']): ?>
                        <img src="<?php echo htmlspecialchars($hoje['foto']); ?>" class="w-full h-full object-cover">
                    <?php else: ?>
                        <div class="w-full h-full flex items-center justify-center bg-gray-200 text-6xl">👤</div>
                    <?php endif; ?>
                </div>
                <div class="text-center md:text-left flex-1">
                    <span class="bg-yellow-400 text-blue-900 px-4 py-1 rounded-full font-bold text-sm uppercase tracking-wider">Aniversariante do Dia!</span>
                    <h2 class="text-4xl md:text-5xl font-bold mt-4 mb-2">Parabéns, <?php echo htmlspecialchars($hoje['nome']); ?>!</h2>
                    <p class="text-xl opacity-90 mb-6"><?php echo htmlspecialchars($hoje['funcao']); ?></p>
                    <blockquote class="italic text-lg border-l-4 border-white/50 pl-4 py-2">
                        "Em nome do FAS Namibe, desejamos-lhe um dia repleto de alegria, saúde e muito sucesso. Obrigado por fazer parte da nossa equipa!"
                    </blockquote>
                </div>
            </div>
            <?php endwhile; ?>
        <?php endif; ?>

        <div class="mb-10">
            <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
                <span class="text-2xl">📅</span> Próximos Aniversários (7 dias)
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php if ($result_proximos->num_rows > 0): ?>
                    <?php while($prox = $result_proximos->fetch_assoc()): ?>
                        <div class="bg-white rounded-xl shadow-sm p-5 border border-gray-100 birthday-card flex items-center gap-4">
                            <div class="w-16 h-16 rounded-full overflow-hidden flex-shrink-0 bg-gray-50 border">
                                <img src="<?php echo $prox['foto'] ? htmlspecialchars($prox['foto']) : 'imagens/default-user.png'; ?>" class="w-full h-full object-cover">
                            </div>
                            <div>
                                <h4 class="font-bold text-gray-800"><?php echo htmlspecialchars($prox['nome']); ?></h4>
                                <p class="text-xs text-gray-500 mb-1"><?php echo htmlspecialchars($prox['funcao']); ?></p>
                                <span class="text-sm font-semibold text-blue-600">Faltam <?php echo $prox['dias_restantes']; ?> dias</span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <p class="text-gray-500 italic">Sem eventos previstos para esta semana.</p>
                <?php endif; ?>
            </div>
        </div>

        <div>
            <h3 class="text-xl font-semibold text-gray-800 mb-6 flex items-center gap-2">
                <span class="text-2xl">🎂</span> Todos os Aniversariantes de <?php echo strftime('%B'); ?>
            </h3>
            <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-5 gap-4">
                <?php while($mes = $result_aniversariantes->fetch_assoc()): ?>
                    <div class="bg-white rounded-lg p-4 text-center shadow-sm border border-gray-100 birthday-card">
                        <div class="w-20 h-20 mx-auto rounded-full overflow-hidden mb-3 border-2 border-blue-100">
                            <img src="<?php echo $mes['foto'] ? htmlspecialchars($mes['foto']) : 'imagens/default-user.png'; ?>" class="w-full h-full object-cover">
                        </div>
                        <h5 class="text-sm font-bold text-gray-800 truncate"><?php echo htmlspecialchars($mes['nome']); ?></h5>
                        <p class="text-xs text-blue-500 font-medium"><?php echo date('d/m', strtotime($mes['data_nascimento'])); ?></p>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-6 mt-12 text-center text-sm">
        <p>© 2026 FAS Namibe. Todos os direitos reservados.</p>
    </footer>
</body>
</html>
<?php $conn->close(); ?>
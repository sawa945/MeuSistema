<?php
session_start();

// 1. Verificação de Sessão
if (!isset($_SESSION["funcionario_id"]) && !isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// 2. Configurações da base de dados
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// Define o ID do utilizador logado
$user_id = $_SESSION['funcionario_id'] ?? $_SESSION['admin_id'];
$tipo_usuario = isset($_SESSION["admin_id"]) ? 'admin' : 'funcionario';

$status_envio = ""; // Variável para controlar o SweetAlert

// 3. Lógica de Processamento
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['acao']) && $_POST['acao'] == 'solicitar') {
    $data_inicio = $_POST['data_inicio'];
    $data_fim    = $_POST['data_fim'];
    $tipo        = $_POST['tipo'];
    $descricao   = $conn->real_escape_string($_POST['descricao']);
    $nome_ficheiro = null;

    if (isset($_FILES['comprovativo']) && $_FILES['comprovativo']['error'] == 0) {
        $diretorio = "uploads/comprovativos/";
        if (!is_dir($diretorio)) { mkdir($diretorio, 0777, true); }
        $extensao = pathinfo($_FILES['comprovativo']['name'], PATHINFO_EXTENSION);
        $nome_ficheiro = "comp_" . $user_id . "_" . time() . "." . $extensao;
        move_uploaded_file($_FILES['comprovativo']['tmp_name'], $diretorio . $nome_ficheiro);
    }

    $sql = "INSERT INTO feriados_ausencias (funcionario_id, data_inicio, data_fim, tipo, descricao, comprovativo, status) 
            VALUES (?, ?, ?, ?, ?, ?, 'pendente')";
    
    $stmt = $conn->prepare($sql);
    if($stmt) {
        $stmt->bind_param("isssss", $user_id, $data_inicio, $data_fim, $tipo, $descricao, $nome_ficheiro);
        if ($stmt->execute()) {
            $status_envio = "sucesso";
        } else {
            $status_envio = "erro";
        }
        $stmt->close();
    }
}

// 4. Busca o histórico
$sql_h = "SELECT * FROM feriados_ausencias WHERE funcionario_id = ? ORDER BY id DESC";
$stmt_h = $conn->prepare($sql_h);
$stmt_h->bind_param("i", $user_id);
$stmt_h->execute();
$historico = $stmt_h->get_result();

// Carregar o Header oficial do GEREFASN
require_once 'header.php'; 
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar Ausência | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .form-card { background: white; border-radius: 8px; box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); border-bottom: 4px solid #2563eb; }
        .input-fas { width: 100%; background-color: #f9fafb; border: 1px solid #e5e7eb; padding: 10px; border-radius: 6px; font-size: 14px; outline: none; transition: all 0.3s; }
        .input-fas:focus { border-color: #2563eb; ring: 2px; ring-color: #2563eb; }
    </style>
</head>
<body class="bg-gray-100">

    <?php mostrarHeader($tipo_usuario); ?>

    <div class="container mx-auto px-4 py-8">
        
        <div class="mb-6 flex justify-between items-center">
            <h2 class="text-2xl font-bold text-gray-800">Minhas Ausências</h2>
            <a href="perfil.php" class="inline-flex items-center gap-2 bg-[#2563eb] hover:bg-[#1d4ed8] text-white text-xs font-bold py-2 px-4 rounded-lg shadow-sm transition-all uppercase tracking-wider">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
                Voltar
            </a>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            
            <div class="lg:col-span-4">
                <div class="form-card p-6">
                    <h3 class="text-lg font-bold text-gray-700 mb-4 flex items-center gap-2">
                        <span>📅</span> Nova Solicitação
                    </h3>
                    <form action="solicitar_ausencia.php" method="POST" enctype="multipart/form-data" class="space-y-4">
                        <input type="hidden" name="acao" value="solicitar">
                        
                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Início</label>
                                <input type="date" name="data_inicio" required class="input-fas">
                            </div>
                            <div>
                                <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Fim</label>
                                <input type="date" name="data_fim" required class="input-fas">
                            </div>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Motivo</label>
                            <select name="tipo" class="input-fas" required>
                                <option value="Feriado">Feriado</option>
                   				<option value="Férias">Férias</option>
                                <option value="Doença">Atestado Médico / Doença</option>
                                <option value="Casamento">Licença de Casamento</option>
                                <option value="Luto">Luto (Falecimento)</option>
                                <option value="Particular">Assuntos Particulares</option>
                                <option value="Outros">Outros</option>
                            </select>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider">Descrição</label>
                            <textarea name="descricao" rows="3" required class="input-fas" placeholder="Detalhes da ausência..."></textarea>
                        </div>

                        <div>
                            <label class="text-[10px] font-bold text-gray-400 uppercase tracking-wider text-blue-600">Anexo (PDF/JPG)</label>
                            <input type="file" name="comprovativo" class="block w-full text-xs text-gray-400 mt-1">
                        </div>

                        <button type="submit" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-lg shadow-md transition-all uppercase text-sm tracking-widest">
                            Enviar Pedido
                        </button>
                    </form>
                </div>
            </div>

            <div class="lg:col-span-8">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden">
                    <div class="p-4 border-b bg-gray-50/50 flex justify-between items-center">
                        <h3 class="font-bold text-gray-700 flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            As Minhas Solicitações
                        </h3>
                        <span class="text-[10px] font-bold text-blue-600 bg-blue-50 px-2 py-1 rounded">Total: <?php echo $historico->num_rows; ?></span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead>
                                <tr class="text-[10px] font-bold text-gray-400 uppercase tracking-widest border-b bg-gray-50">
                                    <th class="p-4">Datas</th>
                                    <th class="p-4">Tipo</th>
                                    <th class="p-4">Estado</th>
                                    <th class="p-4 text-center">Feedback do FAS</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-50 text-sm">
                                <?php while($row = $historico->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50/80 transition-colors">
                                    <td class="p-4">
                                        <span class="font-bold text-gray-700"><?php echo date('d/m/Y', strtotime($row['data_inicio'])); ?></span>
                                        <span class="text-[10px] text-gray-400 block italic">até <?php echo date('d/m/Y', strtotime($row['data_fim'])); ?></span>
                                    </td>
                                    <td class="p-4 text-gray-600 font-medium"><?php echo htmlspecialchars($row['tipo'] ?? '---'); ?></td>
                                    <td class="p-4">
                                        <?php 
                                            $st = strtolower($row['status'] ?? 'pendente');
                                            $cor = ($st == 'aprovado') ? 'bg-green-100 text-green-700' : (($st == 'reprovado') ? 'bg-red-100 text-red-700' : 'bg-yellow-100 text-yellow-700');
                                        ?>
                                        <span class="<?php echo $cor; ?> px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-tighter">
                                            <?php echo strtoupper($st); ?>
                                        </span>
                                    </td>
                                    <td class="p-4 text-center text-gray-400 italic text-xs">
                                        <?php echo htmlspecialchars($row['resposta_gestor'] ?? 'Em análise...'); ?>
                                    </td>
                                </tr>
                                <?php endwhile; ?>
                                <?php if($historico->num_rows == 0): ?>
                                    <tr><td colspan="4" class="p-20 text-center text-gray-400 italic">Nenhuma solicitação encontrada.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const statusEnvio = "<?php echo $status_envio; ?>";

        if (statusEnvio === "sucesso") {
            Swal.fire({
                title: "Solicitação Enviada!",
                text: "O seu pedido foi registado com sucesso no GEREFASN.",
                icon: "success",
                timer:2000,
                confirmButtonColor: "#2563eb",
                confirmButtonText: "Excelente",
                fontFamily: 'Poppins'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = 'solicitar_ausencia.php';
                }
            });
        } else if (statusEnvio === "erro") {
            Swal.fire({
                title: "Erro no Sistema",
                text: "Não foi possível processar o seu pedido. Verifique os dados ou o tamanho do anexo.",
                icon: "error",
                confirmButtonColor: "#dc2626",
                confirmButtonText: "Tentar Novamente",
                fontFamily: 'Poppins'
            });
        }
    });
    </script>

</body>
</html>
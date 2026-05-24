<?php
session_start();

// Verifica se o usuário está logado como admin
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

$mensagem = "";
$tipo_mensagem = "";

// --- 1. LÓGICA PARA CARREGAR DADOS EM MODO EDIÇÃO ---
$edit_mode = false;
$id_edit = "";
$nome_val = "";
$email_val = "";
$funcao_val = "";

if (isset($_GET['id'])) {
    $edit_mode = true;
    $id_edit = $_GET['id'];
    
    // Busca os dados do funcionário para preencher o form
    $stmt_load = $conn->prepare("SELECT nome, email, funcao FROM funcionarios WHERE id = ?");
    $stmt_load->bind_param("i", $id_edit);
    $stmt_load->execute();
    $result_load = $stmt_load->get_result();
    
    if ($f = $result_load->fetch_assoc()) {
        $nome_val = $f['nome'];
        $email_val = $f['email'];
        $funcao_val = $f['funcao'];
    }
}

// --- 2. PROCESSAMENTO DO FORMULÁRIO (SALVAR OU ATUALIZAR) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nome = $_POST["nome"];
    $email = $_POST["email"];
    $funcao = $_POST["funcao"];
    
   try {
        // Definimos a senha padrão e o hash fora para usar em ambos os casos
        $senha_padrao = "123456";
        $senha_hash = password_hash($senha_padrao, PASSWORD_DEFAULT);

        if (isset($_POST['update_id']) && !empty($_POST['update_id'])) {
            // MODO ATUALIZAÇÃO (Agora inclui a senha)
            $id_update = $_POST['update_id'];
            // Adicionei "senha = ?" ao SQL
            $sql = "UPDATE funcionarios SET nome = ?, email = ?, funcao = ?, senha = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            // Adicionei mais um "s" no bind_param e a variável $senha_hash
            $stmt->bind_param("ssssi", $nome, $email, $funcao, $senha_hash, $id_update);
            
            if ($stmt->execute()) {
                $mensagem = "Dados actualizados com sucesso! Senha padrão: 123456";
                $tipo_mensagem = "success";
                $nome_val = $nome; $email_val = $email; $funcao_val = $funcao;
            }
        } else {
            // MODO NOVO CADASTRO
            $sql = "INSERT INTO funcionarios (nome, email, funcao, senha) VALUES (?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssss", $nome, $email, $funcao, $senha_hash);
            
            if ($stmt->execute()) {
                $mensagem = "Funcionário cadastrado com sucesso! Senha padrão: 123456";
                $tipo_mensagem = "success";
                $nome_val = ""; $email_val = ""; $funcao_val = "";
            }
        }
    } catch (mysqli_sql_exception $e) {
        if ($e->getCode() == 1062) {
            $mensagem = "Este e-mail já está cadastrado no sistema.";
            $tipo_mensagem = "warning";
        } else {
            $mensagem = "Erro: " . $e->getMessage();
            $tipo_mensagem = "error";
        }
    }
}



?>


<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Funcionário - GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100">
<?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="container mx-auto py-6 px-4">
       <h2 class="text-2xl font-bold">
            <?php echo $edit_mode ? "Editar Dados do Funcionário" : "Cadastrar Novo Funcionário"; ?>
       </h2>

        <div class="bg-white rounded-lg shadow-md p-6">
           <form method="POST" class="space-y-4">
    <input type="hidden" name="update_id" value="<?php echo $id_edit; ?>">

    <div>
        <label for="nome" class="block text-sm font-medium text-gray-700">Nome Completo</label>
        <input type="text" name="nome" value="<?php echo htmlspecialchars($nome_val); ?>" required
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2 border">
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
        <input type="email" name="email" value="<?php echo htmlspecialchars($email_val); ?>" required
               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2 border">
    </div>

    <div>
        <label for="funcao" class="block text-sm font-medium text-gray-700">Função</label>
        <select id="funcao" name="funcao" required
                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 p-2 border">
            <option value="">Selecione a função...</option>
            <option value="Directora Provincial" <?php echo ($funcao_val == 'Directora Provincial') ? 'selected' : ''; ?>>Directora Provincial</option>
            <option value="Assistente de Desenvolvimento Local" <?php echo ($funcao_val == 'Assistente de Desenvolvimento Local') ? 'selected' : ''; ?>>Assistente de Desenvolvimento Local</option>
            <option value="Assistente de Dados" <?php echo ($funcao_val == 'Assistente de Dados') ? 'selected' : ''; ?>>Assistente de Dados</option>
            <option value="Motorista" <?php echo ($funcao_val == 'Motorista') ? 'selected' : ''; ?>>Motorista</option>
            <option value="Assistente de Finanças" <?php echo ($funcao_val == 'Assistente de Finanças') ? 'selected' : ''; ?>>Assistente de Finanças</option>
            <option value="Recepcionista" <?php echo ($funcao_val == 'Recepcionista') ? 'selected' : ''; ?>>Recepcionista</option>
            <option value="Estagiário(a)" <?php echo ($funcao_val == 'Estagiário(a)') ? 'selected' : ''; ?>>Estagiário(a)</option>
        </select>
    </div>

 <div class="flex flex-col md:flex-row items-center gap-4 pt-6 border-t border-gray-100">
        <!-- Botão Principal: Salvar/Guardar (VERDE) -->
        <button type="submit" 
                class="w-full md:flex-1 bg-emerald-600 text-white font-bold py-3 px-6 rounded-xl shadow-lg shadow-emerald-100 hover:bg-emerald-700 hover:-translate-y-0.5 focus:ring-4 focus:ring-emerald-300 transition-all duration-300 flex items-center justify-center gap-2">
            <span class="whitespace-nowrap"><?php echo $edit_mode ? "Salvar Alterações" : "Guardar Funcionário"; ?></span>
        </button>

        <!-- Botão Secundário: Ver Lista (AZUL) -->
        <a href="lista_funcionarios.php" 
           class="w-full md:flex-1 bg-blue-600 text-white font-medium py-3 px-6 rounded-xl shadow-md shadow-blue-100 hover:bg-blue-700 hover:-translate-y-0.5 focus:ring-4 focus:ring-blue-300 transition-all duration-300 flex items-center justify-center gap-2 text-center">
            <span>Ver Lista</span>
        </a>

        <!-- Botão de Apoio: Voltar (VERMELHO) -->
        <a href="admin.php" 
           class="w-full md:flex-1 bg-red-500 text-white font-medium py-3 px-6 rounded-xl shadow-md shadow-red-100 hover:bg-red-600 hover:-translate-y-0.5 focus:ring-4 focus:ring-red-300 transition-all duration-300 flex items-center justify-center gap-2 text-center">
            <span>Voltar</span>
        </a>
    </div>
</form>
    </main>

    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>

   <?php if (isset($mensagem) && $mensagem !== ""): ?>
    <script>
        Swal.fire({
            title: '<?php echo ($tipo_mensagem === "success" ? "Sucesso!" : "Atenção!"); ?>',
            text: '<?php echo $mensagem; ?>',
            icon: '<?php echo $tipo_mensagem; ?>',
            timer: 2000,
            confirmButtonColor: '#2563eb',
            confirmButtonText: 'Continuar'
        }).then((result) => {
            // Se a operação foi um sucesso, limpamos e voltamos para a home
            <?php if ($tipo_mensagem === "success"): ?>
                if (result.isConfirmed || result.isDismissed) {
                    window.location.href = 'admin.php';
                }
            <?php endif; ?>
        });
        
    </script>
    <?php endif; ?>

</body>
</html>

<?php
$conn->close();
?> 
<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Se já estiver logado como admin, redireciona
if (isset($_SESSION["admin_id"])) {
    header("Location: admin.php");
    exit();
}

// Se já estiver logado como funcionário, redireciona
if (isset($_SESSION["funcionario_id"])) {
    header("Location: dashboard_funcionario.php");
    exit();
}

// Configurações da base de dados
 $servername = "sql211.infinityfree.com";
 $username = "if0_41739710";
 $password = "6NXPHSLrJuFsAw";
 $dbname = "if0_41739710_efectividade";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Processa o login
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var($_POST["email"], FILTER_SANITIZE_EMAIL);
    $senha = $_POST["senha"];

    // Primeiro, verifica se é um admin
    $sql_admin = "SELECT id, nome, senha FROM administradores WHERE email = ?";
    $stmt = $conn->prepare($sql_admin);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result_admin = $stmt->get_result();

    if ($result_admin->num_rows == 1) {
        $admin = $result_admin->fetch_assoc();
        if ($senha === $admin['senha']) {
            $_SESSION["admin_id"] = $admin['id'];
            $_SESSION["admin_nome"] = $admin['nome'];
            header("Location: admin.php");
            exit();
        }
    }

    // Se não for admin, verifica se é funcionário
    $sql_funcionario = "SELECT id, nome, funcao, senha FROM funcionarios WHERE email = ?";
    $stmt = $conn->prepare($sql_funcionario);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result_funcionario = $stmt->get_result();

    if ($result_funcionario->num_rows == 1) {
        $funcionario = $result_funcionario->fetch_assoc();
        if (password_verify($senha, $funcionario['senha'])) {
            $_SESSION["funcionario_id"] = $funcionario['id'];
            $_SESSION["funcionario_nome"] = $funcionario['nome'];
            $_SESSION["funcionario_funcao"] = $funcionario['funcao'];
            header("Location: dashboard_funcionario.php");
            exit();
        }
    }

    // Se chegou aqui, as credenciais estão incorretas
    $erro = "Email ou senha incorretos.";
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | GEREFASN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; }
        .bg-custom-blue { background-color: #003380; } /* Azul institucional FAS */
    </style>
</head>
<body class="bg-gray-100 flex items-center justify-center min-h-screen p-4">

    <!-- Container Principal -->
    <div class="bg-white rounded-3xl shadow-2xl flex flex-col md:flex-row max-w-4xl w-full overflow-hidden">
        
        <!-- Coluna Esquerda: Identidade Visual -->
        <div class="bg-custom-blue md:w-1/2 p-12 flex flex-col items-center justify-center text-white text-center relative">
            <div class="relative z-10">
               <!-- Logótipo GEREFASN -->
              <div class="mb-1 flex justify-center">
                <div class="p-2 inline-block">
                    <img src="imagens/logoge.png" 
                         alt="Logotipo GEREFASN" 
                         class="w-64 h-auto object-contain drop-shadow-xl filter saturate-150 brightness-105">
                </div>
            </div>
                <h1 class="text-4xl font-bold tracking-wider mb-8">GEREFASN 1.0</h1>
                <p class="text-sm font-light uppercase tracking-widest mb-4">SISTEMA DE GESTÃO</p>
                <p class="text-sm font-light uppercase tracking-widest mb-4">DE FUNCIONÁRIOS</p>
               
               <div class="flex items-center justify-center w-full my-4">
                    <div class="flex-grow border-t-2 border-white opacity-80"></div>
                    <span class="flex-shrink mx-4 text-lg font-medium tracking-widest whitespace-nowrap">
                        FAS NAMIBE
                    </span>
                    <div class="flex-grow border-t-2 border-white opacity-80"></div>
                </div>
            </div>
            <!-- Padrão de fundo subtil -->
                <div class="absolute bottom-0 left-0 w-full overflow-hidden pointer-events-none">
                <!-- A chama posicionada no canto inferior esquerdo -->
                <img src="imagens/fasbrancofundo.jpg" 
                     alt="Chama FAS" 
                     class="w-64 h-auto opacity-15 -mb-6 -ml-6 transform -rotate-12 filter grayscale-[20%] brightness-125">
            </div>
            
        </div>

        <!-- Coluna Direita: Formulário -->
        <div class="md:w-1/2 p-10 md:p-16 flex flex-col justify-center">
            <div class="mb-8">
                <h2 class="text-2xl font-bold text-blue-900">Bem-vindo de volta!</h2>
                <p class="text-gray-500">Acesse sua conta para continuar</p>
            </div>

            <form action="index.php" method="POST" class="space-y-6">
                <!-- Campo Usuário -->
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fas fa-user"></i>
                    </span>
                    <input type="email" name="email" required
                        class="w-full pl-10 pr-4 py-3 border-b-2 border-gray-200 focus:border-blue-600 outline-none transition-colors"
                        placeholder="Usuário (E-mail)"
                        value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                </div>

                <!-- Campo Senha -->
                <div class="relative">
                    <span class="absolute inset-y-0 left-0 flex items-center pl-3 text-gray-400">
                        <i class="fas fa-lock"></i>
                    </span>
                    <input type="password" name="senha" id="senha" required
                        class="w-full pl-10 pr-10 py-3 border-b-2 border-gray-200 focus:border-blue-600 outline-none transition-colors"
                        placeholder="Insira a sua senha">
                    <span class="absolute inset-y-0 right-0 flex items-center pr-3 cursor-pointer text-gray-400 hover:text-blue-600" onclick="togglePassword()">
                        <i class="fas fa-eye" id="eye-icon"></i>
                    </span>
                </div>

                <!-- Opções Adicionais -->
                <div class="flex items-center justify-between text-sm">
                    <label class="flex items-center text-gray-600 cursor-pointer">
                        <input type="checkbox" class="rounded border-gray-300 text-blue-600 mr-2">
                        Lembrar-me
                    </label>
                    <a href="recuperar_senha.php" class="text-blue-700 hover:underline font-medium">Esqueci minha senha</a>
                </div>

                <!-- Botão Entrar -->
                <button type="submit" 
                    class="w-full bg-blue-700 hover:bg-blue-800 text-white font-bold py-3 rounded-lg shadow-lg transform transition active:scale-95">
                    Entrar
                </button>
            </form>

            <div class="mt-12 text-center">
                <p class="text-[10px] text-gray-400 uppercase tracking-widest font-bold">
                    Instituto de Desenvolvimento Local FAS-NAMIBE
                </p>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        function togglePassword() {
            const input = document.getElementById('senha');
            const icon = document.getElementById('eye-icon');
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.replace('fa-eye', 'fa-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.replace('fa-eye-slash', 'fa-eye');
            }
        }

        // Alerta de Erro caso venha do PHP
        <?php if ($erro): ?>
        Swal.fire({
            icon: 'error',
            title: 'Erro de Acesso',
            text: '<?php echo $erro; ?>',
            confirmButtonColor: '#1d4ed8'
        });
        <?php endif; ?>
    </script>
</body>
</html>
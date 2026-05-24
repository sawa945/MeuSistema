<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurações da base de dados
 $servername = "sql211.infinityfree.com";
 $username = "if0_41739710";
 $password = "6NXPHSLrJuFsAw";
 $dbname = "if0_41739710_efectividade";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

$mensagem = '';
$tipo_mensagem = '';
$token_valido = false;
$email = '';

// Verifica se o token foi fornecido
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    
    // Verifica se o token é válido e não expirou
    $sql = "SELECT email FROM recuperacao_senha WHERE token = ? AND expira > NOW() AND usado = FALSE";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        $token_valido = true;
        $row = $result->fetch_assoc();
        $email = $row['email'];
    } else {
        $mensagem = "Link inválido ou expirado. Por favor, solicite um novo link de recuperação.";
        $tipo_mensagem = "error";
    }
}

// Processa o formulário de redefinição de senha
if ($_SERVER["REQUEST_METHOD"] == "POST" && $token_valido) {
    $nova_senha = $_POST['nova_senha'];
    $confirmar_senha = $_POST['confirmar_senha'];
    
    if ($nova_senha === $confirmar_senha) {
        // Hash da nova senha
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        
        // Atualiza a senha na tabela de administradores
        $sql_admin = "UPDATE administradores SET senha = ? WHERE email = ?";
        $stmt = $conn->prepare($sql_admin);
        $stmt->bind_param("ss", $senha_hash, $email);
        $stmt->execute();
        
        // Atualiza a senha na tabela de funcionários
        $sql_funcionario = "UPDATE funcionarios SET senha = ? WHERE email = ?";
        $stmt = $conn->prepare($sql_funcionario);
        $stmt->bind_param("ss", $senha_hash, $email);
        $stmt->execute();
        
        // Marca o token como usado
        $sql_token = "UPDATE recuperacao_senha SET usado = TRUE WHERE token = ?";
        $stmt = $conn->prepare($sql_token);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        
        $mensagem = "Senha atualizada com sucesso! Você já pode fazer login com sua nova senha.";
        $tipo_mensagem = "success";
        $token_valido = false; // Desabilita o formulário após a atualização
    } else {
        $mensagem = "As senhas não coincidem. Por favor, tente novamente.";
        $tipo_mensagem = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Redefinir Senha | Sistema de Controle de Efectividade</title>
    <link rel="stylesheet" href="styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
</head>
<body>
    <div class="container">
        <div class="form-container">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <img src="imagens/fasbranco.jpg" alt="Logotipo" style="max-width: 100px; height: auto;">
            </div>

            <div class="form-header">
                <h1>Redefinir Senha</h1>
                <p>Crie uma nova senha para sua conta</p>
            </div>

            <?php if ($mensagem): ?>
                <div class="alert alert-<?php echo $tipo_mensagem === 'success' ? 'success' : 'danger'; ?>">
                    <?php echo $mensagem; ?>
                </div>
            <?php endif; ?>

            <?php if ($token_valido): ?>
                <form action="redefinir_senha.php?token=<?php echo htmlspecialchars($token); ?>" method="POST">
                    <div class="form-group">
                        <label for="nova_senha">Nova Senha</label>
                        <input type="password" id="nova_senha" name="nova_senha" placeholder="Digite sua nova senha" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label for="confirmar_senha">Confirmar Nova Senha</label>
                        <input type="password" id="confirmar_senha" name="confirmar_senha" placeholder="Confirme sua nova senha" required minlength="6">
                    </div>

                    <button type="submit" class="submit-btn">Redefinir Senha</button>
                </form>
            <?php endif; ?>

            <div style="text-align: center; margin-top: 1rem;">
                <a href="login.php" style="color: var(--primary-color); text-decoration: none;">Voltar para o Login</a>
            </div>
        </div>
    </div>
</body>
</html>
<?php $conn->close(); ?> 
<?php
session_start();

// Configurações diretas para evitar erro de inclusão
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Erro crítico: A conexão com a base de dados falhou: " . $conn->connect_error);
}

if (!isset($_SESSION["funcionario_id"])) {
    header("Location: index.php");
    exit();
}
// ... resto do código igual

$mensagem_swal = ""; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nova_senha = $_POST['nova_senha'];
    $confirmar = $_POST['confirmar_senha'];

    // Regex: Maiúsculas, Minúsculas, Números e Especiais (Mín. 8)
    $regex = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$/';

    if (!preg_match($regex, $nova_senha)) {
        $mensagem_swal = "Swal.fire({
            title: 'Senha Fraca!',
            text: 'A senha deve conter letras maiúsculas, minúsculas, números e símbolos.',
            icon: 'warning',
            confirmButtonColor: '#3b82f6'
        });";
    } elseif ($nova_senha !== $confirmar) {
        $mensagem_swal = "Swal.fire({
            title: 'Erro!',
            text: 'As senhas digitadas não coincidem.',
            icon: 'error',
            confirmButtonColor: '#3b82f6'
        });";
    } elseif ($nova_senha === '123456') {
        $mensagem_swal = "Swal.fire({
            title: 'Atenção!',
            text: 'Por segurança, você não pode usar a senha padrão 123456.',
            icon: 'info',
            confirmButtonColor: '#3b82f6'
        });";
    } else {
        $hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE funcionarios SET senha = ? WHERE id = ?");
        $stmt->bind_param("si", $hash, $_SESSION["funcionario_id"]);
        
        if ($stmt->execute()) {
            $mensagem_swal = "Swal.fire({
                title: 'Sucesso!',
                text: 'Senha atualizada com sucesso. Bem-vindo ao GEREFASN 1.0!',
                icon: 'success',
                timer: 3000, // 3 segundos antes de fechar sozinho
                timerProgressBar: true,
                showConfirmButton: false, // Esconde o botão para parecer automático
                willClose: () => {
                window.location.href = 'dashboard_funcionario.php';
            });";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta charset="utf-8">
    <title>Segurança | GEREFASN 1.0</title>
    <link rel="stylesheet" href="admin-styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="login-container">
        <div class="card">
            <div class="login-logo">
                <img src="imagens/fasbranco.jpg" alt="Logotipo FAS" class="logo" width="100" height="100">
            </div>

            <h2 class="login-title">Actualizar Senha</h2>
            <p style="text-align: center; color: #666; font-size: 0.85rem; margin-bottom: 20px;">
                Identificamos que você ainda usa a senha padrão. <br> 
                <strong>Crie uma nova senha segura para continuar.</strong>
            </p>

            <form method="POST">
                <div class="form-group">
                    <label for="nova_senha">Nova Senha</label>
                    <input type="password" id="nova_senha" name="nova_senha" 
                           placeholder="Mínimo 8 caracteres (A, a, 1, #)" required>
                </div>

                <div class="form-group">
                    <label for="confirmar_senha">Confirmar Nova Senha</label>
                    <input type="password" id="confirmar_senha" name="confirmar_senha" 
                           placeholder="Repita a nova senha" required>
                </div>

                <button type="submit" class="btn">Confirmar</button>
            </form>

            <div class="login-footer mt-20">
                <p>INSTITUTO DE DESENVOLVIMENTO LOCAL FAS-NAMIBE</p>
            </div>
        </div>
    </div>

    <script>
        <?php if ($mensagem_swal): ?>
            window.onload = function() {
                <?php echo $mensagem_swal; ?>
            };
        <?php endif; ?>
    </script>
</body>
</html>
<?php 
// Verifica se a variável existe antes de tentar fechar
if (isset($conn) && $conn instanceof mysqli) {
    $conn->close(); 
}
?>
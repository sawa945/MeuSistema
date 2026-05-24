<?php
session_start();
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Configurações da base de dados
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = filter_var($_POST["email"], FILTER_SANITIZE_EMAIL);
    
    // 1. Procuramos o ID (funcionário ou administrador)
    $sql = "SELECT id, 'fun' as tipo FROM funcionarios WHERE email = ? 
            UNION 
            SELECT id, 'adm' as tipo FROM administradores WHERE email = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $email, $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($user = $result->fetch_assoc()) {
        $user_id = $user['id'];
        $token = bin2hex(random_bytes(32));
        $expira = date('Y-m-d H:i:s', strtotime('+1 hour'));
        
        // 2. Inserir o token na tabela
        $sql_token = "INSERT INTO recuperacao_senha (funcionario_id, email, token, data_expiracao) VALUES (?, ?, ?, ?)";
        $stmt_token = $conn->prepare($sql_token);
        $stmt_token->bind_param("isss", $user_id, $email, $token, $expira);
        
        if ($stmt_token->execute()) {
            // 3. Envio de email apenas se a inserção no banco funcionar
            $PHPMailer = new PHPMailer(true);
            try {
                $PHPMailer->isSMTP();
                $PHPMailer->Host = 'sandbox.smtp.mailtrap.io'; // Note que aqui é 'sandbox'
                $PHPMailer->SMTPAuth = true;
                $PHPMailer->Username = 'SEU_USER_DO_SANDBOX';  // Copie do painel Inboxes
                $PHPMailer->Password = 'SUA_SENHA_DO_SANDBOX'; // Copie do painel Inboxes
                $PHPMailer->Port = 2525;                       // Esta porta costuma ser liberada no InfinityFree

                $PHPMailer->setFrom('noreply@demomailtrap.co', 'GEREFASN - Recuperação');
                $PHPMailer->addAddress($email);

                $link = "http://" . $_SERVER['HTTP_HOST'] . "/forms/redefinir_senha.php?token=" . $token;
                
                $PHPMailer->isHTML(true);
                $PHPMailer->Subject = 'Recuperação de Senha - GEREFASN 1.0';
                $PHPMailer->Body = "<h2>Recuperação de Senha</h2><p>Clique no link para redefinir: <a href='$link'>$link</a></p>";

                $PHPMailer->send();
                $mensagem = "Email enviado com sucesso!";
                $tipo_mensagem = "success";
            } catch (Exception $e) {
                $mensagem = "Erro ao enviar email.";
                $tipo_mensagem = "error";
            }
        } else {
            $mensagem = "Erro técnico ao gerar token.";
            $tipo_mensagem = "error";
        }
    } else {
        $mensagem = "Email não encontrado no domínio FAS-NAMIBE.";
        $tipo_mensagem = "error";
    }
} // FECHAMENTO DO IF POST
?>

<?php
session_start();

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

// Registra o logout no banco de dados
if (isset($_SESSION["admin_id"])) {
    $admin_id = $_SESSION["admin_id"];
    $stmt = $conn->prepare("UPDATE administradores SET ultimo_logout = NOW() WHERE id = ?");
    $stmt->bind_param("i", $admin_id);
    $stmt->execute();
}

$conn->close();

// Limpa todas as variáveis de sessão
$_SESSION = array();

// Destrói a sessão
session_destroy();

// Redireciona para a página de login
header("Location: index.php");
exit();
?>

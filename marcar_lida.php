<?php
session_start();
header('Content-Type: application/json'); // Garante que o JS entenda a resposta

// Configurações da base de dados
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    echo json_encode(['status' => 'erro', 'message' => 'Falha na conexão']);
    exit();
}

// Alterado para $_POST conforme o nosso script JS anterior
if (isset($_POST['id_mensagem']) && isset($_SESSION['funcionario_id'])) {
    $id_mensagem = intval($_POST['id_mensagem']);
    $id_logado = $_SESSION['funcionario_id'];

    // Marcamos como lida apenas se for o destinatário correto
    $sql = "UPDATE mensagens_aniversario SET lida_em = NOW() WHERE id = ? AND id_destinatario = ? AND lida_em IS NULL";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $id_mensagem, $id_logado);
    
    if ($stmt->execute() && $stmt->affected_rows > 0) {
        echo json_encode(['status' => 'sucesso', 'message' => 'Cronómetro de 30s iniciado']);
    } else {
        echo json_encode(['status' => 'sem_mudanca', 'message' => 'Mensagem já lida ou ID inválido']);
    }
} else {
    echo json_encode(['status' => 'erro', 'message' => 'Dados incompletos']);
}

$conn->close();
?>
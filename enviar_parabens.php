<?php
session_start();

// 1. Defina o cabeçalho como JSON logo no início
header('Content-Type: application/json');

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Falha na conexão']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 2. Tenta pegar o ID da sessão de funcionário ou de admin
    $id_remetente = $_SESSION['funcionario_id'] ?? $_SESSION['admin_id'] ?? null;
    $id_destinatario = $_POST['id_destinatario'] ?? null;
    $mensagem_texto = $_POST['mensagem'] ?? '';

    if (!$id_remetente) {
        echo json_encode(['status' => 'error', 'message' => 'Sessão expirada']);
        exit;
    }

    if (!empty($mensagem_texto) && $id_destinatario) {
        // Incluímos a data_envio explicitamente para controle de duplicados
        $sql = "INSERT INTO mensagens_aniversario (id_remetente, id_destinatario, mensagem, data_envio) VALUES (?, ?, ?, NOW())";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("iis", $id_remetente, $id_destinatario, $mensagem_texto);
        
        if ($stmt->execute()) {
            echo json_encode(['status' => 'success']);
        } else {
            echo json_encode(['status' => 'error', 'message' => $stmt->error]);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Dados incompletos']);
    }
}

$conn->close();
?>
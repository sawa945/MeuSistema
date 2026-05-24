<?php
session_start();
include 'conexao.php';
$conn = getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_relatorio'])) {
    $id_relatorio = $_POST['id_relatorio'];
    $funcionario_id = $_SESSION['funcionario_id'];
    $data_atual = date('Y-m-d H:i:s');

    // IMPORTANTE: Aqui mudamos o enviado_mensal para 1
    $sql = "UPDATE atividades SET enviado_mensal = 1, data_envio_semanal = ? 
            WHERE id = ? AND funcionario_id = ?";
    
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("sii", $data_atual, $id_relatorio, $funcionario_id);

    if ($stmt->execute()) {
        // Redireciona de volta com sucesso
        header("Location: dashboard_funcionario.php?sucesso=enviado");
    } else {
        echo "Erro ao atualizar: " . $conn->error;
    }
    exit();
}

<?php
// Inclua sua conexão com o banco de dados aqui
    
// Configurações da base de dados (Ajustado para os teus dados reais)
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

$mensagem = "";
$tipo_mensagem = "";
include_once 'conexao.php'; 

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'apagar_todos') {
    
    // SQL para limpar a tabela
    $sql = "DELETE FROM funcionarios"; 
    // Ou use "TRUNCATE TABLE funcionarios" se quiser resetar os IDs (Cuidado!)

    if (mysqli_query($conn, $sql)) {
        echo 'sucesso';
    } else {
        echo 'Erro de banco de dados: ' . mysqli_error($conn);
    }
    
    mysqli_close($conn);
    exit;
}
?>
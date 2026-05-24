<?php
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

// SQL para criar a tabela registros_ponto
$sql = "CREATE TABLE IF NOT EXISTS registros_ponto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    funcionario_id INT NOT NULL,
    tipo ENUM('entrada', 'saida') NOT NULL,
    data_hora DATETIME NOT NULL,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id)
)";

if ($conn->query($sql) === TRUE) {
    echo "Tabela registros_ponto criada com sucesso!";
} else {
    echo "Erro ao criar tabela: " . $conn->error;
}

$conn->close();
?> 
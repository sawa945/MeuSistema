<?php
function getConnection() {
    $servername = "sql211.infinityfree.com";
    $username = "if0_41739710";
    $password = "6NXPHSLrJuFsAw";
    $dbname = "if0_41739710_efectividade";

    try {
        $conn = new mysqli($servername, $username, $password, $dbname);
        
        if ($conn->connect_error) {
            throw new Exception("Falha na conexão: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
        return $conn;
    } catch (Exception $e) {
        die("Erro de conexão: " . $e->getMessage());
    }
}
?>

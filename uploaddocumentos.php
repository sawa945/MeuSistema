<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION["admin_id"])) {
    echo json_encode(['status' => 'error', 'message' => 'Sessão expirada.']);
    exit();
}

// Conexão (mantém a tua configuração)
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['arquivo'])) {
    $id_func = intval($_POST['id_funcionario']);
    $tipo = $conn->real_escape_string($_POST['tipo_documento']);

    // --- NOVA VALIDAÇÃO: Verificar se o tipo de documento já existe para este funcionário ---
    $check_sql = "SELECT id FROM documentos WHERE id_funcionario = $id_func AND tipo_documento = '$tipo'";
    $check_res = $conn->query($check_sql);

    if ($check_res && $check_res->num_rows > 0) {
        // Se já existir, enviamos um erro e paramos o processo aqui
        echo json_encode([
            'status' => 'error', 
            'message' => "Este funcionário já tem um(a) '$tipo' carregado(a) no sistema."
        ]);
        exit();
    }
    // ---------------------------------------------------------------------------------------

    $diretorio = "uploads/";
    if (!is_dir($diretorio)) mkdir($diretorio, 0777, true);

    $extensao = pathinfo($_FILES['arquivo']['name'], PATHINFO_EXTENSION);
    $novo_nome = "func_" . $id_func . "_" . time() . "." . $extensao;
    $caminho_final = $diretorio . $novo_nome;

    if (move_uploaded_file($_FILES['arquivo']['tmp_name'], $caminho_final)) {
        $sql = "INSERT INTO documentos (id_funcionario, nome_arquivo, caminho, tipo_documento) 
                VALUES ('$id_func', '$novo_nome', '$caminho_final', '$tipo')";
        
        if ($conn->query($sql)) {
            echo json_encode(['status' => 'success', 'message' => 'Documento guardado com sucesso!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Erro ao gravar na BD.']);
        }
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Erro ao mover ficheiro.']);
    }
}
$conn->close();
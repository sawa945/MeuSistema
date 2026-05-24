<?php
header('Content-Type: application/json; charset=utf-8');
include 'conexao.php'; // Usa a sua conexão padrão

$tipo = isset($_GET['tipo']) ? $_GET['tipo'] : '';
$municipio = isset($_GET['municipio']) ? $_GET['municipio'] : '';
$comuna = isset($_GET['comuna']) ? $_GET['comuna'] : '';

$resultado = [];

if ($tipo === 'comunas' && !empty($municipio)) {
    // Procura todas as comunas únicas que existem para o município selecionado
    $stmt = $conn->prepare("SELECT DISTINCT comuna FROM kwenda_beneficiarios WHERE municipio = ? AND comuna IS NOT NULL AND comuna != '' ORDER BY comuna ASC");
    $stmt->bind_param("s", $municipio);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $resultado[] = $row['comuna'];
    }
    $stmt->close();
} 
header('Content-Type: application/json; charset=utf-8');
if ($tipo === 'bairros' && !empty($municipio)) {
    // Se o utilizador escolheu uma comuna específica, filtra por ela, senão traz todos os bairros do município
    if (!empty($comuna)) {
        $stmt = $conn->prepare("SELECT DISTINCT bairro FROM kwenda_beneficiarios WHERE municipio = ? AND comuna = ? AND bairro IS NOT NULL AND bairro != '' ORDER BY bairro ASC");
        $stmt->bind_param("ss", $municipio, $comuna);
    } else {
        $stmt = $conn->prepare("SELECT DISTINCT bairro FROM kwenda_beneficiarios WHERE municipio = ? AND bairro IS NOT NULL AND bairro != '' ORDER BY bairro ASC");
        $stmt->bind_param("s", $municipio);
    }
    
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $resultado[] = $row['bairro'];
    }
    $stmt->close();
}

// Devolve a lista em formato JSON que o JavaScript consegue ler
echo json_encode($resultado, JSON_UNESCAPED_UNICODE);
$conn->close();
?>
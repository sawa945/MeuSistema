<?php
// Habilitar todos os erros para debug
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Permitir CORS para desenvolvimento
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');
header('Content-Type: application/json');

// Log dos dados recebidos
error_log("Dados POST recebidos: " . print_r($_POST, true));

session_start();

// Coordenadas do escritório (manter conforme necessário)
$escritorioLatitude = -15.196422814716316;
$escritorioLongitude =  12.148277819299487;
$distanciaMinima = 0;
$distanciaMaxima = 5;

// Função para calcular a distância (manter conforme necessário)
function calcularDistancia($lat1, $lon1, $lat2, $lon2) {
    $raioTerra = 6371000;
    $dLat = deg2rad($lat2 - $lat1);
    $dLon = deg2rad($lon2 - $lon1);
    $a = sin($dLat / 2) * sin($dLat / 2) + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) * sin($dLon / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return $raioTerra * $c;
}

try {
    // Configurações da base de dados
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "efectividade";

    // Cria a conexão
    $conn = new mysqli($servername, $username, $password, $dbname);

    if ($conn->connect_error) {
        throw new Exception("Falha na conexão: " . $conn->connect_error);
    }

    // Verificar se as colunas de localização existem (manter conforme necessário)
    $result = $conn->query("SHOW COLUMNS FROM registros_ponto LIKE 'latitude'");
    $hasLocationColumns = $result->num_rows > 0;


    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $nome = htmlspecialchars(trim($_POST["nome"] ?? ''));
        $email = filter_var($_POST["email"] ?? '', FILTER_SANITIZE_EMAIL);
        $funcao_enviada = htmlspecialchars(trim($_POST["funcao"] ?? '')); // Captura a função do formulário
        $datahora = htmlspecialchars(trim($_POST["datahora"] ?? ''));
        $situacao = htmlspecialchars(trim($_POST["situacao"] ?? ''));
        $latitudeFuncionario = filter_var($_POST["latitude"] ?? null, FILTER_VALIDATE_FLOAT);
        $longitudeFuncionario = filter_var($_POST["longitude"] ?? null, FILTER_VALIDATE_FLOAT);

        // Verifica se o funcionário está cadastrado e obtém a função cadastrada
        $stmt = $conn->prepare("SELECT id, funcao FROM funcionarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $row = $result->fetch_assoc();
            $funcionario_id = $row["id"];
            $funcao_cadastrada = $row["funcao"];

            // Verifica se a função enviada corresponde à função cadastrada (opcional)
            if ($funcao_enviada !== $funcao_cadastrada) {
                throw new Exception("A função enviada não corresponde à função cadastrada.");
            }

            // Converte a data e hora para o formato do banco de dados
            $data_mysql = DateTime::createFromFormat('d/m/Y H:i:s', $datahora);
            if (!$data_mysql) {
                throw new Exception("Formato de data inválido");
            }
            $data_registro = $data_mysql->format('Y-m-d');
            $datahora_formatada = $data_mysql->format('Y-m-d H:i:s');

            // Verificar registros existentes para o funcionário na data atual
            $stmt_check = $conn->prepare("SELECT situacao FROM registros_ponto WHERE funcionario_id = ? AND DATE(datahora) = ? AND situacao = ?");
            $stmt_check->bind_param("iss", $funcionario_id, $data_registro, $situacao);
            $stmt_check->execute();
            $result_check = $stmt_check->get_result();

            if ($result_check->num_rows > 0) {
                throw new Exception("Você já registrou uma " . ($situacao === 'entrada' ? 'entrada' : 'saída') . " hoje.");
            } else {
                // Verificar se já existe uma entrada para permitir a saída
                if ($situacao === 'saida') {
                    $stmt_entrada_check = $conn->prepare("SELECT id FROM registros_ponto WHERE funcionario_id = ? AND DATE(datahora) = ? AND situacao = 'entrada'");
                    $stmt_entrada_check->bind_param("is", $funcionario_id, $data_registro);
                    $stmt_entrada_check->execute();
                    $result_entrada_check = $stmt_entrada_check->get_result();

                    if ($result_entrada_check->num_rows === 0) {
                        throw new Exception("Você precisa registrar sua entrada antes de registrar a saída.");
                    }
                }

                // Prepara a query de inserção baseada na existência das colunas de localização
                if ($hasLocationColumns) {
                    $stmt_insert = $conn->prepare("INSERT INTO registros_ponto (funcionario_id, datahora, situacao, latitude, longitude) VALUES (?, ?, ?, ?, ?)");
                    $stmt_insert->bind_param("issdd", $funcionario_id, $datahora_formatada, $situacao, $latitudeFuncionario, $longitudeFuncionario);
                } else {
                    $stmt_insert = $conn->prepare("INSERT INTO registros_ponto (funcionario_id, datahora, situacao) VALUES (?, ?, ?)");
                    $stmt_insert->bind_param("iss", $funcionario_id, $datahora_formatada, $situacao);
                }

                if ($stmt_insert->execute()) {
                    echo json_encode([
                        'status' => 'success',
                        'message' => 'Registro de ponto efetuado com sucesso!'
                    ]);
                } else {
                    throw new Exception("Erro ao registrar o ponto: " . $stmt_insert->error);
                }
                $stmt_insert->close();
            }
            $stmt_check->close();

        } else {
            throw new Exception("Funcionário não encontrado no sistema.");
        }
    } else {
        throw new Exception("Método não permitido");
    }

} catch (Exception $e) {
    error_log("Erro no registro de ponto: " . $e->getMessage());
    echo json_encode([
        'status' => 'error',
        'message' => $e->getMessage()
    ]);
} finally {
    if (isset($stmt)) {
        $stmt->close();
    }
    if (isset($conn)) {
        $conn->close();
    }
}
?>
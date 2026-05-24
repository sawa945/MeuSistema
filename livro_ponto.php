<?php
session_start();

// Verifica se o utilizador está logado
if (!isset($_SESSION["funcionario_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
 $servername = "sql211.infinityfree.com";
 $username = "if0_41739710";
 $password = "6NXPHSLrJuFsAw";
 $dbname = "if0_41739710_efectividade";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Buscar informações do funcionário
$funcionario_id = $_SESSION["funcionario_id"];
$sql_funcionario = "SELECT nome, funcao FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
if (!$stmt) {
    die("Erro na preparação da query: " . $conn->error);
}
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();
$funcionario = $result_funcionario->fetch_assoc();

// Processar registro de ponto
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $tipo = $_POST["tipo"]; // entrada ou saída
    $data_hora = date('Y-m-d H:i:s');
    $hoje = date('Y-m-d');
    
    // Verificar se já existe registro do mesmo tipo hoje
    $sql_verificar = "SELECT COUNT(*) as total FROM registros_ponto 
                     WHERE funcionario_id = ? AND DATE(data_hora) = ? AND tipo = ?";
    $stmt = $conn->prepare($sql_verificar);
    $stmt->bind_param("iss", $funcionario_id, $hoje, $tipo);
    $stmt->execute();
    $result_verificar = $stmt->get_result();
    $registro = $result_verificar->fetch_assoc();
    
    if ($registro['total'] > 0) {
        $mensagem = "Você já registrou " . ($tipo === 'entrada' ? 'entrada' : 'saída') . " hoje!";
        $tipo_mensagem = "error";
    } else {
        // Se for saída, verificar se existe entrada registrada
        if ($tipo === 'saida') {
            $sql_verificar_entrada = "SELECT COUNT(*) as total FROM registros_ponto 
                                    WHERE funcionario_id = ? AND DATE(data_hora) = ? AND tipo = 'entrada'";
            $stmt = $conn->prepare($sql_verificar_entrada);
            $stmt->bind_param("is", $funcionario_id, $hoje);
            $stmt->execute();
            $result_entrada = $stmt->get_result();
            $registro_entrada = $result_entrada->fetch_assoc();
            
            if ($registro_entrada['total'] == 0) {
                $mensagem = "Você precisa registrar uma entrada antes de registrar a saída!";
                $tipo_mensagem = "error";
            } else {
                // Registrar saída
                $sql = "INSERT INTO registros_ponto (funcionario_id, tipo, data_hora) VALUES (?, ?, ?)";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("iss", $funcionario_id, $tipo, $data_hora);
                
                if ($stmt->execute()) {
                    $mensagem = "Saída registrada com sucesso!";
                    $tipo_mensagem = "success";
                } else {
                    $mensagem = "Erro ao registrar saída: " . $stmt->error;
                    $tipo_mensagem = "error";
                }
            }
        } else {
            // Registrar entrada
            $sql = "INSERT INTO registros_ponto (funcionario_id, tipo, data_hora) VALUES (?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("iss", $funcionario_id, $tipo, $data_hora);
            
            if ($stmt->execute()) {
                $mensagem = "Entrada registrada com sucesso!";
                $tipo_mensagem = "success";
            } else {
                $mensagem = "Erro ao registrar entrada: " . $stmt->error;
                $tipo_mensagem = "error";
            }
        }
    }
}
// ... seu código de lógica de registro acima ...

// Após processar o IF/ELSE que você enviou:
if (!empty($mensagem)) {
    // Criamos uma variável que será lida pelo JavaScript abaixo
    $script_alerta = "
        Swal.fire({
            title: '" . ($tipo_mensagem === 'success' ? 'Sucesso!' : 'Atenção!') . "',
            text: '$mensagem',
            icon: '$tipo_mensagem',
            timer: 2000,
            showConfirmButton: false,
            timerProgressBar: true
        });
    ";
}

// Buscar registros do dia
$hoje = date('Y-m-d');
try {
    $sql_registros = "SELECT tipo, data_hora FROM registros_ponto 
                     WHERE funcionario_id = ? AND DATE(data_hora) = ? 
                     ORDER BY data_hora ASC, FIELD(tipo, 'entrada', 'saida')";
    $stmt = $conn->prepare($sql_registros);
    if (!$stmt) {
        throw new Exception("Erro na preparação da query: " . $conn->error);
    }
    
    if (!$stmt->bind_param("is", $funcionario_id, $hoje)) {
        throw new Exception("Erro ao vincular parâmetros: " . $stmt->error);
    }
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao executar a query: " . $stmt->error);
    }
    
    $registros = $stmt->get_result();

    // Buscar registros dos últimos 7 dias
    $sql_historico = "SELECT tipo, data_hora FROM registros_ponto 
                     WHERE funcionario_id = ? 
                     AND DATE(data_hora) < ? 
                     ORDER BY data_hora ASC, FIELD(tipo, 'entrada', 'saida') 
                     LIMIT 14"; // 7 dias * 2 registros (entrada e saída)
    $stmt = $conn->prepare($sql_historico);
    if (!$stmt) {
        throw new Exception("Erro na preparação da query de histórico: " . $conn->error);
    }
    
    if (!$stmt->bind_param("is", $funcionario_id, $hoje)) {
        throw new Exception("Erro ao vincular parâmetros do histórico: " . $stmt->error);
    }
    
    if (!$stmt->execute()) {
        throw new Exception("Erro ao executar a query de histórico: " . $stmt->error);
    }
    
    $historico = $stmt->get_result();
} catch (Exception $e) {
    die("Erro ao buscar registros: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livro de Pontos - GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

    <main class="container mx-auto py-6 px-4">
        <h2 class="text-xl font-semibold text-gray-800 mb-4">Livro de Pontos</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Registrar Ponto</h3>
                <form method="POST" class="space-y-4">
                    <div class="flex space-x-4">
                        <button type="submit" name="tipo" value="entrada" 
                                class="flex-1 bg-green-500 text-white py-2 px-4 rounded hover:bg-green-600 transition duration-300">
                            Registrar Entrada
                        </button>
                        <button type="submit" name="tipo" value="saida"
                                class="flex-1 bg-red-500 text-white py-2 px-4 rounded hover:bg-red-600 transition duration-300">
                            Registrar Saída
                        </button>
                    </div>
                </form>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Registros de Hoje</h3>
                <?php if ($registros->num_rows > 0): ?>
                    <div class="space-y-2">
                        <?php while($registro = $registros->fetch_assoc()): ?>
                            <div class="flex justify-between items-center p-2 bg-gray-50 rounded">
                                <span class="font-medium">
                                    <?php echo $registro['tipo'] === 'entrada' ? 'Entrada' : 'Saída'; ?>
                                </span>
                                <span class="text-gray-600">
                                    <?php 
                                        $data_hora = new DateTime($registro['data_hora']);
                                        echo $data_hora->format('d/m/Y H:i:s');
                                    ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-600">Nenhum registro encontrado para hoje.</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Nova seção para histórico -->
        <div class="mt-8">
            <h3 class="text-lg font-semibold text-gray-800 mb-4">Histórico de Registros</h3>
            <div class="bg-white rounded-lg shadow-md p-6">
                <?php if ($historico->num_rows > 0): ?>
                    <div class="space-y-2">
                        <?php 
                        $data_atual = '';
                        while($registro = $historico->fetch_assoc()): 
                            $data_hora = new DateTime($registro['data_hora']);
                            $data_registro = $data_hora->format('d/m/Y');
                            
                            // Mostra a data apenas quando mudar
                            if ($data_atual != $data_registro):
                                $data_atual = $data_registro;
                        ?>
                            <div class="mt-4 mb-2">
                                <h4 class="font-semibold text-gray-700"><?php echo $data_registro; ?></h4>
                            </div>
                        <?php endif; ?>
                            <div class="flex justify-between items-center p-2 bg-gray-50 rounded">
                                <span class="font-medium">
                                    <?php echo $registro['tipo'] === 'entrada' ? 'Entrada' : 'Saída'; ?>
                                </span>
                                <span class="text-gray-600">
                                    <?php echo $data_hora->format('H:i:s'); ?>
                                </span>
                            </div>
                        <?php endwhile; ?>
                    </div>
                <?php else: ?>
                    <p class="text-gray-600">Nenhum registro anterior encontrado.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>
    <!-- Importação do SweetAlert2 (caso ainda não tenha no projeto) -->


    <script>
    document.addEventListener('DOMContentLoaded', function() {
        <?php 
        if (isset($script_alerta)) {
            echo $script_alerta;
        } 
        ?>
    });
    </script>
</body>
</html>
<?php
$conn->close();
?> 
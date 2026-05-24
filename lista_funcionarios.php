<?php
session_start();
if (!isset($_SESSION["admin_id"])) { header("Location: index.php"); exit(); }

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

$mensagem = ""; $tipo_mensagem = "";

// Processa a remoção de funcionário
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['remover_funcionario'])) {
    $funcionario_id = $_POST['funcionario_id'];
    
    try {
        // Primeiro, remove os registros relacionados para evitar erro de FK
        $sql_delete_registros = "DELETE FROM registros_ponto WHERE funcionario_id = ?";
        $stmt_reg = $conn->prepare($sql_delete_registros);
        $stmt_reg->bind_param("i", $funcionario_id);
        $stmt_reg->execute();
        
        // Depois, remove o funcionário
        $sql_delete = "DELETE FROM funcionarios WHERE id = ?";
        $stmt_func = $conn->prepare($sql_delete);
        $stmt_func->bind_param("i", $funcionario_id);
        
        if ($stmt_func->execute()) {
            $mensagem = "Funcionário removido com sucesso!";
            $tipo_mensagem = "success";
        }
    } catch (Exception $e) {
        $mensagem = "Erro ao remover: " . $e->getMessage();
        $tipo_mensagem = "error";
    }
}

// --- LÓGICA DE PAGINAÇÃO AJUSTADA ---
$por_pagina = 10;
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_atual < 1) $pagina_atual = 1;
$offset = ($pagina_atual - 1) * $por_pagina;

// Conta total de funcionários
$total_res = $conn->query("SELECT COUNT(*) as total FROM funcionarios");
$total_funcionarios = $total_res->fetch_assoc()['total'];
$total_paginas = ceil($total_funcionarios / $por_pagina);

// Buscar funcionários paginados
$sql_funcionarios = "SELECT id, nome, email, funcao FROM funcionarios ORDER BY nome LIMIT ? OFFSET ?";
$stmt_list = $conn->prepare($sql_funcionarios);
$stmt_list->bind_param("ii", $por_pagina, $offset);
$stmt_list->execute();
$result_funcionarios = $stmt_list->get_result();

// Processa a remoção de TODOS os funcionários
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['remover_todos'])) {
    try {
        // 1. Remove registros de ausências/feriados primeiro
        $conn->query("DELETE FROM feriados_ausencias");
        
        // 2. Remove todos os registros de ponto
        $conn->query("DELETE FROM registros_ponto");
        
        // 3. Agora sim, remove todos os funcionários
        if ($conn->query("DELETE FROM funcionarios")) {
            $mensagem = "Base de dados limpa com sucesso!";
            $tipo_mensagem = "success";
        }
    } catch (Exception $e) {
        $mensagem = "Erro ao limpar banco de dados: " . $e->getMessage();
        $tipo_mensagem = "error";
    }
}


?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Lista de Funcionários - GEREFASN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-gray-100">
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="container mx-auto py-8 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Funcionários Cadastrados</h2>
            <a href="cadastrar_funcionario.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">
                + Novo Cadastro
            </a>
        </div>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nome</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Função</th>
                        <th class="px-6 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acções</th>
                    </tr>
                </thead>
              <tbody class="bg-white divide-y divide-gray-200">
                <?php if ($result_funcionarios->num_rows > 0): ?>
                    <?php while($f = $result_funcionarios->fetch_assoc()): ?>
                        <tr>
                            <td class="px-6 py-4 whitespace-nowrap"><strong><?= htmlspecialchars($f['nome']) ?></strong></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($f['email']) ?></td>
                            <td class="px-6 py-4 whitespace-nowrap"><?= htmlspecialchars($f['funcao']) ?></td>
                            <td class="px-6 py-4 text-center space-x-2">
                                <div class="flex justify-center items-center gap-3">
                                    <!-- Botão Editar -->
                                    <a href="cadastrar_funcionario.php?id=<?= $f['id'] ?>" title="Editar Funcionário" class="text-blue-600 hover:text-blue-800 transition-colors">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </a>

                                    <!-- Formulário de Remoção Individual -->
                                    <form method="POST" class="inline" onsubmit="confirmarRemocao(event, '<?= htmlspecialchars($f['nome']) ?>', this)">
                                        <input type="hidden" name="funcionario_id" value="<?= $f['id'] ?>">
                                        <input type="hidden" name="remover_funcionario" value="1">
                                        <button type="submit" title="Remover Funcionário" class="text-red-600 hover:text-red-800 transition-colors">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                            </svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <!-- Esta parte só aparece se a consulta retornar 0 funcionários -->
                    <tr>
                        <td colspan="4" class="px-6 py-10 text-center text-gray-500">Nenhum funcionário encontrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
            </table>
        </div>

        <!-- Paginação Simples -->
        <!-- Container Principal -->
<div class="relative grid grid-cols-3 items-center mt-10 border-t pt-6">
    
    <!-- Coluna 1 (Vazia para equilibrar o centro) -->
    <div class="hidden md:block"></div>

    <!-- Coluna 2: Paginação (Sempre no Centro) -->
    <div class="flex justify-center space-x-2">
        <?php if ($total_paginas > 1): ?>
            <?php for($i=1; $i<=$total_paginas; $i++): ?>
                <a href="?pagina=<?= $i ?>" 
                   class="px-4 py-2 border rounded-lg transition-colors <?= $i==$pagina_atual ? 'bg-blue-600 text-white' : 'bg-white text-gray-700 hover:bg-gray-50' ?>">
                    <?= $i ?>
                </a>
            <?php endfor; ?>
        <?php endif; ?>
    </div>

    <!-- Coluna 3: Botão (Alinhado à Direita) -->
    <div class="flex justify-end">
        <form method="POST" id="formLimpar">
            <input type="hidden" name="remover_todos" value="1">
            <button type="button" onclick="confirmarRemocaoTotal()" 
                class="flex items-center gap-2 px-4 py-2 border border-red-200 text-red-600 bg-red-50 rounded-lg hover:bg-red-600 hover:text-white transition-all duration-300 shadow-sm font-medium">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                </svg>
                Remover todos
            </button>
        </form>
    </div>
</div>
    </main>
    
    

    <script>
        
                // SweetAlert para avisos de sucesso/erro vindos do PHP
        <?php if ($mensagem != ""): ?>
            Swal.fire({
                title: 'Informação',
                text: '<?php echo $mensagem; ?>',
                icon: '<?php echo $tipo_mensagem; ?>',
                timer: 2000,
                confirmButtonColor: '#2563eb'
            });
        <?php endif; ?>

        // Função de confirmação de remoção
      function confirmarRemocao(e, nome, form) {
    // Impede o envio imediato do formulário
    e.preventDefault(); 

    Swal.fire({
        title: 'Tem certeza?',
        html: `Deseja remover <strong>${nome}</strong>?<br>Esta acção excluirá todos os seus registros de ponto!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#4b5563',
        confirmButtonText: 'Sim, remover',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            // Só envia o formulário se o usuário clicar em "Sim"
            form.submit();
        }
    });
}
        //Função para a remoção total dos Funcionários
        function confirmarRemocaoTotal() {
    Swal.fire({
        title: 'ACÇÃO CRÍTICA!',
        text: "Você está prestes a apagar TODOS os funcionários e seus respectivos históricos de ponto. Isso não pode ser desfeito!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#1f2937', // Cor cinza escuro/preto
        cancelButtonColor: '#4b5563',
        confirmButtonText: 'Sim, apagar TODOS',
        cancelButtonText: 'Cancelar'
    }).then((result) => {
        if (result.isConfirmed) {
            // Segunda confirmação para evitar cliques acidentais
            Swal.fire({
                title: 'Tem certeza absoluta?',
                text: "Confirme uma última vez para prosseguir com a limpeza total.",
                icon: 'error',
                showCancelButton: true,
                confirmButtonText: 'Sim, prosseguir',
                confirmButtonColor: '#dc2626'
            }).then((secondResult) => {
                if (secondResult.isConfirmed) {
                    document.getElementById('formLimpar').submit();
                }
            });
        }
    });
}

function toggleLista() {
    var x = document.getElementById("areaLista");
    if (x.style.display === "none") {
        x.style.display = "block";
    } else {
        x.style.display = "none";
    }
}       

        
    </script>
</body>
</html>
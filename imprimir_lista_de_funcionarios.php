<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// --- LÓGICA DE PAGINAÇÃO ---
$itens_por_pagina = 10; // Defina quantos funcionários quer ver por vez
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_atual < 1) $pagina_atual = 1;
$offset = ($pagina_atual - 1) * $itens_por_pagina;

// 1. Conta o total de registros para saber quantas páginas existem
$total_res = $conn->query("SELECT COUNT(*) as total FROM funcionarios");
$total_registros = $total_res->fetch_assoc()['total'];
$total_paginas = ceil($total_registros / $itens_por_pagina);

// 2. Busca apenas os registros da página atual
$sql = "SELECT id, nome, email, funcao FROM funcionarios ORDER BY nome LIMIT $itens_por_pagina OFFSET $offset";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lista de Funcionários - GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-gray-100">
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="container mx-auto py-6 px-4">
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-4">
            <h2 class="text-xl font-semibold text-gray-800">Lista de Funcionários</h2>
            <button onclick="gerarPDF()" class="bg-blue-600 text-white py-2 px-6 rounded-lg hover:bg-blue-700 transition shadow-md">
                Gerar PDF Completo
            </button>
        </div>

        <div class="bg-white rounded-xl shadow-sm border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table id="tabelaFuncionarios" class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Nome</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Email</th>
                            <th class="px-6 py-4 text-left text-xs font-semibold text-gray-500 uppercase">Função</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                                <tr class="hover:bg-gray-50 transition">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700 font-medium"><?php echo htmlspecialchars($row["nome"]); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo htmlspecialchars($row["email"]); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-600"><?php echo htmlspecialchars($row["funcao"]); ?></td>
                                </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="px-6 py-10 text-center text-gray-500">Nenhum funcionário encontrado.</td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="bg-white px-4 py-3 border-t border-gray-200 sm:px-6">
                <div class="flex items-center justify-between">
                    <div class="text-sm text-gray-700">
                        Mostrando <span class="font-medium"><?php echo $offset + 1; ?></span> a 
                        <span class="font-medium"><?php echo min($offset + $itens_por_pagina, $total_registros); ?></span> de 
                        <span class="font-medium"><?php echo $total_registros; ?></span> funcionários
                    </div>
                    <div class="inline-flex mt-2 xs:mt-0">
                        <a href="?pagina=<?php echo max(1, $pagina_atual - 1); ?>" 
                           class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-l-lg hover:bg-gray-100 <?php if($pagina_atual <= 1) echo 'pointer-events-none opacity-50'; ?>">
                            Anterior
                        </a>
                        <a href="?pagina=<?php echo min($total_paginas, $pagina_atual + 1); ?>" 
                           class="inline-flex items-center px-4 py-2 text-sm font-medium text-gray-700 bg-white border-l-0 border border-gray-300 rounded-r-lg hover:bg-gray-100 <?php if($pagina_atual >= $total_paginas) echo 'pointer-events-none opacity-50'; ?>">
                            Próximo
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
     <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script>
        function gerarPDF() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF();
            doc.setFontSize(18);
            doc.text("Relatório de Funcionários - FAS Namibe", 105, 20, { align: "center" });
            
            const table = document.getElementById('tabelaFuncionarios');
            const rows = Array.from(table.querySelectorAll('tbody tr'));
            const dados = rows.map(row => Array.from(row.querySelectorAll('td')).map(cell => cell.textContent));
            
            doc.autoTable({
                head: [['Nome', 'Email', 'Função']],
                body: dados,
                startY: 35,
                theme: 'striped',
                headStyles: { fillColor: [37, 99, 235] } // Azul padrão GEREFASN
            });
            
            doc.save('GEREFASN_Funcionarios.pdf');
        }
    </script>
</body>
</html>
<?php $conn->close(); ?>
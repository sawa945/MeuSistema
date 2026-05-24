<?php
session_start();
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// 1. CONFIGURAÇÃO BÁSICA
$itens_por_pagina = 6; 
$pagina_atual = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
if ($pagina_atual < 1) $pagina_atual = 1;
$inicio = ($pagina_atual - 1) * $itens_por_pagina;

// 2. CONTAGEM TOTAL
$total_resultado = $conn->query("SELECT COUNT(*) as total FROM funcionarios");
$total_estagiarios = $total_resultado->fetch_assoc()['total'];
$total_paginas = ceil($total_estagiarios / $itens_por_pagina);

// 3. LÓGICA DA JANELA DESLIZANTE (O que faltava validar)
$max_links = 4; 
$metade = floor($max_links / 2);
$p_inicio = $pagina_atual - $metade;
$p_fim = $pagina_atual + $metade;

if ($p_inicio < 1) {
    $p_inicio = 1;
    $p_fim = min($total_paginas, $max_links);
}
if ($p_fim > $total_paginas) {
    $p_fim = $total_paginas;
    $p_inicio = max(1, $total_paginas - $max_links + 1);
}

// 4. CONSULTA SQL (Agora com as variáveis já definidas)
$sql = "SELECT id, nome, municipio FROM funcionarios ORDER BY nome ASC LIMIT $inicio, $itens_por_pagina";
$result = $conn->query($sql);

if (!$result) {
    die("Erro na consulta: " . $conn->error);
}
?>

<!DOCTYPE html>
<html lang="pt" class="h-full">
<head>
    <meta charset="UTF-8">
    <title>Selecionar Estagiário - GEREFASN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght=300;400;600&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-gray-50 flex flex-col min-h-full">

    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="flex justify-between items-center mb-6">
            <div>
                <h1 class="text-2xl font-bold text-indigo-600">Escolha um estagiário para upload de documentos</h1>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-gray-100">
            <div class="overflow-x-auto">
                <table class="w-full text-left table-auto">
                    <thead class="bg-gray-50 border-b border-gray-100">
                        <tr>
                            <th class="px-6 py-4 text-xs uppercase tracking-wider font-semibold text-gray-400">Nome</th>
                            <th class="px-6 py-4 text-xs uppercase tracking-wider font-semibold text-gray-400">Município</th>
                            <th class="px-6 py-4 text-xs uppercase tracking-wider font-semibold text-gray-400 text-right">Acção</th>
                        </tr>
                    </thead>
                    <tbody id="tableBody">
                        <?php while($row = $result->fetch_assoc()): ?>
                        <tr class="border-b border-gray-50 hover:bg-indigo-50/20 transition">
                            <td class="px-6 py-4 font-medium text-gray-700"><?php echo htmlspecialchars($row['nome']); ?></td>
                            <td class="px-6 py-4 text-gray-500 text-sm"><?php echo htmlspecialchars($row['municipio']); ?></td>
                            <td class="px-6 py-4 text-right">
                                <a href="carregardocumentos.php?id=<?php echo $row['id']; ?>" 
                                   class="inline-block px-4 py-2 bg-indigo-600 text-white text-xs font-bold rounded-lg hover:shadow-lg hover:bg-indigo-700 transition whitespace-nowrap">
                                    CARREGAR DOCS
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>

            <div class="p-6 bg-gray-50 border-t border-gray-100 grid grid-cols-1 md:grid-cols-3 gap-4 items-center w-full">
                <div class="text-center md:text-left">
                    <p class="text-sm text-gray-500">
                        Mostrando <?php echo $result->num_rows; ?> de <?php echo $total_estagiarios; ?> registros
                    </p>
                </div>

                <div class="flex justify-center">
                    <div class="inline-flex space-x-1 flex-wrap justify-center gap-y-2">
                        <?php if($p_inicio > 1): ?>
                            <a href="?pagina=1" class="px-3 py-2 bg-white border border-gray-200 rounded-lg text-sm hover:bg-gray-100 transition">1</a>
                            <?php if($p_inicio > 2): ?><span class="px-2 py-2 text-gray-400">...</span><?php endif; ?>
                        <?php endif; ?>

                        <?php for($i = $p_inicio; $i <= $p_fim; $i++): ?>
                            <a href="?pagina=<?php echo $i; ?>" 
                               class="px-4 py-2 <?php echo ($i == $pagina_atual) ? 'bg-indigo-600 text-white font-bold' : 'bg-white text-gray-600 hover:bg-indigo-50'; ?> border border-gray-200 rounded-lg text-sm transition">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if($p_fim < $total_paginas): ?>
                            <?php if($p_fim < $total_paginas - 1): ?><span class="px-2 py-2 text-gray-400">...</span><?php endif; ?>
                            <a href="?pagina=<?php echo $total_paginas; ?>" class="px-3 py-2 bg-white border border-gray-200 rounded-lg text-sm hover:bg-gray-100 transition"><?php echo $total_paginas; ?></a>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex justify-center md:justify-end">
                    <a href="admin.php" 
                       class="bg-white px-5 py-2 rounded-lg shadow-sm text-sm font-medium text-gray-600 
                              hover:text-indigo-600 hover:bg-indigo-50 hover:shadow-md 
                              transform hover:-translate-x-1 transition-all duration-200 flex items-center border border-gray-200">
                        Voltar
                    </a>
                </div>
            </div>
        </div>
    </main>
    
    <footer class="bg-gray-850 text-white py-5 bg-[#1e293b] w-full mt-auto">
        <div class="w-full text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer >

</body>
</html>
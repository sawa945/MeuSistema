<?php
session_start();

// Verifica se o utilizador está logado como admin
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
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

// Buscar todos os funcionários
$sql_funcionarios = "SELECT id, nome, email, funcao FROM funcionarios ORDER BY nome";
$result_funcionarios = $conn->query($sql_funcionarios);

// Buscar registros de ponto
$data_inicio = isset($_GET['data_inicio']) ? $_GET['data_inicio'] : date('Y-m-01');
$data_fim = isset($_GET['data_fim']) ? $_GET['data_fim'] : date('Y-m-t');
$funcionario_id = isset($_GET['funcionario_id']) ? $_GET['funcionario_id'] : null;

$sql_registros = "SELECT r.*, f.nome as nome_funcionario, f.funcao,
                 TIME(r.data_hora) as hora_registro,
                 CASE 
                    WHEN r.tipo = 'entrada' THEN 'Presente'
                    WHEN r.tipo = 'saida' THEN 'Presente'
                    WHEN EXISTS (
                        SELECT 1 FROM feriados_ausencias fa 
                        WHERE (fa.funcionario_id = r.funcionario_id OR fa.funcionario_id IS NULL)
                        AND DATE(r.data_hora) BETWEEN fa.data_inicio AND fa.data_fim
                    ) THEN 'Ausência Justificada'
                    ELSE 'Ausente'
                 END as status,
                 (
                    SELECT GROUP_CONCAT(
                        CONCAT(
                            CASE fa.tipo
                                WHEN 'feriado' THEN 'Feriado'
                                WHEN 'ferias' THEN 'Férias'
                                WHEN 'licenca' THEN 'Licença'
                                WHEN 'ausencia_justificada' THEN 'Ausência Justificada'
                            END,
                            ': ',
                            fa.descricao
                        ) SEPARATOR '; '
                    )
                    FROM feriados_ausencias fa
                    WHERE (fa.funcionario_id = r.funcionario_id OR fa.funcionario_id IS NULL)
                    AND DATE(r.data_hora) BETWEEN fa.data_inicio AND fa.data_fim
                 ) as motivo_ausencia
                 FROM registros_ponto r 
                 JOIN funcionarios f ON r.funcionario_id = f.id 
                 WHERE DATE(r.data_hora) BETWEEN ? AND ?";
$params = [$data_inicio, $data_fim];
$types = "ss";

if ($funcionario_id) {
    $sql_registros .= " AND r.funcionario_id = ?";
    $params[] = $funcionario_id;
    $types .= "i";
}

$sql_registros .= " ORDER BY f.nome, r.data_hora DESC";
$stmt = $conn->prepare($sql_registros);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result_registros = $stmt->get_result();

// Debug para verificar os valores
$debug_query = "SELECT DISTINCT tipo FROM registros_ponto";
$debug_result = $conn->query($debug_query);
$debug_values = [];
while($row = $debug_result->fetch_assoc()) {
    $debug_values[] = $row['tipo'];
}
error_log("Valores únicos de tipo: " . implode(", ", $debug_values));

// Agrupar registros por funcionário e data
$registros_agrupados = [];
while($registro = $result_registros->fetch_assoc()) {
    $funcionario = $registro['nome_funcionario'];
    $data = date('Y-m-d', strtotime($registro['data_hora']));
    
    if (!isset($registros_agrupados[$funcionario])) {
        $registros_agrupados[$funcionario] = [];
    }
    if (!isset($registros_agrupados[$funcionario][$data])) {
        $registros_agrupados[$funcionario][$data] = ['entrada' => null, 'saida' => null];
    }
    
    if ($registro['tipo'] == 'entrada' && $registros_agrupados[$funcionario][$data]['entrada'] === null) {
         $registros_agrupados[$funcionario][$data]['entrada'] = $registro;
    } elseif ($registro['tipo'] == 'saida' && $registros_agrupados[$funcionario][$data]['saida'] === null) {
        $registros_agrupados[$funcionario][$data]['saida'] = $registro;
    } else {
        // Tratar múltiplos registros do mesmo tipo no mesmo dia (opcional)
        // Por enquanto, apenas pega o primeiro de cada tipo devido à ordenação DESC
         if ($registro['tipo'] == 'entrada') {
             $registros_agrupados[$funcionario][$data]['entrada'] = $registro;
         } elseif ($registro['tipo'] == 'saida') {
             $registros_agrupados[$funcionario][$data]['saida'] = $registro;
         }
    }
}

// Ordenar por data crescente para exibição
foreach($registros_agrupados as $funcionario => $registros_por_dia) {
    krsort($registros_agrupados[$funcionario]);
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registros de Ponto - Sistema de Controlo de Efectividade</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        .registro-row:hover {
            background-color: #f9fafb;
        }
    </style>
</head>
<body class="bg-gray-100">
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="container mx-auto py-6 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-2xl font-semibold text-gray-800">Registros de Ponto</h2>
            <a href="admin.php" class="bg-gray-500 text-white px-4 py-2 rounded hover:bg-gray-600 transition duration-300">
                Voltar
            </a>
        </div>

        <!-- Registros de Ponto -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-800">Filtrar Registros</h3>
                <button onclick="gerarPDF()" class="bg-red-500 text-white px-4 py-2 rounded hover:bg-red-600 transition duration-300">
                    Imprimir Efectividade
                </button>
            </div>

            <!-- Filtros -->
            <form method="GET" class="mb-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700">Data Início</label>
                    <input type="date" name="data_inicio" value="<?php echo $data_inicio; ?>" 
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Data Fim</label>
                    <input type="date" name="data_fim" value="<?php echo $data_fim; ?>" 
                           class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700">Funcionário</label>
                    <select name="funcionario_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        <option value="">Todos</option>
                        <?php 
                        $result_funcionarios->data_seek(0);
                        while($func = $result_funcionarios->fetch_assoc()): 
                        ?>
                            <option value="<?php echo $func['id']; ?>" <?php echo $funcionario_id == $func['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($func['nome']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="flex items-end">
                    <button type="submit" class="w-full bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600 transition duration-300">
                        Filtrar
                    </button>
                </div>
            </form>

            <!-- Tabela de Registros -->
            <div class="overflow-x-auto">
                <?php foreach($registros_agrupados as $funcionario => $registros_por_dia): ?>
                    <div class="mb-8">
                        <h4 class="text-lg font-semibold text-gray-800 mb-4"><?php echo htmlspecialchars($funcionario); ?></h4>
                        <table class="min-w-full divide-y divide-gray-200 mb-6">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Dia</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Hora</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach($registros_por_dia as $data => $registros_do_dia): ?>
                                    <?php 
                                    $entrada = $registros_do_dia['entrada'];
                                    $saida = $registros_do_dia['saida'];
                                    ?>
                                    <tr class="registro-row">
                                        <td rowspan="2" class="px-6 py-4 whitespace-nowrap align-middle border-r border-gray-200"><?php echo date('d/m/Y', strtotime($data)); ?></td>
                                        <?php if ($entrada): ?>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('H:i:s', strtotime($entrada['data_hora'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">Entrada</td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $entrada['status'] === 'Presente' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                    <?php echo $entrada['status']; ?>
                                                </span>
                                                <?php if ($entrada['status'] === 'Ausência Justificada' && !empty($entrada['motivo_ausencia'])): ?>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        <?php echo htmlspecialchars($entrada['motivo_ausencia']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        <?php else: ?>
                                             <td class="px-6 py-4 whitespace-nowrap">--:--:--</td>
                                             <td class="px-6 py-4 whitespace-nowrap">Entrada</td>
                                             <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Ausente</span></td>
                                        <?php endif; ?>
                                    </tr>
                                    <tr class="registro-row">
                                        <?php if ($saida): ?>
                                            <td class="px-6 py-4 whitespace-nowrap"><?php echo date('H:i:s', strtotime($saida['data_hora'])); ?></td>
                                            <td class="px-6 py-4 whitespace-nowrap">Saída</td>
                                            <td class="px-6 py-4 whitespace-nowrap">
                                                <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full <?php echo $saida['status'] === 'Presente' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                    <?php echo $saida['status']; ?>
                                                </span>
                                                <?php if ($saida['status'] === 'Ausência Justificada' && !empty($saida['motivo_ausencia'])): ?>
                                                    <div class="text-xs text-gray-500 mt-1">
                                                        <?php echo htmlspecialchars($saida['motivo_ausencia']); ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                        <?php else: ?>
                                             <td class="px-6 py-4 whitespace-nowrap">--:--:--</td>
                                             <td class="px-6 py-4 whitespace-nowrap">Saída</td>
                                             <td class="px-6 py-4 whitespace-nowrap"><span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-red-100 text-red-800">Ausente</span></td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>

	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.31/jspdf.plugin.autotable.min.js"></script>
    
   <script>
    //Função para Gerar Pdf
    function gerarPDF() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();
        
        try {
            // Pegar datas dos inputs para o nome do arquivo
            const dataInicio = document.querySelector('input[name="data_inicio"]').value;
            const dataFim = document.querySelector('input[name="data_fim"]').value;

            // Configurações de Título
            doc.setFont("helvetica", "bold");
            doc.setFontSize(16);
            doc.text('Registros de Ponto - FAS Namibe', 14, 15);
            
            doc.setFontSize(10);
            doc.setFont("helvetica", "normal");
            doc.text(`Período: ${dataInicio} a ${dataFim}`, 14, 22);

            let y = 30;

            // Seleciona as div de cada funcionário (baseado no seu foreach do PHP)
            const employeeSections = document.querySelectorAll('.overflow-x-auto > div');

            if (employeeSections.length === 0) {
                Swal.fire({
                    icon: 'warning',
                    title: 'Nenhum dado encontrado',
                    text: 'Não existem registros para imprimir no período selecionado.',
                    confirmButtonColor: '#3b82f6'
                });
                return;
            }

            employeeSections.forEach((section, index) => {
                const nomeFuncionario = section.querySelector('h4').textContent;
                const tabelaHTML = section.querySelector('table');

                // Adicionar nova página se não for o primeiro e o espaço for curto
                if (index > 0) {
                    doc.addPage();
                    y = 20;
                }

                doc.setFontSize(12);
                doc.setFont("helvetica", "bold");
                doc.text(nomeFuncionario, 14, y);
                y += 5;

                const tableData = [];
                const rows = tabelaHTML.querySelectorAll('tbody tr');

                // Coleta de dados com limpeza de espaços e quebras de linha
                rows.forEach(row => {
                    const cells = row.querySelectorAll('td');
                    // No seu HTML, o Dia tem rowspan=2, então algumas linhas tem 4 células e outras 3
                    if (cells.length === 4) {
                        // Linha de Entrada (Dia, Hora, Tipo, Status)
                        tableData.push([
                            cells[0].textContent.trim(), 
                            cells[1].textContent.trim(), 
                            cells[2].textContent.trim(), 
                            cells[3].innerText.split('\n')[0].trim() // Pega apenas o Status, ignora o motivo se houver
                        ]);
                    } else if (cells.length === 3) {
                        // Linha de Saída (Hora, Tipo, Status) - O dia é herdado da anterior
                        const ultimoDia = tableData[tableData.length - 1][0];
                        tableData.push([
                            ultimoDia, 
                            cells[0].textContent.trim(), 
                            cells[1].textContent.trim(), 
                            cells[2].innerText.split('\n')[0].trim()
                        ]);
                    }
                });

                // Lógica dinâmica de Rowspan para evitar erros
                const rowCounts = {};
                tableData.forEach(d => { rowCounts[d[0]] = (rowCounts[d[0]] || 0) + 1; });

                const formattedData = [];
                const processedDays = new Set();

                tableData.forEach(row => {
                    if (!processedDays.has(row[0])) {
                        formattedData.push([
                            { content: row[0], rowSpan: rowCounts[row[0]], vAlign: 'middle', halign: 'center' },
                            row[1], row[2], row[3]
                        ]);
                        processedDays.add(row[0]);
                    } else {
                        formattedData.push([row[1], row[2], row[3]]);
                    }
                });

                doc.autoTable({
                    startY: y,
                    head: [['Dia', 'Hora', 'Tipo', 'Status']],
                    body: formattedData,
                    theme: 'grid',
                    headStyles: { fillColor: [59, 130, 246], textColor: 255 },
                    styles: { fontSize: 8, cellPadding: 2 },
                    margin: { left: 14 },
                    didDrawPage: (data) => { y = data.cursor.y; }
                });

                y = doc.lastAutoTable.finalY + 15;
            });

            // Rodapé com numeração
            const pageCount = doc.internal.getNumberOfPages();
            for (let i = 1; i <= pageCount; i++) {
                doc.setPage(i);
                doc.setFontSize(8);
                doc.text(`Página ${i} de ${pageCount} - Gerado em ${new Date().toLocaleDateString()}`, doc.internal.pageSize.width / 2, doc.internal.pageSize.height - 10, { align: 'center' });
            }

            doc.save(`Efectividade_${dataInicio}_a_${dataFim}.pdf`);

            Swal.fire({
                icon: 'success',
                title: 'PDF Gerado!',
                text: 'O arquivo foi baixado com sucesso.',
                timer: 2000,
                showConfirmButton: false
            });

        } catch (error) {
            console.error(error);
            Swal.fire({
                icon: 'error',
                title: 'Erro ao gerar PDF',
                text: 'Ocorreu um problema técnico. Verifique o console do navegador.',
                confirmButtonColor: '#ef4444'
            });
        }
    }
</script>

</body>
</html>
<?php
$conn->close();
?> 
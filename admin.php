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

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// --- LÓGICA DE FILTROS DINÂMICOS ---
$filtro_municipio = $_GET['municipio'] ?? null;
$filtro_genero = $_GET['genero'] ?? null;

$condicoes = [];
if ($filtro_municipio) {
    $condicoes[] = "municipio = '" . $conn->real_escape_string($filtro_municipio) . "'";
}
if ($filtro_genero) {
    $condicoes[] = "genero = '" . $conn->real_escape_string($filtro_genero) . "'";
}

$where_clause = !empty($condicoes) ? " WHERE " . implode(" AND ", $condicoes) : "";

// --- BUSCA DE DADOS PARA OS GRÁFICOS (Sempre globais para os labels) ---
$municipios_query = $conn->query("SELECT municipio, COUNT(*) as total FROM funcionarios GROUP BY municipio");
$labels_municipios = [];
$dados_municipios = [];
while ($row = $municipios_query->fetch_assoc()) {
    $labels_municipios[] = $row['municipio'] ?? 'Não Definido';
    $dados_municipios[] = $row['total'];
}

// --- BUSCA DE DADOS PARA OS CARDS E GRÁFICO GÉNERO (Respeitam o filtro) ---
$query_estados = "SELECT `estado_actual` as estado, COUNT(*) as total 
                  FROM funcionarios 
                  $where_clause
                  GROUP BY `estado_actual`
                  ORDER BY total DESC";
$result_estados = $conn->query($query_estados);

$total_homens = $conn->query("SELECT COUNT(*) as total FROM funcionarios " . ($where_clause ? $where_clause . " AND " : " WHERE ") . "genero = 'M'")->fetch_assoc()['total'] ?? 0;
$total_mulheres = $conn->query("SELECT COUNT(*) as total FROM funcionarios " . ($where_clause ? $where_clause . " AND " : " WHERE ") . "genero = 'F'")->fetch_assoc()['total'] ?? 0;

$total_geral = $conn->query("SELECT COUNT(*) as total FROM funcionarios $where_clause")->fetch_assoc()['total'];

// --- BUSCA DE DADOS PARA OS CARDS E GRÁFICO GÉNERO ---

// 1. Total Geral (Respeitando o filtro)
$total_geral_query = $conn->query("SELECT COUNT(*) as total FROM funcionarios $where_clause");
$total_geral = $total_geral_query->fetch_assoc()['total'] ?? 0;

// 2. Total de Homens (Respeitando o filtro)
$sql_h = "SELECT COUNT(*) as total FROM funcionarios $where_clause " . ($where_clause ? " AND " : " WHERE ") . " genero = 'M'";
$total_homens = $conn->query($sql_h)->fetch_assoc()['total'] ?? 0;

// 3. Total de Mulheres (Respeitando o filtro)
$sql_f = "SELECT COUNT(*) as total FROM funcionarios $where_clause " . ($where_clause ? " AND " : " WHERE ") . " genero = 'F'";
$total_mulheres = $conn->query($sql_f)->fetch_assoc()['total'] ?? 0;

// 4. Cálculo das percentagens para o gráfico (Baseado no total filtrado)
$perc_m = ($total_geral > 0) ? ($total_homens / $total_geral) * 100 : 0;
$perc_f = ($total_geral > 0) ? ($total_mulheres / $total_geral) * 100 : 0;

// 5. Consulta para os Cards de Situação (Já está correta no seu código)
$query_estados = "SELECT `estado_actual` as estado, COUNT(*) as total 
                  FROM funcionarios 
                  $where_clause
                  GROUP BY `estado_actual`
                  ORDER BY total DESC";
$result_estados = $conn->query($query_estados);

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Painel Administrativo | GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body { font-family: 'Poppins', sans-serif; background-color: #f3f4f6; }
        .action-card {
            background: white; padding: 20px; border-radius: 8px; text-align: center;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1); transition: all 0.3s;
            border-bottom: 4px solid #2563eb; text-decoration: none; color: #1f2937;
        }
        .action-card:hover { transform: translateY(-5px); border-bottom-color: #1d4ed8; }
    </style>
</head>
<body>
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <div class="container mx-auto px-4 py-8">
        <h2 class="text-2xl font-bold text-gray-800 mb-6">Painel de Controle</h2>

        <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-10">
           
            <a href="cadastrar_funcionario.php" class="action-card">
                <strong class="block text-lg">Novo Funcionário</strong>
                <p class="text-sm text-gray-500">Cadastrar novo membro</p>
            </a>
             <a href="importar_estagiarios.php" class="action-card">
                <strong class="block text-lg">Importar Estagiários</strong>
                <p class="text-sm text-gray-500">Carregar ficheiro dos estagiários</p>
            </a>
             <a 
href="registros_ponto.php" 
class="action-card">
                <strong class="block text-lg">Efectividade da Equipa</strong>
                <p class="text-sm text-gray-500">Livro de pontos</p>
            </a>
            <a href="aniversarios.php" class="action-card">
                <strong class="block text-lg">Aniversariantes</strong>
                <p class="text-sm text-gray-500">Ver quem faz anos</p>
            </a>
            <a href="gerir_ausencias.php" class="action-card">
                <strong class="block text-lg">Ausências</strong>
                <p class="text-sm text-gray-500">Gerir faltas e licenças</p>
            </a>
            <a href="imprimir_lista_de_funcionarios.php" class="action-card">
                <strong class="block text-lg">Relatórios</strong>
                <p class="text-sm text-gray-500">Imprimir listas</p>
            </a>
            <a href="lista_selecao_upload.php" class="action-card">
                <strong class="block text-lg">Carregar Documentos</strong>
                <p class="text-sm text-gray-500">Selecionar funcionário para upload</p>
            </a>
            <a href="kwenda_upload.php" class="action-card">
                <strong class="block text-lg">Importar Ticket</strong>
                <p class="text-sm text-gray-500">Ficheiro de controlo de Pagamentos</p>
            </a>
        </div>

        <!-- Cards de Situação Profissional -->
<h3 class="text-lg font-bold text-gray-700 mb-3 flex items-center gap-2">
    Situação Actual dos Estagiários:
    <?php if($filtro_municipio) echo "<span class='text-blue-600 font-semibold'> $filtro_municipio</span>"; ?>
    <?php if($filtro_genero) echo "<span class='text-pink-600 font-semibold'> (" . ($filtro_genero == 'M' ? 'Masculinos' : 'Femininos') . ")</span>"; ?>
</h3>

<div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
    
    <!-- CARD DO TOTAL GERAL (REDUZIDO) -->
    <div class="bg-blue-600 p-4 rounded-lg shadow-sm flex justify-between items-center transition hover:shadow-md">
        <div>
            <h4 class="text-blue-100 text-[10px] font-medium uppercase tracking-wider">Total Estagiários</h4>
            <p class="text-2xl font-bold text-white mt-0.5"><?php echo $total_geral; ?></p>
        </div>
        <div class="text-2xl text-white opacity-30">👥</div>
    </div>

    <?php if ($result_estados && $result_estados->num_rows > 0): ?>
        <?php 
        $result_estados->data_seek(0); 
        while($row = $result_estados->fetch_assoc()): 
            $estado = $row['estado'] ?? 'Não Definido';
            $cor = 'border-blue-500';
            $icone = '👤'; 

            if (stripos($estado, 'Técnico') !== false) { $cor = 'border-green-500'; $icone = '🚀'; }
            elseif (stripos($estado, 'não trabalha') !== false) { $cor = 'border-red-500'; $icone = '🔍'; }
            elseif (stripos($estado, 'própria') !== false) { $cor = 'border-purple-500'; $icone = '💡'; }
            elseif (stripos($estado, 'externo') !== false) { $cor = 'border-yellow-500'; $icone = '🏢'; }
        ?>
        <div class="bg-white p-4 rounded-lg shadow-sm border-l-4 <?php echo $cor; ?> flex justify-between items-center transition hover:shadow-md">
            <div class="overflow-hidden">
                <h4 class="text-gray-400 text-[10px] font-medium uppercase tracking-wider truncate" title="<?php echo htmlspecialchars($estado); ?>">
                    <?php echo htmlspecialchars($estado); ?>
                </h4>
                <p class="text-2xl font-bold text-gray-800 mt-0.5"><?php echo $row['total']; ?></p>
            </div>
            <div class="text-2xl opacity-30"><?php echo $icone; ?></div>
        </div>
        <?php endwhile; ?>
    <?php endif; ?>
</div>
        <!-- Seção de Gráficos -->
       <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
    <!-- Card: Distribuição por Gênero -->
    <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-100">
        <h3 class="text-xl font-bold mb-2 text-gray-800 text-center">Distribuição por Gênero</h3>
        
        <!-- Legenda com Ícones de Pessoas -->
        <div class="flex justify-center gap-6 mb-6">
            <!-- Masculino -->
            <div class="flex items-center gap-3">
                <div class="p-2 bg-blue-100 rounded-full">
                    <svg class="w-5 h-5 text-blue-600" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M10 2a4 4 0 100 8 4 4 0 000-8zM7 10a5 5 0 00-5 5v2h16v-2a5 5 0 00-5-5H7z"></path>
                    </svg>
                </div>
               <div class="flex flex-col">
                    <span class="text-[10px] uppercase tracking-wider text-gray-400 font-bold">Masculino</span>
                    <span class="text-sm font-bold text-gray-700">
                        <?php echo number_format($perc_m, 1); ?>%
                    </span>
              </div>
            </div>

            <!-- Feminino -->
            <div class="flex items-center gap-3">
                <div class="p-2 bg-pink-100 rounded-full">
                    <svg class="w-5 h-5 text-pink-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 2a4 4 0 100 8 4 4 0 000-8zM3.4 15.5c0-1.7 1.3-3 3-3h7.2c1.7 0 3 1.3 3 3V17H3.4v-1.5z" clip-rule="evenodd"></path>
                    </svg>
                </div>
                <div class="flex flex-col">
                    <span class="text-[10px] uppercase tracking-wider text-gray-400 font-bold">Feminino</span>
                    <span class="text-sm font-bold text-gray-700">
                        <?php echo number_format($perc_f, 1); ?>%
                    </span>
                </div>
            </div>
        </div>

        <div class="h-64 relative">
            <canvas id="chartGenero"></canvas>
        </div>
        <p class="text-center text-xs text-gray-400 mt-4 italic">Dica: Clique na cor para filtrar</p>
    </div>

    <!-- Card: Estagiários por Município -->
    <div class="bg-white p-6 rounded-2xl shadow-lg border border-gray-100">
        <h3 class="text-xl font-bold mb-6 text-gray-800 text-center">Estagiários por Município</h3>
        <div class="h-64">
            <canvas id="chartMunicipio"></canvas>
        </div>
        <p class="text-center text-xs text-gray-400 mt-4 italic">Dica: Clique na barra para filtrar</p>
    </div>
</div>

    <footer class="text-center py-10 text-gray-400 text-sm">
        <p>© <?php echo date('Y'); ?> FAS Namibe | Desenvolvido para GEREFASN 1.0</p>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const urlParams = new URLSearchParams(window.location.search);
        const municipioAtual = urlParams.get('municipio');
        const generoAtual = urlParams.get('genero');

        // --- GRÁFICO GÉNERO (DOUGHNUT) ---
        const ctx = document.getElementById('chartGenero').getContext('2d');
        new Chart(ctx, {
            type: 'doughnut', // ou 'pie'
            data: {
                labels: ['Masculino', 'Feminino'],
                datasets: [{
                    data: [<?php echo $perc_m; ?>, <?php echo $perc_f; ?>],
                    backgroundColor: ['#2563eb', '#db2777'], // Azul e Rosa profissionais
                    borderWidth: 10,
                    borderColor: '#ffffff', // Adicionei uma borda branca para separar melhor as fatias
                    overBorderWidth: 30,
                   
            
            // ESTA É A PROPRIEDADE QUE CRIA O EFEITO DE "SAIR"
                    hoverOffset: 30
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                onClick: (evt, elements) => {
                        if (elements.length > 0) {
                            const index = elements[0].index;
                            const genero = index === 0 ? 'M' : 'F'; // 0 é Masculino, 1 é Feminino

                            let url = new URL(window.location.href);
                            if (genero === generoAtual) {
                                url.searchParams.delete('genero');
                            } else {
                                url.searchParams.set('genero', genero);
                            }
                            window.location.href = url.href;
                        }
                    	},
                plugins: {
                    // ESTA É A PARTE QUE REMOVE A LEGENDA TEXTUAL
                    legend: {
                        display: false 
                    },
                    tooltip: {
                        enabled: true
                    }
                },
                cutout: '40%' // Deixa o gráfico no estilo "Donut" elegante
            }
        });

        // --- GRÁFICO MUNICÍPIOS (BAR) ---
// --- GRÁFICO MUNICÍPIOS (BARRA PROFISSIONAL COM DESTAQUE) ---
const ctxM = document.getElementById('chartMunicipio').getContext('2d');

// 1. Criar o gradiente padrão
const gradBarra = ctxM.createLinearGradient(0, 0, 0, 400);
gradBarra.addColorStop(0, '#4f46e5'); 
gradBarra.addColorStop(1, '#818cf8');

// 2. Preparar os dados e a seleção
const labelsMunicipios = <?php echo json_encode($labels_municipios); ?>;
const municipioSelecionado = "<?php echo $filtro_municipio; ?>"; 

// 3. Gerar arrays de cores dinâmicas baseados na seleção
const coresBarras = labelsMunicipios.map(label => 
    label === municipioSelecionado ? '#f59e0b' : gradBarra // Amarelo se selecionado, senão gradiente
);

const coresBordas = labelsMunicipios.map(label => 
    label === municipioSelecionado ? '#b45309' : 'transparent' // Borda apenas no selecionado
);

const chartM = new Chart(ctxM, {
    type: 'bar',
    data: {
        labels: labelsMunicipios,
        datasets: [{
            label: 'Estagiários',
            data: <?php echo json_encode($dados_municipios); ?>,
            backgroundColor: coresBarras, // Usa o array dinâmico
            borderColor: coresBordas,    // Usa o array dinâmico
            borderWidth: 2,
            borderRadius: 8,
            borderSkipped: false,
            barPercentage: 0.6,
            categoryPercentage: 0.5
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#1e293b',
                padding: 12,
                borderRadius: 8,
                callbacks: {
                    title: (items) => {
                        const item = items[0];
                        // Adiciona um ícone no tooltip se estiver selecionado
                        return item.label === municipioSelecionado ? `📍 ${item.label} (Ativo)` : item.label;
                    },
                    label: (context) => ` Total: ${context.raw} estagiários`
                }
            }
        },
        scales: {
            y: {
                beginAtZero: true,
                grid: { display: true, drawBorder: false, color: '#e2e8f0' },
                ticks: { stepSize: 1, font: { family: 'Poppins', size: 11 } }
            },
            x: {
                grid: { display: false },
                ticks: { font: { family: 'Poppins', size: 11, weight: '600' } }
            }
        },
        onClick: (evt) => {
            const points = chartM.getElementsAtEventForMode(evt, 'index', { intersect: false }, true);
            if (points.length > 0) {
                const index = points[0].index;
                const sel = chartM.data.labels[index];
                let url = new URL(window.location.href);
                // Lógica de toggle: se clicar no já selecionado, ele limpa o filtro
                sel === municipioSelecionado ? url.searchParams.delete('municipio') : url.searchParams.set('municipio', sel);
                window.location.href = url.href;
            }
        }
    }
});
    </script>
</body>
</html>
<?php $conn->close(); ?>
<?php
session_start();
include 'conexao.php';

$conn = getConnection();
date_default_timezone_set('Africa/Luanda');

if (!isset($_SESSION['funcionario_id'])) {
    header("Location: login.php");
    exit();
}

$funcionario_id = $_SESSION['funcionario_id'];
$mes_atual = date('m');
$ano_atual = date('Y');

// Lógica para Salvar na Base de Dados
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['gravar_relatorio'])) {
    $data_hoje = date('Y-m-d H:i:s');
    
    // Verifica se já existe um relatório para este mês para evitar duplicados
    $check = $conn->prepare("SELECT id FROM relatorios_mensais WHERE funcionario_id = ? AND mes = ? AND ano = ?");
    $check->bind_param("iii", $funcionario_id, $mes_atual, $ano_atual);
    $check->execute();
    $resultado_check = $check->get_result();

    if ($resultado_check->num_rows > 0) {
        $msg_db = "Atenção: Já existe um relatório guardado para este período.";
        $msg_tipo = "orange";
    } else {
        $stmt_save = $conn->prepare("INSERT INTO relatorios_mensais (funcionario_id, mes, ano, data_geracao) VALUES (?, ?, ?, ?)");
        $stmt_save->bind_param("iiis", $funcionario_id, $mes_atual, $ano_atual, $data_hoje);
        
        if ($stmt_save->execute()) {
            $msg_db = "Relatório registado com sucesso na base de dados!";
            $msg_tipo = "green";
        } else {
            $msg_db = "Erro ao gravar: " . $conn->error;
            $msg_tipo = "red";
        }
    }
}

// Query para buscar as atividades (mesma que já usas)
$query = "SELECT * FROM atividades WHERE enviado_mensal = 1 AND MONTH(data_envio_semanal) = ? AND YEAR(data_envio_semanal) = ? AND funcionario_id = ? ORDER BY data_envio_semanal ASC";
$stmt = $conn->prepare($query);
$stmt->bind_param("ssi", $mes_atual, $ano_atual, $funcionario_id);
$stmt->execute();
$relatorios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

$meses = [1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril', 5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto', 9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'];
$periodo_pt = $meses[(int)$mes_atual] . " de " . $ano_atual;
?>


<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Relatório Mensal - GEREFASN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap');
        body { font-family: 'Inter', sans-serif; }

        /* Ajuste para o PDF não cortar o conteúdo */
        .pdf-content { background: white; width: 100%; }

        @media print {
            .no-print { display: none !important; }
        }

        .section-title {
            position: relative;
            padding-left: 1rem;
            border-left: 4px solid #1e3a8a;
        }
    </style>
</head>
<body class="bg-slate-50 antialiased">

    <div class="no-print">
        <?php 
        include 'header.php'; 
        mostrarHeader('funcionario'); 
        ?>
    </div>

    <main class="container mx-auto py-12 px-4 mb-20">
        <div id="relatorio-final" class="max-w-5xl mx-auto bg-white shadow-2xl overflow-hidden border border-slate-200 pdf-content">
            
            <div class="h-2 bg-blue-900 no-print"></div>

            <header class="p-10 border-b border-slate-100 bg-slate-50/50">
                <div class="flex flex-col md:flex-row justify-between items-center gap-6">
                    <div class="text-center md:text-left">
                        <h1 class="text-4xl font-extrabold text-blue-900 tracking-tight leading-none uppercase">
                            Relatório Mensal
                        </h1>
                        <p class="text-slate-500 mt-2 font-medium text-lg uppercase tracking-widest">
                            Atividades e Desempenho
                        </p>
                    </div>
                    
                    <div class="bg-white p-4 rounded-lg border border-slate-200 shadow-sm text-center md:text-right min-w-[250px]">
                        <div class="text-xs text-slate-400 uppercase font-bold tracking-tighter">Período de Referência</div>
                        <div class="text-blue-900 font-bold text-xl"><?= $periodo_pt ?></div>
                        <div class="text-sm text-slate-600 mt-1 border-t pt-1"><?= $_SESSION['funcionario_nome'] ?></div>
                    </div>
                </div>
            </header>

            <div class="p-10 space-y-16">
                <?php 
                    $cont = 0; 
                    foreach ($relatorios as $rel): 
                    ?>
                    <article class="relative">
                        <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                            <div class="md:col-span-1 border-r border-slate-100 pr-4 hidden md:block">
                                <span class="text-slate-300 font-black text-6xl opacity-20 block">#<?= ++$cont ?></span>
                                <div class="mt-4 text-xs font-bold text-slate-400 uppercase">Bloco de Atividade</div>
                            </div>

                            <div class="md:col-span-3 space-y-8">
                                <div>
                                    <h3 class="section-title text-sm font-bold text-blue-900 uppercase tracking-widest mb-3 italic">1. Objectivos Operacionais</h3>
                                    <p class="text-slate-700 leading-relaxed text-base"><?= nl2br(htmlspecialchars($rel['objetivo'])) ?></p>
                                </div>

                                <div>
                                    <h3 class="section-title text-sm font-bold text-blue-900 uppercase tracking-widest mb-3 italic">2. Actividades Executadas</h3>
                                    <p class="text-slate-700 leading-relaxed text-base"><?= nl2br(htmlspecialchars($rel['atividade'])) ?></p>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-8">
                                    <div>
                                        <h3 class="section-title text-sm font-bold text-blue-900 uppercase tracking-widest mb-3 italic">3. Resultados</h3>
                                        <p class="text-slate-700 text-sm leading-snug"><?= nl2br(htmlspecialchars($rel['resultados_obtidos'])) ?></p>
                                    </div>
                                    <div>
                                        <h3 class="section-title text-sm font-bold text-blue-900 uppercase tracking-widest mb-3 italic">4. Participantes</h3>
                                        <p class="text-slate-700 text-sm leading-snug"><?= nl2br(htmlspecialchars($rel['participantes'])) ?></p>
                                    </div>
                                </div>

                                <?php if(!empty($rel['constrangimentos'])): ?>
                                <div class="bg-red-50/50 p-4 border border-red-100 rounded-lg">
                                    <h3 class="text-xs font-bold text-red-800 uppercase tracking-widest mb-2 flex items-center">
                                        <span class="mr-2">⚠️</span> 5. Constrangimentos
                                    </h3>
                                    <p class="text-red-900 text-sm italic"><?= nl2br(htmlspecialchars($rel['constrangimentos'])) ?></p>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="section-divider mt-16 border-b border-slate-100"></div>
                    </article>
                <?php endforeach; ?>
            </div>

            <footer class="p-10 bg-slate-50/50">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-16 text-center mt-10">
                    <div>
                        <div class="w-64 h-px bg-slate-300 mx-auto mb-4"></div>
                        <p class="text-xs font-bold text-slate-800 uppercase tracking-widest italic">O Estagiário</p>
                        <p class="text-[10px] text-slate-400 mt-1"><?= $_SESSION['funcionario_nome'] ?></p>
                    </div>
                    <div>
                        <div class="w-64 h-px bg-slate-300 mx-auto mb-4"></div>
                        <p class="text-xs font-bold text-slate-800 uppercase tracking-widest italic">A Directora Provincial</p>
                        <p class="text-[10px] text-slate-400 mt-1">FAS - Namibe</p>
                    </div>
                </div>
                
                <div class="mt-16 pt-6 border-t border-slate-200 flex justify-between items-center text-[10px] text-slate-400 uppercase tracking-[0.2em]">
                    <span>Gerado em: <?= date('d/m/Y H:i') ?></span>
                </div>
                
                <div class="p-8 flex flex-col items-center gap-4 no-print border-t border-slate-100 bg-white">
   

                    <div class="flex gap-4">
                       <form method="POST" class="no-print">
                            <button type="submit" name="gravar_relatorio" class="bg-blue-900 text-white px-8 py-4 rounded-full font-bold shadow-lg hover:bg-blue-800 transition-all flex items-center gap-2">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2h-3m-1 4l-3 3m0 0l-3-3m3 3V4" />
                                </svg>
                                GRAVAR NO SISTEMA
                            </button>
                        </form>

                        <button onclick="gerarPDF()" class="bg-green-700 text-white px-8 py-4 rounded-full font-bold shadow-lg hover:bg-green-800 transition-all flex items-center gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            DESCARREGAR PDF
                        </button>

                        <a href="o_meu_relatorio.php" class="bg-slate-100 text-slate-600 px-8 py-4 rounded-full font-bold hover:bg-slate-200 transition-all flex items-center">
                            VOLTAR
                        </a>
                    </div>
                </div>
            </footer>
        </div>

       
    </main>

    <script>
        function gerarPDF() {
            const element = document.getElementById('relatorio-final');
            const options = {
                margin:       [10, 10, 10, 10], // margens [cima, esquerda, baixo, direita]
                filename:     'Relatorio_Mensal_<?= $_SESSION['funcionario_nome'] ?>.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
            };

            // Executa a conversão
            html2pdf().set(options).from(element).save();
        }
        
        
<?php if (isset($msg_db)): ?>
    // Tradução dos tipos de alerta para o padrão do SweetAlert
    let iconType = "<?= $msg_tipo ?>";
    if (iconType === "orange") iconType = "warning";
    if (iconType === "red") iconType = "error";
    if (iconType === "green") iconType = "success";

    Swal.fire({
        title: 'Sistema GEREFASN',
        text: '<?= $msg_db ?>',
        icon: iconType,
        confirmButtonColor: '#1e3a8a', // Cor azul do FAS
        confirmButtonText: 'Entendido'
    });
<?php endif; ?>
    </script>

</body>
</html>
<?php
session_start();
include 'conexao.php';
$conn = getConnection();
date_default_timezone_set('Africa/Luanda'); 

if (!isset($_SESSION['funcionario_id'])) {
    header("Location: index.php");
    exit();
}

$usuario_id = $_SESSION['funcionario_id'];
$mes_atual = date('m');
$ano_atual = date('Y');

// QUERY ÚNICA: Filtra pelo funcionário E pelo mês/ano atual
$query = "SELECT * FROM atividades 
          WHERE enviado_mensal = 1 
          AND MONTH(data_envio_semanal) = ? 
          AND YEAR(data_envio_semanal) = ? 
          AND funcionario_id = ? 
          ORDER BY data_envio_semanal ASC";

$stmt = $conn->prepare($query);
$stmt->bind_param("ssi", $mes_atual, $ano_atual, $usuario_id); // Variáveis corretas
$stmt->execute();
$relatorios = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Agora o total será baseado nos relatórios filtrados corretamente
$total_enviados = count($relatorios);

//Configuração de meses em português
$meses = [
    1 => 'Janeiro', 2 => 'Fevereiro', 3 => 'Março', 4 => 'Abril',
    5 => 'Maio', 6 => 'Junho', 7 => 'Julho', 8 => 'Agosto',
    9 => 'Setembro', 10 => 'Outubro', 11 => 'Novembro', 12 => 'Dezembro'
];

$mes_num = (int)date('m'); // Pega o número do mês atual (ex: 5)
$nome_mes_pt = $meses[$mes_num]; // Converte para 'Maio'
$ano_atual = date('Y');

?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>O Meu Relatório - GEREFASN</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { background-color: #f3f4f6; }
    </style>
</head>
<body>

    <?php 
    // 3. CHAMADA DO HEADER (Essencial para o menu aparecer)
    include 'header.php'; 
    mostrarHeader('funcionario'); 
    ?>

    <main class="container mx-auto px-4 py-8">
        
        <div class="mb-8">
            <h1 class="text-2xl md:text-3xl font-bold text-blue-900 flex items-center">
                <span class="mr-3">📂</span> O Meu Relatório (Fluxo Mensal)
            </h1>
            <p class="text-gray-600 mt-2">Acompanhe os seus relatórios semanais enviados para a compilação final.</p>
        </div>

        <div class="bg-white p-6 rounded-xl shadow-lg mb-8 border-l-8 <?= $total_enviados >= 4 ? 'border-green-500' : 'border-orange-500' ?>">
            <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                <div>
                    <h2 class="text-xl font-bold text-gray-800">
                        Progresso de <?= $nome_mes_pt ?> / <?= $ano_atual ?>
                    </h2>
                    <p class="text-sm text-gray-500">
                        Você enviou <span class="font-bold text-blue-600 text-lg"><?= $total_enviados ?></span> de 4 relatórios necessários.
                    </p>
                </div>
                
                <div>
                    <?php if ($total_enviados >= 4): ?>
                        <button onclick="gerarRelatorioMensal()" 
                                class="bg-green-600 hover:bg-green-700 text-white px-8 py-3 rounded-full font-bold shadow-xl transition-all transform hover:scale-105 flex items-center">
                            <span class="mr-2">✨</span> GERAR RELATÓRIO MENSAL
                        </button>
                    <?php else: ?>
                        <div class="bg-orange-50 text-orange-700 px-4 py-2 rounded-lg border border-orange-200 text-sm font-bold animate-pulse flex items-center">
                            <span class="mr-2">⏳</span> Aguardando mais <?= 4 - $total_enviados ?> semanas...
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="w-full bg-gray-100 rounded-full h-4 flex overflow-hidden">
                <?php for($i=1; $i<=4; $i++): ?>
                    <div class="h-full flex-1 border-r border-white last:border-0 transition-colors duration-500 <?= $i <= $total_enviados ? 'bg-green-500 shadow-inner' : 'bg-gray-200' ?>"></div>
                <?php endfor; ?>
            </div>
            <div class="flex justify-between mt-2 text-[10px] font-bold text-gray-400 uppercase tracking-widest">
                <span>Semana 1</span>
                <span>Semana 2</span>
                <span>Semana 3</span>
                <span>Semana 4</span>
            </div>
        </div>

        <h3 class="text-lg font-bold text-gray-700 mb-4 flex items-center">
            <span class="mr-2">📋</span> Relatórios Enviados Este Mês
        </h3>

        <?php if (empty($relatorios)): ?>
            <div class="bg-white p-10 rounded-xl border-2 border-dashed border-gray-200 text-center">
                <p class="text-gray-400 italic">Nenhum relatório semanal enviado para este mês ainda.</p>
                <a href="dashboard_funcionario.php" class="text-blue-500 hover:underline text-sm mt-2 inline-block">Ir para o Dashboard</a>
            </div>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 gap-6">
                <?php foreach ($relatorios as $index => $rel): ?>
                    <div class="bg-white p-5 rounded-lg border border-gray-100 shadow-sm hover:shadow-md transition-shadow relative">
                        <div class="flex justify-between items-start mb-3">
                            <span class="bg-blue-100 text-blue-700 text-[10px] font-bold px-2 py-1 rounded">
                                SEMANA <?= $index + 1 ?>
                            </span>
                            <span class="text-[10px] text-gray-400 flex items-center">
                                <svg class="w-3 h-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <?= date('d/m/Y H:i', strtotime($rel['data_envio_semanal'])) ?>
                            </span>
                        </div>
                        <h4 class="font-bold text-gray-800 text-sm mb-2 leading-tight">
                            <?= htmlspecialchars($rel['objetivo']) ?>
                        </h4>
                        <div class="text-[11px] text-gray-500 line-clamp-2 italic">
                            📅 Período: <?= date('d/m/Y', strtotime($rel['data_inicio'])) ?> à <?= date('d/m/Y', strtotime($rel['data_fim'])) ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

    </main>

    <footer class="mt-12 py-6 text-center text-gray-400 text-xs border-t">
        © <?= date('Y') ?> GEREFASN 1.0 - Sistema de Gestão de Relatórios
    </footer>

    <script>
    function gerarRelatorioMensal() {
        Swal.fire({
            title: 'Gerar Compilação Mensal?',
            text: "O sistema irá unir as informações das 4 semanas num único documento pronto para impressão.",
            icon: 'success',
            showCancelButton: true,
            confirmButtonColor: '#059669',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Sim, Gerar Agora!',
            cancelButtonText: 'Revisar Semanas',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                window.location.href = 'compilar_mensal.php';
            }
        });
    }
        
       
// Aguarda a página carregar completamente
document.addEventListener('DOMContentLoaded', function() {
    
    // Captura os parâmetros da URL (ex: ?status=sucesso)
    const urlParams = new URLSearchParams(window.location.search);
    
    if (urlParams.get('status') === 'sucesso') {
        Swal.fire({
            title: 'Enviado!',
            text: 'O seu relatório semanal foi contabilizado com sucesso.',
            icon: 'success',
            confirmButtonColor: '#059669',
            timer: 3000, // Fecha sozinho após 3 segundos
            timerProgressBar: true
        }).then(() => {
            // Opcional: Limpa a URL para o "status=sucesso" não aparecer mais se a pessoa atualizar a página
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }

    if (urlParams.get('status') === 'erro') {
        Swal.fire({
            title: 'Erro!',
            text: 'Não foi possível processar o envio. Tente novamente.',
            icon: 'error',
            confirmButtonColor: '#dc2626'
        });
    }
});

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get('status') === 'sucesso') {
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'success',
            title: 'Relatório enviado com sucesso!',
            showConfirmButton: false,
            timer: 3000
        });
    }
    </script>
</body>
</html>
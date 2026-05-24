<?php
session_start();
include 'conexao.php';
include 'header.php'; 

// Verificação de segurança
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Importar Base de Dados - GEREFASN 1.0</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
   
<body class="bg-gray-50 flex flex-col min-h-screen">

    <?php mostrarHeader('admin'); ?>

    <main class="flex-grow container mx-auto px-4 py-8">
        <div class="mb-6 text-sm text-gray-600">
            <a href="admin.php" class="hover:text-blue-600">Painel Principal</a> &gt; 
            <span class="font-semibold">Importação de Estagiários</span>
        </div>

        <div class="bg-white border border-gray-200 rounded-lg shadow-sm">
            <div class="border-b border-gray-200 px-6 py-4 bg-gray-50">
                <h2 class="text-xl font-bold text-gray-800">Carregar Base de Dados Externa</h2>
                <p class="text-sm text-gray-500">Atualize o sistema carregando arquivos Excel ou CSV de estagiários.</p>
            </div>
            
            <div class="p-6 md:p-10">
                <form action="processar_csv.php" method="POST" enctype="multipart/form-data" class="max-w-2xl">
                    <div class="grid grid-cols-1 gap-6">
                        
                        <div class="border-2 border-dashed border-gray-300 rounded-lg p-8 text-center hover:border-blue-400 transition">
                            <label for="arquivo" class="cursor-pointer">
                                <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                    <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                                <span class="mt-2 block text-sm font-medium text-gray-900">
                                    Clique para selecionar o arquivo (Excel ou CSV)
                                </span>
                                <input id="arquivo" name="arquivo" type="file" accept=".csv, .xlsx" class="sr-only" required>
                            </label>
                            <p id="nome-arquivo" class="mt-2 text-blue-600 font-semibold"></p>
                        </div>

                        <div class="bg-blue-50 border-l-4 border-blue-500 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-blue-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-blue-800">Diretrizes de Importação:</h3>
                                    <ul class="mt-2 text-sm text-blue-700 list-disc list-inside space-y-1">
                                        <li><strong>Excel (.xlsx):</strong> Formato recomendado para maior precisão de dados.</li>
                                        <li><strong>CSV:</strong> Verifique se o separador é o ponto e vírgula (;).</li>
                                        <li><strong>Codificação:</strong> UTF-8 (essencial para acentos em nomes e locais).</li>
                                        <li><strong>Estrutura:</strong> O sistema espera o <strong>Nome</strong> na primeira coluna.</li>
                                    </ul>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center space-x-4">
                            <button type="submit" name="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 px-8 rounded shadow-md transition duration-300">
                                Iniciar Processamento
                            </button>
                            <a href="admin.php" class="text-gray-600 hover:underline">Cancelar e Voltar</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>

    <script>
        // Mostra o nome do arquivo após a seleção para dar feedback ao usuário
        document.getElementById('arquivo').onchange = function () {
            if (this.files && this.files[0]) {
                const file = this.files[0];
                const icon = file.name.endsWith('.xlsx') ? '📊 ' : '📄 ';
                document.getElementById('nome-arquivo').innerHTML = "Arquivo Selecionado: " + icon + file.name;
            }
        };
    </script>
     <script>
    // Feedback de seleção de arquivo (seu código atual melhorado)
    document.getElementById('arquivo').onchange = function () {
        if (this.files && this.files[0]) {
            const file = this.files[0];
            const icon = file.name.endsWith('.xlsx') ? '📊 ' : '📄 ';
            document.getElementById('nome-arquivo').innerHTML = "Arquivo Selecionado: " + icon + file.name;
        }
    };

    // Lógica do SweetAlert após importação
    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.has('sucesso')) {
        Swal.fire({
            title: 'Importação Concluída!',
            text: 'A base de dados de estagiários foi actualizada com sucesso.',
            icon: 'success',
            timer: 2000,
            confirmButtonColor: '#2563eb', // Azul do Tailwind (blue-600)
            confirmButtonText: 'Ótimo'
        }).then(() => {
            // Limpa a URL para não repetir o alerta ao atualizar a página
            window.history.replaceState({}, document.title, window.location.pathname);
        });
    }

    if (urlParams.has('erro')) {
        Swal.fire({
            title: 'Erro na Importação',
            text: 'Não foi possível processar o arquivo. Verifique o formato e tente novamente.',
            icon: 'error',
            confirmButtonColor: '#dc2626' // Vermelho do Tailwind (red-600)
        });
    }
</script>
</body>
</html>
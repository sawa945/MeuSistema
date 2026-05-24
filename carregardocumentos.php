<?php
session_start();

// 1. SEGURANÇA: Verifica se o utilizador está logado como admin
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// 2. CONFIGURAÇÕES DA BASE DE DADOS
$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// 3. CAPTURA DO ID: Pegar o ID do estagiário via URL (upload.php?id=XXX)
$funcionario_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if ($funcionario_id === 0) {
    die("Erro: ID do estagiário não especificado.");
}

// 4. DADOS DO ESTAGIÁRIO: Buscar o nome para o Admin confirmar
$sql_user = "SELECT nome FROM funcionarios WHERE id = $funcionario_id";
$res_user = $conn->query($sql_user);
$user_data = $res_user->fetch_assoc();

if (!$user_data) {
    die("Erro: Estagiário não encontrado.");
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Painel Admin - Upload de Documentos</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-slate-50 min-h-screen"> <!-- Removido o flex e center daqui -->
    
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <!-- Container principal para o conteúdo abaixo do header -->
    <div class="flex flex-col items-center justify-center p-4 mt-10">
        <!-- Badge de Sessão Admin -->
        <div class="flex justify-end mb-4">
            <span class="bg-amber-100 text-amber-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider border border-amber-200">
                Sessão de Administrador Ativa
            </span>
        </div>

<!-- Botão Voltar para a Lista de Seleção -->
        <a href="lista_selecao_upload.php" class="inline-flex items-center text-sm text-slate-500 mb-6 hover:text-indigo-600 transition">
            <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Voltar à Lista de Seleção
        </a>

        <div class="bg-white p-8 rounded-3xl shadow-xl border border-slate-100">
            <div class="mb-8 text-center md:text-left">
                <h3 class="text-2xl font-bold text-slate-800">📤 Gestão de Documentos</h3>
                <p class="text-slate-500 text-sm mt-1">A carregar ficheiros para: <span class="font-bold text-indigo-600"><?php echo htmlspecialchars($user_data['nome']); ?></span></p>
            </div>
            
            <form id="uploadForm" enctype="multipart/form-data" class="space-y-6">
                <!-- ID oculto para o processamento -->
                <input type="hidden" name="id_funcionario" value="<?php echo $funcionario_id; ?>">

                <div class="grid grid-cols-1 gap-6">
                    <!-- Seleção do Tipo -->
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-2">Tipo de Documento Oficial</label>
                        <select name="tipo_documento" required class="w-full p-3 border-slate-200 border rounded-xl focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 outline-none bg-slate-50 transition">
                            <option value="Bilhete de identidade">Bilhete de Identidade</option>
                            <option value="CV">Curriculum Vitae (CV)</option>
                            <option value="Certificado">Certificado</option>
                            <option value="Termo de compromisso">Termo de Compromisso</option>
                            <option value="Diploma">Diploma</option>
                            <option value="Declaração de estágio">Declaração de Estágio</option>
                            <option value="Código de Conduta">Código de Conduta</option>
                            <option value="Nota de Agradecimento">Nota de Agradecimento</option>
                            <option value="Declaração com notas">Declaração com Notas</option>
                            <option value="Outro">Outro</option>
                        </select>
                    </div>

                    <!-- Seleção do Arquivo -->
                    <div class="group border-2 border-dashed border-slate-200 rounded-2xl p-8 text-center hover:border-indigo-400 hover:bg-indigo-50/30 transition-all cursor-pointer relative">
                        <label class="cursor-pointer block w-full h-full">
                            <input type="file" name="arquivo" required class="hidden" id="fileInput" onchange="updateFileName()">
                            <div id="uploadPlaceholder">
                                <div class="bg-indigo-100 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3 group-hover:scale-110 transition-transform">
                                    <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                </div>
                                <p class="text-sm font-medium text-slate-700">Clique para selecionar do computador</p>
                                <p class="text-xs text-slate-400 mt-1 uppercase font-bold tracking-tighter">PDF • JPG • PNG</p>
                            </div>
                            <div id="fileSelected" class="hidden">
                                <div class="bg-emerald-100 w-12 h-12 rounded-full flex items-center justify-center mx-auto mb-3">
                                    <svg class="h-6 w-6 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                </div>
                                <p id="fileName" class="text-indigo-600 font-bold text-sm"></p>
                                <p class="text-xs text-slate-400 mt-1">Ficheiro pronto para upload</p>
                            </div>
                        </label>
                    </div>
                </div>
                

                <button type="submit" id="btnEnviar" class="w-full bg-slate-800 hover:bg-indigo-700 text-white font-bold py-4 rounded-xl shadow-lg transition duration-300 transform hover:-translate-y-1">
                    Guardar no Sistema GEREFASN
                </button>
            </form>
        </div>
    </div>

    <script>
        function updateFileName() {
            const input = document.getElementById('fileInput');
            const nameDisplay = document.getElementById('fileName');
            const placeholder = document.getElementById('uploadPlaceholder');
            const fileSelectedDiv = document.getElementById('fileSelected');
            
            if (input.files.length > 0) {
                placeholder.classList.add('hidden');
                fileSelectedDiv.classList.remove('hidden');
                nameDisplay.innerText = input.files[0].name;
            }
        }
        
        
document.getElementById('uploadForm').addEventListener('submit', function(e) {
    e.preventDefault(); // Impede a página de recarregar ou mudar

    const btn = document.getElementById('btnEnviar');
    const formData = new FormData(this);

    // Feedback visual de carregamento
    btn.disabled = true;
    btn.innerHTML = "A processar...";

    fetch('uploaddocumentos.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'success') {
            Swal.fire({
                title: 'Sucesso!',
                text: data.message,
                icon: 'success',
                timer: 2000, // 2000ms = 2 segundos
                timerProgressBar: true, // Adiciona uma barra visual de progresso (opcional, mas profissional)
                showConfirmButton: true, // Mostra o botão se o usuário quiser fechar antes
                confirmButtonColor: '#4f46e5'
            }).then((result) => {
                /* 
                   Este bloco executa se o tempo acabar (timer) 
                   OU se o usuário clicar no botão de confirmação.
                */
                location.reload(); 
            });
        } else {
         
            Swal.fire('Erro!', data.message, 'error');
            btn.disabled = false;
            btn.innerHTML = "Guardar no Sistema";
        }
    })
    .catch(error => {
        Swal.fire('Erro!', 'Falha na comunicação com o servidor', 'error');
        btn.disabled = false;
        btn.innerHTML = "Guardar no Sistema";
    });
});
        
    </script>
</body>
</html>
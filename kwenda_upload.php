<?php
session_start();
include 'conexao.php';

// Verificação de segurança
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="pt" class="h-full">
<head>
    <meta charset="UTF-8">
    <title>GEREFASN - Importar Dados KWENDA</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-slate-50 flex flex-col min-h-full">
    
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="flex-grow w-full max-w-6xl mx-auto px-4 py-10">
        
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-slate-800">📥 Importação de Dados - KWENDA Namibe</h1>
            <p class="text-slate-500 text-sm">Carregue os relatórios em formato Excel (.xlsx, .xls) ou CSV para actualizar as métricas territoriais.</p>
            
            <nav style="background-color: #ffffff; padding: 15px 30px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); margin-bottom: 30px; display: flex; gap: 20px; font-family: sans-serif;">
                <a href="#" style="color: #1e293b; text-decoration: none; font-weight: bold; border-bottom: 2px solid #4f46e5; padding-bottom: 5px;">📥 Importar Dados</a>
                <a href="kwenda_dasboard.php" style="color: #64748b; text-decoration: none; font-weight: bold; padding-bottom: 5px;" onmouseover="this.style.color='#4f46e5'" onmouseout="this.style.color='#64748b'">📊 Dashboard de Métricas</a>
            </nav>
            
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            
            <div class="bg-white p-8 rounded-3xl shadow-xl border border-slate-100 flex flex-col justify-between">
                <div>
                    <span class="bg-indigo-100 text-indigo-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">Ficheiro Único</span>
                    <h3 class="text-xl font-bold text-slate-800 mt-3">📋 Cadastramento Global</h3>
                    <p class="text-slate-400 text-xs mt-2 mb-6 leading-relaxed">Este ficheiro contém a base inicial de todos os beneficiários inscritos no Namibe. Só pode ser importado uma única vez por ciclo.</p>
                </div>
                
                <form id="formCadastro" enctype="multipart/form-data" class="space-y-5">
                    <input type="hidden" name="acao" value="importar_cadastro">
                    
                    <label class="block">
                        <span class="sr-only">Escolher Ficheiro</span>
                        <input type="file" name="ficheiro_cadastro" id="fileCadastro" accept=".csv, .xlsx, .xls" required 
                            class="block w-full text-sm text-slate-500
                            file:mr-4 file:py-2.5 file:px-4
                            file:rounded-xl file:border-0
                            file:text-xs file:font-bold
                            file:bg-indigo-50 file:text-indigo-700
                            hover:file:bg-indigo-100
                            border border-slate-100 rounded-2xl p-2 bg-slate-50/50 cursor-pointer" />
                    </label>

                    <button type="submit" class="w-full bg-slate-800 hover:bg-indigo-700 text-white font-bold py-3.5 rounded-xl transition duration-300 shadow-md">
                        Processar Cadastro
                    </button>
                </form>
            </div>

            <div class="bg-white p-8 rounded-3xl shadow-xl border border-slate-100 flex flex-col justify-between">
                <div>
                    <span class="bg-amber-100 text-amber-700 text-xs font-bold px-3 py-1 rounded-full uppercase tracking-wider">Multi-Municípios</span>
                    <h3 class="text-xl font-bold text-slate-800 mt-3">✅ Validação & Pagamentos</h3>
                    <p class="text-slate-400 text-xs mt-2 mb-6 leading-relaxed">Selecione e envie em simultâneo os relatórios de execução dos municípios (Máximo 6 ficheiros concomitantes).</p>
                </div>

                <form id="formMunicipios" enctype="multipart/form-data" class="space-y-5">
                    <input type="hidden" name="acao" value="importar_validacao_pagamento">
                    
                    <div class="space-y-3">
                        <div class="flex flex-col sm:flex-row items-center gap-3 bg-slate-50/50 p-3 rounded-2xl border border-slate-100">
                            <select name="municipios[]" id="selMunicipio" required class="w-full sm:w-1/3 text-xs p-2.5 border border-slate-200 rounded-xl bg-white font-medium text-slate-700 outline-none focus:ring-2 focus:ring-amber-500">
                                <option value="Virei">Virei</option>
                                <option value="Bibala">Bibala</option>
                                <option value="Camucuio">Camucuio</option>
                                <option value="Cacimbas">Cacimbas</option>
                                <option value="Tômbwa">Tômbwa</option>
                                <option value="Iona">Iona</option>
                            </select>
                            
                            <input type="file" name="ficheiros_municipais[]" id="fileMunicipio" accept=".csv, .xlsx, .xls" required 
                                class="w-full sm:w-2/3 text-xs text-slate-500 
                                file:mr-2 file:py-1.5 file:px-3 
                                file:rounded-lg file:border-0 
                                file:text-xs file:font-bold
                                file:bg-amber-50 file:text-amber-700
                                hover:file:bg-amber-100 cursor-pointer" />
                        </div>
                    </div>

                    <button type="submit" class="w-full bg-slate-800 hover:bg-amber-600 text-white font-bold py-3.5 rounded-xl transition duration-300 shadow-md">
                        Processar Validações/Pagos
                    </button>
                </form>
            </div>

        </div>
    </main>

    <script>
        // Função para travar o ecrã com um loading animado profissional
        function mostrarCarregando(mensagem) {
            Swal.fire({
                title: 'A processar documento...',
                html: mensagem,
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });
        }

        // Validador de Extensão real em tempo de clique
        function verificarExtensaoValida(idInput) {
            const fileInput = document.getElementById(idInput);
            if (!fileInput || !fileInput.value) return false;
            
            const caminho = fileInput.value;
            const extensaoIdonea = /(\.csv|\.xlsx|\.xls)$/i;
            
            if (!extensaoIdonea.exec(caminho)) {
                Swal.fire('Formato Recusado', 'Por favor, selecione um ficheiro válido nos formatos **.xlsx, .xls ou .csv**.', 'warning');
                fileInput.value = '';
                return false;
            }
            return true;
        }

        // Ouvintes de alteração para validar o formato assim que o utilizador escolhe o arquivo
        document.getElementById('fileCadastro').addEventListener('change', () => verificarExtensaoValida('fileCadastro'));
        document.getElementById('fileMunicipio').addEventListener('change', () => verificarExtensaoValida('fileMunicipio'));

        // ==========================================
        // PROCESSAR FORMULÁRIO DE CADASTRO
        // ==========================================
        // ==========================================
// PROCESSAR FORMULÁRIO DE CADASTRO (DEBUG)
// ==========================================
document.getElementById('formCadastro').addEventListener('submit', function(e) {
    e.preventDefault();
    
    if(!verificarExtensaoValida('fileCadastro')) return;
    
    // Alerta preventivo sobre o tamanho do arquivo para servidores gratuitos
    const file = document.getElementById('fileCadastro').files[0];
    if (file && file.size > 2 * 1024 * 1024) { // Maior que 2MB
        Swal.fire({
            title: 'Arquivo Grande Detetado',
            text: 'O seu arquivo tem ' + (file.size / (1024 * 1024)).toFixed(2) + 'MB. Servidores gratuitos podem falhar no upload de ficheiros maiores que 2MB. Se o erro persistir, guarde o arquivo como CSV ou divida-o.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Tentar assim mesmo',
            cancelButtonText: 'Cancelar'
        }).then((result) => {
            if (result.isConfirmed) {
                executarUploadCadastro(this);
            }
        });
    } else {
        executarUploadCadastro(this);
    }
});
        

function executarUploadCadastro(formElement) {
    mostrarCarregando('Fazendo upload e lendo base global do Namibe. Aguarde...');
    let formData = new FormData(formElement);
    
    fetch('importar_kwenda.php', { method: 'POST', body: formData })
    .then(async res => {
        const textoResposta = await res.text();
        try {
            return JSON.parse(textoResposta);
        } catch(e) {
            // Se o servidor retornar um erro HTTP genérico ou crashar por limite de tamanho
            console.error("Resposta bruta do servidor:", textoResposta);
            throw new Error("O servidor rejeitou o arquivo. Isto acontece se o arquivo passar o limite de 2MB do servidor.");
        }
    })
    .then(data => {
        Swal.close();
        if(data.status === 'success') {
            Swal.fire('Sucesso Total!', data.message, 'success');
            formElement.reset();
        } else {
            Swal.fire('Restrição do Sistema', data.message, 'error');
        }
    })
    .catch(err => {
        Swal.close();
        Swal.fire('Falha no Servidor', err.message || 'O servidor demorou muito a responder ou barrou o upload.', 'error');
    });
}

        // ==========================================
        // PROCESSAR FORMULÁRIO DOS MUNICÍPIOS
        // ==========================================
        document.getElementById('formMunicipios').addEventListener('submit', function(e) {
            e.preventDefault();
            
            if(!verificarExtensaoValida('fileMunicipio')) return;
            
            const mun = document.getElementById('selMunicipio').value;
            mostrarCarregando(`Cruzando dados financeiros e atualizando o estado de pagamento para o município de <strong>${mun}</strong>...`);

            let formData = new FormData(this);
            
            fetch('importar_kwenda.php', { method: 'POST', body: formData })
            .then(res => {
                if (!res.ok) throw new Error("Erro de resposta do servidor");
                return res.json();
            })
            .then(data => {
                Swal.close();
                if(data.status === 'success') {
                    Swal.fire('Atualizado com Sucesso!', data.message, 'success');
                    document.getElementById('formMunicipios').reset();
                } else {
                    Swal.fire('Erro na Validação', data.message, 'error');
                }
            })
            .catch(err => {
                Swal.close();
                Swal.fire('Erro de Resposta', 'Não foi possível processar o arquivo municipal. Verifique se o formato bate com as colunas esperadas.', 'error');
            });
        });
    </script>
</body>
</html>
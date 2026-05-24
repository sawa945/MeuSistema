<?php
session_start();

// Inclusão da conexão apenas para manter a consistência de sessão se necessário
include 'conexao.php';

// Verificação de segurança
if (!isset($_SESSION["admin_id"])) {
    header("Location: index.php");
    exit();
}

// O Dashboard agora será carregado via AJAX de forma limpa, evitando código duplicado no topo.
?>
<!DOCTYPE html>
<html lang="pt" class="h-full">
<head>
    <meta charset="UTF-8">
    <title>GEREFASN - Dashboard KWENDA Namibe</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/apexcharts"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-slate-50 flex flex-col min-h-full">

    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="flex-grow w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        
        <div class="flex flex-col lg:flex-row justify-between items-start lg:items-center mb-8 gap-4">
            <div>
                <h1 class="text-3xl font-bold text-slate-800">📊 Painel Estatístico KWENDA</h1>
                <p class="text-slate-500 text-sm">Monitorização de Efetividade e Controlo de Pagamentos • Província do Namibe</p>
            </div>
            
            <div class="flex flex-wrap gap-3 bg-white p-3 rounded-2xl shadow-sm border border-slate-100 w-full lg:w-auto">
                <select id="filtroMunicipio" onchange="atualizarDashboard()" class="p-2 border border-slate-200 rounded-xl text-sm outline-none bg-slate-50 focus:ring-2 focus:ring-indigo-500">
                    <option value="">Todos os Municípios</option>
                    <option value="Virei">Virei</option>
                    <option value="Bibala">Bibala</option>
                    <option value="Camucuio">Camucuio</option>
                    <option value="Cacimbas">Cacimbas</option>
                    <option value="Tômbwa">Tômbwa</option>
                    <option value="Iona">Iona</option>
                </select>
                <select id="filtroComuna" onchange="atualizarDashboard()" class="p-2 border border-slate-200 rounded-xl text-sm outline-none bg-slate-50 focus:ring-2 focus:ring-indigo-500">
                    <option value="">Todas as Comunas</option>
                </select>
                <select id="filtroBairro" onchange="atualizarDashboard()" class="p-2 border border-slate-200 rounded-xl text-sm outline-none bg-slate-50 focus:ring-2 focus:ring-indigo-500">
                    <option value="">Todos os Bairros</option>
                </select>
            </div>
        </div>

        <div class="bg-indigo-50 border border-indigo-100 rounded-2xl p-4 mb-6 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <span class="bg-indigo-600 text-white text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider">Regra FAS</span>
                <p class="text-indigo-900 text-sm mt-1 font-medium">Os dados de Validação e Pagamentos são contabilizados estritamente sobre os **Titulares do Agregado Familiar**.</p>
            </div>
            <div class="flex bg-white p-1 rounded-xl border border-slate-200 text-xs font-semibold">
                <button id="btnVerAgregados" onclick="mudarModoVisualizacao('agregados')" class="px-3 py-1.5 rounded-lg bg-indigo-600 text-white transition shadow-sm">Ver Agregados</button>
                <button id="btnVerPessoas" onclick="mudarModoVisualizacao('pessoas')" class="px-3 py-1.5 rounded-lg text-slate-500 hover:text-indigo-600 transition">Ver Total de Pessoas</button>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 flex justify-between items-center transition-all hover:shadow-md">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider" id="labelFaseCadastro">Agregados Cadastrados</p>
                    <h3 class="text-4xl font-bold text-slate-800 mt-1" id="kpiCadastrados">0</h3>
                    <p class="text-slate-400 text-xs mt-1" id="subKpiPessoas">Carregando...</p>
                </div>
                <div class="bg-blue-50 p-4 rounded-2xl text-blue-600 font-bold text-xl">📋</div>
            </div>
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 flex justify-between items-center transition-all hover:shadow-md">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Agregados Validados</p>
                    <h3 class="text-4xl font-bold text-amber-600 mt-1" id="kpiValidados">0</h3>
                    <p class="text-slate-400 text-xs mt-1">Aprovados no Ficheiro Municipal</p>
                </div>
                <div class="bg-amber-50 p-4 rounded-2xl text-amber-600 font-bold text-xl">✅</div>
            </div>
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 flex justify-between items-center transition-all hover:shadow-md">
                <div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-wider">Agregados Pagos</p>
                    <h3 class="text-4xl font-bold text-emerald-600 mt-1" id="kpiPagos">0</h3>
                    <p class="text-slate-400 text-xs mt-1" id="lblPercentagemExecucao">Efetividade Financeira: 0%</p>
                </div>
                <div class="bg-emerald-50 p-4 rounded-2xl text-emerald-600 font-bold text-xl">💰</div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-8">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100 lg:col-span-2">
                <h4 class="text-base font-bold text-slate-800 mb-4" id="tituloFunil">Funil de Evolução do Programa KWENDA</h4>
                <div id="graficoFunil"></div>
            </div>
            
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-slate-100">
                <h4 class="text-base font-bold text-slate-800 mb-4">Distribuição por Género (Titulares)</h4>
                <div id="graficoGenero"></div>
            </div>
        </div>

        <div class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden">
            <div class="p-6 border-b border-slate-100">
                <h4 class="text-base font-bold text-slate-800">Desempenho Territorial Segmentado</h4>
                <p class="text-slate-400 text-xs mt-0.5">Visão detalhada por Município, Comuna e Bairro</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left table-auto">
                    <thead class="bg-slate-50 text-slate-400 text-xs font-semibold uppercase tracking-wider border-b border-slate-100">
                        <tr>
                            <th class="px-6 py-4">Localidade</th>
                            <th class="px-6 py-4 text-center">Agregados Cadastrados</th>
                            <th class="px-6 py-4 text-center">Validados</th>
                            <th class="px-6 py-4 text-center">Pagos</th>
                            <th class="px-6 py-4 text-center">Total Pessoas (Membros)</th>
                            <th class="px-6 py-4 text-right">Taxa de Execução</th>
                        </tr>
                    </thead>
                    <tbody class="text-slate-600 text-sm divide-y divide-slate-50" id="corpoTabela"></tbody>
                </table>
            </div>
        </div>

    </main>

    <script>
        let modoVisualizacao = 'agregados'; 
        let chartFunil, chartGenero;
        let dadosGlobaisCache = null;

        document.addEventListener("DOMContentLoaded", function() {
            initCharts();
            atualizarDashboard();
        });

        function initCharts() {
            chartFunil = new ApexCharts(document.querySelector("#graficoFunil"), {
                chart: { type: 'bar', height: 320, toolbar: { show: false } },
                plotOptions: { bar: { horizontal: true, borderRadius: 6, barHeight: '55%', distributed: true } },
                colors: ['#3b82f6', '#f59e0b', '#10b981'],
                series: [{ name: 'Volume', data: [0, 0, 0] }],
                xaxis: { categories: ['Cadastrados', 'Validados', 'Pagos'] },
                legend: { show: false },
                dataLabels: { enabled: true, formatter: function(val) { return val.toLocaleString(); } }
            });
            chartFunil.render();

            chartGenero = new ApexCharts(document.querySelector("#graficoGenero"), {
                chart: { type: 'donut', height: 320 },
                colors: ['#ec4899', '#2563eb'], 
                labels: ['Mulheres (F)', 'Homens (M)'],
                series: [0, 0],
                legend: { position: 'bottom' },
                plotOptions: { pie: { donut: { labels: { show: true, total: { show: true, label: 'Titulares' } } } } }
            });
            chartGenero.render();
        }

        function atualizarDashboard() {
            const mun = document.getElementById('filtroMunicipio').value;
            const com = document.getElementById('filtroComuna').value;
            const bai = document.getElementById('filtroBairro').value;

            alimentarFiltrosCascata(mun);

            fetch(`api_dashboard_kwenda.php?municipio=${encodeURIComponent(mun)}&comuna=${encodeURIComponent(com)}&bairro=${encodeURIComponent(bai)}`)
            .then(response => response.json())
            .then(data => {
                dadosGlobaisCache = data; 
                renderizarDadosProjetados();
            })
            .catch(err => console.error("Erro na comunicação com a API estatística:", err));
        }

       function renderizarDadosProjetados() {
            if (!dadosGlobaisCache) return;
            const data = dadosGlobaisCache;

            // Elementos que vamos manipular
            const elKpi = document.getElementById('kpiCadastrados');
            const elLabel = document.getElementById('labelFaseCadastro');
            const elSub = document.getElementById('subKpiPessoas');

            if (modoVisualizacao === 'agregados') {
                // --- CENÁRIO 1: VER AGREGADOS ---
                elKpi.innerText = data.kpis.cadastrados.toLocaleString(); // 12.073 no grande
                elLabel.innerText = "Agregados Cadastrados";
                elSub.innerText = `Total Geral: ${data.kpis.total_pessoas.toLocaleString()} pessoas cadastradas`; // Total no pequeno

                // Atualiza gráfico com base nos agregados
                chartFunil.updateSeries([{ data: [data.kpis.cadastrados, data.kpis.validados, data.kpis.pagos] }]);
            } else {
                // --- CENÁRIO 2: VER TOTAL DE PESSOAS ---
                elKpi.innerText = data.kpis.total_pessoas.toLocaleString(); // Total no grande
                elLabel.innerText = "Total de Pessoas";
                elSub.innerText = `Agregados Familiares: ${data.kpis.cadastrados.toLocaleString()}`; // 12.073 no pequeno

                // Atualiza gráfico (Atenção: o funil de Pessoas usará o total como base)
                chartFunil.updateSeries([{ data: [data.kpis.total_pessoas, data.kpis.validados, data.kpis.pagos] }]);
            }

            // --- MANUTENÇÃO DOS OUTROS DADOS ---
            document.getElementById('kpiValidados').innerText = data.kpis.validados.toLocaleString();
            document.getElementById('kpiPagos').innerText = data.kpis.pagos.toLocaleString();

            // Percentagem sempre calculada sobre agregados conforme regra FAS
            let percExec = data.kpis.cadastrados > 0 ? ((data.kpis.pagos / data.kpis.cadastrados) * 100).toFixed(1) : 0;
            document.getElementById('lblPercentagemExecucao').innerText = `Efetividade Financeira: ${percExec}%`;

    // 5. Gráficos e Tabela
    chartGenero.updateSeries([data.genero.F.total, data.genero.M.total]);

    const tabelaBody = document.getElementById('corpoTabela');
    tabelaBody.innerHTML = ''; 

    if(data.tabela.length === 0) {
        tabelaBody.innerHTML = `<tr><td colspan="6" class="px-6 py-8 text-center text-slate-400">Nenhum registo integrado para este filtro territorial.</td></tr>`;
        return;
    }

    data.tabela.forEach(row => {
        let taxaLocal = row.cadastrados > 0 ? ((row.pagos / row.cadastrados) * 100).toFixed(1) : 0;
        
        let tr = document.createElement('tr');
        tr.className = "hover:bg-slate-50/50 transition";
        tr.innerHTML = `
            <td class="px-6 py-4">
                <div class="font-bold text-slate-800">${row.municipio}</div>
                <div class="text-slate-400 text-xs">${row.comuna} • ${row.bairro}</div>
            </td>
            <td class="px-6 py-4 text-center font-medium">${row.cadastrados.toLocaleString()}</td>
            <td class="px-6 py-4 text-center text-amber-600 font-medium">${row.validados.toLocaleString()}</td>
            <td class="px-6 py-4 text-center text-emerald-600 font-medium">${row.pagos.toLocaleString()}</td>
            <td class="px-6 py-4 text-center text-slate-400">${row.total_pessoas.toLocaleString()}</td>
            <td class="px-6 py-4 text-right font-bold text-indigo-600">${taxaLocal}%</td>
        `;
        tabelaBody.appendChild(tr);
    });
}

        function mudarModoVisualizacao(modo) {
            modoVisualizacao = modo;
            const btnA = document.getElementById('btnVerAgregados');
            const btnP = document.getElementById('btnVerPessoas');

            if (modo === 'agregados') {
                btnA.className = "px-3 py-1.5 rounded-lg bg-indigo-600 text-white transition shadow-sm";
                btnP.className = "px-3 py-1.5 rounded-lg text-slate-500 hover:text-indigo-600 transition";
            } else {
                btnP.className = "px-3 py-1.5 rounded-lg bg-indigo-600 text-white transition shadow-sm";
                btnA.className = "px-3 py-1.5 rounded-lg text-slate-500 hover:text-indigo-600 transition";
            }
            renderizarDadosProjetados();
        }

        function alimentarFiltrosCascata(municipio) {
            const comunaSel = document.getElementById('filtroComuna');
            const bairroSel = document.getElementById('filtroBairro');

            if (!municipio) {
                comunaSel.innerHTML = '<option value="">Todas as Comunas</option>';
                bairroSel.innerHTML = '<option value="">Todos os Bairros</option>';
                return;
            }

            if (comunaSel.dataset.munAtual === municipio) {
                atualizarBairrosDinamicos(municipio);
                return;
            }
            comunaSel.dataset.munAtual = municipio;

            fetch(`buscar_localidades.php?tipo=comunas&municipio=${encodeURIComponent(municipio)}`)
            .then(response => response.json())
            .then(comunas => {
                let opts = '<option value="">Todas as Comunas</option>';
                comunas.forEach(c => {
                    if(c) opts += `<option value="${c}">${c}</option>`;
                });
                comunaSel.innerHTML = opts;
                bairroSel.innerHTML = '<option value="">Todos os Bairros</option>';
                atualizarBairrosDinamicos(municipio);
            })
            .catch(err => console.error("Erro ao carregar comunas:", err));
        }

        function atualizarBairrosDinamicos(municipio) {
            const comuna = document.getElementById('filtroComuna').value;
            const bairroSel = document.getElementById('filtroBairro');

            fetch(`buscar_localidades.php?tipo=bairros&municipio=${encodeURIComponent(municipio)}&comuna=${encodeURIComponent(comuna)}`)
            .then(response => response.json())
            .then(bairros => {
                let opts = '<option value="">Todos os Bairros</option>';
                bairros.forEach(b => {
                    if(b) opts += `<option value="${b}">${b}</option>`;
                });
                bairroSel.innerHTML = opts;
            })
            .catch(err => console.error("Erro ao carregar bairros:", err));
        }
    </script>
</body>
</html>
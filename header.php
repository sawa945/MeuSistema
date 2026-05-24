<?php
function mostrarHeader($tipo_usuario = 'funcionario') {
    if ($tipo_usuario === 'funcionario' && isset($_SESSION["funcionario_id"])) {
        $nome = $_SESSION["funcionario_nome"];
        $nomes = explode(' ', $nome);
        $nome = (count($nomes) > 1) ? $nomes[0] . ' ' . end($nomes) : $nome;
    } elseif ($tipo_usuario === 'admin' && isset($_SESSION["admin_id"])) {
        $nome = $_SESSION["admin_nome"];
        $nomes = explode(' ', $nome);
        $nome = (count($nomes) > 1) ? $nomes[0] . ' ' . end($nomes) : $nome;
    } else {
        header("Location: index.php");
        exit();
    }
    
?>

	<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
	<style>
        /* Classe para aumentar visualmente o logo sem alterar o layout */
        .scale-logo {
          transform: scale(1.4); /* Aumenta o tamanho visual em 50%. Ajuste este valor se necessário (ex: 1.3 ou 1.8) */
          transform-origin: center; /* Garante que o aumento aconteça a partir do centro do logo */
        }
    </style>

    <header class="bg-blue-500 text-white py-4 shadow-md">
        <div class="container mx-auto px-4 flex flex-col md:flex-row justify-between items-center">
            
            <div class="flex items-center justify-between w-full md:w-auto mb-4 md:mb-0">
                <a href="<?php echo $tipo_usuario === 'funcionario' ? 'dashboard_funcionario.php' : 'admin.php'; ?>" class="flex items-center space-x-3 hover:opacity-90 transition">
                    <img 
                      src="imagens/gerefasn.png" 
                      alt="Logo FAS" 
                      class="h-20 md:h-20 w-auto rounded shadow-sm scale-logo"
                         weidth:12
                    >
                    
                </a>
                
                <button id="mobile-menu-button" class="md:hidden p-2 focus:outline-none">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16m-7 6h7"></path>
                    </svg>
                </button>
            </div>

            <div id="nav-menu" class="hidden md:flex flex-col md:flex-row items-center w-full md:w-auto space-y-4 md:space-y-0 md:space-x-6">
                <span class="text-xs md:text-sm font-light italic">
                    Bem-vindo, <strong><?php echo htmlspecialchars($nome); ?></strong>
                </span>
                
                <nav class="w-full md:w-auto">
                    <ul class="flex flex-col md:flex-row space-y-2 md:space-y-0 md:space-x-2 w-full text-center">
                        <?php if ($tipo_usuario === 'funcionario'): ?>
                            <li><a href="dashboard_funcionario.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm">Página Inicial</a></li>
                            <li><a href="livro_ponto.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm">Livro de Pontos</a></li>
                            <li><a href="perfil.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm">Perfil</a></li>
                        	<li class="relative">
    <button onclick="toggleSubmenu('submenu-relatorios')" 
            class="flex items-center justify-between w-full px-3 py-2 text-sm font-medium rounded-md hover:bg-blue-600 transition-colors">
        <div class="flex items-center">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
            Actividades
        </div>
        <svg id="seta-relatorios" class="w-4 h-4 transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="19 9l-7 7-7-7"></path>
        </svg>
    </button>

    <ul id="submenu-relatorios" class="hidden mt-1 ml-6 space-y-1 bg-blue-800 rounded-md p-2">
        <?php 
            $pagina_atual = basename($_SERVER['PHP_SELF']);
            $na_dashboard = ($pagina_atual == 'dashboard_funcionario.php'); 
        ?>
        <li>
            <a href="<?= $na_dashboard ? '#' : 'dashboard_funcionario.php?secao=ver_relatorios' ?>" 
               onclick="<?= $na_dashboard ? "openTab(event, 'relatorios_geral'); mudarSubAba(event, 'ver_relatorios');" : "" ?>" 
               class="block px-3 py-2 text-xs hover:bg-blue-500 rounded-md">
               📂 Ver Existentes
            </a>
        </li>
        <li>
            <a href="<?= $na_dashboard ? '#' : 'dashboard_funcionario.php?secao=elaborar_relatorio' ?>" 
               onclick="<?= $na_dashboard ? "openTab(event, 'relatorios_geral'); mudarSubAba(event, 'elaborar_relatorio');" : "" ?>" 
               class="block px-3 py-2 text-xs hover:bg-blue-500 rounded-md">
               📝 Elaborar Novo
            </a>
        </li>
    </ul> 
   </li>
                      	   <li>
                                <a href="o_meu_relatorio.php" 
   									class="flex items-center hover:bg-blue-600 px-3 py-2 rounded-md text-sm font-medium transition-colors">
                                    <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                    Relatório
                                </a>
                            </li>
                        
                        <?php else: ?>
                            <li><a href="admin.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm">Página Inicial</a></li>
                            <li><a href="cadastrar_funcionario.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm font-medium">Cadastrar</a></li>
                            <li><a href="imprimir_lista_de_funcionarios.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm font-medium">Lista</a></li>
                            <li><a href="aniversarios.php" class="block hover:bg-blue-600 px-3 py-2 rounded-md text-sm font-medium">Aniversários</a></li>
                        <?php endif; ?>
                        
                       <li>
                        <a href="javascript:void(0);" 
                           onclick="confirmarSair();" 
                           class="block bg-red-600 hover:bg-red-700 px-4 py-2 rounded-md text-sm font-bold transition">
                           Sair
                        </a>
                    </li>
                    </ul>
                </nav>
            </div>
        </div>
    </header>

    <script>
      // Gerenciamento do Menu Mobile
    document.getElementById('mobile-menu-button').addEventListener('click', function() {
        const menu = document.getElementById('nav-menu');
        menu.classList.toggle('hidden');
        menu.classList.toggle('flex');
    });

    // Função para abrir/fechar o submenu de Actividades
    function toggleSubmenu(id) {
        const submenu = document.getElementById(id);
        const seta = document.getElementById('seta-relatorios');
        
        if (submenu) {
            const isHidden = submenu.classList.contains('hidden');
            
            // Fecha se estiver aberto, abre se estiver fechado
            if (isHidden) {
                submenu.classList.remove('hidden');
                if (seta) seta.style.transform = 'rotate(180deg)';
            } else {
                submenu.classList.add('hidden');
                if (seta) seta.style.transform = 'rotate(0deg)';
            }
        }
    }
        
        function confirmarSair() {
    Swal.fire({
        title: 'Terminar Sessão?',
        text: "Terá de iniciar sessão novamente para aceder ao sistema.",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#dc2626', // Vermelho (bg-red-600)
        cancelButtonColor: '#6b7280', // Cinza (gray-500)
        confirmButtonText: 'Sim, Sair',
        cancelButtonText: 'Cancelar',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            // Se o utilizador confirmar, redireciona para o logout
            window.location.href = 'logout.php';
        }
    })
}
    </script>
<?php
}

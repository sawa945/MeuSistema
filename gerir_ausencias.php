<?php
session_start();

if (!isset($_SESSION["admin_id"])) {
    header("Location: login.php");
    exit();
}

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

if ($conn->connect_error) { die("Falha na conexão: " . $conn->connect_error); }

$mensagem = null;
$tipo_mensagem = "info";

// PROCESSAMENTO DE POSTS
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Processar Decisão do Gestor
    if (isset($_POST['acao']) && $_POST['acao'] == 'decidir') {
        $id = $_POST['id'];
        $status = $_POST['status'];
        $resposta_gestor = $_POST['resposta_gestor'];
        
        $sql = "UPDATE feriados_ausencias SET status = ?, resposta_gestor = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssi", $status, $resposta_gestor, $id);
        if ($stmt->execute()) {
            $mensagem = "Decisão registada com sucesso!";
            $tipo_mensagem = "success";
        }
    } 
    // 2. Adicionar/Editar
    elseif (isset($_POST['acao'])) {
        $data_inicio = $_POST['data_inicio'];
        $data_fim = $_POST['data_fim'];
        $tipo = $_POST['tipo'];
        $descricao = $_POST['descricao'];
        $funcionario_id = (!empty($_POST['funcionario_id'])) ? $_POST['funcionario_id'] : null;

        if ($_POST['acao'] == 'adicionar') {
            $sql = "INSERT INTO feriados_ausencias (data_inicio, data_fim, tipo, descricao, funcionario_id) VALUES (?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssi", $data_inicio, $data_fim, $tipo, $descricao, $funcionario_id);
        } elseif ($_POST['acao'] == 'editar') {
            $id = $_POST['id'];
            $sql = "UPDATE feriados_ausencias SET data_inicio = ?, data_fim = ?, tipo = ?, descricao = ?, funcionario_id = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ssssii", $data_inicio, $data_fim, $tipo, $descricao, $funcionario_id, $id);
        }

        if ($stmt->execute()) {
            $mensagem = "Operação realizada com sucesso!";
            $tipo_mensagem = "success";
        }
    } 
    // 3. Excluir
    elseif (isset($_POST['excluir'])) {
        $id = $_POST['id'];
        $sql = "DELETE FROM feriados_ausencias WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $id);
        if ($stmt->execute()) {
            $mensagem = "Registro eliminado!";
            $tipo_mensagem = "success";
        }
    }
}

// BUSCA DE DADOS
$sql_funcionarios = "SELECT id, nome FROM funcionarios ORDER BY nome";
$result_funcionarios = $conn->query($sql_funcionarios);

$data_inicio_f = $_GET['data_inicio'] ?? date('Y-m-01');
$data_fim_f = $_GET['data_fim'] ?? date('Y-m-t');
$tipo_f = $_GET['tipo'] ?? '';
$func_f = $_GET['funcionario_id'] ?? '';

$sql_ausencias = "SELECT fa.*, f.nome as nome_funcionario 
                  FROM feriados_ausencias fa 
                  LEFT JOIN funcionarios f ON fa.funcionario_id = f.id 
                  WHERE fa.data_inicio BETWEEN ? AND ?";
$params = [$data_inicio_f, $data_fim_f];
$types = "ss";

if ($tipo_f) { $sql_ausencias .= " AND fa.tipo = ?"; $params[] = $tipo_f; $types .= "s"; }
if ($func_f) { $sql_ausencias .= " AND fa.funcionario_id = ?"; $params[] = $func_f; $types .= "i"; }
$sql_ausencias .= " ORDER BY fa.data_inicio DESC";

$stmt = $conn->prepare($sql_ausencias);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result_ausencias = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Ausências - FAS Namibe</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&display=swap" rel="stylesheet">
    <style>body { font-family: 'Poppins', sans-serif; }</style>
</head>
<body class="bg-gray-100 pb-12">
    <?php require_once 'header.php'; mostrarHeader('admin'); ?>

    <main class="container mx-auto p-4">
        <div class="bg-white rounded-xl shadow-sm p-6 mb-6">
            <form method="GET" class="grid grid-cols-1 md:grid-cols-5 gap-4 items-end">
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase">Início</label>
                    <input type="date" name="data_inicio" value="<?= $data_inicio_f ?>" class="w-full rounded-lg border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase">Fim</label>
                    <input type="date" name="data_fim" value="<?= $data_fim_f ?>" class="w-full rounded-lg border-gray-300 shadow-sm">
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase">Tipo</label>
                    <select name="tipo" class="w-full rounded-lg border-gray-300 shadow-sm">
                        <option value="">Todos</option>
                        <option value="feriado" <?= $tipo_f == 'feriado' ? 'selected' : '' ?>>Feriado</option>
                        <option value="ferias" <?= $tipo_f == 'ferias' ? 'selected' : '' ?>>Férias</option>
                        <option value="doenca" <?= $tipo_f == 'doenca' ? 'selected' : '' ?>>Atestado Médico/Doença</option>
                        <option value="Casamento" <?= $tipo_f == 'Casamento' ? 'selected' : '' ?>>Licença de Casamento</option>
                        <option value="luto" <?= $tipo_f == 'luto' ? 'selected' : '' ?>>Luto (Falecimento)</option>
                        <option value="particular" <?= $tipo_f == 'particular' ? 'selected' : '' ?>>Assuntos Particulares</option>
                        <option value="outros" <?= $tipo_f == 'outros' ? 'selected' : '' ?>>Outros</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-bold text-gray-600 uppercase">Funcionário</label>
                    <select name="funcionario_id" class="w-full rounded-lg border-gray-300 shadow-sm">
                        <option value="">Todos</option>
                        <?php $result_funcionarios->data_seek(0); while($f = $result_funcionarios->fetch_assoc()): ?>
                            <option value="<?= $f['id'] ?>" <?= $func_f == $f['id'] ? 'selected' : '' ?>><?= htmlspecialchars($f['nome']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Filtrar</button>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm p-6 mb-6 border-l-4 border-blue-500">
            <h2 class="text-lg font-bold mb-4">Novo Registro</h2>
            <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <input type="hidden" name="acao" value="adicionar">
                <input type="date" name="data_inicio" required class="rounded-lg border-gray-300">
                <input type="date" name="data_fim" required class="rounded-lg border-gray-300">
                <select name="tipo" required class="rounded-lg border-gray-300">
                    			<option value="Feriado">Feriado</option>
                   				<option value="Férias">Férias</option>
                                <option value="Doença">Atestado Médico / Doença</option>
                                <option value="Casamento">Licença de Casamento</option>
                                <option value="Luto">Luto (Falecimento)</option>
                                <option value="Particular">Assuntos Particulares</option>
                                <option value="Outros">Outros</option>
                </select>
                <select name="funcionario_id" class="rounded-lg border-gray-300">
                    <option value="">Geral (Feriado)</option>
                    <?php $result_funcionarios->data_seek(0); while($f = $result_funcionarios->fetch_assoc()): ?>
                        <option value="<?= $f['id'] ?>"><?= htmlspecialchars($f['nome']) ?></option>
                    <?php endwhile; ?>
                </select>
                <div class="md:col-span-3">
                    <input type="text" name="descricao" placeholder="Descrição/Motivo..." required class="w-full rounded-lg border-gray-300">
                </div>
                <button type="submit" class="bg-blue-600 text-white px-4 py-2 rounded-lg hover:bg-blue-700 transition">Gravar</button>
            </form>
        </div>

        <div class="bg-white rounded-xl shadow-sm overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50 text-xs uppercase text-gray-500">
                    <tr>
                        <th class="px-6 py-3 text-left">Período</th>
                        <th class="px-6 py-3 text-left">Tipo</th>
                        <th class="px-6 py-3 text-left">Funcionário</th>
                        <th class="px-6 py-3 text-left">Estado</th>
                        <th class="px-6 py-3 text-center">Acções</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 text-sm">
                    <?php while($reg = $result_ausencias->fetch_assoc()): 
                        $status_class = [
                            'pendente' => 'bg-yellow-100 text-yellow-800',
                            'aprovado' => 'bg-green-100 text-green-800',
                            'reprovado' => 'bg-red-100 text-red-800',
                            'parcial' => 'bg-blue-100 text-blue-800'
                        ][$reg['status']] ?? 'bg-gray-100';
                    ?>
                    <tr class="hover:bg-gray-50 transition">
                        <td class="px-6 py-4">
                            <b><?= date('d/m/y', strtotime($reg['data_inicio'])) ?></b>
                            <?= $reg['data_inicio'] != $reg['data_fim'] ? ' - '.date('d/m/y', strtotime($reg['data_fim'])) : '' ?>
                        </td>
                        <td class="px-6 py-4 capitalize"><?= str_replace('_', ' ', $reg['tipo']) ?></td>
                        <td class="px-6 py-4"><?= htmlspecialchars($reg['nome_funcionario'] ?? 'GERAL') ?></td>
                        <td class="px-6 py-4">
                            <span class="px-2 py-1 rounded-full text-xs font-bold <?= $status_class ?>"><?= strtoupper($reg['status']) ?></span>
                        </td>
                        <td class="px-6 py-4 text-center space-x-3">
                            <button onclick='abrirModalDecisao(<?= json_encode($reg) ?>)' class="text-blue-600 hover:text-blue-900 font-bold">Analisar</button>
                            <button onclick='editarRegistro(<?= json_encode($reg) ?>)' class="text-gray-600 hover:text-gray-900 font-bold">Editar</button>
                            <form method="POST" class="inline" onsubmit="confirmarExclusao(event, this)" 
                                  data-confirm="<?= $reg['tipo'] ?>" data-descricao="<?= htmlspecialchars($reg['descricao']) ?>">
                                <input type="hidden" name="excluir" value="1">
                                <input type="hidden" name="id" value="<?= $reg['id'] ?>">
                                <button type="submit" class="text-red-500 hover:text-red-700 font-bold">Eliminar</button>
                            </form>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </main>

    <div id="modalDecisao" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-md p-6">
            <h3 class="text-xl font-bold mb-4 border-b pb-2">Aprovar o Pedido</h3>
            <form method="POST">
                <input type="hidden" name="acao" value="decidir">
                <input type="hidden" name="id" id="decidir_id">
                <div class="bg-blue-50 p-4 rounded-xl mb-4 text-sm">
                    <p><b>Func:</b> <span id="view_nome"></span></p>
                    <p><b>Motivo:</b> <span id="view_descricao"></span></p>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-bold mb-1">Decisão</label>
                    <select name="status" id="decidir_status" onchange="toggleMotivo(this.value)" class="w-full rounded-lg border-gray-300 shadow-sm">
                        <option value="pendente">Pendente</option>
                        <option value="aprovado">Aprovar Total</option>
                        <option value="parcial">Aprovar Parcial</option>
                        <option value="reprovado">Reprovar</option>
                    </select>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-bold mb-1">Justificativa</label>
                    <textarea name="resposta_gestor" id="decidir_resposta" rows="3" class="w-full rounded-lg border-gray-300 shadow-sm"></textarea>
                </div>
                <div class="flex justify-end space-x-3">
                    <button type="button" onclick="fecharModalDecisao()" class="px-4 py-2 text-gray-500">Cancelar</button>
                    <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-bold shadow-lg">Salvar</button>
                </div>
            </form>
        </div>
    </div>

    <div id="modalEdicao" class="fixed inset-0 bg-gray-900 bg-opacity-50 hidden z-50 flex items-center justify-center">
        <div class="bg-white rounded-2xl shadow-xl w-full max-w-lg p-6">
            <h3 class="text-xl font-bold mb-4 border-b pb-2 text-blue-600">Editar Registro</h3>
            <form method="POST">
                <input type="hidden" name="acao" value="editar">
                <input type="hidden" name="id" id="edit_id">

                <input type="hidden" name="funcionario_id" id="edit_funcionario_id">

                <div class="mb-4 bg-blue-50 p-3 rounded-lg border border-blue-100">
                    <label class="text-[10px] font-bold text-blue-400 uppercase">Funcionário</label>
                    <p id="edit_nome_exibicao" class="text-sm font-bold text-blue-800"></p>
                </div>

                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Início</label>
                        <input type="date" name="data_inicio" id="edit_data_inicio" required class="w-full rounded-lg border-gray-300">
                    </div>
                    <div>
                        <label class="text-xs font-bold text-gray-500 uppercase">Fim</label>
                        <input type="date" name="data_fim" id="edit_data_fim" required class="w-full rounded-lg border-gray-300">
                    </div>
                </div>

                <div class="mt-4">
                    <label class="text-xs font-bold text-gray-500 uppercase">Tipo</label>
                    <select name="tipo" id="edit_tipo" required class="w-full rounded-lg border-gray-300">
                        <option value="Feriado">Feriado</option>
                        <option value="Férias">Férias</option>
                        <option value="Doença">Atestado Médico / Doença</option>
                        <option value="Casamento">Licença de Casamento</option>
                        <option value="Luto">Luto (Falecimento)</option>
                        <option value="Particular">Assuntos Particulares</option>
                        <option value="Outros">Outros</option>
                    </select>
                </div>

                <div class="mt-4">
                    <label class="text-xs font-bold text-gray-500 uppercase">Descrição</label>
                    <textarea name="descricao" id="edit_descricao" rows="3" required class="w-full rounded-lg border-gray-300"></textarea>
                </div>

                <div class="flex justify-end space-x-3 mt-6">
                    <button type="button" onclick="fecharModal()" class="px-4 py-2 text-gray-500">Sair</button>
                    <button type="submit" class="bg-blue-600 text-white px-8 py-2 rounded-lg font-bold shadow-md">Atualizar Dados</button>
                </div>
            </form>
        </div>
    </div>
    
    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>
    
    <script>
        function abrirModalDecisao(reg) {
            document.getElementById('decidir_id').value = reg.id;
            document.getElementById('view_nome').innerText = reg.nome_funcionario || 'GERAL';
            document.getElementById('view_descricao').innerText = reg.descricao;
            document.getElementById('decidir_status').value = reg.status;
            document.getElementById('decidir_resposta').value = reg.resposta_gestor || '';
            document.getElementById('modalDecisao').classList.remove('hidden');
        }

        function fecharModalDecisao() { document.getElementById('modalDecisao').classList.add('hidden'); }

        function editarRegistro(reg) {
            console.log("Dados recebidos para edição:", reg); // Ajuda a debugar

            try {
                // Preenche os IDs e campos principais
                document.getElementById('edit_id').value = reg.id;
                document.getElementById('edit_data_inicio').value = reg.data_inicio;
                document.getElementById('edit_data_fim').value = reg.data_fim;
                document.getElementById('edit_tipo').value = reg.tipo;
                document.getElementById('edit_descricao').value = reg.descricao;

                // Preenche o ID escondido (evita que vá NULL para a BD)
                document.getElementById('edit_funcionario_id').value = reg.funcionario_id || "";

                // Mostra o nome no topo do modal para você confirmar de quem é
                document.getElementById('edit_nome_exibicao').innerText = reg.nome_funcionario || "GERAL (FERIADO)";

                // Abre o modal
                document.getElementById('modalEdicao').classList.remove('hidden');
            } catch (error) {
                console.error("Erro ao abrir modal de edição:", error);
                alert("Erro ao carregar os dados. Verifique a consola (F12).");
            }
        }

        function fecharModal() { document.getElementById('modalEdicao').classList.add('hidden'); }

        function toggleMotivo(status) {
            const area = document.getElementById('decidir_resposta');
            if (status === 'reprovado' || status === 'parcial') {
                area.classList.add('border-red-400', 'bg-red-50');
                area.required = true;
                area.placeholder = "Indique o motivo obrigatoriamente...";
            } else {
                area.classList.remove('border-red-400', 'bg-red-50');
                area.required = false;
            }
        }

        async function confirmarExclusao(e, form) {
            e.preventDefault();
            const res = await Swal.fire({
                title: 'Eliminar Registro?',
                text: "Esta ação não pode ser revertida!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                confirmButtonText: 'Sim, eliminar',
                cancelButtonText: 'Cancelar'
            });
            if (res.isConfirmed) form.submit();
        }

        // Mostrar Notificação do PHP
        <?php if ($mensagem): ?>
        Swal.fire({
            icon: '<?= $tipo_mensagem ?>',
            title: '<?= $mensagem ?>',
            timer: 2000,
            showConfirmButton: false
        });
        <?php endif; ?>
    </script>
</body>
</html>
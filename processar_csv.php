<?php
// 1. Configurações de erro
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

session_start();
include 'conexao.php';
require_once 'SimpleXLSX.php';

use Shuchkin\SimpleXLSX;

$conn = getConnection();
$conn->set_charset("utf8mb4");

if (isset($_POST['submit'])) {
    
    if (!isset($_FILES['arquivo']) || $_FILES['arquivo']['error'] !== UPLOAD_ERR_OK) {
        header("Location: importar_estagiarios.php?erro=upload");
        exit();
    }

    $caminho_tmp = $_FILES['arquivo']['tmp_name'];
    $nome_original = $_FILES['arquivo']['name'];
    $extensao = strtolower(pathinfo($nome_original, PATHINFO_EXTENSION));
    
    $senha_padrao = password_hash("Fas@2026", PASSWORD_DEFAULT);
    $linhas_processadas = [];

    // --- FASE 1: EXTRAÇÃO ---
    if ($extensao === 'xlsx') {
        $xlsx = SimpleXLSX::parse($caminho_tmp);
        if ($xlsx) {
            $linhas_processadas = $xlsx->rows();
            array_shift($linhas_processadas); // Remove cabeçalho
        } else {
            die("Erro ao ler Excel: " . SimpleXLSX::parseError());
        }
    } elseif ($extensao === 'csv') {
        if (($handle = fopen($caminho_tmp, "r")) !== FALSE) {
            fgetcsv($handle, 1000, ";"); // Pula cabeçalho
            while (($dados = fgetcsv($handle, 1000, ";")) !== FALSE) {
                $linhas_processadas[] = $dados;
            }
            fclose($handle);
        }
    } else {
        header("Location: importar_estagiarios.php?erro=formato");
        exit();
    }

    // --- FASE 2: INSERÇÃO NO BANCO ---
    $sql = "INSERT INTO funcionarios (
        nome, email, funcao, data_nascimento, municipio, 
        inicio_estagio, fim_estagio, estado_actual, instituicao_trabalho, 
        telefone, genero, senha, universidade, curso, status
    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ativo')";

    if ($stmt = $conn->prepare($sql)) {
        foreach ($linhas_processadas as $dados) {
            if (empty($dados[0])) continue;

            // Atribuição baseada nos índices do seu arquivo
            $nome = trim($dados[0]);
            $email = (!empty($dados[12])) ? trim($dados[12]) : null; 
            $curso = trim($dados[1] ?? 'N/A');
            $universidade = trim($dados[2] ?? 'N/A');
            $genero = trim($dados[3] ?? 'M');
            $nascimento = converterData(trim($dados[4] ?? ''));
            $inicio = converterData(trim($dados[5] ?? ''));
            $fim = converterData(trim($dados[6] ?? ''));
            $municipio = trim($dados[7] ?? 'Namibe');
            $tel = trim($dados[8] ?? '');
            $estado = trim($dados[9] ?? 'Activo');
            $trabalho = trim($dados[10] ?? 'FAS');
            $funcao = "Estagiário";

            $stmt->bind_param("ssssssssssssss", 
                $nome, $email, $funcao, $nascimento, $municipio,
                $inicio, $fim, $estado, $trabalho, $tel, $genero, 
                $senha_padrao, $universidade, $curso
            );
            
            $stmt->execute();
        }
        $stmt->close();
        header("Location: importar_estagiarios.php?sucesso=1");
        exit();
    } else {
        header("Location: importar_estagiarios.php?erro=sql");
        exit();
    }
}

// Função Auxiliar de Data
function converterData($d) {
    if (empty($d) || in_array(trim($d), ['Activo', 'Não', 'Sim', 'N/A'])) return null;
    
    // Converte DD/MM/YYYY para YYYY-MM-DD
    if (strpos($d, '/') !== false) {
        $p = explode('/', $d);
        if (count($p) == 3) {
            return "{$p[2]}-{$p[1]}-{$p[0]}";
        }
    }
    return $d;
}
?>
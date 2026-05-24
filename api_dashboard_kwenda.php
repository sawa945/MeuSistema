<?php
session_start();

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

header('Content-Type: application/json; charset=utf-8');

// Correção de caracteres invisíveis no mapeamento das variáveis do GET
$municipio = isset($_GET['municipio']) ? trim($_GET['municipio']) : '';
$comuna    = isset($_GET['comuna']) ? trim($_GET['comuna']) : '';
$bairro    = isset($_GET['bairro']) ? trim($_GET['bairro']) : '';

// ==========================================
// 1. CONSULTA DE KPIS (LÓGICA RETIFICADA)
// ==========================================
// cadastrados = Apenas quem tem SIM (Deve retornar os teus 12.073)
// total_pessoas = Contagem absoluta de todas as linhas (SIM + NÃO)


$sql_kpi = "SELECT 
                SUM(CASE WHEN TRIM(UPPER(benef)) LIKE '%SIM%' THEN 1 ELSE 0 END) as agregados_cadastrados,
                COUNT(codigo_kwenda) as total_pessoas_cadastradas,
                SUM(CASE WHEN TRIM(UPPER(benef)) LIKE '%SIM%' AND TRIM(UPPER(situacao)) = 'VALIDADO' THEN 1 ELSE 0 END) as agregados_validados,
                SUM(CASE WHEN TRIM(UPPER(benef)) LIKE '%SIM%' AND TRIM(UPPER(situacao)) = 'PAGO' THEN 1 ELSE 0 END) as agregados_pagos
            FROM kwenda_beneficiarios
            WHERE ('$municipio' = '' OR municipio = '$municipio')
              AND ('$comuna' = '' OR comuna = '$comuna')
              AND ('$bairro' = '' OR bairro = '$bairro')";

$res_kpi_query = $conn->query($sql_kpi);
$res_kpi = $res_kpi_query ? $res_kpi_query->fetch_assoc() : null;

// ==========================================
// 2. DISTRIBUIÇÃO DE GÉNERO (Mapeamento Tolerante)
// ==========================================
$sql_genero = "SELECT 
                    genero,
                    COUNT(*) as total,
                    SUM(CASE WHEN TRIM(UPPER(situacao)) = 'PAGO' THEN 1 ELSE 0 END) as pagos
               FROM kwenda_beneficiarios
               WHERE TRIM(UPPER(benef)) LIKE '%SIM%'
                 AND ('$municipio' = '' OR municipio = '$municipio')
                 AND ('$comuna' = '' OR comuna = '$comuna')
                 AND ('$bairro' = '' OR bairro = '$bairro')
               GROUP BY genero";

$res_genero = $conn->query($sql_genero);
$generos = ["M" => ["total" => 0, "pagos" => 0], "F" => ["total" => 0, "pagos" => 0]];

if ($res_genero) {
    while ($row = $res_genero->fetch_assoc()) {
        $g = strtoupper(trim($row['genero']));
        if (isset($generos[$g])) {
            $generos[$g]['total'] = (int)$row['total'];
            $generos[$g]['pagos'] = (int)$row['pagos'];
        }
    }
}

// ==========================================
// 3. TABELA DETALHADA GEOGRÁFICA
// ==========================================
$sql_tabela = "SELECT 
                    municipio, comuna, bairro,
                    SUM(CASE WHEN TRIM(UPPER(benef)) LIKE '%SIM%' THEN 1 ELSE 0 END) as cadastrados,
                    SUM(CASE WHEN TRIM(UPPER(benef)) LIKE '%SIM%' AND TRIM(UPPER(situacao)) = 'VALIDADO' THEN 1 ELSE 0 END) as validados,
                    SUM(CASE WHEN TRIM(UPPER(benef)) LIKE '%SIM%' AND TRIM(UPPER(situacao)) = 'PAGO' THEN 1 ELSE 0 END) as pagos,
                    COUNT(*) as total_pessoas
               FROM kwenda_beneficiarios
               WHERE ('$municipio' = '' OR municipio = '$municipio')
                 AND ('$comuna' = '' OR comuna = '$comuna')
                 AND ('$bairro' = '' OR bairro = '$bairro')
               GROUP BY municipio, comuna, bairro
               ORDER BY cadastrados DESC LIMIT 50";

$res_tabela = $conn->query($sql_tabela);
$detalhes_territorio = [];

if ($res_tabela) {
    while ($row = $res_tabela->fetch_assoc()) {
        $detalhes_territorio[] = [
            "municipio"     => $row['municipio'],
            "comuna"        => $row['comuna'],
            "bairro"        => $row['bairro'],
            "cadastrados"   => (int)$row['cadastrados'], 
            "validados"     => (int)$row['validados'],   
            "pagos"         => (int)$row['pagos'],       
            "total_pessoas" => (int)$row['total_pessoas'] 
        ];
    }
}

// Retorno estruturado mapeando corretamente as chaves para o JavaScript do Dashboard
echo json_encode([
    "kpis" => [
        "cadastrados"   => $res_kpi ? (int)$res_kpi['agregados_cadastrados'] : 0,   // Trará os teus 12.073 Agregados
        "total_pessoas" => $res_kpi ? (int)$res_kpi['total_pessoas_cadastradas'] : 0, // Trará o valor total maior (Todos do Ficheiro)
        "validados"     => $res_kpi ? (int)$res_kpi['agregados_validados'] : 0,
        "pagos"         => $res_kpi ? (int)$res_kpi['agregados_pagos'] : 0
    ],
    "genero" => $generos,
    "tabela" => $detalhes_territorio
]);
exit();
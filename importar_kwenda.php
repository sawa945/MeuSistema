<?php
// Forçar limpeza de qualquer output anterior para evitar corrupção do JSON
ob_start();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Configurações de tolerância máxima para servidores gratuitos
set_time_limit(600);
ini_set('memory_limit', '512M');

// Desativar completamente a exibição de erros no output para não quebrar o JSON do JS
ini_set('display_errors', 0);
error_reporting(0);

$servername = "sql211.infinityfree.com";
$username = "if0_41739710";
$password = "6NXPHSLrJuFsAw";
$dbname = "if0_41739710_efectividade";

$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset("utf8mb4");

// Função híbrida e ultra-tolerante para ler XLSX ou CSV
function obterLinhasFicheiro($caminhoTmp, $extensao) {
    $linhas = [];
    
    if (($extensao === 'xlsx' || $extensao === 'xls') && file_exists('SimpleXLSX.php')) {
        require_once 'SimpleXLSX.php';
        if ($xlsx = SimpleXLSX::parse($caminhoTmp)) {
            $linhas = $xlsx->rows();
            if (!empty($linhas)) return $linhas;
        }
    } 
    
    if (($handle = fopen($caminhoTmp, "r")) !== FALSE) {
        $primeiraLinha = fgets($handle);
        $delimitador = (strpos($primeiraLinha, ';') !== false) ? ';' : ',';
        rewind($handle);
        
        while (($data = fgetcsv($handle, 4000, $delimitador)) !== FALSE) {
            $data = array_map(function($campo) {
                return mb_check_encoding($campo, 'UTF-8') ? $campo : utf8_encode($campo);
            }, $data);
            $linhas[] = $data;
        }
        fclose($handle);
    }
    return $linhas;
}

$acao = isset($_POST['acao']) ? $_POST['acao'] : '';
$resposta = ["status" => "error", "message" => "Ação desconhecida."];

// ==========================================
// 1. IMPORTAÇÃO DO CADASTRAMENTO GLOBAL
// ==========================================
if ($acao === 'importar_cadastro') {
    if (!isset($_FILES['ficheiro_cadastro']) || $_FILES['ficheiro_cadastro']['error'] !== UPLOAD_ERR_OK) {
        $resposta = ["status" => "error", "message" => "Falha no upload do arquivo no servidor."];
    } else {
        $file_tmp = $_FILES['ficheiro_cadastro']['tmp_name'];
        $extensao = strtolower(pathinfo($_FILES['ficheiro_cadastro']['name'], PATHINFO_EXTENSION));
        $linhas = obterLinhasFicheiro($file_tmp, $extensao);
        
        if (empty($linhas)) {
            $resposta = ["status" => "error", "message" => "O ficheiro está vazio ou o formato não é suportado."];
        } else {
            // Eliminar cabeçalhos dinamicamente
            foreach ($linhas as $index => $colunas) {
                if (isset($colunas[0]) && strpos(strtoupper(str_replace(' ', '', $colunas[0])), 'SOCIALID') !== false) {
                    for ($k = 0; $k <= $index; $k++) {
                        array_shift($linhas);
                    }
                    break;
                }
            }

            $linhas_importadas = 0;
            $conn->autocommit(FALSE);
            
            // CORRECÇÃO INTEGRAL: Mapeamento de todas as colunas estruturais em falta no teu INSERT
            $sql_insert = "INSERT INTO kwenda_beneficiarios 
                (codigo_kwenda, benef, nome, genero, data_nasc, profissao, actividade_ocupacional, provincia, municipio, comuna, bairro, contacto, tipo_documento, tipo_habitacao, fonte_energy, fonte_agua, nivel_escolaridade, outro_tipos_apoio, situacao) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'cadastrato') 
                ON DUPLICATE KEY UPDATE 
                    benef=VALUES(benef), 
                    nome=VALUES(nome), 
                    genero=VALUES(genero), 
                    municipio=VALUES(municipio)";

            $stmt = $conn->prepare($sql_insert);

            foreach ($linhas as $data) {
                if (empty($data) || !isset($data[0]) || empty(trim($data[0]))) continue;
                if (count($data) < 11) continue; 

                // Captura e Mapeamento Rigoroso das Colunas do Excel (Índices baseados em 0)
                $codigo_kwenda          = trim($data[0]);               // Coluna A (SOCIALID)
                
                // IMPORTANTE: Captura da coluna BENEF (Sim/Não). Se no teu Excel ela estiver noutra posição, muda o número 1
                $benef                  = isset($data[1]) ? strtoupper(trim($data[1])) : 'NÃO'; // Coluna B (BENEF / TITULAR)
                
                $nome                   = trim($data[2]);               // Coluna C (NOME)
                $genero                 = strtoupper(trim($data[3]));    // Coluna D (SEXO)
                $data_nasc              = isset($data[4]) ? trim($data[4]) : null;  // Coluna E
                $profissao              = isset($data[5]) ? trim($data[5]) : null;  // Coluna F
                $actividade_ocupacional = isset($data[6]) ? trim($data[6]) : null;  // Coluna G
                $provincia              = isset($data[7]) ? trim($data[7]) : 'Namibe'; // Coluna H
                $municipio              = trim($data[8]);               // Coluna I (MUNICIPIO)
                $comuna                 = trim($data[9]);               // Coluna J (COMUNA)
                $bairro                 = trim($data[10]);              // Coluna K (BAIRRO)
                
                // Campos adicionais caso existam no fim do layout do teu Excel
                $contacto               = isset($data[11]) ? trim($data[11]) : null;
                $tipo_documento         = isset($data[12]) ? trim($data[12]) : null;
                $tipo_habitacao         = isset($data[13]) ? trim($data[13]) : null;
                $fonte_energy           = isset($data[14]) ? trim($data[14]) : null;
                $fonte_agua             = isset($data[15]) ? trim($data[15]) : null;
                $nivel_escolaridade     = isset($data[16]) ? trim($data[16]) : null;
                $outro_tipos_apoio     = isset($data[17]) ? trim($data[17]) : null;

                // Forçar "SIM" ou "NÃO" limpo na variável
                if (strpos($benef, 'SIM') !== false || strpos($benef, 'SI') !== false) {
                    $benef = 'SIM';
                } else {
                    $benef = 'NÃO';
                }

                if (!empty($codigo_kwenda) && !empty($nome)) {
                    // Vinculação dos 18 parâmetros identificados no comando SQL (?, ?, ?...)
                    $stmt->bind_param("sssssssssssssssss", 
                        $codigo_kwenda, $benef, $nome, $genero, $data_nasc, $profissao, 
                        $actividade_ocupacional, $provincia, $municipio, $comuna, $bairro, 
                        $contacto, $tipo_documento, $tipo_habitacao, $fonte_energy, $fonte_agua, 
                        $nivel_escolaridade, outro_tipos_apoio,
                    );
                    $stmt->execute();
                    $linhas_importadas++;
                }
            }

            if ($linhas_importadas > 0) {
                $conn->commit();
                $resposta = ["status" => "success", "message" => "Sucesso! $linhas_importadas beneficiários foram mapeados e adicionados com todos os campos preenchidos."];
            } else {
                $conn->rollback();
                $resposta = ["status" => "error", "message" => "Nenhum registo extraído. Verifique o alinhamento das colunas do Excel."];
            }
            $conn->autocommit(TRUE);
        }
    }
    
    // Limpar buffers e entregar JSON puro e limpo
    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    
    // Guardar histórico real no controlo
    $conn->query("INSERT INTO kwenda_controlo_importacao (tipo_ficheiro, municipio, data_importacao) VALUES ('cadastro_global', 'Todos', NOW())");
    
    echo json_encode($resposta);
    exit();
}

// ==========================================
/// 2. IMPORTAÇÃO DE VALIDAÇÃO E PAGAMENTOS
// ==========================================
if ($acao === 'importar_validacao_pagamento') {
    $res_check = $conn->query("SELECT id FROM kwenda_beneficiarios LIMIT 1");
    if ($res_check->num_rows === 0) {
        $resposta = ["status" => "error", "message" => "Impossível processar pagamentos! A sua tabela de beneficiários está vazia no phpMyAdmin. Importe primeiro o Cadastramento Global."];
    } elseif (!isset($_FILES['ficheiros_municipais'])) {
        $resposta = ["status" => "error", "message" => "Nenhum ficheiro municipal carregado."];
    } else {
        $total_ficheiros = count($_FILES['ficheiros_municipais']['name']);
        $atualizacoes_totais = 0;

        $conn->autocommit(FALSE);
        
        // Apenas atualizamos a situação e o valor recebido baseado no SOCIALID (codigo_kwenda)
        $stmt_update = $conn->prepare("UPDATE kwenda_beneficiarios 
                                       SET situacao = ?, valor_recebido = ? 
                                       WHERE codigo_kwenda = ? AND TRIM(LOWER(municipio)) = TRIM(LOWER(?))");

        for ($i = 0; $i < $total_ficheiros; $i++) {
            if (empty($_FILES['ficheiros_municipais']['name'][$i])) continue;

            $file_tmp = $_FILES['ficheiros_municipais']['tmp_name'][$i];
            $extensao = strtolower(pathinfo($_FILES['ficheiros_municipais']['name'][$i], PATHINFO_EXTENSION));
            $municipio_atual = trim($_POST['municipios'][$i]);

            $linhas = obterLinhasFicheiro($file_tmp, $extensao);
            
            foreach ($linhas as $data) {
                // Filtro para ignorar linhas de cabeçalho ou vazias
                if (empty($data) || !isset($data[0]) || empty(trim($data[0]))) continue;
                
                $primeira_coluna = strtoupper(str_replace(' ', '', $data[0]));
                if (strpos($primeira_coluna, 'SOCIALID') !== false || strpos($primeira_coluna, 'CONTROLO') !== false) {
                    continue; 
                }

                // Coluna A (Índice 0) -> SOCIALID
                $codigo_kwenda = trim($data[0]); 
                
                // MAPEAMENTO BASEADO NA FOTO REAL DO EXCEL DE PAGAMENTOS:
                // Coluna X (Índice 23) -> Situação de Pagamento
                $status_pagamento = isset($data[23]) ? trim($data[23]) : ''; 

                // Coluna Z (Índice 25) -> Valor em Kwanzas
                $valor_bruto = isset($data[25]) ? trim($data[25]) : '0';
                
                // Limpeza absoluta do valor monetário (remove "Kz", espaços e acerta a vírgula)
                $valor_limpo = preg_replace('/[^\d.]/', '', str_replace(',', '.', $valor_bruto)); 
                $valor_kwanzas = floatval($valor_limpo);

                // Normalização do Estado
                $status_upper = mb_strtoupper($status_pagamento, 'UTF-8');
                if (strpos($status_upper, 'PAGO') !== false || strpos($status_upper, 'REALIZADO') !== false || $valor_kwanzas > 0) {
                    $nova_situacao = 'pago';
                } else {
                    $nova_situacao = 'validado';
                    $valor_kwanzas = 0.00; 
                }

                // Execução segura: Não sobrescreve as outras colunas (evita torná-las NULL!)
                $stmt_update->bind_param("sdss", $nova_situacao, $valor_kwanzas, $codigo_kwenda, $municipio_atual);
                $stmt_update->execute();
                
                if ($stmt_update->affected_rows > 0) {
                    $atualizacoes_totais++;
                }
            }
        }

        $conn->commit();
        $conn->autocommit(TRUE);

        if ($atualizacoes_totais === 0) {
            $resposta = ["status" => "error", "message" => "O ficheiro foi processado, mas nenhum beneficiário correspondente foi localizado ou alterado."];
        } else {
            $resposta = ["status" => "success", "message" => "Excelente! $atualizacoes_totais beneficiários atualizados com sucesso com os seus pagamentos."];
        }
    }

    ob_end_clean();
    header('Content-Type: application/json; charset=utf-8');
    
    $mun_log = isset($municipio_atual) ? $municipio_atual : 'Desconhecido';
    $conn->query("INSERT INTO kwenda_controlo_importacao (tipo_ficheiro, municipio, data_importacao) VALUES ('validacao_pagamento', '$mun_log', NOW())");
    
    echo json_encode($resposta);
    exit();
}
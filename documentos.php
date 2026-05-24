<?php
session_start();

// Verifica se o utilizador está logado
if (!isset($_SESSION["funcionario_id"])) {
    header("Location: login.php");
    exit();
}

// Configurações da base de dados
 $servername = "sql211.infinityfree.com";
 $username = "if0_41739710";
 $password = "6NXPHSLrJuFsAw";
 $dbname = "if0_41739710_efectividade";

// Cria a conexão
$conn = new mysqli($servername, $username, $password, $dbname);

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Verifica se a extensão GD do PHP está instalada
if (!extension_loaded('gd')) {
    die('A extensão GD do PHP não está instalada');
}

// Buscar informações do funcionário
$funcionario_id = $_SESSION["funcionario_id"];
$sql_funcionario = "SELECT id, nome, email, funcao, foto, universidade, curso, data_nascimento, bilhete_identidade, certificado_curso, data_upload_bilhete, data_upload_certificado, curriculo, data_upload_curriculo, diploma, data_upload_diploma FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
if (!$stmt) {
    die("Erro na preparação da query: " . $conn->error);
}
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();
$funcionario = $result_funcionario->fetch_assoc();

// Processar upload de documentos
if ($_SERVER["REQUEST_METHOD"] == "POST" && (isset($_FILES["bilhete"]) || isset($_FILES["certificado"]) || isset($_FILES["documento_adicional"]) || isset($_FILES["curriculo"]) || isset($_FILES["diploma"]))) {
    $erro = null;
    
    // Criar diretório se não existir
    if (!file_exists('uploads/documentos')) {
        mkdir('uploads/documentos', 0777, true);
    }

    // Processar Bilhete de Identidade
    if (isset($_FILES["bilhete"]) && $_FILES["bilhete"]["error"] == 0) {
        $bilhete = $_FILES["bilhete"];
        $tipos_permitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        
        if (!in_array($bilhete['type'], $tipos_permitidos)) {
            $erro = "Tipo de arquivo não permitido para o bilhete. Use apenas PDF, JPG, JPEG ou PNG.";
        } elseif ($bilhete['size'] > 5 * 1024 * 1024) {
            $erro = "O bilhete é muito grande. Tamanho máximo permitido: 5MB.";
        } else {
            $extensao = pathinfo($bilhete['name'], PATHINFO_EXTENSION);
            $nome_arquivo = $funcionario_id . '_bilhete_' . time() . '.' . $extensao;
            $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
            
            if (move_uploaded_file($bilhete['tmp_name'], $caminho_arquivo)) {
                // Extrair data de nascimento do bilhete
                $data_nascimento = extrairDataNascimento($caminho_arquivo);
                
                $sql = "UPDATE funcionarios SET bilhete_identidade = ?, data_upload_bilhete = NOW()";
                if ($data_nascimento) {
                    $sql .= ", data_nascimento = ?";
                }
                $sql .= " WHERE id = ?";
                
                $stmt = $conn->prepare($sql);
                if ($data_nascimento) {
                    $stmt->bind_param("ssi", $caminho_arquivo, $data_nascimento, $funcionario_id);
                } else {
                    $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
                }
                
                if ($stmt->execute()) {
                    $mensagem = "Bilhete de identidade atualizado com sucesso!";
                    $tipo_mensagem = "success";
                    if ($data_nascimento) {
                        $funcionario['data_nascimento'] = $data_nascimento;
                        if ($data_nascimento) {
                            $mensagem = "Data de nascimento extraída com sucesso: " . date('d/m/Y', strtotime($data_nascimento));
                        } else {
                            $mensagem = "Não foi possível extrair a data de nascimento automaticamente. Por favor, preencha manualmente.";
                        }
                    }
                } else {
                    $mensagem = "Erro ao atualizar bilhete: " . $stmt->error;
                    $tipo_mensagem = "error";
                }
            }
        }
    }

    // Processar Certificado
    if (isset($_FILES["certificado"]) && $_FILES["certificado"]["error"] == 0) {
        $certificado = $_FILES["certificado"];
        $tipos_permitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        
        if (!in_array($certificado['type'], $tipos_permitidos)) {
            $erro = "Tipo de arquivo não permitido para o certificado. Use apenas PDF, JPG, JPEG ou PNG.";
        } elseif ($certificado['size'] > 5 * 1024 * 1024) {
            $erro = "O certificado é muito grande. Tamanho máximo permitido: 5MB.";
        } else {
            $extensao = pathinfo($certificado['name'], PATHINFO_EXTENSION);
            $nome_arquivo = $funcionario_id . '_certificado_' . time() . '.' . $extensao;
            $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
            
            if (move_uploaded_file($certificado['tmp_name'], $caminho_arquivo)) {
                // Extrair informações do certificado
                $info_certificado = extrairInfoCertificado($caminho_arquivo);
                
                $sql = "UPDATE funcionarios SET certificado_curso = ?, data_upload_certificado = NOW()";
                if ($info_certificado) {
                    $sql .= ", universidade = ?, curso = ?";
                }
                $sql .= " WHERE id = ?";
                
                $stmt = $conn->prepare($sql);
                if ($info_certificado) {
                    $stmt->bind_param("sssi", $caminho_arquivo, $info_certificado['universidade'], $info_certificado['curso'], $funcionario_id);
                } else {
                    $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
                }
                
                if ($stmt->execute()) {
                    $mensagem = "Certificado atualizado com sucesso!";
                    $tipo_mensagem = "success";
                    if ($info_certificado) {
                        $funcionario['universidade'] = $info_certificado['universidade'];
                        $funcionario['curso'] = $info_certificado['curso'];
                    }
                } else {
                    $mensagem = "Erro ao atualizar certificado: " . $stmt->error;
                    $tipo_mensagem = "error";
                }
            }
        }
    }

    // Processar Documentos Adicionais
    if (isset($_FILES["documento_adicional"]) && is_array($_FILES["documento_adicional"]["name"])) {
        $tipos_permitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        
        foreach ($_FILES["documento_adicional"]["name"] as $key => $name) {
            if ($_FILES["documento_adicional"]["error"][$key] == 0) {
                $documento = [
                    'name' => $_FILES["documento_adicional"]["name"][$key],
                    'type' => $_FILES["documento_adicional"]["type"][$key],
                    'tmp_name' => $_FILES["documento_adicional"]["tmp_name"][$key],
                    'error' => $_FILES["documento_adicional"]["error"][$key],
                    'size' => $_FILES["documento_adicional"]["size"][$key]
                ];
                
                if (!in_array($documento['type'], $tipos_permitidos)) {
                    $erro = "Tipo de arquivo não permitido para o documento adicional. Use apenas PDF, JPG, JPEG ou PNG.";
                    continue;
                }
                
                if ($documento['size'] > 5 * 1024 * 1024) {
                    $erro = "O documento é muito grande. Tamanho máximo permitido: 5MB.";
                    continue;
                }
                
                if (is_array($_POST["tipo_documento"])) {
                    $tipo_documento = $_POST["tipo_documento"][$key] ?? "Documento Adicional";
                } else {
                    $tipo_documento = $_POST["tipo_documento"] ?? "Documento Adicional";
                }
                $extensao = pathinfo($documento['name'], PATHINFO_EXTENSION);
                $nome_arquivo = $funcionario_id . '_' . time() . '_' . $key . '.' . $extensao;
                $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
                
                if (move_uploaded_file($documento['tmp_name'], $caminho_arquivo)) {
                    // Inserir na tabela de documentos adicionais
                    $sql = "INSERT INTO documentos_adicionais (funcionario_id, tipo_documento, caminho_arquivo, data_upload) VALUES (?, ?, ?, NOW())";
                    $stmt = $conn->prepare($sql);
                    $stmt->bind_param("iss", $funcionario_id, $tipo_documento, $caminho_arquivo);
                    
                    if ($stmt->execute()) {
                        $mensagem = "Documento adicionado com sucesso!";
                        $tipo_mensagem = "success";
                    } else {
                        $mensagem = "Erro ao salvar o documento: " . $stmt->error;
                        $tipo_mensagem = "error";
                    }
                }
            }
        }
    }

    // Processar Currículo
    if (isset($_FILES["curriculo"]) && $_FILES["curriculo"]["error"] == 0) {
        $curriculo = $_FILES["curriculo"];
        $tipos_permitidos = ['application/pdf', 'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
        
        if (!in_array($curriculo['type'], $tipos_permitidos)) {
            $erro = "Tipo de arquivo não permitido para o currículo. Use apenas PDF, DOC ou DOCX.";
        } elseif ($curriculo['size'] > 5 * 1024 * 1024) {
            $erro = "O currículo é muito grande. Tamanho máximo permitido: 5MB.";
        } else {
            $extensao = pathinfo($curriculo['name'], PATHINFO_EXTENSION);
            $nome_arquivo = $funcionario_id . '_curriculo_' . time() . '.' . $extensao;
            $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
            
            if (move_uploaded_file($curriculo['tmp_name'], $caminho_arquivo)) {
                $sql = "UPDATE funcionarios SET curriculo = ?, data_upload_curriculo = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
                
                if ($stmt->execute()) {
                    $mensagem = "Currículo atualizado com sucesso!";
                    $tipo_mensagem = "success";
                    $funcionario['curriculo'] = $caminho_arquivo;
                    $funcionario['data_upload_curriculo'] = date('Y-m-d H:i:s');
                } else {
                    $mensagem = "Erro ao atualizar currículo: " . $stmt->error;
                    $tipo_mensagem = "error";
                }
            }
        }
    }

    // Processar Diploma
    if (isset($_FILES["diploma"]) && $_FILES["diploma"]["error"] == 0) {
        $diploma = $_FILES["diploma"];
        $tipos_permitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        
        if (!in_array($diploma['type'], $tipos_permitidos)) {
            $erro = "Tipo de arquivo não permitido para o diploma. Use apenas PDF, JPG, JPEG ou PNG.";
        } elseif ($diploma['size'] > 5 * 1024 * 1024) {
            $erro = "O diploma é muito grande. Tamanho máximo permitido: 5MB.";
        } else {
            $extensao = pathinfo($diploma['name'], PATHINFO_EXTENSION);
            $nome_arquivo = $funcionario_id . '_diploma_' . time() . '.' . $extensao;
            $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
            
            if (move_uploaded_file($diploma['tmp_name'], $caminho_arquivo)) {
                $sql = "UPDATE funcionarios SET diploma = ?, data_upload_diploma = NOW() WHERE id = ?";
                $stmt = $conn->prepare($sql);
                $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
                
                if ($stmt->execute()) {
                    $mensagem = "Diploma atualizado com sucesso!";
                    $tipo_mensagem = "success";
                    $funcionario['diploma'] = $caminho_arquivo;
                    $funcionario['data_upload_diploma'] = date('Y-m-d H:i:s');
                } else {
                    $mensagem = "Erro ao atualizar diploma: " . $stmt->error;
                    $tipo_mensagem = "error";
                }
            }
        }
    }
}

// Processar exclusão de documento adicional
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["excluir_documento"])) {
    $documento_id = $_POST["excluir_documento"];
    
    // Buscar informações do documento
    $sql = "SELECT caminho_arquivo FROM documentos_adicionais WHERE id = ? AND funcionario_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ii", $documento_id, $funcionario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($documento = $result->fetch_assoc()) {
        // Excluir arquivo físico
        if (file_exists($documento['caminho_arquivo'])) {
            unlink($documento['caminho_arquivo']);
        }
        
        // Excluir registro do banco de dados
        $sql = "DELETE FROM documentos_adicionais WHERE id = ? AND funcionario_id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ii", $documento_id, $funcionario_id);
        
        if ($stmt->execute()) {
            $mensagem = "Documento excluído com sucesso!";
            $tipo_mensagem = "success";
        } else {
            $mensagem = "Erro ao excluir documento: " . $stmt->error;
            $tipo_mensagem = "error";
        }
    }
}

// Adicionar o código PHP para processar a exclusão do bilhete, certificado e curriculo
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Processar exclusão do bilhete
    if (isset($_POST["excluir_bilhete"])) {
        if (file_exists($funcionario['bilhete_identidade'])) {
            unlink($funcionario['bilhete_identidade']);
        }
        
        $sql = "UPDATE funcionarios SET bilhete_identidade = NULL, data_upload_bilhete = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $funcionario_id);
        
        if ($stmt->execute()) {
            $mensagem = "Bilhete de identidade excluído com sucesso!";
            $tipo_mensagem = "success";
            $funcionario['bilhete_identidade'] = null;
            $funcionario['data_upload_bilhete'] = null;
        } else {
            $mensagem = "Erro ao excluir bilhete: " . $stmt->error;
            $tipo_mensagem = "error";
        }
    }
    
    // Processar exclusão do certificado
    if (isset($_POST["excluir_certificado"])) {
        if (file_exists($funcionario['certificado_curso'])) {
            unlink($funcionario['certificado_curso']);
        }
        
        $sql = "UPDATE funcionarios SET certificado_curso = NULL, data_upload_certificado = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $funcionario_id);
        
        if ($stmt->execute()) {
            $mensagem = "Certificado de curso excluído com sucesso!";
            $tipo_mensagem = "success";
            $funcionario['certificado_curso'] = null;
            $funcionario['data_upload_certificado'] = null;
        } else {
            $mensagem = "Erro ao excluir certificado: " . $stmt->error;
            $tipo_mensagem = "error";
        }
    }

    // Processar exclusão do currículo
    if (isset($_POST["excluir_curriculo"])) {
        if (file_exists($funcionario['curriculo'])) {
            unlink($funcionario['curriculo']);
        }
        
        $sql = "UPDATE funcionarios SET curriculo = NULL, data_upload_curriculo = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $funcionario_id);
        
        if ($stmt->execute()) {
            $mensagem = "Currículo excluído com sucesso!";
            $tipo_mensagem = "success";
            $funcionario['curriculo'] = null;
            $funcionario['data_upload_curriculo'] = null;
        } else {
            $mensagem = "Erro ao excluir currículo: " . $stmt->error;
            $tipo_mensagem = "error";
        }
    }

    // Processar exclusão do diploma
    if (isset($_POST["excluir_diploma"])) {
        if (file_exists($funcionario['diploma'])) {
            unlink($funcionario['diploma']);
        }
        
        $sql = "UPDATE funcionarios SET diploma = NULL, data_upload_diploma = NULL WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("i", $funcionario_id);
        
        if ($stmt->execute()) {
            $mensagem = "Diploma excluído com sucesso!";
            $tipo_mensagem = "success";
            $funcionario['diploma'] = null;
            $funcionario['data_upload_diploma'] = null;
        } else {
            $mensagem = "Erro ao excluir diploma: " . $stmt->error;
            $tipo_mensagem = "error";
        }
    }
}

// Função para verificar se o Tesseract está instalado
function verificarTesseract() {
    exec('tesseract --version', $output, $return_var);
    if ($return_var !== 0) {
        error_log("Erro: Tesseract OCR não está instalado ou não está no PATH do sistema.");
        throw new Exception("Tesseract OCR não está instalado. Por favor, instale-o para extrair texto das imagens.");
    }
    error_log("Tesseract OCR encontrado: " . implode("\n", $output));
    return true;
}

// Função para converter PDF em imagem
function converterPDFParaImagem($pdf_path) {
    error_log("Iniciando conversão do PDF: " . $pdf_path);
    
    // Caminhos possíveis do Ghostscript
    $ghostscript_paths = [
        'C:\\Program Files\\gs\\gs10.02.1\\bin\\gswin64c.exe',
        'C:\\Program Files (x86)\\gs\\gs10.02.1\\bin\\gswin64c.exe',
        'C:\\Program Files\\gs\\gs10.02.0\\bin\\gswin64c.exe',
        'C:\\Program Files (x86)\\gs\\gs10.02.0\\bin\\gswin64c.exe',
        'C:\\Program Files\\gs\\gs10.01.1\\bin\\gswin64c.exe',
        'C:\\Program Files (x86)\\gs\\gs10.01.1\\bin\\gswin64c.exe',
        'gswin64c' // Tenta usar o comando diretamente se estiver no PATH
    ];

    // Encontrar o caminho do Ghostscript
    $gs_path = null;
    foreach ($ghostscript_paths as $path) {
        error_log("Verificando caminho do Ghostscript: " . $path);
        if ($path === 'gswin64c') {
            // Tenta executar o comando diretamente
            exec('gswin64c --version', $output, $return_var);
            if ($return_var === 0) {
                $gs_path = $path;
                error_log("Ghostscript encontrado no PATH do sistema");
                break;
            }
        } elseif (file_exists($path)) {
            $gs_path = $path;
            error_log("Ghostscript encontrado em: " . $path);
            break;
        }
    }

    if (!$gs_path) {
        error_log("Ghostscript não encontrado em nenhum dos caminhos padrão");
        throw new Exception("Ghostscript não encontrado. Por favor, verifique se está instalado corretamente.");
    }

    // Criar nome para o arquivo de imagem temporário
    $temp_image = tempnam(sys_get_temp_dir(), 'pdf_') . '.jpg';
    error_log("Arquivo temporário criado: " . $temp_image);
    
    // Converter primeira página do PDF em imagem com melhor qualidade
    $command = $gs_path === 'gswin64c' 
        ? "gswin64c -dSAFER -dBATCH -dNOPAUSE -sDEVICE=jpeg -r600 -dJPEGQ=100 -dFirstPage=1 -dLastPage=1 -sOutputFile=\"$temp_image\" \"$pdf_path\""
        : "\"$gs_path\" -dSAFER -dBATCH -dNOPAUSE -sDEVICE=jpeg -r600 -dJPEGQ=100 -dFirstPage=1 -dLastPage=1 -sOutputFile=\"$temp_image\" \"$pdf_path\"";
    
    error_log("Executando comando Ghostscript: " . $command);
    
    exec($command, $output, $return_var);
    error_log("Retorno do Ghostscript: " . implode("\n", $output));
    error_log("Código de retorno: " . $return_var);
    
    if ($return_var !== 0) {
        error_log("Erro ao converter PDF em imagem. Erro: " . implode("\n", $output));
        throw new Exception("Erro ao converter PDF em imagem. Erro: " . implode("\n", $output));
    }

    if (!file_exists($temp_image)) {
        error_log("Arquivo de imagem temporário não foi criado: " . $temp_image);
        throw new Exception("Arquivo de imagem temporário não foi criado.");
    }
    
    error_log("PDF convertido com sucesso para: " . $temp_image);
    return $temp_image;
}

// Função para extrair data de nascimento do bilhete
function extrairDataNascimento($caminho_arquivo) {
    try {
        verificarTesseract();
        
        // Verificar se é um PDF
        $extensao = strtolower(pathinfo($caminho_arquivo, PATHINFO_EXTENSION));
        if ($extensao === 'pdf') {
            error_log("Convertendo PDF para imagem antes do OCR...");
            $imagem_temp = converterPDFParaImagem($caminho_arquivo);
            if (!file_exists($imagem_temp)) {
                throw new Exception("Falha ao converter PDF em imagem.");
            }
            $caminho_arquivo = $imagem_temp;
        }

        // Carregar a imagem
        $imagem = imagecreatefromstring(file_get_contents($caminho_arquivo));
        if (!$imagem) {
            throw new Exception("Não foi possível carregar a imagem.");
        }

        // Converter para escala de cinza
        imagefilter($imagem, IMG_FILTER_GRAYSCALE);
        
        // Aumentar contraste
        imagefilter($imagem, IMG_FILTER_CONTRAST, -20);
        
        // Salvar temporariamente
        $temp_file = tempnam(sys_get_temp_dir(), 'ocr_');
        imagejpeg($imagem, $temp_file, 100);
        
        // Liberar memória
        imagedestroy($imagem);

        // Executar OCR usando Tesseract com configurações específicas
        $output = [];
        $return_var = 0;
        $command = "tesseract \"$temp_file\" stdout -l por --psm 6 --oem 3";
        error_log("Executando comando OCR: " . $command);
        exec($command, $output, $return_var);
        
        // Remover arquivo temporário
        unlink($temp_file);

        if ($return_var !== 0) {
            throw new Exception("Erro ao executar OCR: " . implode("\n", $output));
        }

        // Procurar por padrões de data no texto
        $texto = implode(' ', $output);
        error_log("Texto extraído do documento: " . substr($texto, 0, 200) . "...");
        
        // Padrões específicos para bilhete de identidade
        $padroes = [
            '/Data de Nascimento:?\s*(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{4})/i',
            '/Nascimento:?\s*(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{4})/i',
            '/Nascido em:?\s*(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{4})/i',
            '/Data de Nascimento:?\s*(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{2})/i',
            '/Nascimento:?\s*(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{2})/i',
            '/Nascido em:?\s*(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{2})/i',
            '/\b(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{4})\b/',
            '/\b(\d{2})[\/\-\.](\d{2})[\/\-\.](\d{2})\b/'
        ];

        foreach ($padroes as $padrao) {
            if (preg_match($padrao, $texto, $matches)) {
                // Se o ano tiver apenas 2 dígitos, assumir século 20
                if (strlen($matches[3]) == 2) {
                    $matches[3] = '19' . $matches[3];
                }
                
                // Verificar se é uma data válida
                $data = DateTime::createFromFormat('Y-m-d', $matches[3] . '-' . $matches[2] . '-' . $matches[1]);
                if ($data && $data->format('Y-m-d') === $matches[3] . '-' . $matches[2] . '-' . $matches[1]) {
                    error_log("Data de nascimento encontrada: " . $data->format('Y-m-d'));
                    return $data->format('Y-m-d');
                }
            }
        }

        // Se chegou aqui, não encontrou uma data válida
        error_log("Nenhuma data de nascimento válida encontrada no texto");
        throw new Exception("Data de nascimento não encontrada no documento.");
    } catch (Exception $e) {
        error_log("Erro ao extrair data de nascimento: " . $e->getMessage());
        throw new Exception("Erro ao extrair data de nascimento: " . $e->getMessage());
    } finally {
        // Limpar arquivos temporários se existirem
        if (isset($imagem_temp) && file_exists($imagem_temp)) {
            unlink($imagem_temp);
        }
    }
}

// Função para extrair informações do certificado
function extrairInfoCertificado($caminho_arquivo) {
    try {
        verificarTesseract();
        
        // Verificar se é um PDF
        $extensao = strtolower(pathinfo($caminho_arquivo, PATHINFO_EXTENSION));
        if ($extensao === 'pdf') {
            error_log("Convertendo PDF para imagem antes do OCR...");
            $imagem_temp = converterPDFParaImagem($caminho_arquivo);
            if (!file_exists($imagem_temp)) {
                throw new Exception("Falha ao converter PDF em imagem.");
            }
            $caminho_arquivo = $imagem_temp;
        }

        // Carregar a imagem
        $imagem = imagecreatefromstring(file_get_contents($caminho_arquivo));
        if (!$imagem) {
            throw new Exception("Não foi possível carregar a imagem.");
        }

        // Converter para escala de cinza
        imagefilter($imagem, IMG_FILTER_GRAYSCALE);
        
        // Aumentar contraste
        imagefilter($imagem, IMG_FILTER_CONTRAST, -20);
        
        // Salvar temporariamente
        $temp_file = tempnam(sys_get_temp_dir(), 'ocr_');
        imagejpeg($imagem, $temp_file, 100);
        
        // Liberar memória
        imagedestroy($imagem);

        // Executar OCR usando Tesseract com configurações específicas
        $output = [];
        $return_var = 0;
        $command = "tesseract \"$temp_file\" stdout -l por --psm 6 --oem 3";
        error_log("Executando comando OCR: " . $command);
        exec($command, $output, $return_var);
        
        // Remover arquivo temporário
        unlink($temp_file);

        if ($return_var !== 0) {
            throw new Exception("Erro ao executar OCR: " . implode("\n", $output));
        }

        // Procurar por informações no texto
        $texto = implode(' ', $output);
        error_log("Texto completo extraído do certificado: " . $texto);
        
        // Lista de universidades comuns em Angola com variações
        $universidades = [
            'Universidade Agostinho Neto' => ['UAN', 'Universidade Agostinho Neto', 'Universidade Agostinho-Neto', 'Universidade Agostinho', 'Universidade Agostinho Neto - UAN'],
            'Universidade Católica de Angola' => ['UCAN', 'Universidade Católica de Angola', 'Universidade Católica', 'Universidade Catolica de Angola'],
            'Universidade Lusíada de Angola' => ['UL', 'Universidade Lusíada', 'Universidade Lusíada de Angola', 'Universidade Lusiada de Angola'],
            'Universidade Metodista de Angola' => ['UMA', 'Universidade Metodista', 'Universidade Metodista de Angola'],
            'Universidade Privada de Angola' => ['UPRA', 'Universidade Privada', 'Universidade Privada de Angola'],
            'Universidade Independente de Angola' => ['UNIA', 'Universidade Independente', 'Universidade Independente de Angola'],
            'Universidade Óscar Ribas' => ['UOR', 'Universidade Óscar Ribas', 'Universidade Oscar Ribas', 'Universidade Oscar'],
            'Universidade Jean Piaget de Angola' => ['UJP', 'Universidade Jean Piaget', 'Universidade Piaget', 'Universidade Jean Piaget de Angola'],
            'Universidade Técnica de Angola' => ['UTA', 'Universidade Técnica', 'Universidade Técnica de Angola', 'Universidade Tecnica de Angola'],
            'Instituto Superior Politécnico Gregório Semedo' => ['IGS', 'Universidade Gregório Semedo', 'Universidade Gregorio Semedo'],
            'Universidade Mandume Ya Ndemufayo' => ['UMYND', 'Universidade Mandume', 'Universidade Mandume Ya Ndemufayo', 'Universidade Mandume'],
            'Universidade José Eduardo dos Santos' => ['UJES', 'Universidade José Eduardo dos Santos', 'Universidade Jose Eduardo dos Santos', 'Universidade Jose Eduardo'],
            'Universidade Lueji A\'Nkonde' => ['ULAN', 'Universidade Lueji A\'Nkonde', 'Universidade Lueji', 'Universidade Lueji ANkonde'],
            'Universidade Kimpa Vita' => ['UKV', 'Universidade Kimpa Vita', 'Universidade Kimpa', 'Universidade Kimpa-Vita'],
            'Universidade 11 de Novembro' => ['UON', 'Universidade 11 de Novembro', 'Universidade Onze de Novembro', 'Universidade 11 de Novembro - UON'],
            'Universidade do Namibe' => ['UNINBE', 'Universidade do Namibe', 'Universidade Namibe', 'Escola Superior Politécnica do Namibe', 'ESPN', 'Escola Superior Pedagogica do Namibe - ESPdN']
        ];

        // Lista de cursos comuns com variações
        $cursos = [
            'Engenharia Informática' => ['Engenharia Informática', 'Engenharia de Informática', 'Engenharia em Informática', 'Licenciatura em Engenharia Informática', 'Engenharia Informatica'],
            'Engenharia Civil' => ['Engenharia Civil', 'Licenciatura em Engenharia Civil'],
            'Engenharia Mecânica' => ['Engenharia Mecânica', 'Engenharia Mecanica', 'Licenciatura em Engenharia Mecânica'],
            'Engenharia Electrotécnica' => ['Engenharia Electrotécnica', 'Engenharia Eletrotécnica', 'Licenciatura em Engenharia Electrotécnica', 'Engenharia Electrotecnica'],
            'Medicina' => ['Medicina', 'Licenciatura em Medicina', 'Curso de Medicina'],
            'Direito' => ['Direito', 'Licenciatura em Direito', 'Curso de Direito'],
            'Economia' => ['Economia', 'Licenciatura em Economia', 'Curso de Economia'],
            'Contabilidade e Gestão' => ['Contabilidade e Gestão', 'Licenciatura em Contabilidade e Gestão', 'Curso de Contabilidade e Gestão'],
            'Gestão de Empresas' => ['Gestão', 'Gestao', 'Licenciatura em Gestão', 'Curso de Gestão', 'Gestão de Empresas'],
            'Contabilidade' => ['Contabilidade', 'Licenciatura em Contabilidade', 'Curso de Contabilidade'],
            'Administração' => ['Administração', 'Administracao', 'Licenciatura em Administração', 'Curso de Administração', 'Administração de Empresas'],
            'Psicologia' => ['Psicologia', 'Licenciatura em Psicologia', 'Curso de Psicologia'],
            'Sociologia' => ['Sociologia', 'Licenciatura em Sociologia', 'Curso de Sociologia'],
            'Comunicação Social' => ['Comunicação Social', 'Comunicacao Social', 'Licenciatura em Comunicação Social', 'Comunicação Social e Jornalismo'],
            'Arquitetura' => ['Arquitetura', 'Licenciatura em Arquitetura', 'Curso de Arquitetura'],
            'Enfermagem' => ['Enfermagem', 'Licenciatura em Enfermagem', 'Curso de Enfermagem']
        ];

        $info = [
            'universidade' => null,
            'curso' => null
        ];

        // Procurar por universidade
        $encontrou_universidade = false;
        foreach ($universidades as $universidade => $variacoes) {
            foreach ($variacoes as $variacao) {
                // Verificar se a variação está presente no texto
                if (stripos($texto, $variacao) !== false) {
                    // Verificar se há mais contexto ao redor da variação
                    $pos = stripos($texto, $variacao);
                    $contexto = substr($texto, max(0, $pos - 50), strlen($variacao) + 100);
                    error_log("Contexto encontrado para universidade: " . $contexto);
                    
                    // Verificar se é uma correspondência válida
                    if (preg_match('/\b' . preg_quote($variacao, '/') . '\b/i', $contexto)) {
                        $info['universidade'] = $universidade;
                        error_log("Universidade encontrada: " . $universidade . " (variação: " . $variacao . ")");
                        $encontrou_universidade = true;
                        break 2;
                    }
                }
            }
        }

        // Procurar por curso usando padrões específicos
        $padroes_curso = [
            '/Licenciatura\s+em\s+([^\.]+)/i',
            '/Licenciado\s+em\s+([^\.]+)/i',
            '/Bacharel\s+em\s+([^\.]+)/i',
            '/Bacharelado\s+em\s+([^\.]+)/i',
            '/Graduado\s+em\s+([^\.]+)/i',
            '/Graduação\s+em\s+([^\.]+)/i',
            '/Curso\s+de\s+([^\.]+)/i'
        ];

        $encontrou_curso = false;
        foreach ($padroes_curso as $padrao) {
            if (preg_match($padrao, $texto, $matches)) {
                $curso_encontrado = trim($matches[1]);
                error_log("Curso encontrado no texto: " . $curso_encontrado);
                
                // Verificar se o curso encontrado corresponde a algum dos cursos conhecidos
                foreach ($cursos as $curso => $variacoes) {
                    foreach ($variacoes as $variacao) {
                        // Verificar se há correspondência exata ou parcial
                        if (stripos($curso_encontrado, $variacao) !== false || stripos($variacao, $curso_encontrado) !== false) {
                            $info['curso'] = $curso;
                            error_log("Curso correspondente encontrado: " . $curso . " (variação: " . $variacao . ")");
                            $encontrou_curso = true;
                            break 2;
                        }
                    }
                }
                
                // Se não encontrou correspondência exata, usar o curso encontrado no texto
                if (!$encontrou_curso) {
                    $info['curso'] = $curso_encontrado;
                    error_log("Usando curso encontrado no texto: " . $curso_encontrado);
                    $encontrou_curso = true;
                }
                break;
            }
        }

        // Se não encontrou curso usando os padrões, tentar encontrar diretamente na lista
        if (!$encontrou_curso) {
            foreach ($cursos as $curso => $variacoes) {
                foreach ($variacoes as $variacao) {
                    if (stripos($texto, $variacao) !== false) {
                        $info['curso'] = $curso;
                        error_log("Curso encontrado diretamente na lista: " . $curso . " (variação: " . $variacao . ")");
                        $encontrou_curso = true;
                        break 2;
                    }
                }
            }
        }

        if (!$encontrou_universidade) {
            error_log("Nenhuma universidade encontrada no texto");
            throw new Exception("Universidade não encontrada no documento.");
        }

        if (!$encontrou_curso) {
            error_log("Nenhum curso encontrado no texto");
            throw new Exception("Curso não encontrado no documento.");
        }

        error_log("Informações extraídas com sucesso: " . json_encode($info));
        return $info;
    } catch (Exception $e) {
        error_log("Erro ao extrair informações do certificado: " . $e->getMessage());
        throw new Exception("Erro ao extrair informações do certificado: " . $e->getMessage());
    } finally {
        // Limpar arquivos temporários se existirem
        if (isset($imagem_temp) && file_exists($imagem_temp)) {
            unlink($imagem_temp);
        }
    }
}

// Buscar documentos adicionais
$sql_documentos = "SELECT * FROM documentos_adicionais WHERE funcionario_id = ? ORDER BY data_upload DESC";
$stmt = $conn->prepare($sql_documentos);
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_documentos = $stmt->get_result();
$documentos_adicionais = [];
while ($row = $result_documentos->fetch_assoc()) {
    $documentos_adicionais[] = $row;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meus Documentos - Sistema de Controlo de Efectividade</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        .documento-container {
            transition: all 0.3s ease;
        }
        .documento-container.removing {
            opacity: 0;
            transform: translateX(-20px);
        }
        .alert-success {
            background-color: #d1fae5;
            border-left: 4px solid #059669;
            color: #065f46;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
        .alert-error {
            background-color: #fee2e2;
            border-left: 4px solid #dc2626;
            color: #991b1b;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
        .alert-warning {
            background-color: #fef3c7;
            border-left: 4px solid #d97706;
            color: #92400e;
            padding: 1rem;
            border-radius: 0.375rem;
            margin-bottom: 1rem;
        }
    </style>
    <script>
        async function confirmarExclusao(tipo, nome) {
            const result = await Swal.fire({
                title: 'Confirmar Exclusão',
                html: `Tem certeza que deseja excluir o seu ${tipo}?<br><span class="text-sm text-gray-500">Esta ação não pode ser desfeita.</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#6b7280',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar',
                customClass: {
                    popup: 'rounded-lg',
                    title: 'text-lg font-semibold',
                    htmlContainer: 'text-sm',
                    confirmButton: 'px-4 py-2 rounded-md',
                    cancelButton: 'px-4 py-2 rounded-md'
                }
            });
            return result.isConfirmed;
        }

        // Modificar os formulários para usar async/await
        document.addEventListener('DOMContentLoaded', function() {
            const forms = document.querySelectorAll('form[data-confirm]');
            forms.forEach(form => {
                form.addEventListener('submit', async function(e) {
                    e.preventDefault();
                    const tipo = this.getAttribute('data-confirm');
                    const nome = this.getAttribute('data-nome');
                    
                    if (await confirmarExclusao(tipo, nome)) {
                        this.submit();
                    }
                });
            });
        });

        function adicionarDocumento() {
            const container = document.getElementById('documentos-adicionais');
            const novoDocumento = document.createElement('div');
            novoDocumento.className = 'documento-container bg-white rounded-lg shadow-md p-6 mb-4';
            novoDocumento.innerHTML = `
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Novo Documento</h3>
                    <button type="button" onclick="removerDocumento(this)" class="text-red-500 hover:text-red-600">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </button>
                </div>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Tipo de Documento</label>
                        <select name="tipo_documento[]" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="">Selecione...</option>
                            <option value="Carta de Condução">Carta de Condução</option>
                            <option value="Certificado de Formação">Certificado de Formação</option>
                            <option value="Atestado Médico">Atestado Médico</option>
                            <option value="Declaração de Serviço">Declaração de Serviço</option>
                            <option value="Contrato de Trabalho">Contrato de Trabalho</option>
                            <option value="Outro">Outro</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700">Upload do Documento</label>
                        <input type="file" 
                               name="documento_adicional[]" 
                               accept=".pdf,.jpg,.jpeg,.png"
                               required
                               class="mt-1 block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-full file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-blue-50 file:text-blue-700
                                      hover:file:bg-blue-100">
                    </div>
                    <button type="submit" 
                            class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                        Guardar Documento
                    </button>
                </form>
            `;
            container.appendChild(novoDocumento);
        }

        function removerDocumento(button) {
            const container = button.closest('.documento-container');
            container.classList.add('removing');
            setTimeout(() => {
                container.remove();
            }, 300);
        }
    </script>
</head>
<body class="bg-gray-100">
    <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

    <main class="container mx-auto py-6 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-800">Meu Perfil</h2>
            <div class="flex items-center space-x-4">
                <button onclick="adicionarDocumento()" 
                        class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                    </svg>
                    Adicionar Documento
                </button>
                <a href="perfil.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                    <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    Voltar ao Perfil
                </a>
            </div>
        </div>

        <?php if (isset($mensagem)): ?>
            <div class="<?php echo $tipo_mensagem === 'success' ? 'alert-success' : 'alert-error'; ?>">
                <div class="flex items-center">
                    <?php if ($tipo_mensagem === 'success'): ?>
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
                        </svg>
                    <?php else: ?>
                        <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    <?php endif; ?>
                    <span><?php echo $mensagem; ?></span>
                </div>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Bilhete de Identidade -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Bilhete de Identidade</h3>
                    <?php if ($funcionario['bilhete_identidade']): ?>
                        <form method="POST" class="inline" data-confirm="bilhete de identidade" data-nome="<?php echo htmlspecialchars($funcionario['nome']); ?>">
                            <input type="hidden" name="excluir_bilhete" value="1">
                            <button type="submit" class="text-red-500 hover:text-red-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="bilhete" class="block text-sm font-medium text-gray-700">Upload do Bilhete</label>
                        <input type="file" 
                               id="bilhete" 
                               name="bilhete" 
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="mt-1 block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-full file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-blue-50 file:text-blue-700
                                      hover:file:bg-blue-100">
                        <?php if ($funcionario['bilhete_identidade']): ?>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500">
                                    Último upload: <?php echo date('d/m/Y H:i', strtotime($funcionario['data_upload_bilhete'])); ?>
                                </p>
                                <div class="mt-2 flex items-center space-x-4">
                                    <?php
                                    $extensao = strtolower(pathinfo($funcionario['bilhete_identidade'], PATHINFO_EXTENSION));
                                    if (in_array($extensao, ['jpg', 'jpeg', 'png'])): ?>
                                        <img src="<?php echo htmlspecialchars($funcionario['bilhete_identidade']); ?>" 
                                             alt="Prévia do Bilhete" 
                                             class="w-32 h-32 object-cover rounded-lg shadow-sm cursor-pointer"
                                             onclick="window.open('<?php echo htmlspecialchars($funcionario['bilhete_identidade']); ?>', '_blank')">
                                    <?php else: ?>
                                        <div class="w-32 h-32 bg-gray-100 rounded-lg flex items-center justify-center">
                                            <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <a href="<?php echo htmlspecialchars($funcionario['bilhete_identidade']); ?>" 
                                       download
                                       class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                        </svg>
                                        Baixar Bilhete
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" 
                            class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                        Guardar Bilhete
                    </button>
                </form>
            </div>

            <!-- Certificado de Formação -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Certificado de Formação</h3>
                    <?php if ($funcionario['certificado_curso']): ?>
                        <form method="POST" class="inline" data-confirm="certificado de formação" data-nome="<?php echo htmlspecialchars($funcionario['nome']); ?>">
                            <input type="hidden" name="excluir_certificado" value="1">
                            <button type="submit" class="text-red-500 hover:text-red-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="certificado" class="block text-sm font-medium text-gray-700">Upload do Certificado</label>
                        <input type="file" 
                               id="certificado" 
                               name="certificado" 
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="mt-1 block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-full file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-blue-50 file:text-blue-700
                                      hover:file:bg-blue-100">
                        <?php if ($funcionario['certificado_curso']): ?>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500">
                                    Último upload: <?php echo date('d/m/Y H:i', strtotime($funcionario['data_upload_certificado'])); ?>
                                </p>
                                <div class="mt-2 flex items-center space-x-4">
                                    <?php
                                    $extensao = strtolower(pathinfo($funcionario['certificado_curso'], PATHINFO_EXTENSION));
                                    if (in_array($extensao, ['jpg', 'jpeg', 'png'])): ?>
                                        <img src="<?php echo htmlspecialchars($funcionario['certificado_curso']); ?>" 
                                             alt="Prévia do Certificado" 
                                             class="w-32 h-32 object-cover rounded-lg shadow-sm cursor-pointer"
                                             onclick="window.open('<?php echo htmlspecialchars($funcionario['certificado_curso']); ?>', '_blank')">
                                    <?php else: ?>
                                        <div class="w-32 h-32 bg-gray-100 rounded-lg flex items-center justify-center">
                                            <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <a href="<?php echo htmlspecialchars($funcionario['certificado_curso']); ?>" 
                                       download
                                       class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                        </svg>
                                        Baixar Certificado
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" 
                            class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                        Guardar Certificado
                    </button>
                </form>
            </div>

            <!-- Currículo -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Currículo</h3>
                    <?php if ($funcionario['curriculo']): ?>
                        <form method="POST" class="inline" data-confirm="currículo" data-nome="<?php echo htmlspecialchars($funcionario['nome']); ?>">
                            <input type="hidden" name="excluir_curriculo" value="1">
                            <button type="submit" class="text-red-500 hover:text-red-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="curriculo" class="block text-sm font-medium text-gray-700">Upload do Currículo</label>
                        <input type="file" 
                               id="curriculo" 
                               name="curriculo" 
                               accept=".pdf,.doc,.docx"
                               class="mt-1 block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-full file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-blue-50 file:text-blue-700
                                      hover:file:bg-blue-100">
                        <?php if ($funcionario['curriculo']): ?>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500">
                                    Último upload: <?php echo date('d/m/Y H:i', strtotime($funcionario['data_upload_curriculo'])); ?>
                                </p>
                                <div class="mt-2 flex items-center space-x-4">
                                    <div class="w-32 h-32 bg-gray-100 rounded-lg flex items-center justify-center">
                                        <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                        </svg>
                                    </div>
                                    <a href="<?php echo htmlspecialchars($funcionario['curriculo']); ?>" 
                                       download
                                       class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                        </svg>
                                        Baixar Currículo
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" 
                            class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                        Guardar Currículo
                    </button>
                </form>
            </div>

            <!-- Diploma -->
            <div class="bg-white rounded-lg shadow-md p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-semibold text-gray-800">Diploma</h3>
                    <?php if ($funcionario['diploma']): ?>
                        <form method="POST" class="inline" data-confirm="diploma" data-nome="<?php echo htmlspecialchars($funcionario['nome']); ?>">
                            <input type="hidden" name="excluir_diploma" value="1">
                            <button type="submit" class="text-red-500 hover:text-red-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <form method="POST" enctype="multipart/form-data" class="space-y-4">
                    <div>
                        <label for="diploma" class="block text-sm font-medium text-gray-700">Upload do Diploma</label>
                        <input type="file" 
                               id="diploma" 
                               name="diploma" 
                               accept=".pdf,.jpg,.jpeg,.png"
                               class="mt-1 block w-full text-sm text-gray-500
                                      file:mr-4 file:py-2 file:px-4
                                      file:rounded-full file:border-0
                                      file:text-sm file:font-semibold
                                      file:bg-blue-50 file:text-blue-700
                                      hover:file:bg-blue-100">
                        <?php if ($funcionario['diploma']): ?>
                            <div class="mt-2">
                                <p class="text-sm text-gray-500">
                                    Último upload: <?php echo date('d/m/Y H:i', strtotime($funcionario['data_upload_diploma'])); ?>
                                </p>
                                <div class="mt-2 flex items-center space-x-4">
                                    <?php
                                    $extensao = strtolower(pathinfo($funcionario['diploma'], PATHINFO_EXTENSION));
                                    if (in_array($extensao, ['jpg', 'jpeg', 'png'])): ?>
                                        <img src="<?php echo htmlspecialchars($funcionario['diploma']); ?>" 
                                             alt="Prévia do Diploma" 
                                             class="w-32 h-32 object-cover rounded-lg shadow-sm cursor-pointer"
                                             onclick="window.open('<?php echo htmlspecialchars($funcionario['diploma']); ?>', '_blank')">
                                    <?php else: ?>
                                        <div class="w-32 h-32 bg-gray-100 rounded-lg flex items-center justify-center">
                                            <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                            </svg>
                                        </div>
                                    <?php endif; ?>
                                    <a href="<?php echo htmlspecialchars($funcionario['diploma']); ?>" 
                                       download
                                       class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                        <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                        </svg>
                                        Baixar Diploma
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                    <button type="submit" 
                            class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                        Guardar Diploma
                    </button>
                </form>
            </div>
        </div>

        <!-- Container para documentos adicionais -->
        <div id="documentos-adicionais" class="mt-6 grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Campos dinâmicos de novos documentos serão inseridos aqui pelo JS -->
            <?php foreach ($documentos_adicionais as $doc): ?>
                <div class="documento-container bg-white rounded-lg shadow-md p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-semibold text-gray-800"><?php echo htmlspecialchars($doc['tipo_documento']); ?></h3>
                        <form method="POST" class="inline" data-confirm="este documento" data-nome="<?php echo htmlspecialchars($doc['tipo_documento']); ?>">
                            <input type="hidden" name="excluir_documento" value="<?php echo $doc['id']; ?>">
                            <button type="submit" class="text-red-500 hover:text-red-600">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                                </svg>
                            </button>
                        </form>
                    </div>
                    <div class="mt-2">
                        <p class="text-sm text-gray-500">
                            Upload: <?php echo date('d/m/Y H:i', strtotime($doc['data_upload'])); ?>
                        </p>
                        <div class="mt-2 flex items-center space-x-4">
                            <?php
                            $extensao = strtolower(pathinfo($doc['caminho_arquivo'], PATHINFO_EXTENSION));
                            if (in_array($extensao, ['jpg', 'jpeg', 'png'])): ?>
                                <img src="<?php echo htmlspecialchars($doc['caminho_arquivo']); ?>" 
                                     alt="Prévia do Documento" 
                                     class="w-32 h-32 object-cover rounded-lg shadow-sm cursor-pointer"
                                     onclick="window.open('<?php echo htmlspecialchars($doc['caminho_arquivo']); ?>', '_blank')">
                            <?php else: ?>
                                <div class="w-32 h-32 bg-gray-100 rounded-lg flex items-center justify-center">
                                    <svg class="w-12 h-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                            <a href="<?php echo htmlspecialchars($doc['caminho_arquivo']); ?>" 
                               download
                               class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path>
                                </svg>
                                Baixar Documento
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </main>

    <footer class="bg-gray-800 text-white py-4 mt-8">
        <div class="container mx-auto px-4 text-center">
            <p>© <?php echo date('Y'); ?> FAS Namibe. Todos os direitos reservados.</p>
        </div>
    </footer>
</body>
</html>
<?php
$conn->close();
?> 
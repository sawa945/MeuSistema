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
$conn->set_charset("utf8mb4");

// Verifica a conexão
if ($conn->connect_error) {
    die("Falha na conexão: " . $conn->connect_error);
}

// Buscar informações do funcionário
$funcionario_id = $_SESSION["funcionario_id"];
$sql_funcionario = "SELECT id, nome, email, funcao, foto, universidade, curso, data_nascimento, bilhete_identidade, certificado_curso, data_upload_bilhete, data_upload_certificado FROM funcionarios WHERE id = ?";
$stmt = $conn->prepare($sql_funcionario);
if (!$stmt) {
    die("Erro na preparação da query: " . $conn->error);
}
$stmt->bind_param("i", $funcionario_id);
$stmt->execute();
$result_funcionario = $stmt->get_result();
$funcionario = $result_funcionario->fetch_assoc();

// Processar upload de foto
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["foto"])) {
    $foto = $_FILES["foto"];
    $erro = null;
    
    // Verificar se é uma imagem válida
    $tipos_permitidos = ['image/jpeg', 'image/jpg', 'image/png'];
    if (!in_array($foto['type'], $tipos_permitidos)) {
        $erro = "Tipo de arquivo não permitido. Use apenas JPG, JPEG ou PNG.";
    }
    
    // Verificar tamanho (máximo 5MB)
    if ($foto['size'] > 5 * 1024 * 1024) {
        $erro = "O arquivo é muito grande. Tamanho máximo permitido: 5MB.";
    }
    
    if (!$erro) {
        // Criar diretório se não existir
        if (!file_exists('uploads/fotos')) {
            mkdir('uploads/fotos', 0777, true);
        }
        
        // Gerar nome único para o arquivo
        $extensao = pathinfo($foto['name'], PATHINFO_EXTENSION);
        $nome_arquivo = $funcionario_id . '_' . time() . '.' . $extensao;
        $caminho_arquivo = 'uploads/fotos/' . $nome_arquivo;
        
        if (move_uploaded_file($foto['tmp_name'], $caminho_arquivo)) {
            // Atualizar caminho da foto no banco de dados
            $sql_atualizar = "UPDATE funcionarios SET foto = ? WHERE id = ?";
            $stmt = $conn->prepare($sql_atualizar);
            $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
            
            if ($stmt->execute()) {
                $mensagem = "Foto atualizada com sucesso!";
                $tipo_mensagem = "success";
                $funcionario['foto'] = $caminho_arquivo;
            } else {
                $mensagem = "Erro ao atualizar foto no banco de dados.";
                $tipo_mensagem = "error";
            }
        } else {
            $mensagem = "Erro ao fazer upload da foto.";
            $tipo_mensagem = "error";
        }
    } else {
        $mensagem = $erro;
        $tipo_mensagem = "error";
    }
}

// Processar atualização de senha
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["senha_atual"])) {
    $senha_atual = $_POST["senha_atual"];
    $nova_senha = $_POST["nova_senha"];
    $confirmar_senha = $_POST["confirmar_senha"];

    // Verificar senha atual
    $sql = "SELECT senha FROM funcionarios WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $funcionario_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $dados = $result->fetch_assoc();

    if (password_verify($senha_atual, $dados['senha'])) {
        if ($nova_senha === $confirmar_senha) {
            $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $sql = "UPDATE funcionarios SET senha = ? WHERE id = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("si", $senha_hash, $funcionario_id);
            
            if ($stmt->execute()) {
                $mensagem = "Senha atualizada com sucesso!";
                $tipo_mensagem = "success";
            } else {
                $mensagem = "Erro ao atualizar senha: " . $stmt->error;
                $tipo_mensagem = "error";
            }
        } else {
            $mensagem = "As senhas não coincidem.";
            $tipo_mensagem = "error";
        }
    } else {
        $mensagem = "Senha atual incorreta.";
        $tipo_mensagem = "error";
    }
}

// Processar atualização de informações pessoais
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["atualizar_info"])) {
    $nome = $_POST["nome"];
    $email = $_POST["email"];
    $funcao = $_POST["funcao"];
    $universidade = $_POST["universidade"];
    $curso = $_POST["curso"];
    $data_nascimento = $_POST["data_nascimento"];

    // Verificar se o email já existe para outro funcionário
    $sql_check = "SELECT id FROM funcionarios WHERE email = ? AND id != ?";
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("si", $email, $funcionario_id);
    $stmt->execute();
    $result_check = $stmt->get_result();

    if ($result_check->num_rows > 0) {
        $mensagem = "Este email já está sendo usado por outro funcionário.";
        $tipo_mensagem = "error";
    } else {
        $sql = "UPDATE funcionarios SET nome = ?, email = ?, funcao = ?, universidade = ?, curso = ?, data_nascimento = ? WHERE id = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ssssssi", $nome, $email, $funcao, $universidade, $curso, $data_nascimento, $funcionario_id);
        
        if ($stmt->execute()) {
            $mensagem = "Informações atualizadas com sucesso!";
            $tipo_mensagem = "success";
            // Atualizar as informações na sessão
            $_SESSION["funcionario_nome"] = $nome;
            $_SESSION["funcionario_funcao"] = $funcao;
            // Atualizar as informações do funcionário
            $funcionario['nome'] = $nome;
            $funcionario['email'] = $email;
            $funcionario['funcao'] = $funcao;
            $funcionario['universidade'] = $universidade;
            $funcionario['curso'] = $curso;
            $funcionario['data_nascimento'] = $data_nascimento;
        } else {
            $mensagem = "Erro ao atualizar informações: " . $stmt->error;
            $tipo_mensagem = "error";
        }
    }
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

// Processar upload de documentos
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["bilhete"]) || isset($_FILES["certificado"])) {
    $erro = null;
    $mensagem = ""; // Inicializar a variável mensagem
    
    // Criar diretório se não existir
    if (!file_exists('uploads/documentos')) {
        mkdir('uploads/documentos', 0777, true);
    }

    // Testar OCR
    try {
        error_log("Iniciando verificação do Tesseract OCR...");
        verificarTesseract();
        $mensagem = "Tesseract OCR está funcionando corretamente!";
        $tipo_mensagem = "success";
        error_log("Tesseract OCR verificado com sucesso!");
    } catch (Exception $e) {
        error_log("Erro na verificação do Tesseract OCR: " . $e->getMessage());
        $mensagem = "Erro no Tesseract OCR: " . $e->getMessage();
        $tipo_mensagem = "error";
    }

    // Processar Bilhete de Identidade
    if (isset($_FILES["bilhete"]) && $_FILES["bilhete"]["error"] == 0) {
        error_log("Iniciando processamento do bilhete de identidade...");
        $bilhete = $_FILES["bilhete"];
        $tipos_permitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        
        if (!in_array($bilhete['type'], $tipos_permitidos)) {
            $erro = "Tipo de arquivo não permitido para o bilhete. Use apenas PDF, JPG, JPEG ou PNG.";
            error_log("Erro: " . $erro);
        } elseif ($bilhete['size'] > 5 * 1024 * 1024) {
            $erro = "O bilhete é muito grande. Tamanho máximo permitido: 5MB.";
            error_log("Erro: " . $erro);
        } else {
            $extensao = pathinfo($bilhete['name'], PATHINFO_EXTENSION);
            $nome_arquivo = $funcionario_id . '_bilhete_' . time() . '.' . $extensao;
            $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
            
            error_log("Tentando mover arquivo para: " . $caminho_arquivo);
            if (move_uploaded_file($bilhete['tmp_name'], $caminho_arquivo)) {
                try {
                    error_log("Arquivo movido com sucesso. Tipo: " . $bilhete['type']);
                    // Se for PDF, converter para imagem
                    if ($bilhete['type'] === 'application/pdf') {
                        error_log("Convertendo PDF para imagem...");
                        $imagem_temp = converterPDFParaImagem($caminho_arquivo);
                        error_log("PDF convertido para imagem: " . $imagem_temp);
                        if (!file_exists($imagem_temp)) {
                            throw new Exception("Falha ao converter PDF em imagem.");
                        }
                        
                        // Testar OCR na imagem convertida
                        error_log("Testando OCR na imagem convertida...");
                        $output = [];
                        $return_var = 0;
                        $command = "tesseract \"$imagem_temp\" stdout -l por --psm 6 --oem 3";
                        error_log("Executando comando OCR: " . $command);
                        exec($command, $output, $return_var);
                        
                        if ($return_var !== 0) {
                            throw new Exception("Erro no OCR: " . implode("\n", $output));
                        }
                        
                        $texto_extraido = implode(' ', $output);
                        error_log("Texto extraído do bilhete: " . substr($texto_extraido, 0, 200) . "...");
                        
                        $data_nascimento = extrairDataNascimento($imagem_temp);
                        error_log("Data de nascimento extraída: " . ($data_nascimento ? $data_nascimento : "não encontrada"));
                        unlink($imagem_temp); // Remover arquivo temporário
                    } else {
                        error_log("Processando imagem direta...");
                        $data_nascimento = extrairDataNascimento($caminho_arquivo);
                        error_log("Data de nascimento extraída: " . ($data_nascimento ? $data_nascimento : "não encontrada"));
                    }
                    
                    if ($data_nascimento) {
                        error_log("Atualizando banco de dados com data de nascimento...");
                        $sql = "UPDATE funcionarios SET bilhete_identidade = ?, data_upload_bilhete = NOW(), data_nascimento = ? WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("ssi", $caminho_arquivo, $data_nascimento, $funcionario_id);
                    } else {
                        error_log("Atualizando banco de dados sem data de nascimento...");
                        $sql = "UPDATE funcionarios SET bilhete_identidade = ?, data_upload_bilhete = NOW() WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
                    }
                    
                    if ($stmt->execute()) {
                        $mensagem .= "\nBilhete de identidade atualizado com sucesso!" . ($data_nascimento ? " Data de nascimento extraída: " . date('d/m/Y', strtotime($data_nascimento)) : "");
                        $tipo_mensagem = "success";
                        if ($data_nascimento) {
                            $funcionario['data_nascimento'] = $data_nascimento;
                        }
                        error_log("Banco de dados atualizado com sucesso!");
                    } else {
                        $mensagem .= "\nErro ao atualizar bilhete: " . $stmt->error;
                        $tipo_mensagem = "error";
                        error_log("Erro ao atualizar banco de dados: " . $stmt->error);
                    }
                } catch (Exception $e) {
                    $mensagem .= "\nErro ao processar bilhete: " . $e->getMessage();
                    $tipo_mensagem = "error";
                    error_log("Erro no processamento do bilhete: " . $e->getMessage());
                }
            } else {
                error_log("Erro ao mover arquivo para: " . $caminho_arquivo);
            }
        }
    }

    // Processar Certificado
    if (isset($_FILES["certificado"]) && $_FILES["certificado"]["error"] == 0) {
        error_log("Iniciando processamento do certificado...");
        $certificado = $_FILES["certificado"];
        $tipos_permitidos = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png'];
        
        if (!in_array($certificado['type'], $tipos_permitidos)) {
            $erro = "Tipo de arquivo não permitido para o certificado. Use apenas PDF, JPG, JPEG ou PNG.";
            error_log("Erro: " . $erro);
        } elseif ($certificado['size'] > 5 * 1024 * 1024) {
            $erro = "O certificado é muito grande. Tamanho máximo permitido: 5MB.";
            error_log("Erro: " . $erro);
        } else {
            $extensao = pathinfo($certificado['name'], PATHINFO_EXTENSION);
            $nome_arquivo = $funcionario_id . '_certificado_' . time() . '.' . $extensao;
            $caminho_arquivo = 'uploads/documentos/' . $nome_arquivo;
            
            error_log("Tentando mover arquivo para: " . $caminho_arquivo);
            if (move_uploaded_file($certificado['tmp_name'], $caminho_arquivo)) {
                try {
                    error_log("Arquivo movido com sucesso. Tipo: " . $certificado['type']);
                    // Se for PDF, converter para imagem
                    if ($certificado['type'] === 'application/pdf') {
                        error_log("Convertendo PDF para imagem...");
                        $imagem_temp = converterPDFParaImagem($caminho_arquivo);
                        error_log("PDF convertido para imagem: " . $imagem_temp);
                        if (!file_exists($imagem_temp)) {
                            throw new Exception("Falha ao converter PDF em imagem.");
                        }
                        $info_certificado = extrairInfoCertificado($imagem_temp);
                        error_log("Informações extraídas do certificado: " . json_encode($info_certificado));
                        unlink($imagem_temp); // Remover arquivo temporário
                    } else {
                        error_log("Processando imagem direta...");
                        $info_certificado = extrairInfoCertificado($caminho_arquivo);
                        error_log("Informações extraídas do certificado: " . json_encode($info_certificado));
                    }
                    
                    if ($info_certificado && ($info_certificado['universidade'] || $info_certificado['curso'])) {
                        error_log("Atualizando banco de dados com informações do certificado...");
                        $sql = "UPDATE funcionarios SET certificado_curso = ?, data_upload_certificado = NOW(), universidade = ?, curso = ? WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("sssi", $caminho_arquivo, $info_certificado['universidade'], $info_certificado['curso'], $funcionario_id);
                    } else {
                        error_log("Atualizando banco de dados sem informações do certificado...");
                        $sql = "UPDATE funcionarios SET certificado_curso = ?, data_upload_certificado = NOW() WHERE id = ?";
                        $stmt = $conn->prepare($sql);
                        $stmt->bind_param("si", $caminho_arquivo, $funcionario_id);
                    }
                    
                    if ($stmt->execute()) {
                        $mensagem = "Certificado atualizado com sucesso!";
                        if ($info_certificado) {
                            if ($info_certificado['universidade']) {
                                $mensagem .= " Universidade extraída: " . $info_certificado['universidade'];
                            }
                            if ($info_certificado['curso']) {
                                $mensagem .= " Curso extraído: " . $info_certificado['curso'];
                            }
                        }
                        $tipo_mensagem = "success";
                        if ($info_certificado) {
                            $funcionario['universidade'] = $info_certificado['universidade'];
                            $funcionario['curso'] = $info_certificado['curso'];
                        }
                        error_log("Banco de dados atualizado com sucesso!");
                    } else {
                        $mensagem = "Erro ao atualizar certificado: " . $stmt->error;
                        $tipo_mensagem = "error";
                        error_log("Erro ao atualizar banco de dados: " . $stmt->error);
                    }
                } catch (Exception $e) {
                    $mensagem = "Erro ao processar certificado: " . $e->getMessage();
                    $tipo_mensagem = "error";
                    error_log("Erro no processamento do certificado: " . $e->getMessage());
                }
            } else {
                error_log("Erro ao mover arquivo para: " . $caminho_arquivo);
            }
        }
    }
}

// Verificar se o Tesseract está instalado
function verificarTesseract() {
    exec('tesseract --version', $output, $return_var);
    if ($return_var !== 0) {
        throw new Exception("Tesseract OCR não está instalado. Por favor, instale-o para extrair texto das imagens.");
    }
    return true;
}

function extrairDataNascimento($caminho_arquivo) {
    try {
        verificarTesseract();
        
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
        exec($command, $output, $return_var);
        
        // Remover arquivo temporário
        unlink($temp_file);

        if ($return_var !== 0) {
            throw new Exception("Erro ao executar OCR: " . implode("\n", $output));
        }

        // Procurar por padrões de data no texto
        $texto = implode(' ', $output);
        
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
                    return $data->format('Y-m-d');
                }
            }
        }

        throw new Exception("Data de nascimento não encontrada no documento.");
    } catch (Exception $e) {
        throw new Exception("Erro ao extrair data de nascimento: " . $e->getMessage());
    }
}

function extrairInfoCertificado($caminho_arquivo) {
    try {
        verificarTesseract();
        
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
        exec($command, $output, $return_var);
        
        // Remover arquivo temporário
        unlink($temp_file);

        if ($return_var !== 0) {
            throw new Exception("Erro ao executar OCR: " . implode("\n", $output));
        }

        // Procurar por informações no texto
        $texto = implode(' ', $output);
        
        // Lista de universidades comuns em Angola
        $universidades = [
            'Universidade Agostinho Neto',
            'Universidade Católica de Angola',
            'Universidade Lusíada de Angola',
            'Universidade Metodista de Angola',
            'Universidade Privada de Angola',
            'Universidade Independente de Angola',
            'Universidade Óscar Ribas',
            'Universidade Jean Piaget de Angola',
            'Universidade Técnica de Angola',
            'Universidade Gregório Semedo',
            'Universidade Mandume Ya Ndemufayo',
            'Universidade José Eduardo dos Santos',
            'Universidade Lueji A\'Nkonde',
            'Universidade Kimpa Vita',
            'Universidade 11 de Novembro'
        ];

        // Lista de cursos comuns
        $cursos = [
            'Engenharia Informática',
            'Engenharia Civil',
            'Engenharia Mecânica',
            'Engenharia Electrotécnica',
            'Medicina',
            'Direito',
            'Economia',
            'Gestão',
            'Contabilidade',
            'Administração',
            'Psicologia',
            'Sociologia',
            'Comunicação Social',
            'Arquitetura',
            'Enfermagem',
            'Engenharia Química',
            'Engenharia de Minas',
            'Engenharia Geológica',
            'Engenharia Agronómica',
            'Engenharia Florestal',
            'Engenharia Ambiental',
            'Engenharia de Petróleos',
            'Engenharia de Alimentos',
            'Engenharia Industrial',
            'Engenharia de Produção',
            'Engenharia de Sistemas',
            'Engenharia de Telecomunicações',
            'Engenharia de Computação',
            'Engenharia de Software',
            'Engenharia de Redes',
            'Engenharia de Dados',
            'Engenharia de Segurança',
            'Engenharia de Automação',
            'Engenharia de Controle',
            'Engenharia de Instrumentação',
            'Engenharia de Manutenção',
            'Engenharia de Materiais',
            'Engenharia de Processos',
            'Engenharia de Qualidade',
            'Engenharia de Segurança do Trabalho'
        ];

        $info = [
            'universidade' => null,
            'curso' => null
        ];

        // Procurar por universidade
        foreach ($universidades as $universidade) {
            if (stripos($texto, $universidade) !== false) {
                $info['universidade'] = $universidade;
                break;
            }
        }

        // Procurar por curso
        foreach ($cursos as $curso) {
            if (stripos($texto, $curso) !== false) {
                $info['curso'] = $curso;
                break;
            }
        }

        if (!$info['universidade'] && !$info['curso']) {
            throw new Exception("Universidade e curso não encontrados no documento.");
        }

        return $info;
    } catch (Exception $e) {
        throw new Exception("Erro ao extrair informações do certificado: " . $e->getMessage());
    }
}

// Função para calcular idade
function calcularIdade($data_nascimento) {
    if (empty($data_nascimento)) return '';
    $hoje = new DateTime();
    $nascimento = new DateTime($data_nascimento);
    $idade = $hoje->diff($nascimento);
    return $idade->y;
}
?>

<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meu Perfil - GEREFASN 1.0</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        body {
            font-family: 'Poppins', sans-serif;
        }
        .foto-perfil {
            width: 200px;
            height: 200px;
            object-fit: cover;
            border-radius: 50%;
        }
    </style>
    <script>
        function calcularIdade() {
            const dataNascimento = document.getElementById('data_nascimento').value;
            if (dataNascimento) {
                const hoje = new Date();
                const nascimento = new Date(dataNascimento);
                const idade = hoje.getFullYear() - nascimento.getFullYear();
                const mesAtual = hoje.getMonth();
                const mesNascimento = nascimento.getMonth();
                
                if (mesAtual < mesNascimento || (mesAtual === mesNascimento && hoje.getDate() < nascimento.getDate())) {
                    idade--;
                }
                
                document.getElementById('idade').textContent = idade + ' anos';
            } else {
                document.getElementById('idade').textContent = '';
            }
        }
    </script>
</head>
<body class="bg-gray-100">
    <?php require_once 'header.php'; mostrarHeader('funcionario'); ?>

    <main class="container mx-auto py-6 px-4">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-semibold text-gray-800">Meu Perfil</h2>
            <a href="documentos.php" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500">
                <svg class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                </svg>
                Gerenciar Documentos
            </a>
        </div>
        
         <?php if (isset($mensagem)): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    title: "<?php echo $tipo_mensagem === 'success' ? 'Sucesso!' : 'Erro!'; ?>",
                    text: "<?php echo $mensagem; ?>",
                    icon: "<?php echo $tipo_mensagem === 'success' ? 'success' : 'error'; ?>",
                    timer: 2000,
                    showConfirmButton: false,
                    timerProgressBar: true,
                    // Customização para combinar com o seu sistema (Poppins + Cores)
                    fontFamily: 'Poppins, sans-serif',
                    confirmButtonColor: '#4f46e5', 
                    borderRadius: '15px'
                });
            });
        </script>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Informações Pessoais</h3>
                
                <form method="POST" class="space-y-4">
                    <div>
                        <label for="nome" class="block text-sm font-medium text-gray-700">Nome</label>
                        <input type="text" 
                               id="nome" 
                               name="nome" 
                               value="<?php echo htmlspecialchars($funcionario['nome']); ?>"
                               required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-gray-700">Email</label>
                        <input type="email" 
                               id="email" 
                               name="email" 
                               value="<?php echo htmlspecialchars($funcionario['email']); ?>"
                               required
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="funcao" class="block text-sm font-medium text-gray-700">Função</label>
                        <select id="funcao" 
                                name="funcao" 
                                required
                                class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <option value="Directora Provincial" <?php echo $funcionario['funcao'] === 'Directora Provincial' ? 'selected' : ''; ?>>Directora Provincial</option>
                            <option value="Assistente de Desenvolvimento Local" <?php echo $funcionario['funcao'] === 'Assistente de Desenvolvimento Local' ? 'selected' : ''; ?>>Assistente de Desenvolvimento Local</option>
                            <option value="Assistente de Dados" <?php echo $funcionario['funcao'] === 'Assistente de Dados' ? 'selected' : ''; ?>>Assistente de Dados</option>
                            <option value="Motorista" <?php echo $funcionario['funcao'] === 'Motorista' ? 'selected' : ''; ?>>Motorista</option>
                            <option value="Assistente de Finanças" <?php echo $funcionario['funcao'] === 'Assistente de Finanças' ? 'selected' : ''; ?>>Assistente de Finanças</option>
                            <option value="Recepcionista" <?php echo $funcionario['funcao'] === 'Recepcionista' ? 'selected' : ''; ?>>Recepcionista</option>
                            <option value="Estagiário(a)" <?php echo $funcionario['funcao'] === 'Estagiário(a)' ? 'selected' : ''; ?>>Estagiário(a)</option>
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="data_nascimento" class="block text-sm font-medium text-gray-700">Data de Nascimento</label>
                            <input type="date" 
                                   id="data_nascimento" 
                                   name="data_nascimento" 
                                   value="<?php echo htmlspecialchars($funcionario['data_nascimento'] ?? ''); ?>"
                                   onchange="calcularIdade()"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700">Idade</label>
                            <p id="idade" class="mt-1 text-gray-900">
                                <?php echo calcularIdade($funcionario['data_nascimento'] ?? ''); ?>
                            </p>
                        </div>
                    </div>

                    <div>
                        <label for="universidade" class="block text-sm font-medium text-gray-700">Universidade</label>
                        <input type="text" 
                               id="universidade" 
                               name="universidade" 
                               value="<?php echo htmlspecialchars($funcionario['universidade'] ?? ''); ?>"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>
                    <div>
                        <label for="curso" class="block text-sm font-medium text-gray-700">Curso</label>
                        <input type="text" 
                               id="curso" 
                               name="curso" 
                               value="<?php echo htmlspecialchars($funcionario['curso'] ?? ''); ?>"
                               class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                    </div>

                    <button type="submit" 
                            name="atualizar_info"
                            class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                        Actualizar Informações
                    </button>
                </form>

                <div class="mt-8 pt-8 border-t border-gray-200">
                    <h4 class="text-lg font-semibold text-gray-800 mb-4">Alterar Senha</h4>
                    <form method="POST" class="space-y-4">
                        <div>
                            <label for="senha_atual" class="block text-sm font-medium text-gray-700">Senha Atual</label>
                            <input type="password" 
                                   id="senha_atual" 
                                   name="senha_atual" 
                                   required
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <div>
                            <label for="nova_senha" class="block text-sm font-medium text-gray-700">Nova Senha</label>
                            <input type="password" 
                                   id="nova_senha" 
                                   name="nova_senha" 
                                   required
                                   minlength="6"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                            <p class="mt-1 text-sm text-gray-500">A senha deve ter no mínimo 8 caracteres</p>
                        </div>
                        <div>
                            <label for="confirmar_senha" class="block text-sm font-medium text-gray-700">Confirmar Nova Senha</label>
                            <input type="password" 
                                   id="confirmar_senha" 
                                   name="confirmar_senha" 
                                   required
                                   minlength="6"
                                   class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500">
                        </div>
                        <button type="submit" 
                                class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                            Alterar Senha
                        </button>
                    </form>
                </div>
            </div>

            <div class="bg-white rounded-lg shadow-md p-6">
                <h3 class="text-lg font-semibold text-gray-800 mb-4">Foto de Perfil</h3>
                <div class="flex flex-col items-center space-y-4">
                    <img src="<?php echo $funcionario['foto'] ? htmlspecialchars($funcionario['foto']) : 'imagens/default-avatar.png'; ?>" 
                         alt="Foto de perfil" 
                         class="foto-perfil">
                    
                    <form method="POST" enctype="multipart/form-data" class="w-full">
                        <div class="space-y-4">
                            <div>
                                <label for="foto" class="block text-sm font-medium text-gray-700">Actualizar foto</label>
                                <input type="file" 
                                       id="foto" 
                                       name="foto" 
                                       accept="image/jpeg,image/jpg,image/png"
                                       class="mt-1 block w-full text-sm text-gray-500
                                              file:mr-4 file:py-2 file:px-4
                                              file:rounded-full file:border-0
                                              file:text-sm file:font-semibold
                                              file:bg-blue-50 file:text-blue-700
                                              hover:file:bg-blue-100">
                            </div>
                            <button type="submit" 
                                    class="w-full bg-blue-500 text-white py-2 px-4 rounded hover:bg-blue-600 transition duration-300">
                                Actualizar Foto
                            </button>
                            
                           <div class="group relative bg-white p-6 rounded-2xl shadow-sm border border-gray-100 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 overflow-hidden">
                            <div class="absolute -right-4 -top-4 w-24 h-24 bg-blue-50 rounded-full opacity-50 group-hover:scale-150 transition-transform duration-500"></div>

                            <div class="relative flex items-start justify-between">
                                <div>
                                    <div class="flex items-center space-x-2 mb-1">
                                        <span class="flex h-2 w-2 rounded-full bg-blue-600"></span>
                                        <p class="text-xs font-bold text-blue-600 uppercase tracking-wider">Gestão de Tempo</p>
                                    </div>
                                    <h3 class="text-xl font-extrabold text-gray-800">Ausências e Férias</h3>
                                    <p class="text-sm text-gray-500 mt-2 max-w-[180px]">Faça as suas solicitações de forma digital.</p>
                                </div>

                                <div class="bg-gradient-to-br from-blue-500 to-blue-700 p-4 rounded-xl shadow-lg shadow-blue-200">
                                    <i class="fas fa-calendar-check text-white text-2xl"></i>
                                </div>
                            </div>

                            <div class="relative mt-6 pt-4 border-t border-gray-50 flex justify-between items-center">
                                <a href="solicitar_ausencia.php" class="inline-flex items-center text-sm font-bold text-blue-700 hover:text-blue-900 group">
                                    Solicitar agora
                                    <span class="ml-2 flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 group-hover:bg-blue-600 group-hover:text-white transition-colors duration-200">
                                        <i class="fas fa-arrow-right text-[10px]"></i>
                                    </span>
                                </a>
                            </div>
                        </div>

                            
                        </div>
                    </form>
                </div>
            </div>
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
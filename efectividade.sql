-- Active: 1747598550276@@127.0.0.1@3306@efectividade
create database efectividade;
DROP TABLE IF EXISTS efectividade.funcionarios;
CREATE TABLE IF NOT EXISTS efectividade.funcionarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    funcao VARCHAR(100) NOT NULL,
    data_nascimento DATE,
    foto VARCHAR(255),
    status ENUM('ativo', 'inativo') DEFAULT 'ativo',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS efectividade.administradores (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    funcao VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS departamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL UNIQUE,
    responsavel_id INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (responsavel_id) REFERENCES funcionarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS registros_ponto (
    id INT AUTO_INCREMENT PRIMARY KEY,
    funcionario_id INT NOT NULL,
    datahora DATETIME NOT NULL,
    situacao VARCHAR(50) NOT NULL,
    latitude DECIMAL(10,8) NULL,
    longitude DECIMAL(11,8) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS feriados_ausencias (
    id INT AUTO_INCREMENT PRIMARY KEY,
    data_inicio DATE NOT NULL,
    data_fim DATE NOT NULL,
    tipo ENUM('feriado', 'ferias', 'licenca', 'ausencia_justificada') NOT NULL,
    descricao VARCHAR(255) NOT NULL,
    funcionario_id INT NULL, -- NULL para feriados gerais
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS logs_sistema (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NULL,
    tipo_usuario ENUM('admin', 'funcionario') NULL,
    acao VARCHAR(255) NOT NULL,
    detalhes TEXT NULL,
    ip_address VARCHAR(45) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES funcionarios(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS notificacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tipo ENUM('aniversario', 'aniversario_proximo') NOT NULL,
    mensagem TEXT NOT NULL,
    funcionario_id INT NOT NULL,
    lida BOOLEAN DEFAULT FALSE,
    data_criacao TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS documentos_adicionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    funcionario_id INT NOT NULL,
    tipo_documento ENUM('certificado', 'diploma', 'contrato', 'outro') NOT NULL,
    nome_arquivo VARCHAR(255) NOT NULL,
    caminho_arquivo VARCHAR(255) NOT NULL,
    data_upload TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    data_expiracao DATE NULL,
    observacoes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS recuperacao_senha (
    id INT AUTO_INCREMENT PRIMARY KEY,
    funcionario_id INT NOT NULL,
    token VARCHAR(255) NOT NULL UNIQUE,
    data_expiracao DATETIME NOT NULL,
    utilizado BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Índices para tabela registros_ponto
CREATE INDEX idx_registros_funcionario ON registros_ponto(funcionario_id);
CREATE INDEX idx_registros_data ON registros_ponto(datahora);
CREATE INDEX idx_registros_situacao ON registros_ponto(situacao);

-- Índices para tabela funcionarios
CREATE INDEX idx_funcionarios_email ON funcionarios(email);
CREATE INDEX idx_funcionarios_status ON funcionarios(status);

-- Índices para tabela documentos_adicionais
CREATE INDEX idx_documentos_funcionario ON documentos_adicionais(funcionario_id);
CREATE INDEX idx_documentos_tipo ON documentos_adicionais(tipo_documento);

-- Índices para tabela recuperacao_senha
CREATE INDEX idx_recuperacao_token ON recuperacao_senha(token);
CREATE INDEX idx_recuperacao_funcionario ON recuperacao_senha(funcionario_id);

 Inserir um novo administrador com senha: admin123
INSERT INTO administradores (email, senha) 
VALUES ('admin@fasgmail.com', '123456');

INSERT INTO funcionarios (nome, senha, email, funcao) 
VALUES ('', '', '');

-- Verificar a estrutura da tabela funcionarios
DESCRIBE funcionarios;

-- Verificar a estrutura da tabela registros_ponto
DESCRIBE registros_ponto;

-- Verificar se há funcionários cadastrados
SELECT * FROM funcionarios;

-- Execute este comando no phpMyAdmin para ver a estrutura atual
SHOW CREATE TABLE registros_ponto;

-- Primeiro, fazer backup dos dados existentes (se necessário)
CREATE TABLE backup_registros_ponto AS SELECT * FROM registros_ponto;

CREATE TABLE IF NOT EXISTS dados_biometricos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    funcionario_id INT NOT NULL,
    tipo ENUM('facial', 'digital') NOT NULL,
    dados_biometricos LONGBLOB NOT NULL,
    ativo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

ALTER TABLE notificacoes
ADD COLUMN aniversariante_id INT NULL AFTER funcionario_id,
ADD FOREIGN KEY (aniversariante_id) REFERENCES funcionarios(id); 
ALTER TABLE notificacoes
ADD COLUMN data_expiracao DATETIME NULL AFTER data_criacao; 


ALTER TABLE registros_ponto
ADD CONSTRAINT fk_funcionario
FOREIGN KEY (funcionario_id) REFERENCES funcionarios(id)
ON DELETE CASCADE;
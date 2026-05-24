# siips
Desenvolvimento do Sistema de Controlo de Efectividade do FAS Namibe

Modulo básico de segurança conteplado

#![Logotipo do FAS](https://fasangola.com/wp-content/uploads/2025/01/cropped-FAS_2-32x32.png)

O **O GEREFASN 1.0** é um sistema de gestão interna dos funcionários e colaboradores do FAS-NAMIBE, desenvolvido para apoiar o **FAS - Instituto de Desenvolvimento Local do Namibe** na gestão eficiente do controlo da efectividade dos funcionários do FAS-Namibe**. Este programa é uma iniciativa do Governo de Angola, com o objetivo de promover a inclusão social e econômica, especialmente para famílias em situação de vulnerabilidade.

## Acesso restrito

Este projeto é de **uso exclusivo do assistente de dados do fas Namibe e dos colaboradores da instituição** e está restrito a operações internas para fins de gestão e controle dos funcionários do FAS-Namibe **Programa Kwenda**. O código-fonte e a documentação associada são confidenciais e não devem ser compartilhados ou distribuídos para uso externo sem permissão expressa da administração do FAS.

## Funcionalidades principais

- **Gestão de Segurança:**
- - **Cadastramento de funcionários e suas componentes.

## Requisitos do sistema

Para executar o sistema, os seguintes requisitos são necessários:

- **PHP:** Versão 8.2 ou superior: https://windows.php.net/downloads/releases/php-8.2.27-nts-Win32-vs16-x64.zip
- **Composer:** Gerenciador de dependências do PHP: https://getcomposer.org/Composer-Setup.exe
- **Laravel:** Versão 11.31 ou superior: https://laravel.com/docs/11.x#installing-php
- **Banco de Dados:** MySQL, PostgreSQL ou SQLite

## Instalação

### 1. Clonar o repositório

```bash
git clone [https://github.com/Monitoria2025/siips_2.50.git](https://github.com/FasDevTeam/siips.git)
```

### 2. Acessar o diretório do projeto

```bash
cd siips
```

### 3. Instalar dependências

Execute o comando abaixo para instalar as dependências necessárias:

```bash
composer install
```

### 4. Configurar as variáveis de ambiente

Em seguida, configure as informações do banco de dados no arquivo `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siips_bd_v2
DB_USERNAME=root
DB_PASSWORD=root
```

- **DB_HOST:** Endereço do servidor do banco de dados (geralmente `127.0.0.1` ou `localhost`)
- **DB_PORT:** Porta utilizada pelo banco de dados (padrão: `3306` para MySQL)
- **DB_DATABASE:** Nome da base de dados criada para o sistema
- **DB_USERNAME:** Nome de usuário do banco de dados
- **DB_PASSWORD:** Senha do banco de dados
- **Como também podes exportar o arquivo sql (bd_beneficiario.sql) que já é um script sql de teste**c

### 5. Gerar a chave da aplicação

```bash
php artisan key:generate
```

## Migrações e Seeders

### Criar as tabelas no banco de dados

Para criar as tabelas necessárias no banco de dados e executar os dados pré definidos, execute:

```bash
php artisan migrate --seed
```

## Acesso ao sistema

Após a instalação, inicie o servidor de desenvolvimento:

```bash
php artisan serve
```

Acesse o sistema no navegador pelo endereço:

```
http://localhost:8000
```

### Credenciais padrão de login

- **Email:** admin@fas.com
- **Senha:** fas@2025

> **Nota:** O sistema vai lhe pedir automaticamente para alterar a senha.

## Contribuições

Este projeto é de uso exclusivo da equipe de sistemas do FAS. No entanto, melhorias e atualizações internas são bem-vindas. Para sugestões, por favor, abra **issues** ou envie **pull requests**. Todos as contribuições devem ser revisadas e aprovadas pela administração do FAS antes de serem incorporadas.

> **Nota:** Verificar as branch disponiveis e ter a certeza qual branch vai trabalhar (para o efeito consultar Carlos Maloza ou Elias Calvino)

## Licença

Este projeto está licenciado sob a **Licença de Uso Restrito**. Consulte o arquivo `LICENSE` para mais detalhes.


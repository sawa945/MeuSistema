<?php
// Configurações do Email
define('SMTP_HOST', 'smtp.gmail.com');
define('SMTP_USERNAME', 'basiliosawa@gmail.com');
define('SMTP_PASSWORD', 'SUA_SENHA_DE_APP_AQUI'); // Substitua pela senha de app gerada no Google
define('SMTP_PORT', 587);
define('SMTP_FROM_EMAIL', 'basiliosawa@gmail.com');
define('SMTP_FROM_NAME', 'Sistema de Controle de Efectividade');

// Função para verificar a senha
function verify_smtp_password($input_password) {
    return password_verify($input_password, SMTP_PASSWORD);
}
?> 
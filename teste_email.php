<?php
require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

$mail = new PHPMailer(true);

try {
    // Configurações do servidor
    $mail->SMTPDebug = SMTP::DEBUG_SERVER; // Habilita debug detalhado
    $mail->isSMTP();
    $mail->Host = 'sandbox.smtp.mailtrap.io';
    $mail->SMTPAuth = true;
    $mail->Username = 'b8ceb84e0829e9'; // Substitua pelo seu username do Mailtrap
    $mail->Password = 'aqui_vai_sua_senha_real'; // Substitua pela sua senha real do Mailtrap
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 2525;
    $mail->CharSet = 'UTF-8';
    
    // Configurações adicionais para debug
    $mail->SMTPOptions = array(
        'ssl' => array(
            'verify_peer' => false,
            'verify_peer_name' => false,
            'allow_self_signed' => true
        )
    );

    // Remetente e destinatário
    $mail->setFrom('teste@sistema.com', 'Teste Sistema');
    $mail->addAddress('teste@exemplo.com');

    // Conteúdo
    $mail->isHTML(true);
    $mail->Subject = 'Teste de Email';
    $mail->Body = 'Este é um email de teste do sistema.';

    $mail->send();
    echo "Email enviado com sucesso!";
} catch (Exception $e) {
    echo "Erro ao enviar email: {$mail->ErrorInfo}";
} 
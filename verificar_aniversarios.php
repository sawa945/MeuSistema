<?php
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

// Limpar notificações antigas (mais de 7 dias)
$sql_limpar = "DELETE FROM notificacoes 
               WHERE data_criacao < DATE_SUB(NOW(), INTERVAL 7 DAY)";
$conn->query($sql_limpar);

// Buscar aniversariantes do dia
$sql_aniversariantes = "SELECT id, nome, foto, funcao, 
                       TIMESTAMPDIFF(YEAR, data_nascimento, CURDATE()) as idade
                       FROM funcionarios 
                       WHERE MONTH(data_nascimento) = MONTH(CURRENT_DATE()) 
                       AND DAY(data_nascimento) = DAY(CURRENT_DATE())";
$result_aniversariantes = $conn->query($sql_aniversariantes);

// Buscar todos os funcionários exceto os aniversariantes
$sql_funcionarios = "SELECT id FROM funcionarios";
$result_funcionarios = $conn->query($sql_funcionarios);

if ($result_aniversariantes->num_rows > 0) {
    while($aniversariante = $result_aniversariantes->fetch_assoc()) {
        // Para cada aniversariante, criar notificação para todos os outros funcionários
        while($funcionario = $result_funcionarios->fetch_assoc()) {
            if ($funcionario['id'] != $aniversariante['id']) {
                $mensagem = sprintf(
                    "Hoje é o aniversário de %s! 🎉\n%s está completando %d anos hoje!",
                    $aniversariante['nome'],
                    $aniversariante['funcao'],
                    $aniversariante['idade']
                );
                
                // Definir data de expiração (fim do dia)
                $data_expiracao = date('Y-m-d 23:59:59');
                
                $sql_notificacao = "INSERT INTO notificacoes 
                                  (funcionario_id, aniversariante_id, tipo, mensagem, data_expiracao) 
                                  VALUES (?, ?, 'aniversario', ?, ?)";
                $stmt = $conn->prepare($sql_notificacao);
                $stmt->bind_param("iiss", 
                    $funcionario['id'], 
                    $aniversariante['id'], 
                    $mensagem, 
                    $data_expiracao
                );
                $stmt->execute();
            }
        }
        // Resetar o ponteiro do resultado para poder reutilizar
        $result_funcionarios->data_seek(0);
    }
}

$conn->close();
?> 
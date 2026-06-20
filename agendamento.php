<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. SEGURANÇA: Bloqueia se não for um Aluno (perfil 1) logado
if (!isset($_SESSION['id']) || $_SESSION['perfil'] != 1) {
    http_response_code(401);
    echo json_encode(["sucesso" => false, "erro" => "Não autorizado. Faça login novamente."]);
    exit;
}

require 'conexao.php';

// Verifica se a requisição veio correta por POST do formulário
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['motivo']) && isset($_POST['horario'])) {
    
    $id_aluno = $_SESSION['id'];
    $id_solicitante = $_SESSION['id']; // O próprio aluno está solicitando
    $motivo_bruto = $_POST['motivo'];
    $horario_bruto = $_POST['horario'];

    // Mapeamento do texto do HTML para a coluna 'descricao_motivo' do Banco
    $motivos_lista = [
        "estudos" => "Dificuldades de Aprendizagem",
        "pessoal" => "Apoio Emocional",
        "orientacao" => "Orientação de TCC"
    ];
    $descricao_motivo = isset($motivos_lista[$motivo_bruto]) ? $motivos_lista[$motivo_bruto] : "Apoio Emocional";

    // Padrões iniciais para evitar erros de variáveis vazias
    $data_hora_agendada = "2026-06-23 09:00:00";
    $id_pedagogo = 3; // ID padrão caso não ache um correspondente específico

    // Tratamento dos horários fixos baseados no select do agendamento.html
    // Nota: Ajuste os IDs dos pedagogos de acordo com os IDs reais do seu banco
    if ($horario_bruto == "23-09") {
        $data_hora_agendada = "2026-06-23 09:00:00"; 
        $id_pedagogo = 3; // Prof. Carlos (ID exemplo)
    } elseif ($horario_bruto == "23-15") {
        $data_hora_agendada = "2026-06-23 15:00:00"; 
        $id_pedagogo = 3; // Profª. Mariana (ID exemplo do seu SQL)
    } elseif ($horario_bruto == "24-10") {
        $data_hora_agendada = "2026-06-24 10:00:00"; 
        $id_pedagogo = 3; // Prof. Carlos (ID exemplo)
    }

    try {
        $pdo->exec("SET NAMES utf8mb4");

        // 2. BUSCA O ID DO MOTIVO NA TABELA 'motivos_atendimento'
        $sql_motivo = "SELECT id_motivo FROM motivos_atendimento WHERE descricao_motivo = :descricao LIMIT 1";
        $stmt_motivo = $pdo->prepare($sql_motivo);
        $stmt_motivo->bindValue(':descricao', $descricao_motivo, PDO::PARAM_STR);
        $stmt_motivo->execute();
        $resultado_motivo = $stmt_motivo->fetch(PDO::FETCH_ASSOC);

        if ($resultado_motivo) {
            $id_motivo = $resultado_motivo['id_motivo'];
        } else {
            // Se o motivo não existir na tabela, insere ele dinamicamente para não quebrar a FK
            $sql_insere_motivo = "INSERT INTO motivos_atendimento (descricao_motivo) VALUES (:descricao)";
            $stmt_insere = $pdo->prepare($sql_insere_motivo);
            $stmt_insere->bindValue(':descricao', $descricao_motivo, PDO::PARAM_STR);
            $stmt_insere->execute();
            $id_motivo = $pdo->lastInsertId();
        }

        // 3. SALVA O AGENDAMENTO COM AS COLUNAS EXATAS DO SEU SQL
        $sql_agendamento = "INSERT INTO agendamentos (
                                id_aluno, 
                                id_solicitante, 
                                id_pedagogo, 
                                id_motivo, 
                                data_hora_agendada, 
                                status_atendimento
                            ) VALUES (
                                :id_aluno, 
                                :id_solicitante, 
                                :id_pedagogo, 
                                :id_motivo, 
                                :data_hora, 
                                'Pendente'
                            )";
                
        $stmt = $pdo->prepare($sql_agendamento);
        $stmt->bindValue(':id_aluno', $id_aluno, PDO::PARAM_INT);
        $stmt->bindValue(':id_solicitante', $id_solicitante, PDO::PARAM_INT);
        $stmt->bindValue(':id_pedagogo', $id_pedagogo, PDO::PARAM_INT);
        $stmt->bindValue(':id_motivo', $id_motivo, PDO::PARAM_INT);
        $stmt->bindValue(':data_or_hora', $data_hora_agendada, PDO::PARAM_STR); // Corrigido parâmetro abaixo para corresponder à query
        
        // Correção do nome do parâmetro no bind para evitar erros de execução
        $stmt->execute([
            ':id_aluno' => $id_aluno,
            ':id_solicitante' => $id_solicitante,
            ':id_pedagogo' => $id_pedagogo,
            ':id_motivo' => $id_motivo,
            ':data_hora' => $data_hora_agendada
        ]);

        // Retorno de sucesso interpretado pelo script JS do agendamento.html
        echo json_encode(["sucesso" => true]);

    } catch (PDOException $e) {
        // Retorna erro HTTP 500 se o banco de dados falhar no insert
        http_response_code(500);
        echo json_encode(["sucesso" => false, "erro" => "Erro interno no banco de dados: " . $e->getMessage()]);
    }
} else {
    // Retorna erro HTTP 400 se os selects vierem nulos ou corrompidos
    http_response_code(400);
    echo json_encode(["sucesso" => false, "erro" => "Preencha todos os campos obrigatórios."]);
}
?>
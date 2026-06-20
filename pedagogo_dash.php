<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. SEGURANÇA: Verifica se é a Equipe Pedagógica (perfil 3)
if (!isset($_SESSION['id']) || $_SESSION['perfil'] != 3) {
    http_response_code(401);
    echo json_encode(["sucesso" => false, "erro" => "Não autorizado. Faça login como Pedagogo."]);
    exit;
}

require 'conexao.php';
$id_pedagogo = $_SESSION['id'];
$pdo->exec("SET NAMES utf8mb4");

// 2. SE FOR POST: CADASTRAR NOVO HORÁRIO (RF03)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['nova_data']) && isset($_POST['novo_horario'])) {
        $data_disponivel = $_POST['nova_data'];
        $hora_inicio = $_POST['novo_horario'];
        
        // Calcula a hora de término automaticamente (+1 hora)
        $hora_fim = date('H:i:s', strtotime($hora_inicio . ' + 1 hour'));

        try {
            $sql_disp = "INSERT INTO disponibilidades (id_pedagogo, data_disponivel, hora_inicio, hora_fim, disponivel) 
                         VALUES (:id_pedagogo, :data_disponivel, :hora_inicio, :hora_fim, TRUE)";
            
            $stmt = $pdo->prepare($sql_disp);
            $stmt->execute([
                ':id_pedagogo' => $id_pedagogo,
                ':data_disponivel' => $data_disponivel,
                ':hora_inicio' => $hora_inicio,
                ':hora_fim' => $hora_fim
            ]);

            echo json_encode(["sucesso" => true, "mensagem" => "Horário disponibilizado com sucesso!"]);
            exit;
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(["sucesso" => false, "erro" => "Erro ao salvar horário: " . $e->getMessage()]);
            exit;
        }
    } else {
        http_response_code(400);
        echo json_encode(["sucesso" => false, "erro" => "Dados incompletos."]);
        exit;
    }
}

// 3. SE FOR GET: CARREGAR DASHBOARD
try {
    $resposta = [
        "nome" => isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Pedagogo',
        "atendimentos" => []
    ];

    // Busca os agendamentos do pedagogo logado (a partir de hoje para frente)
    $sql_fila = "SELECT 
                    a.id_agendamento,
                    TIME(a.data_hora_agendada) AS horario,
                    DATE(a.data_hora_agendada) AS data_atendimento,
                    aluno.nome AS nome_aluno,
                    m.descricao_motivo,
                    a.status_atendimento
                 FROM agendamentos a
                 INNER JOIN usuarios aluno ON a.id_aluno = aluno.id_usuario
                 INNER JOIN motivos_atendimento m ON a.id_motivo = m.id_motivo
                 WHERE a.id_pedagogo = :id_pedagogo 
                   AND DATE(a.data_hora_agendada) >= CURDATE()
                   AND a.status_atendimento != 'Concluído'
                 ORDER BY a.data_hora_agendada ASC";

    $stmt_fila = $pdo->prepare($sql_fila);
    $stmt_fila->bindValue(':id_pedagogo', $id_pedagogo, PDO::PARAM_INT);
    $stmt_fila->execute();
    
    while ($linha = $stmt_fila->fetch(PDO::FETCH_ASSOC)) {
        // Formata data e hora para BR
        $timestamp = strtotime($linha['data_atendimento'] . ' ' . $linha['horario']);
        $linha['horario_formatado'] = date('H:i', $timestamp);
        $linha['data_formatada'] = date('d/m/Y', $timestamp);
        
        $resposta["atendimentos"][] = $linha;
    }

    echo json_encode($resposta, JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["erro" => "Erro ao buscar dados do banco."]);
}
?>
<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. SEGURANÇA: Permite o acesso apenas se for a Equipe Pedagógica (perfil 3)
if (!isset($_SESSION['id']) || $_SESSION['perfil'] != 3) {
    http_response_code(401);
    echo json_encode(["sucesso" => false, "erro" => "Não autorizado. Faça login novamente."]);
    exit;
}

require 'conexao.php';
$pdo->exec("SET NAMES utf8mb4");

// 2. SE FOR GET: CARREGA OS DADOS DO ATENDIMENTO ATUAL
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (!isset($_GET['id']) || empty($_GET['id'])) {
        http_response_code(400);
        echo json_encode(["sucesso" => false, "erro" => "Identificador do agendamento ausente."]);
        exit;
    }

    $id_agendamento = (int)$_GET['id'];

    try {
        $sql = "SELECT 
                    a.id_agendamento,
                    DATE_FORMAT(a.data_hora_agendada, '%d/%m/%Y %H:%i') AS data_sessao,
                    aluno.nome AS nome_aluno,
                    pedagogo.nome AS nome_pedagogo
                FROM agendamentos a
                INNER JOIN usuarios aluno ON a.id_aluno = aluno.id_usuario
                INNER JOIN usuarios pedagogo ON a.id_pedagogo = pedagogo.id_usuario
                WHERE a.id_agendamento = :id_agendamento LIMIT 1";

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':id_agendamento', $id_agendamento, PDO::PARAM_INT);
        $stmt->execute();
        $dados = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$dados) {
            http_response_code(404);
            echo json_encode(["sucesso" => false, "erro" => "Agendamento não localizado."]);
            exit;
        }

        echo json_encode(["sucesso" => true, "dados" => $dados]);
        exit;

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["sucesso" => false, "erro" => "Erro de banco de dados: " . $e->getMessage()]);
        exit;
    }
}

// 3. SE FOR POST: SALVA O PARECER TÉCNICO E CONCLUI O ATENDIMENTO
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['id_agendamento']) && isset($_POST['parecer'])) {
        $id_agendamento = (int)$_POST['id_agendamento'];
        $parecer_tecnico = trim($_POST['parecer']);

        if (empty($parecer_tecnico)) {
            http_response_code(400);
            echo json_encode(["sucesso" => false, "erro" => "O parecer técnico não pode estar em branco."]);
            exit;
        }

        try {
            $pdo->beginTransaction();

            // Insere o prontuário conforme a estrutura do banco
            $sql_prontuario = "INSERT INTO prontuarios (id_agendamento, parecer_tecnico) 
                               VALUES (:id_agendamento, :parecer_tecnico)";
            $stmt_p = $pdo->prepare($sql_prontuario);
            $stmt_p->bindValue(':id_agendamento', $id_agendamento, PDO::PARAM_INT);
            $stmt_p->bindValue(':parecer_tecnico', $parecer_tecnico, PDO::PARAM_STR);
            $stmt_p->execute();

            // Atualiza o status do agendamento para 'Concluído'
            $sql_update = "UPDATE agendamentos 
                           SET status_atendimento = 'Concluído' 
                           WHERE id_agendamento = :id_agendamento";
            $stmt_u = $pdo->prepare($sql_update);
            $stmt_u->bindValue(':id_agendamento', $id_agendamento, PDO::PARAM_INT);
            $stmt_u->execute();

            $pdo->commit();
            echo json_encode(["sucesso" => true, "mensagem" => "Parecer técnico salvo e atendimento concluído com sucesso!"]);
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            http_response_code(500);
            echo json_encode(["sucesso" => false, "erro" => "Falha operacional ao salvar o prontuário: " . $e->getMessage()]);
            exit;
        }
    } else {
        http_response_code(400);
        echo json_encode(["sucesso" => false, "erro" => "Parâmetros incompletos de requisição."]);
        exit;
    }
}
?>
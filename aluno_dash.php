<?php
session_start();
header('Content-Type: application/json; charset=utf-8');

// 1. SEGURANÇA: Bloqueia quem não está logado
if (!isset($_SESSION['id']) || $_SESSION['perfil'] != 1) {
    http_response_code(401);
    echo json_encode(["erro" => "Não autorizado"]);
    exit;
}

require 'conexao.php';

// Prepara o retorno padrão caso a query falhe ou não tenha agendamentos
$resposta = [
    "nome" => isset($_SESSION['nome']) ? $_SESSION['nome'] : 'Aluno',
    "tem_agendamento" => false,
    "erro_sql" => null
];

try {
    // Garante que a conexão trate acentuações nativamente em UTF-8
    $pdo->exec("SET NAMES utf8mb4");

    // 2. BUSCA NO BANCO COM OS NOMES CORRETOS DAS SUAS TABELAS
    $sql = "SELECT 
                a.data_hora_agendada,
                m.descricao_motivo,
                u.nome AS nome_pedagogo,
                a.status_atendimento
            FROM agendamentos a
            INNER JOIN motivos_atendimento m ON a.id_motivo = m.id_motivo
            INNER JOIN usuarios u ON a.id_pedagogo = u.id_usuario
            WHERE a.id_aluno = :id_aluno 
            ORDER BY a.data_hora_agendada DESC 
            LIMIT 1";
            
    $stmt = $pdo->prepare($sql);
    $stmt->bindValue(':id_aluno', $_SESSION['id'], PDO::PARAM_INT);
    $stmt->execute();
    
    $ultimo = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($ultimo) {
        $resposta["tem_agendamento"] = true;
        $resposta["motivo"] = $ultimo['descricao_motivo'];
        $resposta["pedagogo"] = $ultimo['nome_pedagogo'];
        $resposta["status"] = $ultimo['status_atendimento'];
        
        // Tratamento da coluna DATETIME (data_hora_agendada) para o padrão BR
        $timestamp = strtotime($ultimo['data_hora_agendada']);
        $data_br = date('d/m/Y', $timestamp);
        $hora_br = date('H:i', $timestamp);
        
        $resposta["data_hora"] = "$data_br às $hora_br";
        $resposta["data_curta"] = date('d/m', $timestamp);
    }

} catch (PDOException $e) {
    // Em caso de erro, captura a mensagem para não quebrar o JSON do JavaScript
    $resposta["erro_sql"] = $e->getMessage();
}

// Retorna tudo limpo sem escapar caracteres latinos
echo json_encode($resposta, JSON_UNESCAPED_UNICODE);
?>
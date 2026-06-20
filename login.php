<?php
session_start();

require 'conexao.php'; 

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    $email = trim($_POST['email'] ?? '');
    $senha = trim($_POST['senha'] ?? '');

    if (empty($email) || empty($senha)) {
        header("Location: login.html?erro=vazio");
        exit;
    }

    try {
       
        $sql = "SELECT id_usuario, nome, senha, id_perfil FROM usuarios WHERE email = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':email', $email);
        $stmt->execute();

        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);

        // 1º Passo: Verifica se a conta existe no sistema
        if (!$usuario) {
            header("Location: login.html?erro=nao_cadastrado");
            exit;
        } 
        
        // 2º Passo: Conta existe, agora verifica se a senha está errada
        if ($senha !== $usuario['senha']) {
            header("Location: login.html?erro=senha_errada");
            exit;
        }

        // Se passou pelos dois testes, as credenciais estão corretas
        $_SESSION['id'] = $usuario['id_usuario'];
        $_SESSION['nome'] = $usuario['nome'];
        $_SESSION['perfil'] = $usuario['id_perfil'];

        if ($usuario['id_perfil'] == 1) { 
            // Aluno
            header("Location: aluno_dash.html");
            exit;
        } elseif ( $usuario['id_perfil'] == 2) { 
            // Equipe Pedagógica
            header("Location: pedagogo_dash.html");
            exit;
        }elseif ($usuario['id_perfil'] == 3 ) { 
            // Equipe Pedagógica
            header("Location: pedagogo_dash.html");
            exit;
        }

    } catch (PDOException $e) {
        // Tratamento de erro do banco de dados
        die("Erro no sistema. Por favor, tente novamente mais tarde.");
    }

} else {
    // Se tentarem acessar este arquivo diretamente pela URL, manda de volta pro login
    header("Location: login.html");
    exit;
}
?>
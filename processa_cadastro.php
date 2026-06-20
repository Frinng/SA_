<?php
session_start();
require 'conexao.php'; // Certifique-se de configurar este arquivo com os dados do banco SA_ATUAL

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    
    // Higienização básica dos dados de entrada
    $nome = trim($_POST['nome'] ?? '');
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_VALIDATE_EMAIL);
    $senha = $_POST['senha'] ?? '';
    $id_perfil = filter_var($_POST['id_perfil'] ?? null, FILTER_VALIDATE_INT);

    // Validações básicas de preenchimento
    if (!$nome || !$email || strlen($senha) < 6 || !$id_perfil) {
        header("Location: cadastro.html?erro=dados_invalidos");
        exit;
    }

    try {
        // Passo 1: Verificar se o e-mail já está cadastrado (Prevenção de erro UNIQUE)
        $sqlCheck = "SELECT id_usuario FROM usuarios WHERE email = :email";
        $stmtCheck = $pdo->prepare($sqlCheck);
        $stmtCheck->bindValue(':email', $email);
        $stmtCheck->execute();

        if ($stmtCheck->rowCount() > 0) {
            // E-mail duplicado detectado
            header("Location: cadastro.html?erro=email_duplicado");
            exit;
        }

        // Passo 2: Criptografar a senha do usuário usando o padrão Bcrypt do PHP
        $senhaCriptografada = password_hash($senha, PASSWORD_DEFAULT);

        // Passo 3: Inserir de fato o registro no banco de dados
        $sqlInsert = "INSERT INTO usuarios (nome, email, senha, id_perfil) VALUES (:nome, :email, :senha, :id_perfil)";
        $stmtInsert = $pdo->prepare($sqlInsert);
        
        $stmtInsert->bindValue(':nome', $nome);
        $stmtInsert->bindValue(':email', $email);
        $stmtInsert->bindValue(':senha', $senhaCriptografada);
        $stmtInsert->bindValue(':id_perfil', $id_perfil);

        if ($stmtInsert->execute()) {
            // Sucesso! Redireciona o usuário para a tela de login com uma flag de sucesso
            header("Location: login.html?cadastro=sucesso");
            exit;
        } else {
            header("Location: cadastro.html?erro=falha_execucao");
            exit;
        }

    } catch (PDOException $e) {
        // Tratamento de segurança: não expõe detalhes do banco ao usuário final
        die("Erro interno no servidor ao processar o cadastro.");
    }

} else {
    header("Location: cadastro.html");
    exit;
}
?>
<?php
session_start();
session_unset();
session_destroy(); // Apaga todas as variáveis salvas no login
header("Location: login.html"); // Devolve o usuário para a tela inicial
exit;
?>
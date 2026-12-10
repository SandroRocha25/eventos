<?php
require_once __DIR__ . "/../config/auth.php";
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Eventos</title>
</head>
<body>
    <?php if (estaAutenticado()): ?>
        <p>Olá, <?= htmlspecialchars($_SESSION["nome"]) ?>! | <a href="perfil.php">O meu perfil</a> | <a href="logout.php">Sair</a></p>
    <?php else: ?>
        <p><a href="login.php">Entrar</a> | <a href="registo.php">Registar</a></p>
    <?php endif; ?>

    <h1>Eventos</h1>
    <p>Em construção.</p>
</body>
</html>
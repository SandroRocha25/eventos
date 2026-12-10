<?php
// Cabeçalho comum a todas as páginas (menu e início do HTML).
// Antes de o incluir, cada página pode definir $tituloPagina.
require_once __DIR__ . "/auth.php";

if (!isset($tituloPagina)) {
    $tituloPagina = "Eventos";
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($tituloPagina) ?></title>
    <link rel="stylesheet" href="/css/estilo.css">
</head>
<body>
<header class="topo">
    <div class="contentor topo-conteudo">
        <a class="logo" href="/index.php">Eventos</a>

        <nav class="menu">
            <a href="/index.php">Eventos</a>

            <?php if (estaAutenticado()): ?>
                <a href="/reservas.php">As minhas reservas</a>
                <a href="/perfil.php">O meu perfil</a>

                <?php if ($_SESSION["perfil"] === "admin"): ?>
                    <a href="/admin/eventos.php">Gerir eventos</a>
                    <a href="/admin/reservas.php">Reservas</a>
                    <a href="/admin/utilizadores.php">Utilizadores</a>
                <?php endif; ?>

                <span class="menu-nome">Olá, <?= htmlspecialchars($_SESSION["nome"]) ?></span>
                <a href="/logout.php">Sair</a>
            <?php else: ?>
                <a href="/login.php">Entrar</a>
                <a href="/registo.php">Registar</a>
            <?php endif; ?>
        </nav>
    </div>
</header>

<main class="contentor">

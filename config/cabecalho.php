<?php
// Cabeçalho comum a todas as páginas (menu e início do HTML).
// Antes de o incluir, cada página pode definir $tituloPagina.
require_once __DIR__ . "/auth.php";

if (!isset($tituloPagina)) {
    $tituloPagina = "Eventos";
}

$eAdmin = estaAutenticado() && $_SESSION["perfil"] === "admin";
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
<header class="cabecalho">
    <div class="caixa cabecalho-conteudo">
        <a class="cabecalho-logo" href="/index.php">Eventos</a>

        <nav class="menu">
            <!-- Grupo 1: navegação do site -->
            <div class="menu-grupo">
                <a href="/index.php">Eventos</a>
                <?php if (estaAutenticado()): ?>
                    <a href="/reservas.php">As minhas reservas</a>
                <?php endif; ?>
            </div>

            <!-- Grupo 2: a conta de quem está a usar o site -->
            <div class="menu-grupo menu-conta">
                <?php if (estaAutenticado()): ?>
                    <span class="menu-nome">Olá, <?= htmlspecialchars($_SESSION["nome"]) ?></span>
                    <a href="/perfil.php">O meu perfil</a>
                    <a class="menu-botao" href="/logout.php">Sair</a>
                <?php else: ?>
                    <a href="/login.php">Entrar</a>
                    <a class="menu-botao" href="/registo.php">Registar</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>

    <?php if ($eAdmin): ?>
        <!-- Barra extra, só para administradores -->
        <div class="barra-admin">
            <div class="caixa barra-admin-conteudo">
                <span class="barra-admin-titulo">Administradores</span>
                <a href="/admin/eventos.php">Gerir eventos</a>
                <a href="/admin/reservas.php">Reservas</a>
                <a href="/admin/utilizadores.php">Utilizadores</a>
            </div>
        </div>
    <?php endif; ?>
</header>

<main class="caixa">
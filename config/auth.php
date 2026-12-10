<?php
// Cookie da sessão protegido: o JavaScript não lhe toca (httponly),
// não é enviado a partir de outros sites (samesite) e, com HTTPS, só viaja cifrado (secure)
session_set_cookie_params(array(
    "httponly" => true,
    "samesite" => "Lax",
    "secure"   => isset($_SERVER["HTTPS"])
));
session_start();

// Há alguém com login feito?
function estaAutenticado() {
    return isset($_SESSION["utilizador_id"]);
}

// Para páginas privadas: sem login, vai para a página de login
function exigirLogin() {
    if (!estaAutenticado()) {
        header("Location: /login.php");
        exit;
    }
}

// Para páginas de admin: tem de ter login E ser admin
function exigirAdmin() {
    exigirLogin();
    if ($_SESSION["perfil"] !== "admin") {
        http_response_code(403);
        exit("Acesso negado.");
    }
}
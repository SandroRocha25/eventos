<?php
require_once __DIR__ . "/../config/auth.php";

// Apagar os dados da sessão
$_SESSION = array();

// Apagar o cookie da sessão no browser
$params = session_get_cookie_params();
setcookie(session_name(), "", time() - 3600, $params["path"], $params["domain"], $params["secure"], $params["httponly"]);

// Destruir a sessão no servidor
session_destroy();

header("Location: /login.php");
exit;
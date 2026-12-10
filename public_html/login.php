<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

// Quem já tem login feito não precisa de estar aqui
if (estaAutenticado()) {
    header("Location: /index.php");
    exit;
}

$erro  = "";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email    = trim(filter_input(INPUT_POST, "email") ?? "");
    $password = filter_input(INPUT_POST, "password") ?? "";

    try {
        // Procurar o utilizador pelo email (query parametrizada)
        $stmt = $ligacao->prepare("SELECT id, nome, password, perfil FROM utilizadores WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $utilizador = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        // Comparar a password escrita com o hash guardado
        if ($utilizador && password_verify($password, $utilizador["password"])) {

            // Novo id de sessão depois do login (contra roubo de sessão)
            session_regenerate_id(true);

            $_SESSION["utilizador_id"] = $utilizador["id"];
            $_SESSION["nome"]          = $utilizador["nome"];
            $_SESSION["perfil"]        = $utilizador["perfil"];

            header("Location: /index.php");
            exit;
        }

        // A mesma mensagem para email ou password errados
        $erro = "Email ou password incorretos.";

        // Registar a tentativa falhada no log (FP9, ponto 2)
        error_log("Login falhado para o email '" . $email . "' a partir do IP " . $_SERVER["REMOTE_ADDR"]);

    } catch (mysqli_sql_exception $e) {
        error_log("Erro no login: " . $e->getMessage());
        $erro = "De momento não é possível iniciar sessão. Tente mais tarde.";
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Iniciar sessão</title>
</head>
<body>
    <h1>Iniciar sessão</h1>

    <?php if ($erro !== ""): ?>
        <p style="color: red;"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <form method="post" action="login.php">
        <label>Email<br>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </label><br><br>

        <label>Password<br>
            <input type="password" name="password" required>
        </label><br><br>

        <button type="submit">Entrar</button>
    </form>
        <p><a href="recuperar.php">Esqueceu-se da password?</a></p>
    <p>Ainda não tem conta? <a href="registo.php">Registe-se</a></p>
</body>
</html>
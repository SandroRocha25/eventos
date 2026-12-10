<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/funcoes.php";

// Endereço do site escrito à mão (não se usa o que vem no pedido, que o atacante pode falsificar)
$urlSite = "http://eventos.local";

$enviado    = false;
$corpoEmail = "";
$erro       = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim(filter_input(INPUT_POST, "email") ?? "");

    if (!validarEmail($email)) {
        $erro = "O email não é válido.";
    } else {
        try {
            $stmt = $ligacao->prepare("SELECT id, nome FROM utilizadores WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $utilizador = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if ($utilizador) {
                // 1. Token aleatório e impossível de adivinhar (64 caracteres)
                $token = bin2hex(random_bytes(32));

                // 2. Na BD guarda-se o HASH do token, não o token (como nas passwords)
                $tokenHash = hash("sha256", $token);

                // 3. Guardar com validade de 1 hora
                $stmt = $ligacao->prepare("UPDATE utilizadores SET token_recuperacao = ?, token_expira = DATE_ADD(NOW(), INTERVAL 1 HOUR) WHERE id = ?");
                $stmt->bind_param("si", $tokenHash, $utilizador["id"]);
                $stmt->execute();
                $stmt->close();

                // 4. O "email" (a FP9 pede para o mostrar no ecrã em vez de o enviar)
                $link = $urlSite . "/nova_password.php?token=" . $token;
                $corpoEmail = "Olá " . $utilizador["nome"] . ",\n\n"
                            . "Recebemos um pedido para redefinir a sua password.\n"
                            . "Abra este link na próxima hora:\n" . $link . "\n\n"
                            . "Se não foi você, ignore este email.";
            } else {
                // Registar pedidos para emails que não existem (FP9, ponto 2)
                error_log("Pedido de recuperação para email inexistente '" . $email . "' a partir do IP " . $_SERVER["REMOTE_ADDR"]);
            }

            // A mesma mensagem, exista ou não a conta
            $enviado = true;

        } catch (mysqli_sql_exception $e) {
            error_log("Erro na recuperação: " . $e->getMessage());
            $erro = "De momento não é possível recuperar a conta. Tente mais tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Recuperar password</title>
</head>
<body>
    <h1>Recuperar password</h1>

    <?php if ($erro !== ""): ?>
        <p style="color: red;"><?= htmlspecialchars($erro) ?></p>
    <?php endif; ?>

    <?php if ($enviado): ?>
        <p style="color: green;">Se existir uma conta com esse email, foi enviado um link para redefinir a password.</p>

        <?php if ($corpoEmail !== ""): ?>
            <h2>Simulação do email enviado</h2>
            <pre style="border: 1px solid #999; padding: 10px;"><?= htmlspecialchars($corpoEmail) ?></pre>
        <?php endif; ?>
    <?php else: ?>
        <form method="post" action="recuperar.php">
            <label>Email da conta<br>
                <input type="email" name="email" required>
            </label><br><br>

            <button type="submit">Enviar link</button>
        </form>
    <?php endif; ?>

    <p><a href="login.php">Voltar ao login</a></p>
</body>
</html>
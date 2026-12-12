<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/funcoes.php";

$erros   = array();
$sucesso = false;
$idUtilizador = null;

// O token vem no link (GET) e, depois, no campo escondido do formulário (POST)
$token = filter_input(INPUT_GET, "token") ?? filter_input(INPUT_POST, "token") ?? "";

try {
    // 1. O token tem de ter exatamente 64 caracteres hexadecimais
    if (preg_match('/^[0-9a-f]{64}$/', $token) === 1) {

        // 2. Procurar o hash do token, e só se ainda não expirou
        $tokenHash = hash("sha256", $token);
        $stmt = $ligacao->prepare("SELECT id FROM utilizadores WHERE token_recuperacao = ? AND token_expira > NOW()");
        $stmt->bind_param("s", $tokenHash);
        $stmt->execute();
        $linha = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($linha) {
            $idUtilizador = $linha["id"];
        }
    }

    if ($idUtilizador === null) {
        error_log("Token de recuperação inválido ou expirado a partir do IP " . $_SERVER["REMOTE_ADDR"]);
    }

    // 3. Guardar a nova password
    if ($idUtilizador !== null && $_SERVER["REQUEST_METHOD"] === "POST") {
        $nova  = filter_input(INPUT_POST, "nova") ?? "";
        $nova2 = filter_input(INPUT_POST, "nova2") ?? "";

        if (!validarPassword($nova)) {
            $erros["nova"] = "A password tem de ter 8 a 64 caracteres, com maiúscula, minúscula, número e símbolo.";
        }
        if ($nova !== $nova2) {
            $erros["nova2"] = "As passwords não são iguais.";
        }

        if (empty($erros)) {
            // Nova password em hash e o token apagado (só pode ser usado uma vez)
            $hash = password_hash($nova, PASSWORD_DEFAULT);
            $stmt = $ligacao->prepare("UPDATE utilizadores SET password = ?, token_recuperacao = NULL, token_expira = NULL WHERE id = ?");
            $stmt->bind_param("si", $hash, $idUtilizador);
            $stmt->execute();
            $stmt->close();

            $sucesso = true;
        }
    }
} catch (mysqli_sql_exception $e) {
    error_log("Erro ao redefinir password: " . $e->getMessage());
    exit("De momento não é possível redefinir a password. Tente mais tarde.");
}

$tituloPagina = "Nova password";
require_once __DIR__ . "/../config/cabecalho.php";
?>

<h1>Definir nova password</h1>

<?php if ($sucesso): ?>
    <p class="mensagem-ok">Password alterada. Já pode <a href="/login.php">iniciar sessão</a>.</p>

<?php elseif ($idUtilizador === null): ?>
    <p class="mensagem-erro">Este link é inválido ou já expirou.</p>
    <p><a href="/recuperar.php">Pedir um novo link</a></p>

<?php else: ?>
    <?php if (!empty($erros)): ?>
        <ul class="mensagem-erro mensagem-lista">
            <?php foreach ($erros as $erro): ?>
                <li><?= htmlspecialchars($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/nova_password.php" class="formulario">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <label>Nova password
            <input type="password" name="nova" required>
        </label>

        <label>Confirmar nova password
            <input type="password" name="nova2" required>
        </label>

        <div class="formulario-botoes">
            <button type="submit" class="botao">Guardar password</button>
        </div>
    </form>
<?php endif; ?>

<?php require_once __DIR__ . "/../config/rodape.php"; ?>
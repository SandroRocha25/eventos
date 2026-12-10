<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/funcoes.php";

// Só quem tem login feito pode estar aqui
exigirLogin();

// O id vem SEMPRE da sessão, nunca do endereço nem do formulário:
// assim cada utilizador só vê e altera os seus próprios dados
$id = $_SESSION["utilizador_id"];

$erros    = array();
$mensagem = "";

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        // Qual dos dois formulários foi enviado?
        $acao = filter_input(INPUT_POST, "acao") ?? "";

        // ===== FORMULÁRIO 1: alterar nome e email =====
        if ($acao === "dados") {
            $nome  = trim(filter_input(INPUT_POST, "nome") ?? "");
            $email = trim(filter_input(INPUT_POST, "email") ?? "");

            if (!validarNome($nome)) {
                $erros["nome"] = "O nome tem de ter entre 3 e 100 caracteres.";
            }
            if (!validarEmail($email)) {
                $erros["email"] = "O email não é válido.";
            }

            if (empty($erros)) {
                // O email não pode pertencer a OUTRO utilizador
                $stmt = $ligacao->prepare("SELECT id FROM utilizadores WHERE email = ? AND id <> ?");
                $stmt->bind_param("si", $email, $id);
                $stmt->execute();
                $stmt->store_result();
                $emailOcupado = $stmt->num_rows > 0;
                $stmt->close();

                if ($emailOcupado) {
                    $erros["email"] = "Já existe uma conta com este email.";
                } else {
                    $stmt = $ligacao->prepare("UPDATE utilizadores SET nome = ?, email = ? WHERE id = ?");
                    $stmt->bind_param("ssi", $nome, $email, $id);
                    $stmt->execute();
                    $stmt->close();

                    $_SESSION["nome"] = $nome;   // atualizar o nome mostrado no site
                    $mensagem = "Dados atualizados.";
                }
            }
        }

        // ===== FORMULÁRIO 2: alterar a password =====
        if ($acao === "password") {
            $atual = filter_input(INPUT_POST, "atual") ?? "";
            $nova  = filter_input(INPUT_POST, "nova") ?? "";
            $nova2 = filter_input(INPUT_POST, "nova2") ?? "";

            // Ir buscar o hash atual para confirmar a password antiga
            $stmt = $ligacao->prepare("SELECT password FROM utilizadores WHERE id = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $hashAtual = $stmt->get_result()->fetch_assoc()["password"];
            $stmt->close();

            if (!password_verify($atual, $hashAtual)) {
                $erros["atual"] = "A password atual está errada.";
            }
            if (!validarPassword($nova)) {
                $erros["nova"] = "A nova password tem de ter 8 a 64 caracteres, com maiúscula, minúscula, número e símbolo.";
            }
            if ($nova !== $nova2) {
                $erros["nova2"] = "As novas passwords não são iguais.";
            }

            if (empty($erros)) {
                $hash = password_hash($nova, PASSWORD_DEFAULT);
                $stmt = $ligacao->prepare("UPDATE utilizadores SET password = ? WHERE id = ?");
                $stmt->bind_param("si", $hash, $id);
                $stmt->execute();
                $stmt->close();

                session_regenerate_id(true);
                $mensagem = "Password alterada.";
            }
        }
    }

    // Ler os dados atuais do utilizador para mostrar no formulário
    $stmt = $ligacao->prepare("SELECT nome, email, perfil, data_registo FROM utilizadores WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $utilizador = $stmt->get_result()->fetch_assoc();
    $stmt->close();

} catch (mysqli_sql_exception $e) {
    error_log("Erro no perfil: " . $e->getMessage());
    exit("De momento não é possível mostrar o perfil. Tente mais tarde.");
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>O meu perfil</title>
</head>
<body>
    <p><a href="index.php">Início</a> | <a href="logout.php">Sair</a></p>

    <h1>O meu perfil</h1>

    <?php if ($mensagem !== ""): ?>
        <p style="color: green;"><?= htmlspecialchars($mensagem) ?></p>
    <?php endif; ?>

    <?php if (!empty($erros)): ?>
        <ul style="color: red;">
            <?php foreach ($erros as $erro): ?>
                <li><?= htmlspecialchars($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <p>Tipo de conta: <?= htmlspecialchars($utilizador["perfil"]) ?><br>
       Registado em: <?= htmlspecialchars($utilizador["data_registo"]) ?></p>

    <h2>Os meus dados</h2>
    <form method="post" action="perfil.php">
        <input type="hidden" name="acao" value="dados">

        <label>Nome<br>
            <input type="text" name="nome" value="<?= htmlspecialchars($utilizador["nome"]) ?>" required>
        </label><br><br>

        <label>Email<br>
            <input type="email" name="email" value="<?= htmlspecialchars($utilizador["email"]) ?>" required>
        </label><br><br>

        <button type="submit">Guardar dados</button>
    </form>

    <h2>Alterar password</h2>
    <form method="post" action="perfil.php">
        <input type="hidden" name="acao" value="password">

        <label>Password atual<br>
            <input type="password" name="atual" required>
        </label><br><br>

        <label>Nova password<br>
            <input type="password" name="nova" required>
        </label><br><br>

        <label>Confirmar nova password<br>
            <input type="password" name="nova2" required>
        </label><br><br>

        <button type="submit">Alterar password</button>
    </form>
</body>
</html>
<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/funcoes.php";

$erros   = array();   // array associativo: campo => mensagem de erro
$sucesso = false;
$nome    = "";
$email   = "";

// Só tratamos os dados quando o formulário foi submetido (pedido POST)
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 1. Ir buscar cada campo ao formulário
    $nome      = trim(filter_input(INPUT_POST, "nome") ?? "");
    $email     = trim(filter_input(INPUT_POST, "email") ?? "");
    $password  = filter_input(INPUT_POST, "password") ?? "";
    $password2 = filter_input(INPUT_POST, "password2") ?? "";

    // 2. Validar cada campo e guardar os erros
    if (!validarNome($nome)) {
        $erros["nome"] = "O nome tem de ter entre 3 e 100 caracteres.";
    }

    if (!validarEmail($email)) {
        $erros["email"] = "O email não é válido.";
    }

    if (!validarPassword($password)) {
        $erros["password"] = "A password tem de ter 8 a 64 caracteres, com maiúscula, minúscula, número e símbolo.";
    }

    if ($password !== $password2) {
        $erros["password2"] = "As passwords não são iguais.";
    }

    // 3. Se os dados são válidos, guardar na base de dados
    if (empty($erros)) {
        try {
            // 3a. Ver se o email já está registado (query parametrizada)
            $stmt = $ligacao->prepare("SELECT id FROM utilizadores WHERE email = ?");
            $stmt->bind_param("s", $email);
            $stmt->execute();
            $stmt->store_result();
            $existe = $stmt->num_rows > 0;
            $stmt->close();

            if ($existe) {
                $erros["email"] = "Já existe uma conta com este email.";
            } else {
                // 3b. Nunca guardar a password: guardar o hash (com sal incluído)
                $hash = password_hash($password, PASSWORD_DEFAULT);

                // 3c. Inserir o utilizador (o perfil fica 'utilizador' por defeito na BD)
                $stmt = $ligacao->prepare("INSERT INTO utilizadores (nome, email, password) VALUES (?, ?, ?)");
                $stmt->bind_param("sss", $nome, $email, $hash);
                $stmt->execute();
                $stmt->close();

                $sucesso = true;
                $nome  = "";
                $email = "";
            }
        } catch (mysqli_sql_exception $e) {
            // Erro verdadeiro no log; ao utilizador, uma mensagem genérica
            error_log("Erro no registo: " . $e->getMessage());
            $erros["geral"] = "Não foi possível criar a conta. Tente mais tarde.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt">
<head>
    <meta charset="UTF-8">
    <title>Registo</title>
</head>
<body>
    <h1>Criar conta</h1>

    <?php if ($sucesso): ?>
        <p style="color: green;">Conta criada com sucesso! Já pode iniciar sessão.</p>
    <?php endif; ?>

    <?php if (!empty($erros)): ?>
        <ul style="color: red;">
            <?php foreach ($erros as $erro): ?>
                <li><?= htmlspecialchars($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="registo.php">
        <label>Nome<br>
            <input type="text" name="nome" value="<?= htmlspecialchars($nome) ?>" required>
        </label><br><br>

        <label>Email<br>
            <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
        </label><br><br>

        <label>Password<br>
            <input type="password" name="password" required>
        </label><br><br>

        <label>Confirmar password<br>
            <input type="password" name="password2" required>
        </label><br><br>

        <button type="submit">Registar</button>
    </form>
</body>
</html>
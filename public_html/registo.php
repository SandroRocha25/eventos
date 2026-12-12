<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";
require_once __DIR__ . "/../config/funcoes.php";

// Quem já tem login feito não precisa de criar conta
if (estaAutenticado()) {
    header("Location: /index.php");
    exit;
}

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

$tituloPagina = "Criar conta";
require_once __DIR__ . "/../config/cabecalho.php";
?>

<h1>Criar conta</h1>

<?php if ($sucesso): ?>
    <p class="mensagem-ok">Conta criada com sucesso! Já pode <a href="/login.php">iniciar sessão</a>.</p>
<?php endif; ?>

<?php if (!empty($erros)): ?>
    <ul class="mensagem-erro mensagem-lista">
        <?php foreach ($erros as $erro): ?>
            <li><?= htmlspecialchars($erro) ?></li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>

<form method="post" action="/registo.php" class="formulario">
    <label>Nome
        <input type="text" name="nome" value="<?= htmlspecialchars($nome) ?>" required>
    </label>

    <label>Email
        <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" required>
    </label>

    <label>Password
        <input type="password" name="password" required>
    </label>

    <label>Confirmar password
        <input type="password" name="password2" required>
    </label>

    <div class="formulario-botoes">
        <button type="submit" class="botao">Registar</button>
    </div>
</form>

<p>Já tem conta? <a href="/login.php">Iniciar sessão</a></p>

<?php require_once __DIR__ . "/../config/rodape.php"; ?>
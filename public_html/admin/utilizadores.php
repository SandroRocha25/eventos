<?php
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../config/auth.php";

// Só administradores
exigirAdmin();

try {
    // Nunca se vai buscar a coluna password nem os tokens: o admin não precisa deles
    $stmt = $ligacao->prepare("SELECT id, nome, email, perfil, data_registo FROM utilizadores ORDER BY data_registo DESC");
    $stmt->execute();
    $utilizadores = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    error_log("Erro na lista de utilizadores: " . $e->getMessage());
    exit("De momento não é possível mostrar os utilizadores. Tente mais tarde.");
}

$tituloPagina = "Utilizadores";
require_once __DIR__ . "/../../config/cabecalho.php";
?>

<h1>Utilizadores registados (<?= count($utilizadores) ?>)</h1>

<div class="tabela-contentor">
    <table class="tabela">
        <thead>
            <tr>
                <th>Id</th>
                <th>Nome</th>
                <th>Email</th>
                <th>Perfil</th>
                <th>Registado em</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($utilizadores as $u): ?>
                <tr>
                    <td><?= (int) $u["id"] ?></td>
                    <td><?= htmlspecialchars($u["nome"]) ?></td>
                    <td><?= htmlspecialchars($u["email"]) ?></td>
                    <td><?= htmlspecialchars($u["perfil"]) ?></td>
                    <td><?= htmlspecialchars(date("d/m/Y H:i", strtotime($u["data_registo"]))) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . "/../../config/rodape.php"; ?>
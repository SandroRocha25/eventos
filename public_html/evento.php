<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

// O id vem do endereço (GET): tem de ser um inteiro maior ou igual a 1 (Aula 7)
// filter_input devolve null se não existir e false se não for válido
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));

$evento = null;
$erro   = "";

if ($id !== null && $id !== false) {
    try {
        $stmt = $ligacao->prepare(
            "SELECT id, nome, descricao, imagem, local, data_evento, preco, bilhetes_disponiveis
             FROM eventos
             WHERE id = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $evento = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log("Erro ao ler o evento " . $id . ": " . $e->getMessage());
        $erro = "De momento não é possível mostrar o evento. Tente mais tarde.";
    }
}

// Id inválido ou evento que não existe: mesma resposta nos dois casos
if ($evento === null && $erro === "") {
    http_response_code(404);
}

$tituloPagina = $evento !== null ? $evento["nome"] : "Evento não encontrado";
require_once __DIR__ . "/../config/cabecalho.php";
?>

<?php if ($erro !== ""): ?>
    <p class="mensagem-erro"><?= htmlspecialchars($erro) ?></p>
    <p><a href="/index.php">Voltar aos eventos</a></p>

<?php elseif ($evento === null): ?>
    <p class="mensagem-erro">Este evento não existe.</p>
    <p><a href="/index.php">Voltar aos eventos</a></p>

<?php else: ?>
    <?php
        $terminado = strtotime($evento["data_evento"]) < time();
        $esgotado  = (int) $evento["bilhetes_disponiveis"] <= 0;
    ?>
    <p><a href="/index.php">&larr; Voltar aos eventos</a></p>

    <article class="evento">
        <?php if (!empty($evento["imagem"])): ?>
            <img src="/uploads/<?= htmlspecialchars(basename($evento["imagem"])) ?>"
                 alt="<?= htmlspecialchars($evento["nome"]) ?>">
        <?php else: ?>
            <div class="sem-imagem">Sem imagem</div>
        <?php endif; ?>

        <div class="evento-texto">
            <h1><?= htmlspecialchars($evento["nome"]) ?></h1>

            <ul class="evento-detalhes">
                <li><strong>Data:</strong> <?= htmlspecialchars(date("d/m/Y H:i", strtotime($evento["data_evento"]))) ?></li>
                <li><strong>Local:</strong> <?= htmlspecialchars($evento["local"]) ?></li>
                <li><strong>Preço por bilhete:</strong>
                    <?= $evento["preco"] > 0
                        ? htmlspecialchars(number_format((float) $evento["preco"], 2, ",", ".")) . " €"
                        : "Grátis" ?>
                </li>
                <li><strong>Bilhetes disponíveis:</strong> <?= (int) $evento["bilhetes_disponiveis"] ?></li>
            </ul>

            <p class="evento-descricao"><?= htmlspecialchars($evento["descricao"]) ?></p>

            <?php if ($terminado): ?>
                <span class="etiqueta etiqueta-terminado">Este evento já terminou</span>
            <?php elseif ($esgotado): ?>
                <span class="etiqueta etiqueta-esgotado">Esgotado</span>
            <?php elseif (estaAutenticado()): ?>
                <a class="botao" href="/reservar.php?id=<?= (int) $evento["id"] ?>">Reservar bilhetes</a>
            <?php else: ?>
                <p class="mensagem-info">Para reservar bilhetes tem de <a href="/login.php">iniciar sessão</a> ou <a href="/registo.php">criar uma conta</a>.</p>
            <?php endif; ?>
        </div>
    </article>
<?php endif; ?>

<?php require_once __DIR__ . "/../config/rodape.php"; ?>

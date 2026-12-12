<?php
require_once __DIR__ . "/../config/db.php";
require_once __DIR__ . "/../config/auth.php";

$eventos = array();
$erro    = "";

try {
    // Eventos que ainda vão acontecer primeiro, depois os já passados (query sem dados do utilizador, mas também com prepare)
    $stmt = $ligacao->prepare(
        "SELECT id, nome, imagem, local, data_evento, preco, bilhetes_disponiveis
         FROM eventos
         ORDER BY (data_evento < NOW()) ASC, data_evento ASC"
    );
    $stmt->execute();
    $resultado = $stmt->get_result();
    while ($linha = $resultado->fetch_assoc()) {
        $eventos[] = $linha;
    }
    $stmt->close();
} catch (mysqli_sql_exception $e) {
    // Erro verdadeiro no log; ao utilizador, uma mensagem genérica
    error_log("Erro ao listar eventos: " . $e->getMessage());
    $erro = "De momento não é possível mostrar os eventos. Tente mais tarde.";
}

$tituloPagina = "Eventos";
require_once __DIR__ . "/../config/cabecalho.php";
?>

<h1>Próximos eventos</h1>

<?php if ($erro !== ""): ?>
    <p class="mensagem-erro"><?= htmlspecialchars($erro) ?></p>

<?php elseif (empty($eventos)): ?>
    <p class="mensagem-info">Ainda não há eventos publicados.</p>

<?php else: ?>
    <div class="lista-eventos">
        <?php foreach ($eventos as $evento): ?>
            <?php
                $terminado = strtotime($evento["data_evento"]) < time();
                $esgotado  = (int) $evento["bilhetes_disponiveis"] <= 0;
                $poucos    = !$esgotado && (int) $evento["bilhetes_disponiveis"] <= 10;
            ?>
            <article class="cartao">
                <?php if (!empty($evento["imagem"])): ?>
                    <img src="/uploads/<?= htmlspecialchars(basename($evento["imagem"])) ?>"
                         alt="<?= htmlspecialchars($evento["nome"]) ?>">
                <?php else: ?>
                    <div class="sem-imagem">Sem imagem</div>
                <?php endif; ?>

                <div class="cartao-texto">
                    <h2><?= htmlspecialchars($evento["nome"]) ?></h2>
                    <p><?= htmlspecialchars(date("d/m/Y H:i", strtotime($evento["data_evento"]))) ?></p>
                    <p><?= htmlspecialchars($evento["local"]) ?></p>
                    <p class="cartao-preco">
                        <?= $evento["preco"] > 0
                            ? htmlspecialchars(number_format((float) $evento["preco"], 2, ",", ".")) . " €"
                            : "Grátis" ?>
                    </p>

                    <?php if ($terminado): ?>
                        <span class="etiqueta etiqueta-terminado">Terminado</span>
                    <?php elseif ($esgotado): ?>
                        <span class="etiqueta etiqueta-esgotado">Esgotado</span>
                    <?php elseif ($poucos): ?>
                        <span class="etiqueta etiqueta-poucos">Últimos <?= (int) $evento["bilhetes_disponiveis"] ?> bilhetes</span>
                    <?php else: ?>
                        <span class="etiqueta etiqueta-disponivel">Bilhetes disponíveis</span>
                    <?php endif; ?>

                    <a class="botao" href="/evento.php?id=<?= (int) $evento["id"] ?>">Ver evento</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . "/../config/rodape.php"; ?>

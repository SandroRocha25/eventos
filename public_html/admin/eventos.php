<?php
require_once __DIR__ . "/../../config/db.php";
require_once __DIR__ . "/../../config/auth.php";
require_once __DIR__ . "/../../config/funcoes.php";

// Só o admin entra aqui (Aula 10): sem login vai para o login, sem ser admin recebe 403
exigirAdmin();

$pastaUploads = __DIR__ . "/../uploads/";

// Mensagens de sucesso: o endereço só traz uma chave, o texto vem desta lista
$mensagensOk = array(
    "criado"  => "Evento criado com sucesso.",
    "editado" => "Evento atualizado com sucesso.",
    "apagado" => "Evento apagado com sucesso."
);

$erros = array();   // campo => mensagem de erro
$modo  = "lista";   // lista | formulario | confirmar

// Valores do formulário (vazios para um evento novo)
$evento = array(
    "id"                   => 0,
    "nome"                 => "",
    "descricao"            => "",
    "imagem"               => null,
    "local"                => "",
    "data_evento"          => "",
    "preco"                => "",
    "bilhetes_disponiveis" => ""
);

// ===== Ler um evento da base de dados pelo id (devolve null se não existir) =====
function lerEvento($ligacao, $id) {
    $stmt = $ligacao->prepare(
        "SELECT id, nome, descricao, imagem, local, data_evento, preco, bilhetes_disponiveis
         FROM eventos WHERE id = ?"
    );
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $linha = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $linha;
}

// ===== PEDIDOS POST: guardar (criar/editar) e apagar =====
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $acao = filter_input(INPUT_POST, "acao") ?? "";

    // ---------- APAGAR ----------
    if ($acao === "apagar") {
        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));

        if ($id === null || $id === false) {
            $erros["geral"] = "Pedido inválido.";
        } else {
            try {
                $existente = lerEvento($ligacao, $id);

                if ($existente === null) {
                    $erros["geral"] = "Este evento não existe.";
                } else {
                    // Não se apaga um evento que já tem reservas (a BD também o impede)
                    $stmt = $ligacao->prepare("SELECT COUNT(*) AS total FROM reservas WHERE evento_id = ?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $reservas = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if ($reservas["total"] > 0) {
                        $erros["geral"] = "Este evento já tem reservas e não pode ser apagado.";
                    } else {
                        $stmt = $ligacao->prepare("DELETE FROM eventos WHERE id = ?");
                        $stmt->bind_param("i", $id);
                        $stmt->execute();
                        $stmt->close();

                        // Apagar também o ficheiro da imagem
                        if ($existente["imagem"] !== null) {
                            $caminho = $pastaUploads . basename($existente["imagem"]);
                            if (file_exists($caminho)) {
                                unlink($caminho);
                            }
                        }

                        header("Location: /admin/eventos.php?ok=apagado");
                        exit;
                    }
                }
            } catch (mysqli_sql_exception $e) {
                error_log("Erro ao apagar o evento " . $id . ": " . $e->getMessage());
                $erros["geral"] = "Não foi possível apagar o evento. Tente mais tarde.";
            }
        }
    }

    // ---------- GUARDAR (criar ou editar) ----------
    if ($acao === "guardar") {
        $modo = "formulario";

        // id 0 = evento novo; id >= 1 = editar esse evento
        $id = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT, array("options" => array("min_range" => 0)));
        if ($id === null || $id === false) {
            $id = -1;
            $modo = "lista";
            $erros["geral"] = "Pedido inválido.";
        }

        // 1. Ir buscar cada campo ao formulário
        $evento["id"]                   = $id;
        $evento["nome"]                 = trim(filter_input(INPUT_POST, "nome") ?? "");
        $evento["descricao"]            = trim(filter_input(INPUT_POST, "descricao") ?? "");
        $evento["local"]                = trim(filter_input(INPUT_POST, "local") ?? "");
        $evento["data_evento"]          = trim(filter_input(INPUT_POST, "data_evento") ?? "");
        $evento["preco"]                = trim(filter_input(INPUT_POST, "preco") ?? "");
        $evento["bilhetes_disponiveis"] = trim(filter_input(INPUT_POST, "bilhetes_disponiveis") ?? "");

        // 2. Validar cada campo (Aula 7)
        if (!validarTexto($evento["nome"], 3, 150)) {
            $erros["nome"] = "O nome tem de ter entre 3 e 150 caracteres.";
        }
        if (!validarTexto($evento["descricao"], 10, 3000)) {
            $erros["descricao"] = "A descrição tem de ter entre 10 e 3000 caracteres.";
        }
        if (!validarTexto($evento["local"], 3, 150)) {
            $erros["local"] = "O local tem de ter entre 3 e 150 caracteres.";
        }
        if (!validarDataHora($evento["data_evento"])) {
            $erros["data_evento"] = "A data e a hora não são válidas.";
        }
        if (!validarPreco($evento["preco"])) {
            $erros["preco"] = "O preço tem de ser um valor entre 0 e 999999,99 (no máximo 2 casas decimais).";
        }
        $bilhetes = filter_var($evento["bilhetes_disponiveis"], FILTER_VALIDATE_INT,
            array("options" => array("min_range" => 0, "max_range" => 100000)));
        if ($bilhetes === false) {
            $erros["bilhetes_disponiveis"] = "Os bilhetes disponíveis têm de ser um número inteiro entre 0 e 100000.";
        }

        // 3. Se for para editar, o evento tem de existir
        $existente = null;
        if ($id >= 1 && !isset($erros["geral"])) {
            try {
                $existente = lerEvento($ligacao, $id);
                if ($existente === null) {
                    http_response_code(404);
                    $modo = "lista";
                    $erros["geral"] = "Este evento não existe.";
                }
            } catch (mysqli_sql_exception $e) {
                error_log("Erro ao ler o evento " . $id . ": " . $e->getMessage());
                $modo = "lista";
                $erros["geral"] = "Não foi possível guardar o evento. Tente mais tarde.";
            }
        }

        // 4. Imagem (opcional): só se foi escolhido um ficheiro
        $enviouImagem = isset($_FILES["imagem"]) && $_FILES["imagem"]["error"] !== UPLOAD_ERR_NO_FILE;
        if ($enviouImagem) {
            $erroImagem = validarImagem($_FILES["imagem"]);
            if ($erroImagem !== "") {
                $erros["imagem"] = $erroImagem;
            }
        }
        // Ao editar, a imagem atual mantém-se se não for enviada outra
        if ($existente !== null) {
            $evento["imagem"] = $existente["imagem"];
        }

        // 5. Se tudo é válido, guardar
        if (empty($erros)) {
            $imagemNova = null;
            try {
                if ($enviouImagem) {
                    // O tipo vê-se pelo conteúdo; o nome é novo e aleatório (nunca o do utilizador)
                    $info = getimagesize($_FILES["imagem"]["tmp_name"]);
                    $extensao = ($info[2] === IMAGETYPE_PNG) ? "png" : "jpg";
                    $imagemNova = bin2hex(random_bytes(8)) . "." . $extensao;

                    if (!move_uploaded_file($_FILES["imagem"]["tmp_name"], $pastaUploads . $imagemNova)) {
                        $imagemNova = null;
                        throw new Exception("Não foi possível guardar o ficheiro da imagem");
                    }
                    $evento["imagem"] = $imagemNova;
                }

                $dataBD = str_replace("T", " ", $evento["data_evento"]) . ":00";
                $preco  = (float) str_replace(",", ".", $evento["preco"]);

                if ($id === 0) {
                    $stmt = $ligacao->prepare(
                        "INSERT INTO eventos (nome, descricao, imagem, local, data_evento, preco, bilhetes_disponiveis)
                         VALUES (?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->bind_param("sssssdi", $evento["nome"], $evento["descricao"], $evento["imagem"],
                        $evento["local"], $dataBD, $preco, $bilhetes);
                    $resultadoOk = "criado";
                } else {
                    $stmt = $ligacao->prepare(
                        "UPDATE eventos SET nome = ?, descricao = ?, imagem = ?, local = ?,
                                data_evento = ?, preco = ?, bilhetes_disponiveis = ?
                         WHERE id = ?"
                    );
                    $stmt->bind_param("sssssdii", $evento["nome"], $evento["descricao"], $evento["imagem"],
                        $evento["local"], $dataBD, $preco, $bilhetes, $id);
                    $resultadoOk = "editado";
                }
                $stmt->execute();
                $stmt->close();

                // Se a imagem foi substituída, apaga-se a antiga
                if ($imagemNova !== null && $existente !== null && $existente["imagem"] !== null) {
                    $antiga = $pastaUploads . basename($existente["imagem"]);
                    if (file_exists($antiga)) {
                        unlink($antiga);
                    }
                }

                header("Location: /admin/eventos.php?ok=" . $resultadoOk);
                exit;

            } catch (Exception $e) {
                // Erro verdadeiro no log; ao utilizador, uma mensagem genérica (Aula 9)
                error_log("Erro ao guardar o evento: " . $e->getMessage());
                $erros["geral"] = "Não foi possível guardar o evento. Tente mais tarde.";

                // Se a BD falhou, não deixar a imagem nova órfã na pasta
                if ($imagemNova !== null && file_exists($pastaUploads . $imagemNova)) {
                    unlink($pastaUploads . $imagemNova);
                }
                // O formulário volta a mostrar a imagem que o evento tinha antes
                $evento["imagem"] = ($existente !== null) ? $existente["imagem"] : null;
            }
        }
    }

    // Ação desconhecida (ou pedido grande demais, que o PHP deixa sem campos)
    if ($acao !== "apagar" && $acao !== "guardar") {
        $erros["geral"] = "Pedido inválido.";
    }
}

// ===== PEDIDOS GET: lista, formulário (novo/editar) e confirmação de apagar =====
if ($_SERVER["REQUEST_METHOD"] === "GET") {

    $acaoGet = filter_input(INPUT_GET, "acao") ?? "";

    if ($acaoGet === "novo") {
        $modo = "formulario";

    } elseif ($acaoGet === "editar" || $acaoGet === "apagar") {
        $id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT, array("options" => array("min_range" => 1)));
        $linha = null;

        if ($id !== null && $id !== false) {
            try {
                $linha = lerEvento($ligacao, $id);
            } catch (mysqli_sql_exception $e) {
                error_log("Erro ao ler o evento " . $id . ": " . $e->getMessage());
                $erros["geral"] = "De momento não é possível mostrar o evento. Tente mais tarde.";
            }
        }

        if ($linha === null) {
            if (!isset($erros["geral"])) {
                http_response_code(404);
                $erros["geral"] = "Este evento não existe.";
            }
        } else {
            $evento = $linha;
            // Formato que o campo de data e hora do formulário espera
            $evento["data_evento"] = date("Y-m-d\TH:i", strtotime($linha["data_evento"]));
            $evento["preco"]       = number_format($linha["preco"], 2, ".", "");
            $modo = ($acaoGet === "editar") ? "formulario" : "confirmar";
        }
    }
}

// ===== Lista de eventos (quando não estamos num formulário nem numa confirmação) =====
$eventos = array();
if ($modo === "lista") {
    try {
        $stmt = $ligacao->prepare(
            "SELECT id, nome, local, data_evento, preco, bilhetes_disponiveis
             FROM eventos ORDER BY data_evento DESC"
        );
        $stmt->execute();
        $resultado = $stmt->get_result();
        while ($linha = $resultado->fetch_assoc()) {
            $eventos[] = $linha;
        }
        $stmt->close();
    } catch (mysqli_sql_exception $e) {
        error_log("Erro ao listar eventos no admin: " . $e->getMessage());
        $erros["geral"] = "De momento não é possível mostrar os eventos. Tente mais tarde.";
    }
}

// Mensagem de sucesso vinda do endereço (só aceita chaves da lista acima)
$chaveOk = filter_input(INPUT_GET, "ok") ?? "";
$mensagemOk = isset($mensagensOk[$chaveOk]) ? $mensagensOk[$chaveOk] : "";

// Erros dos campos (o erro "geral" mostra-se à parte, no topo)
$errosCampos = $erros;
unset($errosCampos["geral"]);

if ($modo === "formulario") {
    $tituloPagina = ((int) $evento["id"] >= 1) ? "Editar evento" : "Novo evento";
} elseif ($modo === "confirmar") {
    $tituloPagina = "Apagar evento";
} else {
    $tituloPagina = "Gerir eventos";
}
require_once __DIR__ . "/../../config/cabecalho.php";
?>

<?php if ($mensagemOk !== ""): ?>
    <p class="mensagem-ok"><?= htmlspecialchars($mensagemOk) ?></p>
<?php endif; ?>

<?php if (isset($erros["geral"])): ?>
    <p class="mensagem-erro"><?= htmlspecialchars($erros["geral"]) ?></p>
<?php endif; ?>


<?php if ($modo === "lista"): ?>

    <div class="barra-titulo">
        <h1>Gerir eventos</h1>
        <a class="botao" href="/admin/eventos.php?acao=novo">Novo evento</a>
    </div>

    <?php if (empty($eventos) && !isset($erros["geral"])): ?>
        <p class="mensagem-info">Ainda não há eventos.</p>
    <?php elseif (!empty($eventos)): ?>
        <div class="tabela-caixa">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Data</th>
                        <th>Local</th>
                        <th>Preço</th>
                        <th>Bilhetes</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($eventos as $linha): ?>
                        <tr>
                            <td><?= htmlspecialchars($linha["nome"]) ?></td>
                            <td><?= date("d/m/Y H:i", strtotime($linha["data_evento"])) ?></td>
                            <td><?= htmlspecialchars($linha["local"]) ?></td>
                            <td><?= number_format($linha["preco"], 2, ",", ".") ?> €</td>
                            <td><?= (int) $linha["bilhetes_disponiveis"] ?></td>
                            <td>
                                <a href="/admin/eventos.php?acao=editar&amp;id=<?= (int) $linha["id"] ?>">Editar</a>
                                &middot;
                                <a href="/admin/eventos.php?acao=apagar&amp;id=<?= (int) $linha["id"] ?>">Apagar</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>


<?php elseif ($modo === "confirmar"): ?>

    <h1>Apagar evento</h1>
    <p>Tem a certeza de que quer apagar o evento <strong><?= htmlspecialchars($evento["nome"]) ?></strong>?
       Esta ação não pode ser desfeita.</p>

    <form method="post" action="/admin/eventos.php" class="formulario-botoes">
        <input type="hidden" name="acao" value="apagar">
        <input type="hidden" name="id" value="<?= (int) $evento["id"] ?>">
        <button type="submit" class="botao botao-apagar">Sim, apagar</button>
        <a class="botao botao-cancelar" href="/admin/eventos.php">Cancelar</a>
    </form>


<?php else: ?>

    <h1><?= ((int) $evento["id"] >= 1) ? "Editar evento" : "Novo evento" ?></h1>

    <?php if (!empty($errosCampos)): ?>
        <ul class="mensagem-erro mensagem-lista">
            <?php foreach ($errosCampos as $erro): ?>
                <li><?= htmlspecialchars($erro) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <form method="post" action="/admin/eventos.php" enctype="multipart/form-data" class="formulario">
        <input type="hidden" name="acao" value="guardar">
        <input type="hidden" name="id" value="<?= (int) $evento["id"] ?>">

        <label>Nome
            <input type="text" name="nome" maxlength="150" value="<?= htmlspecialchars($evento["nome"]) ?>" required>
        </label>

        <label>Descrição
            <textarea name="descricao" rows="6" maxlength="3000" required><?= htmlspecialchars($evento["descricao"]) ?></textarea>
        </label>

        <label>Local
            <input type="text" name="local" maxlength="150" value="<?= htmlspecialchars($evento["local"]) ?>" required>
        </label>

        <label>Data e hora
            <input type="datetime-local" name="data_evento" value="<?= htmlspecialchars($evento["data_evento"]) ?>" required>
        </label>

        <label>Preço por bilhete (€)
            <input type="text" name="preco" value="<?= htmlspecialchars($evento["preco"]) ?>" required>
        </label>

        <label>Bilhetes disponíveis
            <input type="number" name="bilhetes_disponiveis" min="0" max="100000" value="<?= htmlspecialchars($evento["bilhetes_disponiveis"]) ?>" required>
        </label>

        <label>Imagem (JPG ou PNG, até 2 MB)
            <?php if ($evento["imagem"] !== null && $evento["imagem"] !== ""): ?>
                <span class="formulario-imagem">
                    Imagem atual:<br>
                    <img src="/uploads/<?= htmlspecialchars(basename($evento["imagem"])) ?>" alt="Imagem atual do evento" class="formulario-miniatura">
                    <br>Escolha outra para a substituir.
                </span>
            <?php endif; ?>
            <input type="file" name="imagem" accept="image/jpeg,image/png">
        </label>

        <div class="formulario-botoes">
            <button type="submit" class="botao">Guardar</button>
            <a class="botao botao-cancelar" href="/admin/eventos.php">Cancelar</a>
        </div>
    </form>

<?php endif; ?>

<?php require_once __DIR__ . "/../../config/rodape.php"; ?>

<?php
// ===== FUNÇÕES DE VALIDAÇÃO (Aula 7) =====

// Nome: obrigatório, entre 3 e 100 caracteres
function validarNome($nome) {
    return filter_var($nome, FILTER_VALIDATE_REGEXP,
        array("options" => array("regexp" => "/^.{3,100}$/u"))) !== false;
}

// Email: formato válido e no máximo 100 caracteres (tamanho da coluna na BD)
function validarEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false
        && strlen($email) <= 100;
}

// Password forte: 8 a 64 caracteres, com minúscula, maiúscula, número e símbolo
function validarPassword($password) {
    $padrao = '/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).{8,64}$/';
    return preg_match($padrao, $password) === 1;
}

// ===== FUNÇÕES DE VALIDAÇÃO DOS EVENTOS =====

// Texto com um número de caracteres entre $min e $max (aceita mudanças de linha)
function validarTexto($texto, $min, $max) {
    return filter_var($texto, FILTER_VALIDATE_REGEXP,
        array("options" => array("regexp" => "/^.{" . $min . "," . $max . "}$/su"))) !== false;
}

// Preço: número entre 0 e 999999,99 com no máximo 2 casas decimais (ponto ou vírgula)
function validarPreco($preco) {
    return preg_match('/^[0-9]{1,6}([.,][0-9]{1,2})?$/', $preco) === 1;
}

// Data e hora do formulário (AAAA-MM-DDTHH:MM): formato certo e data que existe
function validarDataHora($valor) {
    $padrao = '/^(20[0-9]{2})-([0-9]{2})-([0-9]{2})T([01][0-9]|2[0-3]):([0-5][0-9])$/';
    if (preg_match($padrao, $valor, $partes) !== 1) {
        return false;
    }
    // $partes[1] = ano, $partes[2] = mês, $partes[3] = dia
    return checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1]);
}

// Imagem enviada: devolve "" se estiver tudo bem, ou a mensagem de erro
function validarImagem($ficheiro) {
    // Maior do que o permitido pelo servidor ou pelo formulário
    if ($ficheiro["error"] === UPLOAD_ERR_INI_SIZE || $ficheiro["error"] === UPLOAD_ERR_FORM_SIZE) {
        return "A imagem não pode ter mais de 2 MB.";
    }
    if ($ficheiro["error"] !== UPLOAD_ERR_OK) {
        return "Não foi possível receber a imagem.";
    }
    // Tamanho: entre 1 byte e 2 MB
    if ($ficheiro["size"] < 1 || $ficheiro["size"] > 2 * 1024 * 1024) {
        return "A imagem não pode estar vazia nem ter mais de 2 MB.";
    }
    // Tipo: vê-se o conteúdo do ficheiro, não o nome que o utilizador lhe deu
    $info = getimagesize($ficheiro["tmp_name"]);
    if ($info === false) {
        return "O ficheiro enviado não é uma imagem.";
    }
    if ($info[2] !== IMAGETYPE_JPEG && $info[2] !== IMAGETYPE_PNG) {
        // $info["mime"] é o tipo que o PHP detetou no conteúdo (ex: image/webp)
        return "A imagem tem de ser JPG ou PNG (o ficheiro enviado é " . $info["mime"] . ").";
    }
    return "";
}

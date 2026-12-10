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
<?php
// Faz o mysqli lançar exceções quando há erros (para os podermos apanhar com try/catch)
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $ligacao = new mysqli("localhost", "root", "", "saw_eventos");
    $ligacao->set_charset("utf8mb4");
} catch (mysqli_sql_exception $e) {
    // O erro verdadeiro fica guardado no log (só nós vemos)
    error_log("Erro na ligação à base de dados: " . $e->getMessage());
    // O utilizador vê só uma mensagem genérica
    die("De momento não é possível aceder ao serviço. Tente mais tarde.");
}
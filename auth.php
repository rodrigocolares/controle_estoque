<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function usuario_logado() {
    return isset($_SESSION['usuario']);
}

function usuario_atual() {
    return $_SESSION['usuario'] ?? null;
}

function exigir_login() {
    if (!usuario_logado()) {
        header('Location: login.php');
        exit;
    }
}

function exigir_admin() {
    exigir_login();
    if (usuario_atual()['perfil'] !== 'admin') {
        http_response_code(403);
        echo "Acesso negado.";
        exit;
    }
}

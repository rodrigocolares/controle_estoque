<?php
include 'auth.php';
include 'csrf.php';

function middleware_proteger_rota_admin() {
    exigir_login();
    exigir_admin();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validar_csrf($_POST['csrf'] ?? '')) {
            die('CSRF inválido');
        }
    }
}

function middleware_proteger_rota_usuario() {
    exigir_login();
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!validar_csrf($_POST['csrf'] ?? '')) {
            die('CSRF inválido');
        }
    }
}

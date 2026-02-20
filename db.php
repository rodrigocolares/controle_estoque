<?php
//ini_set('display_errors', 1); 
//error_reporting(E_ALL);
$dsn = 'host;dbname=nome_banco;charset=utf8mb4';
$user = 'nome_user';
$pass = 'senha';

try {
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die('Erro de conexão: ' . $e->getMessage());
}

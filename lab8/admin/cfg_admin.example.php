<?php
$db_host = '127.0.0.1';
$db_port = '3306';
$db_name = 'moja_strona';
$db_user = 'TWOJ_ADMIN';
$db_pass = 'TWOJE_HASLO_ADMINA';

$admin_login = 'TWOJ_LOGIN';
$admin_hash = 'TWOJ_HASH';

$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=utf8mb4";

try {
    $pdo_admin = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    error_log('Błąd połączenia z bazą (admin): ' . $e->getMessage());
    http_response_code(500);
    exit('500 Internal Server Error – błąd połączenia z bazą danych');
}
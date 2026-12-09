<?php
$auth_host = '127.0.0.1';
$auth_port = '3306';
$auth_dbname = 'moja_strona';
$auth_user = 'TWOJ_UZYTKOWNIK';
$auth_pass = 'TWOJE_HASLO';

$dsn_auth = "mysql:host=$auth_host;port=$auth_port;dbname=$auth_dbname;charset=utf8mb4";

try {
    $pdo_auth = new PDO($dsn_auth, $auth_user, $auth_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_EMULATE_PREPARES => false
    ]);
} catch (PDOException $e) {
    error_log('Błąd połączenia z bazą (auth): ' . $e->getMessage());
    http_response_code(500);
    exit('500 Internal Server Error – błąd połączenia z bazą danych');
}
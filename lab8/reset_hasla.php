<?php
session_start();
require_once __DIR__ . '/cfg_auth.php';
require_once __DIR__ . '/cfg_mail.php';
require_once __DIR__ . '/contact.php';
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');



if (empty($_SESSION['csrf_reset'])) {
    $_SESSION['csrf_reset'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['csrf_zmiana_hasla'])) {
    $_SESSION['csrf_zmiana_hasla'] = bin2hex(random_bytes(32));
}

$kodZGet = $_GET['token'] ?? null;
$kodZPost = $_POST['token'] ?? null;
$widok = 'prosba';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['prosba_o_reset'])) {
    PrzypomnijHaslo($pdo_auth);
}
$blad = $_SESSION['reset_blad'] ?? '';
$komunikat = $_SESSION['reset_komunikat'] ?? '';
unset($_SESSION['reset_blad'], $_SESSION['reset_komunikat']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['zmien_haslo'])) {
    $tokenCsrf = $_POST['csrf_zmiana_hasla'] ?? null;
    if (!is_string($tokenCsrf) || !hash_equals($_SESSION['csrf_zmiana_hasla'], $tokenCsrf)) {
        http_response_code(403); exit('Błąd CSRF');
    }

    if (!is_string($kodZPost) || !preg_match('/^[a-f0-9]{64}$/', $kodZPost)) {
        http_response_code(400); $blad = "Nieprawidłowy format kodu.";
        $widok = 'prosba';
    } else {
        $haslo1 = $_POST['haslo1'] ?? '';
        $haslo2 = $_POST['haslo2'] ?? '';

        if (!is_string($haslo1) || !is_string($haslo2) || $haslo1 !== $haslo2) {
            http_response_code(400); $blad = "Hasła nie są identyczne.";
            $widok = 'nowe_haslo';
        } elseif (mb_strlen($haslo1, 'UTF-8') < 12 || strlen($haslo1) > 72) {
            http_response_code(400); $blad = "Hasło musi mieć od 12 do 72 bajtów.";
            $widok = 'nowe_haslo';
        } else {
            $hashKodu = hash('sha256', $kodZPost);
            $nowyHashHasla = password_hash($haslo1, PASSWORD_DEFAULT);

            try {
                $stmt = $pdo_auth->prepare('
                    UPDATE admin_accounts 
                    SET password_hash = :pass, reset_token_hash = NULL, reset_expires_at = NULL, session_version = session_version + 1 
                    WHERE reset_token_hash = :hash AND reset_expires_at > UTC_TIMESTAMP()
                ');
                $stmt->execute(['pass' => $nowyHashHasla, 'hash' => $hashKodu]);

                if ($stmt->rowCount() === 1) {
                    header('Location: admin/admin.php?reset=1', true, 303);
                    exit;
                } else {
                    http_response_code(400);
                    $blad = "Kod jest nieprawidłowy, został już użyty lub wygasł.";
                    $widok = 'prosba';
                }
            } catch (PDOException $e) {
                error_log("Błąd resetu hasła: " . $e->getMessage());
                http_response_code(500);
                $blad = "Wewnętrzny błąd serwera.";
                $widok = 'prosba';
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['token']) && $widok !== 'nowe_haslo') {
    if (!is_string($kodZGet) || !preg_match('/^[a-f0-9]{64}$/', $kodZGet)) {
        http_response_code(400);
        $blad = "Link jest nieprawidłowy lub wygasł.";
        $widok = 'prosba';
    } else {
        $hashKodu = hash('sha256', $kodZGet);
        $stmt = $pdo_auth->prepare('SELECT id FROM admin_accounts WHERE reset_token_hash = :hash AND reset_expires_at > UTC_TIMESTAMP()');
        $stmt->execute(['hash' => $hashKodu]);

        if ($stmt->fetch()) {
            $widok = 'nowe_haslo';
        } else {
            http_response_code(400);
            $blad = "Link jest nieprawidłowy lub wygasł.";
            $widok = 'prosba';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <title>Reset hasła</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
<header>
    <h1>Reset hasła</h1>
</header>
<main>
    <p><a href="admin/admin.php">Powrót do logowania</a></p>

    <?php if ($blad): ?>
        <p style="color: red; font-weight: bold;"><?php echo htmlspecialchars($blad, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <?php if ($widok === 'prosba'): ?>
        <?php if ($komunikat): ?>
            <p style="color: green; font-weight: bold;"><?php echo htmlspecialchars($komunikat, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php else: ?>
            <h2>Podaj e-mail</h2>
            <form method="post" class="formularz-cms">
                <input type="hidden" name="csrf_reset" value="<?php echo htmlspecialchars($_SESSION['csrf_reset'], ENT_QUOTES, 'UTF-8'); ?>">
                <div>
                    <label for="email">Adres e-mail przypisany do konta:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <button type="submit" name="prosba_o_reset" value="1">Wyślij link resetujący</button>
            </form>
        <?php endif; ?>

    <?php elseif ($widok === 'nowe_haslo'): ?>
        <h2>Ustaw nowe hasło</h2>
        <form method="post" class="formularz-cms">
            <input type="hidden" name="csrf_zmiana_hasla" value="<?php echo htmlspecialchars($_SESSION['csrf_zmiana_hasla'], ENT_QUOTES, 'UTF-8'); ?>">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($kodZGet ?? $kodZPost, ENT_QUOTES, 'UTF-8'); ?>">

            <div>
                <label for="haslo1">Nowe hasło (od 12 do 72 znaków):</label>
                <input type="password" id="haslo1" name="haslo1" required minlength="12" maxlength="72">
            </div>
            <div>
                <label for="haslo2">Powtórz nowe hasło:</label>
                <input type="password" id="haslo2" name="haslo2" required minlength="12" maxlength="72">
            </div>
            <button type="submit" name="zmien_haslo" value="1">Zmień hasło</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
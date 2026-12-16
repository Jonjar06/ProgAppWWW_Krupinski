<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/cfg_mail.php';

function wyslijMail($odbiorca, $temat, $tresc, $reply_to = '')
{
    global $mail_host, $mail_port, $mail_user, $mail_pass, $mail_from;
    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = $mail_host;
        $mail->SMTPAuth = false;
        $mail->Port = $mail_port;
        $mail->CharSet = 'UTF-8';
        $mail->setFrom($mail_from, 'Sklep z Ciężarami');
        $mail->addAddress($odbiorca);
        if (!empty($reply_to)) {
            $mail->addReplyTo($reply_to);
        }
        $mail->isHTML(false);
        $mail->Subject = $temat;
        $mail->Body = $tresc;
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Błąd wysyłki maila: " . $mail->ErrorInfo);
        throw new Exception("Nie udało się wysłać wiadomości.");
    }
}
function PokazKontakt()
{
    if (empty($_SESSION['csrf_kontakt'])) {
        $_SESSION['csrf_kontakt'] = bin2hex(random_bytes(32));
    }

    if (isset($_GET['status']) && $_GET['status'] === 'wyslano') {
        echo "<p style='color: green; font-weight: bold;'>Wiadomość została wysłana pomyślnie!</p>";
        return;
    }

    $email = $_SESSION['kontakt_dane']['email'] ?? '';
    $temat = $_SESSION['kontakt_dane']['temat'] ?? '';
    $tresc = $_SESSION['kontakt_dane']['tresc'] ?? '';
    $blad = $_SESSION['kontakt_blad'] ?? '';
    $bladSerwera = $_SESSION['kontakt_blad_serwera'] ?? '';

    unset($_SESSION['kontakt_dane'], $_SESSION['kontakt_blad'], $_SESSION['kontakt_blad_serwera']);
    ?>
    <h3>Formularz kontaktowy</h3>

    <?php if ($bladSerwera): ?>
        <p style="color: red; font-weight: bold;">503 Service Unavailable: Przepraszamy, wysyłka wiadomości jest chwilowo niemożliwa.</p>
    <?php endif; ?>

    <?php if ($blad): ?>
        <p style="color: red; font-weight: bold;"><?php echo htmlspecialchars($blad, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <form method="post" action="index.php?idp=kontakt" class="formularz-cms">
        <input type="hidden" name="csrf_kontakt" value="<?php echo htmlspecialchars($_SESSION['csrf_kontakt'], ENT_QUOTES, 'UTF-8'); ?>">

        <div>
            <label for="k_email">Twój adres e-mail:</label>
            <input type="email" id="k_email" name="email" required value="<?php echo htmlspecialchars($email, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div>
            <label for="k_temat">Temat (3-120 znaków):</label>
            <input type="text" id="k_temat" name="temat" required minlength="3" maxlength="120" value="<?php echo htmlspecialchars($temat, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div>
            <label for="k_tresc">Treść wiadomości (10-2000 znaków):</label>
            <textarea id="k_tresc" name="tresc" required minlength="10" maxlength="2000" rows="6"><?php echo htmlspecialchars($tresc, ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <button type="submit" name="wyslij_kontakt" value="1">Wyślij wiadomość</button>
    </form>
    <?php
}
/**
 * Waliduje dane formularza kontaktowego.
 *
 * @param mixed $email Adres e-mail klienta.
 * @param mixed $temat Temat wiadomości.
 * @param mixed $tresc Treść wiadomości.
 * @return array Tablica z kluczami 'blad' i 'dane'.
 */
function WalidujKontakt($email, $temat, $tresc)
{
    if (!is_string($email) || !is_string($temat) || !is_string($tresc)) {
        return ['blad' => 'Nieprawidłowe dane wejściowe.', 'dane' => null];
    }

    $email = trim($email);
    $temat = trim($temat);
    $tresc = trim($tresc);
    $dane = ['email' => $email, 'temat' => $temat, 'tresc' => $tresc];

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return ['blad' => 'Podaj poprawny adres e-mail.', 'dane' => $dane];
    }

    if (mb_strlen($temat, 'UTF-8') < 3 || mb_strlen($temat, 'UTF-8') > 120) {
        return ['blad' => 'Temat musi mieć od 3 do 120 znaków.', 'dane' => $dane];
    }

    if (mb_strlen($tresc, 'UTF-8') < 10 || mb_strlen($tresc, 'UTF-8') > 2000) {
        return ['blad' => 'Treść musi mieć od 10 do 2000 znaków.', 'dane' => $dane];
    }

    return ['blad' => '', 'dane' => $dane];
}
function wyslijMailKontakt()
{
    global $kodHttp;

    $token = $_POST['csrf_kontakt'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_kontakt'] ?? '', $token)) {
        $kodHttp = 403;
        $blad = "Nieprawidłowy token CSRF.";
        return;
    }
    $teraz = time();
    if (isset($_SESSION['ostatni_kontakt']) && ($teraz - $_SESSION['ostatni_kontakt']) < 30) {
        $kodHttp = 429;
        $_SESSION['kontakt_blad'] = "Zbyt szybka ponowna próba. Poczekaj 30 sekund.";
        return;
    }
    $email = $_POST['email'] ?? null;
    $temat = $_POST['temat'] ?? null;
    $tresc = $_POST['tresc'] ?? null;

    $_SESSION['kontakt_dane'] = [
            'email' => is_string($email) ? $email : '',
            'temat' => is_string($temat) ? $temat : '',
            'tresc' => is_string($tresc) ? $tresc : ''
    ];

    $wynik = WalidujKontakt($email, $temat, $tresc);
    if ($wynik['blad'] !== '') {
        $kodHttp = 400;
        $_SESSION['kontakt_blad'] = $wynik['blad'];
        return;
    }

    $email = $wynik['dane']['email'];
    $temat = $wynik['dane']['temat'];
    $tresc = $wynik['dane']['tresc'];
    global $mail_to;
    $stalyTemat = "Nowa wiadomość z formularza kontaktowego";
    $pelnaTresc = "Temat od klienta: " . $temat . "\n\nTreść:\n" . $tresc;
    try {
        wyslijMail($mail_to, $stalyTemat, $pelnaTresc, $email);
        $_SESSION['ostatni_kontakt'] = time();
        $_SESSION['csrf_kontakt'] = bin2hex(random_bytes(32));
        unset($_SESSION['kontakt_dane']);
        header('Location: index.php?idp=kontakt&status=wyslano', true, 303);
        exit;
    } catch (Exception $e) {
        $kodHttp = 503;
        $_SESSION['kontakt_blad_serwera'] = true;
        return;
    }
}
function PrzypomnijHaslo($pdo_auth) {
    $token = $_POST['csrf_reset'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_reset'] ?? '', $token)) {
        http_response_code(403);
        exit('403 Forbidden – nieprawidłowy token CSRF.');
    }

    $teraz = time();
    if (isset($_SESSION['ostatni_reset']) && ($teraz - $_SESSION['ostatni_reset']) < 30) {
        http_response_code(429);
        $_SESSION['reset_blad'] = "Zbyt szybka ponowna próba. Poczekaj 30 sekund.";
        return;
    }

    $email = $_POST['email'] ?? null;
    if (!is_string($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        http_response_code(400);
        $_SESSION['reset_blad'] = "Podaj poprawny adres e-mail.";
        return;
    }

    $_SESSION['ostatni_reset'] = time();
    $_SESSION['reset_komunikat'] = "Jeśli adres należy do konta, sprawdź skrzynkę.";

    try {
        $stmt = $pdo_auth->prepare('SELECT id FROM admin_accounts WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($admin) {
            $kod = bin2hex(random_bytes(32));
            $hashKodu = hash('sha256', $kod);

            $stmtUpdate = $pdo_auth->prepare('UPDATE admin_accounts SET reset_token_hash = :hash, reset_expires_at = DATE_ADD(UTC_TIMESTAMP(), INTERVAL 15 MINUTE) WHERE id = :id');
            $stmtUpdate->execute(['hash' => $hashKodu, 'id' => $admin['id']]);

            global $app_base_url;
            $link = $app_base_url . "reset_hasla.php?token=" . $kod;

            $tresc = "Otrzymaliśmy prośbę o zresetowanie hasła.\n\n";
            $tresc .= "Kliknij w poniższy link, aby ustawić nowe hasło (ważny 15 minut):\n";
            $tresc .= $link . "\n\n";
            $tresc .= "Jeśli to nie Ty, zignoruj tę wiadomość.";

            wyslijMail($email, "Reset hasła w CMS", $tresc);
        }
    } catch (Exception $e) {
        error_log("Błąd resetu hasła: " . $e->getMessage());
    }
    header('Location: reset_hasla.php?status=wyslano', true, 303);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['wyslij_kontakt'])) {
    wyslijMailKontakt();
}
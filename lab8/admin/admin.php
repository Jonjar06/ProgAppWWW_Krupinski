<?php
session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
]);
session_start();

if (empty($_SESSION['csrf_admin'])) {
    $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
}

$blad_logowania = '';
$blad_formularza = '';
$komunikat = '';
$blad_serwera = false;
$kod_http = 200;

$komunikatyMapa = [
        'zapisano' => 'Zmiany zostały zapisane.',
        'dodano'   => 'Nowa podstrona została dodana.',
        'usunieto' => 'Podstrona została usunięta.'
];
if (isset($_GET['komunikat']) && is_string($_GET['komunikat']) && isset($komunikatyMapa[$_GET['komunikat']])) {
    $komunikat = $komunikatyMapa[$_GET['komunikat']];
}

try {
    require_once __DIR__ . '/../vendor/autoload.php';
    require_once __DIR__ . '/cfg_admin.php';
    require_once __DIR__ . '/../cfg_auth.php';
} catch (Throwable $e) {
    error_log('Błąd inicjalizacji panelu CMS: ' . $e->getMessage());
    $blad_serwera = true;
    $kod_http = 500;
}

function OczyscHtml(string $brudnyHtml): string {
    $config = HTMLPurifier_Config::createDefault();
    $config->set('Core.Encoding', 'UTF-8');
    $config->set('Attr.EnableID', true);
    $config->set('HTML.SafeIframe', true);
    $config->set('URI.SafeIframeRegexp', '%^https://(www\.)?youtube\.com/embed/[a-zA-Z0-9_-]+%');
    $config->set('Attr.AllowedFrameTargets', ['_blank']);

    $config->set('HTML.DefinitionID', 'cms-sklep-def');
    $config->set('HTML.DefinitionRev', 1);
    if ($def = $config->maybeGetRawHTMLDefinition()) {
        $def->addElement('section', 'Block', 'Flow', 'Common');
        $def->addElement('article', 'Block', 'Flow', 'Common');
        $def->addElement('form', 'Block', 'Flow', 'Common', [
                'action' => 'URI',
                'method' => 'Enum#get,post'
        ]);
        $def->addElement('label', 'Inline', 'Inline', 'Common', [
                'for' => 'Text'
        ]);
        $def->addElement('input', 'Inline', 'Empty', 'Common', [
                'type' => 'Text',
                'name' => 'Text',
                'value' => 'Text',
                'placeholder' => 'Text',
                'required' => 'Bool',
                'min' => 'Text',
                'max' => 'Text',
                'step' => 'Text'
        ]);
        $def->addElement('select', 'Inline', 'Optional: option', 'Common', [
                'name' => 'Text',
                'required' => 'Bool'
        ]);
        $def->addElement('option', 'Inline', 'Inline', 'Common', [
                'value' => 'Text',
                'selected' => 'Bool'
        ]);
        $def->addElement('textarea', 'Inline', 'Inline', 'Common', [
                'name' => 'Text',
                'required' => 'Bool',
                'minlength' => 'Number',
                'maxlength' => 'Number',
                'rows' => 'Number',
                'cols' => 'Number'
        ]);
        $def->addElement('button', 'Inline', 'Inline', 'Common', [
                'type' => 'Enum#button,submit,reset',
                'name' => 'Text',
                'value' => 'Text'
        ]);
        $def->addAttribute('iframe', 'allowfullscreen', 'Bool');
        $def->addAttribute('button', 'aria-pressed', 'Text');
        $def->addAttribute('p', 'aria-live', 'Text');
        $def->addAttribute('p', 'role', 'Text');
        $def->addAttribute('strong', 'role', 'Text');
    }

    $purifier = new HTMLPurifier($config);
    return $purifier->purify($brudnyHtml);
}

$zalogowany = false;
if (isset($_SESSION['admin_zalogowany']) && $_SESSION['admin_zalogowany'] === true) {
    try {
        $stmtAuth = $pdo_auth->prepare('SELECT session_version FROM admin_accounts WHERE id = :id LIMIT 1');
        $stmtAuth->execute(['id' => $_SESSION['admin_id']]);
        $authCheck = $stmtAuth->fetch(PDO::FETCH_ASSOC);

        if ($authCheck && (int)$authCheck['session_version'] === (int)$_SESSION['admin_session_version']) {
            $zalogowany = true;
        } else {
            unset($_SESSION['admin_zalogowany'], $_SESSION['admin_id'], $_SESSION['admin_session_version'], $_SESSION['csrf_admin']);
        }
    } catch (PDOException $e) {
        error_log('Błąd weryfikacji sesji admina: ' . $e->getMessage());
    }
}
$dozwoloneAkcje = ['lista', 'dodaj', 'edytuj', 'usun'];
$akcjaParam = $_GET['akcja'] ?? 'lista';
$akcja = (is_string($akcjaParam) && in_array($akcjaParam, $dozwoloneAkcje, true)) ? $akcjaParam : 'lista';
$rekordAkcji = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$blad_serwera) {
    $token = $_POST['csrf_admin'] ?? null;
    if (!is_string($token) || !hash_equals($_SESSION['csrf_admin'], $token)) {
        http_response_code(403);
        exit('403 Forbidden – nieprawidłowy token CSRF.');
    }

    if (isset($_POST['wyloguj'])) {
        unset($_SESSION['admin_id'], $_SESSION['admin_session_version']);
        unset($_SESSION['admin_zalogowany'], $_SESSION['csrf_admin']);
        session_regenerate_id(true);
        header('Location: admin.php', true, 303);
        exit;
    }

    if (isset($_POST['login'])) {
        $login = $_POST['login'] ?? '';
        $haslo = $_POST['haslo'] ?? '';

        if (!is_string($login) || !is_string($haslo)) {
            $kod_http = 400;
            $blad_logowania = 'Nieprawidłowy format danych.';
        } else {
            $stmt = $pdo_auth->prepare('SELECT id, password_hash, session_version FROM admin_accounts WHERE login = :login LIMIT 1');
            $stmt->execute(['login' => $login]);
            $admin = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($admin && password_verify($haslo, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_zalogowany'] = true;
                $_SESSION['admin_id'] = $admin['id'];
                $_SESSION['admin_session_version'] = $admin['session_version'];
                $_SESSION['csrf_admin'] = bin2hex(random_bytes(32));
                header('Location: admin.php', true, 303);
                exit;
            } else {
                $blad_logowania = 'Nieprawidłowy login lub hasło';
            }
        }
    }

    if (isset($_POST['zapisz_edycje'])) {
        if (!$zalogowany) {
            http_response_code(403);
            exit('403 Forbidden – brak uprawnień.');
        }

        $akcja = 'edytuj';
        $rawId = $_POST['id'] ?? null;
        $id = (!is_array($rawId)) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
        $tytul = $_POST['page_title'] ?? null;
        $tresc = $_POST['page_content'] ?? null;
        $status = isset($_POST['status']) ? ($_POST['status'] === '1' ? 1 : null) : 0;

        if ($id === false || !is_string($tytul) || !is_string($tresc) || $status === null) {
            $kod_http = 400;
            $blad_formularza = 'Nieprawidłowe dane formularza.';
        } else {
            $tytulPrzyciety = trim($tytul);
            $czystaTresc = OczyscHtml($tresc);

            if ($tytulPrzyciety === '' || mb_strlen($tytulPrzyciety, 'UTF-8') > 255) {
                $kod_http = 400;
                $blad_formularza = 'Tytuł musi mieć od 1 do 255 znaków.';
            } elseif (trim($czystaTresc) === '' || strlen($czystaTresc) > 60000) {
                $kod_http = 400;
                $blad_formularza = 'Treść po oczyszczeniu nie może być pusta ani przekraczać 60 000 bajtów.';
            } else {
                try {
                    $stmtCheck = $pdo_admin->prepare('SELECT id, alias, page_title, page_content, status FROM page_list WHERE id = :id LIMIT 1');
                    $stmtCheck->execute(['id' => $id]);
                    $rekordAkcji = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                    if (!$rekordAkcji) {
                        $kod_http = 404;
                        $blad_formularza = 'Nie znaleziono podstrony o podanym ID.';
                    } elseif ($rekordAkcji['alias'] === 'glowna' && $status === 0) {
                        $kod_http = 409;
                        $blad_formularza = 'Strony głównej (glowna) nie wolno wyłączyć.';
                    } else {
                        $stmtUpdate = $pdo_admin->prepare(
                                'UPDATE page_list SET page_title = :tytul, page_content = :tresc, status = :status WHERE id = :id'
                        );
                        $stmtUpdate->execute([
                                'tytul' => $tytulPrzyciety,
                                'tresc' => $czystaTresc,
                                'status' => $status,
                                'id' => $id
                        ]);

                        header('Location: admin.php?komunikat=zapisano', true, 303);
                        exit;
                    }
                } catch (PDOException $e) {
                    error_log('Błąd aktualizacji podstrony: ' . $e->getMessage());
                    $kod_http = 500;
                    $blad_serwera = true;
                }
            }
        }
    }

    if (isset($_POST['zapisz_nowa'])) {
        if (!$zalogowany) {
            http_response_code(403);
            exit('403 Forbidden – brak uprawnień.');
        }

        $akcja = 'dodaj';
        $alias = $_POST['alias'] ?? null;
        $tytul = $_POST['page_title'] ?? null;
        $tresc = $_POST['page_content'] ?? null;
        $status = isset($_POST['status']) ? ($_POST['status'] === '1' ? 1 : null) : 0;

        if (!is_string($alias) || !is_string($tytul) || !is_string($tresc) || $status === null) {
            $kod_http = 400;
            $blad_formularza = 'Nieprawidłowe dane formularza.';
        } elseif (!preg_match('/^[a-z0-9-]{1,20}$/', $alias)) {
            $kod_http = 400;
            $blad_formularza = 'Alias musi mieć 1–20 znaków (małe litery a-z, cyfry lub łączniki).';
        } else {
            $tytulPrzyciety = trim($tytul);
            $czystaTresc = OczyscHtml($tresc);

            if ($tytulPrzyciety === '' || mb_strlen($tytulPrzyciety, 'UTF-8') > 255) {
                $kod_http = 400;
                $blad_formularza = 'Tytuł musi mieć od 1 do 255 znaków.';
            } elseif (trim($czystaTresc) === '' || strlen($czystaTresc) > 60000) {
                $kod_http = 400;
                $blad_formularza = 'Treść po oczyszczeniu nie może być pusta ani przekraczać 60 000 bajtów.';
            } else {
                try {
                    $stmtInsert = $pdo_admin->prepare(
                            'INSERT INTO page_list (alias, page_title, page_content, status) VALUES (:alias, :tytul, :tresc, :status)'
                    );
                    $stmtInsert->execute([
                            'alias' => $alias,
                            'tytul' => $tytulPrzyciety,
                            'tresc' => $czystaTresc,
                            'status' => $status
                    ]);

                    header('Location: admin.php?komunikat=dodano', true, 303);
                    exit;
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        $kod_http = 409;
                        $blad_formularza = 'Podstrona o podanym aliasie już istnieje.';
                    } else {
                        error_log('Błąd dodawania podstrony: ' . $e->getMessage());
                        $kod_http = 500;
                        $blad_serwera = true;
                    }
                }
            }
        }
    }

    if (isset($_POST['potwierdz_usun'])) {
        if (!$zalogowany) {
            http_response_code(403);
            exit('403 Forbidden – brak uprawnień.');
        }

        $akcja = 'usun';
        $rawId = $_POST['id'] ?? null;
        $id = (!is_array($rawId)) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

        if ($id === false) {
            $kod_http = 400;
            $blad_formularza = 'Nieprawidłowy identyfikator podstrony.';
        } else {
            try {
                $stmtCheck = $pdo_admin->prepare('SELECT id, alias, page_title FROM page_list WHERE id = :id LIMIT 1');
                $stmtCheck->execute(['id' => $id]);
                $rekordAkcji = $stmtCheck->fetch(PDO::FETCH_ASSOC);

                if (!$rekordAkcji) {
                    $kod_http = 404;
                    $blad_formularza = 'Nie znaleziono podstrony o podanym ID.';
                } elseif ($rekordAkcji['alias'] === 'glowna') {
                    $kod_http = 409;
                    $blad_formularza = 'Strony głównej (glowna) nie wolno usunąć.';
                } else {
                    $stmtDelete = $pdo_admin->prepare('DELETE FROM page_list WHERE id = :id');
                    $stmtDelete->execute(['id' => $id]);

                    header('Location: admin.php?komunikat=usunieto', true, 303);
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Błąd usuwania podstrony: ' . $e->getMessage());
                $kod_http = 500;
                $blad_serwera = true;
            }
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'GET' && $zalogowany && !$blad_serwera && in_array($akcja, ['edytuj', 'usun'], true)) {
    $rawId = $_GET['id'] ?? null;
    $id = (!is_array($rawId)) ? filter_var($rawId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;

    if ($id === false) {
        $kod_http = 400;
        $blad_formularza = 'Nieprawidłowy identyfikator podstrony.';
    } else {
        try {
            $stmt = $pdo_admin->prepare('SELECT id, alias, page_title, page_content, status FROM page_list WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $id]);
            $rekordAkcji = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$rekordAkcji) {
                $kod_http = 404;
                $blad_formularza = 'Nie znaleziono podstrony o podanym ID.';
            } elseif ($akcja === 'usun' && $rekordAkcji['alias'] === 'glowna') {
                $kod_http = 409;
                $blad_formularza = 'Strony głównej (glowna) nie wolno usunąć.';
            }
        } catch (PDOException $e) {
            error_log('Błąd odczytu podstrony: ' . $e->getMessage());
            $kod_http = 500;
            $blad_serwera = true;
        }
    }
}

function FormularzLogowania(string $blad, string $csrf): void {
    if ($blad !== '') {
        echo '<p style="color: red; font-weight: bold;">' . htmlspecialchars($blad, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    ?>
    <form method="post" action="admin.php" class="formularz-cms">
        <input type="hidden" name="csrf_admin" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
        <div>
            <label for="login">Login:</label>
            <input type="text" id="login" name="login" required>
        </div>
        <div>
            <label for="haslo">Hasło:</label>
            <input type="password" id="haslo" name="haslo" required>
        </div>
        <button type="submit">Zaloguj</button>
    </form>
    <p style="margin-top: 15px;"><a href="../reset_hasla.php">Nie pamiętam hasła</a></p>
    <?php
}

function ListaPodstron(PDO $pdo): void {
    $stmt = $pdo->query('SELECT id, alias, page_title, status FROM page_list ORDER BY id');
    ?>
    <p>
        <a href="admin.php?akcja=dodaj">Nowa podstrona</a> |
        <a href="../index.php">Wróć do sklepu</a>
    </p>
    <table>
        <thead>
        <tr>
            <th scope="col">ID</th>
            <th scope="col">Alias</th>
            <th scope="col">Tytuł</th>
            <th scope="col">Status</th>
            <th scope="col">Akcje</th>
        </tr>
        </thead>
        <tbody>
        <?php while ($wiersz = $stmt->fetch(PDO::FETCH_ASSOC)): ?>
            <?php
            $id = (int)$wiersz['id'];
            $statusTekst = ((int)$wiersz['status'] === 1) ? 'Opublikowana' : 'Szkic';
            ?>
            <tr>
                <td><?php echo $id; ?></td>
                <td><?php echo htmlspecialchars($wiersz['alias'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo htmlspecialchars($wiersz['page_title'], ENT_QUOTES, 'UTF-8'); ?></td>
                <td><?php echo $statusTekst; ?></td>
                <td>
                    <a href="admin.php?akcja=edytuj&id=<?php echo $id; ?>">Edytuj</a> |
                    <a href="admin.php?akcja=usun&id=<?php echo $id; ?>">Usuń</a>
                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>
    <?php
}

function FormularzPodstrony(array $dane, string $csrf, bool $czyNowa, string $blad = ''): void {
    $alias = (isset($_POST['alias']) && is_string($_POST['alias'])) ? $_POST['alias'] : ($dane['alias'] ?? '');
    $tytul = (isset($_POST['page_title']) && is_string($_POST['page_title'])) ? $_POST['page_title'] : ($dane['page_title'] ?? '');
    $tresc = (isset($_POST['page_content']) && is_string($_POST['page_content'])) ? $_POST['page_content'] : ($dane['page_content'] ?? '');
    $status = ($_SERVER['REQUEST_METHOD'] === 'POST') ? (isset($_POST['status']) ? 1 : 0) : (int)($dane['status'] ?? 0);

    $actionUrl = $czyNowa ? 'admin.php?akcja=dodaj' : 'admin.php?akcja=edytuj&id=' . (int)$dane['id'];
    $przyciskNazwa = $czyNowa ? 'zapisz_nowa' : 'zapisz_edycje';
    $przyciskTekst = $czyNowa ? 'Dodaj podstronę' : 'Zapisz zmiany';

    if ($blad !== '') {
        echo '<p style="color: red; font-weight: bold;">' . htmlspecialchars($blad, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    ?>
    <form method="post" action="<?php echo $actionUrl; ?>" class="formularz-cms">
        <input type="hidden" name="csrf_admin" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
        <?php if (!$czyNowa): ?>
            <input type="hidden" name="id" value="<?php echo (int)$dane['id']; ?>">
        <?php endif; ?>

        <div>
            <label for="alias"><?php echo $czyNowa ? 'Alias (1–20 małych liter a-z, cyfr lub łączników):' : 'Alias (bez możliwości zmiany):'; ?></label>
            <?php if ($czyNowa): ?>
                <input type="text" id="alias" name="alias" maxlength="20" pattern="[a-z0-9-]{1,20}" required
                       value="<?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?>">
            <?php else: ?>
                <input type="text" id="alias" value="<?php echo htmlspecialchars($alias, ENT_QUOTES, 'UTF-8'); ?>" disabled>
            <?php endif; ?>
        </div>

        <div>
            <label for="page_title">Tytuł podstrony:</label>
            <input type="text" id="page_title" name="page_title" maxlength="255" required
                   value="<?php echo htmlspecialchars($tytul, ENT_QUOTES, 'UTF-8'); ?>">
        </div>

        <div>
            <label for="page_content">Treść HTML:</label>
            <textarea id="page_content" name="page_content" rows="12" required><?php echo htmlspecialchars($tresc, ENT_QUOTES, 'UTF-8'); ?></textarea>
        </div>

        <div>
            <label for="status">
                <input type="checkbox" id="status" name="status" value="1" <?php if ($status === 1) echo 'checked'; ?>>
                Opublikowana
            </label>
        </div>

        <button type="submit" name="<?php echo $przyciskNazwa; ?>" value="1"><?php echo $przyciskTekst; ?></button>
    </form>
    <p><a href="admin.php">Powrót do listy</a></p>
    <?php
}

function EdytujPodstrone(?array $strona, string $csrf, string $blad = ''): void {
    if (!$strona) {
        if ($blad !== '') {
            echo '<p style="color: red; font-weight: bold;">' . htmlspecialchars($blad, ENT_QUOTES, 'UTF-8') . '</p>';
        }
        echo '<p><a href="admin.php">Powrót do listy</a></p>';
        return;
    }
    FormularzPodstrony($strona, $csrf, false, $blad);
}

function DodajNowaPodstrone(string $csrf, string $blad = ''): void {
    FormularzPodstrony([], $csrf, true, $blad);
}

function UsunPodstrone(?array $strona, string $csrf, string $blad = ''): void {
    if ($blad !== '') {
        echo '<p style="color: red; font-weight: bold;">' . htmlspecialchars($blad, ENT_QUOTES, 'UTF-8') . '</p>';
    }
    if (!$strona || $strona['alias'] === 'glowna') {
        echo '<p><a href="admin.php">Powrót do listy</a></p>';
        return;
    }
    ?>
    <p>Czy na pewno chcesz usunąć podstronę <strong>#<?php echo (int)$strona['id']; ?> – <?php echo htmlspecialchars($strona['page_title'], ENT_QUOTES, 'UTF-8'); ?></strong>?</p>
    <form method="post" action="admin.php?akcja=usun&id=<?php echo (int)$strona['id']; ?>" class="formularz-cms">
        <input type="hidden" name="csrf_admin" value="<?php echo htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8'); ?>">
        <input type="hidden" name="id" value="<?php echo (int)$strona['id']; ?>">
        <button type="submit" name="potwierdz_usun" value="1">Potwierdź usunięcie</button>
    </form>
    <p><a href="admin.php">Anuluj i wróć do listy</a></p>
    <?php
}

http_response_code($kod_http);
?>
<!DOCTYPE html>
<html lang="pl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel CMS</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
<header>
    <h1>Panel CMS</h1>
</header>
<main>
    <?php if ($blad_serwera): ?>
        <p style="color: red; font-weight: bold;">500 Internal Server Error – tymczasowy problem z połączeniem z bazą danych.</p>
        <p><a href="../index.php">Wróć do sklepu</a></p>
    <?php elseif ($zalogowany): ?>
        <?php if ($komunikat !== ''): ?>
            <p style="color: green; font-weight: bold;"><?php echo htmlspecialchars($komunikat, ENT_QUOTES, 'UTF-8'); ?></p>
        <?php endif; ?>

        <?php
        try {
            switch ($akcja) {
                case 'edytuj':
                    echo '<h2>Edycja podstrony</h2>';
                    EdytujPodstrone($rekordAkcji, $_SESSION['csrf_admin'], $blad_formularza);
                    break;
                case 'dodaj':
                    echo '<h2>Nowa podstrona</h2>';
                    DodajNowaPodstrone($_SESSION['csrf_admin'], $blad_formularza);
                    break;
                case 'usun':
                    echo '<h2>Usuwanie podstrony</h2>';
                    UsunPodstrone($rekordAkcji, $_SESSION['csrf_admin'], $blad_formularza);
                    break;
                case 'lista':
                default:
                    echo '<h2>Lista podstron</h2>';
                    ListaPodstron($pdo_admin);
                    break;
            }
        } catch (PDOException $e) {
            error_log('Błąd zapytania w panelu CMS: ' . $e->getMessage());
            echo '<p style="color: red; font-weight: bold;">500 Internal Server Error – błąd odczytu danych.</p>';
        }
        ?>

        <hr>
        <form method="post" action="admin.php" class="formularz-cms">
            <input type="hidden" name="csrf_admin" value="<?php echo htmlspecialchars($_SESSION['csrf_admin'], ENT_QUOTES, 'UTF-8'); ?>">
            <button type="submit" name="wyloguj" value="1">Wyloguj się</button>
        </form>
    <?php else: ?>
        <h2>Logowanie do panelu</h2>
        <?php FormularzLogowania($blad_logowania, $_SESSION['csrf_admin']); ?>
        <hr>
        <p><a href="../index.php">Wróć do sklepu</a></p>
    <?php endif; ?>
</main>
</body>
</html>
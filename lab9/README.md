**Wersja projektu:** v1.8

## Instrukcja uruchomienia i odtworzenia środowiska

1. **Pobranie katalogu:**
   * Przenieś cały katalog `lab9` do folderu `htdocs` w katalogu instalacji XAMPP
   * Uruchom **Apache** oraz **MySQL** w XAMPP

2. **Baza danych i import:**
   * W phpMyAdmin utwórz nową bazę danych o nazwie `moja_strona_lab9` (kodowanie `utf8mb4_general_ci`)
   * Zaimportuj `sql/schema.sql`
   * Zaimportuj `sql/seed.sql`
   * Zaimportuj `sql/08_admin.sql`
   * Wygeneruj lokalnie hash hasła administratora w terminalu: `C:\xampp\php\php.exe -r "echo password_hash('TWOJE_HASLO', PASSWORD_DEFAULT) . PHP_EOL;"` i dodaj rekord SQL: `INSERT INTO admin_accounts (login, email, password_hash) VALUES ('admin', 'admin@sklep.test', 'TWOJ_HASH');`

3. **Utworzenie użytkowników bazy danych (w phpMyAdmin):**
   * **`sklep_user`**: Uprawnienia tylko do `SELECT` na całej bazie `moja_strona_lab9`
   * **`admin`**: Uprawnienia `SELECT, INSERT, UPDATE, DELETE` tylko do tabeli `page_list`
   * **`auth_user`**: Uprawnienia `SELECT, UPDATE` tylko do tabeli `admin_accounts` 

4. **Konfiguracja projektu:**
   * Zmień nazwę `cfg.example.php` na `cfg.php` i uzupełnij dane `sklep_user`
   * Zmień nazwę `admin/cfg_admin.example.php` na `admin/cfg_admin.php` i uzupełnij dane `admin`
   * Zmień nazwę `cfg_auth.example.php` na `cfg_auth.php` i uzupełnij dane `auth_user`
   * Zmień nazwę `cfg_mail.example.php` na `cfg_mail.php` i uzupełnij dane

5. **Instalacja zależności:**
   * Otwórz terminal w katalogu `lab9` i uruchom komendy:  
`C:\xampp\php\php.exe -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"`  
`C:\xampp\php\php.exe composer-setup.php`    
`C:\xampp\php\php.exe -r "unlink('composer-setup.php');"`    
`C:\xampp\php\php.exe composer.phar install`  
   * Jeśli wyświetli się błąd o braku rozszerzenia `zip`, otwórz plik `C:\xampp\php\php.ini`, znajdź linijkę `;extension=zip`, usuń średnik z przodu, zapisz plik i ponownie uruchom polecenie install

6. **Uruchomienie Mailpit:**
   * Pobierz program Mailpit i rozpakuj
   * W terminalu wejdź do folderu z plikiem `mailpit.exe` i uruchom go:
     `.\mailpit.exe --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025`
   * Panel do odbioru wiadomości znajduje się pod adresem: `http://127.0.0.1:8025`

7. **Uruchomienie aplikacji:**
   * Sklep: `http://localhost/lab9/index.php`
   * Panel CMS: `http://localhost/lab9/admin/admin.php`

## Próby przed zmianami

### Widoki i katalog
 - **kroki**: Sprawdzenie strony głównej, zakładki Filmy, styli, żądania AJAX. Wejście na `?idp=nieznane`. Test katalogu w `lab4.php`
 - **wynik oczekiwany**: Strona główna, Filmy, style i AJAX do status.php działają. Nieznany alias
daje 404. Katalog filtruje produkty i zapamiętuje wybór.
 - **wynik rzeczywisty**: Wszystko działa poprawnie. AJAX zwraca "PHP działa", zły alias daje 404, wybór w koszyku zostaje zapisany

### Edycja i dostęp do CMS
- **kroki**: Zapisanie szkicu i publikacja. Próba wejścia na `admin.php?akcja=edytuj&id=1` po wylogowaniu
 - **wynik oczekiwany**: Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po
wylogowaniu ten sam adres edycji nie pokazuje formularza.
 - **wynik rzeczywisty**: Szkic działa, publikacja od razu aktualizuje menu. Po wylogowaniu próba wejścia na edycję przekierowuje do logowania

### Kontakt i poczta
 - **kroki**: Wysłanie poprawnego zgłoszenia, odświeżenie, test przy wyłączonym Mailpicie
 - **wynik oczekiwany**: Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie
nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503.
Włącz pocztę po próbie.
 - **wynik rzeczywisty**: Formularz wysyła 1 maila. Odświeżenie nie dubluje wysyłki. Wyłączenie Mailpita skutkuje kodem 503

### Reset hasła i sesja
 - **kroki**:  Zalogowanie i koszyk w 1. profilu Reset hasła w  2. profilu
 - **wynik oczekiwany**: Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W
drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym
profilu po odświeżeniu dostęp do panelu znika, wybór zostaje.
do CMS, ale zachowuje wybór produktu.
 - **wynik rzeczywisty**: Link wygasa po użyciu. Nowe hasło pozwala się zalogować. Pierwsza sesja traci dostęp do panelu, ale zachowuje wybór

 ### Błąd danych przy edycji
  - **kroki**: Wejście na adres edycji z `id=0` w zalogowanym panelu
 - **wynik oczekiwany**: W zalogowanym panelu otwórz własny adres edycji z id równym 0. Serwer
odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian.
 - **wynik rzeczywisty**: Otrzymano kod 400

## Zadanie 2

- W `contact.php` wydzielono `WalidujKontakt()`, która sprawdza dane i zwraca błąd lub oczyszczone wartości. `wyslijMailKontakt()` korzysta z wyniku i dopiero potem wysyła maila
- W `admin/admin.php` połączono sprawdzanie zalogowania oraz `session_version` w `SprawdzSesjeAdmina()`
- PHPDoc dodano dla `WalidujKontakt()`, `SprawdzSesjeAdmina()` i `PokazPodstrone()`
- CSRF i HTML Purifier były już w Lab 8, więc zamiast dublować zabezpieczenia wydzielono walidację kontaktu oraz sprawdzanie sesji administratora

## Zadanie 3

### 1. Odczyt podstrony
- **Metoda i adres:** `GET index.php?idp=filmy` (lub brak `idp` → domyślnie `glowna`)
- **Pola wejściowe:** `$_GET['idp']` – sprawdzana jest obecność, typ i format aliasu: `^[a-z0-9-]{1,20}$`
- **Funkcja sprawdzająca:** walidacja w `index.php` + `PokazPodstrone($pdo, $idp)` z `showpage.php`
- **Operacja na bazie:** `SELECT id, page_title, page_content FROM page_list WHERE alias = :alias AND status = 1 LIMIT 1` przez `prepare()` i `execute()`
- **Sukces:** rekord znaleziony → HTTP 200, wyświetlenie `page_title` i `page_content`
- **Błąd:** zły format aliasu lub brak rekordu → HTTP 404

### 2. Zapis edycji w CMS
- **Metoda i adres:** `POST admin/admin.php?akcja=edytuj&id=...`
- **Pola wejściowe:** `csrf_admin`, `id`, `page_title`, `page_content`, `status`
- **Funkcje sprawdzające:** `SprawdzSesjeAdmina($pdo_auth)` (sesja + `session_version`), porównanie tokenu CSRF przez `hash_equals()`, `filter_var(..., FILTER_VALIDATE_INT)` dla `id`, `trim()` i `mb_strlen()` dla tytułu, `OczyscHtml()` (HTML Purifier) dla treści, sprawdzenie długości po oczyszczeniu
- **Operacja na bazie:** `UPDATE page_list SET page_title = :tytul, page_content = :tresc, status = :status WHERE id = :id` przez `prepare()` i `execute()`
- **Sukces:** HTTP 303 → `admin.php?komunikat=zapisano`
- **Błędy:** 403 (brak sesji/CSRF), 400 (złe dane), 404 (brak rekordu), 409 (próba wyłączenia `glowna`), 500 (błąd bazy)

### 3. Wysyłka formularza kontaktowego
- **Metoda i adres:** `POST index.php?idp=kontakt`
- **Pola wejściowe:** `csrf_kontakt`, `email`, `temat`, `tresc`
- **Funkcje sprawdzające:** porównanie CSRF przez `hash_equals()`, limit 30s w sesji, `WalidujKontakt()` (`filter_var` dla e-maila, `mb_strlen` dla tematu i treści, odrzucenie tablic)
- **Operacja na poczcie:** `wyslijMail($mail_to, $stalyTemat, $pelnaTresc, $email)` przez PHPMailer/SMTP. Nadawca i odbiorca pochodzą z `cfg_mail.php`, e-mail klienta trafia wyłącznie do `Reply-To`
- **Sukces:** HTTP 303 → `index.php?idp=kontakt&status=wyslano`
- **Błędy:** 403 (CSRF), 429 (limit 30 s), 400 (walidacja), 503 (awaria SMTP)

### 4. Ustawienie nowego hasła
- **Metoda i adres:** `POST reset_hasla.php` (kod z linku przesłany w ukrytym polu `token`, bez parametrów w adresie)
- **Pola wejściowe:** `csrf_zmiana_hasla`, `token`, `haslo1`, `haslo2`
- **Funkcje sprawdzające:** porównanie CSRF przez `hash_equals()`, format kodu `^[a-f0-9]{64}$`, zgodność haseł, długość hasła (`mb_strlen` ≥ 12, `strlen` ≤ 72)
- **Operacja na bazie:** jeden `UPDATE admin_accounts SET password_hash = :pass, reset_token_hash = NULL, reset_expires_at = NULL, session_version = session_version + 1 WHERE reset_token_hash = :hash AND reset_expires_at > UTC_TIMESTAMP()`
- **Sukces:** zmieniony dokładnie 1 wiersz → HTTP 303 do `admin/admin.php`
- **Błędy:** 403 (CSRF), 400 (zły format kodu, niezgodne hasła, wygasły/zużyty kod), 500 (błąd bazy)

**Dlaczego GET nie zużywa kodu:** wejście w link (`GET reset_hasla.php?token=...`) tylko sprawdza, czy istnieje rekord z pasującym skrótem i ważnym terminem i pokazuje formularz. Kod jest zużywany dopiero przy `POST`, gdy zapytanie `UPDATE` wyczyści `reset_token_hash` i `reset_expires_at`

## Zadanie 4 

### Pobranie strony po aliasie
`SELECT id, page_title, page_content FROM page_list WHERE alias = :alias AND status = 1 LIMIT 1`
- Zwraca najwyżej 1 wiersz
- `WHERE alias = :alias` wskazuje rekord po kluczu unikalnym `alias`
- `status = 1` ogranicza do opublikowanych stron
- `LIMIT 1` dodatkowo ucina wynik do jednego wiersza, mimo że `alias` i tak jest unikalny

### Lista stron w menu
`SELECT alias, page_title FROM page_list WHERE status = 1 ORDER BY id`
- Zwraca wszystkie opublikowane strony
- `WHERE status = 1` ukrywa szkice
- `ORDER BY id` utrzymuje stałą kolejność linków
- Brak `LIMIT`, bo menu ma pokazywać wszystkie opublikowane podstrony

### Zapis/usunięcie podstrony po id
`UPDATE page_list ... WHERE id = :id` oraz `DELETE FROM page_list WHERE id = :id`
- Zmieniają najwyżej 1 wiersz, bo `id` jest kluczem głównym (`PRIMARY KEY`)
- O wyborze rekordu decyduje wyłącznie poprawne `WHERE id = :id`. `LIMIT 1` nie zastępuje warunku i nie chroni przed SQL Injection — to zapewniają `prepare()` i `execute()`

### EXPLAIN dla odczytu po aliasie

Zapytanie:
`EXPLAIN SELECT id, page_title, page_content FROM page_list WHERE alias = 'glowna' AND status = 1 LIMIT 1;`

Wynik:
- `type`: `const`
- `possible_keys`: `alias`
- `key`: `alias`
- `key_len`: `82`
- `ref`: `const`
- `rows`: `1`

Baza użyła indeksu unikalnego `alias` (kolumna `key` = `alias`), więc odczyt dotyczy najwyżej jednego wiersza i nie wykonuje pełnego skanu tabeli (`type` to `const`, nie `ALL`)

## Zadanie 5 

- **Widok:** `index.php`, `showpage.php`, `includes/naglowek.php`, `css/style.css`, `js/main.js`, `js/lab3.js`, `img/`
- **Dostęp do bazy:** `cfg.php`, `cfg_auth.php`, `admin/cfg_admin.php`
- **Panel:** `admin/admin.php`
- **Wysyłka:** `contact.php`, `cfg_mail.php`

## Próby po zmianach

### Widoki i katalog
 - **kroki**: Sprawdzenie strony głównej, zakładki Filmy, styli, żądania AJAX. Wejście na `?idp=nieznane`. Test katalogu PHP
 - **wynik oczekiwany**: Strona główna, Filmy, style i AJAX do status.php działają. Nieznany alias
daje 404. Katalog filtruje produkty i zapamiętuje wybór.
 - **wynik rzeczywisty**: Wszystko działa poprawnie. AJAX zwraca "PHP działa", zły alias daje 404, wybór w koszyku zostaje zapisany

### Edycja i dostęp do CMS
- **kroki**: Zapisanie szkicu i publikacja. Próba wejścia na `admin.php?akcja=edytuj&id=1` po wylogowaniu
 - **wynik oczekiwany**: Zapisz treść szkicu. Strona pojawia się w menu dopiero po publikacji. Po
wylogowaniu ten sam adres edycji nie pokazuje formularza.
 - **wynik rzeczywisty**: Szkic działa, publikacja od razu aktualizuje menu. Po wylogowaniu próba wejścia na edycję przekierowuje do logowania

### Kontakt i poczta
 - **kroki**: Wysłanie poprawnego zgłoszenia, odświeżenie, test przy wyłączonym Mailpicie
 - **wynik oczekiwany**: Poprawne zgłoszenie daje 303 i jedną wiadomość w Mailpit. Odświeżenie
nie ponawia wysyłki. Przy wyłączonym Mailpit po upływie limitu widzisz 503.
Włącz pocztę po próbie.
 - **wynik rzeczywisty**: Formularz wysyła 1 maila. Odświeżenie nie dubluje wysyłki. Wyłączenie Mailpita skutkuje kodem 503

### Reset hasła i sesja
 - **kroki**: Zalogowanie i koszyk w 1. profilu Reset hasła w 2. profilu 
 - **wynik oczekiwany**: Zaloguj się i zapisz wybór w katalogu w pierwszym profilu przeglądarki. W
drugim zresetuj hasło. Użyty link daje 400, nowe hasło działa. W pierwszym
profilu po odświeżeniu dostęp do panelu znika, wybór zostaje.
do CMS, ale zachowuje wybór produktu.
 - **wynik rzeczywisty**: Link wygasa po użyciu. Nowe hasło pozwala się zalogować. Pierwsza sesja traci dostęp do panelu, ale zachowuje wybór

 ### Błąd danych przy edycji
  - **kroki**: Wejście na adres edycji z `id=0` w zalogowanym panelu
 - **wynik oczekiwany**: W zalogowanym panelu otwórz własny adres edycji z id równym 0. Serwer
odrzuca ten identyfikator kodem 400. Treści w bazie pozostają bez zmian.
 - **wynik rzeczywisty**: Otrzymano kod 400 

### Start z czystej kopii
  - **kroki**:  Klon repozytorium z GitHuba do nowego katalogu, `composer install`, odtworzenie bazy z plików SQL, skopiowanie `*.example.php` do lokalnych konfiguracji i uruchomienie Mailpit
 - **wynik oczekiwany**: W nowej kopii z Git wykonaj composer install. Odtwórz bazę, konto,
konfiguracje i pocztę według README. Sklep, panel i wysyłka działają z tej
kopii.
 - **wynik rzeczywisty**: Po klonie i wykonaniu kroków z README strona główna, katalog, panel CMS, wysyłka formularza oraz reset hasła działają poprawnie 
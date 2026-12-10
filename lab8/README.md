**Wersja projektu:** v1.7

## Instrukcja uruchomienia i odtworzenia środowiska

1. **Pobranie katalogu:**
   * Przenieś cały katalog `lab8` do folderu `htdocs` w katalogu instalacji XAMPP
   * Uruchom **Apache** oraz **MySQL** w XAMPP

2. **Baza danych i import:**
   * W phpMyAdmin utwórz nową bazę danych o nazwie `moja_strona` (kodowanie `utf8mb4_general_ci`)
   * Zaimportuj `sql/schema.sql`
   * Zaimportuj `sql/seed.sql`
   * Zaimportuj `sql/08_admin.sql`
   * Wygeneruj lokalnie hash hasła administratora w terminalu: `C:\xampp\php\php.exe -r "echo password_hash('TWOJE_HASLO', PASSWORD_DEFAULT) . PHP_EOL;"` i dodaj rekord SQL: `INSERT INTO admin_accounts (login, email, password_hash) VALUES ('admin', 'admin@sklep.test', 'TWOJ_HASH');`

3. **Utworzenie użytkowników bazy danych (w phpMyAdmin):**
   * **`sklep_user`**: Uprawnienia tylko do `SELECT` na całej bazie `moja_strona`
   * **`admin`**: Uprawnienia `SELECT, INSERT, UPDATE, DELETE` tylko do tabeli `page_list`
   * **`auth_user`**: Uprawnienia `SELECT, UPDATE` tylko do tabeli `admin_accounts` 

4. **Konfiguracja projektu:**
   * Zmień nazwę `cfg.example.php` na `cfg.php` i uzupełnij dane `sklep_user`
   * Zmień nazwę `admin/cfg_admin.example.php` na `admin/cfg_admin.php` i uzupełnij dane `admin`
   * Zmień nazwę `cfg_auth.example.php` na `cfg_auth.php` i uzupełnij dane `auth_user`
   * Zmień nazwę `cfg_mail.example.php` na `cfg_mail.php` i uzupełnij dane

5. **Instalacja zależności:**
   * Otwórz terminal w katalogu `lab8` i uruchom komendy:  
`C:\xampp\php\php.exe -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"`  
`C:\xampp\php\php.exe composer-setup.php`    
`C:\xampp\php\php.exe -r "unlink('composer-setup.php');"`    
`C:\xampp\php\php.exe composer.phar install`  
   * Jeśli wyświetli się błąd o braku rozszerzenia `zip`, otwórz plik `C:\xampp\php\php.ini`, znajdź linijkę `;extension=zip`, usuń średnik z przodu, zapisz plik i ponownie uruchom polecenie require

6. **Uruchomienie Mailpit:**
   * Pobierz program Mailpit i rozpakuj
   * W terminalu wejdź do folderu z plikiem `mailpit.exe` i uruchom go:
     `.\mailpit.exe --smtp 127.0.0.1:1025 --listen 127.0.0.1:8025`
   * Panel do odbioru wiadomości znajduje się pod adresem: `http://127.0.0.1:8025`

7. **Uruchomienie aplikacji:**
   * Sklep: `http://localhost/lab8/index.php`
   * Panel CMS: `http://localhost/lab8/admin/admin.php`

## Przebieg kontaktu i resetu hasła

### Przebieg kontaktu
1. Odbierz żądanie POST
2. Sprawdź token CSRF (`403` w razie błędu)
3. Sprawdź limit czasowy (1 próba na 30 sekund, `429` w razie błędu)
4. Pobierz dane (`email`, `temat`, `tresc`) i sprawdź czy nie są tablicami
5. Zwaliduj e-mail, temat (3-120 znaków) i treść (10-2000 znaków). W razie błędu zwróć `400`
6. Wywołaj funkcję `wyslijMail()`. W razie awarii SMTP zwróć `503`
7. Po sukcesie zapisz czas dla limitu, wygeneruj nowy token CSRF, przekieruj (`303`) na formularz z komunikatem sukcesu i zakończ skrypt

### Przebieg resetu hasła (prośba o link)
1. Odbierz żądanie POST z formularza prośby
2. Sprawdź CSRF (`403`), limit czasu (`429`) i poprawność formatu e-maila (`400`)
3. **Zawsze** ustaw komunikat: „Jeśli adres należy do konta, sprawdź skrzynkę” i przekieruj (`303`), aby nie ujawniać, czy e-mail istnieje w bazie
4. W tle sprawdź, czy e-mail istnieje w `admin_accounts`
5. Jeśli istnieje, wygeneruj losowy kod (`bin2hex`), zapisz jego skrót SHA-256 i termin ważności (15 min, UTC) w bazie
6. Wyślij wiadomość e-mail z linkiem zawierającym kod

### Przebieg resetu hasła (ustawienie nowego hasła)
1. Wejście GET z linkiem `?token=...` wyświetla formularz
2. Odbierz żądanie POST
3. Sprawdź CSRF (`403`)
4. Sprawdź format kodu (64 znaki hex), zgodność haseł i długość (min. 12 znaków / max. 72 bajty). W razie błędu `400`
5. Wykonaj zapytanie SQL `UPDATE`, które zmienia hasło, czyści pola resetu (`NULL`) i inkrementuje `session_version`, ale tylko wtedy, gdy `reset_token_hash` jest zgodny i termin ważności (`reset_expires_at`) jest późniejszy niż `UTC_TIMESTAMP()`
6. Jeśli zmieniono dokładnie 1 wiersz, przekieruj (`303`) do logowania. W przeciwnym razie (wygasły/zużyty kod) zwróć `400`

## Role połączeń PDO w projekcie
*   **`cfg.php` (`$pdo`)**: Publiczny odczyt podstron (SELECT)
*   **`admin/cfg_admin.php` (`$pdo_admin`)**: Zapis i edycja podstron w panelu CMS (INSERT, UPDATE, DELETE)
*   **`cfg_auth.php` (`$pdo_auth`)**: Obsługa kont administratora, logowanie i proces resetu hasła (SELECT, UPDATE)

## Próby

### Kontakt i odświeżenie
 - **kroki**: Wysłanie wiadomości z polskimi znakami. Odświeżenie po wysłaniu
 - **wynik oczekiwany**: Wyślij wiadomość z polskimi znakami. Jest jeden e-mail z poprawnymi
From, To i Reply-To. Po POST 303 następuje GET; odświeżenie nie wysyła
drugi raz.
 - **wynik rzeczywisty**: Wiadomość trafia do Mailpita z poprawnie. Przekierowanie 303 zapobiega wielokrotnemu wysłaniu przy odświeżeniu

### Błędy i awaria poczty
- **kroki**: Wysłanie błędnego pustego pola e-mail i błędnego e-mail, brak tokenu CSRF, zbyt szybka ponowna próba. Wyłączenie Mailpita po upływie limitu
 - **wynik oczekiwany**: Błędny e-mail lub puste pole: 400. Brak CSRF: 403. Zbyt szybka ponowna
wysyłka: 429. Przy wyłączonym Mailpit, po upływie limitu, kontakt daje 503.
 - **wynik rzeczywisty**: Kody 400, 403 i 429 są zwracane poprawnie. Wyłączenie Mailpita skutkuje błędem 503

### Prośba o link
 - **kroki**: Podanie znanego i nieznanego adresu e-mail
 - **wynik oczekiwany**: Znany i nieznany adres dają ten sam komunikat i kod odpowiedzi. Mailpit
odbiera link tylko dla istniejącego konta. W bazie jest skrót kodu; w
wiadomości nie ma hasła.
 - **wynik rzeczywisty**: Oba przypadki kończą się identycznym komunikatem. E-mail z linkiem trafia tylko na prawdziwy adres

### Zmiana hasła i sesja
 - **kroki**:  Dwukrotne wejście w link (GET), zmiana hasła, próba logowania starym i nowym hasłem
 - **wynik oczekiwany**: Dwa wejścia przez GET nie zużywają linku. Po zmianie stare hasło jest
odrzucane, a nowe pozwala się zalogować. Sesja sprzed resetu traci dostęp
do CMS, ale zachowuje wybór produktu.
 - **wynik rzeczywisty**: Nowe hasło działa, stare przestaje. W bazie pojawia się nowy hash

 ### Ważność linku
  - **kroki**: Ponowne użycie tego samego linku. Ustawienie terminu ważności w bazie na czas przeszły
 - **wynik oczekiwany**: Użyty i zastąpiony link dają 400. Ustaw lokalnie termin ważności na czas
przeszły. Próba z wygasłym linkiem też daje 400 i nie zmienia hasła.
 - **wynik rzeczywisty**: Zużyte i wygasłe linki skutkują kodem 400. Hasło nie zostaje zmienione

### Funkcje z poprzednich zajęć
 - **kroki**: Sprawdzenie zapisu podstron w CMS, ukrycia szkicu, działania katalogu, filmów i AJAX
 - **wynik oczekiwany**: Panel nadal zapisuje podstrony, szkic jest ukryty, a katalog, filmy i AJAX
działają. Przywróć ustawienia i dane testowe po próbach.
 - **wynik rzeczywisty**: Wszystko działa poprawnie

**Wersja projektu:** v1.6
## Instrukcja uruchomienia i odtworzenia środowiska

1. **Pobranie katalogu**
   * Przenieś katalog `lab7` do `htdocs` w katalogu instalacji XAMPP

2. **Baza danych:**
   * W phpMyAdmin utwórz bazę danych `moja_strona` (kodowanie `utf8mb4_general_ci`)
   * Zaimportuj strukturę z pliku `sql/schema.sql`, a następnie dane z `sql/seed.sql` (jeśli wystąpi błąd należy usunąć CREATE TABLE i ALTER TABLE a zostawić samo INSERT INTO)

3. **Utworzenie użytkowników bazy:**
   * Użytkownik `sklep_user` z uprawnieniami tylko do `SELECT` na całej bazie `moja_strona`
   * Użytkownik `admin_user` z uprawnieniami `SELECT`, `INSERT`, `UPDATE`, `DELETE` tylko do tabeli `page_list`

4. **Konfiguracja projektu:**
   * zmień nazwę `cfg.example.php` na `cfg.php` i uzupełnij dane `sklep_user`
   * zmień nazwę `admin/cfg_admin.example.php` na `admin/cfg_admin.php` i uzupełnij dane `admin_user` oraz zdefiniuj login (`$admin_login`) i hash (`$admin_hash`)

5. **Instalacja zależności:**
   * Otwórz terminal w katalogu `lab7` i uruchom komendy:  
    `C:\xampp\php\php.exe -r "copy('https://getcomposer.org/installer', 'composer-setup.php');"`
    `C:\xampp\php\php.exe composer-setup.php`  
    `C:\xampp\php\php.exe -r "unlink('composer-setup.php');"`  
    `C:\xampp\php\php.exe composer.phar require ezyang/htmlpurifier`
   * Jeśli wyświetli się błąd o braku rozszerzenia `zip`, otwórz plik `C:\xampp\php\php.ini`, znajdź linijkę `;extension=zip`, usuń średnik z przodu, zapisz plik i ponownie uruchom polecenie require

6. **Uruchomienie:**
   * Sklep: `http://localhost/lab7/index.php`
   * Panel CMS: `http://localhost/lab7/admin/admin.php`

## Pseudokod obsługi zapisu 

1. Odbierz żądanie POST
2. Sprawdź uprawnienia: Jeśli `!isset($_SESSION['admin_zalogowany'])`, zwróć **HTTP 403** i przerwij
3. Sprawdź token CSRF (zgodność z `$_SESSION['csrf_admin']`). Jeśli błąd, zwróć **HTTP 403**
4. Sprawdź czy przesłane dane (id, tytuł, treść, status) są odpowiedniego typu
5. Zwaliduj dane 
6. Oczyść treść HTML przez HTML Purifier 
7. Sprawdź reguły biznesowe: Jeśli alias to `glowna` i próbujesz usunąć lub zmienić status na szkic, zwróć **HTTP 409**
8. Wykonaj zapytanie SQL (`UPDATE` lub `INSERT`) przez `prepare()` i `execute()`
9. W razie błędu bazy zwróć **HTTP 409**, a przy awarii połączenia **HTTP 500** 
10. W przypadku sukcesu przekieruj (**HTTP 303**) do `admin.php?komunikat=...` i zakończ skrypt (`exit`)

## Próby

### Dostęp do panelu
 - **kroki**: wejście bez logowania do `admin.php`, próba bezpośredniego POST w DevTools
 - **wynik oczekiwany**: Bez logowania widać formularz, a nie listę ani edytor. Bezpośredni POST
dodania, edycji i usunięcia daje 403; baza pozostaje bez zmian.
 - **wynik rzeczywisty**: wyświetla się formularz logowania, próba wysłania żądania POST bez sesji kończy się kodem 403 Forbidden

### Logowanie i sesja 
- **kroki**: próba logowania z błędnym hasłem, a następnie z poprawnym, wylogowanie
 - **wynik oczekiwany**: Błędne hasło ponownie pokazuje formularz i nie ustawia flagi. Poprawne
logowanie zmienia id sesji i otwiera panel. Po wylogowaniu zapis jest
zablokowany, a wcześniejszy wybór w katalogu pozostaje.
 - **wynik rzeczywisty**: błędne hasło wyświetla komunikat, poprawne logowanie działa, a `session_regenerate_id` zmienia identyfikator sesji w Cookies

### Dodanie i publikacja  
 - **kroki**: dodanie szkicu, a następnie zmiana jego statusu na opublikowany, próba dodania strony z istniejącym aliasem
 - **wynik oczekiwany**: Dodaj szkic, potem go opublikuj. Zmieniają się menu i dostępność adresu
publicznego. Powtórzony alias daje 409 bez utworzenia rekordu.
 - **wynik rzeczywisty**: szkic nie pojawia się publicznie, po publikacji link wchodzi do menu, próba dodania duplikatu aliasu kończy się kodem 409

### Edycja i odświeżenie
 - **kroki**: zmiana tytułu i treści, odświeżenie strony, zapis bez zmian
 - **wynik oczekiwany**: Zmień tytuł i treść. Id i alias pozostają te same. Widać POST 303, potem
GET 200; odświeżenie nie ponawia operacji. Zapis niezmienionych pól też
kończy się sukcesem.
 - **wynik rzeczywisty**: 

 ### Usuwanie i strona główna 
  - **kroki**: wejście w akcję usuwania, anulowanie, potwierdzony POST usunięcia, próba usuniecia `glowna`
 - **wynik oczekiwany**: GET i anulowanie nie usuwają. Potwierdzony POST usuwa tylko wskazany
rekord. Usunięcie lub wyłączenie glowna daje 409. Inne strony działają.
 - **wynik rzeczywisty**: samo wejście na link usuwania pokazuje potwierdzenie, usunięcie następuje po zatwierzeniu, próby modyfikacji/usunięcia `glowna` są blokowane kodem 409

### Walidacja i token CSRF
 - **kroki**: testy błędnych danych (pusty tytuł, id=0, tablica zamiast id, zły alias), próba wysłania bez tokenu CSRF
 - **wynik oczekiwany**: Sprawdź pusty tytuł, id równe 0, tablicę zamiast id i niepoprawny alias: 400.
Nieistniejące dodatnie id: 404. Brak lub zmiana tokenu: 403. Dane nie
zmieniają się.
 - **wynik rzeczywisty**: kody 400 i 404 są poprawnie zwracane na podstawie walidacji i zapytań do bazy, brak tokenu lub jego podmiana skutkuje kodem 403

### Treść HTML i stare funkcje
 - **kroki**: w edycji podstrony próba zapisania złośliwego kodu: <script>alert(1)</script>, atrybutu onclick oraz próby zamknięcia tagu </textarea>; sprawdzenie wyświetlania polskich znaków, odtwarzania filmów, żądania AJAX 
 - **wynik oczekiwany**: Próba wstawienia skryptu, zdarzenia onclick i zamknięcia textarea nie
uruchamia kodu w panelu ani sklepie. Zachowane są polskie znaki, trzy filmy,
AJAX i katalog z sesją.
 - **wynik rzeczywisty**: wszystko działa poprawnie

 ### Awaria połączenia panelu
 - **kroki**: zmiana portu w `cfg_admin.php` na błędny, odświeżenie
 - **wynik oczekiwany**: Błędny port w cfg_admin.php daje 500 bez szczegółów technicznych.
Publiczny odczyt przez cfg.php nadal działa. Przywróć port po próbie.
 - **wynik rzeczywisty**: komunikat HTTP 500, strona publiczna korzystająca z `cfg.php` działa bez przeszkód


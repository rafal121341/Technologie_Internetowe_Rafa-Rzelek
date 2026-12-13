<?php
/* =====================================================================
   api.php: API cennika Szprychy (odpowiada w formacie JSON, nie HTML)
   ---------------------------------------------------------------------
   Kto z tego korzysta:
     - app.js    (strona główna) robi GET, żeby pobrać cennik,
     - admin.js  (panel) robi POST, żeby dodać usługę.
   Co obsługuje:
     GET   -> lista usług (opcjonalnie ?max=100 filtruje po cenie)
     POST  -> dodanie usługi (tylko zalogowany, tylko JSON)
     inne  -> 405 Method Not Allowed
   Kody statusu, których używamy:
     200 OK, 201 Created, 400 złe dane, 401 brak logowania,
     405 zła metoda, 415 zły typ danych.
   ===================================================================== */

require 'baza.php';   // połączenie z bazą, daje zmienną $pdo

// Mówimy przeglądarce, że odpowiedź to JSON, a nie HTML.
// Bez tego nagłówka fetch dostałby zły typ zawartości.
header('Content-Type: application/json; charset=utf-8');

/* =====================================================================
   odpowiedz($kod, $dane)
   Jedno miejsce, które wysyła odpowiedź: ustawia kod statusu,
   zamienia tablicę PHP na JSON i kończy skrypt (exit).
   Dzięki temu w reszcie pliku wystarczy np. odpowiedz(401, [...]).
   ===================================================================== */
function odpowiedz(int $kod, array $dane): void {
  http_response_code($kod);                          // kod statusu HTTP
  echo json_encode($dane, JSON_UNESCAPED_UNICODE);   // "dętki", nie "d\u0119tki"
  exit;                                              // nic więcej nie wysyłamy
}

// Jakiej metody użył klient: GET, POST, PUT, DELETE...
$metoda = $_SERVER['REQUEST_METHOD'];


/* =====================================================================
   GET: lista usług z bazy (opcjonalnie ?max=100)
   ===================================================================== */
if ($metoda === 'GET') {

  // Filtr ceny. Przyjmujemy go tylko, gdy jest tekstem złożonym z cyfr
  // i ma najwyżej 9 znaków. Inne wartości ignorujemy (wtedy $max = null).
  $max = null;
  if (isset($_GET['max']) && is_string($_GET['max'])
      && ctype_digit($_GET['max']) && strlen($_GET['max']) <= 9) {
    $max = (int) $_GET['max'];
  }

  if ($max !== null) {
    // Jest filtr: dane od użytkownika w zapytaniu, więc prepare()
    // z parametrem :max (ochrona przed SQL injection).
    $z = $pdo->prepare(
      'SELECT id, nazwa, cena, popularnosc FROM uslugi WHERE cena <= :max ORDER BY cena');
    $z->execute(['max' => $max]);
    $uslugi = $z->fetchAll();
  } else {
    // Brak filtra: nie ma danych od użytkownika, więc wystarczy query().
    $uslugi = $pdo->query(
      'SELECT id, nazwa, cena, popularnosc FROM uslugi ORDER BY cena')->fetchAll();
  }

  odpowiedz(200, $uslugi);   // 200 OK + lista usług jako JSON
}


/* =====================================================================
   POST: dodanie usługi (tylko zalogowany, tylko JSON)
   Sprawdzamy po kolei: kto to jest, co wysłał, czy dane są poprawne.
   ===================================================================== */
if ($metoda === 'POST') {

  // Dopiero tutaj startujemy sesję, bo GET jej nie potrzebuje.
  require 'sesja.php';

  // 1. LOGOWANIE: brak użytkownika w sesji = 401 Unauthorized.
  //    Nie wystarczy ukryć formularz, bo każdy może wysłać żądanie
  //    np. przez curl. Serwer musi sprawdzić sam.
  if (empty($_SESSION['uzytkownik'])) {
    odpowiedz(401, ['blad' => 'Brak logowania.']);
  }

  // 2. TYP DANYCH: wymagamy JSON-a. Formularz z obcej strony nie
  //    potrafi ustawić application/json, co utrudnia atak CSRF.
  //    Inny typ = 415 Unsupported Media Type.
  if (!str_starts_with($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
    odpowiedz(415, ['blad' => 'Wymagany JSON.']);
  }

  // 3. ODCZYT JSON-a. Dane w formacie JSON NIE trafiają do $_POST,
  //    dlatego czytamy surową treść żądania (php://input).
  //    true = zamień na zwykłą tablicę PHP. Zepsuty JSON daje null.
  $dane = json_decode(file_get_contents('php://input'), true);
  if (!is_array($dane)) {
    odpowiedz(400, ['blad' => 'Zepsuty JSON.']);
  }

  // 4. WALIDACJA: serwer sprawdza zawsze, bo JS w przeglądarce
  //    można wyłączyć albo ominąć. Sprawdzamy też typ każdej wartości,
  //    żeby ktoś nie wysłał tablicy zamiast tekstu.
  $nazwa = is_string($dane['nazwa'] ?? null) ? trim($dane['nazwa']) : '';
  $cena  = is_numeric($dane['cena'] ?? null) ? (int) $dane['cena'] : 0;
  // popularność jest opcjonalna: brak = 0, a wartość ucinamy do 0-100
  $pop   = is_numeric($dane['popularnosc'] ?? null)
         ? max(0, min(100, (int) $dane['popularnosc'])) : 0;

  if ($nazwa === '' || strlen($nazwa) > 100 || $cena <= 0) {
    odpowiedz(400, ['blad' => 'Podaj nazwę (do 100 znaków) i cenę większą od zera.']);
  }

  // 5. ZAPIS do bazy przez prepare() (ochrona przed SQL injection).
  $z = $pdo->prepare(
    'INSERT INTO uslugi (nazwa, cena, popularnosc) VALUES (:nazwa, :cena, :pop)');
  $z->execute(['nazwa' => $nazwa, 'cena' => $cena, 'pop' => $pop]);

  // 6. ODPOWIEDŹ: 201 Created. Zwracamy też id nowej usługi,
  //    bo admin.js potrzebuje go do przycisków Edytuj i Usuń.
  odpowiedz(201, [
    'id'          => (int) $pdo->lastInsertId(),   // id nadane przez bazę
    'nazwa'       => $nazwa,
    'cena'        => $cena,
    'popularnosc' => $pop,
  ]);
}


/* =====================================================================
   KAŻDA INNA METODA (PUT, DELETE...): 405 Method Not Allowed
   Nagłówek Allow mówi klientowi, które metody są dozwolone.
   ===================================================================== */
header('Allow: GET, POST');
odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);
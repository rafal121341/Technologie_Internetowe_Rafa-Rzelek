<?php
/* =====================================================================
   edytuj.php: edycja jednej usługi (bonus z Lab 3)
   ---------------------------------------------------------------------
   Kto tu wchodzi: tylko zalogowany (pilnuje tego auth.php).
   Jak się tu trafia: przyciskiem "Edytuj" w tabeli w admin.php,
                      czyli adresem edytuj.php?id=3.
   Co robi:
     GET  -> pobiera usługę z bazy i pokazuje formularz wypełniony jej danymi.
     POST -> sprawdza dane, robi UPDATE i wraca do admin.php.
   Kończy w admin.php z komunikatem "Zmiany zapisane."
   Układ pliku: najpierw logika PHP, a pod spodem HTML.
   ===================================================================== */

require 'auth.php';   // strażnik: bez logowania nie wejdziesz
require 'baza.php';   // połączenie z bazą, daje zmienną $pdo

// Token CSRF: losowy ciąg w sesji, wkładany do formularza (jak w admin.php).
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

/* =====================================================================
   KTÓRA USŁUGA JEST EDYTOWANA
   ===================================================================== */

// id bierzemy z adresu przy otwarciu strony (GET), a z ukrytego pola
// formularza przy zapisie (POST). (int) zamienia tekst na liczbę,
// a wszystko, co nie jest liczbą, zamienia się na 0.
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);

// Pobieramy usługę. id pochodzi od użytkownika (z adresu), więc używamy
// prepare() z parametrem :id (ochrona przed SQL injection).
$z = $pdo->prepare('SELECT id, nazwa, cena, popularnosc FROM uslugi WHERE id = :id');
$z->execute(['id' => $id]);
$usluga = $z->fetch();   // jeden wiersz jako tablica, albo false, gdy go nie ma

// Nie ma takiej usługi (zły albo usunięty id): wracamy do panelu.
if (!$usluga) {   // nie ma takiej usługi
  header('Location: admin.php');
  exit;   // po header() zawsze exit
}

$blad = '';   // komunikat o błędzie (pusty = wszystko w porządku)

/* =====================================================================
   ZAPIS ZMIAN (tylko gdy przyszło żądanie POST, czyli kliknięto "Zapisz")
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Sprawdzamy token CSRF. hash_equals porównuje bezpiecznie.
  // Zły token = przerywamy z kodem 403 Forbidden.
  $token = $_POST['csrf'] ?? '';
  if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    http_response_code(403);
    exit('Nieprawidłowy token formularza.');
  }

  // Odczyt i czyszczenie danych z formularza.
  $nazwa = trim((string) ($_POST['nazwa'] ?? ''));   // trim usuwa spacje z brzegów
  $cena  = (int) ($_POST['cena'] ?? 0);              // tekst zamieniamy na liczbę
  $pop   = max(0, min(100, (int) ($_POST['popularnosc'] ?? 0)));   // ucinamy do 0-100

  // WALIDACJA: nazwa niepusta i do 100 znaków, cena większa od zera.
  // Serwer sprawdza zawsze, bo walidację w przeglądarce można ominąć.
  if ($nazwa !== '' && strlen($nazwa) <= 100 && $cena > 0) {

    // UPDATE zmienia istniejący wiersz. WHERE id = :id jest konieczne,
    // bez niego zmieniłyby się WSZYSTKIE usługi.
    $z = $pdo->prepare(
      'UPDATE uslugi SET nazwa = :nazwa, cena = :cena, popularnosc = :pop WHERE id = :id');
    $z->execute(['nazwa' => $nazwa, 'cena' => $cena, 'pop' => $pop, 'id' => $id]);

    // Przekierowanie po zapisie, żeby F5 nie powtórzył POST.
    header('Location: admin.php?ok=zapisano');
    exit;
  }

  // Dane złe: zostajemy na tej stronie i pokazujemy błąd.
  $blad = 'Podaj nazwę (do 100 znaków) i cenę większą od zera.';

  // Nadpisujemy dane z bazy tym, co wpisał użytkownik, żeby po błędzie
  // formularz nie wrócił do starych wartości i nie trzeba było pisać od nowa.
  $usluga['nazwa'] = $nazwa;
  $usluga['cena'] = $cena;
  $usluga['popularnosc'] = $pop;
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Edycja usługi – Szprycha</title>

  <!-- Bootstrap z CDN. integrity sprawdza, czy plik nie został podmieniony. -->
  <link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
    crossorigin="anonymous">
</head>
<body class="bg-light">

  <!-- ================= PASEK NAWIGACJI ================= -->
  <nav class="navbar navbar-dark bg-dark">
    <div class="container">
      <span class="navbar-brand">Szprycha · panel</span>
      <span class="navbar-text me-auto ms-3">
        <!-- htmlspecialchars: ochrona przed XSS przy wypisywaniu tekstu -->
        Witaj, <?= htmlspecialchars($_SESSION['uzytkownik']) ?>
      </span>
      <a class="btn btn-sm btn-outline-light me-2" href="admin.php">Panel</a>
      <a class="btn btn-sm btn-outline-light" href="wyloguj.php">Wyloguj</a>
    </div>
  </nav>

  <!-- Wąska kolumna (520 px), bo formularz jest krótki -->
  <main class="container py-4" style="max-width: 520px;">
    <h1 class="h4 mb-3">Edycja usługi</h1>

    <!-- Błąd walidacji (tylko po nieudanym zapisie) -->
    <?php if ($blad !== ''): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($blad) ?></div>
    <?php endif; ?>

    <!-- ================= FORMULARZ EDYCJI =================
         Brak atrybutu action, więc formularz wysyła się na ten sam adres
         (edytuj.php?id=...). Pola są wstępnie wypełnione danymi usługi. -->
    <form method="post" class="card card-body shadow-sm">

      <!-- Ukryte pola: token CSRF i id edytowanej usługi (potrzebne przy POST) -->
      <input type="hidden" name="csrf" value="<?= $_SESSION['csrf'] ?>">
      <input type="hidden" name="id" value="<?= (int) $usluga['id'] ?>">

      <label for="nazwa" class="form-label">Nazwa</label>
      <!-- htmlspecialchars w value jest ważne. Bez niego cudzysłów w nazwie
           rozbiłby atrybut HTML (XSS) -->
      <input id="nazwa" name="nazwa" class="form-control mb-3" required maxlength="100"
             value="<?= htmlspecialchars($usluga['nazwa']) ?>">

      <label for="cena" class="form-label">Cena (zł)</label>
      <input id="cena" name="cena" type="number" min="1" class="form-control mb-3" required
             value="<?= (int) $usluga['cena'] ?>">

      <label for="popularnosc" class="form-label">Popularność (0–100)</label>
      <input id="popularnosc" name="popularnosc" type="number" min="0" max="100"
             class="form-control mb-3" value="<?= (int) $usluga['popularnosc'] ?>">

      <div class="d-flex gap-2">
        <button class="btn btn-primary">Zapisz</button>
        <!-- Anuluj: zwykły link, nic nie zapisuje -->
        <a class="btn btn-outline-secondary" href="admin.php">Anuluj</a>
      </div>
    </form>
  </main>
</body>
</html>

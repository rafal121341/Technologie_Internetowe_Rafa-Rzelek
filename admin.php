<?php
/* =====================================================================
   admin.php: panel administratora (mini-CMS Szprychy)
   ---------------------------------------------------------------------
   Kto tu wchodzi: tylko zalogowany (pilnuje tego auth.php).
   Co robi:
     1. Obsługuje formularze POST: dodawanie i usuwanie usług.
     2. Pobiera listę usług z bazy.
     3. Wyświetla stronę (Bootstrap): tabelę usług i formularz dodawania.
   Współpracuje z: admin.js (dodawanie bez przeładowania, przez api.php),
                   edytuj.php (edycja), wyloguj.php (wylogowanie).
   Układ pliku: najpierw cała logika PHP, a pod spodem HTML.
   ===================================================================== */

require 'auth.php';   // STRAŻNIK: bez sesji odsyła do login.php i kończy skrypt
require 'baza.php';   // połączenie z bazą, daje zmienną $pdo

/* ---------- Token CSRF ----------
   Losowy ciąg zapisany w sesji i wkładany do każdego formularza.
   Obca strona go nie zna, więc nie podrobi naszego formularza. */
if (empty($_SESSION['csrf'])) {
  $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$blad = '';   // komunikat o błędzie (pusty = wszystko w porządku)

/* =====================================================================
   OBSŁUGA FORMULARZY (tylko gdy przyszło żądanie POST)
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // Sprawdzamy token z formularza. hash_equals porównuje bezpiecznie
  // (w stałym czasie). Zły token = przerywamy z kodem 403.
  $token = $_POST['csrf'] ?? '';

  if (!is_string($token) || !hash_equals($_SESSION['csrf'], $token)) {
    http_response_code(403);
    exit('Nieprawidłowy token formularza.');
  }

  // Ukryte pole "akcja" mówi, który formularz został wysłany.
  $akcja = $_POST['akcja'] ?? '';

  /* ---------- AKCJA: dodaj usługę ----------
     Schemat: sprawdź dane, zapisz do bazy, przekieruj. */
  if ($akcja === 'dodaj') {

    $nazwa = trim((string) ($_POST['nazwa'] ?? ''));   // trim usuwa spacje z brzegów
    $cena = (int) ($_POST['cena'] ?? 0);               // tekst zamieniamy na liczbę
    // popularność ucinamy do zakresu 0-100
    $pop = max(0, min(100, (int) ($_POST['popularnosc'] ?? 0)));

    // 1. SPRAWDŹ: nazwa niepusta i do 100 znaków, cena większa od zera
    if ($nazwa !== '' && strlen($nazwa) <= 100 && $cena > 0) {

      // 2. ZAPISZ: prepare() z parametrami (:nazwa itd.) chroni przed
      //    SQL injection, bo dane są wysyłane osobno od zapytania.
      $z = $pdo->prepare(
        'INSERT INTO uslugi (nazwa, cena, popularnosc)
         VALUES (:nazwa, :cena, :pop)'
      );

      $z->execute([
        'nazwa' => $nazwa,
        'cena' => $cena,
        'pop' => $pop
      ]);

      // 3. PRZEKIERUJ: po przekierowaniu F5 powtarza GET, a nie POST,
      //    więc usługa nie doda się drugi raz.
      header('Location: admin.php?ok=dodano');
      exit;   // po header() zawsze exit
    }

    // Dane złe: przechodzimy dalej i pokażemy komunikat nad tabelą.
    $blad = 'Podaj nazwę (do 100 znaków) i cenę większą od zera.';
  }

  /* ---------- AKCJA: usuń usługę ---------- */
  if ($akcja === 'usun') {

    // WHERE id = :id jest konieczne. Bez niego skasowałoby się wszystko.
    $z = $pdo->prepare('DELETE FROM uslugi WHERE id = :id');
    $z->execute(['id' => (int) ($_POST['id'] ?? 0)]);

    header('Location: admin.php?ok=usunieto');
    exit;
  }
}

/* =====================================================================
   KOMUNIKAT PO PRZEKIEROWANIU (z adresu, np. admin.php?ok=dodano)
   ===================================================================== */

// Lista dozwolonych komunikatów. Z adresu bierzemy tylko KLUCZ,
// a tekst pochodzi z tej tablicy, więc nikt nie wstawi własnego.
$komunikaty = [
  'dodano' => 'Usługa dodana.',
  'usunieto' => 'Usługa usunięta.',
  'zapisano' => 'Zmiany zapisane.'   // ustawiany przez edytuj.php
];

$ok = $_GET['ok'] ?? '';
$info = is_string($ok) ? ($komunikaty[$ok] ?? '') : '';

/* =====================================================================
   LISTA USŁUG DO TABELI (SELECT, bez danych od użytkownika,
   więc wystarczy zwykłe query)
   ===================================================================== */
$uslugi = $pdo->query(
  'SELECT id, nazwa, cena FROM uslugi ORDER BY nazwa'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Panel – Szprycha</title>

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
    <a class="btn btn-sm btn-outline-light me-2" href="index.php">Strona</a>
    <a class="btn btn-sm btn-outline-light" href="wyloguj.php">Wyloguj</a>
  </div>
</nav>

<main class="container py-4">

  <!-- ================= KOMUNIKATY =================
       id="komunikat" używa admin.js do pokazywania własnych komunikatów.
       PHP wypełnia go po zwykłym wysłaniu formularza (bez JS). -->
  <div id="komunikat" role="status">
    <?php if ($info !== ''): ?>
      <div class="alert alert-success"><?= htmlspecialchars($info) ?></div>
    <?php endif; ?>

    <?php if ($blad !== ''): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($blad) ?></div>
    <?php endif; ?>
  </div>

  <!-- Siatka Bootstrapa (12 kolumn): na dużym ekranie 8 + 4 obok siebie,
       na telefonie jedna pod drugą. -->
  <div class="row g-4">

    <!-- ================= LEWA KOLUMNA: TABELA USŁUG ================= -->
    <div class="col-lg-8">

      <h2 class="h4">Usługi</h2>

      <table class="table table-striped align-middle">

        <thead class="table-dark">
          <tr>
            <th>Usługa</th>
            <th class="text-end">Cena</th>
            <th></th>
          </tr>
        </thead>

        <!-- id="uslugi-body": tu admin.js dopisuje nowe wiersze -->
        <tbody id="uslugi-body">

          <!-- Jeden wiersz na każdą usługę z bazy -->
          <?php foreach ($uslugi as $usluga): ?>
            <tr>
              <td><?= htmlspecialchars($usluga['nazwa']) ?></td>
              <!-- (int) gwarantuje, że wypisze się liczba -->
              <td class="text-end"><?= (int) $usluga['cena'] ?> zł</td>
              <td class="text-end">

                <!-- Edycja: zwykły link (GET), bo tylko otwiera formularz -->
                <a class="btn btn-sm btn-outline-secondary me-1"
                   href="edytuj.php?id=<?= (int) $usluga['id'] ?>">Edytuj</a>

                <!-- Usuwanie: formularz POST (zmiana w bazie), z tokenem CSRF -->
                <form method="post" class="d-inline">
                  <input type="hidden" name="csrf"
                         value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
                  <input type="hidden" name="akcja" value="usun">
                  <input type="hidden" name="id" value="<?= (int) $usluga['id'] ?>">
                  <button class="btn btn-sm btn-outline-danger">Usuń</button>
                </form>

              </td>
            </tr>
          <?php endforeach; ?>

          <!-- Pusta tabela: klasa "brak" pozwala admin.js usunąć ten wiersz -->
          <?php if (!$uslugi): ?>
            <tr class="brak">
              <td colspan="3" class="text-center text-muted">Brak usług.</td>
            </tr>
          <?php endif; ?>

        </tbody>
      </table>

    </div>

    <!-- ================= PRAWA KOLUMNA: FORMULARZ DODAWANIA ================= -->
    <div class="col-lg-4">

      <h2 class="h4">Dodaj usługę</h2>

      <!-- id="formularz-uslugi": po nim admin.js przechwytuje wysłanie.
           Bez JavaScriptu to jest zwykły POST do admin.php (obsługa wyżej). -->
      <form id="formularz-uslugi" method="post" class="card card-body shadow-sm">

        <input type="hidden" name="csrf"
               value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
        <input type="hidden" name="akcja" value="dodaj">

        <label for="nazwa" class="form-label">Nazwa</label>
        <input id="nazwa" name="nazwa" class="form-control mb-3" required maxlength="100">

        <label for="cena" class="form-label">Cena (zł)</label>
        <input id="cena" name="cena" type="number" min="1" class="form-control mb-3" required>

        <label for="popularnosc" class="form-label">Popularność (0–100)</label>
        <input id="popularnosc" name="popularnosc" type="number" min="0" max="100"
               value="0" class="form-control mb-3">

        <button class="btn btn-primary">Dodaj</button>

      </form>

    </div>

  </div>

</main>

<!-- Skrypt na końcu body, żeby formularz już istniał, gdy się uruchomi -->
<script src="admin.js"></script>

</body>
</html>
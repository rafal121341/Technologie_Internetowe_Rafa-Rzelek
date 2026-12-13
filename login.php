<?php
/* =====================================================================
   login.php: logowanie do panelu administratora
   ---------------------------------------------------------------------
   Kto tu wchodzi: każdy (link "Panel" w stopce strony głównej).
   Co robi:
     GET  -> pokazuje formularz logowania.
     POST -> sprawdza login i hasło; przy sukcesie zapisuje użytkownika
             w sesji i przekierowuje do admin.php.
   Powiązane: baza.php (połączenie), setup.php (tworzy konto admina),
              auth.php (strażnik, który odsyła tu niezalogowanych),
              wyloguj.php (kończy sesję).
   Układ pliku: najpierw logika PHP, a pod spodem HTML (Bootstrap).
   ===================================================================== */

// Start sesji. Bez tego $_SESSION nie działa. Musi być przed jakimkolwiek
// wypisaniem HTML, inaczej będzie błąd "headers already sent".
// (Zamiast tej linii możesz użyć require 'sesja.php' z bezpieczniejszym ciasteczkiem.)
session_start();
require 'baza.php';   // połączenie z bazą, daje zmienną $pdo

// Jeśli ktoś jest już zalogowany, nie pokazujemy mu formularza,
// tylko od razu wysyłamy do panelu.
if (!empty($_SESSION['uzytkownik'])) {
  header('Location: admin.php');
  exit;   // po header() zawsze exit
}

$blad = '';   // komunikat o błędzie (pusty = wszystko w porządku)

/* =====================================================================
   SPRAWDZENIE LOGINU I HASŁA (tylko gdy kliknięto "Zaloguj")
   ===================================================================== */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

  // 1. Szukamy użytkownika po loginie. Login pochodzi od użytkownika,
  //    więc prepare() z parametrem :login (ochrona przed SQL injection).
  //    Pobieramy skrót hasła, a nie samo hasło, bo hasła w bazie nie ma.
  $z = $pdo->prepare(
    'SELECT login, haslo_hash FROM uzytkownicy WHERE login = :login');
  $z->execute(['login' => trim((string) ($_POST['login'] ?? ''))]);
  $u = $z->fetch();   // jeden wiersz jako tablica, albo false, gdy nie ma takiego loginu

  // 2. Sprawdzamy hasło. password_verify porównuje wpisane hasło
  //    ze skrótem zapisanym w bazie (przez password_hash w setup.php).
  //    $u && ... : gdy użytkownika nie ma, do password_verify nawet nie dochodzimy.
  if ($u && password_verify((string) ($_POST['haslo'] ?? ''), $u['haslo_hash'])) {

    // Nowy numer sesji po zalogowaniu. Chroni przed przejęciem sesji,
    // którą atakujący mógł podsunąć przed logowaniem.
    session_regenerate_id(true);

    // Zapamiętujemy, kto jest zalogowany. Strażnik auth.php sprawdza
    // dokładnie ten wpis na każdej stronie panelu.
    $_SESSION['uzytkownik'] = $u['login'];

    header('Location: admin.php');
    exit;
  }

  // Zły login ALBO złe hasło: ten sam komunikat w obu przypadkach.
  // Dzięki temu nikt nie sprawdzi, które loginy istnieją.
  $blad = 'Błędny login lub hasło.';
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Logowanie – Szprycha</title>

  <!-- Bootstrap z CDN. integrity sprawdza, czy plik nie został podmieniony. -->
  <link rel="stylesheet"
    href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
    integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH"
    crossorigin="anonymous">
</head>
<body class="bg-light">

  <!-- Wąska kolumna (420 px) na środku, bo formularz jest krótki -->
  <main class="container py-5" style="max-width: 420px;">
    <h1 class="h3 mb-4">Panel Szprychy</h1>

    <!-- Błąd logowania (tylko po nieudanej próbie) -->
    <?php if ($blad !== ''): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($blad) ?></div>
    <?php endif; ?>

    <!-- ================= FORMULARZ LOGOWANIA =================
         Brak atrybutu action, więc formularz wysyła się na ten sam adres (login.php).
         Metoda POST, bo dane (hasło) nie mogą trafić do adresu strony. -->
    <form method="post" class="card card-body shadow-sm">
      <label for="login" class="form-label">Login</label>
      <!-- autofocus ustawia kursor od razu w tym polu -->
      <input id="login" name="login" class="form-control mb-3" required autofocus>

      <label for="haslo" class="form-label">Hasło</label>
      <!-- type="password" ukrywa wpisywane znaki -->
      <input id="haslo" name="haslo" type="password" class="form-control mb-3" required>

      <button class="btn btn-primary">Zaloguj</button>
    </form>

    <p class="mt-3"><a href="index.php">← Wróć do strony</a></p>
  </main>
</body>
</html>

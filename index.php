<?php
/* =====================================================================
   index.php: strona główna Szprychy (wersja z bazą danych)
   ---------------------------------------------------------------------
   Kto tu wchodzi: każdy (strona publiczna).
   Co robi:
     1. Pobiera cennik z bazy (PHP) i wstawia go do tabeli.
     2. Obsługuje filtr ceny z adresu (?max=100) i powitanie (?imie=Ola).
     3. Ładuje app.js, który po otwarciu strony pobiera cennik jeszcze raz
        z api.php, rysuje wykres i obsługuje filtr na żywo.
   Powiązane: baza.php (połączenie), api.php (dane w JSON), app.js,
              style.css, login.php (link "Panel" w stopce).
   Statyczna wersja bez PHP (pod GitHub Pages) to index.html.
   Układ pliku: najpierw logika PHP, a pod spodem HTML.
   ===================================================================== */

require 'baza.php';   // połączenie z bazą, daje zmienną $pdo

// Dane używane w stopce.
$firma = 'Szprycha';
$rok = date('Y');   // bieżący rok, więc nie trzeba go zmieniać ręcznie

/* ---------- Powitanie z adresu, np. index.php?imie=Ola ---------- */
$imie = $_GET['imie'] ?? '';   // ?? daje pusty tekst, gdy parametru nie ma
// Parametr musi być tekstem i nie może być pusty, inaczej używamy "Gościu".
if (!is_string($imie) || trim($imie) === '') {
  $imie = 'Gościu';
}
// Uwaga: imię pochodzi od użytkownika, więc przy wypisywaniu
// używamy htmlspecialchars (ochrona przed XSS).

/* ---------- Filtr ceny z adresu, np. index.php?max=100 ----------
   Działa też bez JavaScriptu: formularz filtra wysyła GET. */
$max = null;   // null = brak filtra
// Przyjmujemy tylko tekst złożony z cyfr i najwyżej 9 znaków.
// Wszystko inne (litery, minus, tablica) ignorujemy.
if (isset($_GET['max']) && is_string($_GET['max'])
    && ctype_digit($_GET['max']) && strlen($_GET['max']) <= 9) {
  $max = (int) $_GET['max'];
}

/* ---------- Pobranie usług z bazy ---------- */
if ($max !== null) {
  // Jest filtr: dane od użytkownika w zapytaniu, więc prepare()
  // z parametrem :max (ochrona przed SQL injection).
  $z = $pdo->prepare(
    'SELECT nazwa, cena FROM uslugi WHERE cena <= :max ORDER BY cena');
  $z->execute(['max' => $max]);
  $uslugi = $z->fetchAll();
} else {
  // Brak filtra: nie ma danych od użytkownika, więc wystarczy query().
  $uslugi = $pdo->query(
    'SELECT nazwa, cena FROM uslugi ORDER BY cena')->fetchAll();
}
?>
<!DOCTYPE html>
<html lang="pl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Szprycha – pracownia rowerowa</title>
  <!-- ?v=4: po zmianie CSS zwiększ numer, a przeglądarka pobierze nowy plik -->
  <link rel="stylesheet" href="style.css?v=4">
  <!-- defer: skrypt uruchomi się po zbudowaniu strony -->
  <script src="app.js" defer></script>
</head>
<body>

  <!-- ================= NAGŁÓWEK: LOGO I MENU ================= -->
  <header class="site-header">
    <a class="logo" href="#">
      <!-- Logo jako inline SVG. role i aria-labelledby dają czytnikowi ekranu opis. -->
      <svg viewBox="0 0 120 64" width="72" height="38"
           role="img" aria-labelledby="logo-tytul">
        <title id="logo-tytul">Szprycha</title>
        <!-- koła -->
        <circle cx="28" cy="42" r="18" fill="none" stroke="#8f7bff" stroke-width="5"/>
        <circle cx="92" cy="42" r="18" fill="none" stroke="#8f7bff" stroke-width="5"/>
        <!-- rama -->
        <polyline points="28,42 48,14 80,14 92,42" fill="none" stroke="#8f7bff"
                  stroke-width="5" stroke-linejoin="round" stroke-linecap="round"/>
        <polyline points="48,14 60,42 80,14" fill="none" stroke="#8f7bff"
                  stroke-width="5" stroke-linejoin="round" stroke-linecap="round"/>
      </svg>
      <span>Szprycha</span>
    </a>
    <!-- Przycisk widoczny tylko na telefonie. Klika go app.js (menu--open). -->
    <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menu">Menu</button>
    <nav class="menu" id="menu">
      <a href="#uslugi">Usługi</a>
      <a href="#cennik">Cennik</a>
      <a href="#kontakt">Kontakt</a>
    </nav>
  </header>

  <main>

    <!-- ================= SEKCJA 1: USŁUGI (id="uslugi") ================= -->
    <section id="uslugi">
      <div class="intro">
        <div class="intro__text">
          <!-- Powitanie z PHP. htmlspecialchars chroni przed XSS, bo imię pochodzi z adresu. -->
          <p class="greeting">Cześć, <?= htmlspecialchars($imie) ?>!</p>
          <h1>Pracownia Rowerowa Szprycha</h1>
          <p>Szybki serwis, uczciwe ceny i rower gotowy na kolejny sezon. Bydgoszcz.</p>
          <a class="btn" href="#cennik">Zobacz cennik</a>
          <ul class="stats">
            <li><strong>12 lat</strong><span>doświadczenia</span></li>
            <li><strong>2000+</strong><span>naprawionych rowerów</span></li>
            <li><strong>24 h</strong><span>typowy czas naprawy</span></li>
          </ul>
        </div>
        <img class="intro__img" src="rower.svg" alt="Rower na stojaku w warsztacie">
      </div>

      <h2>Usługi</h2>
      <!-- Karty usług wpisane na stałe (to opis oferty). Cennik poniżej pochodzi z bazy. -->
      <div class="cards">
        <article class="card">
          <h3>Przegląd</h3>
          <p>Hamulce, przerzutki i smarowanie łańcucha.</p>
          <p class="card__price">od 120 zł</p>
        </article>
        <article class="card card--highlight">
          <p class="badge">Najczęściej wybierane</p>
          <h3>Przegląd generalny</h3>
          <p>Pełna regulacja, wymiana smarów, centrowanie kół.</p>
          <p class="card__price">od 250 zł</p>
        </article>
        <article class="card">
          <h3>Naprawa dętki</h3>
          <p>Łatanie lub wymiana dętki z montażem.</p>
          <p class="card__price">od 30 zł</p>
        </article>
      </div>

      <h2>Jak to działa</h2>
      <ol class="steps">
        <li><h3>Przywozisz rower</h3><p>Bez umawiania, w godzinach otwarcia.</p></li>
        <li><h3>Wyceniamy</h3><p>Przed naprawą dostajesz konkretną cenę.</p></li>
        <li><h3>Odbierasz</h3><p>Dzwonimy, gdy rower jest gotowy.</p></li>
      </ol>

      <h2>Opinie klientów</h2>
      <div class="reviews">
        <figure class="review">
          <blockquote><p>Rower jak nowy, a cena zgodna z wyceną. Polecam.</p></blockquote>
          <figcaption>Marta, Bydgoszcz</figcaption>
        </figure>
        <figure class="review">
          <blockquote><p>Szybka naprawa przed wyjazdem, w jeden dzień.</p></blockquote>
          <figcaption>Piotr, Fordon</figcaption>
        </figure>
      </div>
    </section>

    <!-- ================= SEKCJA 2: CENNIK (id="cennik") ================= -->
    <section id="cennik">
      <h2>Cennik</h2>

      <!-- Filtr ceny. id="filtr" i id="max" znajduje app.js.
           Bez JavaScriptu formularz wysyła GET (index.php?max=100) i PHP
           filtruje usługi. Z JavaScriptem app.js blokuje wysłanie i filtruje
           na żywo przez api.php. Style są wpisane w atrybutach style. -->
      <form id="filtr" method="get" action="#cennik"
            style="display: flex; flex-wrap: wrap; gap: 12px; align-items: center; margin: 0 0 20px;">
        <label for="max">Maksymalna cena (zł)</label>
        <!-- value: po filtrowaniu przez PHP pole pokazuje wpisaną wartość.
             (int) w $max gwarantuje, że to liczba -->
        <input id="max" name="max" type="number" min="0"
               value="<?= $max !== null ? $max : '' ?>"
               style="padding: 8px 12px; border: 1px solid #e4e4ef; border-radius: 8px; font: inherit; width: 120px;">
        <button type="submit"
                style="padding: 8px 18px; border: 0; border-radius: 999px; background: #4426ff; color: #fff; font: inherit; font-weight: 700; cursor: pointer;">Filtruj</button>
        <!-- Link wyłączający filtr (pokazuje wszystkie usługi), widoczny tylko gdy filtr jest włączony -->
        <?php if ($max !== null): ?>
          <a href="index.php#cennik">Pokaż wszystkie</a>
        <?php endif; ?>
      </form>

      <!-- Komunikat o stanie ładowania. Wypełnia go app.js.
           role="status" sprawia, że czytnik ekranu odczyta zmianę. -->
      <p id="status" role="status"></p>

      <!-- Tabela cennika. id="cennik-body" to miejsce, które app.js podmienia danymi z api.php.
           Zawartość z PHP widać od razu po otwarciu strony (i działa bez JavaScriptu). -->
      <table class="price-table">
        <thead>
          <tr><th>Usługa</th><th class="num">Cena</th></tr>
        </thead>
        <tbody id="cennik-body">
          <!-- Jeden wiersz na każdą usługę z bazy -->
          <?php foreach ($uslugi as $usluga): ?>
            <tr>
              <!-- htmlspecialchars: ochrona przed XSS przy wypisywaniu tekstu z bazy -->
              <td><?= htmlspecialchars($usluga['nazwa']) ?></td>
              <!-- (int) gwarantuje, że wypisze się liczba -->
              <td class="num"><?= (int) $usluga['cena'] ?> zł</td>
            </tr>
          <?php endforeach; ?>
          <!-- Pusta lista (np. filtr zbyt niski) -->
          <?php if (!$uslugi): ?>
            <tr><td colspan="2">Brak usług w tej cenie.</td></tr>
          <?php endif; ?>
        </tbody>
      </table>

      <!-- Wykres popularności. PHP go nie rysuje: zostawia puste miejsce,
           które wypełnia app.js (funkcja rysujWykres) po pobraniu danych.
           Atrybut hidden ukrywa blok, dopóki wykres nie jest gotowy
           (albo gdy JavaScript nie działa). -->
      <div id="wykres-sekcja" hidden>
        <h2>Popularność usług</h2>
        <svg id="wykres" class="chart" viewBox="0 0 600 60" width="100%"
             role="img" aria-label="Wykres słupkowy popularności usług"
             style="max-width: 600px; height: auto; display: block; background: #fff; border: 1px solid #e4e4ef; border-radius: 14px;"></svg>
      </div>

      <h2>Najczęstsze pytania</h2>
      <!-- details i summary: rozwijane pytania bez JavaScriptu -->
      <div class="faq">
        <details>
          <summary>Czy muszę się umawiać?</summary>
          <p>Nie, wystarczy przyjść w godzinach otwarcia. Przy większych naprawach warto zadzwonić.</p>
        </details>
        <details>
          <summary>Ile trwa przegląd?</summary>
          <p>Standardowy przegląd zwykle robimy w 24 godziny.</p>
        </details>
        <details>
          <summary>Czy wymieniacie części?</summary>
          <p>Tak. Cenę części podajemy przed naprawą, nic nie dokładamy bez Twojej zgody.</p>
        </details>
      </div>
    </section>
  </main>

  <!-- ================= STOPKA: KONTAKT (id="kontakt") ================= -->
  <footer id="kontakt">
    <h2>Kontakt</h2>
    <p>ul. Przykładowa 1, Bydgoszcz</p>
    <p>Telefon: <a href="tel:+48500100200">500 100 200</a></p>
    <p>E-mail: <a href="mailto:kontakt@szprycha.pl">kontakt@szprycha.pl</a></p>
    <p>Godziny: pon–pt 10:00–18:00, sob 10:00–14:00</p>
    <!-- Rok i nazwa firmy ze zmiennych PHP z góry pliku -->
    <p>&copy; <?= $rok ?> <?= $firma ?></p>
    <!-- Link do logowania do panelu administratora -->
    <p><a href="login.php">Panel</a></p>
  </footer>
</body>
</html>

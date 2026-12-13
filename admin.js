/* =====================================================================
   admin.js: dodawanie usługi w panelu BEZ przeładowania strony
   ---------------------------------------------------------------------
   Ładowany przez: admin.php (na końcu <body>: <script src="admin.js">)
   Rozmawia z:     api.php (metoda POST, dane w formacie JSON)

   Jak to działa w skrócie:
   1. Użytkownik wypełnia formularz i klika "Dodaj".
   2. Zwykłe wysłanie formularza (które przeładowałoby stronę) blokujemy.
   3. Zamiast tego wysyłamy dane do api.php przez fetch (POST + JSON).
   4. API odpowiada kodem statusu (201, 400, 401...).
   5. Zależnie od kodu pokazujemy komunikat i (przy 201) dopisujemy
      nowy wiersz do tabeli.

   Gdyby JavaScript nie działał, formularz nadal zadziała po staremu:
   zwykły POST do admin.php (obsługa jest w PHP).
   ===================================================================== */

// Szukamy formularza dodawania usługi (ma id="formularz-uslugi" w admin.php).
const formularz = document.querySelector('#formularz-uslugi');

// Ten sam plik mógłby trafić na stronę bez formularza, a wtedy
// formularz === null. Ten if chroni przed błędem w konsoli.
if (formularz) {

  /* ---------- Elementy strony, których będziemy używać ---------- */

  // Miejsce na zielone/czerwone komunikaty nad tabelą (div#komunikat).
  const komunikat = document.querySelector('#komunikat');

  // Ciało tabeli z usługami (tbody#uslugi-body), do niego dopisujemy wiersze.
  const tabelaBody = document.querySelector('#uslugi-body');

  // Przycisk "Dodaj". Blokujemy go na czas wysyłania, żeby nie dało się
  // kliknąć dwa razy i dodać usługi podwójnie.
  const przycisk = formularz.querySelector('button');

  // Token CSRF z ukrytego pola formularza. Nie jest potrzebny do samego
  // API, ale nowy wiersz ma przycisk "Usuń" (zwykły formularz POST do
  // admin.php), a ten wymaga tokenu.
  const csrf = formularz.querySelector('input[name="csrf"]').value;


  /* =================================================================
     pokazKomunikat(tekst, typ)
     Pokazuje ramkę Bootstrapa nad tabelą.
       typ: 'success' (zielona), 'danger' (czerwona), 'warning' (żółta)
     ================================================================= */
  function pokazKomunikat(tekst, typ) {
    const alert = document.createElement('div');
    alert.className = 'alert alert-' + typ;   // klasy Bootstrapa
    alert.textContent = tekst;                // textContent, nie innerHTML (ochrona przed XSS)

    // replaceChildren() usuwa stary komunikat i wstawia nowy,
    // więc komunikaty się nie kumulują.
    komunikat.replaceChildren(alert);
  }


  /* =================================================================
     dodajWiersz(usluga)
     Buduje nowy wiersz <tr> i dopisuje go na końcu tabeli.
       usluga: obiekt z odpowiedzi API, np. {id: 7, nazwa: 'Test', cena: 25}
     Wiersz wygląda tak samo, jak ten generowany przez PHP w admin.php:
       | nazwa | cena zł | [Edytuj] [Usuń] |
     ================================================================= */
  function dodajWiersz(usluga) {

    // Jeśli tabela była pusta, jest w niej wiersz "Brak usług."
    // (klasa .brak). Usuwamy go, bo już nie jest prawdą.
    const brak = tabelaBody.querySelector('.brak');
    if (brak) brak.remove();

    // Wiersz tabeli
    const wiersz = document.createElement('tr');

    // Komórka z nazwą. textContent wstawia tekst dosłownie, więc nazwa
    // typu <b>Test</b> pokaże się jako tekst i nic się nie wykona (XSS).
    const nazwa = document.createElement('td');
    nazwa.textContent = usluga.nazwa;

    // Komórka z ceną, wyrównana do prawej (klasa Bootstrapa text-end).
    const cena = document.createElement('td');
    cena.className = 'text-end';
    cena.textContent = usluga.cena + ' zł';

    // Komórka z przyciskami akcji
    const akcje = document.createElement('td');
    akcje.className = 'text-end';

    // Przycisk "Edytuj": zwykły link do edytuj.php?id=...
    // encodeURIComponent bezpiecznie koduje id do użycia w adresie.
    const edytuj = document.createElement('a');
    edytuj.className = 'btn btn-sm btn-outline-secondary me-1';
    edytuj.href = 'edytuj.php?id=' + encodeURIComponent(usluga.id);
    edytuj.textContent = 'Edytuj';

    // Przycisk "Usuń": formularz POST (usuwanie zawsze przez POST, nie link).
    const usun = document.createElement('form');
    usun.method = 'post';
    usun.className = 'd-inline';   // formularz w jednej linii z przyciskiem Edytuj

    // Trzy ukryte pola, które admin.php oczekuje przy usuwaniu:
    //   csrf  - token zabezpieczający
    //   akcja - mówi PHP, że to usuwanie
    //   id    - która usługa ma zniknąć
    [['csrf', csrf], ['akcja', 'usun'], ['id', String(usluga.id)]].forEach(function (para) {
      const pole = document.createElement('input');
      pole.type = 'hidden';
      pole.name = para[0];    // nazwa pola
      pole.value = para[1];   // wartość pola
      usun.appendChild(pole);
    });

    const guzik = document.createElement('button');
    guzik.className = 'btn btn-sm btn-outline-danger';
    guzik.textContent = 'Usuń';
    usun.appendChild(guzik);

    // Składamy wszystko: przyciski w komórkę, komórki w wiersz,
    // wiersz do tabeli.
    akcje.append(edytuj, usun);
    wiersz.append(nazwa, cena, akcje);
    tabelaBody.appendChild(wiersz);
  }


  /* =================================================================
     Obsługa wysłania formularza (kliknięcie "Dodaj")
     async = w środku możemy używać await (czekanie na sieć bez
     zamrażania strony).
     ================================================================= */
  formularz.addEventListener('submit', async function (event) {

    // Blokujemy zwykłe wysłanie formularza, które przeładowałoby stronę.
    event.preventDefault();

    // Odczytujemy wartości z pól formularza.
    // trim() usuwa spacje z początku i końca nazwy.
    const nazwa = document.querySelector('#nazwa').value.trim();
    const cena = Number(document.querySelector('#cena').value);                     // tekst -> liczba
    const popularnosc = Number(document.querySelector('#popularnosc').value || 0);  // puste pole = 0

    // Blokujemy przycisk na czas wysyłania.
    przycisk.disabled = true;

    try {

      // Wysyłamy żądanie do API.
      // await czeka na odpowiedź serwera, ale nie zamraża strony.
      const odpowiedz = await fetch('api.php', {
        method: 'POST',                                    // zmieniamy dane, więc POST
        headers: { 'Content-Type': 'application/json' },   // mówimy serwerowi, że wysyłamy JSON
        body: JSON.stringify({ nazwa, cena, popularnosc }) // obiekt JS -> tekst JSON
      });

      // Próbujemy odczytać JSON z odpowiedzi (np. {"id":7,...} albo {"blad":"..."}).
      // Przy błędzie 500 odpowiedź może nie być JSON-em, wtedy zostaje {}.
      let dane = {};
      try {
        dane = await odpowiedz.json();
      } catch (e) { /* odpowiedź bez JSON-a, np. błąd 500 */ }

      // Reagujemy na kod statusu zwrócony przez api.php:
      if (odpowiedz.status === 201) {
        // 201 Created: usługa zapisana w bazie. Dopisujemy wiersz,
        // czyścimy formularz i pokazujemy zielony komunikat.
        dodajWiersz(dane);
        formularz.reset();
        pokazKomunikat('Usługa dodana.', 'success');

      } else if (odpowiedz.status === 401) {
        // 401 Unauthorized: sesja wygasła, użytkownik niezalogowany.
        pokazKomunikat('Sesja wygasła. Zaloguj się ponownie.', 'warning');

      } else if (odpowiedz.status === 400) {
        // 400 Bad Request: złe dane (np. pusta nazwa, cena 0).
        // Serwer sam podaje powód w polu "blad".
        pokazKomunikat(dane.blad || 'Nieprawidłowe dane.', 'danger');

      } else {
        // Każdy inny kod (415, 500...). fetch NIE zgłasza tu błędu,
        // więc musimy sprawdzić status sami.
        pokazKomunikat('Nie udało się dodać usługi (HTTP ' + odpowiedz.status + ').', 'danger');
      }

    } catch (blad) {
      // catch łapie tylko prawdziwe awarie sieci (serwer wyłączony,
      // brak internetu), a nie kody 4xx i 5xx.
      pokazKomunikat('Błąd połączenia.', 'danger');

    } finally {
      // finally wykona się zawsze: po sukcesie i po błędzie.
      // Odblokowujemy przycisk, żeby można było dodać kolejną usługę.
      przycisk.disabled = false;
    }
  });
}
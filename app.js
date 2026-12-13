/* =====================================================================
   app.js: skrypt strony głównej (index.php)
   ---------------------------------------------------------------------
   Ładowany przez: index.php (<script src="app.js" defer>). Atrybut defer
                   uruchamia skrypt dopiero po zbudowaniu całej strony,
                   więc wszystkie elementy już istnieją.
   Rozmawia z:     api.php (GET, odpowiedź w formacie JSON)
   Co robi:
     1. Menu na telefonie (przycisk "Menu" rozwija i zwija linki).
     2. Pobiera cennik z api.php przez fetch i rysuje tabelę.
     3. Rysuje wykres popularności w SVG.
     4. Filtr ceny na żywo (z debounce), bez przeładowania strony.
   ===================================================================== */


/* =====================================================================
   1. MENU NA TELEFONIE
   Przycisk .menu-toggle widać tylko na wąskim ekranie (CSS). Kliknięcie
   dodaje albo zdejmuje klasę menu--open, a CSS pokazuje lub chowa linki.
   ===================================================================== */
const przycisk = document.querySelector('.menu-toggle');
const menu = document.querySelector('.menu');

// Sprawdzamy, czy oba elementy istnieją, żeby nie było błędu w konsoli.
if (przycisk && menu) {
  przycisk.addEventListener('click', function () {
    // toggle dodaje klasę, gdy jej nie ma, a zdejmuje, gdy jest.
    // Zwraca true, gdy po zmianie klasa jest ustawiona (menu otwarte).
    const otwarte = menu.classList.toggle('menu--open');

    // aria-expanded mówi czytnikowi ekranu, czy menu jest rozwinięte.
    przycisk.setAttribute('aria-expanded', String(otwarte));
  });
}


/* =====================================================================
   2. ELEMENTY STRONY I STAŁE DLA CENNIKA
   ===================================================================== */
const statusInfo = document.querySelector('#status');         // <p> z komunikatem nad tabelą
const tabelaBody = document.querySelector('#cennik-body');    // <tbody> tabeli cennika
const poleMax = document.querySelector('#max');               // pole "Maksymalna cena"
const formularzFiltra = document.querySelector('#filtr');     // formularz z polem ceny
const wykres = document.querySelector('#wykres');             // <svg> wykresu
const wykresSekcja = document.querySelector('#wykres-sekcja'); // blok z nagłówkiem i wykresem

// Adres przestrzeni nazw SVG. Potrzebny do tworzenia elementów SVG z JS.
const SVG_NS = 'http://www.w3.org/2000/svg';


/* =====================================================================
   pokazTabele(uslugi)
   Podmienia wiersze tabeli na te z podanej listy.
     uslugi: tablica obiektów z api.php, np. [{nazwa: 'Przegląd', cena: 120}, ...]
   ===================================================================== */
function pokazTabele(uslugi) {
  // Usuwamy stare wiersze (te z PHP albo z poprzedniego filtrowania).
  tabelaBody.replaceChildren();

  // Pusty stan: żadna usługa nie pasuje do filtra.
  if (uslugi.length === 0) {
    const wiersz = document.createElement('tr');
    const komorka = document.createElement('td');
    komorka.colSpan = 2;   // komórka na całą szerokość tabeli (2 kolumny)
    komorka.textContent = 'Brak usług w tej cenie.';
    wiersz.appendChild(komorka);
    tabelaBody.appendChild(wiersz);
    return;   // kończymy, nie ma co rysować dalej
  }

  // Jeden wiersz <tr> na każdą usługę.
  uslugi.forEach(function (usluga) {
    const wiersz = document.createElement('tr');

    const nazwa = document.createElement('td');
    // textContent wstawia tekst dosłownie. Nazwa typu <b>Test</b>
    // pokaże się jako tekst i nic się nie wykona (ochrona przed XSS).
    nazwa.textContent = usluga.nazwa;

    const cena = document.createElement('td');
    cena.className = 'num';   // klasa z style.css: wyrównanie do prawej
    cena.textContent = usluga.cena + ' zł';

    wiersz.append(nazwa, cena);
    tabelaBody.appendChild(wiersz);
  });
}


/* =====================================================================
   elementSvg(nazwa, atrybuty)
   Pomocnik: tworzy element SVG i od razu ustawia mu atrybuty.
     nazwa:    np. 'rect' (prostokąt) albo 'text' (napis)
     atrybuty: obiekt, np. {x: 10, y: 20, fill: 'red'}
   Zwykłe createElement('rect') nic by nie narysowało, bo SVG ma własną
   przestrzeń nazw, dlatego jest createElementNS.
   ===================================================================== */
function elementSvg(nazwa, atrybuty) {
  const el = document.createElementNS(SVG_NS, nazwa);   // SVG ma własną przestrzeń nazw
  for (const klucz in atrybuty) {
    el.setAttribute(klucz, atrybuty[klucz]);
  }
  return el;
}


/* =====================================================================
   rysujWykres(uslugi)
   Rysuje wykres słupkowy popularności: etykieta, słupek i liczba
   w każdym wierszu. Długość słupka zależy od wartości popularnosc.
   ===================================================================== */
function rysujWykres(uslugi) {
  // Jeśli strona nie ma wykresu (brak <svg id="wykres">), nic nie robimy.
  if (!wykres) return;

  // Czyścimy stary wykres.
  wykres.replaceChildren();

  // Brak usług = chowamy cały blok (nagłówek i wykres).
  if (wykresSekcja) wykresSekcja.hidden = uslugi.length === 0;
  if (uslugi.length === 0) return;

  // Wymiary w jednostkach układu SVG (viewBox), nie w pikselach ekranu.
  const szerEtyk = 170;    // miejsce po lewej na nazwy usług
  const maxSlupek = 330;   // długość najdłuższego słupka
  const wysSlupek = 28;    // wysokość słupka
  const odstep = 14;       // odstęp między słupkami

  // Największa popularność: najdłuższy słupek odpowiada jej wartości.
  // Math.max(1, ...) chroni przed dzieleniem przez zero.
  const najwieksza = Math.max(1, ...uslugi.map(u => Number(u.popularnosc)));

  // Wysokość wykresu rośnie razem z liczbą usług.
  wykres.setAttribute('viewBox', '0 0 600 ' + (10 + uslugi.length * (wysSlupek + odstep)));

  // i to numer wiersza (0, 1, 2...), po nim liczymy pozycję w pionie.
  uslugi.forEach(function (usluga, i) {
    const y = 10 + i * (wysSlupek + odstep);         // góra słupka
    const srodek = y + wysSlupek / 2 + 5;            // wysokość napisów (mniej więcej środek słupka)
    // proporcja: popularność / największa popularność * maksymalna długość
    const dlugosc = Math.round(Number(usluga.popularnosc) / najwieksza * maxSlupek);

    // Nazwa usługi po lewej, wyrównana do prawej krawędzi pola etykiet.
    const etykieta = elementSvg('text', {
      x: szerEtyk - 10, y: srodek, 'text-anchor': 'end', 'font-size': 14, fill: '#24243b'
    });
    etykieta.textContent = usluga.nazwa;

    // Słupek z zaokrąglonymi rogami (rx).
    const pasek = elementSvg('rect', {
      x: szerEtyk, y: y, width: dlugosc, height: wysSlupek, rx: 6, fill: '#4426ff'
    });

    // Liczba popularności tuż za końcem słupka.
    const wartosc = elementSvg('text', {
      x: szerEtyk + dlugosc + 8, y: srodek, 'font-size': 14, 'font-weight': 700, fill: '#14142b'
    });
    wartosc.textContent = usluga.popularnosc;

    wykres.append(etykieta, pasek, wartosc);
  });
}


/* =====================================================================
   3. POBIERANIE CENNIKA Z API
   ===================================================================== */

// Zmienna trzyma ostatnie żądanie. Gdy wysyłamy nowe (użytkownik dalej
// pisze w filtrze), stare przerywamy. Dzięki temu spóźniona stara odpowiedź
// nie nadpisze nowszej.
let kontroler;

/* wczytajUslugi(max)
   Pobiera usługi z api.php i odświeża tabelę oraz wykres.
     max: tekst z filtra ceny; pusty = wszystkie usługi
   async = w środku używamy await (czekanie na sieć bez zamrażania strony). */
async function wczytajUslugi(max = '') {

  // Przerywamy poprzednie żądanie, jeśli jeszcze trwa, i tworzymy nowe.
  if (kontroler) kontroler.abort();
  kontroler = new AbortController();
  const moj = kontroler;   // zapamiętujemy "swoje" żądanie

  statusInfo.textContent = 'Wczytywanie cennika…';

  try {
    // Budujemy adres: bez filtra api.php, z filtrem api.php?max=100.
    // encodeURIComponent bezpiecznie koduje wartość do użycia w adresie.
    const adres = max === ''
      ? 'api.php'
      : 'api.php?max=' + encodeURIComponent(max);

    // Wysyłamy żądanie GET. signal pozwala je przerwać (abort).
    const odpowiedz = await fetch(adres, { signal: moj.signal });

    // fetch NIE zgłasza błędu przy 404 ani 500, więc sprawdzamy sami.
    // ok oznacza status 200-299.
    if (!odpowiedz.ok) {
      throw new Error('HTTP ' + odpowiedz.status);
    }

    // Odczytujemy JSON z odpowiedzi i zamieniamy na tablicę.
    const uslugi = await odpowiedz.json();

    // Odświeżamy stronę: tabela i wykres z tych samych danych.
    pokazTabele(uslugi);
    rysujWykres(uslugi);

    statusInfo.textContent = 'Cennik wczytany.';

  } catch (blad) {
    // AbortError to nie awaria: żądanie zostało zastąpione nowszym.
    if (blad.name === 'AbortError') return;

    // Prawdziwy błąd (sieć albo status inny niż 2xx).
    statusInfo.textContent = 'Nie udało się wczytać cennika.';
  }
}

// START: pierwsze wczytanie po otwarciu strony. Bierzemy wartość z pola,
// bo strona mogła zostać otwarta z filtrem (np. po wejściu z ?max=100),
// i nie chcemy go nadpisać pełną listą.
wczytajUslugi(poleMax ? poleMax.value.trim() : '');


/* =====================================================================
   4. FILTR NA ŻYWO (DEBOUNCE)
   Debounce: czekamy, aż użytkownik skończy pisać. Po wpisaniu 350
   wysyłamy jedno żądanie, a nie trzy (3, 35, 350).
   ===================================================================== */
let opoznienie;   // identyfikator odliczania (timera)

if (poleMax) {
  // input uruchamia się po każdej zmianie w polu (każda wpisana cyfra).
  poleMax.addEventListener('input', function () {
    clearTimeout(opoznienie);   // kasujemy poprzednie odliczanie
    opoznienie = setTimeout(function () {
      // wykona się dopiero po 300 ms ciszy w polu
      wczytajUslugi(poleMax.value.trim());
    }, 300);
  });
}

// Enter w polu normalnie wysłałby formularz i przeładował stronę.
// Blokujemy to i filtrujemy od razu, bez czekania na debounce.
if (formularzFiltra) {
  formularzFiltra.addEventListener('submit', function (event) {
    event.preventDefault();
    clearTimeout(opoznienie);
    wczytajUslugi(poleMax.value.trim());
  });
}
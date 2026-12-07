const przycisk = document.querySelector('.menu-toggle');
const menu = document.querySelector('.menu');

przycisk.addEventListener('click', function () {
  const otwarte = menu.classList.toggle('menu--open');
  przycisk.setAttribute('aria-expanded', otwarte);
});
const statusInfo = document.querySelector('#status');
const tabelaBody = document.querySelector('#cennik-body');

function pokazTabele(uslugi) {

  tabelaBody.innerHTML = '';

  uslugi.forEach(function (usluga) {

    const wiersz = document.createElement('tr');

    const nazwa = document.createElement('td');
    nazwa.textContent = usluga.nazwa;

    const cena = document.createElement('td');
    cena.className = 'num';
    cena.textContent = usluga.cena + ' zł';

    wiersz.appendChild(nazwa);
    wiersz.appendChild(cena);

    tabelaBody.appendChild(wiersz);
  });
}

async function wczytajUslugi() {

  try {

    const odpowiedz = await fetch('api.php');

    if (!odpowiedz.ok) {
      throw new Error('HTTP ' + odpowiedz.status);
    }

    const uslugi = await odpowiedz.json();

    pokazTabele(uslugi);

    statusInfo.textContent = 'Cennik wczytany.';

  } catch (blad) {

    statusInfo.textContent = 'Nie udało się wczytać cennika.';
  }
}

wczytajUslugi();
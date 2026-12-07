const formularz = document.querySelector('#formularz-uslugi');

if (formularz) {

  formularz.addEventListener('submit', async function (event) {

    event.preventDefault();

    const nazwa = document.querySelector('#nazwa').value.trim();
    const cena = Number(document.querySelector('#cena').value);

    try {

      const odpowiedz = await fetch('api.php', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json'
        },
        body: JSON.stringify({
          nazwa,
          cena
        })
      });

      if (odpowiedz.status === 201) {

        alert('Usługa dodana.');

        formularz.reset();

        location.reload();
      }

    } catch (blad) {

      alert('Błąd połączenia.');
    }
  });
}
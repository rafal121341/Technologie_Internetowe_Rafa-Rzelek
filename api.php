<?php
require 'baza.php';

header('Content-Type: application/json; charset=utf-8');   // to jest JSON, nie HTML

function odpowiedz(int $kod, array $dane): void {
  http_response_code($kod);                                  // kod statusu
  echo json_encode($dane, JSON_UNESCAPED_UNICODE);           // "dętki", nie "d\u0119tki"
  exit;
}

// GET: lista usług z bazy
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

  $max = null;

  if (
    isset($_GET['max']) &&
    ctype_digit($_GET['max'])
  ) {
    $max = (int)$_GET['max'];
  }

  if ($max !== null) {

    $z = $pdo->prepare(
      'SELECT id, nazwa, cena, popularnosc
       FROM uslugi
       WHERE cena <= :max
       ORDER BY cena'
    );

    $z->execute(['max' => $max]);

    $uslugi = $z->fetchAll();

  } else {

    $uslugi = $pdo->query(
      'SELECT id, nazwa, cena, popularnosc
       FROM uslugi
       ORDER BY cena'
    )->fetchAll();
  }

  odpowiedz(200, $uslugi);
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    session_start();

    if (empty($_SESSION['uzytkownik'])) {
        odpowiedz(401, ['blad' => 'Brak logowania']);
    }

    if (!str_starts_with(
        $_SERVER['CONTENT_TYPE'] ?? '',
        'application/json'
    )) {
        odpowiedz(415, ['blad' => 'Wymagany JSON']);
    }

    $dane = json_decode(
        file_get_contents('php://input'),
        true
    );

    $nazwa = trim((string)($dane['nazwa'] ?? ''));
    $cena = (int)($dane['cena'] ?? 0);

    if ($nazwa === '' || $cena <= 0) {
        odpowiedz(400, ['blad' => 'Nieprawidłowe dane']);
    }

    $z = $pdo->prepare(
        'INSERT INTO uslugi (nazwa, cena)
         VALUES (:nazwa, :cena)'
    );

    $z->execute([
        'nazwa' => $nazwa,
        'cena' => $cena
    ]);

    odpowiedz(201, [
        'nazwa' => $nazwa,
        'cena' => $cena
    ]);
}
// każda inna metoda: 405
header('Allow: GET');
odpowiedz(405, ['blad' => 'Metoda niedozwolona.']);
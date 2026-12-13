<?php
require 'baza.php';
$z = $pdo->prepare('UPDATE uzytkownicy SET haslo_hash = :h WHERE login = :l');
$z->execute(['h' => password_hash($argv[1], PASSWORD_DEFAULT), 'l' => 'admin']);
echo "Zmieniono wierszy: " . $z->rowCount() . "\n";
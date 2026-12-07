<?php
// Ρυθμίσεις σύνδεσης MySQL. Τυπικές τοπικές ρυθμίσεις Laragon.
$host = '127.0.0.1';
$port = '3306';
$dbname = 'playtest_db';
$username = 'root';
$password = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
    $pdo->exec("SET time_zone = '+00:00'");
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Αδυναμία σύνδεσης με τη βάση. Ενεργοποίησε τη MySQL στο Laragon, εισήγαγε το database.sql και έλεγξε τις ρυθμίσεις στο db.php.');
}

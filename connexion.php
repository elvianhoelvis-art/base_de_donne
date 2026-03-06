<?php
try {
    $pdo = new PDO("mysql:host=localhost;dbname=microfinance_db;charset=utf8", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Lien base de données rompu : " . $e->getMessage());
}
?>
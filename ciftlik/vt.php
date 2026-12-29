<?php
require __DIR__ . '/ayar.php';
$secenek = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];
try {
    $db = new PDO('mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=utf8mb4', DB_USER, DB_PASS, $secenek);
    $db->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci');
    $db->exec('USE `' . DB_NAME . '`');
} catch (PDOException $h) {
    exit('Veritabanına bağlanılamadı. WampServer simgesi yeşil mi? ayar.php içindeki bilgileri kontrol edin.');
}
$yeni = !$db->query("SHOW TABLES LIKE 'inek'")->fetch();
$db->exec('CREATE TABLE IF NOT EXISTS inek(id INT AUTO_INCREMENT PRIMARY KEY, kupe VARCHAR(30) NOT NULL UNIQUE, ad VARCHAR(60) NOT NULL) ENGINE=InnoDB');
$db->exec('CREATE TABLE IF NOT EXISTS sut(inek_id INT NOT NULL, tarih DATE NOT NULL, sabah DECIMAL(4,1), aksam DECIMAL(4,1), PRIMARY KEY(inek_id,tarih), FOREIGN KEY(inek_id) REFERENCES inek(id) ON DELETE CASCADE) ENGINE=InnoDB');

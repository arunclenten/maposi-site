<?php
$host = "localhost";
$dbname = 'maposi1in_maposi_data';
$username = 'maposi1in_maposi_data';
$password = '@#^-_U]7do!.';

// $host = "localhost";
// $dbname = 'maposi-new';
// $username = 'root';
// $password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>
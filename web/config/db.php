<?php
// config/db.php
$host = "localhost";
$username = "root"; // หรือ username ของฐานข้อมูลคุณ
$password = "root";     // หรือ password ของฐานข้อมูลคุณ
$dbname = "easyfixx_db";

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    // ตั้งค่า Error Mode ให้แสดง Exception
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("เชื่อมต่อฐานข้อมูลล้มเหลว: " . $e->getMessage());
}
?>
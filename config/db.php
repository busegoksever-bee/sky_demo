<?php
// config/db.php
$pdo = new PDO(
  "mysql:host=127.0.0.1;dbname=sky_demo;charset=utf8mb4",
  "root",
  "",
  [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
);
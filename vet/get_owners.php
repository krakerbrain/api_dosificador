<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
require_once __DIR__ . '/../db/config.php';

try {
  $stmt = $pdo->query("
    SELECT id, nombre, rut, created_at
    FROM users
    WHERE rol = 'owner' OR rol_extra LIKE '%owner%'
    ORDER BY id DESC
  ");
  echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
} catch (Throwable $e) {
  echo json_encode([]);
}

<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

try {
    $stmt = $pdo->query("SELECT id, nombre FROM treatment_catalog ORDER BY nombre ASC");
    $catalog = $stmt->fetchAll(PDO::FETCH_ASSOC);
    echo json_encode($catalog);
} catch (Throwable $e) {
    echo json_encode(['error' => 'Error al obtener catálogo.']);
}

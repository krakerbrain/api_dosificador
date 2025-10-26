<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

$rut = $_GET['rut'] ?? '';

if (!$rut) {
    echo json_encode(['error' => 'Falta el RUT.']);
    exit;
}

try {
    // Buscar ID del dueño
    $stmt = $pdo->prepare("SELECT id FROM users WHERE rut = ?");
    $stmt->execute([$rut]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['error' => 'Dueño no encontrado.']);
        exit;
    }

    // Buscar mascotas del dueño
    $stmt = $pdo->prepare("SELECT id, nombre, especie FROM pets WHERE user_id = ?");
    $stmt->execute([$user['id']]);
    $pets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode($pets);
} catch (Throwable $e) {
    echo json_encode(['error' => 'Error: ' . $e->getMessage()]);
}

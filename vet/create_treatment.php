<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");
require_once __DIR__ . '/../db/config.php';

$input = json_decode(file_get_contents("php://input"), true);

$rut_owner   = trim($input['rut_owner'] ?? '');
$nombre_pet  = trim($input['nombre_mascota'] ?? '');
$catalog_id  = (int)($input['catalog_id'] ?? 0);
$dosis       = trim($input['dosis'] ?? '');
$frecuencia  = trim($input['frecuencia'] ?? '');
$duracion    = (int)($input['duracion'] ?? 0);
$obs         = trim($input['observaciones'] ?? '');

if (!$rut_owner || !$nombre_pet || !$catalog_id || !$duracion) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos.']);
    exit;
}

try {
    // Buscar dueño
    $stmt = $pdo->prepare("SELECT id FROM users WHERE rut = ?");
    $stmt->execute([$rut_owner]);
    $owner = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$owner) throw new Exception('Dueño no encontrado.');

    // Buscar mascota
    $stmt = $pdo->prepare("SELECT id FROM pets WHERE user_id = ? AND LOWER(nombre) = LOWER(?)");
    $stmt->execute([$owner['id'], $nombre_pet]);
    $pet = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$pet) throw new Exception('Mascota no encontrada.');

    // Crear tratamiento (sin generar dosis)
    $stmt = $pdo->prepare("
        INSERT INTO treatments (pet_id, catalog_id, dosis, frecuencia, duracion, observaciones)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$pet['id'], $catalog_id, $dosis, $frecuencia, $duracion, $obs]);

    echo json_encode(['success' => true, 'message' => 'Tratamiento creado correctamente (sin dosis aún).']);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

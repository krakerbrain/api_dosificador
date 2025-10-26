<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");
require_once __DIR__ . '/../db/config.php';

$input = json_decode(file_get_contents("php://input"), true);

$rut_owner     = trim($input['rut_owner'] ?? '');
$nombre_owner  = trim($input['nombre_owner'] ?? '');
$nombre_pet    = trim($input['nombre_pet'] ?? '');
$especie       = trim($input['especie'] ?? '');

if (!$rut_owner || !$nombre_owner || !$nombre_pet) {
    echo json_encode(['success' => false, 'message' => 'Faltan datos obligatorios.']);
    exit;
}

try {
    // Verificar si el dueño ya existe
    $stmt = $pdo->prepare("SELECT id FROM users WHERE rut = ?");
    $stmt->execute([$rut_owner]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        $stmt = $pdo->prepare("INSERT INTO users (rut, nombre, rol) VALUES (?, ?, 'owner')");
        $stmt->execute([$rut_owner, $nombre_owner]);
        $owner_id = $pdo->lastInsertId();
    } else {
        $owner_id = $user['id'];
    }

    // Registrar mascota
    $stmt = $pdo->prepare("INSERT INTO pets (user_id, nombre, especie) VALUES (?, ?, ?)");
    $stmt->execute([$owner_id, $nombre_pet, $especie]);

    echo json_encode(['success' => true, 'message' => 'Dueño y mascota registrados correctamente.']);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

header('Content-Type: application/json');
require_once __DIR__ . '/../db/config.php';

function normalizeRut($rut)
{
    return strtoupper(str_replace(['.', ' '], '', trim($rut)));
}

function normalizeString($s)
{
    return trim(mb_strtolower($s ?? '', 'UTF-8'));
}

$input = json_decode(file_get_contents('php://input'), true);
$rut = normalizeRut($input['rut'] ?? '');
$clave = $input['clave'] ?? '';

if (!$rut || !$clave) {
    echo json_encode(['success' => false, 'message' => 'Ingresa RUT y clave.']);
    exit;
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE rut = ?");
    $stmt->execute([$rut]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado.']);
        exit;
    }

    $id = (int)$user['id'];
    $rol = $user['rol'];
    $nombre = $user['nombre'];

    $rolesDisponibles = [];
    $matchOwner = false;
    $matchVet = false;

    // Validar como admin/vet (password)
    if (in_array($rol, ['admin', 'vet'], true) && password_verify($clave, $user['password_hash'])) {
        $rolesDisponibles[] = $rol;
        $matchVet = true;
    }

    // Validar como owner (nombre mascota)
    $stmt2 = $pdo->prepare("SELECT id, nombre, especie FROM pets WHERE user_id = ? AND LOWER(nombre) = ?");
    $stmt2->execute([$id, normalizeString($clave)]);
    $pet = $stmt2->fetch(PDO::FETCH_ASSOC);

    if ($pet) {
        $rolesDisponibles[] = 'owner';
        $matchOwner = true;
    }

    if (!$matchVet && !$matchOwner) {
        echo json_encode(['success' => false, 'message' => 'Credenciales inválidas.']);
        exit;
    }

    // Si hay varios roles, los devolvemos todos
    echo json_encode([
        'success' => true,
        'user' => [
            'id' => $id,
            'rut' => $rut,
            'nombre' => $nombre,
            'roles' => $rolesDisponibles,
            'pet' => $matchOwner ? $pet : null
        ]
    ]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'message' => 'Error interno del sistema.']);
}

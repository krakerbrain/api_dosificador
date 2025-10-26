<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

$input = json_decode(file_get_contents("php://input"), true);

$nombre        = trim($input['nombre'] ?? '');
$dosis         = trim($input['dosis_sugerida'] ?? '');
$frecuencia    = trim($input['frecuencia_sugerida'] ?? '');
$observaciones = trim($input['observaciones'] ?? '');

if (!$nombre) {
    echo json_encode([
        'success' => false,
        'message' => 'El nombre del medicamento es obligatorio.'
    ]);
    exit;
}

try {
    // Verificar si el medicamento ya existe (opcional, pero recomendable)
    $check = $pdo->prepare("SELECT id FROM treatment_catalog WHERE LOWER(nombre) = LOWER(?)");
    $check->execute([$nombre]);
    if ($check->fetch()) {
        echo json_encode([
            'success' => false,
            'message' => 'El medicamento ya está registrado.'
        ]);
        exit;
    }

    // Insertar nuevo medicamento en catálogo
    $stmt = $pdo->prepare("
        INSERT INTO treatment_catalog (nombre, dosis_sugerida, frecuencia_sugerida, observaciones)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->execute([$nombre, $dosis, $frecuencia, $observaciones]);

    echo json_encode([
        'success' => true,
        'message' => 'Medicamento creado correctamente.',
        'id' => $pdo->lastInsertId()
    ]);
} catch (Throwable $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error del servidor: ' . $e->getMessage()
    ]);
}

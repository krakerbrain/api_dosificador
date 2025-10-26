<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

$pet_id = $_GET['pet_id'] ?? '';

if (!$pet_id) {
    echo json_encode(['error' => 'Falta pet_id.']);
    exit;
}

try {
    // Obtener tratamientos
    $stmt = $pdo->prepare("
        SELECT 
            t.id,
            c.nombre AS medicamento,
            t.dosis,
            t.frecuencia,
            t.duracion,
            t.observaciones,
            t.created_at
        FROM treatments t
        INNER JOIN treatment_catalog c ON t.catalog_id = c.id
        WHERE t.pet_id = ?
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$pet_id]);
    $treatments = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $result = [];
    foreach ($treatments as $t) {
        // Dosis del tratamiento
        $stmt2 = $pdo->prepare("SELECT id, scheduled_at, status FROM doses WHERE treatment_id = ? ORDER BY scheduled_at ASC");
        $stmt2->execute([$t['id']]);
        $doses = $stmt2->fetchAll(PDO::FETCH_ASSOC);

        // Suspensión (última)
        $stmt3 = $pdo->prepare("SELECT id, reason, suspended_at FROM treatment_suspensions WHERE treatment_id = ? ORDER BY suspended_at DESC LIMIT 1");
        $stmt3->execute([$t['id']]);
        $suspension = $stmt3->fetch(PDO::FETCH_ASSOC);

        $result[] = [
            'id' => $t['id'],
            'medicamento' => $t['medicamento'],
            'dosis' => $t['dosis'],
            'frecuencia' => $t['frecuencia'],
            'duracion' => $t['duracion'],
            'observaciones' => $t['observaciones'],
            'created_at' => $t['created_at'],
            'doses' => $doses,
            'suspension' => $suspension
        ];
    }

    echo json_encode(['success' => true, 'treatments' => $result]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

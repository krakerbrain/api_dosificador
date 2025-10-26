<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");
require_once __DIR__ . '/../db/config.php';

$user_id = $_GET['user_id'] ?? null;
if (!$user_id) {
    echo json_encode([]);
    exit;
}

try {
    $stmtPets = $pdo->prepare("SELECT id, nombre, especie FROM pets WHERE user_id = ?");
    $stmtPets->execute([$user_id]);
    $pets = $stmtPets->fetchAll(PDO::FETCH_ASSOC);
    $result = [];

    foreach ($pets as $pet) {
        $stmtT = $pdo->prepare("
            SELECT t.id, c.nombre AS medicamento, t.dosis, t.frecuencia, t.duracion, t.observaciones
            FROM treatments t
            JOIN treatment_catalog c ON c.id = t.catalog_id
            WHERE t.pet_id = ?
            ORDER BY t.created_at DESC");
        $stmtT->execute([$pet['id']]);
        $treatments = $stmtT->fetchAll(PDO::FETCH_ASSOC);

        foreach ($treatments as &$t) {
            $stmtD = $pdo->prepare("
                SELECT id, scheduled_at, taken_at, status
                FROM doses
                WHERE treatment_id = ?
                ORDER BY scheduled_at ASC");
            $stmtD->execute([$t['id']]);
            $t['doses'] = $stmtD->fetchAll(PDO::FETCH_ASSOC);
        }

        $result[] = [
            'pet' => $pet,
            'treatments' => $treatments
        ];
    }

    echo json_encode($result);
} catch (Throwable $e) {
    echo json_encode(['error' => $e->getMessage()]);
}

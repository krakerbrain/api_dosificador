<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

$treatment_id = (int)($_POST['treatment_id'] ?? 0);
$dose_id      = isset($_POST['dose_id']) ? (int)$_POST['dose_id'] : 0;
$new_start    = trim($_POST['new_start'] ?? '');

if (!$treatment_id || !$new_start) {
    http_response_code(400);
    echo json_encode(['error' => 'Faltan parámetros']);
    exit;
}

$new_ts = strtotime($new_start);
if ($new_ts === false) {
    http_response_code(400);
    echo json_encode(['error' => 'Fecha inválida']);
    exit;
}

try {
    // Determinar dosis de referencia
    if ($dose_id) {
        $q = $pdo->prepare("SELECT scheduled_at FROM doses WHERE id = ? AND treatment_id = ? AND (status IS NULL OR status != 'completado') LIMIT 1");
        $q->execute([$dose_id, $treatment_id]);
        $ref = $q->fetch(PDO::FETCH_ASSOC);
        if (!$ref) {
            http_response_code(400);
            echo json_encode(['error' => 'Dosis de referencia inválida o ya completada']);
            exit;
        }
    } else {
        $q = $pdo->prepare("SELECT scheduled_at FROM doses WHERE treatment_id = ? AND (status IS NULL OR status != 'completado') ORDER BY scheduled_at ASC LIMIT 1");
        $q->execute([$treatment_id]);
        $ref = $q->fetch(PDO::FETCH_ASSOC);
    }

    if (!$ref) {
        echo json_encode(['ok' => true, 'message' => 'No hay dosis pendientes para reacomodar']);
        exit;
    }

    $ref_ts = strtotime($ref['scheduled_at']);
    if ($ref_ts === false) {
        throw new Exception('Fecha de referencia inválida');
    }

    $delta = $new_ts - $ref_ts;
    if ($delta === 0) {
        echo json_encode(['ok' => true, 'message' => 'Sin cambios']);
        exit;
    }

    $pdo->beginTransaction();

    $upd = $pdo->prepare("
        UPDATE doses
        SET scheduled_at = FROM_UNIXTIME(UNIX_TIMESTAMP(scheduled_at) + ?)
        WHERE treatment_id = ?
        AND (status IS NULL OR status != 'completado')
        AND scheduled_at >= ?
    ");
    $upd->execute([$delta, $treatment_id, $ref['scheduled_at']]);
    $affected = $upd->rowCount();

    $pdo->commit();

    echo json_encode(['ok' => true, 'affected' => $affected, 'message' => 'Dosis reacomodadas correctamente']);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error' => 'Error al reacomodar', 'detalle' => $e->getMessage()]);
}

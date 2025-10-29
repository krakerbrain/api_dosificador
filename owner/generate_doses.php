<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: GET, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

$treatment_id = (int)($_POST['treatment_id'] ?? 0);
$fecha_inicio = $_POST['fecha_inicio'] ?? '';

if (!$treatment_id || !$fecha_inicio) {
    echo json_encode(['success' => false, 'error' => 'Faltan datos']);
    exit;
}

/** Parsea frecuencia a horas */
function parseFrecuenciaHoras(string $f): int
{
    $f = mb_strtolower(trim($f), 'UTF-8');
    if (preg_match('/(\d{1,3})/', $f, $m)) {
        return max(1, (int)$m[1]);
    }
    return 0;
}

// Buscar tratamiento
$stmt = $pdo->prepare("SELECT duracion, frecuencia FROM treatments WHERE id = ?");
$stmt->execute([$treatment_id]);
$treatment = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$treatment) {
    echo json_encode(['success' => false, 'error' => 'Tratamiento no encontrado']);
    exit;
}

$duracion_dias = (int)$treatment['duracion'];
$frecuencia_horas = parseFrecuenciaHoras($treatment['frecuencia']);

if ($duracion_dias <= 0 || $frecuencia_horas <= 0) {
    echo json_encode(['success' => false, 'error' => 'Datos inválidos (duración/frecuencia)']);
    exit;
}

// Revisar si ya existen dosis
$stmt = $pdo->prepare("SELECT COUNT(*) FROM doses WHERE treatment_id = ?");
$stmt->execute([$treatment_id]);
$yaHay = (int)$stmt->fetchColumn();

if ($yaHay > 0) {
    echo json_encode(['success' => false, 'error' => 'Ya existen dosis para este tratamiento']);
    exit;
}

try {
    $pdo->beginTransaction();

    $inicioTs = strtotime($fecha_inicio);
    if ($inicioTs === false) {
        throw new Exception('Fecha de inicio inválida');
    }

    $total_horas = $duracion_dias * 24;
    $total_dosis = (int)ceil($total_horas / $frecuencia_horas);

    $ins = $pdo->prepare("INSERT INTO doses (treatment_id, scheduled_at) VALUES (?, ?)");

    for ($i = 0; $i < $total_dosis; $i++) {
        $scheduled = date('Y-m-d H:i:s', $inicioTs + ($i * $frecuencia_horas * 3600));
        $ins->execute([$treatment_id, $scheduled]);
    }

    $pdo->commit();

    echo json_encode(['success' => true, 'total_dosis' => $total_dosis]);
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Access-Control-Allow-Methods: POST, OPTIONS");
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') exit(0);
header("Content-Type: application/json");

require_once __DIR__ . '/../db/config.php';

$dose_id = $_POST['dose_id'] ?? '';
$completed = $_POST['completed'] ?? '0';

if (!$dose_id) {
    echo json_encode(['success' => false, 'error' => 'Falta dose_id.']);
    exit;
}

try {
    $status = $completed == '1' ? 'completado' : 'pendiente';
    $stmt = $pdo->prepare("UPDATE doses SET status = ? WHERE id = ?");
    $stmt->execute([$status, $dose_id]);
    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

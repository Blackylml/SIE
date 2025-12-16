<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET');
header('Access-Control-Allow-Headers: Content-Type');

session_start();
require_once __DIR__ . '/../classes/Equipment.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$equipment = new Equipment();

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

if (!isset($_GET['qr_code']) || empty($_GET['qr_code'])) {
    echo json_encode(['success' => false, 'message' => 'Código QR requerido']);
    exit();
}

$qrCode = $_GET['qr_code'];

// First try to find by QR code
$result = $equipment->getByQR($qrCode);

// If not found by QR, try to find by ID (in case the QR contains just the ID)
if (!$result) {
    $result = $equipment->getById($qrCode);
}

if ($result) {
    echo json_encode(['success' => true, 'data' => $result]);
} else {
    echo json_encode(['success' => false, 'message' => 'Equipo no encontrado']);
}
?>
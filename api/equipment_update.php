<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../classes/Equipment.php';
    require_once __DIR__ . '/../classes/Auth.php';

    $auth = new Auth();
    if (!$auth->isLoggedIn()) {
        echo json_encode(['success' => false, 'message' => 'No autorizado']);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        exit();
    }

    if (!isset($_GET['id'])) {
        echo json_encode(['success' => false, 'message' => 'ID requerido']);
        exit();
    }

    $equipment = new Equipment();
    $id = $_GET['id'];
    $photoPath = null;

    // Handle photo upload if provided
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $uploadResult = $equipment->uploadPhoto($_FILES['foto'], $id);
        if ($uploadResult['success']) {
            $photoPath = $uploadResult['filename'];
        } else {
            echo json_encode($uploadResult);
            exit();
        }
    }

    // Get current equipment data to preserve photo if not updating
    $currentEquipment = $equipment->getById($id);
    if (!$currentEquipment) {
        echo json_encode(['success' => false, 'message' => 'Equipo no encontrado']);
        exit();
    }

    $data = [
        'tipo_equipo' => $_POST['tipo_equipo'] ?? $currentEquipment['tipo_equipo'],
        'marca' => $_POST['marca'] ?? $currentEquipment['marca'],
        'modelo' => $_POST['modelo'] ?? $currentEquipment['modelo'],
        'ubicacion' => $_POST['ubicacion'] ?? $currentEquipment['ubicacion'],
        'persona_responsable' => $_POST['persona_responsable'] ?? $currentEquipment['persona_responsable'],
        'estado' => $_POST['estado'] ?? $currentEquipment['estado'],
        'foto' => $photoPath ?? $currentEquipment['foto']
    ];

    $result = $equipment->update($id, $data);
    echo json_encode($result);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>
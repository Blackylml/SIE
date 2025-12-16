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

    $equipment = new Equipment();
    $method = $_SERVER['REQUEST_METHOD'];

    switch ($method) {
        case 'GET':
            if (isset($_GET['action']) && $_GET['action'] === 'getReportData') {
                // Get all equipment
                $allEquipment = $equipment->getAll();

                // For each equipment, get responsivas count
                $conResponsivas = [];
                $sinResponsivas = [];

                foreach ($allEquipment as $equipo) {
                    $responsivas = $equipment->getResponsivas($equipo['id']);

                    $equipoData = [
                        'id' => $equipo['id'],
                        'tipo_equipo' => $equipo['tipo_equipo'],
                        'marca' => $equipo['marca'],
                        'modelo' => $equipo['modelo'],
                        'ubicacion' => $equipo['ubicacion'],
                        'persona_responsable' => $equipo['persona_responsable'],
                        'estado' => $equipo['estado'],
                        'responsivas_count' => count($responsivas),
                        'ultima_responsiva' => count($responsivas) > 0 ? $responsivas[0]['fecha_subida'] : null
                    ];

                    if (count($responsivas) > 0) {
                        $conResponsivas[] = $equipoData;
                    } else {
                        $sinResponsivas[] = $equipoData;
                    }
                }

                echo json_encode([
                    'success' => true,
                    'con_responsivas' => $conResponsivas,
                    'sin_responsivas' => $sinResponsivas,
                    'total' => count($allEquipment)
                ]);
            }
            break;

        default:
            echo json_encode(['success' => false, 'message' => 'Método no permitido']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
?>

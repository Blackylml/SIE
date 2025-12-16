<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

session_start();
require_once __DIR__ . '/../classes/Maintenance.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$maintenance = new Maintenance();

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $result = $maintenance->getById($_GET['id']);
            if ($result) {
                echo json_encode(['success' => true, 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Mantenimiento no encontrado']);
            }
        } elseif (isset($_GET['equipment_id'])) {
            $result = $maintenance->getByEquipment($_GET['equipment_id']);
            echo json_encode(['success' => true, 'data' => $result]);
        } elseif (isset($_GET['upcoming'])) {
            $days = $_GET['days'] ?? 30;
            $result = $maintenance->getUpcomingMaintenance($days);
            echo json_encode(['success' => true, 'data' => $result]);
        } elseif (isset($_GET['stats'])) {
            $result = $maintenance->getMaintenanceStats();
            echo json_encode(['success' => true, 'data' => $result]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Parámetro requerido']);
        }
        break;

    case 'POST':
        // Check if this is a completion request
        if (isset($_GET['action']) && $_GET['action'] === 'complete') {
            // Handle completion request (same logic as PUT below)
            if (!isset($_GET['id'])) {
                echo json_encode(['success' => false, 'message' => 'ID requerido']);
                break;
            }

            // Handle completion with possible file upload
            $conformityPath = null;

            // This would be handled via form data, not JSON
            $input = $_POST; // For completion, we expect form data

            // Debug logs
            error_log("Completion request - POST data: " . print_r($_POST, true));
            error_log("Completion request - FILES data: " . print_r($_FILES, true));

            // Handle file upload if provided
            if (isset($_FILES['carta_conformidad']) && $_FILES['carta_conformidad']['error'] === UPLOAD_ERR_OK) {
                error_log("File upload processing started for maintenance " . $_GET['id']);
                $uploadResult = $maintenance->uploadConformityLetter($_FILES['carta_conformidad'], $_GET['id']);
                if ($uploadResult['success']) {
                    $conformityPath = $uploadResult['filename'];
                    error_log("File upload successful: " . $conformityPath);
                } else {
                    error_log("File upload failed: " . print_r($uploadResult, true));
                    echo json_encode($uploadResult);
                    break;
                }
            } else if (isset($_FILES['carta_conformidad'])) {
                // Debug file upload errors
                $fileError = $_FILES['carta_conformidad']['error'];
                error_log("File upload error code: " . $fileError);
            } else {
                error_log("No file uploaded - FILES array empty or carta_conformidad not set");
            }

            // Get current maintenance data
            $currentMaintenance = $maintenance->getById($_GET['id']);
            if (!$currentMaintenance) {
                echo json_encode(['success' => false, 'message' => 'Mantenimiento no encontrado']);
                break;
            }

            // Merge current observations with final observations
            $finalObservations = $currentMaintenance['observaciones'];
            if (!empty($input['observaciones_finales'])) {
                $finalObservations = $finalObservations ?
                    $finalObservations . "\n\nObservaciones finales:\n" . $input['observaciones_finales'] :
                    $input['observaciones_finales'];
            }

            $data = [
                'tipo_mantenimiento' => $currentMaintenance['tipo_mantenimiento'],
                'descripcion' => $currentMaintenance['descripcion'],
                'tecnico_responsable' => $currentMaintenance['tecnico_responsable'],
                'fecha_inicio' => $currentMaintenance['fecha_inicio'],
                'fecha_fin' => date('Y-m-d'),
                'estado' => 'completado',
                'observaciones' => $finalObservations,
                'carta_conformidad' => $conformityPath ?? $currentMaintenance['carta_conformidad']
            ];

            $result = $maintenance->update($_GET['id'], $data);
            echo json_encode($result);
        } else {
            // Handle regular maintenance creation
            $data = [
                'equipo_id' => $_POST['equipo_id'] ?? '',
                'tipo_mantenimiento' => $_POST['tipo_mantenimiento'] ?? '',
                'descripcion' => $_POST['descripcion'] ?? '',
                'tecnico_responsable' => $_POST['tecnico_responsable'] ?? '',
                'fecha_inicio' => $_POST['fecha_inicio'] ?? '',
                'fecha_fin' => $_POST['fecha_fin'] ?? null,
                'observaciones' => $_POST['observaciones'] ?? null,
                'carta_conformidad' => null // Will be added when completing maintenance
            ];

            $result = $maintenance->create($data);
            echo json_encode($result);
        }
        break;

    case 'PUT':
        if (!isset($_GET['id'])) {
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
            break;
        }

        // Check if it's a completion request
        if (isset($_GET['action']) && $_GET['action'] === 'complete') {
            // Handle completion with possible file upload
            $conformityPath = null;

            // This would be handled via form data, not JSON
            $input = $_POST; // For completion, we expect form data

            // Debug logs
            error_log("Completion request - POST data: " . print_r($_POST, true));
            error_log("Completion request - FILES data: " . print_r($_FILES, true));

            // Handle file upload if provided
            if (isset($_FILES['carta_conformidad']) && $_FILES['carta_conformidad']['error'] === UPLOAD_ERR_OK) {
                error_log("File upload processing started for maintenance " . $_GET['id']);
                $uploadResult = $maintenance->uploadConformityLetter($_FILES['carta_conformidad'], $_GET['id']);
                if ($uploadResult['success']) {
                    $conformityPath = $uploadResult['filename'];
                    error_log("File upload successful: " . $conformityPath);
                } else {
                    error_log("File upload failed: " . print_r($uploadResult, true));
                    echo json_encode($uploadResult);
                    break;
                }
            } else if (isset($_FILES['carta_conformidad'])) {
                // Debug file upload errors
                $fileError = $_FILES['carta_conformidad']['error'];
                error_log("File upload error code: " . $fileError);
            } else {
                error_log("No file uploaded - FILES array empty or carta_conformidad not set");
            }

            // Get current maintenance data
            $currentMaintenance = $maintenance->getById($_GET['id']);
            if (!$currentMaintenance) {
                echo json_encode(['success' => false, 'message' => 'Mantenimiento no encontrado']);
                break;
            }

            // Merge current observations with final observations
            $finalObservations = $currentMaintenance['observaciones'];
            if (!empty($input['observaciones_finales'])) {
                $finalObservations = $finalObservations ?
                    $finalObservations . "\n\nObservaciones finales:\n" . $input['observaciones_finales'] :
                    $input['observaciones_finales'];
            }

            $data = [
                'tipo_mantenimiento' => $currentMaintenance['tipo_mantenimiento'],
                'descripcion' => $currentMaintenance['descripcion'],
                'tecnico_responsable' => $currentMaintenance['tecnico_responsable'],
                'fecha_inicio' => $currentMaintenance['fecha_inicio'],
                'fecha_fin' => date('Y-m-d'),
                'estado' => 'completado',
                'observaciones' => $finalObservations,
                'carta_conformidad' => $conformityPath ?? $currentMaintenance['carta_conformidad']
            ];

            $result = $maintenance->update($_GET['id'], $data);
            echo json_encode($result);
        } else {
            // Regular update
            $input = json_decode(file_get_contents("php://input"), true);
            $result = $maintenance->update($_GET['id'], $input);
            echo json_encode($result);
        }
        break;

    case 'DELETE':
        if (isset($_GET['id'])) {
            $result = $maintenance->delete($_GET['id']);
            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
        }
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Método no permitido']);
        break;
}
?>
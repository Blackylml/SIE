<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type');

session_start();
require_once __DIR__ . '/../classes/Accessory.php';
require_once __DIR__ . '/../classes/Auth.php';

$auth = new Auth();
if (!$auth->isLoggedIn()) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'No autorizado']);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];
$accessory = new Accessory();

switch ($method) {
    case 'GET':
        if (isset($_GET['id'])) {
            $result = $accessory->getById($_GET['id']);
            if ($result) {
                echo json_encode(['success' => true, 'data' => $result]);
            } else {
                echo json_encode(['success' => false, 'message' => 'Accesorio no encontrado']);
            }
        } elseif (isset($_GET['stats'])) {
            $result = $accessory->getStats();
            echo json_encode(['success' => true, 'data' => $result]);
        } elseif (isset($_GET['equipment_id'])) {
            $result = $accessory->getByEquipment($_GET['equipment_id']);
            echo json_encode(['success' => true, 'data' => $result]);
        } else {
            $filters = [
                'equipo_id' => $_GET['equipo_id'] ?? '',
                'tipo_accesorio' => $_GET['tipo_accesorio'] ?? '',
                'marca' => $_GET['marca'] ?? '',
                'estado' => $_GET['estado'] ?? '',
                'search' => $_GET['search'] ?? ''
            ];
            $result = $accessory->getAll($filters);
            echo json_encode(['success' => true, 'data' => $result]);
        }
        break;

    case 'POST':
        $data = [
            'equipo_id' => $_POST['equipo_id'] ?? null,
            'tipo_accesorio' => $_POST['tipo_accesorio'] ?? '',
            'marca' => $_POST['marca'] ?? '',
            'modelo' => $_POST['modelo'] ?? '',
            'descripcion' => $_POST['descripcion'] ?? '',
            'numero_serie' => $_POST['numero_serie'] ?? '',
            'estado' => $_POST['estado'] ?? 'asignado'
        ];

        $result = $accessory->create($data);
        echo json_encode($result);
        break;

    case 'PUT':
        if (isset($_GET['id'])) {
            $input = json_decode(file_get_contents("php://input"), true);

            if (json_last_error() !== JSON_ERROR_NONE) {
                echo json_encode(['success' => false, 'message' => 'JSON inválido: ' . json_last_error_msg()]);
                break;
            }

            if (isset($input['action']) && $input['action'] === 'update_quantity') {
                $result = $accessory->updateQuantity($_GET['id'], $input['cantidad']);
            } else {
                $result = $accessory->update($_GET['id'], $input);
            }

            echo json_encode($result);
        } else {
            echo json_encode(['success' => false, 'message' => 'ID requerido']);
        }
        break;

    case 'DELETE':
        if (isset($_GET['id'])) {
            $result = $accessory->delete($_GET['id']);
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